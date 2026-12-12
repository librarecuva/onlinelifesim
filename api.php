<?php
require __DIR__ . '/includes/boot.php';
require __DIR__ . '/includes/engine.php';
require __DIR__ . '/includes/openrouter.php';
header('Content-Type: application/json; charset=utf-8');

function out($d, int $code = 200): void { http_response_code($code); echo json_encode($d); exit; }

function save(int $id, Game $g): void {
    $s = $g->s;
    q('UPDATE sims SET name=?, age=?, alive=?, money=?, bank=?, health=?, state=? WHERE id=?',
        [$s['name'], $s['age'], (int)$s['alive'], $s['money'], $s['bank'], $s['health'], json_encode($s), $id]);
    $st = db()->prepare('REPLACE INTO bots (sim_id,bot_no,name,gender,age,alive,role,affinity,data) VALUES (?,?,?,?,?,?,?,?,?)');
    foreach ($g->bots as $i => $b) $st->execute([$id, $i, $b['name'], $b['gender'], $b['age'], (int)$b['alive'], $b['role'], $b['affinity'], json_encode($b)]);
    foreach ($g->logs as [$age, $msg]) q('INSERT INTO life_logs (sim_id,age,message) VALUES (?,?,?)', [$id, $age, $msg]);
}
function load(int $id, int $uid): Game {
    $row = q('SELECT state FROM sims WHERE id=? AND user_id=? FOR UPDATE', [$id, $uid])->fetch();
    if (!$row) throw new DomainException('Sim not found.');
    return new Game(json_decode($row['state'], true), loadBots($id));
}
function loadBots(int $id): array {
    $bots = [];
    foreach (q('SELECT bot_no,data FROM bots WHERE sim_id=? ORDER BY bot_no', [$id]) as $b) $bots[$b['bot_no']] = json_decode($b['data'], true);
    return $bots;
}
function detail(int $id, Game $g): array {
    $logs = q('SELECT age,message FROM life_logs WHERE sim_id=? ORDER BY id DESC LIMIT 60', [$id])->fetchAll();
    return ['id'=>$id, 'sim'=>$g->view(), 'logs'=>$logs];
}

try {
    $uid = $_SESSION['uid'] ?? 0;
    if (!$uid) out(['error'=>'Please sign in.'], 401);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF'] ?? '')) out(['error'=>'Invalid session. Reload the page and try again.'], 403);
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $a = (string)($in['action'] ?? ''); $id = (int)($in['id'] ?? 0);
    $arg = is_scalar($in['arg'] ?? '') ? (string)($in['arg'] ?? '') : '';

    if ($a === 'list') out(['sims'=>q('SELECT id,slot,name,age,alive,money,bank,health FROM sims WHERE user_id=? ORDER BY slot', [$uid])->fetchAll()]);

    $generatedQuestion = null;
    $expectedState = null;
    if ($a === 'ageup') {
        $snapshot = q('SELECT state FROM sims WHERE id=? AND user_id=?', [$id, $uid])->fetch();
        if (!$snapshot) throw new DomainException('Sim not found.');
        $snapshotState = json_decode($snapshot['state'], true);
        if (!is_array($snapshotState)) throw new RuntimeException('The saved life state is invalid.');
        $snapshotBots = loadBots($id);
        $snapshotGame = new Game($snapshotState, $snapshotBots);
        if (!$snapshotGame->s['alive']) throw new DomainException('This sim has died.');
        if ($snapshotGame->s['question'] !== null) throw new DomainException('Answer the current question first.');
        $expectedState = json_encode(['state'=>$snapshotGame->s, 'bots'=>$snapshotGame->bots], JSON_THROW_ON_ERROR);
        if ($snapshotGame->eventDueNextYear()) {
            $generatedQuestion = openrouter_generate_question($snapshotGame->s, $snapshotGame->bots);
        }
    }

    db()->beginTransaction();
    q('SELECT id FROM users WHERE id=? FOR UPDATE', [$uid]); // Prevent duplicate or concurrent actions.

    if ($a === 'create') {
        $name = trim((string)($in['name'] ?? ''));
        $slot = (int)($in['slot'] ?? 0);
        if (!preg_match("/^[\p{L} .'-]{2,40}$/u", $name)) throw new DomainException('Name must be 2 to 40 characters.');
        if ($slot < 1 || $slot > 3) throw new DomainException('You can have up to 3 sims.');
        if (q('SELECT 1 FROM sims WHERE user_id=? AND slot=?', [$uid, $slot])->fetch()) throw new DomainException('That slot is already occupied.');
        $city = in_array($in['city'] ?? '', CITIES) ? $in['city'] : pick(CITIES);
        $g = Game::create($name, ($in['gender'] ?? '') === 'P' ? 'P' : 'L', $city);
        q('INSERT INTO sims (user_id,slot,name,state) VALUES (?,?,?,?)', [$uid, $slot, $name, '{}']);
        $id = (int)db()->lastInsertId(); save($id, $g);
    } elseif ($a === 'delete') {
        q('DELETE FROM sims WHERE id=? AND user_id=?', [$id, $uid]); db()->commit(); out(['ok'=>true]);
    } elseif ($a === 'get') {
        $g = load($id, $uid);
    } elseif ($a === 'heir') {
        $old = load($id, $uid); $g = $old->heir((int)$arg);
        q('DELETE FROM bots WHERE sim_id=?', [$id]); q('DELETE FROM life_logs WHERE sim_id=?', [$id]); save($id, $g);
    } else {
        $g = load($id, $uid);
        if ($expectedState !== null) {
            $currentState = json_encode(['state'=>$g->s, 'bots'=>$g->bots], JSON_THROW_ON_ERROR);
            if (!hash_equals(hash('sha256', $expectedState), hash('sha256', $currentState))) {
                throw new DomainException('This life changed while its event was being prepared. Please try again.');
            }
        }
        $g->act($a, $arg, usd_to_idr($in['amount'] ?? 0), $generatedQuestion);
        save($id, $g);
    }
    db()->commit();
    out(detail($id, $g));
} catch (OpenRouterException $ex) {
    if (db()->inTransaction()) db()->rollBack();
    error_log('OpenRouter event generation failed: ' . $ex->getMessage());
    out(['error'=>$ex->getMessage()], 503);
} catch (DomainException $ex) {
    if (db()->inTransaction()) db()->rollBack(); // Failed actions leave the state unchanged.
    out(['error'=>$ex->getMessage()], 400);
} catch (Throwable $ex) {
    error_log($ex);
    out(['error'=>'A server error occurred. Check the database configuration.'], 500);
}

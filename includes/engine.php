<?php
require_once __DIR__ . '/data.php';

function money_usd($idr): string {
    return ($idr < 0 ? '-' : '') . '$' . number_format(abs((float)$idr) / IDR_PER_USD, 2, '.', ',');
}
function usd_cents_to_idr(int $cents): int { return $cents * intdiv(IDR_PER_USD, 100); }

function usd_to_idr($usd): int {
    if (!is_numeric($usd) || !is_finite((float)$usd) || (float)$usd < 0 || (float)$usd > 62500000) {
        throw new DomainException('Enter a valid amount in USD (up to $62,500,000.00).');
    }
    return usd_cents_to_idr((int)round((float)$usd * 100));
}
function clamp($v): int { return (int)max(0, min(100, $v)); }
function chance($pct): bool { return random_int(1, 100) <= $pct; }
function pick(array $a) { return $a[array_rand($a)]; }
function education_name(string $code): string {
    return ['SD'=>'primary school','SMP'=>'middle school','SMA'=>'high school','S1'=>"a bachelor's program",'S2'=>"a master's program"][$code] ?? $code;
}
function illness_name(string $illness): string {
    return ['Demam Berdarah'=>'Dengue Fever','Tifus'=>'Typhoid','Hipertensi'=>'High Blood Pressure',
        'Penyakit Jantung'=>'Heart Disease','Asma'=>'Asthma'][$illness] ?? $illness;
}
function role_name(string $role): string {
    return ['ayah'=>'Father','ibu'=>'Mother','saudara'=>'Sibling','anak'=>'Child','kenalan'=>'Acquaintance','teman'=>'Friend',
        'sahabat'=>'Close Friend','mantan'=>'Ex','pacar'=>'Partner','tunangan'=>'Fiance','pasangan'=>'Spouse'][$role] ?? ucfirst($role);
}

class Game {
    public array $s; public array $bots; public array $logs = [];
    public function __construct(array $s, array $bots) {
        if ((int)($s['currencyVersion'] ?? 0) < 1) {
            if (is_array($s['price'] ?? null)) {
                foreach ($s['price'] as $key => $price) $s['price'][$key] = round((float)$price * IDR_PER_USD, 2);
                if (is_array($s['stocks'] ?? null)) {
                    foreach ($s['stocks'] as $key => $shares) $s['stocks'][$key] = (float)$shares / IDR_PER_USD;
                }
            }
            $s['currencyVersion'] = 1;
        }
        $s['activityUses'] = is_array($s['activityUses'] ?? null) ? $s['activityUses'] : [];
        $s['questionHistory'] = is_array($s['questionHistory'] ?? null) ? $s['questionHistory'] : [];
        if (!array_key_exists('lastEventAge', $s)) {
            $hasEventHistory = $s['questionHistory'] || !empty($s['question']) || !empty($s['asked']);
            $s['lastEventAge'] = $hasEventHistory ? (int)($s['age'] ?? 0) : null;
        }
        $this->s = $s; $this->bots = $bots;
    }

    /* ---------- creation ---------- */
    public static function bot(string $role, int $age, ?string $g = null, ?string $last = null, int $aff = 0): array {
        $g ??= chance(50) ? 'L' : 'P';
        $p = [];
        foreach (['openness','conscientiousness','extraversion','agreeableness','neuroticism'] as $k) $p[$k] = random_int(15, 85);
        return ['name' => pick($g === 'L' ? MALE : FEMALE) . ' ' . ($last ?? pick(LAST)), 'gender' => $g, 'age' => $age, 'alive' => 1,
            'role' => $role, 'affinity' => $aff, 'p' => $p, 'looks' => random_int(20, 95), 'smarts' => random_int(20, 95),
            'money' => $age >= 20 ? random_int(1, 300) * 1000000 : 0, 'job' => $age >= 20 ? pick(array_slice(array_column(JOBS, 0), 2)) : '',
            'married' => $age > 27 && chance(40), 'years' => 0, 'used' => []];
    }

    public static function create(string $name, string $gender, string $city): Game {
        $last = pick(LAST);
        $stat = fn() => random_int(40, 90);
        $s = ['name' => $name, 'gender' => $gender, 'city' => $city, 'age' => 0, 'alive' => true, 'cause' => '',
            'money' => 0, 'bank' => 0, 'deposit' => 0, 'debt' => 0, 'credit' => 600,
            'health' => random_int(75, 100), 'happiness' => $stat(), 'smarts' => $stat(), 'looks' => $stat(), 'fitness' => $stat(),
            'activityUses' => [], 'stress' => 0, 'discipline' => 40, 'karma' => 50, 'reputation' => 50,
            'p' => ['openness'=>50,'conscientiousness'=>50,'extraversion'=>50,'agreeableness'=>50,'neuroticism'=>50],
            'skills' => ['coding'=>0,'cooking'=>0,'music'=>0,'art'=>0,'sport'=>0,'social'=>0,'business'=>0,'writing'=>0],
            'edu' => 0, 'school' => '', 'schoolYear' => 0, 'major' => '', 'grade' => 60,
            'job' => '', 'level' => 0, 'perf' => 50, 'jobYears' => 0, 'worked' => 0, 'pension' => 0,
            'jail' => 0, 'record' => 0, 'illness' => '', 'addict' => 0, 'license' => false, 'prenup' => false,
            'assets' => [], 'stocks' => [], 'price' => array_fill_keys(array_keys(STOCKS), 100 * IDR_PER_USD), 'currencyVersion' => 1,
            'question' => null, 'asked' => [], 'questionHistory' => [], 'lastEventAge' => null, 'once' => []];
        $g = new Game($s, []);
        $g->bots[] = self::bot('ayah', random_int(24, 40), 'L', $last, random_int(65, 95));
        $g->bots[] = self::bot('ibu', random_int(22, 38), 'P', $last, random_int(70, 100));
        if (chance(50)) $g->bots[] = self::bot('saudara', random_int(1, 8), null, $last, random_int(40, 80));
        for ($i = 0; $i < 12; $i++) $g->bots[] = self::bot('kenalan', random_int(0, 8), null, null, random_int(0, 20));
        for ($i = 0; $i < 30; $i++) $g->bots[] = self::bot('kenalan', random_int(9, 60), null, null, random_int(0, 15));
        $g->log("You were born in $city. Your name is $name.");
        return $g;
    }

    public function log(string $m): void { $this->logs[] = [$this->s['age'], mb_substr($m, 0, 250)]; }
    private function need(bool $ok, string $msg): void { if (!$ok) throw new DomainException($msg); }
    private function pay(int $amt): void {
        $this->need($this->s['money'] + $this->s['bank'] >= $amt, 'Not enough money. You need ' . money_usd($amt));
        $c = min($this->s['money'], $amt); $this->s['money'] -= $c; $this->s['bank'] -= $amt - $c;
    }
    private function once(string $k): void { $this->need(empty($this->s['once'][$k]), 'You have already done this this year.'); $this->s['once'][$k] = 1; }
    private function activityEffects(array $effects, int $repeats): void {
        foreach ($effects as $key => $value) {
            if ($value > 0) {
                $effects[$key] = (int)floor($value * 0.5 ** $repeats);
                if ($effects[$key] === 0) unset($effects[$key]);
            }
        }
        $this->effects($effects);
    }

    public function effects(array $fx): void {
        foreach ($fx as $k => $v) {
            if (str_starts_with($k, 'p.')) { $k = substr($k, 2); $this->s['p'][$k] = clamp($this->s['p'][$k] + $v); }
            elseif (str_starts_with($k, 's.')) {
                $k = substr($k, 2); // High discipline makes skills improve faster.
                $this->s['skills'][$k] = clamp($this->s['skills'][$k] + $v + ($this->s['discipline'] > 70 ? 1 : 0));
            }
            elseif ($k === 'money') { $this->s['money'] += $v; if ($this->s['money'] < 0) { $this->s['bank'] += $this->s['money']; $this->s['money'] = 0;
                if ($this->s['bank'] < 0) { $this->s['debt'] -= $this->s['bank']; $this->s['bank'] = 0; } } }
            elseif ($k === 'addict') $this->s['addict'] = min(100, $this->s['addict'] + 20);
            else $this->s[$k] = clamp($this->s[$k] + $v);
        }
    }

    public function traits(): array {
        $s = $this->s; $p = $s['p']; $t = [];
        $rules = ['Creative'=>$p['openness']>=68,'Disciplined'=>$p['conscientiousness']>=68,'Careless'=>$p['conscientiousness']<=32,
            'Extrovert'=>$p['extraversion']>=65,'Introvert'=>$p['extraversion']<=35,'Kind'=>$p['agreeableness']>=68,
            'Stubborn'=>$p['agreeableness']<=32,'Anxious'=>$p['neuroticism']>=65,'Calm'=>$p['neuroticism']<=35,
            'Genius'=>$s['smarts']>=90,'Attractive'=>$s['looks']>=88,'Athletic'=>$s['fitness']>=85,'Generous'=>$s['karma']>=80,
            'Cunning'=>$s['karma']<=20,'Famous'=>$s['reputation']>=85,'Addicted'=>$s['addict']>=40];
        foreach ($rules as $n => $on) if ($on) $t[] = $n;
        return $t ?: ['Still developing'];
    }
    public function hobbies(): array {
        $names = ['coding'=>'Coding','cooking'=>'Cooking','music'=>'Music','art'=>'Art','sport'=>'Sports','social'=>'Socializing','business'=>'Business','writing'=>'Writing'];
        $k = $this->s['skills']; arsort($k);
        return array_map(fn($x) => $names[$x], array_keys(array_slice(array_filter($k, fn($v) => $v >= 15), 0, 3)));
    }
    public function netWorth(): int {
        $n = $this->s['money'] + $this->s['bank'] + $this->s['deposit'] - $this->s['debt'];
        foreach ($this->s['assets'] as $a) $n += $a['value'] - $a['loan'];
        foreach ($this->s['stocks'] as $k => $u) $n += (int)($u * $this->s['price'][$k]);
        return (int)$n;
    }
    private function find(string ...$roles): array { return array_keys(array_filter($this->bots, fn($b) => $b['alive'] && in_array($b['role'], $roles))); }
    private function partner(): ?int { return $this->find('pacar','tunangan','pasangan')[0] ?? null; }
    public function compat(array $b): int {
        $d = 0; foreach ($this->s['p'] as $k => $v) $d += abs($v - $b['p'][$k]);
        return clamp(100 - $d / 4);
    }
    private function romanceAgeAllowed(array $b): bool {
        $age = $this->s['age']; $otherAge = $b['age'];
        if ($age < 14 || $otherAge < 14) return false;
        if ($age < 18) return $otherAge < 18 && abs($age - $otherAge) <= 2;
        return $otherAge >= 18;
    }
    private function romanceBlock(array $b): string {
        if (!in_array($b['role'], ['kenalan','teman','sahabat','mantan'])) return 'Family members cannot be romantic partners.';
        if (!$this->romanceAgeAllowed($b)) {
            if ($this->s['age'] < 14 || $b['age'] < 14) return 'Romance is unavailable before age 14.';
            return $this->s['age'] < 18 ? 'Teenagers can only date peers within two years.' : 'Adults can only date adults.';
        }
        if ($this->partner() !== null) return 'You already have a partner.';
        if (!empty($b['married'])) return 'This person is married.';
        if (($b['romanceCooldownUntil'] ?? 0) > $this->s['age']) return 'Wait until next year before trying again.';
        return '';
    }

    /* ---------- advancing a year ---------- */
    public function eventDueNextYear(): bool {
        $lastEventAge = $this->s['lastEventAge'];
        return $lastEventAge === null || (int)$this->s['age'] + 1 - (int)$lastEventAge >= 2;
    }

    public function ageUp(?array $generatedQuestion = null): void {
        $this->need($this->s['alive'], 'This sim has died.');
        $this->need($this->s['question'] === null, 'Answer the current question first.');
        $this->need($this->eventDueNextYear() === is_array($generatedQuestion), 'An AI-generated event is only required every two years.');
        if ($generatedQuestion !== null) $this->need(
            ($generatedQuestion['source'] ?? '') === 'openrouter'
                && is_string($generatedQuestion['q'] ?? null) && is_array($generatedQuestion['a'] ?? null)
                && count($generatedQuestion['a']) === 3 && is_array($generatedQuestion['effects'] ?? null)
                && count($generatedQuestion['effects']) === 3 && is_array($generatedQuestion['outcomes'] ?? null)
                && count($generatedQuestion['outcomes']) === 3,
            'A valid AI-generated event is required to advance the year.'
        );
        $s = &$this->s;
        $s['age']++; $age = $s['age']; $s['once'] = []; $s['activityUses'] = [];
        $this->log("Age $age");
        $this->yearSchool(); $this->yearWork(); $this->yearMoney(); $this->yearBots(); $this->yearHealth();
        if (!$s['alive']) return;
        if ($generatedQuestion !== null) {
            $s['question'] = $generatedQuestion;
            $s['questionHistory'][] = $generatedQuestion['q'];
            $s['lastEventAge'] = $age;
            $this->log('Life event: ' . $generatedQuestion['q']);
        }
    }

    private function yearSchool(): void {
        $s = &$this->s; $age = $s['age'];
        if ($s['jail'] > 0) return;
        if ($age === 6) { $s['school'] = 'SD'; $s['schoolYear'] = 0; $this->log('You started primary school.'); return; }
        if ($s['school'] === '') return;
        $s['schoolYear']++;
        $s['grade'] = clamp($s['grade'] + ($s['smarts'] - 60) / 8 + ($s['discipline'] - 50) / 10 + random_int(-6, 5));
        $s['smarts'] = clamp($s['smarts'] + ($s['grade'] > 60 ? 1 : 0));
        $len = ['SD'=>6,'SMP'=>3,'SMA'=>3,'S1'=>4,'S2'=>2][$s['school']];
        if ($s['schoolYear'] < $len) return;
        if ($s['grade'] < 35) { $s['schoolYear']--; $this->log('Your grades are too low, so you have to repeat the year.'); $s['grade'] += 15; return; }
        $done = $s['school']; $s['edu'] = ['SD'=>1,'SMP'=>2,'SMA'=>3,'S1'=>4,'S2'=>5][$done]; $s['schoolYear'] = 0;
        $s['school'] = ['SD'=>'SMP','SMP'=>'SMA'][$done] ?? '';
        $this->log("You graduated from " . education_name($done) . ($s['school'] ? " and moved on to " . education_name($s['school']) . '.' : '.'));
    }

    private function yearWork(): void {
        $s = &$this->s;
        if ($s['pension']) { $s['bank'] += $s['pension']; $this->log('Pension payment received: ' . money_usd($s['pension'])); }
        if ($s['job'] === '') return;
        $pay = $this->salary(); $tax = (int)($pay * ($pay > 250000000 ? .2 : ($pay > 60000000 ? .1 : .03)));
        $s['bank'] += $pay - $tax; $s['jobYears']++; $s['worked']++;
        $s['perf'] = clamp($s['perf'] + ($s['discipline'] - 50) / 8 + ($s['health'] - 60) / 15 - ($s['stress'] > 70 ? 8 : 0) + random_int(-7, 7));
        $s['stress'] = clamp($s['stress'] + 6 + $s['level'] * 2);
        $this->log('Take-home pay: ' . money_usd($pay - $tax) . ' (tax: ' . money_usd($tax) . ')');
        if ($s['perf'] < 15 && chance(60)) { $this->log('You were fired for poor performance.'); $s['job'] = ''; $s['happiness'] = clamp($s['happiness'] - 20); }
        elseif ($s['perf'] > 70 && $s['level'] < 4 && $s['jobYears'] >= 2 && chance(40)) { $s['level']++; $s['jobYears'] = 0; $s['perf'] = 55; $this->log('Promotion! You are now ' . LEVELS[$s['level']] . '.'); }
    }
    public function salary(): int { return $this->s['job'] === '' ? 0 : (int)(JOBS[$this->s['job']][7] * (1 + $this->s['level'] * .45)); }

    private function yearMoney(): void {
        $s = &$this->s; $age = $s['age'];
        $s['bank'] = (int)($s['bank'] * 1.02); $s['deposit'] = (int)($s['deposit'] * 1.05);
        $hasHome = false;
        foreach ($s['assets'] as $i => &$a) {
            [$name, $cat, , $upkeep, $trend, $joy] = SHOP[$a['code']];
            $a['value'] = (int)($a['value'] * (100 + $trend + random_int(-3, 3)) / 100);
            $a['cond'] = max(0, $a['cond'] - ($cat === 'Jewelry' ? 1 : random_int(3, 9)));
            $s['happiness'] = clamp($s['happiness'] + intdiv($joy, 2));
            if ($upkeep) $this->effects(['money' => -$upkeep]);
            if ($cat === 'Property') { $hasHome = true; if ($a['rented']) { $r = (int)($a['value'] * .06); $s['bank'] += $r; $this->log("Rent from $name: " . money_usd($r)); } }
            if ($cat === 'Business') {
                $profit = (int)($a['value'] * (random_int(-18, 30) + $s['skills']['business'] / 5) / 100);
                $this->effects(['money' => $profit]); $this->log(($profit >= 0 ? 'Profit from ' : 'Loss from ') . "$name: " . money_usd($profit));
            }
            if ($a['loan'] > 0) {
                $inst = min($a['loan'], $a['inst']); $interest = (int)($a['loan'] * .07);
                if ($s['money'] + $s['bank'] >= $inst + $interest) { $this->pay($inst + $interest); $a['loan'] -= $inst; $s['credit'] = min(850, $s['credit'] + 8); }
                else { $s['credit'] = max(300, $s['credit'] - 60); $a['missed']++; $this->log("You missed a payment on $name."); }
                if ($a['missed'] >= 3) { $this->log("The bank repossessed $name."); unset($s['assets'][$i]); continue; }
            }
            if ($a['cond'] <= 0) { $this->log("$name was destroyed or lost."); unset($s['assets'][$i]); }
        }
        unset($a); $s['assets'] = array_values($s['assets']);
        if ($age >= 22 && $s['jail'] === 0) $this->effects(['money' => -(($hasHome ? 12 : 24) * 1000000)]);
        if ($s['debt'] > 0) { $s['debt'] = (int)($s['debt'] * 1.12); $s['stress'] = clamp($s['stress'] + 5); $s['credit'] = max(300, $s['credit'] - 10); }
        foreach (STOCKS as $k => [, $mean, $vol]) $s['price'][$k] = round(max(5, $s['price'][$k] * (100 + $mean + random_int(-$vol, $vol)) / 100), 2);
    }

    private function yearBots(): void {
        $s = &$this->s;
        foreach ($this->bots as $i => &$b) {
            if (!$b['alive']) continue;
            $b['age']++; $b['used'] = [];
            if ($b['age'] > 60 && chance((int)(($b['age'] - 60) / 3))) {
                $b['alive'] = 0;
                if ($b['role'] !== 'kenalan') {
                    $this->log("{$b['name']} (" . role_name($b['role']) . ') died.'); $s['happiness'] = clamp($s['happiness'] - 18);
                    if (in_array($b['role'], ['ayah','ibu','pasangan']) && $b['money'] > 0) { $s['bank'] += (int)($b['money'] / 2); $this->log('You inherited ' . money_usd($b['money'] / 2)); }
                }
                continue;
            }
            if ($b['age'] >= 22 && $b['job'] === '') $b['job'] = pick(array_slice(array_column(JOBS, 0), 2));
            if ($b['job'] !== '') $b['money'] += random_int(-5, 30) * 1000000;
            if (in_array($b['role'], ['teman','sahabat','mantan','saudara','anak'])) $b['affinity'] = clamp($b['affinity'] - random_int(0, 4));
            if (in_array($b['role'], ['pacar','tunangan','pasangan'])) {
                $b['years']++;
                $b['affinity'] = clamp($b['affinity'] + ($this->compat($b) - 65) / 6 + ($s['stress'] > 70 ? -6 : 0) + ($s['money'] + $s['bank'] <= 0 && $s['age'] > 21 ? -6 : 0) + random_int(-7, 3));
                if ($b['affinity'] < 20 && chance(55)) {
                    if ($b['role'] === 'pasangan') $this->divorce($i, "{$b['name']} filed for divorce.");
                    else { $b['role'] = 'mantan'; $this->log("{$b['name']} broke up with you."); $s['happiness'] = clamp($s['happiness'] - 20); }
                } elseif ($b['affinity'] < 45 && chance(12)) { $this->log("You hear that {$b['name']} is cheating on you."); $b['affinity'] = clamp($b['affinity'] - 15); $s['happiness'] = clamp($s['happiness'] - 15); }
            }
        }
        unset($b);
        foreach ($this->find('teman','sahabat') as $i) if ($this->bots[$i]['affinity'] < 20) $this->bots[$i]['role'] = 'kenalan';
        if (chance(50) && count($this->bots) < 120) $this->bots[] = self::bot('kenalan', max(0, $s['age'] + random_int(-5, 5)), null, null, random_int(5, 25));
    }

    private function yearHealth(): void {
        $s = &$this->s; $age = $s['age'];
        $s['health'] = clamp($s['health'] - ($age > 50 ? random_int(1, 4) : 0) - ($s['stress'] > 75 ? 5 : 0) - intdiv($s['addict'], 15) + ($s['fitness'] > 70 ? 2 : 0));
        $s['fitness'] = clamp($s['fitness'] - ($age > 30 ? 2 : 0));
        $s['stress'] = clamp($s['stress'] - 8 + intdiv($s['p']['neuroticism'] - 50, 10));
        $s['happiness'] = clamp($s['happiness'] + ($s['stress'] > 60 ? -6 : 1) + ($s['health'] < 40 ? -6 : 0));
        if ($age < 40) $s['health'] = clamp($s['health'] + 3); // Natural recovery while young.
        if ($s['illness'] !== '') {
            $acute = in_array($s['illness'], ['Flu','Dengue Fever','Typhoid','Demam Berdarah','Tifus']);
            if ($age < 18 || ($acute && chance(65))) { $this->log('You recovered from ' . illness_name($s['illness']) . ($age < 18 ? ' thanks to your parents.' : '.')); $s['illness'] = ''; }
            else { $s['health'] = clamp($s['health'] - random_int(4, 9)); $this->log(illness_name($s['illness']) . ' is taking a toll on your health. Visit a doctor.'); }
        } elseif (chance(3 + intdiv($age, 8))) { $s['illness'] = pick($age > 45 ? ['Diabetes','High Blood Pressure','Heart Disease','Flu'] : ['Flu','Dengue Fever','Typhoid','Asthma']); $this->log("You came down with {$s['illness']}."); }
        if ($s['jail'] > 0) { $s['jail']--; $s['happiness'] = clamp($s['happiness'] - 8); $this->log($s['jail'] ? "You have {$s['jail']} years left in prison." : 'You were released from prison.'); }
        if ($s['health'] <= 0) $this->die($s['illness'] ? illness_name($s['illness']) : 'declining health');
        elseif ($age >= 120 || ($age > 70 && chance((int)(($age - 70) * 1.2 * (150 - $s['health']) / 100)))) $this->die('old age');
    }
    private function die(string $cause): void {
        $this->s['alive'] = false; $this->s['cause'] = $cause; $this->s['question'] = null;
        $this->log("You died at age {$this->s['age']} from $cause. Net worth: " . money_usd($this->netWorth()));
    }

    private function divorce(int $i, string $why): void {
        $s = &$this->s; $this->log($why);
        if (!$s['prenup']) { $s['bank'] = intdiv($s['bank'], 2); $s['money'] = intdiv($s['money'], 2); $s['deposit'] = intdiv($s['deposit'], 2); $this->log('Your cash and savings were split in half.'); }
        else $this->log('Your prenuptial agreement protected your assets.');
        if ($this->find('anak')) { $this->effects(['money' => -25000000]); $this->log('You paid child support of ' . money_usd(25000000)); }
        $this->bots[$i]['role'] = 'mantan'; $this->bots[$i]['married'] = false; $this->bots[$i]['affinity'] = 15;
        $s['happiness'] = clamp($s['happiness'] - 25); $s['stress'] = clamp($s['stress'] + 20); $s['prenup'] = false;
    }

    /* ---------- player actions ---------- */
    public function act(string $a, string $arg, int $amt, ?array $generatedQuestion = null): void {
        $s = &$this->s;
        $this->need($s['alive'], 'This sim has died.');
        if ($a === 'ageup') {
            $this->need($this->eventDueNextYear() === ($generatedQuestion !== null), 'An AI-generated event is only required every two years.');
            $this->ageUp($generatedQuestion);
            return;
        }
        if ($a === 'answer') {
            $this->need($s['question'] !== null, 'There is no question to answer.');
            $index = (int)$arg;
            if (is_array($s['question'])) {
                $this->need(isset($s['question']['a'][$index], $s['question']['effects'][$index], $s['question']['outcomes'][$index]), 'Invalid answer.');
                $effects = $s['question']['effects'][$index];
                $outcome = $s['question']['outcomes'][$index];
            } else {
                $choice = QUESTIONS[$s['question']][3][$index] ?? null;
                $this->need($choice !== null, 'Invalid answer.');
                $effects = $choice[1];
                $outcome = $choice[2];
            }
            $this->effects($effects); $this->log($outcome); $s['question'] = null; return;
        }
        $this->need($s['question'] === null, 'Answer the current question first.');
        $this->need($s['jail'] === 0 || in_array($a, ['jail','activity','doctor']), 'You are in prison.');
        $age = $s['age'];
        switch ($a) {
        case 'activity':
            $x = ACTS[$arg] ?? null; $this->need($x && $age >= $x[2] && $age <= $x[3], 'Not available.');
            $this->need($s['jail'] === 0 || in_array($arg, ['read','sport','meditate','study']), 'You cannot do that in prison.');
            $uses = $s['activityUses'][$arg] ?? 0;
            $this->pay($x[4]); $this->activityEffects($x[5], $uses); $s['activityUses'][$arg] = $uses + 1; $this->log($x[1] . '.'); break;
        case 'oddjob':
            if ($arg === 'chores') {
                $this->need($age >= 8 && $age < 14, 'Household chores are only available from ages 8 to 13.');
                $minCents = $age < 11 ? 50 : 100;
                $maxCents = $age < 11 ? 200 : 500;
                $task = 'helping with chores at home';
            } elseif ($arg === 'neighbor') {
                $this->need($age >= 14, 'Neighbor jobs are available from age 14.');
                $minCents = $age < 18 ? 500 : 1200;
                $maxCents = $age < 18 ? 1800 : 3500;
                $task = 'helping a neighbor';
            } elseif ($arg === 'family') {
                $this->need($age >= 14, 'Paid family tasks are available from age 14.');
                $minCents = $age < 18 ? 300 : 800;
                $maxCents = $age < 18 ? 1200 : 2500;
                $task = 'helping your family';
            } else {
                $this->need(false, 'That task is not available.');
                break;
            }
            $this->once('oddjob_' . $arg);
            $earned = usd_cents_to_idr(random_int($minCents, $maxCents));
            $s['money'] += $earned;
            $this->effects(['discipline'=>1, 's.social'=>1]);
            $this->log('You earned ' . money_usd($earned) . ' for ' . $task . '.');
            break;
        case 'doctor':
            $cost = $s['illness'] ? 3000000 : 500000;
            if ($age >= 18) $this->pay($cost); // Parents cover medical costs for children.
            $s['health'] = clamp($s['health'] + 12);
            if ($s['illness'] && chance(75)) { $this->log('The doctor cured your ' . illness_name($s['illness']) . '.'); $s['illness'] = ''; } else $this->log('You had a checkup.');
            break;
        case 'rehab':
            $this->need($s['addict'] > 0, 'You are not addicted.'); $this->pay(10000000); $s['addict'] = 0; $this->log('You completed rehabilitation.'); break;
        case 'license':
            $this->need($age >= 17 && !$s['license'], 'You must be at least 17 and not already have a license.'); $this->once('license'); $this->pay(500000);
            if (chance(40 + intdiv($s['smarts'], 2))) { $s['license'] = true; $this->log('You passed your driving test.'); } else $this->log('You failed your driving test.');
            break;
        case 'lottery':
            $this->need($age >= 18, 'You must be at least 18.'); $this->pay(100000);
            if (random_int(1, 500) === 1) { $s['money'] += 500000000; $this->log('JACKPOT: $31,250.00!'); } else $this->log('No luck this time.');
            break;
        case 'crime':
            $c = ['shoplift'=>['Shoplifting',70,300000,1500000,1],'burglary'=>['Burglary',45,5000000,60000000,4],'fraud'=>['Online fraud',55,10000000,120000000,3]][$arg] ?? null;
            $this->need($c && $age >= 14, 'Not available.'); $this->effects(['karma'=>-12]);
            if (chance($c[1])) { $g = random_int($c[2], $c[3]); $s['money'] += $g; $this->log("$c[0] succeeded: " . money_usd($g)); }
            else { $s['jail'] = random_int(1, $c[4]); $s['record']++; $s['job'] = ''; $s['school'] = ''; $this->effects(['reputation'=>-30,'happiness'=>-25]); $this->log("You were caught $c[0]. You were sentenced to {$s['jail']} years in prison."); }
            break;
        case 'jail':
            $this->need($s['jail'] > 0, 'You are not in prison.'); $this->once('jail');
            if (chance(30 + intdiv($s['karma'], 4))) { $s['jail'] = max(0, $s['jail'] - 1); $this->log('Good behavior reduced your sentence.'); } else $this->log('Your parole request was denied.');
            break;

        /* education and career */
        case 'university':
            $this->need(isset(MAJORS[$arg]) && $age >= 17 && $s['edu'] >= 3 && $s['school'] === '', 'You do not meet the university requirements.');
            $this->once('apply');
            $this->need($arg !== 'kedokteran' || $s['smarts'] >= 70, 'Medicine requires a Smarts score of at least 70.');
            $scholar = $s['smarts'] >= 85; if (!$scholar) $this->pay($arg === 'kedokteran' ? 120000000 : 40000000);
            $s['school'] = 'S1'; $s['schoolYear'] = 0; $s['major'] = $arg; $this->log('You started a ' . MAJORS[$arg] . ' degree' . ($scholar ? ' on a scholarship.' : '.')); break;
        case 'master':
            $this->need($s['edu'] === 4 && $s['school'] === '', "You need a bachelor's degree."); $this->pay(80000000); $s['school'] = 'S2'; $s['schoolYear'] = 0; $this->log("You started a master's degree."); break;
        case 'dropout':
            $this->need(in_array($s['school'], ['SMA','S1','S2']) && $age >= 16, 'You cannot drop out right now.'); $this->log('You left ' . education_name($s['school']) . '.'); $s['school'] = ''; break;
        case 'apply':
            $j = JOBS[$arg] ?? null; $this->need((bool)$j, 'That job does not exist.');
            $why = $this->jobBlock($arg); $this->need($why === '', $why); $this->once("apply_$arg");
            $score = 55 + ($s['smarts'] - 50) / 3 + ($s['looks'] - 50) / 6 + $s['skills']['social'] / 5 - $s['record'] * 20;
            if (chance((int)$score)) { $s['job'] = $arg; $s['level'] = 0; $s['jobYears'] = 0; $s['perf'] = 55; $this->log("You were hired as a $j[0]."); }
            else $this->log("Your application for $j[0] was rejected.");
            break;
        case 'workhard':
            $this->need($s['job'] !== '', 'You do not have a job.'); $s['perf'] = clamp($s['perf'] + 10); $this->effects(['stress'=>10,'discipline'=>2]); $this->log('You worked extra hard.'); break;
        case 'raise':
            $this->need($s['job'] !== '', 'You do not have a job.'); $this->once('raise');
            if ($s['level'] < 4 && chance($s['perf'] - 45)) { $s['level']++; $this->log('Your promotion request was approved.'); } else { $s['perf'] = clamp($s['perf'] - 6); $this->log('Your manager turned down your request.'); }
            break;
        case 'quit':
            $this->need($s['job'] !== '', 'You do not have a job.'); $s['job'] = ''; $this->log('You resigned.'); break;
        case 'retire':
            $this->need($age >= 55 && $s['job'] !== '', 'You can retire at 55 while you are still employed.'); $s['pension'] = (int)($this->salary() * min(.7, .1 + $s['worked'] * .02)); $s['job'] = ''; $this->log('You officially retired.'); break;

        /* assets */
        case 'buy': case 'buycredit':
            $x = SHOP[$arg] ?? null; $this->need((bool)$x, 'That item does not exist.');
            [$name, $cat, $price] = $x;
            $this->need($cat === 'Goods' || $cat === 'Pet' || $age >= 18, 'You must be at least 18.');
            $this->need($cat !== 'Vehicle' || $s['license'], "You need a driver's license (Activity menu).");
            $this->need(count($s['assets']) < 30, 'You already own too many assets.');
            $loan = 0;
            if ($a === 'buycredit') {
                $this->need(in_array($cat, ['Vehicle','Property']), 'This item cannot be financed.');
                $this->need($s['credit'] >= 600 && $this->salary() > 0, 'Financing requires a job and a credit score of at least 600.');
                $loan = (int)($price * .8);
                $debtNow = array_sum(array_column($s['assets'], 'inst'));
                $this->need($debtNow + intdiv($loan, 10) <= $this->salary() * .6, 'Payments would exceed 60% of your salary.');
            }
            $this->pay($price - $loan);
            $s['assets'][] = ['code'=>$arg,'value'=>$price,'cond'=>100,'loan'=>$loan,'inst'=>intdiv($loan, 10),'missed'=>0,'rented'=>false];
            $s['happiness'] = clamp($s['happiness'] + $x[5]); $this->log("You bought $name" . ($loan ? ' with financing.' : '.')); break;
        case 'sell': case 'repair': case 'rent': case 'payoff':
            $i = (int)$arg; $this->need(isset($s['assets'][$i]), 'That asset does not exist.');
            $it = &$s['assets'][$i]; $name = SHOP[$it['code']][0];
            if ($a === 'sell') {
                $net = (int)($it['value'] * (.5 + $it['cond'] / 200)) - $it['loan'];
                $this->effects(['money' => $net]); $this->log("You sold $name for a net " . money_usd($net)); unset($it); array_splice($s['assets'], $i, 1);
            } elseif ($a === 'repair') {
                $this->need($it['cond'] < 100, 'It is already in perfect condition.'); $this->pay((int)($it['value'] * (100 - $it['cond']) / 1000)); $it['cond'] = 100; $this->log("$name was repaired.");
            } elseif ($a === 'rent') {
                $this->need(SHOP[$it['code']][1] === 'Property', 'Only properties can be rented.'); $it['rented'] = !$it['rented']; $this->log($it['rented'] ? "$name is now rented out." : "$name is no longer rented out.");
            } else { $this->need($it['loan'] > 0, 'There are no payments due.'); $this->pay($it['loan']); $it['loan'] = 0; $it['inst'] = 0; $this->log("$name is paid off."); }
            break;

        /* finances */
        case 'deposit': case 'withdraw': case 'lock': case 'unlock': case 'loan': case 'repay':
            $this->need($amt > 0 && $amt <= 1000000000000, 'Enter a valid amount.');
            if ($a === 'deposit') { $this->need($s['money'] >= $amt, 'Not enough cash.'); $s['money'] -= $amt; $s['bank'] += $amt; }
            if ($a === 'withdraw') { $this->need($s['bank'] >= $amt, 'Insufficient balance.'); $s['bank'] -= $amt; $s['money'] += $amt; }
            if ($a === 'lock') { $this->need($s['bank'] >= $amt, 'Insufficient balance.'); $s['bank'] -= $amt; $s['deposit'] += $amt; }
            if ($a === 'unlock') { $this->need($s['deposit'] >= $amt, 'Insufficient deposit balance.'); $s['deposit'] -= $amt; $s['bank'] += (int)($amt * .98); }
            if ($a === 'loan') { $max = max(0, (int)($this->salary() * 2 * ($s['credit'] - 300) / 300) - $s['debt']); $this->need($age >= 18 && $amt <= $max, 'Your maximum loan is ' . money_usd($max)); $s['debt'] += $amt; $s['bank'] += $amt; }
            if ($a === 'repay') { $amt = min($amt, $s['debt']); $this->need($amt > 0, 'You have no debt.'); $this->pay($amt); $s['debt'] -= $amt; $s['credit'] = min(850, $s['credit'] + ($s['debt'] ? 0 : 20)); }
            $this->log(['deposit'=>'Deposited','withdraw'=>'Withdrew','lock'=>'Added to time deposit','unlock'=>'Withdrew from time deposit','loan'=>'Borrowed','repay'=>'Repaid debt'][$a] . ' ' . money_usd($amt)); break;
        case 'invest':
            $this->need(isset(STOCKS[$arg]) && $age >= 18 && $amt >= 100000 && $amt <= 1000000000000, 'Invest at least $6.25. You must be 18 or older.');
            $this->pay($amt); $s['stocks'][$arg] = ($s['stocks'][$arg] ?? 0) + $amt / $s['price'][$arg]; $this->log('Invested in ' . STOCKS[$arg][0] . ': ' . money_usd($amt)); break;
        case 'divest':
            $this->need(!empty($s['stocks'][$arg]), 'You do not own any.'); $v = (int)($s['stocks'][$arg] * $s['price'][$arg]); unset($s['stocks'][$arg]); $s['bank'] += $v; $this->log('Sold ' . STOCKS[$arg][0] . ': ' . money_usd($v)); break;

        case 'adopt':
            $this->need($age >= 25, 'You must be at least 25.'); $this->once('adopt'); $this->pay(30000000);
            $this->bots[] = self::bot('anak', random_int(0, 8), null, null, 60); $this->log('You adopted ' . end($this->bots)['name'] . '.'); break;
        default:
            $this->social($a, (int)$arg);
        }
    }

    public function jobBlock(string $code): string {
        $s = $this->s; [, $age, $edu, $major, $sm, $skill, $lvl] = JOBS[$code];
        if ($s['age'] < $age) return "Minimum age: $age";
        if ($s['edu'] < $edu) return 'Education: ' . ['','No diploma','Primary School','Middle School','High School',"Bachelor's Degree","Master's Degree"][$edu] . ' or higher';
        if ($major && $s['major'] !== $major) return 'Major: ' . MAJORS[$major];
        if ($s['smarts'] < $sm) return "Minimum Smarts score: $sm";
        if ($skill && $s['skills'][$skill] < $lvl) return "Minimum $skill skill level: $lvl";
        if ($s['school'] && $age > 17) return 'Finish school or drop out first';
        return '';
    }

    /* ---------- social interactions ---------- */
    public function options(array $b): array {
        $age = $this->s['age']; $r = $b['role']; $o = ['chat'=>'Talk','compliment'=>'Compliment','hangout'=>'Hang out','gift'=>'Give a gift','insult'=>'Insult'];
        if (in_array($r, ['ayah','ibu']) && $age >= 5) $o['askmoney'] = $age < 14 ? 'Ask for an allowance' : 'Ask for financial help';
        if (in_array($r, ['kenalan','teman','sahabat','mantan'])) {
            if ($r === 'kenalan') $o['befriend'] = 'Ask to be friends';
            if ($r === 'mantan') $o['befriend'] = 'Become friends again';
            if ($this->romanceAgeAllowed($b)) {
                $o['flirt'] = 'Flirt';
                if (in_array($r, ['teman','sahabat'])) $o['confess'] = 'Declare Feelings';
                else $o['date'] = 'Ask them out';
            }
        }
        if ($r === 'pacar' && $age >= 18 && $b['age'] >= 18) $o['propose'] = 'Propose';
        if ($r === 'tunangan') { $o['marry_simple'] = 'Simple wedding ($937.50)'; $o['marry_grand'] = 'Grand wedding ($12,500.00)'; $o['marry_prenup'] = 'Wedding with prenup ($1,562.50)'; }
        if (in_array($r, ['pacar','tunangan','pasangan'])) { $o['therapy'] = 'Couples counseling'; if ($age >= 18 && $b['age'] >= 18) $o['baby'] = 'Try for a child'; $o[$r === 'pasangan' ? 'divorce' : 'breakup'] = $r === 'pasangan' ? 'Divorce' : 'Break up'; }
        return $o;
    }

    private function social(string $a, int $i): void {
        $s = &$this->s;
        $this->need(isset($this->bots[$i]) && $this->bots[$i]['alive'], 'Person not found.');
        $b = &$this->bots[$i];
        $this->need(isset($this->options($b)[$a]), 'That action is not available.');
        $this->need($s['age'] >= 3, 'You are too young.');
        $b['used'] = $b['used'] ?? [];
        $this->need(!in_array($a, $b['used']), 'You have already done this with this person this year.');
        if (in_array($a, ['date','confess'])) {
            $reason = $this->romanceBlock($b);
            $this->need($reason === '', $reason);
        }
        if ($a === 'flirt') $this->need(!$b['married'], 'This person is married.');
        $b['used'][] = $a;
        $n = $b['name']; $fit = $this->compat($b);
        $add = function (int $v) use (&$b) { $b['affinity'] = clamp($b['affinity'] + $v); };
        switch ($a) {
        case 'chat': $add(intdiv($fit - 35, 8) + random_int(0, 5)); $this->effects(['s.social'=>2]); $this->log("You talked with $n."); break;
        case 'compliment': $add(random_int(2, 9)); $this->log("You complimented $n."); break;
        case 'hangout': if ($s['age'] >= 15) $this->pay(250000); $add(random_int(5, 12) + intdiv($fit - 60, 10)); $this->effects(['happiness'=>5,'stress'=>-6,'p.extraversion'=>1]); $this->log("You hung out with $n."); break;
        case 'gift': $this->pay(1000000); $add(random_int(8, 16)); $this->effects(['karma'=>2]); $this->log("You gave $n a gift."); break;
        case 'insult': $add(-random_int(15, 30)); $this->effects(['karma'=>-5,'p.agreeableness'=>-2]); $this->log("You insulted $n.");
            if (chance(15)) { $this->effects(['health'=>-8,'reputation'=>-5]); $this->log("$n hit back, and you got into a fight."); } break;
        case 'askmoney':
            if (chance($b['affinity'] - 30)) {
                $age = $s['age'];
                $cents = $age < 14 ? random_int(100, 1000) : ($age < 18 ? random_int(500, 2500) : random_int(2500, 10000));
                $m = usd_cents_to_idr($cents); $s['money'] += $m;
                $this->log("$n gave you " . money_usd($m));
            } else $this->log("$n refused to give you money.");
            $add(-6); break;
        case 'befriend': if (chance($b['affinity'] + intdiv($fit, 2) + intdiv($s['skills']['social'], 3))) { $b['role'] = 'teman'; $add(25); $this->log("$n is now your friend."); } else $this->log("$n is not ready to be friends."); break;
        case 'flirt':
            if (chance(intdiv($s['looks'] + $fit, 2) - ($b['married'] ? 45 : 0))) { $add(random_int(8, 16)); $this->log("$n blushed at your flirting."); } else { $add(-8); $this->log("$n felt uncomfortable."); }
            if (($p = $this->partner()) !== null && chance(35)) { $this->bots[$p]['affinity'] = clamp($this->bots[$p]['affinity'] - 30); $this->log("{$this->bots[$p]['name']} caught you flirting with someone else."); }
            break;
        case 'date':
            $this->need($this->partner() === null, 'You already have a partner.');
            $this->need(!$b['married'], "$n is married.");
            if ($b['affinity'] >= 45 && chance(intdiv($b['affinity'] + $fit, 2))) { $b['role'] = 'pacar'; $b['years'] = 0; $s['happiness'] = clamp($s['happiness'] + 15); $this->log("You and $n are now dating."); }
            else { $add(-10); $this->log("$n turned you down" . ($b['affinity'] < 45 ? ' because you are not close enough yet.' : '.')); }
            break;
        case 'confess':
            $chancePercent = (int)round(15 + $b['affinity'] * .35 + $fit * .2 + $s['looks'] * .1
                + $s['skills']['social'] * .1 + $s['p']['agreeableness'] * .05 + random_int(-5, 5));
            if (chance(max(10, min(95, $chancePercent)))) {
                $b['role'] = 'pacar'; $b['years'] = 0; $b['married'] = false; $b['romanceCooldownUntil'] = 0;
                $s['happiness'] = clamp($s['happiness'] + 15); $this->log("You confessed your feelings to $n, and they accepted. You are now dating.");
            } else {
                $add(-8); $b['romanceCooldownUntil'] = $s['age'] + 1;
                $this->log("$n turned down your feelings. You are still friends. Wait until next year before trying again.");
            }
            break;
        case 'propose':
            $ring = array_search('ring', array_column($s['assets'], 'code'));
            $this->need($ring !== false, 'Buy a Diamond Ring in the Assets menu first.');
            if ($b['years'] >= 1 && chance($b['affinity'] - 20)) { $b['role'] = 'tunangan'; array_splice($s['assets'], $ring, 1); $this->log("$n accepted your proposal!"); }
            else { $add(-12); $this->log("$n is not ready" . ($b['years'] < 1 ? ' (you must date for at least one year).' : '.')); }
            break;
        case 'marry_simple': case 'marry_grand': case 'marry_prenup':
            if ($a === 'marry_prenup' && !chance($b['affinity'] - 10)) { $add(-15); $this->log("$n was offended by the prenuptial agreement."); break; }
            $this->pay(['marry_simple'=>15000000,'marry_grand'=>200000000,'marry_prenup'=>25000000][$a]);
            $b['role'] = 'pasangan'; $b['married'] = true; $s['prenup'] = $a === 'marry_prenup'; $add($a === 'marry_grand' ? 20 : 10);
            $this->effects(['happiness'=>20] + ($a === 'marry_grand' ? ['reputation'=>10] : [])); $this->log("You married $n."); break;
        case 'therapy': $this->pay(2000000); $add(random_int(6, 18)); $this->effects(['stress'=>-8]); $this->log("You attended couples counseling with $n."); break;
        case 'baby':
            $this->need($b['affinity'] >= 50, "$n is not ready to have a child.");
            $mom = $s['gender'] === 'P' ? $s['age'] : $b['age'];
            if ($s['gender'] !== $b['gender'] && $mom <= 48 && chance($mom < 35 ? 65 : 30)) {
                $kid = self::bot('anak', 0, null, null, 80); $this->bots[] = $kid; $this->log("Your child was born: {$kid['name']}."); $this->effects(['happiness'=>15,'stress'=>10]);
            } else $this->log('It did not work out. (You can adopt a child in the Relationships menu.)');
            break;
        case 'breakup': $b['role'] = 'mantan'; $add(-35); $s['happiness'] = clamp($s['happiness'] - 12); $this->log("You broke up with $n."); break;
        case 'divorce': $this->pay(10000000); $this->divorce($i, "You divorced $n."); break;
        }
        if (isset($this->bots[$i]) && $this->bots[$i]['role'] === 'teman' && $this->bots[$i]['affinity'] >= 80) { $this->bots[$i]['role'] = 'sahabat'; $this->log("$n is now a close friend."); }
    }

    /* Continue life as a child in the next generation. */
    public function heir(int $i): Game {
        $this->need(!$this->s['alive'] && ($this->bots[$i]['role'] ?? '') === 'anak' && $this->bots[$i]['alive'], 'This life cannot be continued.');
        $kid = $this->bots[$i]; $kids = count($this->find('anak'));
        $g = Game::create($kid['name'], $kid['gender'], $this->s['city']);
        $g->logs = [];
        $g->s['questionHistory'] = $this->s['questionHistory'] ?? [];
        $g->s['age'] = $kid['age']; $g->s['smarts'] = $kid['smarts']; $g->s['looks'] = $kid['looks']; $g->s['p'] = $kid['p'];
        $g->s['bank'] = max(0, intdiv((int)($this->netWorth() * .85), max(1, $kids)));
        $a = $kid['age'];
        $g->s['lastEventAge'] = $a > 0 ? $a : null;
        $g->s['edu'] = $a >= 18 ? 3 : ($a >= 15 ? 2 : ($a >= 12 ? 1 : 0));
        if ($a >= 6 && $a < 18) { $g->s['school'] = $a < 12 ? 'SD' : ($a < 15 ? 'SMP' : 'SMA'); $g->s['schoolYear'] = $a < 12 ? $a - 6 : ($a - 12) % 3; }
        $g->bots = array_values(array_filter($g->bots, fn($b) => !in_array($b['role'], ['ayah','ibu','saudara'])));
        foreach ($this->bots as $j => $b) if ($j !== $i && $b['alive'] && in_array($b['role'], ['pasangan','anak'])) {
            $b['role'] = $b['role'] === 'anak' ? 'saudara' : ($b['gender'] === 'L' ? 'ayah' : 'ibu'); $b['affinity'] = 70; $b['used'] = []; $g->bots[] = $b;
        }
        $g->log("You continue your family as {$kid['name']}, with an inheritance of " . money_usd($g->s['bank']) . '.');
        return $g;
    }

    /* ---------- server-rendered menus ---------- */
    public function menus(): array {
        $s = $this->s; $age = $s['age'];
        $item = fn($t, $d = '', $btn = []) => ['t'=>$t, 'd'=>$d, 'b'=>$btn];
        $btn = function($label, $a, $arg = '', $ask = false, $disabledReason = '') use ($s) {
            $socialActions = ['chat','compliment','hangout','gift','insult','askmoney','befriend','flirt','date','confess',
                'propose','marry_simple','marry_grand','marry_prenup','therapy','baby','breakup','divorce'];
            if ($disabledReason === '' && $s['question'] !== null) $disabledReason = 'Answer the current event first.';
            if ($disabledReason === '' && $s['jail'] > 0 && !in_array($a, ['ageup','answer','jail','activity','doctor'])) $disabledReason = 'Unavailable while in prison.';
            if ($disabledReason === '' && $s['jail'] > 0 && $a === 'activity' && !in_array($arg, ['read','sport','meditate','study'])) $disabledReason = 'Unavailable while in prison.';
            if ($disabledReason === '' && $s['age'] < 3 && in_array($a, $socialActions)) $disabledReason = 'You must be at least 3.';
            if ($disabledReason === '' && $a === 'propose' && !in_array('ring', array_column($s['assets'], 'code'))) $disabledReason = 'Buy a Diamond Ring first.';
            $requiredCost = 0;
            if ($a === 'activity' && isset(ACTS[$arg])) $requiredCost = ACTS[$arg][4];
            elseif ($a === 'doctor' && $s['age'] >= 18) $requiredCost = $s['illness'] ? 3000000 : 500000;
            elseif ($a === 'rehab') $requiredCost = 10000000;
            elseif ($a === 'license') $requiredCost = 500000;
            elseif ($a === 'lottery') $requiredCost = 100000;
            elseif ($a === 'university') $requiredCost = $s['smarts'] >= 85 ? 0 : ($arg === 'kedokteran' ? 120000000 : 40000000);
            elseif ($a === 'master') $requiredCost = 80000000;
            elseif ($a === 'buy' && isset(SHOP[$arg])) $requiredCost = SHOP[$arg][2];
            elseif ($a === 'buycredit' && isset(SHOP[$arg])) $requiredCost = (int)(SHOP[$arg][2] * .2);
            elseif ($a === 'adopt') $requiredCost = 30000000;
            elseif ($a === 'gift') $requiredCost = 1000000;
            elseif ($a === 'hangout' && $s['age'] >= 15) $requiredCost = 250000;
            elseif ($a === 'therapy') $requiredCost = 2000000;
            elseif ($a === 'marry_simple') $requiredCost = 15000000;
            elseif ($a === 'marry_grand') $requiredCost = 200000000;
            elseif ($a === 'marry_prenup') $requiredCost = 25000000;
            elseif ($a === 'divorce') $requiredCost = 10000000;
            elseif ($a === 'payoff' && isset($s['assets'][(int)$arg])) $requiredCost = $s['assets'][(int)$arg]['loan'];
            elseif ($a === 'repair' && isset($s['assets'][(int)$arg])) {
                $asset = $s['assets'][(int)$arg];
                $requiredCost = (int)($asset['value'] * (100 - $asset['cond']) / 1000);
            }
            if ($disabledReason === '' && $requiredCost > $s['money'] + $s['bank']) $disabledReason = 'Not enough money.';
            return [$label, $a, (string)$arg, $ask, $disabledReason];
        };
        $m = [];

        $groups = [];
        foreach (ACTS as $k => $x) if ($age >= $x[2] && $age <= $x[3]) $groups[$x[0]][] = $item($x[1], $x[4] ? money_usd($x[4]) : 'Free', [$btn('Do it', 'activity', $k)]);
        if ($age >= 3) $groups['Health'][] = $item('Visit a doctor', $s['illness'] ?: 'Routine checkup', [$btn('Go', 'doctor')]);
        if ($s['addict']) $groups['Health'][] = $item('Rehabilitation', money_usd(10000000), [$btn('Attend', 'rehab')]);
        if ($age >= 17 && !$s['license']) $groups['Other'][] = $item('Driving test', money_usd(500000), [$btn('Take test', 'license')]);
        if ($age >= 18) $groups['Other'][] = $item('Lottery ticket', money_usd(100000), [$btn('Buy', 'lottery')]);
        if ($age >= 14) foreach (['shoplift'=>'Shoplifting','burglary'=>'Burglary','fraud'=>'Online fraud'] as $k => $n) $groups['Risky crimes'][] = $item($n, 'Could lead to prison', [$btn('Take the risk', 'crime', $k)]);
        if ($s['jail']) $groups['Prison'][] = $item('Request parole', "{$s['jail']} years remaining", [$btn('Request', 'jail')]);
        foreach ($groups as $title => $items) $m['activity'][] = ['title'=>$title, 'items'=>$items];

        $education = $s['school']
            ? 'Currently in ' . education_name($s['school']) . ' (year ' . ($s['schoolYear'] + 1) . '), grade ' . $s['grade']
            : 'Highest education: ' . ['No diploma','Primary School','Middle School','High School',"Bachelor's Degree","Master's Degree"][$s['edu']];
        $now = [$item('Education', $education . ($s['major'] ? ' · ' . MAJORS[$s['major']] : ''),
            in_array($s['school'], ['SMA','S1','S2']) && $age >= 16 ? [$btn('Drop out', 'dropout')] : [])];
        if ($s['job']) {
            $b = [$btn('Work hard', 'workhard'), $btn('Ask for promotion', 'raise'), $btn('Resign', 'quit')];
            if ($age >= 55) $b[] = $btn('Retire', 'retire');
            $now[] = $item(LEVELS[$s['level']] . ' ' . JOBS[$s['job']][0], money_usd($this->salary()) . "/year · performance {$s['perf']}%", $b);
        } elseif ($s['pension']) $now[] = $item('Retired', money_usd($s['pension']) . '/year');
        $m['work'][] = ['title'=>'Status', 'items'=>$now];
        if ($age >= 8 && $age < 14) {
            $m['work'][] = ['title'=>'Paid chores', 'items'=>[$item('Help with chores at home', 'Earn a small, age-appropriate payment. Once per year.',
                [$btn('Do chores', 'oddjob', 'chores', false, !empty($s['once']['oddjob_chores']) ? 'Already done this year.' : '')])]];
        } elseif ($age >= 14) {
            $m['work'][] = ['title'=>'Casual work', 'items'=>[
                $item('Help a neighbor', 'Take on a small task for modest pay. Once per year.',
                    [$btn('Offer help', 'oddjob', 'neighbor', false, !empty($s['once']['oddjob_neighbor']) ? 'Already done this year.' : '')]),
                $item('Help your family', 'Take on a useful task at home for modest pay. Once per year.',
                    [$btn('Offer help', 'oddjob', 'family', false, !empty($s['once']['oddjob_family']) ? 'Already done this year.' : '')])
            ]];
        }
        if ($age >= 17) {
            $u = [];
            foreach (MAJORS as $k => $n) {
                $cost = $k === 'kedokteran' ? 120000000 : 40000000;
                $why = $s['edu'] < 3 ? 'Finish high school first.' : ($s['school'] ? 'Finish your current education first.' : '');
                if ($why === '' && $k === 'kedokteran' && $s['smarts'] < 70) $why = 'Medicine requires a Smarts score of at least 70.';
                if ($why === '' && $s['edu'] >= 4) $why = "You already hold a bachelor's degree or higher.";
                if ($why === '' && $s['smarts'] < 85 && $s['money'] + $s['bank'] < $cost) $why = 'Not enough money for tuition.';
                $u[] = $item("Bachelor's in $n", money_usd($cost) . ' · scholarship available with a Smarts score of 85+',
                    [$btn('Enroll', 'university', $k, false, $why)]);
            }
            $masterReason = $s['edu'] < 4 ? "Complete a bachelor's degree first." : ($s['school'] ? 'Finish your current education first.' : '');
            if ($masterReason === '' && $s['edu'] >= 5) $masterReason = "You already hold a master's degree.";
            if ($masterReason === '' && $s['money'] + $s['bank'] < 80000000) $masterReason = 'Not enough money for tuition.';
            $u[] = $item("Master's degree", money_usd(80000000), [$btn('Enroll', 'master', '', false, $masterReason)]);
            $m['work'][] = ['title'=>'Higher education', 'items'=>$u];
        }
        $jobs = []; foreach (JOBS as $k => $j) if ($age >= 14) { $why = $this->jobBlock($k); $jobs[] = $item($j[0], money_usd($j[7]) . '/year' . ($why ? " · $why" : ''), [$btn('Apply', 'apply', $k, false, $why)]); }
        $m['work'][] = ['title'=>'Job openings', 'items'=>$jobs ?: [$item('Too young', 'Paid jobs start at age 14.')]];

        $own = [];
        foreach ($s['assets'] as $i => $a) {
            $x = SHOP[$a['code']]; $b = [$btn('Sell', 'sell', $i), $btn('Repair', 'repair', $i)];
            if ($a['cond'] >= 100) $b[1] = $btn('Repair', 'repair', $i, false, 'Already in perfect condition.');
            if ($x[1] === 'Property') $b[] = $btn($a['rented'] ? 'Stop renting' : 'Rent out', 'rent', $i);
            if ($a['loan']) $b[] = $btn('Pay off', 'payoff', $i);
            $own[] = $item($x[0], 'Value ' . money_usd($a['value']) . " · condition {$a['cond']}%" . ($a['loan'] ? ' · remaining loan ' . money_usd($a['loan']) : ''), $b);
        }
        $m['assets'][] = ['title'=>'Your assets', 'items'=>$own ?: [$item('No assets yet')]];
        $cats = [];
        foreach (SHOP as $k => $x) {
            $buyReason = count($s['assets']) >= 30 ? 'You already own the maximum of 30 assets.' : '';
            if ($buyReason === '' && !in_array($x[1], ['Goods','Pet']) && $age < 18) $buyReason = 'You must be at least 18.';
            if ($buyReason === '' && $x[1] === 'Vehicle' && !$s['license']) $buyReason = "You need a driver's license.";
            if ($buyReason === '' && $s['money'] + $s['bank'] < $x[2]) $buyReason = 'Not enough money.';
            $b = [$btn('Buy', 'buy', $k, false, $buyReason)];
            if (in_array($x[1], ['Vehicle','Property'])) {
                $loan = (int)($x[2] * .8);
                $financeReason = count($s['assets']) >= 30 ? 'You already own the maximum of 30 assets.' : '';
                if ($age < 18) $financeReason = 'You must be at least 18.';
                elseif ($s['credit'] < 600 || $this->salary() <= 0) $financeReason = 'Financing requires a job and a credit score of at least 600.';
                elseif ($s['money'] + $s['bank'] < $x[2] - $loan) $financeReason = 'Not enough money for the down payment.';
                elseif (array_sum(array_column($s['assets'], 'inst')) + intdiv($loan, 10) > $this->salary() * .6) $financeReason = 'Payments would exceed 60% of your salary.';
                $b[] = $btn('Finance (20% down)', 'buycredit', $k, false, $financeReason);
            }
            $cats[$x[1]][] = $item($x[0], money_usd($x[2]) . ($x[3] ? ' · upkeep ' . money_usd($x[3]) . '/year' : ''), $b);
        }
        foreach ($cats as $c => $items) $m['assets'][] = ['title'=>"Shop: $c", 'items'=>$items];

        $maxLoan = max(0, (int)($this->salary() * 2 * ($s['credit'] - 300) / 300) - $s['debt']);
        $m['savings'][] = ['title'=>'Accounts', 'items'=>[
            $item('Cash and savings', 'Move money between accounts.',
                [$btn('Deposit', 'deposit', '', true, $s['money'] <= 0 ? 'You have no cash to deposit.' : ''),
                 $btn('Withdraw', 'withdraw', '', true, $s['bank'] <= 0 ? 'Your savings balance is empty.' : '')]),
            $item('Time deposit (5% interest, 2% early withdrawal fee)', money_usd($s['deposit']),
                [$btn('Add funds', 'lock', '', true, $s['bank'] <= 0 ? 'Your savings balance is empty.' : ''),
                 $btn('Withdraw', 'unlock', '', true, $s['deposit'] <= 0 ? 'Your time deposit is empty.' : '')]),
            $item('Debt (12% interest) · credit score ' . $s['credit'], money_usd($s['debt']),
                [$btn('Borrow', 'loan', '', true, $age < 18 ? 'You must be at least 18.' : ($maxLoan <= 0 ? 'You do not qualify for a loan.' : '')),
                 $btn('Repay', 'repay', '', true, $s['debt'] <= 0 ? 'You have no debt to repay.' : ($s['money'] + $s['bank'] <= 0 ? 'You have no available money.' : '') )])]];
        $inv = []; foreach (STOCKS as $k => [$n]) {
            $v = (int)(($s['stocks'][$k] ?? 0) * $s['price'][$k]);
            $inv[] = $item($n, 'Price ' . money_usd($s['price'][$k]) . ' · your holdings ' . money_usd($v),
                array_merge([$btn('Buy', 'invest', $k, true, $age < 18 ? 'You must be at least 18.' : ($s['money'] + $s['bank'] < 100000 ? 'You need at least $6.25 available.' : ''))],
                    $v ? [$btn('Sell all', 'divest', $k)] : []));
        }
        $m['savings'][] = ['title'=>'Investments', 'items'=>$inv];

        $sections = ['Partners'=>['pacar','tunangan','pasangan'], 'Family'=>['ayah','ibu','saudara','anak'], 'Friends'=>['sahabat','teman'], 'Exes'=>['mantan'], 'People nearby'=>['kenalan']];
        foreach ($sections as $title => $roles) {
            $list = [];
            foreach ($this->find(...$roles) as $i) {
                $b = $this->bots[$i];
                if ($title === 'People nearby' && (abs($b['age'] - $age) > max(3, intdiv($age, 4)) || count($list) >= 15)) continue;
                $btns = []; foreach ($this->options($b) as $k => $label) {
                    $reason = in_array($k, $b['used'] ?? []) ? 'Already done with this person this year.' : '';
                    if ($reason === '' && in_array($k, ['date','confess'])) $reason = $this->romanceBlock($b);
                    elseif ($reason === '' && $k === 'flirt' && !empty($b['married'])) $reason = 'This person is married.';
                    $btns[] = $btn($label, $k, $i, false, $reason);
                }
                $list[] = $item("{$b['name']} (" . ($b['gender'] === 'L' ? 'Male' : 'Female') . ", {$b['age']})", role_name($b['role']) . " · relationship {$b['affinity']}% · compatibility {$this->compat($b)}%" . ($b['job'] ? " · {$b['job']}" : '') . ($b['married'] && $b['role'] === 'kenalan' ? ' · married' : ''), $btns);
            }
            if ($list) $m['relations'][] = ['title'=>$title, 'items'=>$list];
        }
        $m['relations'][] = ['title'=>'Children', 'items'=>[$item('Adopt a child', money_usd(30000000),
            [$btn('Adopt', 'adopt', '', false, $age < 25 ? 'You must be at least 25.' : '')])]];
        return $m;
    }

    public function view(): array {
        $s = $this->s;
        $keys = ['name','gender','city','age','alive','cause','money','bank','deposit','debt','credit','health','happiness','smarts','looks','fitness','stress','discipline','karma','reputation','p','skills','illness','jail','addict',
            'edu','school','schoolYear','major','grade','job','level','perf','jobYears','worked','pension','license','record'];
        $v = array_intersect_key($s, array_flip($keys));
        $v['traits'] = $this->traits(); $v['hobbies'] = $this->hobbies(); $v['networth'] = $this->netWorth();
        $v['career'] = [
            'education'=>['No diploma','Primary School','Middle School','High School',"Bachelor's Degree","Master's Degree"][$s['edu']],
            'currentEducation'=>$s['school'] ? education_name($s['school']) : '',
            'major'=>$s['major'] ? (MAJORS[$s['major']] ?? $s['major']) : '',
            'job'=>$s['job'] ? LEVELS[$s['level']] . ' ' . JOBS[$s['job']][0] : '',
            'salary'=>$this->salary(),'performance'=>$s['perf'],'jobYears'=>$s['jobYears'],'workedYears'=>$s['worked'],
            'pension'=>$s['pension'],'grade'=>$s['grade'],'schoolYear'=>$s['school'] ? $s['schoolYear'] + 1 : 0,
            'license'=>$s['license'],'record'=>$s['record']
        ];
        $v['assets'] = array_values(array_map(fn($a) => [
            'name'=>SHOP[$a['code']][0],'value'=>$a['value'],'cond'=>$a['cond'],'loan'=>$a['loan'],'rented'=>$a['rented']
        ], $s['assets']));
        $v['investments'] = [];
        foreach (STOCKS as $code => [$name]) {
            $units = $s['stocks'][$code] ?? 0;
            $v['investments'][] = ['name'=>$name,'shares'=>round((float)$units, 4),'value'=>(int)($units * $s['price'][$code])];
        }
        $v['people'] = array_values(array_map(fn($b) => [
            'name'=>$b['name'],'gender'=>$b['gender'],'age'=>$b['age'],'role'=>$b['role'],
            'affinity'=>$b['affinity'],'compatibility'=>$this->compat($b),'job'=>$b['job'] ?? ''
        ], array_filter($this->bots, fn($b) => $b['alive'])));
        $v['question'] = $s['question'] === null ? null : (is_array($s['question'])
            ? ['q'=>$s['question']['q'], 'a'=>$s['question']['a'], 'generated'=>($s['question']['source'] ?? '') === 'openrouter']
            : ['q'=>QUESTIONS[$s['question']][2], 'a'=>array_column(QUESTIONS[$s['question']][3], 0), 'generated'=>false]);
        $v['eventDueNextYear'] = $this->eventDueNextYear();
        $v['menus'] = $s['alive'] ? $this->menus() : [];
        $v['heirs'] = [];
        if (!$s['alive']) foreach ($this->find('anak') as $i) $v['heirs'][] = [$i, $this->bots[$i]['name'], $this->bots[$i]['age']];
        return $v;
    }
}

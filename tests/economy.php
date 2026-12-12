<?php
require_once __DIR__ . '/../includes/engine.php';
require_once __DIR__ . '/../includes/openrouter.php';

function expect(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}

function gameAtAge(int $age): Game {
    $game = Game::create('Test Player', 'L', 'Jakarta');
    $game->s['age'] = $age;
    $game->s['lastEventAge'] = $age;
    return $game;
}

expect(usd_to_idr('12.67') === 202720, 'USD input must convert to Rupiah at the configured rate.');
expect(usd_to_idr('0.01') === 160, 'The smallest accepted USD unit must convert exactly.');
expect(money_usd(202720) === '$12.67', 'Rupiah balances must format as USD with cents.');
expect(money_usd(-160000) === '-$10.00', 'Negative balances must keep their sign when formatted.');

foreach ([6, 13, 14] as $age) {
    $game = gameAtAge($age - 1);
    $game->ageUp();
    expect($game->s['age'] === $age, 'A year should advance during the income check.');
    expect($game->s['money'] === 0, "Age $age must not receive automatic cash.");
}

$child = gameAtAge(13);
expect(in_array('Paid chores', array_column($child->menus()['work'], 'title'), true), 'Children should see an age-appropriate paid chore option.');
$child->act('oddjob', 'chores', 0);
expect($child->s['money'] >= 16000 && $child->s['money'] <= 80000, 'Ages 11 to 13 should earn $1 to $5 for chores.');
expect($child->s['money'] % 160 === 0, 'Chore pay should use exact cent increments.');
try {
    $child->act('oddjob', 'chores', 0);
    throw new RuntimeException('The same chore should not pay twice in one year.');
} catch (DomainException $exception) {
    expect(str_contains($exception->getMessage(), 'already done'), 'Repeated chores should explain why they are blocked.');
}
expect(str_contains($child->jobBlock('paper'), 'Minimum age: 14'), 'Formal jobs must not be available before age 14.');
expect(in_array('Ask for an allowance', $child->options($child->bots[0]), true), 'Children should have an explicit parental allowance option.');

$youngerChild = gameAtAge(8);
$youngerChild->act('oddjob', 'chores', 0);
expect($youngerChild->s['money'] >= 8000 && $youngerChild->s['money'] <= 32000, 'Ages 8 to 10 should earn $0.50 to $2 for chores.');
try {
    gameAtAge(7)->act('oddjob', 'chores', 0);
    throw new RuntimeException('Children under age 8 should not see or use paid chores.');
} catch (DomainException $exception) {
    expect(str_contains($exception->getMessage(), 'ages 8 to 13'), 'Unavailable child chores should explain the age requirement.');
}

$teen = gameAtAge(14);
expect(in_array('Casual work', array_column($teen->menus()['work'], 'title'), true), 'Characters aged 14 and older should see casual work options.');
$teen->act('oddjob', 'neighbor', 0);
expect($teen->s['money'] >= 80000 && $teen->s['money'] <= 288000, 'Teen neighbor work should pay $5 to $18.');
expect($teen->s['money'] % 160 === 0, 'Teen pay should support cent-level amounts.');
try {
    $teen->act('oddjob', 'chores', 0);
    throw new RuntimeException('Teenagers should not use the child-only chore option.');
} catch (DomainException $exception) {
    expect(str_contains($exception->getMessage(), 'ages 8 to 13'), 'Child-only chores should reject older characters.');
}

$adult = gameAtAge(18);
$adult->act('oddjob', 'family', 0);
expect($adult->s['money'] >= 128000 && $adult->s['money'] <= 400000, 'Adult family tasks should pay $8 to $25.');

$legacy = gameAtAge(20)->s;
unset($legacy['currencyVersion']);
$legacy['price'] = ['bluechip'=>100];
$legacy['stocks'] = ['bluechip'=>2];
$migrated = new Game($legacy, []);
expect($migrated->s['price']['bluechip'] === 1600000.0, 'Legacy stock prices should migrate to USD-denominated prices.');
expect(abs($migrated->s['stocks']['bluechip'] * $migrated->s['price']['bluechip'] - 200) < 0.001, 'Migrating stock prices must preserve portfolio value.');

foreach (QUESTIONS as [$minimumAge, , , $choices]) {
    if ($minimumAge < 14) {
        foreach ($choices as [$text]) expect((bool)preg_match('/^You\b/i', $text), 'Static child choices must address the player as You.');
    }
}

$childEvent = json_encode(['question'=>'You have a hard day at school.', 'choices'=>[
    ['text'=>'You ask your teacher for help.', 'effects'=>['money'=>25.50], 'outcome'=>'Your teacher listens.'],
    ['text'=>'You talk to a friend.', 'effects'=>[], 'outcome'=>'Your friend offers support.'],
    ['text'=>'You take a break.', 'effects'=>['happiness'=>2], 'outcome'=>'You feel calmer.'],
]], JSON_THROW_ON_ERROR);
$decodedChildEvent = openrouter_decode_question($childEvent, 13);
expect($decodedChildEvent['choices'][0]['effects']['money'] === 400000, 'Child event money must be capped at $25.');

$adultEvent = str_replace('"money":25.5', '"money":12.67', $childEvent);
$decodedAdultEvent = openrouter_decode_question($adultEvent, 18);
expect($decodedAdultEvent['choices'][0]['effects']['money'] === 202720, 'AI event money must convert decimal USD effects to stored units.');

$badChildEvent = str_replace('You ask your teacher for help.', 'Your parent decides for your child.', $childEvent);
try {
    openrouter_decode_question($badChildEvent, 13);
    throw new RuntimeException('Child event choices must reject parent-perspective wording.');
} catch (OpenRouterException $exception) {
    expect(str_contains($exception->getMessage(), 'player perspective'), 'Invalid child perspective should produce a clear validation error.');
}

echo "Economy and child-perspective checks passed.\n";

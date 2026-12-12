<?php

class OpenRouterException extends RuntimeException {}

function openrouter_question_context(array $state, array $bots): array {
    $age = (int)($state['age'] ?? 0) + 1;
    $job = $state['job'] ?? '';
    $school = $state['school'] ?? '';
    $cash = ((int)($state['money'] ?? 0) + (int)($state['bank'] ?? 0)) / IDR_PER_USD;
    $personality = is_array($state['p'] ?? null) ? $state['p'] : [];
    $skills = is_array($state['skills'] ?? null) ? $state['skills'] : [];
    $relationships = [];
    foreach ($bots as $bot) {
        if (empty($bot['alive'])) continue;
        $role = (string)($bot['role'] ?? 'acquaintance');
        $relationships[$role] = ($relationships[$role] ?? 0) + 1;
    }

    return [
        'age' => $age,
        'currency' => 'USD',
        'life_stage' => $age < 6 ? 'early childhood' : ($age < 13 ? 'primary school years' : ($age < 18 ? 'teenage years' : ($age < 60 ? 'adulthood' : 'older adulthood'))),
        'city' => (string)($state['city'] ?? 'an Indonesian city'),
        'school' => $school ? education_name($school) : '',
        'occupation' => $job && isset(JOBS[$job]) ? JOBS[$job][0] : '',
        'health' => (int)($state['health'] ?? 0),
        'happiness' => (int)($state['happiness'] ?? 0),
        'stress' => (int)($state['stress'] ?? 0),
        'financial_position' => $cash < 312.5 ? 'very limited' : ($cash < 3125 ? 'tight' : ($cash < 31250 ? 'stable' : 'comfortable')),
        'current_illness' => !empty($state['illness']),
        'relationships' => $relationships,
        'personality' => array_map('intval', $personality),
        'skills' => array_map('intval', $skills),
    ];
}

function openrouter_question_history(array $state): array {
    $history = is_array($state['questionHistory'] ?? null) ? $state['questionHistory'] : [];
    $asked = is_array($state['asked'] ?? null) ? $state['asked'] : [];
    foreach ($asked as $questionId) {
        if (isset(QUESTIONS[$questionId])) $history[] = QUESTIONS[$questionId][2];
    }
    return array_values(array_filter($history, 'is_string'));
}

function openrouter_normalize_question(string $question): string {
    $normalized = mb_strtolower($question, 'UTF-8');
    $normalized = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $normalized);
    return trim(preg_replace('/\s+/u', ' ', $normalized));
}

function openrouter_is_duplicate_question(string $question, array $history): bool {
    $stopWords = ['the','you','your','are','was','were','a','an','to','of','and','at','in','on','with','what','when','how','do','does','is','can','for'];
    $tokens = array_values(array_diff(explode(' ', openrouter_normalize_question($question)), $stopWords));
    if (!$tokens) return true;
    $current = array_fill_keys(array_unique($tokens), true);

    foreach ($history as $previous) {
        $normalized = openrouter_normalize_question($previous);
        if ($normalized === openrouter_normalize_question($question)) return true;
        $previousTokens = array_values(array_diff(explode(' ', $normalized), $stopWords));
        if (!$previousTokens) continue;
        $previousSet = array_fill_keys(array_unique($previousTokens), true);
        $intersection = count(array_intersect_key($current, $previousSet));
        $union = count($current + $previousSet);
        if ($union > 0 && $intersection / $union >= 0.7) return true;
    }
    return false;
}

function openrouter_decode_question(string $content, int $age = 18): array {
    try {
        $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $ex) {
        throw new OpenRouterException('OpenRouter returned an invalid event response.', 0, $ex);
    }
    if (!is_array($decoded) || !is_string($decoded['question'] ?? null) || !is_array($decoded['choices'] ?? null) || count($decoded['choices']) !== 3) {
        throw new OpenRouterException('OpenRouter returned an incomplete event response.');
    }

    $question = trim($decoded['question']);
    if ($question === '' || mb_strlen($question, 'UTF-8') > 240) {
        throw new OpenRouterException('OpenRouter returned an invalid event question.');
    }

    $allowedStats = ['health','happiness','smarts','looks','fitness','stress','discipline','karma','reputation','money'];
    $allowedSkills = ['coding','cooking','music','art','sport','social','business','writing'];
    $choices = [];
    $labels = [];
    foreach ($decoded['choices'] as $choice) {
        if (!is_array($choice) || !is_string($choice['text'] ?? null) || !is_string($choice['outcome'] ?? null) || !is_array($choice['effects'] ?? null)) {
            throw new OpenRouterException('OpenRouter returned an invalid event choice.');
        }
        $text = trim($choice['text']);
        $outcome = trim($choice['outcome']);
        if ($text === '' || mb_strlen($text, 'UTF-8') > 80 || $outcome === '' || mb_strlen($outcome, 'UTF-8') > 220) {
            throw new OpenRouterException('OpenRouter returned event text outside the allowed length.');
        }
        $normalizedLabel = openrouter_normalize_question($text);
        if (in_array($normalizedLabel, $labels, true)) throw new OpenRouterException('OpenRouter returned duplicate choices.');
        $labels[] = $normalizedLabel;

        $effects = [];
        if (count($choice['effects']) > 3) throw new OpenRouterException('OpenRouter returned too many effects for a choice.');
        foreach ($choice['effects'] as $key => $value) {
            if (!is_string($key) || !is_numeric($value) || !is_finite((float)$value)) {
                throw new OpenRouterException('OpenRouter returned an invalid choice effect.');
            }
            if (in_array($key, $allowedStats, true)) $limit = $key === 'money' ? ($age < 14 ? 25 : 125) : 8;
            elseif (preg_match('/^p\.([a-z]+)$/', $key, $match) && in_array($match[1], ['openness','conscientiousness','extraversion','agreeableness','neuroticism'], true)) $limit = 8;
            elseif (preg_match('/^s\.([a-z]+)$/', $key, $match) && in_array($match[1], $allowedSkills, true)) $limit = 8;
            else throw new OpenRouterException('OpenRouter returned an unsupported choice effect.');
            if ($key === 'money') {
                $usdCents = (int)round(max(-$limit, min($limit, (float)$value)) * 100);
                $effects[$key] = usd_cents_to_idr($usdCents);
            } else {
                $effects[$key] = (int)max(-$limit, min($limit, round((float)$value)));
            }
        }
        if ($age < 14) {
            $childText = $question . ' ' . $text . ' ' . $outcome;
            if (preg_match('/\byour\s+(?:child|kid|son|daughter)\b/i', $childText)
                || !preg_match('/^You\b/i', $text)) {
                throw new OpenRouterException('OpenRouter returned a child event outside the player perspective.');
            }
        }
        $choices[] = ['text'=>$text, 'outcome'=>$outcome, 'effects'=>$effects];
    }

    return ['question'=>$question, 'choices'=>$choices];
}

function openrouter_request_question(array $context, array $history, int $attempt): array {
    $key = getenv('OPENROUTER_API_KEY');
    if (!is_string($key) || trim($key) === '') {
        throw new OpenRouterException('OpenRouter is not configured. Set OPENROUTER_API_KEY for Apache and restart it.');
    }
    if (!function_exists('curl_init')) throw new OpenRouterException('The PHP cURL extension is required for OpenRouter.');

    $model = getenv('OPENROUTER_MODEL');
    if (!is_string($model) || trim($model) === '') $model = 'openai/gpt-4o-mini';
    $recentHistory = array_slice($history, -12);
    $payload = [
        'model' => $model,
        'temperature' => 0.9,
        'max_tokens' => 900,
        'response_format' => ['type'=>'json_object'],
        'messages' => [
            ['role'=>'system', 'content'=>'Write grounded, age-appropriate life-simulation events for a game set in Indonesia. Use the character context, not stereotypes. Address the player character directly as "you", and make the character the decision-maker. For all ages under 14, every choice text must begin with "You" and must never say "your child", "your kid", "your son", or "your daughter". Keep choices simple and age-appropriate; do not assign children adult responsibilities or speak from a parent’s point of view. Children under 14 must not receive passive yearly income. Any child money effect must come from a believable one-time event, allowance, gift, or age-appropriate task, and stay within $25. For ages 14 and older, keep work and earnings modest and age-appropriate. Make each event specific to the current year, emotionally believable, and materially different from every prior question shown. Do not merely paraphrase prior events. Give exactly three plausible choices with trade-offs and short immediate outcomes. Return only a JSON object with this shape: {"question":"...","choices":[{"text":"You ask a teacher for help","effects":{"stress":-2},"outcome":"The teacher listens and helps you plan."},{"text":"You talk to a friend","effects":{},"outcome":"Your friend offers support."},{"text":"You wait and see","effects":{"happiness":-2},"outcome":"The problem remains for now."}]}. Effects may only use health, happiness, smarts, looks, fitness, stress, discipline, karma, reputation, money, p.openness, p.conscientiousness, p.extraversion, p.agreeableness, p.neuroticism, or s.coding, s.cooking, s.music, s.art, s.sport, s.social, s.business, s.writing. Use small plausible integer changes for stats and skills, at most three effects per choice. Money effects are decimal USD amounts with at most two decimal places. They must be between -$25 and $25 for ages under 14, or -$125 and $125 for ages 14 and older. Do not invent exact future outcomes or effects not represented by those stats. Keep the question under 240 characters, each choice under 80 characters, and each outcome under 220 characters. Write in clear English to match the game interface.'],
            ['role'=>'user', 'content'=>json_encode([
                'character_context'=>$context,
                'previous_questions'=>$recentHistory,
                'novelty_attempt'=>$attempt + 1,
                'instruction'=>'Create one new decision point for the next year. Avoid repeating any previous situation, setting, or central dilemma.'
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]
        ],
    ];
    $curl = curl_init('https://openrouter.ai/api/v1/chat/completions');
    if ($curl === false) throw new OpenRouterException('Could not initialize the OpenRouter request.');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 35,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . trim($key),
            'Content-Type: application/json',
            'X-Title: OnlineLifeSim',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
    ]);
    $response = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);
    curl_close($curl);
    if ($response === false) throw new OpenRouterException('OpenRouter request failed: ' . $curlError);
    if ($status < 200 || $status >= 300) throw new OpenRouterException('OpenRouter returned HTTP ' . $status . '.');

    try {
        $result = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $ex) {
        throw new OpenRouterException('OpenRouter returned an unreadable response.', 0, $ex);
    }
    $content = $result['choices'][0]['message']['content'] ?? null;
    if (!is_string($content)) throw new OpenRouterException('OpenRouter returned no event content.');
    return openrouter_decode_question($content, (int)($context['age'] ?? 18));
}

function openrouter_generate_question(array $state, array $bots): array {
    $history = openrouter_question_history($state);
    $context = openrouter_question_context($state, $bots);
    for ($attempt = 0; $attempt < 3; $attempt++) {
        $event = openrouter_request_question($context, $history, $attempt);
        if (!openrouter_is_duplicate_question($event['question'], $history)) {
            return [
                'q'=>$event['question'],
                'a'=>array_column($event['choices'], 'text'),
                'effects'=>array_column($event['choices'], 'effects'),
                'outcomes'=>array_column($event['choices'], 'outcome'),
                'source'=>'openrouter',
            ];
        }
    }
    throw new OpenRouterException('OpenRouter repeated a previous event three times. Try advancing the year again.');
}

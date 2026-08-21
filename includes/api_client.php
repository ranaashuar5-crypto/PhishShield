<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

function call_ai_service(string $endpoint, array $payload): ?array
{
    $url = AI_API_URL . $endpoint;
    $body = json_encode($payload, JSON_UNESCAPED_SLASHES);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 12,
        ]);
        $response = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if (is_string($response) && $status >= 200 && $status < 300) {
            $decoded = json_decode($response, true);
            return is_array($decoded) ? $decoded : null;
        }
        return null;
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\n",
            'content' => $body,
            'timeout' => 12,
            'ignore_errors' => true,
        ],
    ]);

    $response = @file_get_contents($url, false, $context);
    if (!is_string($response)) {
        return null;
    }
    $decoded = json_decode($response, true);
    return is_array($decoded) && !isset($decoded['error']) ? $decoded : null;
}

function analyse_email_payload(string $sender, string $subject, string $body): array
{
    $result = call_ai_service('/analyze/email', [
        'sender' => $sender,
        'subject' => $subject,
        'body' => $body,
    ]);

    return $result ?: fallback_email_analysis($sender, $subject, $body);
}

function analyse_url_payload(string $url): array
{
    $result = call_ai_service('/analyze/url', ['url' => $url]);
    return $result ?: fallback_url_analysis($url);
}

function fallback_email_analysis(string $sender, string $subject, string $body): array
{
    $text = strtolower($sender . ' ' . $subject . ' ' . $body);
    $signals = [
        'urgent' => 12,
        'verify your account' => 18,
        'password' => 8,
        'click here' => 12,
        'suspended' => 15,
        'gift card' => 20,
        'bank account' => 14,
        'winner' => 12,
        'limited time' => 8,
        'invoice attached' => 10,
        'confirm immediately' => 15,
    ];

    $score = 5;
    $found = [];
    foreach ($signals as $phrase => $weight) {
        if (str_contains($text, $phrase)) {
            $score += $weight;
            $found[] = "Suspicious phrase: {$phrase}";
        }
    }

    if (preg_match_all('/https?:\/\/[^\s]+/i', $body, $matches)) {
        $score += min(25, count($matches[0]) * 8);
        foreach (array_slice($matches[0], 0, 3) as $link) {
            $found[] = 'Embedded link: ' . $link;
        }
    }
    if (str_contains($sender, '@') && preg_match('/@(gmail|outlook|yahoo)\./i', $sender)) {
        $score += 8;
        $found[] = 'Free email provider used as the sender';
    }
    if (substr_count($body, '!') >= 3) {
        $score += 8;
        $found[] = 'Excessive urgency punctuation';
    }

    $score = max(1, min(99, $score));
    return normalise_result([
        'risk_score' => $score,
        'classification' => risk_label($score),
        'suspicious_elements' => $found ?: ['No strong rule-based warning was found.'],
        'explanation' => $found
            ? 'The message contains wording or link patterns commonly associated with phishing. Verify the sender through a separate trusted channel before taking action.'
            : 'The fallback checker found few common phishing signals. This does not guarantee the message is safe.',
        'recommendations' => [
            'Do not open unexpected links or attachments.',
            'Verify the sender using an official website or known phone number.',
            'Never provide passwords or one-time codes through email.',
        ],
        'engine' => 'PHP fallback',
    ]);
}

function fallback_url_analysis(string $url): array
{
    $lower = strtolower($url);
    $score = 5;
    $found = [];

    if (!str_starts_with($lower, 'https://')) {
        $score += 15;
        $found[] = 'The URL does not use HTTPS';
    }
    if (str_contains($lower, '@')) {
        $score += 20;
        $found[] = 'The URL contains an @ symbol';
    }
    if (preg_match('/https?:\/\/(\d{1,3}\.){3}\d{1,3}/', $lower)) {
        $score += 25;
        $found[] = 'The URL uses an IP address instead of a domain';
    }
    foreach (['login', 'verify', 'secure', 'update', 'account', 'banking', 'wallet', 'confirm'] as $word) {
        if (str_contains($lower, $word)) {
            $score += 6;
            $found[] = "Suspicious URL term: {$word}";
        }
    }
    if (strlen($url) > 90) {
        $score += 12;
        $found[] = 'The URL is unusually long';
    }
    if (substr_count($url, '-') >= 3 || substr_count($url, '.') >= 5) {
        $score += 12;
        $found[] = 'The URL has many separators or subdomains';
    }

    $score = max(1, min(99, $score));
    return normalise_result([
        'risk_score' => $score,
        'classification' => risk_label($score),
        'suspicious_elements' => $found ?: ['No strong rule-based warning was found.'],
        'explanation' => $found
            ? 'The address includes structural patterns that can be used to imitate trusted websites. Inspect the registered domain carefully.'
            : 'The fallback checker found few common URL warning signs. A low score is not a guarantee of safety.',
        'recommendations' => [
            'Type the organisation’s official address manually.',
            'Check the registered domain before entering information.',
            'Avoid signing in through links received unexpectedly.',
        ],
        'engine' => 'PHP fallback',
    ]);
}

function normalise_result(array $result): array
{
    $score = (float) ($result['risk_score'] ?? 0);
    return [
        'risk_score' => round(max(0, min(100, $score)), 1),
        'classification' => (string) ($result['classification'] ?? risk_label($score)),
        'suspicious_elements' => array_values((array) ($result['suspicious_elements'] ?? [])),
        'explanation' => (string) ($result['explanation'] ?? 'No explanation was returned.'),
        'recommendations' => array_values((array) ($result['recommendations'] ?? [])),
        'engine' => (string) ($result['engine'] ?? 'Python ML service'),
        'model_confidence' => isset($result['model_confidence']) ? (float) $result['model_confidence'] : null,
    ];
}

function save_analysis(int $userId, string $type, string $rawInput, array $result): int
{
    $stmt = db()->prepare(
        'INSERT INTO analyses
        (user_id, analysis_type, input_preview, input_hash, risk_score, classification, suspicious_elements, explanation, recommendations, engine, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
    );

    $stmt->execute([
        $userId,
        $type,
        truncate_text($rawInput, 220),
        hash('sha256', $rawInput),
        $result['risk_score'],
        $result['classification'],
        json_encode($result['suspicious_elements'], JSON_UNESCAPED_SLASHES),
        $result['explanation'],
        json_encode($result['recommendations'], JSON_UNESCAPED_SLASHES),
        $result['engine'],
    ]);

    return (int) db()->lastInsertId();
}

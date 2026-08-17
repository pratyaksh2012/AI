<?php
// generate.php — backend for the chat app. Keeps your Gemini key server-side.
// Run with PHP's built-in server: php -S localhost:8000

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require __DIR__ . '/config.php'; // defines GEMINI_API_KEY

if (!defined('GEMINI_API_KEY') || GEMINI_API_KEY === 'your-key-here' || GEMINI_API_KEY === '') {
    http_response_code(500);
    echo json_encode([
        'error' => 'No API key configured. Copy config.example.php to config.php and paste your free key from https://aistudio.google.com/apikey'
    ]);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true);
if (!$body) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid or missing JSON body.']);
    exit;
}

$model = isset($body['model']) ? $body['model'] : 'gemini-3.6-flash';
$maxTokens = isset($body['max_tokens']) ? (int)$body['max_tokens'] : 2048;
$messages = isset($body['messages']) ? $body['messages'] : [];
$systemPrompt = isset($body['system']) ? $body['system'] : '';

// Anthropic-style messages -> Gemini contents format
$contents = [];
foreach ($messages as $m) {
    $role = (isset($m['role']) && $m['role'] === 'assistant') ? 'model' : 'user';
    $contents[] = [
        'role' => $role,
        'parts' => [['text' => isset($m['content']) ? $m['content'] : '']]
    ];
}

$payload = [
    'contents' => $contents,
    'generationConfig' => ['maxOutputTokens' => $maxTokens]
];

if ($systemPrompt !== '') {
    $payload['systemInstruction'] = [
        'parts' => [['text' => $systemPrompt]]
    ];
}

$url = 'https://generativelanguage.googleapis.com/v1beta/models/' . urlencode($model)
     . ':generateContent?key=' . urlencode(GEMINI_API_KEY);

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_TIMEOUT => 60,
]);

$responseBody = curl_exec($ch);
$curlErr = curl_error($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($responseBody === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not reach Gemini API: ' . $curlErr]);
    exit;
}

$data = json_decode($responseBody, true);

if ($status < 200 || $status >= 300) {
    $message = isset($data['error']['message']) ? $data['error']['message'] : ('Gemini API returned ' . $status);
    http_response_code($status);
    echo json_encode(['error' => $message]);
    exit;
}

$text = '';
$finishReason = '';
if (isset($data['candidates'][0])) {
    $candidate = $data['candidates'][0];
    $finishReason = isset($candidate['finishReason']) ? $candidate['finishReason'] : '';
    if (isset($candidate['content']['parts'])) {
        foreach ($candidate['content']['parts'] as $part) {
            $text .= isset($part['text']) ? $part['text'] : '';
        }
    }
}

if ($text === '') {
    http_response_code(502);
    $reason = $finishReason ? " (finishReason: $finishReason)" : '';
    echo json_encode(['error' => 'Gemini returned no text' . $reason]);
    exit;
}

echo json_encode(['text' => $text]);

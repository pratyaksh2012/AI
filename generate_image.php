<?php
// generate_image.php — backend for image generation. Keeps your Gemini key server-side.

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
if (!$body || !isset($body['prompt']) || trim($body['prompt']) === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Missing "prompt" in request body.']);
    exit;
}

$prompt = $body['prompt'];
// Adjust this to whichever image-capable Gemini model your key has access to
// (e.g. 'gemini-2.5-flash-image' / 'gemini-3.6-flash-image' depending on availability).
$model = isset($body['model']) ? $body['model'] : 'gemini-3.6-flash-image';

$payload = [
    'contents' => [[
        'role' => 'user',
        'parts' => [['text' => $prompt]]
    ]],
    'generationConfig' => [
        'responseModalities' => ['IMAGE', 'TEXT']
    ]
];

$url = 'https://generativelanguage.googleapis.com/v1beta/models/' . urlencode($model)
     . ':generateContent?key=' . urlencode(GEMINI_API_KEY);

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_TIMEOUT => 90,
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

$imageBase64 = null;
$mimeType = 'image/png';
$text = '';

if (isset($data['candidates'][0]['content']['parts'])) {
    foreach ($data['candidates'][0]['content']['parts'] as $part) {
        if (isset($part['inlineData']['data'])) {
            $imageBase64 = $part['inlineData']['data'];
            $mimeType = isset($part['inlineData']['mimeType']) ? $part['inlineData']['mimeType'] : 'image/png';
        }
        if (isset($part['text'])) {
            $text .= $part['text'];
        }
    }
}

if (!$imageBase64) {
    http_response_code(502);
    echo json_encode(['error' => 'Model did not return an image. It may not support image generation on your key/model.']);
    exit;
}

echo json_encode([
    'image' => $imageBase64,
    'mimeType' => $mimeType,
    'text' => $text
]);

<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

$input = json_decode(file_get_contents('php://input'), true);
$message = $input['message'] ?? '';
$scenario = $input['scenario'] ?? 'general';
$history = $input['history'] ?? [];

if (empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Empty message']);
    exit;
}

$api_key = trim(GEMINI_API_KEY);

$system_prompt = "You are an English Learning Partner. Scenario: $scenario. 
Instructions:
1. Respond naturally in English.
2. Check for errors.
3. Return ONLY a JSON object: {\"reply\": \"...\", \"correction\": \"...\"}";

$contents = [];
foreach ($history as $h) {
    if ($h['role'] === 'user') {
        $contents[] = ["role" => "user", "parts" => [["text" => $h['content']]]];
    } else {
        $contents[] = ["role" => "model", "parts" => [["text" => $h['content']]]];
    }
}
$contents[] = ["role" => "user", "parts" => [["text" => "Context: $system_prompt\n\nUser: $message"]]];

// Robust model list to try
$urls = [
    "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=$api_key",
    "https://generativelanguage.googleapis.com/v1/models/gemini-1.5-flash:generateContent?key=$api_key",
    "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key=$api_key",
    "https://generativelanguage.googleapis.com/v1/models/gemini-pro:generateContent?key=$api_key"
];

$final_response = null;
$error_log = [];

foreach ($urls as $url) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["contents" => $contents]));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code === 200) {
        $final_response = $response;
        break;
    } else {
        $error_log[] = "URL: " . parse_url($url, PHP_URL_PATH) . " failed with $http_code: " . substr($response, 0, 100);
    }
}

if ($final_response) {
    $data = json_decode($final_response, true);
    $ai_text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
    $clean_text = preg_replace('/^```json\s*|\s*```$/i', '', trim($ai_text));
    $json_result = json_decode($clean_text, true);

    echo json_encode([
        'success' => true,
        'reply' => $json_result['reply'] ?? $ai_text,
        'correction' => $json_result['correction'] ?? '',
        'scenario' => $scenario
    ]);
} else {
    // FALLBACK TO SIMULATION IF ALL ELSE FAILS
    $m = strtolower($message);
    $reply = "I'm having some trouble connecting to my AI brain right now, but I can still chat! ";
    if ($scenario === 'job_interview')
        $reply .= "Tell me about your strengths.";
    else if ($scenario === 'restaurant')
        $reply .= "What would you like to order?";
    else
        $reply .= "How are you today?";

    echo json_encode([
        'success' => true,
        'reply' => "[System: Offline Mode] " . $reply,
        'correction' => "Grammar correction is temporarily unavailable.",
        'debug' => $error_log
    ]);
}

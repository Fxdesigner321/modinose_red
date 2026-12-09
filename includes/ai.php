<?php
const AI_SERVICE_URL = 'http://127.0.0.1:8000';

function ai_online(): bool {
    $ch = curl_init(AI_SERVICE_URL . '/health');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 2, CURLOPT_CONNECTTIMEOUT => 1]);
    $r = curl_exec($ch); $ok = $r !== false && curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200;
    curl_close($ch); return $ok;
}
/** $images: [['path'=>relative path, 'angle'=>'front']] -> decoded JSON from the FastAPI service. */
function ai_call(string $endpoint, array $images): array {
    $payload = ['images' => []];
    foreach ($images as $im) {
        $full = UPLOAD_DIR . '/../' . $im['path'];
        $payload['images'][] = ['angle' => $im['angle'] ?? 'unknown', 'mime' => mime_content_type($full), 'b64' => base64_encode(file_get_contents($full))];
    }
    $ch = curl_init(AI_SERVICE_URL . $endpoint);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 90,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode($payload)]);
    $r = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $d = json_decode((string)$r, true);
    if ($r === false || $code !== 200 || !is_array($d)) throw new RuntimeException($d['detail'] ?? 'The AI service did not return a valid answer.');
    return $d;
}

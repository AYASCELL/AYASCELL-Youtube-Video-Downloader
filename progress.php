<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Progress dosyasının konumu
$progressDir = __DIR__ . '/temp/';
if (!is_dir($progressDir)) {
    mkdir($progressDir, 0755, true);
}

$downloadId = $_GET['id'] ?? '';
if (empty($downloadId)) {
    http_response_code(400);
    echo json_encode(['error' => 'Download ID gerekli']);
    exit;
}

$progressFile = $progressDir . 'progress_' . $downloadId . '.json';

if (!file_exists($progressFile)) {
    echo json_encode([
        'progress' => 0,
        'status' => 'waiting',
        'message' => 'İndirme başlatılıyor...'
    ]);
    exit;
}

$progressData = json_decode(file_get_contents($progressFile), true);
if (!$progressData) {
    echo json_encode([
        'progress' => 0,
        'status' => 'error',
        'message' => 'Progress bilgisi okunamadı'
    ]);
    exit;
}

echo json_encode($progressData, JSON_UNESCAPED_UNICODE);
?>
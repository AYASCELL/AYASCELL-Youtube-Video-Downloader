<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// ========== TIMEOUT AYARLARI (ULTRA YAVAŞ İNTERNET İÇİN) ==========
// 🕰️ PHP maksimum yürütme süresi - Şu anda: 4 saat (14400 saniye)
// 5 saat için: 18000, 6 saat için: 21600, 1 gün için: 86400
set_time_limit(14400); // 14400 saniye = 4 saat
ini_set('max_execution_time', 14400); // Aynı değer, double security

// 💾 Bellek limiti - Şu anda: 1GB
// Daha fazla için: '2048M' (2GB), '4096M' (4GB)
ini_set('memory_limit', '1024M'); // 1024M = 1GB RAM

// 🚫 Kullanıcı sayfayı kapatsa bile indirmeye devam et
ignore_user_abort(true);

// Basit progress tracking için session kullan
$downloadId = uniqid('dl_', true);
$progressDir = __DIR__ . '/temp/';
if (!is_dir($progressDir)) {
    mkdir($progressDir, 0755, true);
}
$progressFile = $progressDir . 'progress_' . $downloadId . '.json';

function updateProgress($file, $progress, $status, $message = '') {
    $data = [
        'progress' => $progress,
        'status' => $status,
        'message' => $message,
        'timestamp' => time()
    ];
    @file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE));
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['url']) || !isset($input['format_id'])) {
        throw new Exception('URL ve format ID gerekli');
    }
    
    $url = $input['url'];
    $formatId = $input['format_id'];
    
    // Hemen download ID döndür
    echo json_encode([
        'success' => true,
        'download_id' => $downloadId,
        'message' => 'İndirme başlatıldı'
    ], JSON_UNESCAPED_UNICODE);
    
    // Response'u gönder
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }
    flush();
    
    // Progress başlat
    updateProgress($progressFile, 5, 'starting', 'İndirme başlatılıyor...');
    
    // URL kontrol
    if (!preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $url, $matches)) {
        updateProgress($progressFile, 0, 'error', 'Geçersiz YouTube URL\'si');
        exit;
    }
    
    $videoId = $matches[1];
    updateProgress($progressFile, 15, 'preparing', 'Hazırlanıyor...');
    
    updateProgress($progressFile, 20, 'preparing', 'Dosyalar hazırlanıyor...');
    
    $downloadDir = __DIR__ . '/downloads/';
    if (!is_dir($downloadDir)) {
        mkdir($downloadDir, 0755, true);
    }
    
    $tempFile = $downloadDir . 'temp_' . $videoId . '_' . time();
    
    updateProgress($progressFile, 30, 'fetching_info', 'Video bilgileri alınıyor...');
    
    // ========== TİTLE ALMA TIMEOUT AYARLARI ==========
    // 🏷️ Sadece video başlığını almak için hızlı ayarlar
    // Socket: 60 saniye, Retry: 5 kez, Sleep: 5 saniye
    $infoCommand = "yt-dlp --get-title --socket-timeout 60 --retries 5 --retry-sleep 5 " . escapeshellarg($url);
    $title = trim(shell_exec($infoCommand));
    if (empty($title)) {
        $title = 'video_' . $videoId;
    }
    
    // Güvenli dosya adı oluştur
    $safeTitle = preg_replace('/[^a-zA-Z0-9\s\-_]/', '', $title);
    $safeTitle = preg_replace('/\s+/', '_', trim($safeTitle));
    $safeTitle = substr($safeTitle, 0, 50);
    
    updateProgress($progressFile, 40, 'downloading', 'İndirme başlıyor...');
    
    // Basit İndirme komutu
    $finalFileName = $safeTitle . '_' . $videoId . '.mp4';
    $finalPath = $downloadDir . $finalFileName;
    
    // Eğer dosya varsa benzersiz isim
    $counter = 1;
    while (file_exists($finalPath)) {
        $finalFileName = $safeTitle . '_' . $videoId . '_' . $counter . '.mp4';
        $finalPath = $downloadDir . $finalFileName;
        $counter++;
    }
    
    updateProgress($progressFile, 50, 'downloading', 'İndiriliyor... (Ultra yavaş internette 4 saate kadar sürebilir)');
    
    // ========== YT-DLP TIMEOUT PARAMETRELERİ ==========
    // 🔌 Socket timeout - Şu anda: 120 saniye (2 dakika)
    // 5 dakika için: 300, 10 dakika için: 600
    // 🔁 Retries - Şu anda: 20 kez tekrar dene
    // Daha fazla için: 30, 50 (ama çok artırma)
    // 📊 Fragment retries - Bölüm başına 20 kez dene
    // ⏱️ Retry sleep - Başarısız denemeler arası 10 saniye bekle
    // 😴 Sleep interval - İstekler arası 1-5 saniye dinlen
    $slowInternetParams = "--socket-timeout 120 --retries 20 --fragment-retries 20 --retry-sleep 10 --sleep-interval 1 --max-sleep-interval 5";
    
    if ($formatId === 'best_audio') {
        $command = "yt-dlp -f bestaudio --extract-audio --audio-format mp3 {$slowInternetParams} -o " . 
                   escapeshellarg($finalPath) . " " . escapeshellarg($url);
        $finalFileName = str_replace('.mp4', '.mp3', $finalFileName);
        $finalPath = str_replace('.mp4', '.mp3', $finalPath);
    } elseif (strpos($formatId, 'best[height<=') !== false) {
        $command = "yt-dlp -f \"" . $formatId . "+bestaudio\" --merge-output-format mp4 {$slowInternetParams} -o " . 
                   escapeshellarg($finalPath) . " " . escapeshellarg($url);
    } else {
        $command = "yt-dlp -f " . escapeshellarg($formatId) . " {$slowInternetParams} -o " . 
                   escapeshellarg($finalPath) . " " . escapeshellarg($url);
    }
    
    updateProgress($progressFile, 60, 'downloading', 'Video indiriliyor... Çok sabırlı olun, 4 saate kadar sürebilir 🙏☕');
    
    // Komutu çalıştır
    $output = shell_exec($command . " 2>&1");
    
    updateProgress($progressFile, 85, 'processing', 'İşlem tamamlanıyor...');
    
    // İndirme durumunu kontrol et
    if (file_exists($finalPath)) {
        // Başarılı!
        $finalData = [
            'progress' => 100,
            'status' => 'completed',
            'message' => 'Video başarıyla indirildi!',
            'timestamp' => time(),
            'file_info' => [
                'filename' => $finalFileName,
                'filesize' => formatBytes(filesize($finalPath)),
                'download_url' => 'downloads/' . $finalFileName
            ]
        ];
        file_put_contents($progressFile, json_encode($finalData, JSON_UNESCAPED_UNICODE));
    } else {
        // Hata
        updateProgress($progressFile, 0, 'error', 'İndirme başarısız: ' . substr($output, 0, 200));
    }
    
} catch (Exception $e) {
    // Geçici dosyaları temizle
    if (isset($tempFile)) {
        $tempFiles = glob($tempFile . '*');
        foreach ($tempFiles as $file) {
            if (file_exists($file)) {
                unlink($file);
            }
        }
    }
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

function formatBytes($size, $precision = 2) {
    if ($size <= 0) return 'Bilinmiyor';
    
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    $base = log($size, 1024);
    
    return round(pow(1024, $base - floor($base)), $precision) . ' ' . $units[floor($base)];
}
?>
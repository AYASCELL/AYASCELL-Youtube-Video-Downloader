<?php
// ========== VİDEO BİLGİ TIMEOUT AYARLARI ==========
// 📺 Video bilgisi almak için timeout - Şu anda: 20 dakika
// Daha fazla için: 1800 (30 dk), 2400 (40 dk), 3600 (1 saat)
// Video bilgisi için genelde 20 dakika yeterli
set_time_limit(1200); // 1200 saniye = 20 dakika
ini_set('max_execution_time', 1200); // Double security

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

try {
    // POST isteğinden URL'yi al
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['url'])) {
        throw new Exception('YouTube URL gerekli');
    }
    
    $url = $input['url'];
    
    // YouTube URL doğrulaması
    if (!preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $url, $matches)) {
        throw new Exception('Geçersiz YouTube URL\'si');
    }
    
    $videoId = $matches[1];
    
    // ========== VİDEO BİLGİ YT-DLP PARAMETRELERİ ==========
    // 🔌 Socket timeout - Şu anda: 60 saniye
    // 🔁 Retries - Şu anda: 10 kez dene
    // ⏱️ Retry sleep - Başarısızlık sonrası 5 saniye bekle
    $command = "yt-dlp --dump-json --no-playlist --socket-timeout 60 --retries 10 --retry-sleep 5 \"" . escapeshellarg($url) . "\" 2>&1";
    $output = shell_exec($command);
    
    if (!$output) {
        throw new Exception('Video bilgileri alınamadı');
    }
    
    $videoInfo = json_decode($output, true);
    
    if (!$videoInfo) {
        throw new Exception('Video bilgileri işlenemedi');
    }
    
    // Kalite seçeneklerini hazırla
    $formats = [];
    
    if (isset($videoInfo['formats']) && is_array($videoInfo['formats'])) {
        foreach ($videoInfo['formats'] as $format) {
            // Sadece video formatlarını al (height bilgisi olan)
            if (isset($format['height']) && $format['height'] && 
                (!isset($format['vcodec']) || $format['vcodec'] !== 'none')) {
                
                $quality = $format['height'] . 'p';
                $filesize = isset($format['filesize']) && $format['filesize'] ? 
                           formatBytes($format['filesize']) : 'Değişken';
                $ext = isset($format['ext']) ? $format['ext'] : 'mp4';
                
                // Ses bilgisi varsa ekle
                $hasAudio = isset($format['acodec']) && $format['acodec'] && $format['acodec'] !== 'none';
                $hasVideo = isset($format['vcodec']) && $format['vcodec'] && $format['vcodec'] !== 'none';
                
                $formats[] = [
                    'format_id' => $format['format_id'],
                    'quality' => $quality,
                    'ext' => $ext,
                    'filesize' => $filesize,
                    'acodec' => $hasAudio ? $format['acodec'] : null,
                    'vcodec' => $hasVideo ? $format['vcodec'] : null,
                    'fps' => isset($format['fps']) ? $format['fps'] : null,
                    'tbr' => isset($format['tbr']) ? $format['tbr'] : null,
                    'format_note' => isset($format['format_note']) ? $format['format_note'] : null
                ];
            }
        }
    }
    
    // Tüm mevcut kaliteleri topla ve benzersiz olanları filtrele
    $allQualities = [];
    $qualityMap = [];
    
    // Tüm formatları gez ve kaliteleri topla
    foreach ($formats as $format) {
        $quality = $format['quality'];
        $height = (int)str_replace('p', '', $quality);
        
        // Kalite daha önce görülmemişse veya daha iyi bir format bulunmuşsa ekle
        if (!isset($qualityMap[$quality])) {
            $qualityMap[$quality] = [];
        }
        $qualityMap[$quality][] = $format;
    }
    
    $filteredFormats = [];
    
    // Her kalite için en iyi formatı seç
    foreach ($qualityMap as $quality => $formatsForQuality) {
        $bestFormat = null;
        
        // Öncelik: video+ses kombinasyonu
        foreach ($formatsForQuality as $format) {
            if ($format['acodec'] && $format['acodec'] !== 'none' && 
                $format['vcodec'] && $format['vcodec'] !== 'none') {
                if (!$bestFormat || 
                    (isset($format['filesize']) && isset($bestFormat['filesize']) && 
                     $format['filesize'] > $bestFormat['filesize'])) {
                    $bestFormat = $format;
                }
            }
        }
        
        // Eğer video+ses bulunamazsa, sadece video formatını al
        if (!$bestFormat) {
            foreach ($formatsForQuality as $format) {
                if ($format['vcodec'] && $format['vcodec'] !== 'none') {
                    if (!$bestFormat || 
                        (isset($format['filesize']) && isset($bestFormat['filesize']) && 
                         $format['filesize'] > $bestFormat['filesize'])) {
                        $bestFormat = $format;
                    }
                }
            }
        }
        
        if ($bestFormat) {
            $filteredFormats[] = $bestFormat;
        }
    }
    
    // Kaliteye göre sırala (yüksekten düşüğe)
    usort($filteredFormats, function($a, $b) {
        $aHeight = (int)str_replace('p', '', $a['quality']);
        $bHeight = (int)str_replace('p', '', $b['quality']);
        return $bHeight - $aHeight;
    });
    
    // En yaygın kaliteleri garantile (eğer mevcut değilse, yt-dlp'den al)
    $standardQualities = ['2160', '1440', '1080', '720', '480', '360', '240'];
    $availableQualities = array_map(function($f) { 
        return (int)str_replace('p', '', $f['quality']); 
    }, $filteredFormats);
    
    // Eksik yaygın kaliteleri yt-dlp'den tekrar al
    $missingQualities = array_diff($standardQualities, $availableQualities);
    if (!empty($missingQualities) && count($filteredFormats) < 4) {
        foreach ($missingQualities as $height) {
            if (in_array($height, [1080, 720, 480, 360])) {
                // Bu kaliteler için generic format ekle
                $filteredFormats[] = [
                    'format_id' => 'best[height<=' . $height . ']',
                    'quality' => $height . 'p',
                    'ext' => 'mp4',
                    'filesize' => 'Değişken',
                    'acodec' => 'aac',
                    'vcodec' => 'h264',
                    'fps' => null
                ];
            }
        }
        
        // Tekrar sırala
        usort($filteredFormats, function($a, $b) {
            $aHeight = (int)str_replace('p', '', $a['quality']);
            $bHeight = (int)str_replace('p', '', $b['quality']);
            return $bHeight - $aHeight;
        });
    }
    
    // Sadece ses formatı da ekle
    $audioFormat = null;
    foreach ($videoInfo['formats'] as $format) {
        if (isset($format['acodec']) && $format['acodec'] !== 'none' && 
            (!isset($format['vcodec']) || $format['vcodec'] === 'none')) {
            $audioFormat = [
                'format_id' => $format['format_id'],
                'quality' => 'Sadece Ses',
                'ext' => isset($format['ext']) ? $format['ext'] : 'mp3',
                'filesize' => isset($format['filesize']) ? formatBytes($format['filesize']) : 'Bilinmiyor',
                'acodec' => $format['acodec'],
                'vcodec' => 'none'
            ];
            break;
        }
    }
    
    if ($audioFormat) {
        $filteredFormats[] = $audioFormat;
    }
    
    // Süreyi formatla
    $duration = isset($videoInfo['duration']) ? formatDuration($videoInfo['duration']) : 'Bilinmiyor';
    
    // Yanıtı hazırla
    $response = [
        'success' => true,
        'data' => [
            'title' => $videoInfo['title'] ?? 'Başlık bulunamadı',
            'duration' => $duration,
            'uploader' => $videoInfo['uploader'] ?? 'Bilinmiyor',
            'thumbnail' => $videoInfo['thumbnail'] ?? '',
            'video_id' => $videoId,
            'formats' => $filteredFormats,
            'url' => $url
        ]
    ];
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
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

function formatDuration($seconds) {
    if (!is_numeric($seconds) || $seconds <= 0) return 'Bilinmiyor';
    
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $seconds = $seconds % 60;
    
    if ($hours > 0) {
        return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
    } else {
        return sprintf('%02d:%02d', $minutes, $seconds);
    }
}
?>
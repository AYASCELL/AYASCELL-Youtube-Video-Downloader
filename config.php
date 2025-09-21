<?php
// ========================================
// 📋 AYASCELL TIMEOUT KONFIGÜRASYON DOSYASI
// ========================================
// AYASCELL YouTube Video İndirici için timeout ayarları
// Bu dosyayı düzenleyerek timeout sürelerini kolayce değiştirebilirsiniz

// 🕐 ANA TIMEOUT AYARLARI (SANİYE CİNSİNDEN)
// ==========================================

// 📥 İndirme timeout'u (download.php için)
// Şu anda: 4 saat (14400 saniye)
define('DOWNLOAD_TIMEOUT', 14400);

// 📺 Video bilgi timeout'u (video_info.php için) 
// Şu anda: 20 dakika (1200 saniye)
define('VIDEO_INFO_TIMEOUT', 1200);

// 💾 Bellek limiti
// Şu anda: 1GB (1024M)
define('MEMORY_LIMIT', '1024M');

// 🌐 YT-DLP PARAMETRELERI
// ========================

// 🔌 Socket timeout (saniye)
define('SOCKET_TIMEOUT', 120);

// 🔁 Retry sayısı
define('RETRIES', 20);

// 📊 Fragment retry sayısı  
define('FRAGMENT_RETRIES', 20);

// ⏱️ Retry sleep (saniye)
define('RETRY_SLEEP', 10);

// 😴 Sleep interval (saniye)
define('SLEEP_INTERVAL', 1);
define('MAX_SLEEP_INTERVAL', 5);

// 📋 HAZIR TIMEOUT ŞABLONLARI
// ============================
/*
ULTRA HIZLI İNTERNET:
- DOWNLOAD_TIMEOUT: 3600 (1 saat)
- VIDEO_INFO_TIMEOUT: 300 (5 dakika)
- RETRIES: 5

NORMAL İNTERNET:
- DOWNLOAD_TIMEOUT: 7200 (2 saat)
- VIDEO_INFO_TIMEOUT: 600 (10 dakika) 
- RETRIES: 10

YAVAŞ İNTERNET:
- DOWNLOAD_TIMEOUT: 14400 (4 saat)
- VIDEO_INFO_TIMEOUT: 1200 (20 dakika)
- RETRIES: 20

ULTRA YAVAŞ İNTERNET:
- DOWNLOAD_TIMEOUT: 21600 (6 saat)
- VIDEO_INFO_TIMEOUT: 1800 (30 dakika)
- RETRIES: 30

ÇÖLDE UYDU İNTERNET:
- DOWNLOAD_TIMEOUT: 43200 (12 saat)
- VIDEO_INFO_TIMEOUT: 3600 (1 saat)
- RETRIES: 50

AYASCELL ÖZEL PAKETLER:
- AYASCELL HIZLI: 7200 (2 saat)
- AYASCELL SÜPER: 14400 (4 saat) 👑
- AYASCELL SABIR: 28800 (8 saat) 🧘
- AYASCELL EFSANE: 86400 (24 saat) 🚀
*/

// ⏰ SANİYE ÇEVİRME TABLOSU
// ==========================
/*
30 dakika = 1800 saniye
1 saat = 3600 saniye  
2 saat = 7200 saniye
3 saat = 10800 saniye
4 saat = 14400 saniye
5 saat = 18000 saniye
6 saat = 21600 saniye
8 saat = 28800 saniye
12 saat = 43200 saniye
24 saat = 86400 saniye
*/

// 🚀 KULLANIM KILVUZU
// ==================
/*
1. Bu dosyadaki define() değerlerini değiştirin
2. download.php ve video_info.php başında bu dosyayı include edin:
   include_once 'config.php';
   
3. Sonra define'ları kullanın:
   set_time_limit(DOWNLOAD_TIMEOUT);
   
4. JavaScript tarafında da aynı değerleri kullanın:
   const maxChecks = 14400; // DOWNLOAD_TIMEOUT ile aynı olmalı
*/
?>
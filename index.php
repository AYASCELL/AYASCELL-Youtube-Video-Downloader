<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AYASCELL YouTube Video İndirici</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <header>
            <div class="logo-container">
                <div class="logo">
                    <svg width="60" height="60" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M50 10 L85 30 L85 70 L50 90 L15 70 L15 30 Z" stroke="#1A252F" stroke-width="3" fill="none"/>
                        <path d="M35 25 L65 25 L65 40 L50 40 L50 55 L65 55 L65 75 L35 75 L35 60 L50 60 L50 45 L35 45 Z" fill="#1A252F"/>
                    </svg>
                </div>
                <h1>AYASCELL YouTube Video İndirici</h1>
            </div>
            <p>İstediğiniz kalitede YouTube videoları indirin</p>
        </header>

        <main>
            <div class="input-section">
                <form id="videoForm">
                    <div class="input-group">
                        <input type="url" id="videoUrl" placeholder="YouTube video URL'sini buraya yapıştırın..." required>
                        <button type="submit" id="searchBtn">
                            <i class="fas fa-search"></i> Video Bilgilerini Getir
                        </button>
                    </div>
                </form>
            </div>

            <div id="loadingSection" class="loading-section" style="display: none;">
                <div class="spinner"></div>
                <p>Video bilgileri getiriliyor...</p>
            </div>

            <div id="videoInfo" class="video-info" style="display: none;">
                <div class="video-details">
                    <div class="video-thumbnail">
                        <img id="thumbnail" src="" alt="Video Thumbnail">
                    </div>
                    <div class="video-meta">
                        <h3 id="videoTitle"></h3>
                        <p id="videoDuration"></p>
                        <p id="videoUploader"></p>
                    </div>
                </div>

                <div class="quality-section">
                    <h4>Kalite Seçenekleri:</h4>
                    <div id="qualityOptions" class="quality-grid">
                        <!-- Kalite seçenekleri buraya dinamik olarak yüklenecek -->
                    </div>
                </div>

                <div class="download-section">
                    <button id="downloadBtn" class="download-btn" disabled>
                        <i class="fas fa-download"></i> İndir
                    </button>
                </div>
            </div>

            <div id="downloadProgress" class="download-progress" style="display: none;">
                <div class="progress-info">
                    <h4>İndiriliyor...</h4>
                    <div class="progress-bar">
                        <div class="progress-fill" id="progressFill"></div>
                    </div>
                    <span id="progressText">0%</span>
                </div>
            </div>

            <div id="errorSection" class="error-section" style="display: none;">
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span id="errorText"></span>
                </div>
            </div>
        </main>

        <footer>
            <p>&copy; 2025 AYASCELL YouTube Video İndirici. Sadece kişisel kullanım için.</p>
            <p style="margin-top: 10px; font-size: 0.9em; opacity: 0.8;">
                🔌 Ultra yavaş internet bağlantısı için optimize edilmiştir. Maksimum bekleme süresi: 4 saat
            </p>
        </footer>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>
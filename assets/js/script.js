// DOM elementleri
const videoForm = document.getElementById('videoForm');
const videoUrl = document.getElementById('videoUrl');
const searchBtn = document.getElementById('searchBtn');
const loadingSection = document.getElementById('loadingSection');
const videoInfo = document.getElementById('videoInfo');
const errorSection = document.getElementById('errorSection');
const errorText = document.getElementById('errorText');
const downloadProgress = document.getElementById('downloadProgress');
const progressFill = document.getElementById('progressFill');
const progressText = document.getElementById('progressText');
const downloadBtn = document.getElementById('downloadBtn');
const qualityOptions = document.getElementById('qualityOptions');

// Video bilgileri ve seçilen format
let currentVideoData = null;
let selectedFormat = null;

// Form gönderme işlemi
videoForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const url = videoUrl.value.trim();
    if (!url) {
        showError('Lütfen bir YouTube URL\'si girin');
        return;
    }
    
    await getVideoInfo(url);
});

// Video bilgilerini getir
async function getVideoInfo(url) {
    hideAllSections();
    showLoading();
    
    try {
        const response = await fetch('video_info.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ url: url })
        });
        
        const data = await response.json();
        
        if (data.success) {
            currentVideoData = data.data;
            displayVideoInfo(data.data);
        } else {
            showError(data.error || 'Video bilgileri alınamadı');
        }
    } catch (error) {
        console.error('Hata:', error);
        showError('Bir hata oluştu: ' + error.message);
    }
    
    hideLoading();
}

// Video bilgilerini görüntüle
function displayVideoInfo(data) {
    // Video detayları
    document.getElementById('thumbnail').src = data.thumbnail;
    document.getElementById('videoTitle').textContent = data.title;
    document.getElementById('videoDuration').textContent = `Süre: ${data.duration}`;
    document.getElementById('videoUploader').textContent = `Yükleyen: ${data.uploader}`;
    
    // Kalite seçenekleri
    qualityOptions.innerHTML = '';
    
    data.formats.forEach((format, index) => {
        const option = document.createElement('div');
        option.className = 'quality-option';
        option.dataset.formatId = format.format_id;
        option.dataset.ext = format.ext;
        
        option.innerHTML = `
            <div class="quality-label">${format.quality}</div>
            <div class="quality-details">
                ${format.ext.toUpperCase()} • ${format.filesize}
                ${format.fps ? ` • ${format.fps}fps` : ''}
            </div>
        `;
        
        option.addEventListener('click', () => selectQuality(option, format));
        qualityOptions.appendChild(option);
        
        // İlk seçeneği otomatik seç
        if (index === 0) {
            selectQuality(option, format);
        }
    });
    
    videoInfo.style.display = 'block';
}

// Kalite seçimi
function selectQuality(optionElement, format) {
    // Önceki seçimi temizle
    document.querySelectorAll('.quality-option').forEach(opt => {
        opt.classList.remove('selected');
    });
    
    // Yeni seçimi işaretle
    optionElement.classList.add('selected');
    selectedFormat = format;
    
    // İndirme butonunu etkinleştir
    downloadBtn.disabled = false;
}

// İndirme işlemi
downloadBtn.addEventListener('click', async () => {
    if (!selectedFormat || !currentVideoData) {
        showError('Lütfen bir kalite seçin');
        return;
    }
    
    await downloadVideo(currentVideoData.url, selectedFormat.format_id);
});

// Video indirme
async function downloadVideo(url, formatId) {
    hideError();
    videoInfo.style.display = 'none';
    showDownloadProgress();
    
    try {
        // İndirme başlat
        const response = await fetch('download.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ 
                url: url,
                format_id: formatId
            })
        });
        
        const data = await response.json();
        
        if (data.success && data.download_id) {
            // Gerçek zamanlı progress takibi başlat
            trackDownloadProgress(data.download_id);
        } else {
            throw new Error(data.error || 'İndirme başlatılamadı');
        }
        
    } catch (error) {
        console.error('İndirme hatası:', error);
        hideDownloadProgress();
        showError('İndirme hatası: ' + error.message);
        videoInfo.style.display = 'block';
    }
}

// Progress takibi
function trackDownloadProgress(downloadId) {
    let checkCount = 0;
    
    // ========== JAVASCRIPT TIMEOUT AYARI ==========
    // 📊 Her saniye kontrol eder, şu anda: 14400 kontrol = 4 saat
    // 5 saat için: 18000, 6 saat için: 21600, 8 saat için: 28800
    // 1 gün için: 86400 (ama tavsiye etmem, browser kapanabilir)
    const maxChecks = 14400; // 14400 saniye = 4 saat timeout
    
    const progressInterval = setInterval(async () => {
        try {
            const response = await fetch(`progress.php?id=${downloadId}`);
            const data = await response.json();
            
            console.log('Progress data:', data); // Debug için
            
            if (data.progress !== undefined) {
                updateProgress(Math.round(data.progress));
            }
            
            // Mesajı güncelle
            if (data.message) {
                const progressInfo = document.querySelector('.progress-info h4');
                if (progressInfo) {
                    progressInfo.textContent = data.message;
                }
            }
            
            // Tamamlandı mı?
            if (data.status === 'completed' && data.file_info) {
                clearInterval(progressInterval);
                updateProgress(100);
                
                setTimeout(() => {
                    hideDownloadProgress();
                    showDownloadComplete(data.file_info);
                }, 1000);
                return;
            }
            
            // Hata var mı?
            if (data.status === 'error') {
                clearInterval(progressInterval);
                hideDownloadProgress();
                showError(data.message || 'İndirme hatası');
                videoInfo.style.display = 'block';
                return;
            }
            
            checkCount++;
            if (checkCount >= maxChecks) {
                clearInterval(progressInterval);
                hideDownloadProgress();
                showError('İndirme zaman aşımına uğradı (4 saat). Internet bağlantınızı kontrol edin.');
                videoInfo.style.display = 'block';
            }
            
        } catch (error) {
            console.error('Progress error:', error);
            checkCount++;
            if (checkCount >= maxChecks) {
                clearInterval(progressInterval);
                hideDownloadProgress();
                showError('İndirme zaman aşımı (4 saat). Lütfen internet bağlantınızı kontrol edin.');
                videoInfo.style.display = 'block';
            }
        }
    }, 1000); // Her saniye kontrol
}

// İndirme tamamlandı mesajı
function showDownloadComplete(data) {
    const completionHtml = `
        <div class="download-success" style="
            background: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            margin-bottom: 30px;
        ">
            <i class="fas fa-check-circle" style="
                font-size: 3rem;
                color: #28a745;
                margin-bottom: 20px;
            "></i>
            <h3 style="color: #155724; margin-bottom: 15px;">İndirme Tamamlandı!</h3>
            <p style="color: #155724; margin-bottom: 20px;">
                <strong>Dosya:</strong> ${data.filename}<br>
                <strong>Boyut:</strong> ${data.filesize}
            </p>
            <a href="${data.download_url}" 
               download="${data.filename}"
               style="
                   display: inline-flex;
                   align-items: center;
                   gap: 10px;
                   padding: 15px 30px;
                   background: #28a745;
                   color: white;
                   text-decoration: none;
                   border-radius: 10px;
                   font-weight: bold;
                   transition: background-color 0.3s ease;
               "
               onmouseover="this.style.backgroundColor='#218838'"
               onmouseout="this.style.backgroundColor='#28a745'">
                <i class="fas fa-download"></i>
                Dosyayı İndir
            </a>
        </div>
    `;
    
    // Eski içeriği temizle ve yeni içeriği ekle
    const main = document.querySelector('main');
    const existingSuccess = main.querySelector('.download-success');
    if (existingSuccess) {
        existingSuccess.remove();
    }
    
    main.insertAdjacentHTML('afterbegin', completionHtml);
    
    // Yeni arama butonu ekle
    setTimeout(() => {
        const newSearchBtn = document.createElement('button');
        newSearchBtn.innerHTML = '<i class="fas fa-plus"></i> Yeni Video İndir';
        newSearchBtn.className = 'download-btn';
        newSearchBtn.style.background = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
        newSearchBtn.onclick = resetForm;
        
        main.querySelector('.download-success').appendChild(newSearchBtn);
    }, 500);
}

// Formu sıfırla
function resetForm() {
    videoUrl.value = '';
    currentVideoData = null;
    selectedFormat = null;
    hideAllSections();
    
    // Başarı mesajını kaldır
    const successDiv = document.querySelector('.download-success');
    if (successDiv) {
        successDiv.remove();
    }
}

// Progress güncelle
function updateProgress(percent) {
    progressFill.style.width = percent + '%';
    progressText.textContent = percent + '%';
}

// Bölüm görünürlük fonksiyonları
function hideAllSections() {
    loadingSection.style.display = 'none';
    videoInfo.style.display = 'none';
    errorSection.style.display = 'none';
    downloadProgress.style.display = 'none';
}

function showLoading() {
    searchBtn.disabled = true;
    searchBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Yükleniyor...';
    loadingSection.style.display = 'block';
}

function hideLoading() {
    searchBtn.disabled = false;
    searchBtn.innerHTML = '<i class="fas fa-search"></i> Video Bilgilerini Getir';
    loadingSection.style.display = 'none';
}

function showError(message) {
    errorText.textContent = message;
    errorSection.style.display = 'block';
}

function hideError() {
    errorSection.style.display = 'none';
}

function showDownloadProgress() {
    updateProgress(0);
    downloadProgress.style.display = 'block';
}

function hideDownloadProgress() {
    downloadProgress.style.display = 'none';
}

// URL otomatik temizleme
videoUrl.addEventListener('paste', (e) => {
    setTimeout(() => {
        let url = videoUrl.value.trim();
        
        // YouTube URL'sini temizle (gereksiz parametreleri kaldır)
        if (url.includes('youtube.com') || url.includes('youtu.be')) {
            const urlObj = new URL(url);
            
            if (urlObj.hostname.includes('youtube.com')) {
                const videoId = urlObj.searchParams.get('v');
                if (videoId) {
                    videoUrl.value = `https://www.youtube.com/watch?v=${videoId}`;
                }
            } else if (urlObj.hostname.includes('youtu.be')) {
                const videoId = urlObj.pathname.substring(1);
                if (videoId) {
                    videoUrl.value = `https://www.youtube.com/watch?v=${videoId}`;
                }
            }
        }
    }, 100);
});

// Enter tuşuyla form gönderimi
videoUrl.addEventListener('keypress', (e) => {
    if (e.key === 'Enter') {
        videoForm.dispatchEvent(new Event('submit'));
    }
});

// Sayfa yüklendiğinde focus
document.addEventListener('DOMContentLoaded', () => {
    videoUrl.focus();
});
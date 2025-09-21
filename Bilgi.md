# AYASCELL YouTube Video İndirici

Modern ve kullanıcı dostu bir YouTube video indirici web uygulaması. İstediğiniz kalitede YouTube videoları indirin!

## Özellikler

- 🎥 YouTube URL'sinden video bilgilerini otomatik getirme
- 🎯 Çoklu kalite seçenekleri (4K, 1080p, 720p, 480p, vb.)
- 🎵 Sadece ses indirme seçeneği
- 💻 Responsive tasarım (mobil uyumlu)
- ⚡ Hızlı ve güvenli indirme
- 🎨 Modern ve sade arayüz
- 🔌 **Ultra yavaş internet bağlantısı için optimize edilmiştir** (4 saat timeout)

## ⏰ Timeout Ayarlama Kılavuzu

Eğer daha uzun/kısa timeout süreleri istiyorsanız:

### PHP Timeout (download.php ve video_info.php)
```php
// 5 saat için:
set_time_limit(18000);
ini_set('max_execution_time', 18000);

// 6 saat için:
set_time_limit(21600);
ini_set('max_execution_time', 21600);

// 8 saat için:
set_time_limit(28800);
ini_set('max_execution_time', 28800);
```

### JavaScript Timeout (assets/js/script.js)
```javascript
// 5 saat için:
const maxChecks = 18000;

// 6 saat için:
const maxChecks = 21600;

// 8 saat için:
const maxChecks = 28800;
```

### Hızlı Çevirme Tablosu
| Süre | Saniye | JavaScript |
|-------|--------|------------|
| 30 dk | 1800   | 1800       |
| 1 saat| 3600   | 3600       |
| 2 saat| 7200   | 7200       |
| 3 saat| 10800  | 10800      |
| 4 saat| 14400  | 14400      |
| 5 saat| 18000  | 18000      |
| 6 saat| 21600  | 21600      |
| 8 saat| 28800  | 28800      |
| 12 saat| 43200 | 43200      |
| 24 saat| 86400 | 86400      |

## Gereksinimler

- PHP 7.4 veya üzeri
- Web sunucu (Apache, Nginx, vb.)
- `yt-dlp` kurulu olması gerekir

## Kurulum

### 1. yt-dlp Kurulumu

#### Windows:
```bash
# pip ile kurulum
pip install yt-dlp

# Veya chocolatey ile
choco install yt-dlp
```

#### Linux/Mac:
```bash
# pip ile kurulum
pip install yt-dlp

# Veya brew ile (Mac)
brew install yt-dlp

# Veya apt ile (Ubuntu/Debian)
sudo apt install yt-dlp
```

### 2. Proje Kurulumu

1. Projeyi istediğiniz web sunucu dizinine kopyalayın
2. `downloads` klasörüne yazma izni verin:
   ```bash
   chmod 755 downloads/
   ```

### 3. Web Sunucu Ayarları

#### Apache için (.htaccess):
```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    
    # PHP dosyalarını doğrudan çalıştır
    <Files "*.php">
        Order allow,deny
        Allow from all
    </Files>
    
    # Downloads klasörüne erişim izni
    <Directory "downloads">
        Options Indexes
        AllowOverride All
        Order allow,deny
        Allow from all
    </Directory>
</IfModule>
```

## Kullanım

1. Web tarayıcınızda projeyi açın
2. YouTube video URL'sini girin
3. "Video Bilgilerini Getir" butonuna tıklayın
4. İstediğiniz kaliteyi seçin
5. "İndir" butonuna tıklayın
6. İndirme tamamlandıktan sonra dosyayı bilgisayarınıza kaydedin

## Desteklenen Formatlar

- **Video**: MP4, WEBM, MKV
- **Ses**: MP3, AAC, OGG
- **Kaliteler**: 4K (2160p), 1440p, 1080p, 720p, 480p, 360p, 240p

## Güvenlik Notları

⚠️ **Önemli**: Bu uygulama sadece kişisel kullanım içindir. Telif hakkı korumalı içerikleri indirmek yasal sorunlara yol açabilir.

- Yalnızca kendi içeriklerinizi veya izin verilen içerikleri indirin
- YouTube'un Kullanım Koşulları'na uygun hareket edin
- Ticari kullanım için ek izinler gerekebilir

## Sorun Giderme

### yt-dlp bulunamıyor hatası:
```bash
# yt-dlp'nin kurulu olduğunu kontrol edin
yt-dlp --version

# PATH'e eklendiğini kontrol edin
which yt-dlp  # Linux/Mac
where yt-dlp  # Windows
```

### İndirme hatası:
- İnternet bağlantınızı kontrol edin
- Video URL'sinin geçerli olduğundan emin olun
- Video gizli veya yaş sınırlamalı olabilir

### İzin hatası:
```bash
# Downloads klasörü izinlerini kontrol edin
ls -la downloads/

# Gerekirse izin verin
chmod 755 downloads/
chown www-data:www-data downloads/  # Linux Apache için
```

## Katkıda Bulunma

1. Bu repoyu fork edin
2. Yeni bir branch oluşturun (`git checkout -b feature/AmazingFeature`)
3. Değişikliklerinizi commit edin (`git commit -m 'Add some AmazingFeature'`)
4. Branch'inizi push edin (`git push origin feature/AmazingFeature`)
5. Pull Request oluşturun

## Lisans

Bu proje kişisel kullanım için ücretsizdir. Ticari kullanım için iletişime geçin.

## İletişim

Sorularınız için GitHub Issues kullanabilirsiniz.

---

**Not**: YouTube'un API politikaları zaman zaman değişebilir. Herhangi bir sorun yaşarsanız `yt-dlp` aracını güncelleyebilirsiniz:

```bash
pip install --upgrade yt-dlp
```
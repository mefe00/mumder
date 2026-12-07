# MÜMDER müşteri önizlemesi ve otomatik yayın planı

7 Aralık 2026. İlk teslimin amacı, Faz 5 sürümünü ek hosting ücreti olmadan sabit bir HTTPS adresinden göstermek ve müşteriye `/panel` erişimi vermek. İlk seçenek mevcut TurHost paketi. GitHub’dan otomatik yayın, müşteri gösteriminden sonra ele alınacak.

## TurHost paketini doğrula

| Kontrol | Gereken |
| --- | --- |
| Alan adı ve SSL | `demo.mumder.org.tr` gibi bağımsız bir alt alan adı, kendi belge kökü ve HTTPS. Alt alan adı belge kökü Laravel’in `public/` dizinine bakmalı. |
| PHP | PHP 8.3 veya üzeri. `intl`, `pdo_mysql`, `mbstring`, `gd` ve WebP desteği, `fileinfo`, `zip`, `exif` ve diğer Composer gereksinimleri. Yükleme sınırları panel belgelerini karşılamalı. |
| Veritabanı ve dosyalar | Demo için ayrı MariaDB şeması ve kullanıcı, ayrıca medya için yazılabilir `storage`. Mevcut veritabanı sürümü ve `public/storage` bağlantısı doğrulanmalı. |
| Komut erişimi | İlk kurulumda migration, seed ve medya işlemleri için PHP CLI; otomasyonda SSH varsa SSH, paylaşımlı pakette izin verilen cron veya cPanel araçları. Yerel şema aktarımı phpMyAdmin ile değerlendirilebilir. |

TurHost’un koşulları paylaşımlı paketlerde SSH erişiminin bulunmadığını belirtiyor. Alt alan adı ve PHP seçimi cPanel üzerinden destekleniyor. Mevcut paketin özellikleri henüz teyit edilmedi. [TurHost kullanım koşulları](https://www.turhost.com/yasal/genel-kosullar/) · [Alt alan adı](https://destek.turhost.com/alt-alan-adi-ekleme/) · [PHP sürümü ve uzantıları](https://destek.turhost.com/cpanel-linux-php-surumunu-degistirme-ve-uzantilarin-yapilandirilmasi/)

## İlk müşteri teslimi

1. Composer üretim bağımlılıklarını ve Vite çıktısını yerelde paketle. Uygulama sırlarını TurHost’ta oluştur. Ayrı `APP_KEY`, `APP_DEBUG=false` ve demo alan adına ait `APP_URL` kullan.
2. Alt alan adını HTTPS ve erişim korumasıyla hazırla. Önizleme ortamına `noindex` ekle.
3. Demo veritabanına şemayı ve başlangıç verisini kur. Gösterim için uygun yayınlanmış içerik ve genel medya dosyalarını kontrollü taşı. Geliştirme hesapları, gerçek başvurular, özel ekler ve ham veritabanı dökümleri demo paketinin dışında kalır. Müşteriye demo editör hesabı aç. [Veri aktarımı](IMPORT.md)
4. Müşteri tarayıcısından ana sayfayı ve alt sayfaları aç. `/panel` girişini, deneme duyurusu yayımlamayı ve görsel ile PDF yüklemeyi doğrula. Faz 6’daki üyelik, burs, bağış ve iletişim formları bu sürümde hazırlık aşamasında. [Başvuru durumu](PROJE_DEVIR_NOTU.md#panelden-yayıma-ve-başvuruya)

## Daha sonra GitHub’dan yayın

`staging` dalına push → GitHub Actions testleri → başarılıysa paketleme → demo sunucusuna aktarım → migration ve sağlık kontrolü. `main` dalı ancak üretim ortamı kurulduğunda o ortama bağlanır. Dağıtımlar uygulama kodunu ve derlenmiş dosyaları günceller. Veritabanı, medya, `.env` ve uygulama anahtarı sunucuda kalıcı tutulur. Geri dönüş için önceki kod paketi ve veritabanı yedeği ayrı tutulur. [Mevcut CI](../.github/workflows/ci.yml)

SSH varsa dağıtım ve komutlar SSH üzerinden yürütülebilir. Yalnız FTPS varsa dosya aktarımı otomatikleşebilir. Migration ve önbellek işlemleri için pakette desteklenen ayrı bir komut yolu doğrulanır.

## Alternatiflerin durumu

- Cloudflare Quick Tunnel ile site ve ayrı demo panel dış erişimde doğrulandı. Ertesi gün geçici adresin kaydı kayboldu. Sabit müşteri bağlantısı için bir barındırma ortamı gerekiyor. [Quick Tunnel sınırlamaları](https://developers.cloudflare.com/tunnel/get-started/quick-tunnels/)
- Vercel Laravel’i Docker ile çalıştırabiliyor. Kalıcı medya ve belge yüklemeleri için mevcut Filament, Livewire ve Spatie akışları uyarlanmalı. Netlify’ın yayın sunucusu Node.js çalıştırdığı için Laravel paneli ayrı bir PHP barındırması gerektiriyor. [Vercel Laravel rehberi](https://vercel.com/kb/guide/laravel-php-with-docker) · [Netlify Server](https://docs.netlify.com/build/server/get-started/)
- Railway ücretli barındırma seçeneği olarak değerlendirildi. İlk müşteri gösterimi ek hosting ücreti olmadan planlanıyor.

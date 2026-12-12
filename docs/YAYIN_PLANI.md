# MÜMDER müşteri önizlemesi ve otomatik yayın planı

7 Aralık 2026. Müşteri gösterimi son görev. Hedef, hazır sürümü ek hosting ücreti olmadan sabit bir HTTPS adresinden göstermek ve müşteriye `/panel` erişimi vermek. İlk seçenek mevcut TurHost paketi.

## Görev sırası

1. **Formlar ve bildirimler.** Üyelik, burs, bağış ve iletişim formlarını KVKK metinleri ve e-posta bildirimleriyle bağla.
2. **Demo ve otomatik yayın provası.** Ayrı demo veritabanı ve medya alanı kullan. Aynı dağıtım betiğiyle iki sürümü deneyip kayıt ve dosyaların kalıcılığını kontrol et.
3. **TurHost kurulumu.** Paket yeteneklerine göre SSH veya FTPS ve cron yolunu seç. Gösterilecek ortamı ve SMTP teslimini doğrula.
4. **Müşteri gösterimi.** Eski siteden gelen içerikleri demoda incelemeye aç. Editör panelde içerikleri doğrular, düzenler ve eksiklerini tamamlar.

## TurHost paketini doğrula

| Kontrol | Gereken |
| --- | --- |
| Alan adı ve SSL | `demo.mumder.org.tr` bağımsız alt alan adı, ayrı belge kökü ve HTTPS ile oluşturuldu. Dağıtım sırasında belge kökü Laravel’in `public/` dizinine bağlanacak. |
| PHP | PHP 8.3 veya üzeri. `intl`, `pdo_mysql`, `mbstring`, `gd` ve WebP desteği, `fileinfo`, `zip`, `exif` ve diğer Composer gereksinimleri. Yükleme sınırları panel belgelerini karşılamalı. |
| Veritabanı ve dosyalar | Demo için ayrı MariaDB şeması ve kullanıcı, ayrıca medya için yazılabilir `storage`. Mevcut veritabanı sürümü ve `public/storage` bağlantısı doğrulanmalı. |
| Komut erişimi | İlk kurulumda migration, seed ve medya işlemleri için PHP CLI; otomasyonda SSH varsa SSH, paylaşımlı pakette izin verilen cron veya cPanel araçları. Yerel şema aktarımı phpMyAdmin ile değerlendirilebilir. |

Hesabın cPanel ekranında Etki Alanları, FTP Hesapları, Cron İşleri, Dizin Gizliliği, Database Wizard ve Select PHP Version görünüyor. Kota ekranında 3 alt alan adının 2’si, 5 veritabanının 3’ü kullanımda. İlk adım Etki Alanları listesindeki mevcut alt alan adlarını ve belge köklerini doğrulamak. FTPS bağlantısı, cron üzerinden PHP CLI ve demoya özel web PHP sürümü sunucuda doğrulanacak. TurHost’un koşulları paylaşımlı paketlerde SSH erişiminin bulunmadığını belirtiyor. [TurHost kullanım koşulları](https://www.turhost.com/yasal/genel-kosullar/) · [Etki Alanları](https://docs.cpanel.net/cpanel/domains/domains/) · [PHP sürümü ve uzantıları](https://destek.turhost.com/cpanel-linux-php-surumunu-degistirme-ve-uzantilarin-yapilandirilmasi/)

TurHost’ta demo alt alan adı ve ayrı veritabanı oluşturuldu. Dışarıdan geçerli HTTPS ve parolasız istek için `401` doğrulandı. İlk Cron raporunda varsayılan PHP 8.2, ayrıca eksik uzantılarla çalışan Alt-PHP 8.3 ve 8.4 görüldü. cPanel’deki PHP Selector, sunucu yöneticisinin alan adı izolasyonunu kapattığını gösterdi. Kullanıcının kararıyla hesap genelinde PHP 8.3 denendi. PHP Selector 8.3’ü etkin sürüm olarak gösterdi. Ardından ana site, Kariyer ve Marmara Okulu ana sayfaları `200`, parola korumalı demo adresi `401` döndü. İkinci Cron raporunda `/opt/alt/php83/usr/bin/php` ile PHP 8.3.37 ve gereken uzantılar, WebP dahil, doğrulandı. Mevcut sitelerde uyumluluk sorunu çıkarsa PHP Selector’dan hesap varsayılanını 8.2’ye döndür. TurHost daha sonra CageFS izolasyonuyla ilerlerse Laravel’in belge kökü dışındaki `vendor`, uygulama kodu ve kalıcı dosyalara erişimini doğrula. CloudLinux Isolates belge kökünde sembolik bağlantılı bileşenleri kabul etmeyebilir. [cPanel MultiPHP Manager](https://docs.cpanel.net/cpanel/software/multiphp-manager-for-cpanel/) · [CloudLinux Isolates](https://docs.cloudlinux.com/cloudlinuxos/isolates/)

## Demo ortamını hazırlama

Tarayıcıdan yapılan kontrolde demo alt alan adı LiteSpeed üzerinden PHP 8.3.37 kullandı. `dom`, `exif`, `fileinfo`, `gd`, `intl`, `mbstring`, `pdo_mysql`, `xmlreader`, `xmlwriter`, `zip` ve WebP desteği doğrulandı. Dağıtım dizini `/home/mumderor/mumder-staging` olarak seçildi. FTP hesabı yalnız bu dizinin `inbox` alt dizinine erişecek.

İlk demo TurHost’ta yayında. `demo.mumder.org.tr` belge kökü `mumder-staging/current/public` yoluna bağlı. HTTPS üzerinden parola koruması, ana sayfa, panel giriş ekranı ve `/up` veritabanı kontrolü doğrulandı. TurHost şema kurulumunda MySQL ve MariaDB için InnoDB açıkça seçiliyor. LiteSpeed’in sunacağı dosyalar dağıtım sırasında ayrı izinlerle hazırlanıyor. Ayrı Cron işleri imzalı sürüm paketlerini işliyor ve Laravel zamanlayıcısını çalıştırıyor.

1. Composer üretim bağımlılıklarını ve Vite çıktısını yerelde paketle. Uygulama sırlarını TurHost’ta oluştur. Ayrı `APP_KEY`, `APP_DEBUG=false` ve demo alan adına ait `APP_URL` kullan.
2. Alt alan adını ayrı belge kökü, HTTPS ve erişim korumasıyla hazırla. cPanel belge kökünü `public_html` altında zorunlu tutarsa, o kökü Laravel’in `public/` kapsamındaki dosyalarla sınırla. Dağıtım dizini, `.env`, yükleme kutusu ve özel dosyalar tüm web köklerinin dışında kalır. Parolasız erişimin engellendiğini hem demo alt alan adından hem ana alan adının karşılık gelen yolundan doğrula. Önizleme ortamına `noindex` ekle. [cPanel belge kökü ayarları](https://docs.cpanel.net/whm/server-configuration/tweak-settings/domains/)
3. Demo veritabanına şemayı ve başlangıç menü yapısını kur. Yüklemeleri sentetik bir belge ve örnek bir görselle dene. Kurumsal içerik aktarımını [İçerik aktarımı ve editör incelemesi](#içerik-aktarımı-ve-editör-incelemesi) bölümüne göre yap. Geliştirme hesapları, gerçek başvurular, özel ekler ve ham veritabanı dökümleri demo paketinin dışında kalır.
4. Demo adresinden ana sayfayı ve alt sayfaları aç. `/panel` girişini, deneme duyurusu yayımlamayı, görsel ile PDF yüklemeyi ve başvuru formlarını doğrula. [Başvuru altyapısı](PROJE_DEVIR_NOTU.md#panelden-yayıma-ve-başvuruya)

Yerel prova, üretim paketiyle `bash deploy/demo.sh /mutlak/yol/release.tar.gz` komutundan başlar. Yerel Docker geliştirme imajı `mumder-v2-app` kullanılır. Demo, `127.0.0.1:8092` adresine ve ayrı MariaDB hacmine bağlanır. Paket, `composer install --no-dev`, `php artisan filament:assets` ve `npm run build` sonrası `bash deploy/package.sh /mutlak/yol/release.tar.gz` ile oluşturulur. Demo erişim bilgileri ilk çalıştırmada `storage/demo/shared/.env` içinde üretilir. Yerel posta `array` sürücüsünü kullanır.

## Formları panelden açma

1. **Site → Saklama Süreleri** bölümünde her başvuru türü için kurumun belirlediği süreyi gir.
2. **Sistem → KVKK Metinleri** bölümünde kurumun onayladığı tür bazlı metinleri oluştur ve yayımla. Yayındaki metni güncellemek için yeni sürüm aç. Ziyaretçinin okuduğunu beyan ettiği sürüm ve zaman kayda bağlanır.
3. **Başvurular → Burs Dönemleri** bölümünde burs başvurusunun açılış ve kapanış saatlerini belirle.
4. **Site → Genel Ayarlar → Başvuru Bildirimleri** bölümünde yetkili alıcıları gir. Bildirimler kuyruk üzerinden yalnız başvuru türünü ve yetki gerektiren panel bağlantısını iletir. Teslim durumu panelde görünür. TurHost’ta `MAIL_MAILER=smtp` ve kurumun SMTP ayarları, `QUEUE_CONNECTION=database` ve `MUMDER_SCHEDULE_QUEUE=true` kullanılır. Cron `current/artisan schedule:run` komutunu her dakika çalıştırır.

## GitHub’dan otomatik yayın

`staging` dalına push → GitHub Actions testleri → başarılıysa paketleme → demo sunucusuna aktarım → migration ve sağlık kontrolü. `main` dalı ancak üretim ortamı kurulduğunda o ortama bağlanır. Dağıtımlar uygulama kodunu ve derlenmiş dosyaları günceller. Veritabanı, medya, `.env` ve uygulama anahtarı sunucuda kalıcı tutulur. Geri dönüş için önceki kod paketi ve veritabanı yedeği ayrı tutulur. [Mevcut CI](../.github/workflows/ci.yml)

`staging` push’u başarılı kontrollerden sonra sürüm paketini üretir. GitHub’da depo değişkeni `STAGING_DEPLOY_ENABLED=true` yapıldığında `staging` ortamının dağıtım ayarları kullanılır. `DEPLOY_TRANSPORT`, `DEPLOY_HOST`, `DEPLOY_PORT`, `DEPLOY_PATH` ve gerekirse `DEPLOY_PHP` ortam değişkenleridir. `DEPLOY_HEALTH_URL`, demo ortamının HTTPS `/up` adresidir. `DEPLOY_USER`, `DEMO_USERNAME`, `DEMO_PASSWORD`, `DEPLOY_SIGNING_KEY` ve bağlantı sırları GitHub ortamında saklanır. [GitHub Actions ortamları](https://docs.github.com/en/actions/concepts/workflows-and-actions/deployment-environments)

- **Sunucu ilk kurulumu:** Web kökü dışında bir dağıtım dizini ve `inbox/`, `shared/` alt dizinlerini oluştur. `deploy/release.sh` dosyasını dağıtım dizinine `release.sh` olarak koy. Ortam dosyasını `shared/.env` altında oluştur. `openssl rand -hex 32` ile üretilen aynı imza anahtarı GitHub’ın `DEPLOY_SIGNING_KEY` sırrında ve sunucuda izinleri `0600` olan `shared/deploy-signing-key` dosyasında tutulur. FTPS hesabının `shared/` erişimi olmamalı.
- **Demo erişimi:** Alt alan adının belge kökünü `current/public` yoluna bağla. `APP_ENV=staging`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` ve güçlü `DEMO_USERNAME` / `DEMO_PASSWORD` ayarla. Statik dosyaları ve yüklemeleri de korumak için sunucudaki Basic Auth yapılandırmasını `shared/preview.htaccess` dosyasına ekle. Tarayıcı erişiminde aynı kimlik bilgilerini kullan. Yayından önce hem bir sayfanın hem bir medya dosyasının parolasız istekte erişim reddi verdiğini doğrula.
- **SSH:** `DEPLOY_TRANSPORT=ssh`, `DEPLOY_PATH` sunucu dağıtım dizini ve `DEPLOY_SSH_KEY` / `DEPLOY_KNOWN_HOSTS` bağlantı sırları. Workflow paketi aktarır ve sunucudaki `release.sh` dosyasını çalıştırır.
- **FTPS:** `DEPLOY_TRANSPORT=ftps`. FTPS hesabını `inbox/` dizinine sınırla, `DEPLOY_PATH` değerine o hesabın gördüğü dizini ve `DEPLOY_FTP_PASSWORD` sırrını gir. cPanel cron `bash /mutlak/yol/release.sh /mutlak/yol /php/cli/yolu` komutunu her dakika çalıştırır. GitHub paketin işlendiğini sunucudan doğrular.
- **Sürüm geçişi:** Betik hedef ortamın `staging` olduğunu, imzayı ve paket özetini kontrol eder. Ardından migration ve önbellek işlemlerini yapar ve `current` bağlantısını atomik olarak değiştirir. GitHub Actions `/up` üzerinden veritabanını ve devreye alınan commit’i doğrular. Gönderme, migration veya sağlık kontrolü hata verirse ilgili Actions çalıştırması başarısız olur. Eski ve yeni kodun aynı şemayla çalışabildiği migration’lar tasarlanmalıdır.

## Arıza bildirimi ve izleme

Dağıtım hatası GitHub Actions’ta commit ile birlikte görünür. GitHub bildirim ayarlarında Actions için e-posta ve yalnız başarısız çalıştırmalar seçilebilir. Push bildirimleri çalıştırmayı tetikleyen hesaba gider. Zamanlanmış kontrollerin bildirimleri zamanlamayı oluşturan ya da en son değiştiren hesaba gider. [GitHub Actions bildirimleri](https://docs.github.com/en/actions/concepts/workflows-and-actions/notifications-for-workflow-runs)

Site yayındayken `Site health` akışı, aktif edilen ortamları yaklaşık 15 dakikada bir dışarıdan kontrol eder. `STAGING_MONITOR_ENABLED` ve `PRODUCTION_MONITOR_ENABLED` depo değişkenleri ortam bazında `true` yapıldığında ilgili kontrol devreye girer. Veritabanına veya gerekli şemaya erişilemiyorsa `/up` cevabı `503` ve `database` bileşeni döner. SMTP teslimini ayrıca yetkili test posta kutusunda ve formun paneldeki bildirim durumunda doğrula. Uygulama günlükleri ve cPanel hata kayıtları ayrıntılı inceleme için kullanılır.

## İçerik aktarımı ve editör incelemesi

1. Eski sitede yayındaki haberleri, etkinlikleri, anlaşmalı kurumları, kurumsal sayfaları, kişi dizinlerini ve bunlara bağlı görselleri envanterle. Kişi ve görev kayıtlarını güncel kaynakla karşılaştır. Özel iletişim alanlarını ve eski başvuru verilerini demo kapsamının dışında tut.
2. Demo veritabanını ve yüklemeleri yedekle. Önce demo yedeğinin bir kopyasında [eski site aktarımını](IMPORT.md) çalıştır. Eski kayıt eşlemelerini ve panelde önceden girilmiş içerikleri kontrol et. Var olan bir sayfa veya haberin çakışması halinde editörün düzenlemesini koru ve kaynak içeriği incelemeye ayır. Sonra aynı aktarımı demo ortamında çalıştır.
3. Editör demo panelinde eksik fotoğrafları, olası tekrarları, proje taslaklarını, etkinlik bilgilerini ve başvuru bağlantılarını inceler. Kurumsal sayfaların eski metinleriyle yeni site için hazırlanan metinler farklıysa editör yayınlanacak metni seçer.
4. Demo paneline girilmiş yayınlanmış ve taslak içeriklerin tamamını bağlı medyasıyla üretime al. Görsel düzenleyici sürüm geçmişini, menüleri, site ayarlarını, eski kayıt eşlemelerini ve yönlendirmeleri koru. Yetkili panel hesaplarını ve varsa gerçek başvuruları ayrıca doğrula. Açık oturumlar, sıfırlama anahtarları, önbellek ve bekleyen kuyruk işleri üretimde boş başlar. Aktarım sırasında demoda içerik düzenlemeye ara ver. İçerik tablolarının kesin satır sayılarını ve medya dosyalarının özetlerini karşılaştır.

8 Aralık 2026 envanterinde eski sitede 22 haber, 2 etkinlik ve 9 anlaşmalı kurum bulundu. Haber ve etkinlikler güncel medya merkezi listesinden alındı. Yönetim kurulu için yedekten sonraki dört değişiklik ve yayından kalkan bir profil güncel listeye göre ele alındı. Başvuru bağlantısının güncelliğini, eksik profil görsellerini, proje taslaklarını ve yeni site için beklenen kurumsal metinleri editör incelemesine bırak.

Eski burs sayfasındaki aydınlatma metni yeni form metni hazırlanırken kaynak olarak kullanılabilir. Formları açmadan önce kurum güncel metinleri ve saklama sürelerini onaylar. Komisyonlar, tüzük ve raporlar, proje durumu ve eksik profil görselleri için de yayınlanacak dosya ve metinler kurumdan alınır. [Eski burs sayfası](https://mumder.org.tr/burs.html)

## Üretime geçiş

İlk sürümde formlar kapalı kalır. Üretim, demodan aktarılan mevcut içerikler ve medyayla açılır. Editörler daha sonraki içerik güncellemelerini üretim panelinden yapar. Kod güncellemeleri `main` dalından GitHub Actions üzerinden gelir.

| Sınır | Demo | Üretim |
| --- | --- | --- |
| Dal ve GitHub ortamı | `staging` → `staging` | `main` → `production`, ilk geçiş onayla etkinleştirilir |
| Sunucu adresi | Ayrı alt alan adı ve belge kökü | `mumder.org.tr` ve bağımsız belge kökü |
| Kalıcı veriler | Demo veritabanı, kullanıcı, uygulama anahtarı ve medya alanı | Ayrı üretim veritabanı, kullanıcı, uygulama anahtarı ve medya alanı |

1. Eski sitenin dosyalarını ve veritabanını yedekle. Yedeği ayrı ortamda geri yükleyerek ve alt alan adlarının mevcut belge köklerini kaydederek TurHost geçişi ve geri dönüşünü hazırla. [Ana alan adının belge kökü](https://docs.cpanel.net/cpanel/domains/domains/manage-the-domain/#new-document-root)
2. Ayrı üretim veritabanı, medya alanı ve uygulama anahtarı oluştur. [Demo içeriğini aktar](#içerik-aktarımı-ve-editör-incelemesi). Paylaşılan `.env` dosyasında `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://mumder.org.tr` ve `SESSION_SECURE_COOKIE=true` kullan.
3. Yalnız üretim `inbox/` dizinine erişen FTPS hesabı, ayrı üretim imza anahtarı ve `release.sh <üretim-dizini> /opt/alt/php83/usr/bin/php production` çalıştıran cron hazırla. GitHub `production` ortamını `main` dalına bağla. Ortam değişkenleri `DEPLOY_HOST`, `DEPLOY_PORT`, `DEPLOY_HEALTH_URL`, sırları ise `DEPLOY_USER`, `DEPLOY_FTP_PASSWORD` ve `DEPLOY_SIGNING_KEY`. Parola korumalı prova adresi kullanılıyorsa `PREVIEW_USERNAME` ve `PREVIEW_PASSWORD` da girilir. `PRODUCTION_DEPLOY_ENABLED=true` depo değişkenini ilk dağıtıma hazır olunca etkinleştir ve `main` üzerinden CI akışını elle başlat. Sonraki `main` güncellemeleri aynı akışı otomatik çalıştırır. [GitHub Actions akışı](../.github/workflows/ci.yml) · [Sunucu dağıtım betiği](../deploy/release.sh)
4. Ana adresten bağımsız provada `/up` yanıtındaki commit’i, panel oturumunu, içerik kaydetmeyi, dosya yüklemeyi, eski adres yönlendirmelerini ve kapalı formları doğrula. Yayın onayıyla ana adresi geçir. HTTPS, ana sayfa, panel, medya, site haritası ve `/up` yanıtını kontrol et. Ana adresin genel erişimini, demonun parola korumasını ve Kariyer ile Marmara Okulu alt alan adlarını doğrula. Kritik kontrol başarısız olursa eski siteye dön.
5. GitHub üretim sağlık adresini `https://mumder.org.tr/up` olarak ayarla. Geçici prova sırlarını kaldır ve `PRODUCTION_MONITOR_ENABLED=true` ile zamanlanmış izlemeyi aç. Sonraki kod güncellemesinde `/up` başlığının yeni `main` commit’ini verdiğini doğrula.

## Alternatiflerin durumu

- Cloudflare Quick Tunnel ile site ve ayrı demo panel dış erişimde doğrulandı. Ertesi gün geçici adresin kaydı kayboldu. Sabit müşteri bağlantısı için bir barındırma ortamı gerekiyor. [Quick Tunnel sınırlamaları](https://developers.cloudflare.com/tunnel/get-started/quick-tunnels/)
- Vercel Laravel’i Docker ile çalıştırabiliyor. Kalıcı medya ve belge yüklemeleri için mevcut Filament, Livewire ve Spatie akışları uyarlanmalı. Netlify’ın yayın sunucusu Node.js çalıştırdığı için Laravel paneli ayrı bir PHP barındırması gerektiriyor. [Vercel Laravel rehberi](https://vercel.com/kb/guide/laravel-php-with-docker) · [Netlify Server](https://docs.netlify.com/build/server/get-started/)
- Railway ücretli barındırma seçeneği olarak değerlendirildi. İlk müşteri gösterimi ek hosting ücreti olmadan planlanıyor.

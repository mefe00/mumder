# MÜMDER proje devir notu

5 Aralık 2026 itibarıyla `main` dalındaki `712dd74`, Faz 5’in ziyaretçi sayfalarını ve son tasarım turunu içeriyor. Projenin bir sonraki işlevsel adımı Faz 6. Üyelik, burs ve diğer başvuruların kayıt ve panel altyapısı hazır. Bu altyapıyı ziyaretçi formları, KVKK metinleri ve bildirimlerle birleştirmek gerekiyor.

## Proje nasıl ilerledi

| Faz | Kapsam ve depodaki karşılığı |
| --- | --- |
| 1 | Laravel 13, Filament 5, PHP 8.3+, MariaDB 10.11, Docker Compose ve GitHub Actions. CSS ve JS Vite ile derleniyor. |
| 2 | Eloquent modelleri, migration’lar, Türkçe yönetim paneli, roller, site ayarları, işlem günlüğü ve başvuru altyapısı. |
| 3 | Eski PHP sitesinin veritabanından ve statik HTML dosyalarından aktarım, medya taşıma, eski adresler için 301 ve editör raporu. |
| 4 | Ön yüz tasarım sistemi. Efe’nin seçtiği “Sıcak Kurumsal” gövdeye C yönünün üst menüsü ve haber/etkinlik yerleşimi ile A yönünün mega menüsü ve koyu fotoğraf bandı katıldı. |
| 5 | Ana sayfa, Hakkımızda ve Burs grupları, faaliyetler, mezunlar, medya, iletişim, üyelik ve destek sayfaları. Son turda resmî logo, afiş ve fotoğraf yerleşimleri, grup sayfaları ve alt bilgi alanı yenilendi. |

Karar kaynağı [SPEC.md](SPEC.md) ile [REVIZYON_TAKIP.md](REVIZYON_TAKIP.md). SPEC, çakışma halinde Yusuf’un revizyon notlarına öncelik veriyor. Önceki ajanın akışı faz planı → referans maddeli küçük görevler → uygulama ve inceleme → test ve ekran kontrolü → commit ve revizyon kaydı şeklindeydi. Faz 5’te inceleme sayfa grubu sonunda yapıldı. Ayrıntılar [faz planlarında](superpowers/plans/) ve [Claude çalışma notunda](../CLAUDE.md).

## Ziyaretçinin gördüğü site

| Giriş noktası | Veri ve işleyiş |
| --- | --- |
| `/` | `HomeController` → `HomeContent` → `pages.home`. Bölümler `HomepageSettings` üzerinden açılıp kapanır. Kayan alan öne çıkarılmış haberleri, bu seçki boşsa son haberleri alır. Son haberler listesi kayan alandaki haberleri atlar. Yaklaşan etkinlik varsa önce o gelir, yoksa geçmişteki son etkinlik kullanılır. Galeri mozaiği birden fazla galeriden fotoğraf toplar ve bozuk ya da yinelenen kareleri eler. |
| `/hakkimizda/...`, `/burs/...`, `/iletisim`, `/uye-ol`, `/destek-ol` | `PageController`, `Page` kayıtlarını ebeveyn ve slug zinciriyle çözer. Her halka yayında olmalıdır. `PageData`, sayfa izini, bölüm menüsünü ve şablona özgü veriyi hazırlar. Boş grup sayfaları yayındaki alt sayfaları kartlarla gösterir. Kart açıklaması alt sayfanın SEO açıklamasından gelir. |
| `/medya/...`, `/faaliyetler/...`, `/mezunlar/...` | `routes/icerik.php` içinden modül denetleyicilerine gider. Haber, etkinlik, proje, galeri ve mezun hikâyesi detayları yayındaki kayıtları slug ile bulur. Etkinliklerde yaklaşan ve geçmiş ayrımı tarihten hesaplanır. Proje ilerleme durumu ile yayın durumu ayrı alanlardır. |
| Eski adresler | Sabit sayfa bulunamazsa `RedirectFallbackController` yönlendirme tablosuna ve eski medya adreslerine bakar. Eşleme de bulunamazsa 404 döner. |

Üst ve alt menü `MenuItem` kayıtlarından `SiteMenu` ile üretilir. `SiteStructureSeeder` ilk sayfaları ve menü ağacını kurar. Seed işlemi mevcut sayfalardaki panel düzenlemelerini korur. Kurul, temsilcilik, SSS ve belge şablonları kendi tablolarından beslenir. Rektörler, `boards` içindeki bir liste olarak “Marmara Üniversitesi ve MÜMDER” sayfasında gösterilir. [Rotalar ve sayfa çözümleme](../routes/web.php) · [Sayfa şablonlarının verisi](../app/Support/PageData.php) · [İlk içerik ağacı](../database/seeders/SiteStructureSeeder.php)

Ön yüzde Blade bileşenleri, Tailwind 4 ve Alpine’in CSP uyumlu paketi kullanılıyor. `resources/css/app.css` lacivert ve altın ağırlıklı renkleri, tipografi ölçeğini ve boşlukları tanımlıyor. Başlıklarda Source Serif 4, gövdede Inter kullanılıyor. Açılır menüler, mobil menü, kayan alan, galeri büyütme ve IBAN kopyalama etkileşimleri `resources/js/components/` altında. Afişler ve çok geniş banner’lar bütün gösteriliyor. Fotoğraflar kartı dolduruyor. [Tasarım sistemi ve vitrin](tasarim/README.md) · [Son tasarım turu](superpowers/plans/2026-12-01-tasarim-turu.md) · [Ana sayfa](../resources/views/pages/home.blade.php)

## Panelden yayıma ve başvuruya

- `/panel` içerik, menü, ayar ve başvuru yönetimini tek yerde toplar. Filament kaynaklarında form, tablo ve sayfa sınıfları ayrıdır. `app/Settings/` ayarların şemasını, `app/Filament/Pages/Settings/` panel ekranlarını tutar. Site tasarımı ortak Blade şablonlarıyla belirlenir. [Panel sağlayıcısı](../app/Providers/Filament/PanelPanelProvider.php) · [Filament kaynakları](../app/Filament/Resources/)
- Yayınlanabilir içerik `Publishable` ile `status` ve `published_at` üzerinden görünür olur. Yumuşak silme kullanan modellerde çöp kutusundaki kayıtlar halka açık sorgulardan çıkar. İmzalı önizleme, panelin önizleme bağlantısını besler. Medya yeni boyutlar üretilene kadar orijinal dosyaya döner. Zengin metin işleme `RichText` üzerinden yapılır. [Yayın kuralları](../app/Models/Concerns/Publishable.php) · [Medya ve kapak](../app/Models/Concerns/HasCoverImage.php)
- Panel yetkileri Spatie rollerine ve model policy’lerine dayanır. Süper Admin, Editör, Burs Komisyonu, Üyelik Sorumlusu ve İzleyici rolleri ayrı erişimlere sahiptir. Panel erişimi etkin kullanıcı ve rol gerektirir. Süper Admin ve başvuruları görüntüleme yetkisi olan kullanıcılar için MFA zorunludur. İlk Süper Admin hesabı `mumder:create-admin` komutuyla oluşturulur. Başvuru ekleri kısa ömürlü imzalı bağlantı ve kayda erişim yetkisiyle sunulur. [İzinler](../app/Support/Permissions.php) · [Hesap oluşturma](../app/Console/Commands/CreateAdmin.php) · [Özel ekler](../app/Http/Controllers/PrivateMediaController.php)
- `MembershipApplication`, `ScholarshipApplication` ve `FormSubmission` ortak `IsApplication` davranışını kullanır. Burada KVKK metninin sürümüne bağlanma, durum, sorumlu, iç not, IP özeti ve saklama tarihi bulunur. Hassas alanlarda şifreli model dönüşümleri var. `ScholarshipPeriod` açık dönemi, `ConsentText` yayımdaki metni belirliyor. Saklama süresi dolan kayıtlar, dışa aktarımlar ve eski işlem günlükleri için günlük komutlar tanımlı. [Ortak başvuru altyapısı](../app/Models/Concerns/IsApplication.php) · [Zamanlanmış işler](../routes/console.php)
- Faz 6’nın eksik halkası ziyaretçinin gönderimi. `/uye-ol`, `/burs/burs-basvurusu` ve `/burs/burs-ver` form alanı yerine hazırlık metni gösteriyor. `/iletisim` iletişim bilgilerini sunuyor. `/destek-ol` genel destek sayfası ve ilk çağrısı `/burs/burs-ver`. Hesap bilgileri `DonationSettings` kaynağından geliyor. SPEC, bağış taahhüdü ve hesap kartının iki sayfa için ortak bileşene alınmasını öngörüyor. [Form türünün çözümlendiği yer](../app/Support/PageData.php) · [Mevcut form şablonu](../resources/views/pages/page/form.blade.php)

## Eski site verisi ve yayın

`mumder:import`, eski MariaDB verisini salt okunur bağlantıyla, eski dosyaları salt okunur kaynak klasöründen alır. Akış kişiler → görevler → haber ve etkinlikler → statik HTML → yönlendirmeler → dosyalar. `legacy_map` aktarılmış satırları izler. `--dry-run` deneme raporunu üretir. Olası mükerrerler editör kararı için işaretlenir, projeler taslak gelir ve orijinal dosyalar web kökü dışında tutulur. Temiz üretim veritabanına alınacak aktarım ve kontrol adımları [IMPORT.md](IMPORT.md) belgesinde. [Aktarım adımları](../app/Import/Legacy/ImportPipeline.php)

Yerel geliştirme `docker compose` ile yürütülüyor. Ziyaretçi sitesi `127.0.0.1:8090`, Vite `127.0.0.1:5173`. `composer check` Pint, Larastan ve Pest’i çalıştırır. Pest’in MariaDB şeması `mumder_test`. GitHub Actions PHP 8.3 ve 8.4 matrisinde ön yüz derlemesi ve kalite kontrolleri yapıyor, ayrıca bağımlılık denetimi ve sır taraması içeriyor. TurHost’a gönderim iş akışı depoda henüz yok. `staging` alt alanı, SSH ve sunucu yapılandırması yayın planında. [Yerel kurulum](../README.md) · [CI](../.github/workflows/ci.yml) · [Dağıtım notları](../Notes.txt)

## Yerel doğrulama

- Mevcut Docker ortamında 15 ziyaretçi adresi `200` döndü. `/panel` oturumsuz isteği `/panel/login` ekranına yönlendirdi. Oturumlu panel davranışı kod ve rol testleri üzerinden incelendi.
- Chrome’da ana sayfa 1366 ve 375 px genişliklerinde, ayrıca Hakkımızda, haber listesi ve detayı, mobil galeri, burs başvurusu ve panel girişi açıldı. Ana sayfanın yüksekliği bu yerel içerikle masaüstünde yaklaşık 7.750 px, 375 px genişlikte yaklaşık 12.590 px ölçüldü. Masaüstünde haber ve etkinlik yan yana, mobilde alt alta geliyor. Burs başvurusunda hazırlık metni var.
- Ana sayfadaki Geleneksel MÜMDER İftarı kartı 25 Şubat 2026, afişi 28 Şubat Cumartesi gösteriyor. THY haberinde metin ile afişteki kişi farklı. THY örneği revizyon listesinde editör işi olarak zaten kayıtlı. [İçerik düzeltmeleri](REVIZYON_TAKIP.md#içerik-düzeltmeleri-admin-paneli-medya-ekibi)
- `composer check` çalıştırmasında Pint ve Larastan geçti. 5 Aralık kontrolünde Pest’te 1.790 test geçti, bir test başarısız oldu. Zamanlanmış yayın senaryosunun saati 7 Aralık’ta sabitlendi. [Tarih bağımlı test](../tests/Feature/Foundation/FilamentComponentsTest.php#L58)

## Devam işini etkileyen kararlar

- **F6:** Site içi üyelik, burs, bağış taahhüdü ve iletişim gönderimleri planlanmış. Burs formu açık döneme bağlı olmalı. İşin içinde sunucu doğrulaması, spam koruması, doğru KVKK sürümü, saklama süreleri ve TurHost SMTP bildirimi var. Kurumdan nihai KVKK metinleri, süreler ve SMTP bilgileri bekleniyor.
- **Tasarım ve içerik:** Ana sayfanın yaklaşık 4.000 px masaüstü hedefi açık. Galeri, mezunlar ve kurum bloklarının kalıp kalmayacağı bölüm sırasını ve uzunluğunu etkiliyor. İşaretli eski galeri görselleri, bazı kapak ve kurum logoları, alt sayfa açıklamaları, kurumun tam unvanı ve adresi panelde içerik işi olarak takip ediliyor.
- **F7–F8:** Sayfa başlıkları ve açıklamalar için temel mevcut. Sitemap, canonical, sosyal paylaşım etiketleri, yapılandırılmış veri ve kapsamlı performans ve erişilebilirlik doğrulaması açık. Staging, sunucu koşulları, üretim aktarımı ve yayın kontrolü Faz 8’de. [Açık işler ve müşteri girdileri](SPEC.md#8-fazlar) · [Revizyon maddeleri](REVIZYON_TAKIP.md)

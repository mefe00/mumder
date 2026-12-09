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

- **Site → Görsel Düzenleyici** ekranında ana sayfa ve paneldeki sabit sayfalar seçilebilir. Bölüm ayarları taslağa kaydedilir. Önizle ile taslak ayrı açılır, Yayımla ile ziyaretçi görünümü güncellenir. Sürüm geçmişinden seçilen düzen önce taslağa geri alınır. Haber, etkinlik ve kişi listeleri kendi panel kayıtlarından beslenir.
- `/panel` içerik, menü, ayar ve başvuru yönetimini tek yerde toplar. Filament kaynaklarında form, tablo ve sayfa sınıfları ayrıdır. `app/Settings/` ayarların şemasını, `app/Filament/Pages/Settings/` panel ekranlarını tutar. Site tasarımı ortak Blade şablonlarıyla belirlenir. [Panel sağlayıcısı](../app/Providers/Filament/PanelPanelProvider.php) · [Filament kaynakları](../app/Filament/Resources/)
- Yayınlanabilir içerik `Publishable` ile `status` ve `published_at` üzerinden görünür olur. Yumuşak silme kullanan modellerde çöp kutusundaki kayıtlar halka açık sorgulardan çıkar. İmzalı önizleme, panelin önizleme bağlantısını besler. Medya yeni boyutlar üretilene kadar orijinal dosyaya döner. Zengin metin işleme `RichText` üzerinden yapılır. [Yayın kuralları](../app/Models/Concerns/Publishable.php) · [Medya ve kapak](../app/Models/Concerns/HasCoverImage.php)
- Panel yetkileri Spatie rollerine ve model policy’lerine dayanır. Süper Admin, Editör, Burs Komisyonu, Üyelik Sorumlusu ve İzleyici rolleri ayrı erişimlere sahiptir. Panel erişimi etkin kullanıcı ve rol gerektirir. Süper Admin ve başvuruları görüntüleme yetkisi olan kullanıcılar için MFA zorunludur. İlk Süper Admin hesabı `mumder:create-admin` komutuyla oluşturulur. Başvuru ekleri kısa ömürlü imzalı bağlantı ve kayda erişim yetkisiyle sunulur. [İzinler](../app/Support/Permissions.php) · [Hesap oluşturma](../app/Console/Commands/CreateAdmin.php) · [Özel ekler](../app/Http/Controllers/PrivateMediaController.php)
- `MembershipApplication`, `ScholarshipApplication` ve `FormSubmission` ortak `IsApplication` davranışını kullanır. Burada KVKK metninin sürümüne bağlanma, durum, sorumlu, iç not, IP özeti ve saklama tarihi bulunur. Hassas alanlarda şifreli model dönüşümleri var. `ScholarshipPeriod` açık dönemi, `ConsentText` yayımdaki metni belirliyor. Saklama süresi dolan kayıtlar, dışa aktarımlar ve eski işlem günlükleri için günlük komutlar tanımlı. [Ortak başvuru altyapısı](../app/Models/Concerns/IsApplication.php) · [Zamanlanmış işler](../routes/console.php)
- Üyelik, burs, bağış taahhüdü ve iletişim formlarının gönderimi hazır. Dört bildirim yerel SMTP provasında teslim alındı. Demoda ilgili aydınlatma metni yayımlanınca üyelik, bağış ve iletişim formları açılabilir. Burs ayrıca açık başvuru dönemi gerektirir. [Form türünün çözümlendiği yer](../app/Support/PageData.php) · [Form şablonu](../resources/views/pages/page/form.blade.php)

## Eski site verisi ve yayın

`mumder:import`, eski MariaDB verisini salt okunur bağlantıyla, eski dosyaları salt okunur kaynak klasöründen alır. Akış kişiler → görevler → haber ve etkinlikler → statik HTML → yönlendirmeler → dosyalar. `legacy_map` aktarılmış satırları izler. `--dry-run` deneme raporunu üretir. Olası mükerrerler editör kararı için işaretlenir, projeler taslak gelir ve orijinal dosyalar web kökü dışında tutulur. Temiz üretim veritabanına alınacak aktarım ve kontrol adımları [IMPORT.md](IMPORT.md) belgesinde. [Aktarım adımları](../app/Import/Legacy/ImportPipeline.php)

Yerel geliştirme `docker compose` ile yürütülüyor. Ziyaretçi sitesi `127.0.0.1:8090`, Vite `127.0.0.1:5173`. `composer check` Pint, Larastan ve Pest’i çalıştırır. Pest’in MariaDB şeması `mumder_test`. GitHub Actions PHP 8.3 ve 8.4 matrisinde kalite kontrolleri yapıyor. `staging` dalından TurHost demosuna otomatik dağıtım FTPS ve cron üzerinden çalışıyor. `/up` yayımlanan commit’i ve veritabanı erişimini doğruluyor. 9 Aralık kontrolünde demo `1c13323` sürümünü döndürdü. [Yerel kurulum](../README.md) · [CI](../.github/workflows/ci.yml) · [Başarılı demo dağıtımı](https://github.com/mefe00/mumder/actions/runs/48146212033)

## Yerel doğrulama

- Mevcut Docker ortamında 15 ziyaretçi adresi `200` döndü. `/panel` oturumsuz isteği `/panel/login` ekranına yönlendirdi. Oturumlu panel davranışı kod ve rol testleri üzerinden incelendi.
- Chrome’da ana sayfa 1366 ve 375 px genişliklerinde, ayrıca Hakkımızda, haber listesi ve detayı, mobil galeri, burs başvurusu ve panel girişi açıldı. Ana sayfanın yüksekliği bu yerel içerikle masaüstünde yaklaşık 7.750 px, 375 px genişlikte yaklaşık 12.590 px ölçüldü. Masaüstünde haber ve etkinlik yan yana, mobilde alt alta geliyor. Burs başvurusunda hazırlık metni var.
- Ana sayfadaki Geleneksel MÜMDER İftarı kartı 25 Şubat 2026, afişi 28 Şubat Cumartesi gösteriyor. THY haberinde metin ile afişteki kişi farklı. THY örneği revizyon listesinde editör işi olarak zaten kayıtlı. [İçerik düzeltmeleri](REVIZYON_TAKIP.md#içerik-düzeltmeleri-admin-paneli-medya-ekibi)
- Son `composer check` çalıştırmasında Pint ve Larastan geçti. Pest’te 1.803 test ve 7.726 doğrulama başarılı oldu.

## Devam işini etkileyen kararlar

- **F6:** Kurumun onaylı aydınlatma ve çerez metinleri, saklama süreleri, burs dönemi ve bildirim alıcıları bekleniyor. TurHost üzerinden yetkili posta kutusuna gerçek teslim ayrıca doğrulanacak.
- **Tasarım ve içerik:** Ana sayfanın yaklaşık 4.000 px masaüstü hedefi açık. Galeri, mezunlar ve kurum bloklarının kalıp kalmayacağı bölüm sırasını ve uzunluğunu etkiliyor. İşaretli eski galeri görselleri, bazı kapak ve kurum logoları, alt sayfa açıklamaları, kurumun tam unvanı ve adresi panelde içerik işi olarak takip ediliyor.
- **F7:** Canonical, sosyal paylaşım etiketleri, yapılandırılmış veri, site haritası ve ziyaretçi sayfalarının güvenlik başlıkları demoda etkin. Mobil görünüm ve klavye gezinmesi doğrulandı. 9 Aralık taramasında 67 site haritası adresi, 277 ek site içi bağlantı veya görsel adresi ve 22 eski URL yönlendirmesi hata vermedi. Demoda Lighthouse performans ve erişilebilirlik 100, en iyi uygulamalar 81 ölçüldü. En iyi uygulamalar puanını Alpine CSP’nin Chrome’da tetiklediği kullanımdan kaldırma uyarısı düşürdü. Üretim ayarlarıyla yapılan yerel provada SEO 100 ölçüldü. [Alpine kaydı](https://github.com/alpinejs/alpine/issues/4947)
- **İçerik ve F8:** Dört basın kiti ZIP’i demoda indirilebilir. Komisyonlar, Tüzük ve Raporlar ile altı proje taslağı editörün içeriğini veya onayını bekliyor. Ana alan adı geçişi ve üretim dağıtımı son revizyonlardan sonra ele alınacak. [Yayın planı](YAYIN_PLANI.md) · [Revizyon maddeleri](REVIZYON_TAKIP.md)

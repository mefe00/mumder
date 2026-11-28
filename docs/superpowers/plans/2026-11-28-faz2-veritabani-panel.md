# Faz 2 — Veritabanı ve Yönetim Paneli Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.
>
> **Bu projede akış (CLAUDE.md):** uygulayıcı `laravel-implementer`, inceleyen `spec-reviewer`. Testleri orkestratör de çalıştırır. "Commit" adımlarını **orkestratör** atar. Paralel dalga kuralları aşağıdaki "Yürütme düzeni" bölümünde.

**Goal:** SPEC §2'deki bütün tabloları, modelleri ve Filament kaynaklarını; rolleri, policy'leri, MFA'yı, işlem kaydını ve site ayarlarını kurmak. Böylece ziyaretçi sayfaları (F5) yazılmadan önce bütün içerik panelden girilebilir olur.

**Architecture:**
- **Görev 1:** Ortak yapı taşları tek yerde yazılır: trait'ler, cast'ler, HTML temizleyici, Blueprint makroları, Filament form bileşenleri, temel policy ve izin listesi.
- **Görev 2:** Kullanıcı, rol ve güvenlik.
- **Görev 3–11:** Her içerik grubu kendi migration, model, policy, factory, Filament kaynağı ve testleriyle ayrı bir görevdir. Paylaşılan dosyaya dokunmaz, bu yüzden dalgalar hâlinde paralel yürür.
- **Görev 12:** Gösterge paneli ve kapanış.

**Tech Stack:** Laravel 13, Filament 5.12, Pest 4, MariaDB 10.11. Paketler (Görev 1'de eklenir; sürümler Composer'ın `platform.php = 8.3.0` ile çözdükleri):
- `spatie/laravel-permission` (≥ 7.4)
- `spatie/laravel-activitylog` (4.x; 5.x PHP 8.4 istiyor)
- `spatie/laravel-medialibrary` (11.x; 12.x PHP 8.4 istiyor) + `filament/spatie-laravel-media-library-plugin` (5.x)
- `spatie/laravel-settings` (3.x) + `filament/spatie-laravel-settings-plugin` (5.x)
- `symfony/html-sanitizer` (7.4.x; 8.x PHP 8.4 istiyor)

**Spec:** `docs/SPEC.md` §2 (veritabanı), §3 (panel), §1 (paketler), §7 (F3 için eşleme ihtiyacı). Revizyon takibi: `docs/REVIZYON_TAKIP.md`.

## Global Constraints

- **Paketler:** Yeni paket yalnız Tech Stack listesindekiler, hepsi Görev 1'de. Sonraki görevler `composer.json`'a dokunmaz. Composer bir paketi çözemezse sürüm zorlanmaz; durulur ve sorulur (SPEC §0). `pragmarx/google2fa-qrcode` yalnız Filament'in uygulama tabanlı MFA'sı açıkça isterse Görev 2'de eklenir.
- **Veritabanı:** `utf8mb4` / `utf8mb4_turkish_ci`. Bütün foreign key'ler ve index'ler tanımlı. Her migration'ın `down()` metodu çalışır (`migrate:rollback` testi Görev 12'de).
- **Soft delete:** İçerik tablolarında `deleted_at` var. Panelde `TrashedFilter`, `RestoreAction`, `ForceDeleteAction` ve toplu geri alma bulunur. Başvuru tablolarında soft delete yoktur; silme kalıcıdır ve yalnız Süper Admin yapabilir (KVKK).
- **Yayınlanabilen içerik** (`posts`, `events`, `pages`, `galleries`, `alumni_stories`):
  - `status` (`draft` | `published`) ve `published_at`.
  - Görünürlük kuralı: `status = published` ve `published_at <= now()`. İleri bir tarih zamanlanmış yayın demektir. `published` seçilip tarih boş bırakılırsa kayıt anı yazılır.
- **Slug:** Benzersizdir; çakışma kontrolüne çöpteki kayıtlar da girer. Türkçe dönüşümle `Str::slug($s, '-', 'tr')` kullanılır. Yalnız boşsa oluşturulur; başlık değişince kendiliğinden değişmez.
- **SEO alanları:** `seo_title`, `seo_description`, `og_image` (medya koleksiyonu). Boşsa:
  - Başlık için `title` kullanılır.
  - Açıklama için özet ya da gövdenin düz metni, 160 karakter.
  - Görsel için önce kapak, yoksa ayarlardaki varsayılan görsel.
- **Sıralama:** Sıralanabilen tablolarda `sort_order` (unsigned int) var. Panelde `->reorderable('sort_order')` ile sürükle-bırak yapılır.
- **Zengin metin:** Hem kaydedilirken (`CleanHtml` cast) hem basılırken (`RichText::clean`) izin listesiyle temizlenir. Editörde dosya ekleme kapalıdır; görseller kapak ve galeriyle gelir.
- **URL alanları:** Yalnız `http`, `https`, `mailto`, `tel` kabul edilir (SPEC §2). Menü öğelerinde ayrıca `/` ile başlayan site içi yol kabul edilir.
- **Şifreli alanlar:** Hassas başvuru alanları `encrypted` cast'iyle saklanır. Bu alanlar ve parolalar işlem kaydına (activity log) asla yazılmaz.
- **Görseller:** Kırpma `->imageEditor()` ile yapılır. Alt metin zorunludur. Odak noktası modelde `*_focal_x` ve `*_focal_y` alanlarında, 0–100 arası tutulur (varsayılan 50). Dönüşümler: WebP, genişlik 480, 960 ve 1440 px, responsive. AVIF F7'de, sunucu desteği teyit edilince.
- **Panel:** Arayüz Türkçe. Etiketler kaynak içinde Türkçe yazılır. Kod, tanımlayıcı ve commit mesajları İngilizce.
- **Saat ve dil:** Saat dilimi `Europe/Istanbul`. Laravel doğrulama mesajları Türkçe (`lang/tr/*.php`, Görev 1).

## Review Focus

1. **İşlem kaydına hassas veri sızması.** Şifreli bir başvuru alanı (gelir, kimlik numarası) ya da parola güncellenince `activity_log.properties` içinde düz değer görünmemeli. Test: Görev 1 `ActivityLogRedactionTest`, Görev 11 `ScholarshipApplicationTest`.
2. **Burs Komisyonu'nun kapsam dışına çıkması.** Doğrudan URL ile burs dışı bir sayfanın düzenleme ekranı ya da bir üyelik başvurusu açılırsa 403 dönmeli. Test: Görev 5 `PageScopeTest`, Görev 11 `ApplicationAccessTest`.
3. **Slug çakışması.** Çöpteki bir kayıt "iftar-2026" slug'ını tutuyorsa aynı başlıklı yeni kayıt "iftar-2026-2" almalı. Türkçe karakterler doğru çevrilmeli ("Işık Ağacı" → "isik-agaci"). Test: Görev 1 `UniqueSlugTest`.
4. **Saklama süresi dolan başvurunun dosyaları.** Kayıt silinince özel diskteki yüklenmiş belgeler de silinmeli. Toplu silme Eloquent olaylarını atlar, bu yüzden `MassPrunable` değil `Prunable` kullanılır. Test: Görev 11 `RetentionPruneTest`.
5. **Temizleyicinin editör çıktısını bozması.** Filament RichEditor'ın ürettiği başlık, liste, kalın yazı ve bağlantı korunmalı; `script`, `on*` öznitelikleri ve `javascript:` atılmalı. Test: Görev 1 `RichTextTest`.

---

## Tabloların oluşturulma sırası ve görevler

| Dalga | Görev | Tablolar | Bağımlılık |
|---|---|---|---|
| 0 | 1. Temel | paket tabloları: `permissions`, `roles`, `model_has_*`, `role_has_permissions`, `activity_log`, `media`, `settings`, `notifications`, `exports`, `imports`, `failed_import_rows`, `job_batches` | — |
| 0 | 2. Kullanıcı ve güvenlik | `users` (+ `is_active`, MFA kolonları) | 1 |
| 1a | 3. Haberler ve galeriler | `galleries`, `gallery_items`, `posts` | 2 |
| 1a | 6. Kişiler ve kurullar | `people`, `boards`, `board_members`, `representatives` | 2 |
| 1a | 9. Site ayarları | spatie settings kayıtları (tablo Görev 1'de) | 2 |
| 1b | 4. Etkinlikler ve projeler | `events`, `projects` | 2 |
| 1b | 8. Kurumsal içerikler | `newsletters`, `documents`, `faqs`, `services`, `stats` | 2 |
| 1b | 10. KVKK ve form gönderimleri | `consent_texts`, `form_submissions` + ortak başvuru altyapısı | 2 |
| 2 | 5. Sayfalar, menü, yönlendirme | `pages`, `menu_items`, `redirects` | 6, 8 |
| 2 | 7. Mezunlar ve kurumlar | `alumni`, `alumni_stories`, `partner_institutions` | 6 |
| 2 | 11. Üyelik ve burs başvuruları | `membership_applications`, `scholarship_periods`, `scholarship_applications` | 10 |
| 3 | 12. Gösterge paneli ve kapanış | — | hepsi |

## Yürütme düzeni (orkestratör)

- **Dalgalar:** Dalga 0 (Görev 1, 2) sıralı ve `main` üzerinde çalışır. Sonraki dalgalarda aynı dalgadaki görevler aynı anda **en fazla 3** uygulayıcıyla çalışır. Bir dalga, önceki dalganın bütün görevleri incelenip `main`'e birleştirilmeden ve entegrasyon adımı bitmeden başlamaz.
- **Ayrı worktree:** Paralel her görevin uygulayıcısı `isolation: worktree` ile başlatılır ve kendi git worktree'sinde çalışır. Ruling: harness worktree'yi `mumder` deposundan değil oturumun ana deposundan açarsa, orkestratör `mumder` için `git worktree add ../mumder-wt/task-N -b f2/task-N` ile elle açar ve uygulayıcıya o dizinde çalışmasını söyler; karar ledger'a yazılır.
- **Ayrı test veritabanı:** Her worktree'nin test veritabanı `mumder_test_tN`'dir. Worktree içinde test ve araç komutları `docker/wt.sh N <komut>` ile çalışır (Görev 1 yazar). Worktree'ye `.env` ana kopyadan kopyalanır; ilk komut `docker/wt.sh N composer install`.
- **Birleştirme:** Görev incelemeden geçince orkestratör worktree branch'ine commit atar. Dalga bitince branch'ler görev numarası sırasıyla **tek tek** `main`'e merge edilir; **her merge'den sonra** `main`'de `docker compose exec -T app composer check` çalıştırılır. Kırmızıysa sonraki merge'e geçilmez.
- **Ortak dosyalar:** Paralel görevler şu dosyalara dokunmaz: `composer.*`, `app/Models/User.php`, `app/Providers/**` (panel provider `PanelPanelProvider` dahil), `app/Support/Permissions.php`, `database/seeders/RolesSeeder.php`, `database/seeders/DatabaseSeeder.php`, `routes/console.php`, `lang/**`. Bu dosyalara bir ekleme gerekiyorsa uygulayıcı yapmaz, raporuna "Entegrasyon ihtiyacı" başlığıyla yazar.
- **Entegrasyon adımı:** Her dalganın merge'leri bitince orkestratör ortak dosyalardaki eklemeleri tek bir commit'te yapar: yeni seeder'ların `DatabaseSeeder`'a `$this->call()` ile eklenmesi, rapordaki izin veya rol değişiklikleri, provider ve dil eklemeleri. Ardından `composer check` ve `php artisan migrate:fresh --seed` çalışır. Commit mesajı: `chore: integrate wave N`.
- **Migration zaman aralıkları:** Her görev migration dosya adlarında yalnız kendi aralığını kullanır (`YYYY_MM_DD_HHMMSS`, saat hanesi görev numarasıdır). Paket migration'ları da yayımlandıktan sonra bu aralığa yeniden adlandırılır. Bir dalgadaki görevler birbirinin tablosuna foreign key vermez.

  | Görev | Dalga | Aralık |
  |---|---|---|
  | 1 | 0 | `2026_12_01_010000` – `2026_12_01_015959` |
  | 2 | 0 | `2026_12_01_020000` – `2026_12_01_025959` |
  | 3 | 1a | `2026_12_02_030000` – `2026_12_02_035959` |
  | 6 | 1a | `2026_12_02_060000` – `2026_12_02_065959` |
  | 9 | 1a | `2026_12_02_090000` – `2026_12_02_095959` (`database/settings`) |
  | 4 | 1b | `2026_12_03_040000` – `2026_12_03_045959` |
  | 8 | 1b | `2026_12_03_080000` – `2026_12_03_085959` |
  | 10 | 1b | `2026_12_03_100000` – `2026_12_03_105959` (settings dahil) |
  | 5 | 2 | `2026_12_04_050000` – `2026_12_04_055959` |
  | 7 | 2 | `2026_12_04_070000` – `2026_12_04_075959` |
  | 11 | 2 | `2026_12_04_110000` – `2026_12_04_115959` |
  | 12 | 3 | `2026_12_05_120000` – `2026_12_05_125959` |

---

### Task 1: Temel — paketler, ortak yapı taşları, paralel çalışma altyapısı

**Files:**
- Modify: `composer.json`, `composer.lock`, `docker/db/init.sql`, `tests/Feature/EnvironmentTest.php`, `app/Providers/AppServiceProvider.php`, `routes/console.php`, `database/seeders/DatabaseSeeder.php`
- Create:
  - `docker/wt.sh`
  - `lang/tr/{validation,auth,passwords,pagination}.php`
  - `app/Enums/{PublishStatus,ApplicationStatus,NavigationGroup}.php`
  - `app/Support/{RichText,SafeUrl,Permissions}.php`
  - `app/Casts/{CleanHtml,SafeUrlCast}.php`
  - `app/Models/Concerns/{HasUniqueSlug,Publishable,HasSeo,Sortable,LogsChanges,HasCoverImage}.php`
  - `app/Models/Contracts/Previewable.php`
  - `app/Http/Controllers/PreviewController.php`, `resources/views/preview.blade.php`
  - `app/Filament/Forms/{SeoSection,PublishSection,ImageWithAlt}.php`
  - `app/Filament/Tables/StatusColumn.php`
  - `app/Policies/ResourcePolicy.php`
  - `config/media-library.php` (yayımlanmış)
- Test: `tests/Unit/{RichTextTest,SafeUrlTest}.php`, `tests/Feature/Foundation/{UniqueSlugTest,PublishableTest,SeoFallbackTest,PreviewTest,ActivityLogRedactionTest,ParallelDbTest}.php`. Testler için `tests/Fixtures/Article.php` modeli ve tabloyu testte açan bir yardımcı.

**Interfaces (Produces):**
- **Enum'lar:**
  - `PublishStatus`: `Draft = 'draft'` ("Taslak"), `Published = 'published'` ("Yayında").
  - `ApplicationStatus`: `New = 'yeni'` ("Yeni"), `InProgress = 'islemde'` ("İşlemde"), `Done = 'tamamlandi'` ("Tamamlandı"), `Rejected = 'reddedildi'` ("Reddedildi").
  - `NavigationGroup`: `Content` "İçerik", `Organization` "Kurumsal", `Alumni` "Mezunlar", `Applications` "Başvurular", `Site` "Site", `System` "Sistem".
  - Hepsi Filament `HasLabel`.
- **Blueprint makroları** (`AppServiceProvider`):
  - `publishable()` → `status` varchar(16) index, `published_at` datetime nullable index.
  - `seo()` → `seo_title` varchar(70) nullable, `seo_description` varchar(170) nullable.
  - `focalPoint(string $prefix)` → `{prefix}_focal_x` ve `{prefix}_focal_y` tinyint unsigned, varsayılan 50.
  - `applicationColumns()` → `status` varchar(16) index varsayılan `yeni`, `assigned_to` FK users nullOnDelete, `internal_note` text nullable, `consent_text_id` FK consent_texts restrictOnDelete, `consented_at` datetime, `ip_hash` char(64), `retention_until` date nullable index.
- **Trait'ler:**
  - `HasUniqueSlug`: `slugSource(): string` (varsayılan `'title'`). Boş slug'ı oluşturur; `withTrashed` üzerinde `-2`, `-3` … dener.
  - `Publishable`: `scopePublished(Builder)`, `isPublished(): bool`, `isScheduled(): bool`, `publishState(): string` (`draft` | `scheduled` | `published`). `saving` olayında yayınlanan ama tarihsiz kayda `now()` yazar.
  - `HasSeo`: `seoTitle(): string`, `seoDescription(): string`, `ogImageUrl(): ?string`. `seoDescriptionSource(): ?string` modelde ezilebilir.
  - `Sortable`: `creating` olayında `sort_order = max + 1`. `scopeOrdered`.
  - `LogsChanges`: spatie `LogsActivity` sarmalayıcısı. `logAll()->logExcept($this->sensitiveAttributes())->logOnlyDirty()->dontSubmitEmptyLogs()`. `sensitiveAttributes(): array` varsayılan olarak `encrypted` cast'li bütün alanları ve `password`, `remember_token`, `app_authentication_secret`, `app_authentication_recovery_codes` alanlarını döner.
  - `HasCoverImage`: `cover` (tek dosya) ve `og_image` koleksiyonları; `cover` için 480/960/1440 WebP responsive dönüşümleri; `coverUrl(string $conversion = '960'): ?string`.
- **Destek sınıfları:**
  - `RichText::clean(?string $html): string`: symfony/html-sanitizer.
    - İzinli etiketler: `p br strong b em i u s ul ol li h2 h3 h4 blockquote a table thead tbody tr th td hr`.
    - `a` için öznitelikler: `href`, `target`. `target="_blank"` olan bağlantıya `rel="noopener noreferrer"` eklenir.
    - Şemalar: `http`, `https`, `mailto`, `tel`.
  - `SafeUrl::clean(?string $url, bool $allowRelative = false): ?string`. Geçersizse `null`. Göreli yol yalnız `/` ile başlar, `//` ile başlamaz.
  - `CleanHtml` cast: `set` sırasında `RichText::clean`. `SafeUrlCast` cast'i (`SafeUrlCast::class.':relative'` seçeneğiyle). Geçersiz URL `ValidationException` fırlatmaz, `null` yazar. Formda ayrıca `SafeUrlRule` doğrulama kuralı kullanılır; bu kural da bu görevde, `app/Rules/SafeUrlRule.php` dosyasında yazılır.
- **İzin listesi** (`App\Support\Permissions`):
  - `RESOURCES`: `posts, galleries, events, projects, pages, newsletters, documents, faqs, services, stats, people, boards, representatives, alumni, alumni_stories, partner_institutions, menu_items, redirects, consent_texts, form_submissions, membership_applications, scholarship_periods, scholarship_applications, users, roles, activity_log, settings`.
  - `ABILITIES`: `view_any, view, create, update, delete, restore, force_delete, publish, export`.
  - Özel izinler: `pages.update_scholarship`, `faqs.manage_scholarship`.
  - `Permissions::all(): array<string>` ve `Permissions::for(string $resource): array<string>` (`"{resource}.{ability}"`).
  - `Permissions::superAdminOnly(): array<string>`: `form_submissions`, `membership_applications`, `scholarship_applications` için `delete` ve `force_delete`. Bu izinler hiçbir role atanamaz; Roller ekranı bunları göstermez.
- **Temel policy:** `ResourcePolicy` soyut sınıfı; `protected string $resource`. Her ability `$user->can("{$this->resource}.{ability}")` döner. `publish(User, Model)` de bu sınıfta.
- **Filament bileşenleri:**
  - `SeoSection::make()`: daraltılmış bölüm. `seo_title` (maks. 70, sayaç), `seo_description` (maks. 170), `og_image` yükleme.
  - `PublishSection::make()`: `status` Select, `published_at` DateTimePicker. Kullanıcıda `{resource}.publish` yoksa `status` yalnız `draft` olabilir.
  - `ImageWithAlt::make(string $collection = 'cover', string $prefix = 'cover')`: `SpatieMediaLibraryFileUpload` (`->image()->imageEditor()`, maks. 8 MB, jpg/png/webp) + `{prefix}_alt` TextInput (görsel varsa zorunlu, maks. 160) + odak noktası için iki sayı alanı, 0–100. Filament'te `Slider` bileşeni varsa o kullanılır.
  - `StatusColumn::make()`: rozet kolonu. Taslak gri, Zamanlandı sarı, Yayında yeşil.
- **Önizleme:**
  - Rota: `GET /onizleme/{type}/{id}`, adı `preview`, `signed` middleware. `type` modelin sınıf adının base64url hâlidir; imza değiştirmeyi önler. Sınıf `Previewable` arayüzünü uygulamıyorsa 404.
  - Görünüm geçicidir: başlık, temizlenmiş gövde ve "Önizleme" şeridi. F5 gerçek şablonlarla değiştirir.
  - `Previewable::previewUrl(): string` 30 dakikalık imzalı URL üretir.
  - Filament aksiyonu: `App\Filament\Actions\PreviewAction` ("Sitede önizle", yeni sekme).
- **Paralel test altyapısı:**
  - `docker/wt.sh <N> <komut…>`: `mumder-v2-app` imajıyla, `mumder-v2_default` ağında, host UID ile, içinde çalıştırıldığı worktree'nin kökünü (`git rev-parse --show-toplevel`) `/app`'e bağlayarak komut çalıştırır. Ortam: `DB_HOST=db`, `DB_DATABASE=mumder_test_tN`.
  - `docker/db/init.sql`'e `GRANT ALL ON \`mumder\_test%\`.* TO 'mumder'@'%'` eklenir. Mevcut volume için aynı GRANT bir kez root ile elle uygulanır.
  - `EnvironmentTest` "uses the test database" beklentisi `toStartWith('mumder_test')` olur.
- **Diğer:**
  - `routes/console.php`: `Schedule::command('model:prune')->daily();`.
  - `DatabaseSeeder`: seeder'ları açık `$this->call([...])` listesiyle çalıştırır; listeye eklemeyi dalga sonlarında orkestratör yapar.

- [ ] **Step 1: Paketleri ekle.** `composer require spatie/laravel-permission spatie/laravel-activitylog spatie/laravel-medialibrary filament/spatie-laravel-media-library-plugin spatie/laravel-settings filament/spatie-laravel-settings-plugin symfony/html-sanitizer`. Çözülen sürümler Tech Stack'teki aralıklarda olmalı; değilse dur. Migration'ları yayımla:
  - permission
  - activitylog
  - medialibrary
  - settings
  - `make:notifications-table`
  - `make:queue-batches-table`
  - `vendor:publish --tag=filament-actions-migrations` (exports, imports, failed_import_rows)

  Sonra `migrate` çalıştır.
- [ ] **Step 2: Başarısız testleri yaz.**

```php
// tests/Unit/RichTextTest.php
it('keeps Filament RichEditor formatting', function () {
    $html = '<h2>Başlık</h2><p><strong>Kalın</strong> <em>eğik</em> <a href="https://mumder.org.tr">bağlantı</a></p><ul><li>bir</li></ul>';
    expect(RichText::clean($html))->toBe($html);
});
it('drops scripts, handlers and javascript links', function () {
    expect(RichText::clean('<p onclick="x()">a</p><script>x()</script><a href="javascript:alert(1)">b</a>'))
        ->toBe('<p>a</p><a>b</a>');
});
it('adds rel to new-tab links', function () {
    expect(RichText::clean('<a href="https://x.co" target="_blank">x</a>'))
        ->toBe('<a href="https://x.co" target="_blank" rel="noopener noreferrer">x</a>');
});

// tests/Unit/SafeUrlTest.php
it('allows http, https, mailto and tel only', fn (string $in, ?string $out) => expect(SafeUrl::clean($in))->toBe($out))
    ->with([['https://a.co/b', 'https://a.co/b'], ['tel:+902120000000', 'tel:+902120000000'],
        ['mailto:a@b.co', 'mailto:a@b.co'], ['javascript:alert(1)', null], ['//evil.com', null],
        ['/medya/haberler', null], ['ftp://x', null], ['', null]]);
it('allows site-relative paths when asked', function () {
    expect(SafeUrl::clean('/medya/haberler', allowRelative: true))->toBe('/medya/haberler');
    expect(SafeUrl::clean('//evil.com', allowRelative: true))->toBeNull();
});

// tests/Feature/Foundation/UniqueSlugTest.php  (Fixture: Article uses HasUniqueSlug, SoftDeletes)
it('transliterates Turkish', fn () => expect(Article::create(['title' => 'Işık Ağacı Şöleni'])->slug)->toBe('isik-agaci-soleni'));
it('skips slugs held by trashed records', function () {
    Article::create(['title' => 'İftar 2026'])->delete();
    expect(Article::create(['title' => 'İftar 2026'])->slug)->toBe('iftar-2026-2');
});
it('does not change slug when the title changes', function () {
    $a = Article::create(['title' => 'Eski']); $a->update(['title' => 'Yeni']);
    expect($a->fresh()->slug)->toBe('eski');
});

// tests/Feature/Foundation/PublishableTest.php
it('hides drafts and future posts, shows due ones', function () {
    $this->travelTo('2026-12-01 10:00');
    Article::create(['title' => 'a', 'status' => 'draft']);
    Article::create(['title' => 'b', 'status' => 'published', 'published_at' => '2026-12-01 10:01']);
    Article::create(['title' => 'c', 'status' => 'published', 'published_at' => '2026-12-01 09:59']);
    expect(Article::published()->pluck('title')->all())->toBe(['c']);
    $this->travelTo('2026-12-01 10:02');
    expect(Article::published()->count())->toBe(2);
});
it('stamps published_at when publishing without a date', function () {
    $this->freezeTime();
    expect(Article::create(['title' => 'd', 'status' => 'published'])->published_at->equalTo(now()))->toBeTrue();
});

// tests/Feature/Foundation/SeoFallbackTest.php
it('falls back to title and plain-text body', function () {
    $a = Article::create(['title' => 'Başlık', 'body' => '<p>'.str_repeat('kelime ', 40).'</p>']);
    expect($a->seoTitle())->toBe('Başlık')->and(mb_strlen($a->seoDescription()))->toBeLessThanOrEqual(160)
        ->and($a->seoDescription())->not->toContain('<p>');
});

// tests/Feature/Foundation/PreviewTest.php
it('renders a signed preview of a draft and rejects unsigned access', function () {
    $a = Article::create(['title' => 'Taslak haber', 'status' => 'draft']);
    $this->get($a->previewUrl())->assertOk()->assertSee('Taslak haber')->assertSee('Önizleme');
    $this->get(route('preview', ['type' => 'x', 'id' => $a->id]))->assertForbidden();
});

// tests/Feature/Foundation/ActivityLogRedactionTest.php  (Fixture model with an 'encrypted' cast field 'secret')
it('never writes encrypted attributes to the activity log', function () {
    $m = SecretFixture::create(['title' => 't', 'secret' => 'GİZLİ-123']);
    $m->update(['secret' => 'GİZLİ-456', 'title' => 't2']);
    expect(json_encode(Activity::all()->pluck('properties')))->not->toContain('GİZLİ');
});

// tests/Feature/Foundation/ParallelDbTest.php
it('allows the app user to create per-worktree test databases', function () {
    DB::statement('CREATE DATABASE IF NOT EXISTS mumder_test_probe');
    DB::statement('DROP DATABASE mumder_test_probe');
    expect(true)->toBeTrue();
});
```

- [ ] **Step 3: Kırmızıyı doğrula.** Run: `docker compose exec -T app ./vendor/bin/pest tests/Unit tests/Feature/Foundation`. Expected: FAIL (sınıflar yok).
- [ ] **Step 4: Interfaces bloğundaki her şeyi uygula.** Türkçe doğrulama dosyaları Laravel'in `lang:publish` İngilizce dosyalarının çevirisidir; alan adları için `attributes` boş kalır.
- [ ] **Step 5: Yeşili doğrula.** Run: `docker compose exec -T app composer check`. Expected: hepsi PASS.
- [ ] **Step 6: Paralel altyapıyı dene.** Orkestratör geçici bir worktree açar (`git worktree add ../mumder-wt/task-0 -b tmp/wt-probe`), `.env`'yi kopyalar ve worktree içinde `docker/wt.sh 0 composer install`, ardından `docker/wt.sh 0 php artisan migrate:fresh --force` ve `docker/wt.sh 0 ./vendor/bin/pest`. Expected: yeşil, testler `mumder_test_t0` üzerinde. Worktree ve branch silinir.
- [ ] **Step 7: Commit (orkestratör).** `feat: add foundation packages, shared model concerns and parallel test tooling`

---

### Task 2: Kullanıcılar, roller, güvenlik

**Files:**
- Modify: `app/Models/User.php`, `app/Providers/Filament/PanelPanelProvider.php`, `app/Providers/AppServiceProvider.php` (Gate::before)
- Create:
  - migration `add_security_columns_to_users_table`
  - `database/seeders/RolesSeeder.php` (Görev 2 `DatabaseSeeder` listesine kendisi ekler; dalga 0 sıralı)
  - `app/Console/Commands/CreateAdmin.php`
  - `app/Policies/{UserPolicy,RolePolicy,ActivityPolicy}.php`
  - `app/Filament/Resources/Users/…`, `app/Filament/Resources/Roles/…`, `app/Filament/Resources/Activities/…`
  - `app/Http/Middleware/EnsureMultiFactorIsSetUp.php` (yalnız gerekirse; Step 4'e bak)
- Test: `tests/Feature/Security/{PanelAccessTest,RoleMatrixTest,MfaTest,LoginThrottleTest,SessionInvalidationTest,UserResourceTest,ActivityResourceTest}.php`

**Interfaces:**
- Consumes: `Permissions`, `ResourcePolicy`, `NavigationGroup`, `LogsChanges` (Görev 1).
- Produces:
  - **Rol adları:** `super_admin` "Süper Admin", `editor` "Editör", `burs_komisyonu` "Burs Komisyonu", `uyelik_sorumlusu` "Üyelik Sorumlusu", `izleyici` "İzleyici".
  - **`users` kolonları:** `is_active` bool varsayılan true, `app_authentication_secret` text nullable, `app_authentication_recovery_codes` text nullable, `last_login_at` datetime nullable.
  - **`User` metotları:**
    - `canAccessPanel(Panel): bool` → `is_active` ve en az bir rol (F1'den kalan iş).
    - `requiresMultiFactor(): bool` → `super_admin`, `burs_komisyonu` ya da `uyelik_sorumlusu` rolü var.
    - `isSuperAdmin(): bool`.
  - **Komut:** `php artisan mumder:create-admin {email} {--name=}`. Parolayı gizli girdiyle sorar, `super_admin` rolü verir.
- **Rol–izin matrisi** (`RolesSeeder`, tekrar çalıştırılabilir; `Gate::before` → `super_admin` her şeye yetkili):

  | Rol | İzinler |
  |---|---|
  | `editor` | İçerik kaynaklarının tümünde tüm ability'ler (`posts, galleries, events, projects, pages, newsletters, documents, faqs, services, stats, people, boards, representatives, alumni, alumni_stories, partner_institutions, menu_items, redirects`) |
  | `burs_komisyonu` | `scholarship_applications.{view_any,view,update,export}`, `scholarship_periods.*`, `pages.view_any`, `pages.update_scholarship`, `faqs.view_any`, `faqs.manage_scholarship` |
  | `uyelik_sorumlusu` | `membership_applications.{view_any,view,update,export}` |
  | `izleyici` | İçerik kaynaklarında yalnız `view_any`, `view`. Başvuru, kullanıcı, ayar ve işlem kaydı yok |

  - `consent_texts`, `users`, `roles`, `activity_log`, `settings` izinleri yalnız Süper Admin'dedir (SPEC §3 "Süper Admin: her şey").
  - **İletişim ve bağış gönderimleri** (`form_submissions.*`) role değil izne bağlıdır. Seeder bu izinleri başlangıçta hiçbir role vermez, yani yalnız Süper Admin görür. Süper Admin Roller ekranından `form_submissions.{view_any,view,update,export}` izinlerini başka rollere verebilir.
  - **Kalıcı silme:** `form_submissions`, `membership_applications`, `scholarship_applications` için `delete` ve `force_delete` izin listesinde vardır ama Roller ekranında gösterilmez ve başka role verilemez. Bu kaynakların policy'leri `delete` için izinden bağımsız olarak `isSuperAdmin()` döner (KVKK).
  - Test: Süper Admin bir role `form_submissions.view_any` verince o roldeki kullanıcı listeyi görür; aynı role `form_submissions.delete` atanmaya çalışılırsa reddedilir ve kullanıcı silemez.

- **Kaynaklar:**

  | Kaynak | Liste kolonları | Filtreler | Form alanları |
  |---|---|---|---|
  | Kullanıcılar (Sistem) | ad, e-posta, rol rozetleri, aktif, MFA kurulu mu, son giriş | rol, aktif | ad, e-posta (benzersiz), roller (çoklu seçim), aktif, parola (oluştururken zorunlu, düzenlerken isteğe bağlı; min 12) |
  | Roller (Sistem) | ad, kullanıcı sayısı, izin sayısı | — | ad (yalnız okunur, roller sabit), izinler (kaynak başlıklarına gruplanmış CheckboxList) |
  | İşlem kaydı (Sistem) | tarih, kullanıcı, olay, kayıt türü + id | kullanıcı, kayıt türü, tarih aralığı | yalnız görüntüleme: değişen alanlar (önce/sonra tablosu) |

- [ ] **Step 1: Başarısız testleri yaz.**

```php
// PanelAccessTest
it('denies users without a role or inactive users', function () {
    expect(User::factory()->create()->canAccessPanel(Filament::getPanel('panel')))->toBeFalse();
    expect(userWithRole('editor', ['is_active' => false])->canAccessPanel(Filament::getPanel('panel')))->toBeFalse();
    expect(userWithRole('editor')->canAccessPanel(Filament::getPanel('panel')))->toBeTrue();
});
// RoleMatrixTest
it('grants the matrix', function (string $role, string $perm, bool $expected) {
    expect(userWithRole($role)->can($perm))->toBe($expected);
})->with([
    ['editor', 'posts.publish', true], ['editor', 'settings.update', false], ['editor', 'scholarship_applications.view_any', false],
    ['burs_komisyonu', 'scholarship_applications.export', true], ['burs_komisyonu', 'membership_applications.view_any', false],
    ['uyelik_sorumlusu', 'membership_applications.view', true], ['uyelik_sorumlusu', 'posts.update', false],
    ['izleyici', 'posts.view', true], ['izleyici', 'posts.update', false], ['izleyici', 'form_submissions.view_any', false],
    ['super_admin', 'users.delete', true], ['editor', 'scholarship_applications.delete', false],
]);
// MfaTest
it('requires MFA for super admin and applicant-data roles only', function () {
    expect(userWithRole('super_admin')->requiresMultiFactor())->toBeTrue();
    expect(userWithRole('burs_komisyonu')->requiresMultiFactor())->toBeTrue();
    expect(userWithRole('editor')->requiresMultiFactor())->toBeFalse();
});
it('sends a super admin without MFA to the setup screen', function () {
    $this->actingAs(userWithRole('super_admin'))->get('/panel')->assertRedirectContains('/panel');  // setup URL Step 4'te sabitlenir
});
// LoginThrottleTest
it('throttles the sixth failed login within a minute', function () { /* Livewire login formu 5 kez yanlış, 6. denemede throttle mesajı */ });
// SessionInvalidationTest
it('logs out other sessions when the password changes', function () {
    $u = userWithRole('editor');
    $this->actingAs($u)->get('/panel')->assertOk();
    $u->update(['password' => 'yeni-parola-12345']);
    $this->get('/panel')->assertRedirect('/panel/login');
});
// UserResourceTest
it('lets only super admin list users', function () {
    $this->actingAs(userWithRole('editor'))->get('/panel/users')->assertForbidden();
    $this->actingAs(userWithRole('super_admin', mfa: true))->get('/panel/users')->assertOk();
});
// ActivityResourceTest
it('records who changed a user', function () {
    $admin = userWithRole('super_admin', mfa: true); $this->actingAs($admin);
    $u = userWithRole('editor'); $u->update(['name' => 'Yeni Ad']);
    expect(Activity::latest('id')->first()->causer_id)->toBe($admin->id);
});
```

  `userWithRole(string $role, array $attrs = [], bool $mfa = false): User` yardımcısı `tests/Pest.php`'ye eklenir. `mfa: true` sahte bir `app_authentication_secret` yazar.
- [ ] **Step 2: Kırmızıyı doğrula.** Run: `docker compose exec -T app ./vendor/bin/pest tests/Feature/Security`. Expected: FAIL.
- [ ] **Step 3: Kullanıcı modeli, rol seeder'ı, `Gate::before`, komut ve kaynakları yaz.** Panelde dashboard'dan `FilamentInfoWidget` kaldırılır, `AccountWidget` kalır (F1'den kalan iş). `AuthenticateSession` panel middleware'inde olmalı.
- [ ] **Step 4: MFA.** `multiFactorAuthentication([AppAuthentication::make()->recoverable()])`. Filament'in `isRequired` parametresi Closure kabul ediyorsa `isRequired: fn () => auth()->user()?->requiresMultiFactor() ?? false` verilir. Kabul etmiyorsa `EnsureMultiFactorIsSetUp` middleware'i yazılır: MFA gerektiren ama kurmamış kullanıcıyı Filament profil sayfasının MFA bölümüne yönlendirir. Yönlendirme URL'si testte sabitlenir. Filament QR kod için paket isterse `pragmarx/google2fa-qrcode` eklenir ve raporda yazılır.
- [ ] **Step 5: Yeşili doğrula.** `composer check`. Expected: PASS.
- [ ] **Step 6: Commit (orkestratör).** `feat: add roles, permissions, MFA and user management`

---

## İçerik görevleri için ortak kalıp (Görev 3–11)

Her tablo için aşağıdaki kurallar geçerlidir, görev metninde tekrar edilmez:
- **Model:** `$fillable` açıkça yazılır, `$guarded = []` kullanılmaz. Gereken trait'ler Görev 1'den alınır: `HasUniqueSlug`, `Publishable`, `HasSeo`, `Sortable`, `HasCoverImage`, `SoftDeletes`, `LogsChanges`. Zengin metin alanı `CleanHtml`, URL alanı `SafeUrlCast` cast'iyle tanımlanır.
- **Policy:** `{Model}Policy extends ResourcePolicy`, `$resource = '<tablo adı>'`.
- **Factory:** Türkçe faker verisi.
- **Filament kaynağı:**
  - `NavigationGroup` ve Türkçe model etiketleri (`$modelLabel`, `$pluralModelLabel`).
  - Arama: başlık veya ad alanında.
  - Soft delete varsa `TrashedFilter`; `sort_order` varsa `->reorderable('sort_order')->defaultSort('sort_order')`.
  - Toplu işlemler: sil, geri al. Yayınlanabilen modellerde toplu "Yayınla" ve "Taslağa al" da var (`publish` izni ister).
  - Yayınlanabilen modellerde `StatusColumn`, `PublishSection`, `SeoSection` ve `PreviewAction` bulunur.
- **Testler** (`tests/Feature/Content/<Model>Test.php`), en az şunlar:
  1. Kaynak listesi editöre açık, izleyiciye salt okunur (oluşturma butonu yok, `create` sayfası 403).
  2. Form zorunlu alan doğrulaması (Livewire `fillForm` + `assertHasFormErrors`).
  3. Modele özgü kural testleri (görevde listelenir).
  4. Soft delete varsa sil → çöp kutusunda görün → geri al.
  5. Zengin metin alanında `<script>` kaydedilmez.

---

### Task 3: Haberler/duyurular ve galeriler

**Files:**
- Create: migration'lar (`galleries`, `gallery_items`, `posts`), `app/Models/{Gallery,GalleryItem,Post}.php`, `app/Enums/PostType.php`, policy'ler, factory'ler, `app/Filament/Resources/{Posts,Galleries}/…` (galeri öğeleri `GalleryResource` içinde Repeater/relation manager)
- Test: `tests/Feature/Content/{PostTest,GalleryTest}.php`

**Şema:**
- `galleries`: id, title, slug (unique), description text nullable, `publishable()`, `seo()`, timestamps, softDeletes.
- `gallery_items`: id, gallery_id FK cascadeOnDelete, alt varchar(160), caption varchar(255) nullable, `focalPoint('image')`, sort_order, timestamps. Medya koleksiyonu `image`, tek dosya.
- `posts`:
  - Kimlik ve metin: id, type varchar(16) index (`haber` | `duyuru`), title, slug (unique), excerpt varchar(300) nullable, body longText.
  - Kapak: cover_alt varchar(160) nullable, `focalPoint('cover')`.
  - İlişki ve öne çıkarma: gallery_id FK galleries nullOnDelete nullable, is_featured bool index, featured_until datetime nullable.
  - Kaynak ve mükerrer: source_url varchar(500) nullable, possible_duplicate_of_id FK posts nullOnDelete nullable (F3 doldurur).
  - Ortak: `publishable()`, `seo()`, timestamps, softDeletes.

**Model kuralları:**
- `PostType` enum'u: `Haber` "Haber", `Duyuru` "Duyuru".
- `Post::scopeFeatured()`: yayında, `is_featured` işaretli ve `featured_until` boş ya da gelecekte.

**Kaynaklar:**

| Kaynak | Liste kolonları | Filtreler | Form alanları |
|---|---|---|---|
| Haberler ve Duyurular (İçerik) | kapak küçük resmi, başlık, tür rozeti, durum, yayın tarihi, manşette, olası mükerrer ikonu | tür, durum (taslak/zamanlanmış/yayında), manşette, olası mükerrer, çöp | **Ana:** tür, başlık, slug (boşsa otomatik), özet (maks. 300), gövde (RichEditor). **Medya:** `ImageWithAlt('cover')`, galeri seçimi. **Manşet:** manşette göster, manşet bitiş tarihi. **Kaynak:** kaynak bağlantısı (SafeUrl). `PublishSection`, `SeoSection` |
| Galeriler (İçerik) | kapak (ilk öğe), başlık, öğe sayısı, durum, yayın tarihi | durum, çöp | başlık, slug, açıklama; öğeler Repeater: görsel (`ImageWithAlt('image','image')`), alt, açıklama; sıralanabilir. `PublishSection`, `SeoSection` |

**Modele özgü testler:**
- `featured()` yalnız süresi dolmamış manşetleri döner.
- Galeri öğesi alt metinsiz kaydedilemez.
- `source_url = 'javascript:alert(1)'` form hatası verir.
- Olası mükerrer filtresi yalnız `possible_duplicate_of_id` dolu kayıtları listeler.

**Revizyon maddeleri (altyapı):** 1. Bölüm · Ana sayfa 1 ve 8 · 2. Bölüm · Çalışmayan öğeler 2 · İçerik düzeltmeleri 4 · 3. Bölüm · Ana sayfa 2.

- [ ] Step 1: Testleri yaz. · Step 2: Kırmızıyı doğrula (`docker/wt.sh 3 ./vendor/bin/pest tests/Feature/Content`). · Step 3: Uygula. · Step 4: `docker/wt.sh 3 composer check` yeşil. · Step 5: Commit (orkestratör) `feat: add posts and galleries with panel resources`.

---

### Task 4: Etkinlikler ve projeler

**Files:** migration'lar (`events`, `projects`), `app/Models/{Event,Project}.php`, `app/Enums/ProjectStatus.php`, policy'ler, factory'ler, `app/Filament/Resources/{Events,Projects}/…`. Test: `tests/Feature/Content/{EventTest,ProjectTest}.php`

**Şema:**
- `events`:
  - Metin: id, title, slug (unique), summary varchar(300) nullable, body longText.
  - Zaman ve yer: starts_at datetime index, ends_at datetime nullable, location varchar(255) nullable.
  - Bağlantılar: map_url varchar(500) nullable, registration_url varchar(500) nullable.
  - Kapak: cover_alt, `focalPoint('cover')`.
  - Ortak: possible_duplicate_of_id FK events nullable, `publishable()`, `seo()`, timestamps, softDeletes.
- `projects`: id, name, slug (unique), summary varchar(300) nullable, body longText, status varchar(16) (`yuruyor` | `tamamlandi` | `askida`), cover_alt, `focalPoint('cover')`, sort_order, `seo()`, timestamps, softDeletes.
- Projeler yayınlanabilen içerik değildir (SPEC'te taslak alanı yok). Gizlemek için çöp kutusu kullanılır.

**Model kuralları:**
- `Event::scopeUpcoming()`: yayında ve `COALESCE(ends_at, starts_at) >= now()`, `starts_at` artan sırada.
- `Event::scopePast()`: tersi, azalan sırada.
- Elle taşıma yok (SPEC §2).
- Doğrulama: `ends_at >= starts_at`.

**Kaynaklar:**

| Kaynak | Liste kolonları | Filtreler | Form alanları |
|---|---|---|---|
| Etkinlikler (İçerik) | kapak, başlık, başlangıç, yer, yaklaşan/geçmiş rozeti, durum | yaklaşan/geçmiş (TernaryFilter), durum, olası mükerrer, çöp | başlık, slug, özet, gövde, başlangıç ve bitiş (DateTimePicker), yer, harita bağlantısı, kayıt bağlantısı (SafeUrl), `ImageWithAlt('cover')`, `PublishSection`, `SeoSection` |
| Projeler (İçerik) | kapak, ad, durum rozeti (Yürüyor / Tamamlandı / Askıda) | durum, çöp | ad (Türkçe), slug, özet, gövde, durum, `ImageWithAlt('cover')`, `SeoSection`; sıralanabilir |

**Modele özgü testler:**
- Devam eden etkinlik (`starts_at` geçmişte, `ends_at` gelecekte) `upcoming` içinde görünür.
- `ends_at` boşsa `starts_at` ölçüt alınır.
- Saat sınırında doğru davranır (`travelTo`).
- `ends_at < starts_at` form hatası verir.

**Revizyon maddeleri:** 2. Bölüm · Ana sayfa 2 · 3. Bölüm · İç sayfalar 4.

- [ ] Step 1–4 (Görev 3 kalıbı; worktree `task-4`). · Step 5: Commit (orkestratör) `feat: add events and projects`.

---

### Task 5: Sabit sayfalar, menü ve yönlendirmeler

**Files:**
- Create:
  - migration'lar (`pages`, `menu_items`, `redirects`), `app/Models/{Page,MenuItem,Redirect}.php`, `app/Enums/{PageTemplate,MenuLocation,ButtonStyle}.php`, policy'ler, factory'ler
  - `app/Filament/Resources/{Pages,MenuItems,Redirects}/…`
  - `app/Http/Controllers/RedirectFallbackController.php` ve `routes/web.php` içinde `Route::fallback` (2. dalgada bu dosyaya yalnız bu görev dokunur; fallback dosyanın en sonunda kalır)
  - `database/seeders/SiteStructureSeeder.php` (`DatabaseSeeder`'a entegrasyon adımında `BoardsSeeder`'dan sonra eklenir)
- Test: `tests/Feature/Content/{PageTest,PageScopeTest,MenuItemTest,RedirectTest,SiteStructureSeederTest}.php`

**Şema:**
- `pages`: id, parent_id FK pages nullOnDelete nullable, title, slug (unique), body longText nullable, template varchar(32) varsayılan `default`, template_options json nullable, sort_order, `publishable()`, `seo()`, timestamps, softDeletes.
- `menu_items`: id, location varchar(16) (`header` | `footer`), parent_id FK menu_items cascadeOnDelete nullable, label varchar(80), page_id FK pages nullOnDelete nullable, url varchar(500) nullable, sort_order, is_button bool, button_style varchar(16) nullable (`outline` | `solid`), timestamps.
- `redirects`: id, from_path varchar(500) unique, to_path varchar(500), status_code smallint varsayılan 301, hits unsigned int varsayılan 0, last_hit_at datetime nullable, timestamps.

**Model kuralları:**
- **Sayfa şablonları:** `PageTemplate` = `default` "Standart", `board` "Kurul listesi", `founders` "Kurucular ve önceki başkanlar", `representatives` "Temsilcilikler", `documents` "Belgeler", `faq` "Sıkça sorulan sorular", `contact` "İletişim", `form` "Form sayfası".
- **Şablon seçenekleri** (`template_options`, şablona göre koşullu alanlar):
  - `board` → `board_id` (`boards` tablosundan seçim)
  - `representatives` → `scope` (`il` | `ulke`)
  - `documents` → `category`
  - `faq` → `category`
  - `form` → `form_type` (`uyelik` | `burs` | `bagis` | `iletisim`)
- **Sayfa yolu:** `Page::path(): string` atalarının slug'larını birleştirir (`/hakkimizda/tarihcemiz`).
- **Burs bölümü:** `Page::isInSection(string $rootSlug): bool`.
- **Burs Komisyonu kapsamı:**
  - `PagePolicy::update` = `pages.update` izni ya da (`pages.update_scholarship` izni ve `isInSection('burs')`).
  - `PageResource::getEloquentQuery()`: kullanıcının `pages.update` izni yoksa yalnız burs ağacını listeler.
- **Menü:**
  - `page_id` ile `url` alanlarından tam biri dolu olmalı.
  - `url` site içi yol ya da SafeUrl olmalı.
  - En fazla 3 seviye: Hakkımızda › Biz Kimiz › Tarihçemiz.
  - `is_button` yalnız üst seviyede ve `header` konumunda olabilir.
- **Yönlendirme:**
  - `from_path` `/` ile başlar.
  - `to_path` başka bir yönlendirmenin `from_path`'i olamaz (tek atlama). `from_path` ile `to_path` aynı olamaz.
  - `RedirectFallbackController`: eşleşen kayıt varsa `hits` değerini artırır ve `status_code` ile yönlendirir; yoksa 404.
  - Yolda sorgu dizesi yok sayılır ve sondaki `/` normalize edilir.
- **Site yapısı seeder'ı:**
  - SPEC §4'teki header menüsünü ve revizyon listesi 1. Bölüm'deki alt menüleri birebir kurar. Hakkımızda 3 kademelidir.
  - Header butonları: Üye Ol (`outline`), Destek Ol (`solid`, `/destek-ol`).
  - Footer menüsünde şunlar var: Logo ve Basın Kiti, KVKK, Çerez Politikası, hızlı linkler.
  - Gereken sabit sayfalar yer tutucu gövdeyle ve **taslak** olarak açılır. Yer tutucu metni: "İçerik hazırlanıyor."
  - Liste sayfaları (haberler, etkinlikler, projeler, galeri, bülten, mezunlar, anlaşmalı kurumlar) menüde `url` ile bağlanır: `/medya/haberler`, `/faaliyetler/etkinlikler`, `/faaliyetler/projeler`, `/medya/galeri`, `/medya/bulten`, `/mezunlar/degerli-mezunlarimiz`, `/mezunlar/mezun-hikayeleri`, `/mezunlar/anlasmali-kurumlar`.
  - "Marmara Üniversitesi ve MÜMDER" sayfası `board` şablonundadır; `board_id` Rektörlerimiz kaydıdır (SPEC §2).
  - Seeder tekrar çalıştırılabilir (slug ile `updateOrCreate`) ve panelde yapılmış düzenlemeleri ezmez: kayıt varsa dokunmaz.

**Kaynaklar:**

| Kaynak | Liste kolonları | Filtreler | Form alanları |
|---|---|---|---|
| Sayfalar (Site) | başlık, yol (`path()`), şablon, durum | şablon, üst sayfa, durum, çöp | başlık, slug, üst sayfa, şablon + koşullu seçenekler, gövde, `PublishSection`, `SeoSection`; sıralanabilir |
| Menü (Site) | etiket, konum, üst öğe, hedef (sayfa yolu ya da URL), buton | konum, üst öğe | konum, üst öğe, etiket, hedef türü (sayfa/bağlantı) → sayfa ya da URL, buton mu, buton stili; aynı üst öğe altında sıralanabilir |
| Yönlendirmeler (Site) | kaynak yol, hedef, kod, tıklanma, son tıklanma | kod | kaynak yol, hedef, kod (301/302) |

**Modele özgü testler:**
- `PageScopeTest`:
  - Burs Komisyonu `/burs/burs-programi` sayfasını düzenleyebilir.
  - `/hakkimizda/tarihcemiz` düzenleme URL'si 403 döner ve listede görünmez.
- Menü: hem `page_id` hem `url` dolu kayıt reddedilir; 4. seviye reddedilir; footer'da buton reddedilir.
- Yönlendirme:
  - `/tarihcemiz.html` → 301 `/hakkimizda/tarihcemiz` ve `hits` 1 olur.
  - Zincir kurmaya çalışan kayıt reddedilir.
  - Eşleşme yoksa 404.
- Seeder:
  - İki kez çalışınca kayıt sayısı değişmez.
  - Header'da 6 başlık ve 2 buton var; Hakkımızda altında 6 madde var.

**Revizyon maddeleri:** 1. Bölüm · Üst menü 1–4 · Hakkımızda alt menüsü 1–3 · 2. Bölüm · Üst menü ve Hakkımızda 2 · 3. Bölüm · Ana sayfa 3.

- [ ] Step 1–4 (Görev 3 kalıbı; worktree `task-5`). · Step 5: Commit (orkestratör) `feat: add pages, menu manager and redirects`.

---

### Task 6: Kişiler, kurullar, temsilcilikler

**Files:** migration'lar (`people`, `boards`, `board_members`, `representatives`), `app/Models/{Person,Board,BoardMember,Representative}.php`, `app/Enums/{BoardType,RepresentativeScope}.php`, policy'ler, factory'ler, `app/Filament/Resources/{People,Boards,Representatives}/…` (görevler için iki tarafta relation manager), `database/seeders/BoardsSeeder.php` (entegrasyon adımında `DatabaseSeeder`'a eklenir). Test: `tests/Feature/Content/{PersonTest,BoardTest,RepresentativeTest,BoardsSeederTest}.php`

**Şema:**
- `people`:
  - Kimlik: id, name varchar(191) index, slug (unique), title varchar(191) nullable.
  - Fotoğraf: photo medya koleksiyonu `photo`, photo_alt varchar(160) nullable, `focalPoint('photo')`.
  - Biyografi ve sosyal: bio longText nullable, linkedin_url, x_url, instagram_url, facebook_url (hepsi varchar(255) nullable).
  - Diğer: is_founder bool index, timestamps, softDeletes.
  - SPEC'te yalnız `linkedin_url` var. Diğer üç sosyal alan eski verinin kaybolmaması için ekleniyor.
- `boards`: id, type varchar(16) (`kurul` | `komisyon` | `liste`), name, slug (unique), description longText nullable, sort_order, timestamps, softDeletes.
- `board_members`:
  - id, person_id FK restrictOnDelete, board_id FK cascadeOnDelete.
  - role varchar(191) (serbest metin: "Başkan", "Sayman", "İşletme İştirakler Birimi"…), is_chair bool.
  - term_start smallint unsigned nullable (yıl), term_end smallint unsigned nullable (yıl; boş = devam ediyor).
  - sort_order, timestamps.
  - index (board_id, sort_order).
- `representatives`: id, scope varchar(8) (`il` | `ulke`), location_name varchar(100), person_id FK restrictOnDelete, contact_phone varchar(50) nullable, contact_email varchar(191) nullable, sort_order, timestamps, softDeletes. SPEC'teki tek `contact` alanı, eski veride ayrı olduğu için telefon ve e-posta olarak ikiye bölünüyor.

**Model kuralları:**
- `Board::currentMembers()`: `term_end` boş ya da `term_end >= yıl`.
- `Board::formerChairs()` (yalnız `yonetim-kurulu` slug'ı için anlamlı): `is_chair` ve `term_end` dolu, `term_start` azalan sırada.
  - Bir kişinin birden çok dönemi ayrı satırlardır ("1994-1996 | 1999-2003" iki satır olur).
- `Person::founders()` scope'u.
- **Seeder** (tekrar çalıştırılabilir): şu 7 kurul açılır.
  - Kurul: Yönetim Kurulu (`yonetim-kurulu`), Denetim Kurulu (`denetim-kurulu`), İstişare Kurulu (`istisare-kurulu`).
  - Komisyon: Burs Komisyonu (`burs-komisyonu`), Kadın Komisyonu (`kadin-komisyonu`), Genç MÜMDER (`genc-mumder`).
  - Liste: Rektörlerimiz (`rektorlerimiz`).

**Kaynaklar:**

| Kaynak | Liste kolonları | Filtreler | Form alanları |
|---|---|---|---|
| Kişiler (Kurumsal) | fotoğraf, ad, unvan, kurucu, görev sayısı | kurucu, kurul (görevler üzerinden), fotoğrafı yok, biyografisi boş, çöp | ad, slug, unvan, `ImageWithAlt('photo','photo')`, biyografi (RichEditor), LinkedIn/X/Instagram/Facebook (SafeUrl), kurucu; relation manager: görevler (kurul, görev, başkan mı, dönem başlangıç/bitiş yılı) |
| Kurullar (Kurumsal) | ad, tür rozeti, üye sayısı | tür, çöp | tür, ad, slug, açıklama; sıralanabilir; relation manager: üyeler (kişi seçimi + hızlı kişi oluşturma, görev, başkan mı, dönem, sıralanabilir) |
| Temsilcilikler (Kurumsal) | kapsam, yer, kişi, telefon, e-posta | kapsam, çöp | kapsam (il/ülke), yer adı, kişi, telefon, e-posta; kapsam içinde sıralanabilir |

Panelde "Fotoğrafı yok" ve "Biyografisi boş" filtreleri, medya ekibinin içerik düzeltmelerinde işine yarar.

**Modele özgü testler:**
- `formerChairs()` iki dönemi olan kişiyi iki satır olarak döner, devam eden başkanı içermez.
- `term_end < term_start` reddedilir.
- Seeder iki kez çalışınca 7 kurul olur.
- Görevi olan kişi kalıcı silinemez (restrict) ve panel anlaşılır bir hata gösterir.

**Revizyon maddeleri:** 1. Bölüm · Hakkımızda alt menüsü 2–3 (rektörler, komisyonlar) · 2. Bölüm · İçerik düzeltmeleri 1–3.

- [ ] Step 1–4 (worktree `task-6`). · Step 5: Commit (orkestratör) `feat: add people, boards, memberships and representatives`.

---

### Task 7: Mezunlar, mezun hikâyeleri, anlaşmalı kurumlar

**Files:** migration'lar (`alumni`, `alumni_stories`, `partner_institutions`), `app/Models/{Alumnus,AlumniStory,PartnerInstitution}.php`, policy'ler, factory'ler, `app/Filament/Resources/{Alumni,AlumniStories,PartnerInstitutions}/…`. Test: `tests/Feature/Content/{AlumnusTest,AlumniStoryTest,PartnerInstitutionTest}.php`

**Şema:**
- `alumni`: id, person_id FK restrictOnDelete unique, faculty varchar(191) nullable, department varchar(191) nullable, graduation_year smallint unsigned nullable, current_position varchar(255) nullable, is_featured bool index, sort_order, timestamps, softDeletes.
- `alumni_stories`: id, alumni_id FK restrictOnDelete, title, slug (unique), excerpt varchar(300) nullable, body longText, cover_alt, `focalPoint('cover')`, `publishable()`, `seo()`, timestamps, softDeletes.
- `partner_institutions`: id, name, logo (medya koleksiyonu `logo`), logo_alt varchar(160) nullable, category varchar(100) nullable index, benefit text nullable, url varchar(500) nullable, valid_until date nullable, sort_order, timestamps, softDeletes.

**Model kuralları:**
- `PartnerInstitution::scopeActive()`: `valid_until` boş ya da bugün ve sonrası.
- Mezunlar ızgarası için `Alumnus::scopeFeatured()`.

**Kaynaklar:**

| Kaynak | Liste kolonları | Filtreler | Form alanları |
|---|---|---|---|
| Değerli Mezunlarımız (Mezunlar) | fotoğraf (kişiden), ad, fakülte, mezuniyet yılı, güncel görev, öne çıkan | fakülte, öne çıkan, çöp | kişi (seçim + hızlı oluşturma), fakülte, bölüm, mezuniyet yılı (1900 – bu yıl), güncel görev, öne çıkan; sıralanabilir |
| Mezun Hikâyeleri (Mezunlar) | kapak, başlık, mezun, durum | durum, çöp | mezun, başlık, slug, özet, gövde, `ImageWithAlt('cover')`, `PublishSection`, `SeoSection` |
| Anlaşmalı Kurumlar (Mezunlar) | logo, ad, kategori, geçerlilik, süresi dolmuş rozeti | kategori, süresi dolmuş, çöp | ad, `ImageWithAlt('logo','logo')`, kategori (önceki değerlerden öneri), sağlanan fayda, bağlantı (SafeUrl), geçerlilik tarihi; sıralanabilir |

**Modele özgü testler:**
- Aynı kişi iki kez mezun yapılamaz.
- Süresi dolmuş kurum `active()` içinde görünmez.
- Taslak hikâye `published()` içinde görünmez.

**Revizyon maddeleri:** 2. Bölüm · Sonraki aşama 2 · 3. Bölüm · İç sayfalar 6.

- [ ] Step 1–4 (worktree `task-7`). · Step 5: Commit (orkestratör) `feat: add alumni, alumni stories and partner institutions`.

---

### Task 8: Bülten, belgeler, SSS, hizmetler, istatistikler

**Files:** migration'lar (`newsletters`, `documents`, `faqs`, `services`, `stats`), modeller, `app/Enums/{DocumentCategory,FaqCategory}.php`, policy'ler (FaqPolicy burs kapsamıyla), factory'ler, `app/Filament/Resources/{Newsletters,Documents,Faqs,Services,Stats}/…`. Test: `tests/Feature/Content/{NewsletterTest,DocumentTest,FaqTest,ServiceTest,StatTest}.php`

**Şema:**
- `newsletters`: id, title, issue_date date index, pdf (medya `pdf`, yalnız `application/pdf`, maks. 20 MB), cover (medya `cover`), cover_alt, timestamps, softDeletes.
- `documents`: id, category varchar(32) index, title, year smallint unsigned nullable, file (medya `file`; pdf, zip; maks. 50 MB), timestamps, softDeletes.
  - Kategoriler (`DocumentCategory`): `tuzuk` "Tüzük", `faaliyet_raporu` "Faaliyet Raporu", `kamu_yarari_belgesi` "Kamu Yararı Belgesi", `basin_kiti` "Logo ve Basın Kiti", `diger` "Diğer".
- `faqs`: id, category varchar(16) index (`burs` | `uyelik` | `bagis`), question varchar(255), answer longText, sort_order, timestamps, softDeletes.
- `services`: id, title varchar(120), description text, image (medya, isteğe bağlı), image_alt, link varchar(500) nullable, sort_order, timestamps, softDeletes.
- `stats`: id, label varchar(80), value varchar(20), suffix varchar(10) nullable, sort_order, timestamps.
  - `value` metin tutulur: "1.250", "30" gibi biçimli girilir.

**Model kuralları:**
- **FaqPolicy:** `update`, `create` ve `delete` için `faqs.{ability}` izni ya da (`faqs.manage_scholarship` izni ve `category = burs`). Burs Komisyonu yalnız burs kategorisini listeler ve oluşturur.

**Kaynaklar:**

| Kaynak | Liste kolonları | Filtreler | Form alanları |
|---|---|---|---|
| Bülten (İçerik) | kapak, başlık, sayı tarihi | yıl, çöp | başlık, sayı tarihi, PDF, `ImageWithAlt('cover')` |
| Belgeler (Kurumsal) | başlık, kategori, yıl, dosya türü | kategori, yıl, çöp | kategori, başlık, yıl, dosya |
| SSS (İçerik) | soru, kategori | kategori, çöp | kategori, soru, cevap (RichEditor); kategori içinde sıralanabilir |
| Neler Sunuyoruz (Site) | görsel, başlık | çöp | başlık (maks. 120), açıklama (maks. 300), `ImageWithAlt('image','image')` isteğe bağlı, bağlantı; sıralanabilir |
| Sayılarla MÜMDER (Site) | etiket, değer + ek | — | etiket, değer, ek ("+", "%"); sıralanabilir |

**Modele özgü testler:**
- Burs Komisyonu `uyelik` kategorisindeki SSS'yi düzenleyemez (403) ama `burs` kategorisindekini düzenleyebilir.
- Bültene PDF dışı dosya yüklenemez.

**Revizyon maddeleri:**
- 1. Bölüm: Ana sayfa 2 ve 6, Hakkımızda alt menüsü 3.
- 2. Bölüm: Üst menü ve Hakkımızda 3, Ana sayfa 4, Sonraki aşama 3.
- 3. Bölüm: İç sayfalar 1 (SSS).

- [ ] Step 1–4 (worktree `task-8`). · Step 5: Commit (orkestratör) `feat: add newsletters, documents, FAQs, services and stats`.

---

### Task 9: Site ayarları

**Files:**
- `app/Settings/{GeneralSettings,SocialSettings,DonationSettings,HomepageSettings,FooterSettings,SeoSettings}.php`
- `database/settings/*` (spatie settings migration'ları, varsayılanlarla)
- `app/Filament/Pages/Settings/{General,Social,Donation,Homepage,Footer,Seo}Settings.php` (`SettingsPage`, grup "Site", izin `settings.update`)
- `app/Rules/Iban.php`

Test: `tests/Feature/Settings/{SettingsAccessTest,IbanRuleTest,SettingsDefaultsTest}.php`

**Alanlar ve varsayılanlar:**

| Sınıf | Alanlar |
|---|---|
| `GeneralSettings` | `org_full_name` (kurumun tam unvanı, varsayılan "{{KURUM_TAM_UNVANI}}"), `logo_path`, `favicon_path`, `address` ("{{KURUM_ADRESI}}"), `phone`, `email` |
| `SocialSettings` | `instagram`, `facebook`, `linkedin` (varsayılan `https://www.linkedin.com/in/mumderorgtr`), `x`, `nsosyal` ("{{NSOSYAL_LINKI}}"), `youtube` |
| `DonationSettings` | `bank_accounts`: liste; her öğe `bank_name`, `branch`, `account_holder`, `iban`, `currency` (TRY/USD/EUR) |
| `HomepageSettings` | `public_benefit_text` (varsayılan: "Derneğimiz, 5253 sayılı Dernekler Kanunu'nun 27. maddesi uyarınca 26.06.2019 tarih ve 1265 sayılı Cumhurbaşkanlığı Kararı ile kamu yararına çalışan dernek statüsündedir."), `president_name`, `president_title`, `president_quote` (maks. 280), `president_photo_path`, `president_photo_alt`, `sections`: `slider`, `stats`, `latest_news`, `services`, `president`, `public_benefit`, `membership_band` için bool, hepsi varsayılan true |
| `FooterSettings` | `footer_text`, `copyright_holder` (varsayılan "MÜMDER") |
| `SeoSettings` | `title_suffix` (varsayılan "MÜMDER"), `default_description`, `default_og_image_path` |

- `{{…}}` değerleri yer tutucudur. Yayın kontrol listesine girer (SPEC §9).
- Logo ve fotoğraf yüklemeleri `public` diske `settings/` altına gider. Logo için SVG, PNG ve WebP kabul edilir; favicon için PNG ya da ICO.
- `Iban` kuralı: `TR` + 24 rakam, boşluklar yok sayılır, mod-97 kontrolü yapılır.

**Testler:**
- Editör ayar sayfasına giremez (403); Süper Admin girer.
- Geçerli bir IBAN geçer; bir rakamı değiştirilmiş IBAN reddedilir.
- Ayar kaydedilince işlem kaydına düşer.
- Varsayılan LinkedIn adresi doğru.

**Revizyon maddeleri:**
- 1. Bölüm: Genel 5, Ana sayfa 3–4, Footer 1–2, Burs sayfası 2 (hesap bilgileri).
- 2. Bölüm: Görsel ve sayfa düzeni 3.

- [ ] Step 1–4 (worktree `task-9`). · Step 5: Commit (orkestratör) `feat: add site settings pages`.

---

### Task 10: KVKK metinleri, form gönderimleri ve ortak başvuru altyapısı

**Files:**
- `app/Models/{ConsentText,FormSubmission}.php`
- `app/Models/Concerns/IsApplication.php`
- `app/Enums/{ConsentType,FormSubmissionType}.php`
- `app/Forms/Submissions/{ContactData,DonationPledgeData}.php` (tür başına doğrulama kuralları)
- `app/Settings/RetentionSettings.php` + settings migration'ı
- `app/Filament/Resources/{ConsentTexts,FormSubmissions}/…`
- `app/Filament/Exports/FormSubmissionExporter.php`
- `app/Filament/Concerns/ApplicationTableParts.php` (ortak kolon, filtre ve aksiyonlar)
- `app/Http/Controllers/PrivateMediaController.php` + `routes/web.php`'ye `GET /panel-dosya/{media}` rotası (adı `private-media`; `signed` + `auth`; `$media->model` üzerinde policy `view`)
- policy'ler, factory'ler

Test: `tests/Feature/Applications/{ConsentTextTest,FormSubmissionTest,ApplicationPartsTest}.php`

**Şema:**
- `consent_texts`: id, type varchar(16) (`iletisim` | `uyelik` | `bagis` | `burs` | `cerez`), version unsigned smallint, body longText, published_at datetime nullable, timestamps. unique (type, version).
- `form_submissions`: id, type varchar(16) (`iletisim` | `bagis`), email varchar(191) index, data json, `applicationColumns()`, timestamps.

**Model kuralları:**
- **Yetki:** `FormSubmissionPolicy` `ResourcePolicy`'den türer; görüntüleme, güncelleme ve dışa aktarma `form_submissions.*` iznine bağlıdır (başlangıçta hiçbir rolde yok, Süper Admin verebilir). `delete` ve `forceDelete` izinden bağımsız olarak `$user->isSuperAdmin()` döner.
- **ConsentText:**
  - Yayınlanmış sürüm değiştirilemez: `updating` olayında orijinal `published_at` doluysa `body` ve `version` değişikliği `LogicException` fırlatır. Silinemez.
  - `ConsentText::current(ConsentType $type): ?self`: yayında olan en yüksek sürüm.
  - Panelde yayınlanmış kayıtta düzenleme yerine "Yeni sürüm oluştur" aksiyonu var: gövdeyi kopyalar, sürümü bir artırır, `published_at` boş kalır. "Yayınla" aksiyonu `published_at = now()` yazar.
- **FormSubmission:** `data` alanı türe göre doğrulanır.
  - `ContactData::rules()`: `name` zorunlu, maks. 120; `email` zorunlu, e-posta; `phone` isteğe bağlı; `subject` (`genel|burs|uyelik|basin|diger`); `message` zorunlu, maks. 5000.
  - `DonationPledgeData::rules()`: `name`, `email`, `phone`; `amount` zorunlu, sayı, ≥ 1; `period` (`tek|aylik|yillik`); `project` isteğe bağlı; `message` isteğe bağlı; `hide_name` bool. Kurallar FORMS_PLAN §3'teki alanlardır.
  - `FormSubmission::validateData(): void`.
- **`IsApplication` trait'i** (bu görevde ve Görev 11'de kullanılır):
  - İlişkiler: `assignee()` BelongsTo User, `consentText()`.
  - Cast'ler: `status` → `ApplicationStatus`.
  - `creating` olayında:
    - `ip_hash` boşsa `hash_hmac('sha256', request()->ip(), config('app.key'))`.
    - `retention_until` boşsa ve `RetentionSettings::days(static::retentionKey())` doluysa bugün + gün sayısı.
  - `Prunable`: `prunable()` = `retention_until < today`.
  - `static retentionKey(): string`.
- **`RetentionSettings`:** `contact_days`, `donation_days`, `membership_days`, `scholarship_days` (int|null, varsayılan null = "{{KVKK_SAKLAMA_SURESI}}"). Ayar sayfası grup "Site" altında, yalnız Süper Admin.
- **`ApplicationTableParts`:**
  - Ortak kolonlar: durum rozeti, atanan kişi, tarih, saklama bitişi.
  - Ortak filtreler: durum, atanan kişi, tarih aralığı, "bana atananlar".
  - Ortak aksiyonlar: "Durumu değiştir", "Ata", "İç not".
  - Dışa aktarım yalnız `{resource}.export` izniyle görünür. Her görüntüleme ve dışa aktarım işlem kaydına yazılır (`activity()->log('viewed')` / `'exported'`).
  - Dışa aktarım biçimleri: CSV ve XLSX (Filament Exporter). Kuyruk: database; testte sync.

**Kaynaklar:**

| Kaynak | Liste kolonları | Filtreler | Form alanları |
|---|---|---|---|
| KVKK Metinleri (Sistem) | tür, sürüm, durum (taslak/yayında), yayın tarihi | tür | tür, gövde (RichEditor); yayınlanmışta salt okunur |
| İletişim ve Bağış (Başvurular) | tür, ad (data), e-posta, durum, atanan, tarih | tür + ortak filtreler | görüntüleme: data alanları etiketli liste; düzenleme: durum, atanan, iç not |

**Testler:**
- `private-media` rotası imzasız 403, policy'si izin vermeyen kullanıcıya 403 döner.
- Yayınlanmış KVKK metninin gövdesi güncellenemez. Toplu güncelleme dahil: `ConsentText::query()->update()` kullanılmaz, panelde toplu düzenleme yok.
- "Yeni sürüm oluştur" `version + 1` taslak üretir.
- `current()` taslağı değil, yayındaki en yüksek sürümü döner.
- İletişim verisi `message` alanı olmadan doğrulamadan geçemez.
- `ip_hash` 64 karakterdir ve ham IP içermez.
- Editör form gönderimlerini göremez (403).
- Dışa aktarım butonu yalnız Süper Admin'de görünür.
- Görüntüleme işlem kaydına düşer.

**Revizyon maddeleri:** 2. Bölüm · Gizlilik ve KVKK · Çalışmayan öğeler 3 (altyapı).

- [ ] Step 1–4 (worktree `task-10`). · Step 5: Commit (orkestratör) `feat: add consent texts, form submissions and shared application tooling`.

---

### Task 11: Üyelik ve burs başvuruları

**Files:** migration'lar (`membership_applications`, `scholarship_periods`, `scholarship_applications`), modeller, policy'ler, factory'ler, `app/Filament/Resources/{MembershipApplications,ScholarshipPeriods,ScholarshipApplications}/…`, exporter'lar. Test: `tests/Feature/Applications/{MembershipApplicationTest,ScholarshipPeriodTest,ScholarshipApplicationTest,ApplicationAccessTest,RetentionPruneTest}.php`

**Şema:**

Alan listesi taslaktır. Burs süreci bilgileri gelince (SPEC §9) F6'da migration'la genişler. Şifreli alanlar **(ş)** ile işaretli; `text` tipindedir ve `encrypted` cast'i kullanır.

- `membership_applications`:
  - Kişisel: id, first_name, last_name, email index, phone **(ş)**, national_id **(ş)**, birth_year smallint nullable.
  - Okul: faculty, department, graduation_year smallint nullable, student_number nullable.
  - İş ve adres: profession nullable, organization nullable, city, country varsayılan "Türkiye", address **(ş)** nullable.
  - Diğer: wants_newsletter bool, `applicationColumns()`.
  - Üyeliğe dönüşüm alanları: approved_at datetime nullable, member_number varchar(20) nullable unique, person_id FK people nullOnDelete nullable. Üye sistemine dönüşüm bunlarla yapılır (SPEC §2).
  - timestamps.
- `scholarship_periods`: id, title, opens_at datetime, closes_at datetime, timestamps. `ScholarshipPeriod::current(): ?self` (`opens_at <= now < closes_at`). Dönemler çakışamaz.
- `scholarship_applications`:
  - İlişki: id, scholarship_period_id FK restrictOnDelete.
  - Kişisel: first_name, last_name, email index, phone **(ş)**, national_id **(ş)**, birth_date **(ş)**.
  - Okul: faculty, department, class_year tinyint, gpa decimal(3,2) nullable, student_number.
  - Aile ve gelir: address **(ş)**, family_monthly_income **(ş)**, household_size **(ş)**, family_details **(ş)** (anne/baba çalışma durumu, kardeş sayısı ve öğrenim durumu, serbest metin).
  - Diğer burslar: has_other_scholarship bool, other_scholarship_details **(ş)** nullable.
  - Başvuru metni: statement text.
  - Belgeler: medya koleksiyonu `documents`, **`local` (özel) disk**, pdf/jpg/png, dosya başına maks. 10 MB.
  - Ortak: `applicationColumns()`, timestamps.

**Model kuralları:**
- `IsApplication` trait'i kullanılır. Retention anahtarları: `membership`, `scholarship`.
- **Belgeler:** "İndir" aksiyonu Görev 10'un `private-media` rotasına 5 dakikalık imzalı URL üretir. Doğrudan public URL yoktur. Bu görev `routes/web.php`'ye dokunmaz.
- **Policy:**
  - `ScholarshipApplicationPolicy` ve `MembershipApplicationPolicy`, `ResourcePolicy`'den türer.
  - `delete` ve `forceDelete` izinden bağımsız olarak `$user->isSuperAdmin()` döner.
  - `update` yalnız durum, atanan ve iç not alanlarına izin verir. Başvuru içeriği panelden değiştirilemez; form salt okunurdur.

**Kaynaklar:**

| Kaynak | Liste kolonları | Filtreler | Form alanları |
|---|---|---|---|
| Üyelik Başvuruları (Başvurular) | ad soyad, e-posta, fakülte, mezuniyet yılı, durum, atanan, tarih | ortak + fakülte, mezuniyet yılı | salt okunur bilgiler (şifreli alanlar maskeli, "Göster" aksiyonu işlem kaydına yazar); düzenlenebilir: durum, atanan, iç not, onay tarihi, üye no |
| Burs Dönemleri (Başvurular) | başlık, açılış, kapanış, açık mı rozeti, başvuru sayısı | — | başlık, açılış, kapanış |
| Burs Başvuruları (Başvurular) | ad soyad, fakülte, sınıf, not ortalaması, dönem, durum, atanan, tarih | ortak + dönem, fakülte, sınıf | salt okunur bilgiler (şifreli alanlar maskeli + "Göster"), belgeler listesi ve indirme; düzenlenebilir: durum, atanan, iç not |

**Modele özgü testler:**
- `ScholarshipApplicationTest`:
  - `family_monthly_income` veritabanında düz metin değildir (`DB::table` ile okunan ham değer şifrelidir).
  - Güncelleme işlem kaydına düz değer yazmaz (Review Focus 1).
- `ApplicationAccessTest`:
  - Burs Komisyonu üyelik başvurusu düzenleme URL'sinde 403 alır.
  - Üyelik Sorumlusu burs başvurusu listesinde 403 alır.
  - İzleyici iki listeye de giremez.
  - Burs Komisyonu "Göster" kullanınca işlem kaydı oluşur.
- `ScholarshipPeriodTest`:
  - Çakışan dönem reddedilir.
  - `current()` kapanış anında `null` döner.
- `RetentionPruneTest`:
  - `retention_until` dünde olan burs başvurusu `model:prune` sonrası silinir.
  - Özel diskteki belgesi de silinir (`Storage::disk('local')->assertMissing`).
  - Bugünkü kayıt kalır.
- Belge indirme rotası imzasız 403, yetkisiz kullanıcıya 403 döner.

**Revizyon maddeleri:** 3. Bölüm · Ana sayfa 1 (üyelik sayfası altyapısı) · İç sayfalar 1 (burs süreci altyapısı) · 1. Bölüm · Burs sayfası 2.

- [ ] Step 1–4 (worktree `task-11`). · Step 5: Commit (orkestratör) `feat: add membership and scholarship applications`.

---

### Task 12: Gösterge paneli ve kapanış

**Files:**
- `app/Filament/Widgets/{NewApplicationsWidget,UpcomingEventsWidget,DraftsWidget,LatestActivityWidget}.php`
- `tests/Feature/Dashboard/DashboardTest.php`
- `tests/Feature/MigrationRollbackTest.php`
- `docs/REVIZYON_TAKIP.md` (orkestratör günceller)

**Widget'lar:**
- `NewApplicationsWidget`: türe göre `yeni` durumdaki başvuru sayısı (üyelik, burs, iletişim, bağış). Her tür yalnız `view_any` izni olan kullanıcıya görünür. Kart ilgili listeye `status=yeni` filtresiyle bağlanır.
- `UpcomingEventsWidget`: `Event::upcoming()` içinden ilk 5 (başlık, tarih, yer).
- `DraftsWidget`: haber, etkinlik, sayfa ve hikâyelerden son güncellenen 10 taslak ve zamanlanmış kayıt (tür, başlık, durum, güncelleme). Kullanıcının görme izni olan türler.
- `LatestActivityWidget`: son 10 işlem kaydı. Yalnız `activity_log.view_any`.

**Testler:**
- Editör dashboard'da başvuru widget'ını görmez; Süper Admin görür.
- Burs Komisyonu yalnız burs kartını görür.
- Yaklaşan etkinlik listesinde geçmiş etkinlik yoktur.
- `MigrationRollbackTest`: `migrate:fresh`, ardından `migrate:rollback --step=999` hatasız çalışır ve tablolar kalmaz (SPEC §2 "geri alınabilir").

**Kapanış:**
- [ ] Step 1–3: Testler, uygulama, `composer check` yeşil.
- [ ] Step 4: `php artisan db:seed` temiz veritabanında hatasız çalışır. Panel elle gezilir: her kaynağın listesi, formu ve çöp kutusu açılır.
- [ ] Step 5: Orkestratör `docs/REVIZYON_TAKIP.md`'de bu fazda altyapısı kurulan maddeleri "Sürüyor" yapar ve commit'leri yazar. "Tamam" F5'te verilir.
- [ ] Step 6: Commit (orkestratör) `feat: add dashboard widgets` + push. CI yeşil.

---

## F3 için eski veri eşlemesi (import Faz 3'te yazılır)

Import komutu (`php artisan mumder:import`) SPEC §8'e göre **Faz 3**'ün işidir ve ayrı bir planla yazılır. Bu planın şeması o eşlemeyi taşıyacak şekilde kuruldu. Eşleme defteri F3'te `legacy_map` tablosuyla tutulur (eski tablo, eski id → model türü, yeni id); F2 şemasına `legacy_id` kolonu konmaz.

| Eski kaynak | Yeni hedef | Eşleme |
|---|---|---|
| `uyeler` | `people` | `ad_soyad` → `name` (Türkçe kurallarla mükerrer aday kontrolü); `slug` yeniden üretilir; `gorsel_yolu` → `photo` medyası (placehold.co ve eksik dosya → boş, rapora); `biyografi` → `bio` (temizlenerek); `twitter_url` → `x_url`; `instagram_url`, `facebook_url` aynen; `aktif = 0` → soft deleted |
| `uyelik_gorev`, kategori `yonetim-kurulu`, `denetim-kurulu`, `istisare` | `board_members` → ilgili `boards` | `unvan` → `role`; "Başkan" ile başlayan unvan → `is_chair`; `sira_no` → `sort_order`; dönem yok → `term_start`/`term_end` boş (devam ediyor) |
| `uyelik_gorev`, kategori `eski-baskanlar` | `board_members` (Yönetim Kurulu, `is_chair = true`) | `donem` metni ayrıştırılır: "1994-1996 \| 1999-2003" → iki satır; "2025 - Günümüz" → `term_end` boş; ayrıştırılamayan → yıllar boş, rapora |
| `uyelik_gorev`, kategori `rektorlerimiz` | `board_members` (Rektörlerimiz listesi) | `donem` aynı kuralla; rektör adı düzeltmesi ("Mehmet Emin Okur") düzeltme listesinden |
| `uyelik_gorev`, kategori `kurucu-uyeler` | `people.is_founder = true` | `unvan` → `people.title` (boşsa) |
| `uyelik_gorev`, kategori `il-temsilciligi` | `representatives` (`scope = il`) | `unvan` → `location_name` (il adı unvandaysa); `sira_no` → `sort_order` |
| `uyelik_gorev` + `uyeler.ulke/telefon/eposta`, kategori `ulke-temsilciligi` | `representatives` (`scope = ulke`) | `ulke` → `location_name`; `telefon` → `contact_phone`; `eposta` → `contact_email` |
| `uyelik_gorev`, kategori `eski-mezunlarimiz` | `alumni` | `unvan` → `current_position`; fakülte/bölüm/yıl boş (eski veride yok) |
| `icerikler`, `tip = Haber` | `posts` (`type = haber`) | `baslik` → `title`; `ozet_icerik` → `body` (temizlenerek) ve `excerpt` (ilk 300 karakter düz metin); `gorseller[0]` → `cover`, kalanlar → yeni bir `gallery`; `baglanti` → `source_url` (SafeUrl, geçersizse boş + rapor); `yayin_tarihi` → `published_at`; `aktif` → `status`; mükerrer adaylar → `possible_duplicate_of_id` (silinmez, SPEC §7) |
| `icerikler`, `tip = Etkinlik` | `events` | `yayin_tarihi` → `starts_at` (saat 00:00, rapora "saat girilmeli" uyarısı); diğerleri haberle aynı |
| `admin_kullanicilar`, `admin_giris_denemeleri` | — | Taşınmaz. Yeni hesaplar `mumder:create-admin` ve panelden açılır |
| Statik HTML: `Projeler.html`, `kurum.html`, `degerlerimiz.html`, `tarihcemiz.html`, `baskanmesaj.html` | `projects`, `partner_institutions`, `pages` | F3'te ayrıştırılarak ya da elle girilir; proje adları Türkçe (★ müşteriden) |
| `uploads/` | medya kütüphanesi | Aynı göreli yollarla taşınır; orijinaller web kökü dışında (SPEC §7) |
| Eski `.html` URL'leri | `redirects` | F3'te seed edilir (ör. `/tarihcemiz.html` → `/hakkimizda/tarihcemiz`) |

---

## Faz 2 kabul kriterleri

- SPEC §2'deki her tablo migration'la var ve her birinin Filament kaynağı açılıyor. İstisnalar: `gallery_items` galeri içinde, `board_members` relation manager olarak yönetilir.
- Rol matrisi testleri, Burs Komisyonu kapsam testleri ve MFA testleri yeşil.
- Yayın kuralı, slug, SEO yedek değerleri, temizleyici ve şifreli alan testleri yeşil.
- `composer check` yerelde ve CI'da yeşil. `migrate:rollback` temiz.
- Site yapısı seeder'ı menüyü SPEC §4 ve revizyon listesi 1. Bölüm'e birebir kuruyor.
- F1'den kalanlar kapandı: `canAccessPanel` rol kontrolü yapıyor ve `FilamentInfoWidget` yok.

## Bilerek yapılmayanlar

- Ziyaretçi sayfaları ve gerçek önizleme şablonları: F5.
- Form gönderim uçları, spam koruması, bildirim e-postaları: F6. Bu fazda yalnız veri modeli ve panel var.
- Eski veri importu ve URL eşleme seed'i: F3.
- AVIF dönüşümü, tam sayfa önbellek ve önbellek temizleme: F7.
- Görsel odak noktası için tıklamalı seçici: bu fazda iki sayısal alan (0–100). F5'te "görselin üzerine tıklayarak seç" biçimine çevrilir (REVIZYON_TAKIP, liste dışı işler).

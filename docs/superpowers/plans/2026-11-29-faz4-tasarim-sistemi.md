# Faz 4 — Tasarım Sistemi Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.
>
> **Bu projede akış (CLAUDE.md):** Blade, Tailwind ve Alpine işleri `frontend-implementer`, backend işleri `laravel-implementer`, inceleme `spec-reviewer`. Orkestratör testleri kendisi de çalıştırır, commit'leri o atar, ardından `docs/REVIZYON_TAKIP.md`'yi günceller. Orkestratör uygulama kodu yazmaz; Görev 1 ve 5'teki işler (yön kartları, tarayıcı kontrolü, ekran görüntüleri, `docs/tasarim/` belgeleri) belge ve doğrulama işidir.

**Goal:** İki tasarım yönünü gerçek içerikle yerel önizleme sayfaları olarak sunmak. Efe birini seçince o yönden token'ları, fontları ve Blade bileşen kütüphanesini kurmak: header + mega menü, footer, kart, şerit başlık, kayan alan, form elemanları.

**Architecture:**
- **Aşama A (Görev 1–5), seçimden önce:**
  - İki yön, `resources/views/onizleme/yon-a|yon-b` altında kendi CSS girişleriyle (`resources/css/onizleme/yon-a.css`, `yon-b.css`) yazılır.
  - İçerik gerçek veritabanından gelir (`App\Support\Preview\PreviewContent`). Menü de gerçek `menu_items` ağacından gelir (`App\Support\SiteMenu`).
  - Rotalar `/_onizleme/*` altındadır ve `LocalOnly` middleware'i yüzünden yalnız `local` ve `testing` ortamında açılır. Diğer bütün ortamlarda 404 döner.
  - `app.css` ve `@theme` bu aşamada **değişmez**: token yazılmaz, bileşen kütüphanesi kurulmaz.
- **⛔ Seçim kapısı:** Görev 5'in sonunda durulur. Efe yön seçer, istediği düzeltmeleri söyler. Kararı ve değerleri `docs/tasarim/YONLER.md`'nin "Seçim" bölümüne orkestratör yazar.
- **Aşama B (Görev 6–12), seçimden sonra:**
  - Seçilen yönün değerleri `resources/css/app.css` `@theme`'ine sabit adlarla yazılır (Görev 6).
  - Bileşenler `resources/views/components/` altında anonim Blade bileşenleri olarak yazılır. Etkileşim Alpine ile yapılır: her bileşenin kendi `resources/js/components/*.js` dosyası vardır ve `Alpine.data()` ile kaydedilir.
  - Bütün bileşenler `/_onizleme/bilesenler` vitrin sayfasında gerçek içerikle görünür. Faz 4 onayı bu sayfa üzerinden istenir.
  - Önizleme yönleri Görev 6'da silinir (Efe kararı, 30.11.2026). Ekran görüntüleri `docs/tasarim/` altında kalır. Yön B'nin işaretlemesi referans olarak git geçmişinden okunur: `git show bd72aa1:resources/views/onizleme/yon-b/<dosya>`.
  - Seçimle gelen backend işi (menü açıklama alanı, footer menüsü) Görev 13'tür; Görev 7'den önce `main`'e girer.

**Tech Stack:** Laravel 13, Blade, Tailwind CSS 4 (`@tailwindcss/vite`), Vite 8, Pest 4. Yeni npm paketleri (Efe onaylı; sürümler 2026-11-29'da `npm view` ile alındı, eklemeden önce Context7 ile Vite 8 uyumu doğrulanır):
- `@alpinejs/csp` ^3.17.5 (`dependencies`; Alpine'ın CSP uyumlu sürümü, Efe kararı 2026-11-29: F7'de `unsafe-eval`'sız CSP için geçiş gerekmesin. Yalnız ziyaretçi sayfaları yükler; panel Livewire'ın kendi Alpine'ını kullanmaya devam eder)
- `@fontsource/inter` ^5.3.0
- `@fontsource/source-serif-4` ^5.3.1

Composer paketi eklenmez.

**Spec:** `docs/SPEC.md` §5 (tasarım sistemi), §4 (bilgi mimarisi: header, alt menüler, footer, ana sayfa sırası), §6 (tek H1, erişilebilirlik, görsel kontrol genişlikleri). Revizyon listesi: `MÜMDER_17.02.2026/M-MDER_Web/MÜMDER Web Sitesi Revizyon Listesi.md`. Takip: `docs/REVIZYON_TAKIP.md`.

## Global Constraints

- **Renk (SPEC §5):** Tek kurum rengi `#003366`, ondan türetilmiş 2–3 ton (hover ve açık zemin). Nötrler: beyaz, açık gri zemin `#F5F7FA` civarı, koyu gri metin `#1F2933` civarı, çizgi `#E4E7EB` civarı. **`#1565C0` hiçbir yerde kullanılmaz.** Durum renkleri (hata, başarı) yalnız form bileşenlerinde.
- **Font (SPEC §5, Efe onayı):** Başlıklar Source Serif 4, metin Inter. En fazla bu iki aile. `@fontsource/*` paketlerinden **yalnız `latin` ve `latin-ext` alt kümeleri**, woff2, kendi sunucumuzdan, `font-display: swap`. Ağırlıklar: Inter 400, 500, 600; Source Serif 4 400, 600. CDN font (bunny, Google) yoktur. **Düzeltme (2026-11-29, Görev 3 incelemesi):** fontsource'un `latin-{w}.css` dosyalarında `unicode-range` olmadığı için bu dosyalar import edilmez; `resources/css/fonts.css` elle yazılmış `@font-face` bloklarıdır (yalnız woff2, `unicode-range` değerleri fontsource'un `{w}.css` dosyasındaki latin ve latin-ext bloklarından).
- **Yazı ölçeği (SPEC §5):** 14 / 16 / 18 / 24 / 32 / 40 px. Mobilde (< 768 px) en büyük iki kademe 28 / 32 px. Satır yüksekliği metinde 1.6, başlıklarda 1.2.
- **Boşluk ve genişlik:** 4 px tabanlı ölçek (Tailwind `--spacing: 0.25rem`). Bölümler arası dikey boşluk 48–64 px (`py-12` / `md:py-16`). Bölümler zemin rengiyle ayrılır. İçerik genişliği en fazla 1200 px.
- **Bileşen dili:** Köşe yarıçapı 4–6 px. Gölge yok ya da çok hafif. Tek kart bileşeni (`<x-card>`; `default`, `feature`, `compact` varyantları ve görselsiz tipografik hâli, YONLER "Karakter yönergesi"): görsel + tarih + başlık + özet, kartın tamamı tıklanır. İç sayfa başlığı ince bir şerittir: H1, tek satır açıklama, breadcrumb.
- **Yasaklar:** emoji; dekoratif ikon (yalnız menü, ok, kapat, durdur/oynat, sosyal medya); arka plan deseni; kaydırınca beliren animasyon; yükleme ekranı; giriş videosu; stok görsel; raptiye/not kağıdı efekti; el yazısı fontu.
- **Alpine (Efe kararı, 2026-11-29):** Yalnız `@alpinejs/csp`. Bütün mantık `resources/js/components/*.js` içinde `Alpine.data('ad', () => ({…}))` kayıtlarındadır. Blade'de yalnız `x-data="ad"`, özellik adı (`x-show="open"`, `:aria-expanded="expanded"`) ve argümansız yöntem adı (`@click="toggle"`) yazılır. Satır içi ifade, atama, karşılaştırma, `$event` kullanan ifade ya da şablon dizgisi yazılmaz. Önizleme sayfaları da bu kurala uyar.
- **Hareket:** Yalnız hover/focus geçişleri (150–200 ms) ve kayan haber alanı. `prefers-reduced-motion: reduce` olduğunda kayan alan kendiliğinden geçmez ve geçişler kapanır.
- **Referans:** İlim Yayma Cemiyeti ve İlim Yayma Vakfı sitelerinin yapısı ve ağırbaşlı tonu. Görselleri, logoları ve metinleri kopyalanmaz.
- **Logo:** Yeni logo gelene kadar metin logosu "MÜMDER" kullanılır. Logo yalnız `resources/views/components/logo.blade.php` içinde basılır. `GeneralSettings::logo_path` doluysa o görsel kullanılır, boşsa metin logosu. Başka hiçbir dosya logo metni ya da logo görseli basmaz.
- **Görsel URL'leri:** Yalnız model yöntemlerinden alınır: `coverUrl()`, `coverSrcset()`, `photoUrl()`, `responsiveImageUrl()`, `responsiveSrcset()`. Dönüşüm henüz üretilmemişse bu yöntemler orijinale düşer (REVIZYON_TAKIP, kuyruk notu). `srcset`'e yalnız üretilmiş genişlikler girer.
- **Gerçek içerik, yer tutucu işaretli:**
  - Önizleme ve vitrin veritabanındaki gerçek içeriği okur, hiçbir şey yazmaz.
  - Veritabanında olmayan içerik (Sayılarla MÜMDER, Neler Sunuyoruz, başkan alıntısı ve fotoğrafı) kodda sabit yer tutucuyla gösterilir.
  - Yer tutucu bölümün üstünde görünür bir "Yer tutucu" notu bulunur.
- **Yalnız yerelde:** `/_onizleme/*` rotaları `local` ve `testing` dışındaki her ortamda 404 döner. Yanıtta `X-Robots-Tag: noindex, nofollow` başlığı ve `<meta name="robots" content="noindex, nofollow">` bulunur.
- **Ön yüz derlemesi:** `docker compose exec node npm run build`. Her ön yüz görevinin doğrulama adımında çalışır ve hatasız bitmelidir. `vite.config.js` değişince `docker compose restart node` (konteyner `npm run dev` çalıştırıyor, `public/hot` var).
- **Erişilebilirlik (SPEC §6):** WCAG 2.2 AA. Metin kontrastı ≥ 4.5:1, büyük metin ve arayüz öğeleri ≥ 3:1. Odak her öğede görünür. Her şey klavyeyle kullanılır. Her sayfada tek H1.
- **Dil:** Arayüz metinleri Türkçe (`<html lang="tr">`). Kod, tanımlayıcı ve commit mesajları İngilizce. Tarih biçimi `29 Kasım 2026` (`translatedFormat('j F Y')`, `Europe/Istanbul`).
- **Çalışma yeri:** Ön yüz görevleri sırayla, `main`'den açılan `f4/task-N` branch'inde, ana çalışma dizininde yapılır. Sebep: tarayıcı kontrolü `127.0.0.1:8090`'daki ana kopyayı gösterir, worktree'leri göstermez. Yalnız Görev 11 ve 13 (backend) paralel yürüyebilir. Bu görevler Faz 2 planının "Yürütme düzeni"ndeki gibi ayrı worktree'de (`../mumder-wt/task-N`) ve `docker/wt.sh N` ile çalışır. Görev 11 ve 13 birbirinin dosyasına dokunmaz.
- **Kalite kapısı:** Her görevin sonunda `docker compose exec -T app composer check` (Pint + Larastan + Pest) yeşil olmalıdır.

## Review Focus

1. **1024 px'te menü taşması (Revizyon 2. Bölüm · Üst menü ve Hakkımızda 1).** Altı başlık, iki buton ve logo tek satıra sığmalı, "Destek Ol" kesilmemeli, yatay kaydırma olmamalı. Bu bir PHP testiyle yakalanmaz. Görev 7'nin tarayıcı doğrulaması 1024 ve 1280 px'te `document.documentElement.scrollWidth <= innerWidth` ölçer ve "Destek Ol" butonunun `getBoundingClientRect().right <= innerWidth` olduğunu kontrol eder. Görev 12 aynı ölçümü beş genişlikte tekrarlar.
2. **Önizlemenin üretimde açık kalması.** `APP_ENV=production` ya da `staging` iken `/_onizleme/yon-a`, `/_onizleme/bilesenler` ve `/_onizleme/cerceve/375` 404 dönmeli, yönlendirme tablosuna da düşmemeli. Test: Görev 2 `PreviewAccessTest`.
3. **Taslak ya da zamanlanmış içeriğin önizlemede görünmesi.** Önizleme gerçek veriyi okurken yalnız `published()` kapsamını kullanmalı. Taslak haber ve ileri tarihli haber görünmemeli, süresi biten kurul üyesi Yönetim Kurulu ızgarasına girmemeli. Test: Görev 2 `PreviewContentTest`.
4. **Görselsiz ya da uzun içerik.** Kapaksız haber kartı boş gri kutu göstermemeli. 200 karakterlik başlık ve özet kart yüksekliğini bozmamalı, yanındaki kartlarla eşit kalmalı. Fotoğrafsız kişi kartı kırık görsel göstermemeli. Test: Görev 9 `CardTest` (`renders without an image box when there is no image`, `clamps long titles`) ve `PersonCardTest`.
5. **Hareket azaltma ve klavye.** `prefers-reduced-motion: reduce` iken kayan alan kendiliğinden geçmemeli. Durdur düğmesi klavyeyle çalışmalı. Mega menü `Esc` ile kapanmalı ve odak açan düğmeye dönmeli. PHP testi yalnız işaretlemeyi doğrular (`aria-*`, düğmelerin varlığı). Davranış Görev 7 ve 9'un tarayıcı doğrulamasında elle denenir ve rapora yazılır.

---

## Mevcut durum (2026-11-29, yerel veritabanı)

| Veri | Durum | Önizlemede |
|---|---|---|
| `posts` | 21 yayında, hepsi kapaklı, `is_featured` olan yok | Kayan alan: öne çıkan yoksa son 5 yayındaki haber. Son Haberler: son 3 ya da 4 haber (yöne göre) |
| `boards` `yonetim-kurulu` | 40 güncel üye, fotoğraflar aktarılmış | Yönetim Kurulu iç sayfası |
| `menu_items` | 45 kayıt; header: Hakkımızda, Burs, Faaliyetler, Mezunlar, Medya, İletişim, Üye Ol, Destek Ol | Header ve mega menü |
| `stats`, `services` | 0 kayıt | Yer tutucu (4 rakam, 6 hizmet) |
| `HomepageSettings` | Kamu yararı metni dolu; başkan adı, alıntı ve fotoğraf boş | Kamu yararı gerçek metin; başkan bölümü yer tutucu |
| `GeneralSettings` | `logo_path` boş; unvan ve adres `{{KURUM_TAM_UNVANI}}`, `{{KURUM_ADRESI}}` | Metin logosu; footer yer tutucuları olduğu gibi |
| `resources/css/app.css` | Laravel varsayılanı (Instrument Sans, bunny) | Aşama A'da değişmez, Görev 6'da yeniden yazılır |
| `resources/views/welcome.blade.php` | Laravel karşılama sayfası (Georgia, Segoe UI içerir) | Görev 6'da geçici ana sayfayla değiştirilir |

---

# Aşama A — İki tasarım yönü (seçimden önce)

### Görev 1: Yön kartları (orkestratör, ui-ux-pro-max)

**Files:**
- Create: `docs/tasarim/YONLER.md`

Bu görev belge işidir, kod yazılmaz.

- [ ] **Step 1: Referans yapıyı not et.** İlim Yayma Cemiyeti ve İlim Yayma Vakfı ana sayfalarını ve birer iç sayfasını Chrome'da aç. Adresleri aramayla doğrula. Yalnız yapıyı not et: header düzeni, kayan alanın biçimi, "Sayılarla" bölümünün dizilişi, iç sayfa başlığı, footer kolonları. Metin, görsel ya da logo kopyalama.
- [ ] **Step 2: ui-ux-pro-max'i çalıştır.** Girdi: SPEC §5'in bütün kısıtları (Global Constraints'teki renk, font, ölçek, boşluk ve yasaklar), Step 1 notları ve "kurumsal, ağırbaşlı dernek sitesi, Türkçe içerik". İki yön üret. Yönler en az şu dört eksende birbirinden belirgin ayrılmalı:
  - Header: tek satır mı, ince üst bilgi şeridi + ana menü mü.
  - Kayan alan: tam genişlik görsel üstüne metin mi, görsel ile metin yan yana bölünmüş mü.
  - Bölüm ritmi: zemin rengi sırası ve bölüm başlığı biçimi.
  - Lacivert ve türetilmiş tonların ne kadar ve nerede kullanıldığı (ör. footer lacivert dolu mu, açık zemin mi).
- [ ] **Step 3: `docs/tasarim/YONLER.md`'yi yaz.** Her yön için ayrı bir kart olsun:
  - ad ve tek cümlelik karakter;
  - türetilmiş tonların hex değerleri ve her birinin kontrast oranı (beyaz ve `#F5F7FA` zemin üzerinde);
  - kullanılan yazı kademeleri ve hangi öğede hangisinin kullanıldığı;
  - köşe yarıçapı (4 ya da 6 px) ve gölge değeri;
  - ana sayfa bölüm bölüm düzeni (SPEC §4 sırasıyla);
  - Yönetim Kurulu sayfasının düzeni (şerit başlık + kişi ızgarası, sütun sayısı);
  - mobil (375 px) davranışı.

  Kontrast oranı 4.5:1'in altında kalan metin/zemin eşleşmesi kartta yer alamaz.
- [ ] **Step 4: Commit.**

```bash
git add docs/tasarim/YONLER.md
git commit -m "docs: add two design directions for phase 4"
```

### Görev 2: Önizleme altyapısı (laravel-implementer)

**Files:**
- Create: `app/Http/Middleware/LocalOnly.php`
- Create: `app/Http/Controllers/OnizlemeController.php`
- Create: `app/Support/Preview/PreviewContent.php`
- Create: `app/Support/SiteMenu.php`
- Create: `routes/onizleme.php`
- Modify: `routes/web.php` (fallback'ten önce `require __DIR__.'/onizleme.php';`)
- Create (geçici iskelet, Görev 3–4 doldurur): `resources/views/onizleme/yon-a/ana.blade.php`, `resources/views/onizleme/yon-a/yonetim-kurulu.blade.php`, `resources/views/onizleme/yon-b/ana.blade.php`, `resources/views/onizleme/yon-b/yonetim-kurulu.blade.php`, `resources/views/onizleme/cerceve.blade.php`
- Test: `tests/Feature/Preview/PreviewAccessTest.php`, `tests/Feature/Preview/PreviewContentTest.php`, `tests/Feature/Preview/SiteMenuTest.php`
- Dokunma: `resources/css/**`, `resources/js/**`, `vite.config.js`, `package*.json`, `app/Settings/**`, migration'lar.

**Interfaces:**
- Produces:
  - `App\Support\SiteMenu::tree(MenuLocation $location): Illuminate\Support\Collection<int, App\Support\MenuNode>`. Kök öğeler `sort_order` sırasıyla gelir, en fazla 3 kademe. Her sorguda yeniden okunur, önbellek F7'de.
  - `App\Support\MenuNode` (readonly): `label: string`, `url: ?string`, `isButton: bool`, `buttonStyle: ?ButtonStyle`, `children: Collection<int, MenuNode>`, `isCurrent(string $path): bool`.
  - `url` değeri `page_id` varsa sayfanın hiyerarşik yolundan, yoksa `menu_items.url`'den gelir. Sayfa yolunun nasıl üretildiğini `Page` modelinde ara; yoksa slug zinciri `parent.slug/slug` olarak üretilir. Sayfa taslaksa ya da silinmişse öğe ağaçta yer almaz.
  - `App\Support\Preview\PreviewContent`:
    - `sliderPosts(int $limit = 5): Collection<Post>`: önce `Post::featured()->published()`; boşsa `published()` son haberler, `published_at` azalan.
    - `latestPosts(int $limit): Collection<Post>`: kayan alanda olan haberler tekrar edilmez (Revizyon 3. Bölüm · Ana sayfa 2).
    - `stats(): array<int, array{label:string, value:string, suffix:?string, placeholder:bool}>`: kayıt varsa `Stat` modelinden; yoksa 4 yer tutucu, `placeholder = true`.
    - `services(): array<int, array{title:string, description:string, link:?string, placeholder:bool}>`: kayıt varsa `Service` modelinden; yoksa 6 yer tutucu.
    - `president(): array{name:string, title:string, quote:string, photoUrl:?string, placeholder:bool}`: `HomepageSettings`'ten; ad ya da alıntı boşsa yer tutucu.
    - `publicBenefitText(): string`: `HomepageSettings::$public_benefit_text`.
    - `boardMembers(string $boardSlug = 'yonetim-kurulu'): Collection<BoardMember>`: `currentMembers()`, `person` eager-load. Başkan (`is_chair`) önce gelir, ardından `sort_order`.
  - Rotalar (hepsi `LocalOnly` ile; adlar `onizleme.*`):
    - `GET /_onizleme/{yon}`: `yon` yalnız `yon-a|yon-b`. View `onizleme.{yon}.ana`.
    - `GET /_onizleme/{yon}/yonetim-kurulu`: view `onizleme.{yon}.yonetim-kurulu`.
    - `GET /_onizleme/cerceve/{genislik}?yol=`: `genislik` yalnız `375|768|1024|1366|1920`, `yol` `/_onizleme/` ile başlamalı (değilse 404). View `onizleme.cerceve`.
  - View'lara giden değişkenler: `$content` (`PreviewContent`), `$headerMenu` ve `$footerMenu` (`SiteMenu::tree`), `$general`, `$social`, `$footer` (ilgili Settings sınıfları).
  - `LocalOnly`: `app()->environment(['local', 'testing'])` değilse `abort(404)`. Yanıta `X-Robots-Tag: noindex, nofollow` ekler.
  - Geçici iskelet view'ların her biri tek bir `<h1>` ve gelen verinin başlık/isim listesini basar. Görev 3–4 bu dosyaları tamamen yeniden yazar.

- [ ] **Step 1: Failing testleri yaz.**

```php
// PreviewAccessTest
it('serves the previews in local', function (string $path) {
    app()->detectEnvironment(fn () => 'local');
    $this->get($path)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
})->with(['/_onizleme/yon-a', '/_onizleme/yon-b', '/_onizleme/yon-a/yonetim-kurulu', '/_onizleme/yon-b/yonetim-kurulu', '/_onizleme/cerceve/375?yol=/_onizleme/yon-a']);

it('is a 404 outside local and testing', function (string $env, string $path) {
    app()->detectEnvironment(fn () => $env);
    $this->get($path)->assertNotFound();
})->with(['production', 'staging'])->with(['/_onizleme/yon-a', '/_onizleme/yon-a/yonetim-kurulu', '/_onizleme/cerceve/375?yol=/_onizleme/yon-a']);

it('rejects unknown directions, widths and frame targets', function (string $path) {
    $this->get($path)->assertNotFound();
})->with(['/_onizleme/yon-c', '/_onizleme/cerceve/500?yol=/_onizleme/yon-a', '/_onizleme/cerceve/375?yol=https://example.com', '/_onizleme/cerceve/375?yol=/panel']);

it('does not fall through to the redirect table in production', function () {
    Redirect::factory()->create(['from_path' => '/_onizleme/yon-a', 'to_path' => '/x']);
    app()->detectEnvironment(fn () => 'production');
    $this->get('/_onizleme/yon-a')->assertNotFound();
});
```

`PreviewContentTest`:
- `slider falls back to latest published posts when none is featured`: 6 yayında haber; `sliderPosts()` 5 döner, `published_at` azalan.
- `slider prefers featured posts`.
- `draft and scheduled posts never appear`: taslak ve `published_at = now()->addDay()` olan haber `sliderPosts()` ve `latestPosts()` sonuçlarında yok; `/_onizleme/yon-a` yanıtında başlıkları görünmüyor.
- `latest posts skip the ones already in the slider`.
- `stats and services fall back to marked placeholders`: tablolar boşken `placeholder = true`; bir `Stat` oluşturulunca gerçek kayıt gelir, `placeholder = false`.
- `board members are current, chair first`: `term_end = now()->year - 1` olan üye listede yok; `is_chair` olan ilk sırada.
- `the board page shows the real members`: `/_onizleme/yon-a/yonetim-kurulu` yanıtında güncel üyenin adı var, başka kuruldaki kişinin adı yok.
- `previews write nothing`: istek sırasında `DB::listen` ile `sessions` ve `cache` tabloları dışındaki `insert|update|delete` sorguları sayılır, sonuç `0`.

`SiteMenuTest`:
- `builds the header tree in sort order with three levels`.
- `resolves page items to their hierarchical path`.
- `drops items whose page is a draft or deleted`.
- `marks buttons with their style`.
- `matches the current path`: `isCurrent('/hakkimizda/tarihcemiz')` alt öğede true, kardeşinde false.

- [ ] **Step 2: Testleri çalıştır, kırmızı olduklarını gör.**

Run: `docker compose exec -T app ./vendor/bin/pest tests/Feature/Preview`
Expected: FAIL (rota ve sınıflar yok).

- [ ] **Step 3: Middleware, rotalar, `SiteMenu`, `MenuNode`, `PreviewContent`, controller ve iskelet view'ları yaz.** Yer tutucu metinlerinde gerçek gibi görünen isim ve rakam kullanma. Rakamlar `000` biçiminde, başkan adı "Başkan Adı Soyadı" olsun.
- [ ] **Step 4: Testleri ve kalite kapısını çalıştır.**

Run: `docker compose exec -T app ./vendor/bin/pest tests/Feature/Preview && docker compose exec -T app composer check`
Expected: PASS.

- [ ] **Step 5: Commit** (orkestratör, inceleme sonrası): `feat: add local-only design preview routes with real content`

### Görev 3: Yön A önizlemesi + ortak ön yüz temeli (frontend-implementer)

**Files:**
- Modify: `package.json`, `package-lock.json`: `@alpinejs/csp` ^3.17.5 (`dependencies`), `@fontsource/inter` ^5.3.0, `@fontsource/source-serif-4` ^5.3.1. `docker compose exec node npm install <paket>@<sürüm>` ile.
- Modify: `vite.config.js`: `input`'a `resources/js/site.js`, `resources/css/onizleme/yon-a.css` ve `resources/css/onizleme/yon-b.css` eklenir. `app.css`, `app.js` ve bunny satırı bu görevde **değişmez**.
- Create: `resources/css/fonts.css`: elle yazılmış 10 `@font-face` bloğu (Inter 400/500/600, Source Serif 4 400/600; her biri latin ve latin-ext). `src` yalnız `@fontsource/*/files/*-{latin|latin-ext}-{w}-normal.woff2`, `unicode-range` fontsource'un `{w}.css` dosyasından, `font-display: swap` (Global Constraints → Font, düzeltme notu).
- Create: `resources/js/site.js`: `import Alpine from '@alpinejs/csp'`, `import.meta.glob('./components/*.js', { eager: true })`, `window.Alpine = Alpine`, `Alpine.start()`.
- Create: `resources/views/components/logo.blade.php` (Global Constraints → Logo). Prop: `tone: 'dark'|'light'` (koyu zemin için açık renk).
  - `logo_path` doluysa `<img src="{{ Storage::disk('public')->url($logo_path) }}" alt="MÜMDER">`.
  - Boşsa serif yazılmış "MÜMDER" metni.
  - İkisi de ana sayfaya giden tek bir `<a href="/" aria-label="MÜMDER ana sayfa">` içindedir.
- Create: `resources/css/onizleme/yon-a.css`: `@import 'tailwindcss' source(none);`, `@source '../../views/onizleme/yon-a';`, `@source '../../views/components/logo.blade.php';`, `@import '../fonts.css';` ve yalnız Yön A değerlerini taşıyan kendi `@theme`'i. Değerler `docs/tasarim/YONLER.md` Yön A kartından alınır.
- Create: `resources/css/onizleme/yon-b.css`: Yön A ile aynı iskelet, `@source` yolu `yon-b`. Değerleri Görev 4 yazar.
- Create: `resources/views/onizleme/yon-a/layout.blade.php`. Şunları içerir:
  - `<html lang="tr">`, `robots noindex`, `<title>… | MÜMDER</title>`;
  - `@vite(['resources/css/onizleme/yon-a.css', 'resources/js/site.js'])`;
  - içeriğe atla bağlantısı;
  - header (gerçek `$headerMenu`): Hakkımızda iki kademeli mega menü, diğer başlıklarda açılır liste, sağda Üye Ol (çerçeveli) ve Destek Ol (dolu lacivert); mobil menü düğmesi;
  - footer (gerçek ayarlar, `$footerMenu`, sosyal medya, otomatik © yılı);
  - sayfanın üstünde küçük bir "Önizleme · Yön A" etiketi.
- Rewrite: `resources/views/onizleme/yon-a/ana.blade.php`. Bölüm sırası SPEC §4: kayan haber → Sayılarla MÜMDER → Son Haberler → Neler Sunuyoruz → Başkan'dan Mesaj → kamu yararı şeridi → üyelik bandı → footer.
- Rewrite: `resources/views/onizleme/yon-a/yonetim-kurulu.blade.php`:
  - şerit başlık: H1 "Yönetim Kurulu", tek satır açıklama, breadcrumb "Ana Sayfa / Hakkımızda / Yönetim / Yönetim Kurulu";
  - kişi ızgarası: fotoğraf, ad, görev.
- Rewrite: `resources/views/onizleme/cerceve.blade.php`. Tam ekran bir `<iframe src="{{ $yol }}">` basar; genişliği `{{ $genislik }}px`'tir. Pencere daha darsa iframe `transform: scale()` ile pencereye sığdırılır, böylece medya sorguları iframe genişliğine göre çalışır. Üstte genişlik seçici bağlantılar (375 / 768 / 1024 / 1366 / 1920) bulunur.
- Test: `tests/Feature/Preview/DirectionMarkupTest.php`
- Dokunma: `resources/css/app.css`, `resources/js/app.js`, `resources/views/onizleme/yon-b/**`, `app/**`, `routes/**`.

**Interfaces:**
- Consumes: Görev 2'nin rotaları, view değişkenleri, `SiteMenu`/`MenuNode` ve `PreviewContent` yöntemleri.
- Produces: `<x-logo tone="dark|light" />`, `resources/css/fonts.css`, `resources/js/site.js`, cerçeve sayfası. Görev 4 bunları değiştirmeden kullanır. Görev 6 sonrası bütün site kullanır.

Önizleme sayfaları **maket kalitesinde** olur. Kayan alanda ileri/geri/durdur, mega menüde aç/kapa ve mobil menü çalışır. Bunların Alpine kodu Global Constraints → Alpine kuralına uyar; yöne özgü kayıtlar `resources/js/components/preview-yon-a.js` ve `preview-yon-b.js` içinde durur, Görev 12'de silinir. Asıl erişilebilir bileşenler Görev 7 ve 9'da yazılır. Önizlemenin amacı görünüşü karşılaştırmaktır.

- [ ] **Step 1: Failing testi yaz.** `DirectionMarkupTest`, `yon-a` için:
  - `has exactly one h1`: iki sayfada `Dom::count($html, '//h1') === 1`. `tests/Support/Dom.php` bu görevde oluşturulur: `count(string $html, string $xpath): int` ve `query(string $html, string $xpath): DOMNodeList`; `DOMDocument` + `libxml_use_internal_errors`.
  - `renders the text logo when no logo is uploaded`: `//a[@href="/"][contains(., "MÜMDER")]` var.
  - `renders the uploaded logo`: `GeneralSettings::logo_path = 'settings/logo.svg'` iken `//img[@alt="MÜMDER"]` var ve sayfada metin logosu yok.
  - `follows the homepage order`: bölümlerin `data-section` öznitelikleri sırasıyla `slider, stats, latest-news, services, president, public-benefit, membership-band`.
  - `marks placeholder sections`: `stats`, `services`, `president` bölümlerinde "Yer tutucu" metni var.
  - `shows the header buttons`: testte `SiteStructureSeeder` çalıştırılır; "Üye Ol" `href="/uye-ol"`, "Destek Ol" `href="/destek-ol"`.
  - `has the copyright year`: `© {{ now('Europe/Istanbul')->year }}` metni footer'da.
- [ ] **Step 2: Testi çalıştır, kırmızı olduğunu gör.**

Run: `docker compose exec -T app ./vendor/bin/pest tests/Feature/Preview/DirectionMarkupTest.php`
Expected: FAIL.

- [ ] **Step 3: Paketleri kur, dosyaları yaz, node'u yeniden başlat.** `docker compose exec node npm install @alpinejs/csp@^3.17.5 @fontsource/inter@^5.3.0 @fontsource/source-serif-4@^5.3.1`, ardından `docker compose restart node`.
- [ ] **Step 4: Derle, testleri ve kalite kapısını çalıştır.**

Run: `docker compose exec node npm run build && docker compose exec -T app ./vendor/bin/pest tests/Feature/Preview && docker compose exec -T app composer check`
Expected: derleme hatasız. `public/build/assets/` altında yalnız `latin` ve `latin-ext` woff2 dosyaları var (`ls public/build/assets | grep -E 'cyrillic|greek|vietnamese'` boş döner). Testler PASS.

- [ ] **Step 5: Commit** (orkestratör): `feat: add design direction A preview with self-hosted fonts and Alpine`

### Görev 4: Yön B önizlemesi (frontend-implementer)

**Files:**
- Modify: `resources/css/onizleme/yon-b.css` (Yön B `@theme`'i, `docs/tasarim/YONLER.md` Yön B kartından)
- Create: `resources/views/onizleme/yon-b/layout.blade.php`
- Rewrite: `resources/views/onizleme/yon-b/ana.blade.php`, `resources/views/onizleme/yon-b/yonetim-kurulu.blade.php`
- Modify: `tests/Feature/Preview/DirectionMarkupTest.php` (bütün testler `->with(['yon-a', 'yon-b'])` olur)
- Dokunma: `resources/views/onizleme/yon-a/**`, `resources/css/onizleme/yon-a.css`, `resources/css/fonts.css`, `resources/js/**`, `resources/views/components/logo.blade.php`, `vite.config.js`, `package*.json`, `app/**`.

**Interfaces:**
- Consumes: Görev 2 verisi, Görev 3'ün `<x-logo>`, `fonts.css`, `site.js`.

Yön B, Görev 1'deki dört eksenin hepsinde Yön A'dan farklı olmalıdır. Aynı şablonun renk değişmiş hâli kabul edilmez.

- [ ] **Step 1:** `DirectionMarkupTest`'i iki yön için parametrele. `yon-b` için kırmızı olduğunu gör.
- [ ] **Step 2:** Yön B dosyalarını yaz.
- [ ] **Step 3:** Çalıştır: `docker compose exec node npm run build && docker compose exec -T app ./vendor/bin/pest tests/Feature/Preview && docker compose exec -T app composer check`. Expected: PASS.
- [ ] **Step 4: Commit** (orkestratör): `feat: add design direction B preview`

### Görev 5: Tarayıcı kontrolü, ekran görüntüleri ve seçim (orkestratör)

**Files:**
- Create: `docs/tasarim/yon-a/*.png`, `docs/tasarim/yon-b/*.png`
- Create: `docs/tasarim/README.md`

- [ ] **Step 1: Chrome araçlarını tek ToolSearch çağrısıyla yükle**, `tabs_context_mcp`'yi çağır, yeni sekme aç.
- [ ] **Step 2: Masaüstü (1366 px).** `resize_window` ile 1366 × 900 dene. Pencere ekrana sığmazsa `http://127.0.0.1:8090/_onizleme/cerceve/1366?yol=…` kullan. Her yön için iki sayfa çekilir:
  - ana sayfa: ilk ekran + aşağı kaydırarak bölüm bölüm, alt sınıra kadar;
  - Yönetim Kurulu: ilk ekran + bir ekran aşağısı;
  - mega menü açıkken bir görüntü.

  Görüntüler `computer screenshot` ve `save_to_disk: true` ile alınır. Dosyalar `docs/tasarim/yon-x/{ana|yonetim-kurulu}-1366-NN.png` adıyla kopyalanır.
- [ ] **Step 3: Mobil (375 px).** Chrome pencere genişliği 375'e inmez. Bu yüzden `/_onizleme/cerceve/375?yol=…` kullanılır. Aynı sayfalar ve mobil menü açıkken bir görüntü `…-375-NN.png` adıyla kaydedilir.
- [ ] **Step 4: Ölçümler** (`javascript_tool`, her yön ve sayfada; 375 px için cerçevedeki iframe belgesinde):
  - yatay kaydırma: `document.documentElement.scrollWidth <= innerWidth`;
  - 1024 px'te header'ın tek satırda kalması ve "Destek Ol" butonunun görünür olması;
  - ana sayfanın 1366 px'teki toplam yüksekliği (hedef yaklaşık 4.000 px);
  - konsol hatası olmaması (`read_console_messages`, `pattern: "error|Error"`).
- [ ] **Step 5: `docs/tasarim/README.md`'yi yaz.** İçerik:
  - iki yönün yan yana karşılaştırması: her yönün karakteri, güçlü ve zayıf yanı;
  - Step 4 ölçümlerinden bir tablo;
  - ekran görüntülerine bağlantılar;
  - önizleme adresleri: `http://127.0.0.1:8090/_onizleme/yon-a`, `…/yon-b`, `…/yon-a/yonetim-kurulu`, `…/yon-b/yonetim-kurulu`.
- [ ] **Step 6: Commit:** `docs: add design direction screenshots and comparison`
- [ ] **Step 7: ⛔ DUR.** Efe'ye kısa Türkçe rapor ver: önizleme adresleri, README bağlantısı ve bir öneri. Seçimi ve düzeltme isteklerini bekle. Seçim gelince kararı, varsa düzeltmeleri ve sabitlenen değerleri `docs/tasarim/YONLER.md` sonuna "Seçim (tarih)" başlığıyla yaz ve commit'le: `docs: record design direction choice`. **Seçim yazılmadan Görev 6 başlamaz.**

---

# Aşama B — Token'lar ve bileşen kütüphanesi (seçimden sonra)

Aşama B'nin bütün görevlerinde değerlerin tek kaynağı `docs/tasarim/YONLER.md` "Seçim" bölümüdür. Aşağıdaki token **adları** sabittir, **değerler** seçimden gelir.

### Görev 6: Token'lar, temel yerleşim, ikonlar ve yasak testleri (frontend-implementer)

**Files:**
- Rewrite: `resources/css/app.css`
- Modify: `vite.config.js`: bunny `fonts` bloğu ve `laravel-vite-plugin/fonts` importu kaldırılır.
- Modify: `resources/js/app.js`: boş kalır ya da kaldırılır. Ziyaretçi sayfaları `site.js` yükler. `app.js`'yi kullanan bir yer varsa `site.js`'e çevrilir.
- Create: `resources/views/layouts/site.blade.php`
- Create: `resources/views/components/container.blade.php`, `resources/views/components/section.blade.php`, `resources/views/components/icon.blade.php`
- Rewrite: `resources/views/welcome.blade.php`: `layouts.site` kullanan geçici ana sayfa. Tek H1 "MÜMDER", kısa bir "yapım aşamasında" metni. F5'te gerçek ana sayfayla değiştirilir.
- Create: `resources/views/onizleme/bilesenler.blade.php` (vitrin)
- Modify: `routes/onizleme.php`, `app/Http/Controllers/OnizlemeController.php`: `GET /_onizleme/bilesenler` (`LocalOnly`), aynı view değişkenleriyle.
- Test: `tests/Unit/DesignBansTest.php`, `tests/Feature/Design/SiteLayoutTest.php`, `tests/Feature/Design/IconTest.php`
- Delete (Efe kararı, 30.11.2026; Görev 12'den buraya alındı): `resources/views/onizleme/yon-a/`, `resources/views/onizleme/yon-b/`, `resources/css/onizleme/`, `resources/js/components/preview-yon-a.js`, `resources/js/components/preview-yon-b.js`. `vite.config.js` girişlerinden ve `routes/onizleme.php` ile `OnizlemeController`'dan yön rotaları çıkarılır. `tests/Feature/Preview/DirectionMarkupTest.php` silinir; `PreviewAccessTest` yön adresleri yerine `/_onizleme/bilesenler` ve `/_onizleme/cerceve/*` için kalır (yön adresleri artık 404).
- Dokunma: Filament dosyaları, `app/Models/**`, `app/Support/**`, `database/**` (Görev 11 ve 13 paralel çalışır).

**Interfaces:**
- Produces:
  - `@theme` token adları (Tailwind sınıfları bunlardan üretilir):
    - Renk: `--color-*: initial;` ile varsayılan palet kapatılır. Sonra yalnız şunlar tanımlanır: `--color-navy` (`#003366`), `--color-navy-dark` (hover), `--color-navy-tint` (açık zemin), isteğe bağlı `--color-navy-soft` (3. ton). Nötrler: `--color-white`, `--color-surface-muted` (`#F5F7FA` civarı), `--color-ink` (`#1F2933` civarı), `--color-ink-muted` (ikincil metin, `surface-muted` üzerinde ≥ 4.5:1), `--color-line` (`#E4E7EB` civarı). Durum renkleri (yalnız formlar): `--color-danger`, `--color-success`. Ayrıca `--color-transparent` ve `--color-current`.
    - Yazı: `--text-*: initial;` sonra `--text-sm` 0.875rem, `--text-base` 1rem, `--text-lg` 1.125rem, `--text-xl` 1.5rem, `--text-2xl` 1.75rem (mobil), `--text-3xl` 2rem (mobil), `--text-4xl` 2.5rem (mobil). `@media (width >= 48rem)` içinde `:root { --text-2xl: 2rem; --text-3xl: 2.5rem; --text-4xl: 3.5rem; }`. Her kademenin `--line-height` değeri: `sm`, `base`, `lg` için 1.6; `xl`, `2xl`, `3xl` için 1.2; `4xl` için 1.05 ve `--text-4xl--letter-spacing: -0.01em` (YONLER "Karakter yönergesi" 1).
    - Font: `--font-sans: 'Inter', ui-sans-serif, system-ui, sans-serif;` ve `--font-serif: 'Source Serif 4', ui-serif, serif;`. Georgia, Segoe UI ya da emoji fontu yazılmaz.
    - `--font-sans--font-feature-settings: "cv05";` (Inter'de kuyruklu küçük "l", Efe kararı). Varsayılan font ailesi sans olduğu için `html`'e de uygulanır (`--default-font-feature-settings`). Tarayıcıda doğrulanır: `cv05` açık ve kapalıyken "l" glifi farklı genişlikte çizilir (canvas `measureText` ya da ekran görüntüsü). Fontsource woff2 alt kümesi özelliği taşımıyorsa raporlanır, paket değiştirilmez.
    - Köşe: `--radius-*: initial;` sonra `--radius-sm` 4px, `--radius-md` 6px.
    - Gölge: `--shadow-*: initial;` sonra tek `--shadow-sm: 0 4px 12px rgb(31 41 51 / 0.08)` (yalnız açılır paneller).
    - Hareket: `--animate-*: initial;`, `--default-transition-duration: 150ms`.
    - Genişlik: `--container-content: 75rem`.
  - `@layer base`:
    - `body`: `font-sans text-base text-ink bg-white`.
    - `h1–h4`: `font-serif`, satır yüksekliği 1.2.
    - Görünür odak: `:focus-visible` için 2 px `navy` outline, 2 px offset.
    - `@media (prefers-reduced-motion: reduce)`: `transition-duration: 0s !important`.
  - `layouts/site.blade.php`:
    - Slotlar ve değişkenler: `$title` (zorunlu), `$description` (isteğe bağlı), `header` ve `footer` slotları.
    - Sekme başlığı `"{$title} | MÜMDER"`, ana sayfada yalnız "MÜMDER".
    - `<html lang="tr">`, `@vite(['resources/css/app.css', 'resources/js/site.js'])`.
    - İçeriğe atla bağlantısı → `<main id="icerik">`.
    - Varsayılan header ve footer, Görev 7 ve 8'den sonra `<x-site-header>` ve `<x-site-footer>` olur. Bu görevde slot boşsa hiçbir şey basılmaz.
  - `<x-container>`: `mx-auto max-w-(--container-content) px-4 md:px-6`.
  - `<x-section tone="white|muted|navy" :labelledby>`: `py-12 md:py-16` ve zemin rengi.
  - `<x-icon name="…" class="…" />`: `aria-hidden="true"` inline SVG, `currentColor`. İsimler yalnız şunlar: `menu`, `close`, `chevron-down`, `chevron-right`, `arrow-left`, `arrow-right`, `pause`, `play`, `external`, `instagram`, `facebook`, `linkedin`, `x`, `youtube`, `nsosyal`.
    - Sosyal ikonların yolları Simple Icons'tan (CC0) alınır. Kaynak ve lisans dosyanın başına yorum olarak yazılır.
    - NSosyal'in resmi ikonu yoksa "N" harfli sade bir monogram kullanılır.
    - Bilinmeyen isim `InvalidArgumentException` atar.

- [ ] **Step 1: Failing testleri yaz.**

```php
// tests/Unit/DesignBansTest.php — resources/views, resources/css, resources/js altındaki her dosyayı tarar
it('never uses the banned blue', fn () => expect(scanFor('/#1565c0|rgb\(\s*21\s*,\s*101\s*,\s*192\s*\)/i'))->toBe([]));
it('contains no emoji', fn () => expect(scanFor('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}]/u'))->toBe([]));
it('uses only the two font families', fn () => expect(scanFor('/Poppins|Playfair|Segoe UI|Outfit|Orbitron|Caveat|Georgia|Instrument Sans|fonts\.bunny|fonts\.googleapis/i'))->toBe([]));
it('has no scroll reveal, loader or intro video', fn () => expect(scanFor('/IntersectionObserver|data-aos|@keyframes|(?<![\w-])animate-|preloader|particles|<video[^>]*autoplay/i'))->toBe([]));
it('uses only the CSP build of Alpine', fn () => expect(scanFor("/from\\s+'alpinejs'/"))->toBe([]));
// scanFor(): eşleşen "dosya:satır" listesini döndüren test yardımcısı (aynı dosyada)
```

`SiteLayoutTest` (`$this->view('welcome')` ve `/_onizleme/bilesenler` üzerinden):
- `sets the tab title format`: `<title>Örnek | MÜMDER</title>`, ana sayfada `<title>MÜMDER</title>`.
- `declares Turkish`: `<html lang="tr">`.
- `has a skip link to main`: `//a[@href="#icerik"]` ve `//main[@id="icerik"]`.
- `home has one h1`.
- `does not load Livewire or panel assets on public pages`.

`IconTest`:
- `renders every allowed icon hidden from assistive tech`.
- `throws on an unknown icon name`.

- [ ] **Step 2: Testleri çalıştır, kırmızı olduklarını gör.** `welcome.blade.php` Georgia ve Segoe UI içerdiği için yasak testi kırmızı olmalıdır.
- [ ] **Step 3: Dosyaları yaz.** Vitrin sayfası müşteriye gösterilecek kalitededir (YONLER "Karakter yönergesi" 7): `layouts.site` ile kurulur, üstte "Örnek ana sayfa" bileşimi için yer ayrılır (sonraki görevler doldurur), altında başlıklı katalog bölümleri bulunur. Bu görevin katalog bölümleri: renk örnekleri (her token, adı ve hex'i), yazı ölçeği (her kademe, serif ve sans, `4xl` dahil), boşluk ölçeği, ikonlar.
- [ ] **Step 4: Doğrula.**

Run: `docker compose restart node && docker compose exec node npm run build && docker compose exec -T app composer check`
Expected: PASS. Derlenmiş `public/build/assets/app-*.css` içinde `#1565c0` yok, `--color-blue` yok (`grep -ci '1565c0\|--color-blue' public/build/assets/app-*.css` → `0`). Panel testleri (`PanelTest`) hâlâ yeşil.

- [ ] **Step 5: Commit** (orkestratör): `feat: add design tokens, site layout, icons and design ban tests`

### Görev 7: Header ve mega menü (frontend-implementer)

**Files:**
- Create: `resources/views/components/site-header.blade.php`, `resources/views/components/nav/mega-menu.blade.php`, `resources/views/components/nav/dropdown.blade.php`, `resources/views/components/nav/mobile-menu.blade.php`, `resources/views/components/button.blade.php`
- Create: `resources/js/components/disclosure.js` (`Alpine.data('disclosure')`), `resources/js/components/mobile-menu.js` (`Alpine.data('mobileMenu')`)
- Modify: `resources/views/layouts/site.blade.php` (varsayılan header `<x-site-header :menu="SiteMenu::tree(MenuLocation::Header)" />`)
- Modify: `resources/views/onizleme/bilesenler.blade.php` (header bölümü)
- Test: `tests/Feature/Design/SiteHeaderTest.php`, `tests/Feature/Design/ButtonTest.php`
- Dokunma: `app/**` (menü verisi `SiteMenu`'den gelir; değişiklik gerekiyorsa raporda "Entegrasyon ihtiyacı" olarak yaz), `resources/css/app.css` `@theme` bloğu.

**Interfaces:**
- Consumes: `SiteMenu::tree()`, `MenuNode` (Görev 2); `<x-logo>` (Görev 3); token'lar, `<x-icon>`, `<x-container>` (Görev 6).
- Produces:
  - `<x-button variant="solid|outline|text" size="md|sm" :href>`: `href` varsa `<a>`, yoksa `<button type="button">`. Ek öznitelikler geçer.
  - `<x-site-header :menu :current-path="request()->path()" />`.
  - Mega menü tanıtım kutusu `MenuNode::$description`'dan gelir (Görev 13). Doluysa sağda `navy-tint` kutu: etiket (serif), açıklama, adres varsa "{Etiket} sayfası →". Boşsa kutu basılmaz.

Davranış (seçilen yönün düzeniyle):
- **Masaüstü (≥ 1024 px):**
  - Sırayla logo, kök başlıklar, sağda butonlar (`isButton`; `outline` → Üye Ol, `solid` → Destek Ol).
  - Çocuğu olan başlık bir `<button aria-expanded aria-controls>` olur. Torunu olan başlık (Hakkımızda) mega menü açar: her çocuk bir kolon başlığıdır, torunlar altında listelenir. Torunu olmayan başlık tek kolonlu açılır liste açar.
  - Açma tıklama, Enter ve Space ile; `(hover: hover)` cihazlarda üzerine gelince de açılır.
  - `Esc`, dışarı tıklama ve odağın menüden çıkması menüyü kapatır. `Esc` odağı açan düğmeye döndürür. Aynı anda tek menü açık kalır.
  - Menü rolü (`role="menu"`) kullanılmaz; açılır içerik `<nav aria-label="Ana menü">` içinde bir disclosure'dır.
- **Mobil (< 1024 px):**
  - Logo, "Menü" düğmesi (`menu` ikonu + görünür ya da `sr-only` metin) ve yanında "Destek Ol".
  - Düğme tam ekran çekmece açar. Çekmecede başlıklar akordeondur, butonlar alttadır.
  - Açıkken arka plan kaymaz ve odak çekmecede kalır. `Esc` ve "Kapat" düğmesi (`close` ikonu) çekmeceyi kapatır.
- **Etkin sayfa:** `isCurrent` doğru olan öğede `aria-current="page"` bulunur ve görsel bir işaret (alt çizgi ya da kalın) gösterilir.
- **1024 px'te sığma:** Taşma yazı küçültmeyle değil, boşluk ve padding ayarıyla çözülür. Ölçek dışı punto kullanılmaz.

- [ ] **Step 1: Failing testleri yaz.** `SiteHeaderTest` (`SiteStructureSeeder` çalıştırılarak):
  - `renders the six top-level items and two buttons in order`: metinler Hakkımızda, Burs, Faaliyetler, Mezunlar, Medya, İletişim; butonlar Üye Ol, Destek Ol.
  - `styles the buttons`: Üye Ol `data-variant="outline"`, Destek Ol `data-variant="solid"`, Destek Ol `href="/destek-ol"`.
  - `renders Hakkımızda as a two-level mega menu`: Hakkımızda düğmesinde `aria-expanded="false"` ve `aria-controls` var; hedef panelde "Biz Kimiz" kolon başlığı ve altında "Tarihçemiz".
  - `shows the menu description only when filled`: seed açıklaması panelde görünür; açıklama `null` yapılınca tanıtım kutusu (`data-mega-intro`) yok.
  - `marks the current page`: `currentPath = 'hakkimizda/tarihcemiz'` iken Tarihçemiz bağlantısında `aria-current="page"`.
  - `has a labelled mobile menu toggle`.
  - `renders the logo through the logo component only`.

  `ButtonTest`:
  - `renders a link when href is given and a button otherwise`.
  - `passes extra attributes`.
- [ ] **Step 2: Testleri çalıştır, kırmızı olduklarını gör.**
- [ ] **Step 3: Bileşenleri yaz.**
- [ ] **Step 4: Derle ve test et.** `docker compose exec node npm run build && docker compose exec -T app composer check`. Expected: PASS.
- [ ] **Step 5: Tarayıcı doğrulaması (orkestratör, `/_onizleme/bilesenler`):**
  - 1024, 1280 ve 1366 px'te `scrollWidth <= innerWidth` ve Destek Ol `getBoundingClientRect().right <= innerWidth`;
  - 375 px'te (cerçeve) çekmece açılıp kapanıyor;
  - klavyeyle Tab, Enter, Esc ile mega menü açılıp kapanıyor, odak geri dönüyor;
  - konsolda hata yok.

  Sonuç rapora yazılır. Ekran görüntüleri `docs/tasarim/bilesenler/header-*.png`.
- [ ] **Step 6: Commit** (orkestratör): `feat: add site header with mega menu and mobile drawer`

### Görev 8: Footer, şerit başlık ve bant bileşenleri (frontend-implementer)

**Files:**
- Create: `resources/views/components/site-footer.blade.php`, `resources/views/components/page-header.blade.php`, `resources/views/components/breadcrumb.blade.php`, `resources/views/components/band.blade.php`, `resources/views/components/stat-band.blade.php`, `resources/views/components/quote.blade.php`
- Modify: `resources/views/layouts/site.blade.php` (varsayılan footer), `resources/views/onizleme/bilesenler.blade.php`
- Test: `tests/Feature/Design/SiteFooterTest.php`, `tests/Feature/Design/PageHeaderTest.php`, `tests/Feature/Design/BandTest.php`, `tests/Feature/Design/StatBandTest.php`, `tests/Feature/Design/QuoteTest.php`

**Interfaces:**
- Consumes: `SiteMenu::tree(MenuLocation::Footer)`, `GeneralSettings`, `SocialSettings`, `FooterSettings`, `HomepageSettings::$public_benefit_text`; Görev 6–7 bileşenleri.
- Produces:
  - `<x-site-footer />`: verisini Settings sınıflarından ve `SiteMenu`'den kendisi alır.
    - Zemin `navy`, düzen `YONLER.md` "Seçim" madde 1 ve 2.
    - İçerik: logo (`tone="light"`), `org_full_name`, `address`, telefon (`tel:`), e-posta (`mailto:`), `footer_text`.
    - Footer menüsü `SiteMenu::tree(MenuLocation::Footer)`: alt öğesi olan her kök öğe bir kolon (başlık = etiket), alt öğesi olmayan kök öğeler alt satırda © yanında.
    - Sosyal medya: yalnız dolu olanlar, her biri `aria-label` ("MÜMDER LinkedIn") ve `rel="noopener"` ile.
    - `© {yıl} {copyright_holder}`, yıl `now('Europe/Istanbul')->year`.
  - `<x-page-header :title :lead :breadcrumbs />`: sayfanın tek H1'i.
    - `breadcrumbs`: `array<int, array{label: string, url: ?string}>`. "Ana Sayfa" başa kendiliğinden eklenir, son öğenin `url`'i yoktur.
    - Yükseklik ince şerit kadardır: masaüstünde içerik + `py-8`'i geçmez.
  - `<x-breadcrumb :items />`: `<nav aria-label="Sayfa yolu"><ol>`, son öğede `aria-current="page"`.
  - `<x-band tone="navy|muted|tint" :title :text>` + `actions` slotu. Kamu yararı şeridi ve üyelik bandı bununla yapılır. Raptiye, kâğıt ya da gölgeli kutu kullanılmaz.
  - `<x-stat-band :title :stats>` (`stats`: `array<int, array{value: string, label: string}>`): YONLER "Karakter yönergesi" 4. Rakamlar `<dl>` içinde (`<dt>` etiket, `<dd>` rakam; görsel sıra rakam üstte). Bölüm başlığı `h2`.
  - `<x-quote :text :name :role :photo-src :photo-alt :href>`: YONLER "Karakter yönergesi" 5. `<figure><blockquote>` + `<figcaption>`. Fotoğraf yoksa baş harfler.
  - Vitrinin "Örnek ana sayfa" bileşimine kamu yararı şeridi, üyelik bandı, Sayılarla (yer tutucu) ve alıntı (yer tutucu) eklenir.

- [ ] **Step 1: Failing testleri yaz.** `SiteFooterTest`:
  - `shows the full name, address and contacts`: `org_full_name` ve `address` metinleri; telefon `href="tel:…"`.
  - `lists only filled social accounts`: varsayılan ayarlarda LinkedIn `https://www.linkedin.com/in/mumderorgtr` var, Instagram boşken Instagram bağlantısı yok; `nsosyal` doldurulunca NSosyal bağlantısı çıkar.
  - `has the current year`: `Carbon::setTestNow('2027-01-02')` iken `© 2027`.
  - `links the press kit and privacy pages`: footer menü öğelerinden "Logo ve Basın Kiti", "KVKK", "Çerez Politikası" alt satırda var.
  - `renders footer columns from the footer menu`: seed'le "Hakkımızda" kolon başlığı ve altında "Biz Kimiz"; "Kurumsal" ve "Hızlı Linkler" metni yok; panelden eklenen ikinci kök öğe (çocuklu) ikinci kolon olur.

  `PageHeaderTest`:
  - `renders one h1, the lead and the breadcrumb`.
  - `prepends Ana Sayfa and marks the last item current`.

  `BandTest`:
  - `renders the public benefit text verbatim`.

  `StatBandTest`: `uses a description list with value and label`, `renders on the navy-dark surface`. `QuoteTest`: `uses figure, blockquote and figcaption`, `falls back to initials without a photo`.
- [ ] **Step 2: Testleri çalıştır, kırmızı olduklarını gör.**
- [ ] **Step 3: Bileşenleri yaz.**
- [ ] **Step 4: Doğrula.** `docker compose exec node npm run build && docker compose exec -T app composer check`. Expected: PASS. Orkestratör vitrinde 375 ve 1366 px görüntülerini alır: `docs/tasarim/bilesenler/footer-*.png`, `page-header-*.png`.
- [ ] **Step 5: Commit** (orkestratör): `feat: add site footer, page header strip, breadcrumb and band`

### Görev 9: Kart, kişi kartı, ızgara, görsel ve kayan alan (frontend-implementer)

**Files:**
- Create: `resources/views/components/image.blade.php`, `resources/views/components/card.blade.php`, `resources/views/components/person-card.blade.php`, `resources/views/components/grid.blade.php`, `resources/views/components/slider.blade.php`, `resources/views/components/news-layout.blade.php`
- Create: `resources/js/components/slider.js` (`Alpine.data('slider')`)
- Modify: `resources/views/onizleme/bilesenler.blade.php`
- Test: `tests/Feature/Design/CardTest.php`, `tests/Feature/Design/PersonCardTest.php`, `tests/Feature/Design/SliderTest.php`, `tests/Feature/Design/ImageTest.php`, `tests/Feature/Design/NewsLayoutTest.php`

**Interfaces:**
- Produces:
  - `<x-image :src :srcset :sizes :alt :width :height :eager="false" class>`:
    - `eager` false ise `loading="lazy" decoding="async"`; true ise `fetchpriority="high"` ve lazy yok.
    - `width` ve `height` verilirse yazılır, verilmezse sarmalayıcıdaki `aspect-*` sınıfı yer ayırır.
    - `src` null ise hiçbir şey basmaz.
  - `<x-card :href :title :date :excerpt :image-src :image-srcset :image-alt :eager>`. Tek kart tipidir.
    - Yapı: `<article>` içinde görsel (3:2), `<time datetime>`, başlık (`h3`, içinde tek `<a>`), özet.
    - Bağlantı `after:absolute after:inset-0` ile kartın tamamını kaplar. Kartın içinde başka bağlantı ya da buton yoktur.
    - Başlık ve özet 3 satırda kesilir (`line-clamp-3`). Kart `h-full flex flex-col`'dur.
    - Görsel yoksa görsel alanı basılmaz; kart tipografik karta döner (`navy` zemin, beyaz serif başlık, `navy-tint` tarih; YONLER "Karakter yönergesi" 2) ve ızgaradaki komşularıyla aynı yükseklikte durur.
    - `variant="default|feature|compact"`: `feature` büyük görsel + `2xl` başlık; `compact` yatay (solda 4:3 küçük görsel, sağda tarih + `lg` başlık, özet yok). Hepsi aynı tek bağlantı ve hover/focus kuralıyla (YONLER "Karakter yönergesi" 6).
  - `<x-news-layout :posts>`: dergi düzeni (YONLER "Karakter yönergesi" 3); ilk haber `feature`, sonraki 3 haber `compact`. 1–3 haberle de düzgün görünür.
  - `<x-person-card :name :role :photo-src :photo-alt :href=null>`:
    - Kare fotoğraf, ad ve görev.
    - `href` verilirse kartın tamamı tıklanır (Revizyon 3. Bölüm · İç sayfalar 6).
    - Fotoğraf yoksa ad baş harfleriyle sade bir yüzey gösterilir; kırık görsel olmaz.
  - `<x-grid cols="2|3|4|5">`: mobilde 1 (kişi kartında 2), `sm` 2, `lg`'de verilen sütun. Hücreler eşit yükseklikte. `cols=5` yalnız `xl`'de 5, `lg`'de 4.
  - `<x-slider :slides label="Öne çıkan haberler">`:
    - `slides`: `array<int, array{href:string, title:string, date:?CarbonInterface, excerpt:?string, imageSrc:?string, imageSrcset:?string, imageAlt:?string}>`.
    - Düzen: YONLER "Karakter yönergesi" 2 (görsel 8/12, panel 4/12). Kapaksız slaytta panel tam genişliğe yayılır, başlık `4xl`.
    - WAI-ARIA APG Carousel kalıbı: kap `<section aria-roledescription="carousel" aria-label>`, her slayt `role="group" aria-roledescription="slide" aria-label="2 / 5"`.
    - Düğmeler: önceki, sonraki, durdur/oynat. Durdur/oynat düğmesinin etiketi "Durdur" ↔ "Oynat" olarak değişir.
    - Otomatik geçiş 7 saniyedir. Fare üzerindeyken ya da odak içerideyken durur.
    - Oynarken `aria-live="off"`, dururken `"polite"`.
    - Odak içerideyken ← ve → ile gezilir.
    - `prefers-reduced-motion: reduce` iken kendiliğinden geçmez ve geçiş animasyonu yoktur.
    - JS yüklenmezse ilk slayt görünür ve bağlantılar çalışır.
    - İlk slaydın görseli `eager`, diğerleri lazy.
    - Tek slayt varsa kontroller basılmaz.

- [ ] **Step 1: Failing testleri yaz.** `CardTest`:
  - `is fully clickable through a single link`: `Dom::count($html, '//article//a') === 1`.
  - `renders the date in Turkish`: `29 Kasım 2026` ve `datetime="2026-11-29"`.
  - `renders without an image box when there is no image`: `//article//img` yok ve görsel sarmalayıcısı (`data-card-media`) yok.
  - `clamps long titles`: 200 karakterlik başlıkta `line-clamp-3` sınıfı.

  `PersonCardTest`:
  - `falls back to initials without a photo`: "Ayşe Yılmaz" → "AY", `img` yok.
  - `is fully clickable when href is given`.

  `ImageTest`:
  - `is lazy by default and eager on request`.
  - `renders nothing without a src`.

  `SliderTest`:
  - `has carousel semantics`: `aria-roledescription="carousel"` ve slayt başına `aria-roledescription="slide"` ile `aria-label="1 / 3"`.
  - `has previous, next and pause controls`: üç `<button type="button">`, durdurma düğmesinin erişilebilir adı "Durdur".
  - `loads only the first image eagerly`.
  - `hides controls for a single slide`.
  - `uses real posts in the showcase`: vitrinde `sliderPosts()` ilk haberinin başlığı var.

  `NewsLayoutTest`: `puts the first post in the feature card and the next three in compact cards`, `renders well with a single post`. `CardTest`'e: `shows a typographic card without an image`.
- [ ] **Step 2: Testleri çalıştır, kırmızı olduklarını gör.**
- [ ] **Step 3: Bileşenleri yaz.** Görsel URL'leri vitrinde yalnız `coverUrl()`, `coverSrcset()` ve `photoUrl()` ile alınır (Global Constraints).
- [ ] **Step 4: Doğrula.** `docker compose exec node npm run build && docker compose exec -T app composer check`. Expected: PASS.
- [ ] **Step 5: Tarayıcı doğrulaması (orkestratör):**
  - kayan alanda otomatik geçiş, durdur düğmesi (klavyeyle), ← ve →;
  - hareket azaltma: Chrome ayarı değiştirilmez; `slider.js`'in `matchMedia('(prefers-reduced-motion: reduce)')` doğruyken zamanlayıcı kurmadığı kodda okunarak doğrulanır ve rapora yazılır;
  - kart ızgarasında kartlar eşit yükseklikte;
  - kişi ızgarası 1366 px'te 4–5 sütun.

  Görüntüler `docs/tasarim/bilesenler/slider-*.png`, `cards-*.png`.
- [ ] **Step 6: Commit** (orkestratör): `feat: add card, person card, grid, image and accessible news slider`

### Görev 10: Form elemanları ve zengin metin gövdesi (frontend-implementer)

**Files:**
- Create: `resources/views/components/form/label.blade.php`, `input.blade.php`, `textarea.blade.php`, `select.blade.php`, `checkbox.blade.php`, `radio-group.blade.php`, `error.blade.php`, `help.blade.php` (hepsi `resources/views/components/form/` altında)
- Create: `resources/views/components/alert.blade.php` (yalnız form sonucu: `success|danger`)
- Create: `resources/views/components/rich-text.blade.php`
- Modify: `resources/css/app.css` (`@layer components` içinde yalnız `.rich-text` kuralları; `@theme`'e dokunulmaz)
- Modify: `resources/views/onizleme/bilesenler.blade.php`
- Test: `tests/Feature/Design/FormElementsTest.php`, `tests/Feature/Design/RichTextComponentTest.php`

**Interfaces:**
- Produces:
  - `<x-form.input name label type="text" :required :help :value>`:
    - `id` verilmezse `name`'den üretilir. `<label for>` bağlıdır.
    - Zorunlu alanın etiketinde görünür "(zorunlu)" metni bulunur; yalnız yıldız kullanılmaz.
    - `$errors->has($name)` doğruysa `aria-invalid="true"`, hata ve yardım metni `aria-describedby` ile bağlanır, eski değer `old($name, $value)`'dan gelir.
  - `textarea`, `select` (`:options` = `array<string, string>`), `checkbox`, `radio-group` aynı sözleşmeyi izler. `radio-group` `<fieldset><legend>` kullanır.
  - Durum renkleri (`danger`, `success`) yalnız `components/form/**` ve `components/alert.blade.php` içinde geçer.
  - Bu görevde gönderim mantığı, honeypot ve KVKK onay metni yoktur; onlar F6'dadır.
  - `<x-rich-text :html />`: `App\Support\RichText::clean($html)` sonucunu `<div class="rich-text">` içinde basar.
    - `.rich-text` kuralları: paragraf ve liste aralıkları, `h2`/`h3` serif başlıklar, alt çizgili bağlantı (`navy`), alıntı (sol çizgi, italik değil), tablo çizgileri `line`.
    - Hizalama sınıfı ya da stili basılmaz.

- [ ] **Step 1: Failing testleri yaz.** `FormElementsTest`:
  - `binds label and input`.
  - `marks required fields in text`.
  - `wires errors to aria-describedby and aria-invalid`: `ViewErrorBag`'e `email` hatası verilince `aria-invalid="true"` ve `aria-describedby` hata öğesinin `id`'sini içerir.
  - `keeps old input`.
  - `groups radios in a fieldset with a legend`.

  `RichTextComponentTest`:
  - `cleans the html when printing`: `<script>` ve `onclick` çıkar.
  - `wraps the output in .rich-text`.

  `DesignBansTest`'e ekle:
  - `status colours only appear in form components`: `danger|success` token sınıfları yalnız `components/form/**` ve `components/alert.blade.php` içinde.
- [ ] **Step 2: Testleri çalıştır, kırmızı olduklarını gör.**
- [ ] **Step 3: Bileşenleri yaz.** Vitrinde bir örnek form bulunur: bütün alan tipleri, hatalı ve hatasız hâlleri. Örnek form hiçbir yere gönderilmez (`action` yok, düğme `type="button"`).
- [ ] **Step 4: Doğrula.** `docker compose exec node npm run build && docker compose exec -T app composer check`. Expected: PASS.
- [ ] **Step 5: Commit** (orkestratör): `feat: add accessible form elements and rich text body`

### Görev 11: F4 panel notları (laravel-implementer; Görev 6–10 ile paralel, worktree `f4/task-11`, `docker/wt.sh 11`)

Kaynak: `docs/REVIZYON_TAKIP.md` "Liste dışı işler", Faz 2 son incelemesinin F4'e bırakılan iki maddesi.

**Files:**
- Create: `app/Filament/Forms/RichBody.php`
- Modify: `RichEditor::make` kullanan 11 dosya: `app/Filament/Resources/{Posts,AlumniStories,Projects,Events,People,ConsentTexts,Boards,Pages,Faqs}/Schemas/*Form.php` ve `app/Filament/Resources/Boards/RelationManagers/MembersRelationManager.php`. Listeyi `grep -rn "RichEditor::make" app/Filament` ile doğrula.
- Modify: Galeri kaynağı (`app/Filament/Resources/Galleries/GalleryResource.php` ya da eşdeğeri) ve kurul toplu silme uyarısının metni (`app/Filament/Resources/Boards/BoardResource.php`)
- Test: `tests/Feature/Foundation/RichBodyTest.php`, `tests/Feature/Content/ForceDeleteTest.php` (genişletilir)
- Dokunma: `resources/**`, `routes/**`, `app/Support/RichText.php` (temizleyici değişmez; araç çubuğu ona uydurulur).

**Interfaces:**
- Produces: `App\Filament\Forms\RichBody::make(string $name = 'body'): RichEditor`. Bugünkü `disableToolbarButtons(['codeBlock', 'attachFiles'])`'a ek olarak hizalama düğmeleri ve `RichText` izin listesinin sildiği biçimleri üreten her düğme kapatılır. Filament 5'teki düğme adlarını `vendor/filament/forms` kaynağından doğrula. Kurallar:
  - Araç çubuğunda kalan her düğmenin ürettiği işaretleme `RichText::clean` sonrasında korunur.
  - Galeri, haber tarafından kullanılıyorsa kalıcı silme reddedilir ve hangi haberlerin kullandığı söylenir. Bu, `PageResource::isReferenced` ve `PersonResource` korumasıyla aynı kalıptır, toplu sürümü de vardır.
  - Toplu uyarılarda tek kayıt için tekil, birden çok kayıt için çoğul cümle kurulur ("1 kurul silinemedi" / "3 kurul silinemedi"; mevcut metin kalıbına göre).

- [ ] **Step 1: Failing testleri yaz.**
  - `RichBodyTest`:
    - `hides alignment buttons`;
    - `every remaining toolbar button survives the sanitizer`: her düğmenin örnek çıktısı `RichText::clean`'den aynı etiketlerle çıkar;
    - `all rich editors use RichBody`: `app/Filament` altında `RichEditor::make(` yalnız `RichBody.php`'de geçer.
  - `ForceDeleteTest`:
    - `refuses to force delete a gallery used by a post`;
    - `bulk force delete keeps referenced galleries and names them`;
    - `board bulk warning uses singular and plural correctly`.
- [ ] **Step 2: Kırmızı olduklarını gör.** Run: `docker/wt.sh 11 ./vendor/bin/pest tests/Feature/Foundation/RichBodyTest.php tests/Feature/Content/ForceDeleteTest.php`
- [ ] **Step 3: Yaz.**
- [ ] **Step 4: Doğrula.** Run: `docker/wt.sh 11 composer check`. Expected: PASS.
- [ ] **Step 5: Commit + merge** (orkestratör). Commit mesajı: `feat: align rich editor toolbar with the sanitizer and guard gallery deletion`. Merge'den sonra `main`'de `docker compose exec -T app composer check`.

### Görev 13: Menü açıklama alanı ve footer menüsü (laravel-implementer; Görev 6 ve 11 ile paralel, worktree `f4/task-13`, `docker/wt.sh 13`)

Kaynak: `docs/tasarim/YONLER.md` "Seçim" madde 2 ve 3 (Efe kararı, 30.11.2026). Görev 7'den önce `main`'e girer.

**Files:**
- Create: `database/migrations/2026_12_07_130000_add_description_to_menu_items_table.php` (`description` `varchar(200)` null, `label`'dan sonra)
- Modify: `app/Models/MenuItem.php` (fillable; footer menüsü en fazla 2 seviye), `app/Support/MenuNode.php`, `app/Support/SiteMenu.php`, `app/Filament/Resources/MenuItems/Schemas/MenuItemForm.php` (ve gerekiyorsa tablo/görüntüleme şeması), `database/seeders/SiteStructureSeeder.php`
- Test: `tests/Feature/Content/MenuItemTest.php` ya da mevcut menü testleri (genişletilir), `tests/Feature/Preview/SiteMenuTest.php` (genişletilir), seeder testi
- Dokunma: `resources/**`, `routes/**`, `vite.config.js`, RichEditor kullanan form dosyaları (Görev 11).

**Interfaces:**
- Produces:
  - `MenuNode::$description` (`?string`, constructor'da `children`'dan önce). Boş dizge `null` olur.
  - `SiteMenu::tree()` açıklamayı her düğüme taşır. Footer ağacı iki seviyeli döner.
  - Panel: "Açıklama" alanı (`Textarea`, en fazla 200 karakter, yardım metni: "Mega menüde başlığın yanında görünür. Yalnız alt menüsü olan üst düzey öğelerde kullanılır.").
  - Footer menüsü 3. seviyeye inemez: `guardParent` footer için `Menü en fazla 2 seviye olabilir.` hatası verir (header 3 kalır).
  - Seeder:
    - Header "Hakkımızda" kök öğesi `description = 'Derneğimizin tarihçesi, değerleri, kurulları ve temsilcilikleri.'` ile oluşturulur. Header menüsü zaten varsa ve bu öğenin açıklaması `null` ise yalnız açıklama doldurulur; başka hiçbir şey değişmez.
    - Footer: kök "Hakkımızda" (`hakkimizda` sayfası) ve altında Hakkımızda'nın birinci seviye alt öğeleri (header'daki sırayla, aynı sayfalara bağlı); ardından kök "Logo ve Basın Kiti", "KVKK", "Çerez Politikası". Footer menüsü zaten kayıtlıysa yeniden kurulmaz (mevcut kural).

- [ ] **Step 1: Failing testleri yaz.**
  - `stores an optional description` ve `normalizes an empty description to null` (MenuNode üzerinden).
  - `limits the footer menu to two levels`: footer'da torun oluşturmak `ValidationException`; header'da 3. seviye hâlâ serbest.
  - `seeds the about description` ve `fills a missing about description without touching other fields` (mevcut header menüsüyle seeder tekrar çalıştırılınca yalnız `description` dolar).
  - `seeds the footer about column`: footer ağacında kök "Hakkımızda", altında "Biz Kimiz", …, "Tüzük ve Raporlar"; ardından üç düz kök öğe.
  - Panel: `MenuItemForm` "Açıklama" alanıyla kaydeder (mevcut panel test kalıbıyla).
- [ ] **Step 2: Kırmızı olduklarını gör.** Run: `docker/wt.sh 13 ./vendor/bin/pest tests/Feature/Preview/SiteMenuTest.php` (ve yeni testler)
- [ ] **Step 3: Yaz.**
- [ ] **Step 4: Doğrula.** Run: `docker/wt.sh 13 composer check`. Expected: PASS.
- [ ] **Step 5: Commit + merge** (orkestratör): `feat: add menu item descriptions and a two-level footer menu`. Merge'den sonra `main`'de `docker compose exec -T app composer check` ve `php artisan migrate`. Yerel veritabanında footer menüsü eski düz listeyle kayıtlı olduğu için orkestratör yerel footer öğelerini silip `php artisan db:seed --class=SiteStructureSeeder` çalıştırır (yalnız yerel veri; üretim F8'de boş veritabanıyla kurulur).

### Görev 12: Vitrin kontrolü, temizlik ve Faz 4 onayı (orkestratör + frontend-implementer)

**Files:**
- Delete (frontend-implementer): `resources/views/onizleme/yon-a/`, `resources/views/onizleme/yon-b/`, `resources/css/onizleme/`, `resources/js/components/preview-yon-a.js`, `resources/js/components/preview-yon-b.js`. `vite.config.js` girişlerinden ve `routes/onizleme.php`'den yön rotaları çıkarılır. `/_onizleme/bilesenler` ve `/_onizleme/cerceve/*` kalır; F5'te sayfalar da cerçeveyle kontrol edilir.
- Modify: `tests/Feature/Preview/*`: yön testleri silinir, `PreviewAccessTest` vitrin ve cerçeve için kalır.
- Create: `docs/tasarim/bilesenler/*.png`
- Modify: `docs/tasarim/README.md`, `docs/REVIZYON_TAKIP.md`

- [ ] **Step 1: Temizlik kontrolü.** Önizleme yönleri Görev 6'da silindi; yalnız kalıntı aranır. Run: `docker compose restart node && docker compose exec node npm run build && docker compose exec -T app composer check`. Expected: PASS, `grep -rn "onizleme/yon-" resources routes vite.config.js tests` boş.
- [ ] **Step 2: Beş genişlikte görsel kontrol (orkestratör).** `/_onizleme/bilesenler` 375, 768, 1024, 1366 ve 1920 px'te kontrol edilir (cerçeve sayfası). Her genişlikte:
  - yatay kaydırma yok;
  - header tek satır (≥ 1024) ya da çekmece (< 1024);
  - Destek Ol görünür;
  - konsolda hata yok.

  Görüntüler `docs/tasarim/bilesenler/vitrin-{genislik}-NN.png`.
- [ ] **Step 3: Bütün branch incelemesi.** `spec-reviewer`'a Faz 4'ün tamamı verilir (`git diff <faz4-başı>..main`). Ölçüt SPEC §5 ve bu planın Global Constraints bölümüdür. Bulgular düzeltilir ya da gerekçesiyle F7'ye yazılır.
- [ ] **Step 4: `docs/REVIZYON_TAKIP.md`'yi güncelle.**
  - Yalnız F4'e bağlı olup doğrulanan maddeler "Tamam" olur:
    - 1. Bölüm · Genel 1, 2, 3, 4;
    - 2. Bölüm · Genel tasarım 1;
    - 2. Bölüm · Ana sayfa 3;
    - 3. Bölüm · Kimlik ve görsel dil 1–6;
    - 3. Bölüm · Sayfa uzunluğu 2, 3.
  - F4 ile F5/F7'ye yayılan maddeler "Sürüyor (F4 bileşeni hazır)" olur:
    - 1. Bölüm · Genel 5, Üst menü 1–4, Hakkımızda 1, Ana sayfa 1, 3, 6, 8, Footer 1–2;
    - 2. Bölüm · Üst menü 1, 2, 4, Ana sayfa 4, Teknik 1, Görsel düzen 3;
    - 3. Bölüm · İç sayfalar 6.
  - Liste dışı işlerdeki "Zengin metin: hizalama" ve "Galeri kalıcı silinince" satırları Görev 11 commit'iyle "Tamam" olur.
  - Her satıra commit yazılır.
- [ ] **Step 5: Commit:** `docs: close phase 4 in the revision tracker`
- [ ] **Step 6: ⛔ Faz 4 onayı.** Efe'ye kısa Türkçe rapor ver: vitrin adresi `http://127.0.0.1:8090/_onizleme/bilesenler`, ekran görüntüleri, "X tamam" listesi ve F5'e kalanlar. Onay gelmeden F5 başlamaz (SPEC §8.4).

---

## F5 ve F7'ye bırakılanlar (bu fazda yapılmaz)

- Gerçek sayfa şablonları ve ana sayfa verisi (F5). Önizlemedeki `PreviewContent` ana sayfa denetleyicisine taşınabilir ya da yeniden yazılabilir; karar F5 planında verilir.
- schema.org BreadcrumbList, OG kartları, canonical (F7). `<x-breadcrumb>` bugün yalnız görünür yolu basar.
- CSP başlığının kendisi (F7). Alpine baştan `@alpinejs/csp` ile yazıldığı için F7'de `unsafe-eval` gerekmez.
- Menü ağacı önbelleği ve içerik değişince temizlenmesi (F7, tam sayfa önbellekle birlikte).
- Lighthouse ölçümü (F7).

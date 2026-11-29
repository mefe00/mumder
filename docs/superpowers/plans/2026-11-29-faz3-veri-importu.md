# Faz 3 — Veri İmportu ve Yönlendirme Haritası Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.
>
> **Bu projede akış (CLAUDE.md):** uygulayıcı `laravel-implementer`, inceleyen `spec-reviewer`. Orkestratör testleri kendisi de çalıştırır, commit'leri o atar, ardından `docs/REVIZYON_TAKIP.md`'yi günceller. Paralel çalışma, worktree, `docker/wt.sh N` ve "ortak dosyalar" kuralları Faz 2 planının "Yürütme düzeni" bölümündeki gibidir (`docs/superpowers/plans/2026-11-28-faz2-veritabani-panel.md`).

**Goal:** Eski sitenin veritabanını ve dosyalarını yeni şemaya aktaran, tekrar çalıştırılabilir `php artisan mumder:import` komutunu ve eski URL → yeni URL yönlendirme haritasını yazmak.

**Architecture:**
- Eski veritabanı ayrı bir salt okunur bağlantıdan (`legacy`) okunur. Eski sitenin dosyaları (`uploads/`, `image/`, statik `.html`) `--source` klasöründen okunur.
- Komut sıralı adımlardan (`Step`) oluşur. Her adım kaynağı okur, eşler, `ImportContext` üzerinden yazar ve `ImportReport`'a sayar.
- Tekrar çalıştırma `legacy_map` tablosuyla güvenli hâle gelir (eski tablo + eski anahtar → yeni kayıt). Daha önce aktarılmış bir kayıt bir daha yazılmaz.
- `--dry-run` yazma yollarının hiçbirini çağırmaz; aynı rapor "aktarılacak" diliyle üretilir.

**Tech Stack:** Laravel 13, Filament 5.12, Pest 4, MariaDB 10.11, spatie/laravel-medialibrary 11, PHP `ext-dom` (statik HTML için). **Yeni paket yok.**

**Spec:** `docs/SPEC.md` §7 (veri taşıma), §2 (hedef şema), §6 (eski URL'ler 301). Revizyon takibi: `docs/REVIZYON_TAKIP.md`. Faz 2'den gelen eşleme taslağı: Faz 2 planı "F3 için eski veri eşlemesi" (bu plan onu geçersiz kılar ve tamamlar).

## Global Constraints

- **Eski veriye dokunulmaz (SPEC §0):** `legacy` bağlantısında yalnız `SELECT` çalışır. Yerel kopya, eski Docker yığınından (`mumder-db-1`) `mysqldump --single-transaction` ile alınır. Eski konteynere başka hiçbir komut gönderilmez.
- **Döküm ve kişisel veri git'e girmez:** Dökümler `storage/legacy/` altında durur (gitignore). Rapor dosyaları `storage/app/private/import-reports/` altında durur (zaten gitignore). Test fikstürlerinde gerçek kişi verisi yoktur; uydurma isimler kullanılır.
- **İçerik düzeltmesi yapılmaz:** Yanlış isim ve unvan, yazım hatası, büyük harfli isim, olası mükerrer kayıt, olası aynı kişi: hiçbiri otomatik düzeltilmez ya da birleştirilmez. Hepsi raporda işaretlenir. Tek veritabanı izi `posts.possible_duplicate_of_id`'dir (SPEC §7: "silinmez, sadece işaretlenir").
- **Biçim dönüşümü düzeltme sayılmaz:** HTML temizliği, `div` → `p`, Türkçe slug üretimi, dönem metninin yıllara ayrılması ve il adının unvandan ayrılması eşlemedir. Ayrıştırılamayan değer olduğu gibi bırakılır ve raporlanır.
- **Sessiz atlama yoktur:**
  - Eski tablolardaki her kolon, aşağıdaki eşleme tablosunda "eşlenir" ya da "aktarılmaz + neden" olarak geçer.
  - Bu liste koddaki tek kaynaktır (`LegacySchema`). Listede olmayan bir tablo ya da kolon görülürse komut hiçbir şey yazmadan durur.
  - Eşlenmeyen bir kolonda değer doluysa kayıt aktarılır, değer raporda "eşlenmeyen değer" olarak çıkar.
- **Tekrar çalıştırma:**
  - `legacy_map`'te kaydı olan bir kaynak satırı tekrar yazılmaz. Panelde düzenlenmiş, çöpe atılmış ya da kalıcı silinmiş kayıt geri getirilmez, üzerine yazılmaz.
  - Kaynak satırı son aktarımdan beri değişmişse (`source_hash`) raporda "kaynakta değişmiş, güncellenmedi" olarak listelenir.
- **Kayıt başına işlem:** Her kaynak satırının modeli, medyası ve `legacy_map` kaydı tek bir DB transaction'ında yazılır. Bir satır hata verirse rapora "hata" olarak yazılır ve komut sonraki satıra geçer. En az bir hata varsa çıkış kodu `1` olur.
- **İşlem kaydı:** Aktarım sırasında satır satır activity log yazılmaz (`activity()->disableLogging()`). Gerçek çalıştırmanın sonunda tek bir özet kaydı yazılır: `description = 'Eski siteden içerik aktarıldı'`, `properties` = tablo başına sayılar. Dry-run hiçbir kayıt yazmaz.
- **Görseller:**
  - Kaynak dosya `addMedia($path)->preservingOriginal()` ile kopyalanır. Eski kaynağa dokunulmaz.
  - Göreli eski yol medya kaydının `custom_properties.legacy_path` alanına yazılır. "uploads/ aynı göreli yollarla taşınır" (SPEC §7) böyle karşılanır: eski adres bu alan üzerinden yeni medyaya 301'lenir (Görev 7).
  - Alt metin zorunludur: kişide isim, içerikte başlık kullanılır (en fazla 160 karakter).
- **Yol güvenliği:** Kaynaktan gelen dosya yolu `--source` kökünün dışına çıkamaz (`..`, mutlak yol, sembolik bağ). Uzak URL indirilmez.
- **Kod, tanımlayıcı ve commit mesajları İngilizce; rapor ve konsol çıktısı Türkçe.**
- **Saat dilimi** `Europe/Istanbul`. Eski `DATE` değeri o günün 00:00'ı olarak yazılır.

## Review Focus

1. **Editör düzenledikten sonra tekrar çalıştırma.** Aktarılmış bir haberin başlığı panelde değiştirilir, sonra komut yeniden çalışır. Başlık korunmalı ve kopya kayıt oluşmamalı. Haber çöpe atılmış ya da kalıcı silinmişse geri gelmemeli. Test: Görev 5 `ContentRerunTest`.
2. **Canlı dökümde beklenmeyen şema.** Canlı veritabanında yerel kopyada olmayan bir kolon (`uyeler.linkedin_url` gibi) ya da tablo olabilir. Komut ilk yazmadan önce durmalı ve eksik eşlemeyi adıyla söylemeli; `--dry-run` de aynı şekilde durmalı. Test: Görev 3 `LegacySchemaGuardTest`.
3. **Kötü ya da garip görsel yolları.** `../../.env`, `/etc/passwd`, `placehold.co` olmayan bir `https://` adresi ve diskte olmayan dosya: hiçbiri okunmamalı ya da indirilmemeli. Her biri "eksik görsel" listesine nedeniyle düşmeli. Test: Görev 3 `SourcePathTest`.
4. **Türkçe karakterli dosya yolları ve URL'ler.** `image/Kurumsal/İl-Temsilciligi/…` ve `kurucu-üyeler/…` dosyaları bulunmalı. `/image/Kurumsal/%C4%B0l-Temsilciligi/x.webp` isteği yeni medyaya 301 dönmeli. Test: Görev 4 `PeopleImportTest`, Görev 7 `LegacyFileRedirectTest`.
5. **Dry-run gerçekten yazmıyor mu?** Dolu bir kaynakla `--dry-run` çalışınca varsayılan bağlantıda hiçbir `insert/update/delete` sorgusu olmamalı, `public` diske dosya yazılmamalı, `legacy` bağlantısına yazma sorgusu gitmemeli. Rapor yine de tablo başına "aktarılacak" sayılarını vermeli. Test: Görev 3 `DryRunTest` (iskelet) ve Görev 8 `FullImportTest` (bütün adımlarla).

---

## Kaynak envanteri (yerel kopya, 2026-11-29 ölçümü)

| Kaynak | Kayıt / dosya | Not |
|---|---|---|
| `uyeler` | 147 | Hepsi `aktif = 1`. 47 görsel `placehold.co`, 18 görsel boş, 20 biyografi boş |
| `uyelik_gorev` | 147 | `yonetim-kurulu` 40 (1'i başkan), `denetim-kurulu` 6, `istisare` 1, `kurucu-uyeler` 7, `eski-baskanlar` 10, `rektorlerimiz` 10, `il-temsilciligi` 45, `ulke-temsilciligi` 10, `eski-mezunlarimiz` 18 |
| `icerikler` | 22 | 21 Haber, 1 Etkinlik. 2026-03-07 tarihli 4 iftar haberi mükerrer adayı |
| `admin_kullanicilar`, `admin_giris_denemeleri` | 0, 1 | Taşınmaz |
| Görsel yolları (DB'de) | 280 | 10 eksik: `image/Kurumsal/Rektorlerimiz/*.webp` (Revizyon 2. Bölüm · Çalışmayan öğeler 1) |
| `uploads/_originals/`, `uploads/uyeler/` | 4 + 2 | DB'de referansı yok (test yüklemeleri). Raporda yetim dosya olarak listelenir |
| Statik HTML | 19 sayfa | Görev 6 ve 7 tablolarında tek tek |

## Eşleme tablosu (eski tablo/alan → yeni tablo/alan)

Bu tablo `App\Import\Legacy\LegacySchema::COLUMNS`'un kaynağıdır. Görev 3 onu birebir koda geçirir. Her satır `mapped` ya da `ignored:<neden>` olarak yazılır.

### `uyeler` → `people` (her eski satır ayrı bir kişi; birleştirme yok)

| Eski alan | Yeni alan | Kural |
|---|---|---|
| `id` | `legacy_map.source_key` | `('uyeler', id) → Person` |
| `kaynak_dataset_id` | — (aktarılmaz) | Kategori ayrımında kullanılır: `yonetim-kurulu.presidentData` başkanı işaretler. Raporda kaynak etiketi olarak geçer |
| `kaynak_id` | — (aktarılmaz) | Eski JS kimliği. Raporda yalnız iz için yazılır |
| `ad_soyad` | `name` | Olduğu gibi. Büyük harfli isim ve olası aynı kişi raporda işaretlenir |
| `slug` | — (aktarılmaz) | `HasUniqueSlug` isimden yeniden üretir |
| `gorsel_yolu` | `photo` medyası, `photo_alt = name` | Yerel yol → dosya kopyalanır. `placehold.co` → aktarılmaz, kişi görselsiz gelir + "yer tutucu görsel vardı". Boş → görsel yok + "görsel yok". Dosya yok → "eksik dosya". Başka bir URL → "uzak görsel, indirilmedi" |
| `biyografi` | `bio` | `LegacyHtml::toRichText()`. Boş → `null` + "biyografi boş". Temizlikte metin kaybı olursa işaretlenir |
| `ulke` | `representatives.location_name` | Yalnız `ulke-temsilciligi`. Başka kategoride doluysa "eşlenmeyen değer" |
| `telefon` | `representatives.contact_phone` | Yalnız `ulke-temsilciligi`. Olduğu gibi; iki numara ayrılmaz |
| `eposta` | `representatives.contact_email` | Yalnız `ulke-temsilciligi`. Geçersiz e-posta → `null` + işaret |
| `twitter_url` | `x_url` | `SafeUrl::clean()`. Geçersiz → `null` + işaret |
| `instagram_url` | `instagram_url` | Aynı |
| `facebook_url` | `facebook_url` | Aynı |
| `aktif` | `deleted_at` | `0` → kişi çöpe atılmış (soft deleted) olarak yazılır |
| `created_at`, `updated_at` | — (aktarılmaz) | Eski kurulumun yazıldığı an, içerik tarihi değil |
| — | `title`, `linkedin_url` | Kaynakta yok → `null`. İstisna: kurucu üye unvanı "Kurucu Üye" dışındaysa `title`'a gider |
| — | `is_founder` | `kurucu-uyeler` görevinden gelir |

### `uyelik_gorev` → kategoriye göre

| Kategori | Hedef | Kural |
|---|---|---|
| `yonetim-kurulu` | `board_members` → board `yonetim-kurulu` | `unvan` → `role`; `sira_no` → `sort_order`. `presidentData` kaynaklıysa `is_chair = true` ve `sort_order = 0`. Dönem yok → `term_start`/`term_end` `null` |
| `denetim-kurulu` | `board_members` → `denetim-kurulu` | Aynı. `is_chair`: `unvan` "Denetim Kurulu Başkanı" ise |
| `istisare` | `board_members` → `istisare-kurulu` | Aynı. `is_chair`: `unvan` "İstişare Heyeti Başkanı" ise |
| `eski-baskanlar` | `board_members` → `yonetim-kurulu`, `is_chair = true`, `role = 'Başkan'` | `donem` ayrıştırılır (aşağıda). Kaynakta rol yok, "Başkan" varsayılanı raporda bir kez not edilir |
| `rektorlerimiz` | `board_members` → `rektorlerimiz`, `role = 'Rektör'` | `donem` ayrıştırılır. "Mehmet Emin Okur" önerisi raporda (Revizyon 2. Bölüm · İçerik 3). İsim değiştirilmez |
| `kurucu-uyeler` | `people.is_founder = true` | `unvan` "Kurucu Üye" ise başka yere yazılmaz; değilse `people.title`'a yazılır |
| `il-temsilciligi` | `representatives`, `scope = il` | `unvan` "`<İl>` İl Temsilcisi" kalıbındaysa `location_name = <İl>`. Değilse `location_name = unvan` + işaret. `sira_no` → `sort_order` |
| `ulke-temsilciligi` | `representatives`, `scope = ulke` | `uyeler.ulke/telefon/eposta` yukarıdaki gibi. `sira_no` → `sort_order` |
| `eski-mezunlarimiz` | `alumni` | `unvan` → `current_position`; `sira_no` → `sort_order`. `is_featured = true`: eski sayfa zaten seçilmiş mezunlar listesiydi. `faculty`, `department`, `graduation_year` kaynakta yok → `null` |
| Bilinmeyen kategori | — | Satır atlanır, neden: "bilinmeyen kategori: X" |

| Eski alan | Yeni alan | Kural |
|---|---|---|
| `id` | `legacy_map.source_key` | `('uyelik_gorev', id)`. Bir dönem metni iki satıra bölünürse ikinci satırın anahtarı `id#2` olur |
| `uye_id` | `person_id` | `legacy_map` üzerinden `('uyeler', uye_id) → Person`. Kişi yoksa satır atlanır |
| `kategori`, `unvan`, `donem`, `sira_no` | yukarıdaki tablo | — |
| `created_at`, `updated_at` | — (aktarılmaz) | Kurulum anı |

**Dönem ayrıştırma** (`TermParser::parse(?string $text): list<array{0: ?int, 1: ?int}>|null`):
- Metin `|` ile parçalara bölünür.
- Her parça `^\s*(\d{4})\s*[-–]\s*(\d{4}|Günümüz)\s*$` (büyük/küçük harf duyarsız) ya da `^\s*(\d{4})\s*$` kalıbına uymalıdır.
- "Günümüz" → `term_end = null`. Tek yıl → başlangıç ve bitiş aynı yıl.
- Bir parça bile uymazsa sonuç `null` olur: tek satır yazılır, yıllar boş kalır, rapora "dönem ayrıştırılamadı: <metin>" düşer.

### `icerikler` → `posts` / `events`

| Eski alan | `posts` (`tip = Haber`) | `events` (`tip = Etkinlik`) |
|---|---|---|
| `id` | `('icerikler', id) → Post`; galeri `('icerikler', "id:gallery") → Gallery` | `('icerikler', id) → Event` |
| `tip` | `type = haber`. Başlıkta "duyuru" geçiyorsa tür değiştirilmez, raporda "Duyuru olabilir" diye işaretlenir | — |
| `baslik` | `title` | `title` |
| `ozet_icerik` | `body` = `LegacyHtml::toRichText()`; `excerpt` = `LegacyHtml::plainText(body, 300)` | `body`; `summary` = aynı kural |
| `gorseller` (JSON dizi) | `[0]` → `cover`, `cover_alt = title`. Kalanlar → yeni bir `Gallery` (başlık, durum ve tarih haberle aynı) ve `gallery_items` (`alt = "<başlık> – <n>"`, `sort_order = n`); `posts.gallery_id` | `[0]` → `cover`. Kalan görseller aktarılmaz (events'te galeri yok), dosya dosya raporlanır |
| `baglanti` | `source_url` = `SafeUrl::clean()`; geçersiz → `null` + işaret | Eşlenmez. Doluysa "eşlenmeyen değer" |
| `yayin_tarihi` | `published_at` (00:00) | `starts_at` (00:00) + "saat girilmeli"; `ends_at`, `location` `null` + "konum yok" |
| `aktif` | `1` → `status = published`, `0` → `draft` | Aynı |
| `created_at`, `updated_at` | — (aktarılmaz) | — |
| — | `is_featured = false`, `featured_until = null`, SEO alanları boş (otomatik üretilir) | SEO boş |

**Mükerrer aday kuralı** (`DuplicateDetector`, yalnız yeni aktarılan haberlere uygulanır):
- Başlık belirteçlere ayrılır: Türkçe küçük harf, noktalama silinir, sayılar ve "mümder, ve, ile, bir" atılır, 3 harften kısa belirteçler atılır, her belirtecin ilk 5 harfi alınır.
- İki haber aday sayılır: yayın tarihleri arasında en fazla 7 gün varsa ve belirteç kümelerinin Jaccard benzerliği ≥ 0,5 ise.
- Bir aday kümesinde en erken tarihli (eşitlikte küçük eski `id`'li) haber asıl sayılır. Diğerlerinin `possible_duplicate_of_id`'si ona bağlanır.
- Etkinlik ile haber arasındaki adaylar yalnız raporlanır (ortak alan yok).
- Yerel kopyada beklenen sonuç: 16, 17, 18 → 15 (2026-03-07 iftar haberleri) ve 11 → 10 (aynı gün iki Vakıflar ziyareti). İkincisi muhtemelen yanlış alarmdır; karar editörün.

### Taşınmayan tablolar

| Eski tablo | Neden |
|---|---|
| `admin_kullanicilar` (bütün kolonlar) | Panel hesapları `mumder:create-admin` ve panelden yeniden açılır. Eski parola özetleri taşınmaz |
| `admin_giris_denemeleri` (bütün kolonlar) | Eski giriş kaydı. Kişisel veri (IP) taşınmaz |

### Dosyalar

| Kaynak | Hedef | Kural |
|---|---|---|
| DB'de referansı olan `uploads/**`, `image/**` | Medya kütüphanesi (`public` disk) | Yukarıdaki görsel kuralı |
| `uploads/_originals/**` | `storage/app/private/legacy-originals/<aynı göreli yol>` | Web kökünün dışına kopyalanır (SPEC §7). Medya değildir |
| Referansı olmayan diğer `uploads/**` | — | Kopyalanmaz. Raporda "yetim dosya" listesi |
| `image/Anlasmali-Kurumlar/*` | `partner_institutions.logo` | Görev 6 |
| `image/Projeler/*` | — | Aktarılmaz: stok görseller, istockphoto lisansı (Revizyon 2. Bölüm · Görsel 1, 3. Bölüm · İç sayfalar 4) |
| `image/Anasayfa/*`, `image/Burs/*` | — | Aktarılmaz: stok görseller ve ikonlar (Revizyon 1. Bölüm · Burs 1, 2. Bölüm · Burs 1) |
| `downloads/mumder-logo-seti.rar` | — | Aktarılmaz: `.rar` belge olarak kabul edilmez. ★ Logo seti .zip/PDF müşteriden (2. Bölüm · Üst menü 3) |

Statik HTML sayfalarının eşlemesi Görev 6'da, URL eşlemesi Görev 7'dedir.

---

## Görevler ve dalgalar

| Dalga | Görev | Bağımlılık | Migration aralığı |
|---|---|---|---|
| 0 | 1. Türkçe alan adları | — | — |
| 0 | 2. Temizleyicide kelime birleşmesi | — | — |
| 0 | 3. İmport altyapısı | — | `2026_12_06_030000` – `2026_12_06_035959` |
| 1 | 4. Kişiler, kurullar, temsilciler, mezunlar | 3 | — |
| 1 | 5. Haberler, etkinlikler, mükerrer adaylar | 2, 3 | — |
| 0 | 9. Projelere yayın durumu | — | `2026_12_06_090000` – `2026_12_06_095959` |
| 1 | 6. Statik HTML: anlaşmalı kurumlar, projeler, üç sayfa metni | 2, 3, 9 | — |
| 2 | 7. Yönlendirme haritası ve dosyalar | 4, 5, 6 | — |
| 3 | 8. Uçtan uca doğrulama ve yerel çalıştırma | hepsi | — |

- Bir dalgada en fazla 3 uygulayıcı aynı anda çalışır. Dalga 0'da önce 1, 3 ve 9 başlar; 1 bitince 2 başlar. Dalga 1'in üç görevi ayrı dosyalara dokunur.
- Görev numaraları sabit kaldı; Görev 9 onaydan sonra eklendi (karar 2).
- **Ortak dosyalar** (F3): `app/Import/Legacy/{ImportContext,ImportReport,LegacySchema,LegacyMap}.php`, `app/Console/Commands/ImportLegacy.php`, `composer.*`, `compose.yaml`, `config/database.php`, `lang/**`, `app/Models/Project.php`. Dalga 1–2 görevleri bunlara dokunmaz. Ek bir ihtiyaç doğarsa uygulayıcı raporuna "Entegrasyon ihtiyacı" başlığıyla yazar.

---

### Task 1: Türkçe alan adları (Faz 3'ün ilk küçük görevi)

**Kaynak:** REVIZYON_TAKIP · Liste dışı işler, "Doğrulama mesajlarında alan adları Türkçe" (Efe, panel notları 2026-11-29).

**Files:**
- Modify: `lang/tr/validation.php` (`attributes` dizisi)
- Test: `tests/Unit/ValidationAttributesTest.php`, mevcut `mumder:create-admin` testi (dosyayı `grep -rl create-admin tests` ile bul)
- Dokunulmaz: `app/Console/Commands/CreateAdmin.php`, diğer `lang/tr/*.php` dosyaları

- [ ] **Step 1: Failing test.** `ValidationAttributesTest` (uygulama dili `tr`):
  - `Validator::make(['password' => 'a', 'password_confirmation' => 'b'], ['password' => 'confirmed'])` ilk hatası `'Parola tekrarı eşleşmiyor.'`.
  - `['email' => 'x']`, kural `email` → `'E-posta adresi mutlaka geçerli bir e-posta adresi olmalıdır.'`
  - `['name' => '']`, kural `required` → `'Ad soyad mutlaka gereklidir.'`
  - `create-admin` testine bir senaryo eklenir: iki parola farklı girilince çıktıda `Parola tekrarı eşleşmiyor.` görünür ve kullanıcı oluşmaz.
- [ ] **Step 2:** `docker compose exec -T app php artisan test --filter=ValidationAttributes` → FAIL (`Password tekrarı…`).
- [ ] **Step 3: `attributes` dizisini doldur.** Değerler küçük harfle yazılır; `:Attribute` ilk harfi kendisi büyütür:

  | Anahtar | Değer |
  |---|---|
  | `name` | `ad soyad` |
  | `email` | `e-posta adresi` |
  | `password` | `parola` |
  | `password_confirmation` | `parola tekrarı` |
  | `current_password` | `mevcut parola` |
  | `phone` | `telefon` |
  | `message` | `mesaj` |
  | `subject` | `konu` |
  | `title` | `başlık` |
  | `slug` | `bağlantı adı` |
  | `url` | `bağlantı` |
- [ ] **Step 4:** Test PASS. `composer check` yeşil.
- [ ] **Step 5: Commit (orkestratör)** `fix: translate validation attribute names to Turkish`.

---

### Task 2: Temizleyicide blok öğeleri açılırken kelimeler birleşmesin

**Kaynak:** REVIZYON_TAKIP · Liste dışı işler, "Eski içerik aktarımı: blok öğeleri açılırken kelimeler birleşiyor" (Faz 2 son inceleme).

**Files:**
- Modify: `app/Support/RichText.php`
- Test: `tests/Unit/RichTextTest.php`

**Interfaces:**
- Produces: `RichText::clean()` imzası değişmez. Davranış değişir: izin listesinde olmayan blok öğesi açıldığında arkasında boşluk kalır.

- [ ] **Step 1: Failing tests** (`RichTextTest`'e eklenir):
  - `blok öğeleri kelimeleri birleştirmez`: `strip_tags(RichText::clean('<div>a</div><div>b</div>'))` `/a\s+b/` ile eşleşir.
  - Aynı kontrol `section`, `article`, `header`, `footer`, `aside`, `figure`, `figcaption`, `address`, `center`, `dt`, `dd`, `h5`, `h6` için dataset olarak yazılır.
  - `satır içi öğe boşluk eklemez`: `RichText::clean('<p>ab<span>cd</span>ef</p>')` === `'<p>abcdef</p>'`.
  - Mevcut `RichTextTest` senaryoları değişmeden geçer.
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** Temizlemeden önce bir ön geçiş yapılır: yukarıdaki blok öğelerinin kapanış etiketinden sonra bir boşluk eklenir (`</div>` → `</div> `). Liste `RichText` içinde `private const SEPARATED_BLOCKS` olarak tutulur.
- [ ] **Step 4:** PASS, `composer check` yeşil.
- [ ] **Step 5: Commit** `fix: keep words apart when unwrapping block elements`.

---

### Task 3: İmport altyapısı — bağlantı, eşleme defteri, şema bekçisi, rapor, komut iskeleti

**Files:**
- Create:
  - `database/migrations/2026_12_06_030000_create_legacy_map_table.php`
  - `app/Import/Legacy/LegacyMap.php` (model)
  - `app/Import/Legacy/LegacySchema.php`
  - `app/Import/Legacy/ImportContext.php`
  - `app/Import/Legacy/ImportReport.php`, `app/Import/Legacy/TableReport.php`
  - `app/Import/Legacy/LegacyHtml.php`, `app/Import/Legacy/LegacyText.php`
  - `app/Import/Legacy/Steps/Step.php` (interface)
  - Boş adımlar (her biri `run()` içinde hiçbir şey yapmaz): `Steps/PeopleStep.php`, `Steps/RolesStep.php`, `Steps/ContentStep.php`, `Steps/StaticHtmlStep.php`, `Steps/RedirectsStep.php`, `Steps/FilesStep.php`
  - `app/Console/Commands/ImportLegacy.php`
  - `docker/legacy-db.sh`
  - `tests/Fixtures/Legacy/LegacyDatabase.php`, `tests/Fixtures/Legacy/LegacySite.php`
  - Testler: `tests/Feature/Import/LegacySchemaGuardTest.php`, `SourcePathTest.php`, `DryRunTest.php`, `LegacyMapTest.php`, `tests/Unit/LegacyHtmlTest.php`
- Modify: `config/database.php` (`legacy` bağlantısı), `compose.yaml` (salt okunur kaynak klasörü), `.env.example`, `.gitignore` (`/storage/legacy/`), `docker/db/init.sql` (`mumder_legacy` için yalnız `SELECT` yetkisi)
- Dokunulmaz: `app/Models/**`, `app/Support/RichText.php`, `lang/**`

**Interfaces (Produces):**
- `legacy_map` tablosu: `id`, `source_table` string(40), `source_key` string(100), `target_type` string, `target_id` unsignedBigInteger, `source_hash` char(64), `imported_at` dateTime, timestamps. Unique `(source_table, source_key, target_type)`; index `(target_type, target_id)`.
- `LegacyMap::lookup(string $table, string $key, string $targetClass): LegacyMapLookup`. `LegacyMapLookup` üç durumdan birini taşır: `new` (kayıt yok), `exists` (hedef var, çöptekiler dahil; `->target`), `gone` (defterde var ama hedef kalıcı silinmiş). Ayrıca `->sourceChanged(string $hash): bool`.
- `LegacyMap::record(string $table, string $key, Model $target, string $hash): void`
- `LegacyMap::hashOf(array $row): string`: anahtarlar sıralanmış JSON'un sha256'sı.
- `LegacySchema::COLUMNS`: `array<string, array<string, string>>`, tablo → kolon → `'mapped'` ya da `'ignored:<neden>'`. Bu planın eşleme tablosuyla birebir aynıdır. `LegacySchema::assertMatches(Connection $legacy): list<string>`: eksik ya da fazla tablo/kolon mesajları döner; boş liste uygun demektir.
- `ImportContext`:
  - `public readonly bool $dryRun`, `public readonly ImportReport $report`
  - `legacy(): Connection`
  - `sourcePath(string $relative): ?string`: `--source` altında var olan normal bir dosyanın gerçek yolu. Kök dışı, mutlak yol, `..`, sembolik bağ ya da olmayan dosya → `null`.
  - `write(Closure $fn): mixed`: dry-run'da `$fn`'i çağırmaz ve `null` döner; değilse `DB::transaction($fn)`.
  - `checkImage(string $owner, ?string $legacyPath): ?string`: görsel kuralını uygular (boş → 'görsel yok', `placehold.co` → 'yer tutucu görsel vardı', başka URL → 'uzak görsel, indirilmedi', bulunamayan/güvensiz yol/izinsiz uzantı → 'eksik dosya'), bulguyu `missingImage()` ile yazar, bulunan dosya için `referenceFile()` çağırır, gerçek yolu ya da `null` döner. Hiçbir şey yazmaz; iki modda aynı çalışır. Adımlar onu `write()` **dışında** ve yalnız **yeni oluşacak** satırlar için çağırır.
  - `attachChecked(HasMedia&Model $model, string $collection, string $realPath, string $legacyPath, string $alt): Media`: yalnız `write()` **içinde** çağrılır; dosyayı `preservingOriginal()` ile kopyalar, `legacy_path` ve alt metni yazar, raporlamaz. (Görev 3 düzeltme turu 1 kararı: eski `attachImage()` iki moda bölünmüştü, dry-run ile gerçek çalıştırmanın aynı bulguyu vermesi için ayrıldı.)
  - `referenceFile(string $relative): void`, `referencedFiles(): list<string>`
  - `resolve(string $table, string $key, string $targetClass): Model|true|null`: defterdeki hedef modeli döner. Kayıt bu çalıştırmada `TableReport::imported()` ile sayılmış ama dry-run yüzünden yazılmamışsa `true` döner. İkisi de değilse `null`. Bağımlı adımlar (görev → kişi) bu yöntemi kullanır; böylece dry-run sayıları gerçek çalıştırmayla aynı çıkar.
- `ImportReport`:
  - `table(string $name): TableReport`
  - `missingImage(string $owner, string $path, string $reason)`
  - `flag(string $owner, string $message, ?string $revisionRef = null)`
  - `unmappedValue(string $owner, string $column, string $value)`
  - `note(string $section, string $line)`
  - `toMarkdown(): string`, `consoleRows(): list<array>`
- `TableReport`: `source(int $n)`, `imported(string $key)` (dry-run'da "aktarılacak" olarak sayılır), `alreadyImported(string $key, bool $sourceChanged)`, `skipped(string $key, string $reason)`, `failed(string $key, string $message)`.
- `Step` interface: `public function name(): string; public function run(ImportContext $ctx): void;`
- `LegacyHtml::toRichText(?string $html): ?string`: boşsa `null`. Önce `&nbsp;` normalleşir, içinde blok öğe olmayan `div` → `p`, `h5`/`h6` → `h4`. Sonra `RichText::clean()`.
- `LegacyHtml::plainText(?string $html, int $limit): ?string`: etiketsiz metin, boşluklar tekleşir, kelime sınırında `…` ile kesilir, toplam ≤ `$limit`.
- `LegacyHtml::textLost(?string $before, ?string $after): bool`: iki tarafın boşluk-normal düz metni farklıysa `true`.
- `LegacyText::lower(string $s): string`: Türkçe küçük harf (`I` → `ı`, `İ` → `i`).
- `LegacyText::isAllCaps(string $s): bool`.
- `LegacyText::personKey(string $name): string`: Türkçe küçük harf, `prof. dr.`, `doç. dr.`, `dr.`, `av.` önekleri ve noktalama atılmış, boşlukları tekleşmiş isim.
- Komut: `mumder:import {--dry-run : Veritabanına yazmadan ne aktarılacağını raporlar} {--source=/legacy-site : Eski sitenin kök klasörü (uploads/, image/, .html)}`.
  - Sıra: önkontroller → `PeopleStep` → `RolesStep` → `ContentStep` → `StaticHtmlStep` → `RedirectsStep` → `FilesStep` → rapor.
  - Önkontroller:
    - `legacy` bağlantısı açılır.
    - `LegacySchema::assertMatches()` boş döner.
    - `boards` tablosunda `yonetim-kurulu`, `denetim-kurulu`, `istisare-kurulu`, `rektorlerimiz` slug'ları vardır. Yoksa mesaj: "Önce php artisan db:seed çalıştırın."
    - `--source` klasörü vardır.
    - Biri tutmazsa hiçbir adım çalışmaz, çıkış kodu `1` olur.
  - Rapor `storage/app/private/import-reports/YYYYMMDD-HHMMSS[-dry-run].md` dosyasına yazılır. Konsolda tablo başına satır basılır: Kaynak · Aktarılan (dry-run'da "Aktarılacak") · Zaten aktarılmış · Atlanan · Hata. Ardından eksik görsel ve işaret sayıları ile rapor yolu gelir.
  - Activity log kuralı Global Constraints'teki gibidir.
- `config/database.php` `legacy` bağlantısı: driver `env('LEGACY_DB_DRIVER', 'mariadb')`. Host, port, kullanıcı ve parola `LEGACY_DB_*`'dan okunur; boşsa `DB_*` kullanılır. Veritabanı varsayılanı `mumder_legacy`, charset `utf8mb4`, collation `utf8mb4_unicode_ci`.
- `compose.yaml` → `app` servisine `- ${LEGACY_SITE_PATH:-./storage/legacy/site}:/legacy-site:ro` eklenir. `.env.example`'a `LEGACY_SITE_PATH=` ve `LEGACY_DB_*` açıklamalı eklenir.
- `docker/legacy-db.sh load <dump.sql>`:
  - `db` konteynerinde root ile `mumder_legacy`'yi siler, yeniden oluşturur ve dökümü yükler.
  - `mumder` kullanıcısına yalnız `SELECT` verir.
  - `docker/legacy-db.sh dump-local`: eski yığından (`mumder-db-1`) `mysqldump --single-transaction` ile `storage/legacy/dumps/local-YYYYMMDD.sql` üretir. Bunun dışında eski konteynere komut göndermez.
- Test fikstürü `LegacyDatabase`:
  - `fresh()`: `legacy` bağlantısını `sqlite :memory:` olarak yeniden kurar (`DB::purge`) ve eski 5 tabloyu eski kolonlarıyla oluşturur.
  - `person(array $overrides = []): int`, `role(int $personId, string $kategori, array $overrides = []): int`, `content(array $overrides = []): int`.
  - `LegacySite::make(array $files): string`: geçici bir kaynak kökü kurar; `.webp` dosyalarını GD ile 2×2 piksel üretir. `::path()` döner.

- [ ] **Step 1: Failing tests.**
  - `LegacySchemaGuardTest`:
    - Fikstür şeması → `assertMatches()` boş.
    - `uyeler`'e `linkedin_url` eklenince mesaj `uyeler.linkedin_url` içerir.
    - Bilinmeyen bir tablo eklenince mesaj tablo adını içerir.
    - Bu durumda `mumder:import` ve `mumder:import --dry-run` çıkış kodu `1` verir; çıktı kolon adını içerir; `legacy_map` boş kalır.
    - Ayrıca `LegacySchema::COLUMNS`'taki her `ignored:` değerinde neden metni boş değildir.
  - `SourcePathTest`:
    - `sourcePath('../../.env')`, `'/etc/passwd'` ve kökün dışına işaret eden sembolik bağ için `null`.
    - `image/Kurumsal/İl-Temsilciligi/a.webp` için gerçek yol.
    - `checkImage()`: `https://placehold.co/…` → `null` + `missingImage(reason: 'yer tutucu görsel vardı')`; `https://example.com/x.webp` → `null` + `'uzak görsel, indirilmedi'`; olmayan dosya → `'eksik dosya'`.
  - `DryRunTest`: Ad hoc bir test adımı `checkImage()`'ı `write()` dışında çağırır, `write()` içinde bir `Person` oluşturup `attachChecked()` çağırır. Aynı adım dry-run ve gerçek çalıştırmada aynı eksik görsel listesini ve aynı sayıları verir (parite testi). `--dry-run` ile:
    - Varsayılan bağlantıda `insert|update|delete` sorgusu sayısı 0 (`DB::listen`).
    - `Storage::disk('public')` boş.
    - `legacy` bağlantısında yazma sorgusu yok.
    - Rapor dosyasının adı `-dry-run.md` ile biter.
    - Konsolda "Aktarılacak" sütunu görünür.
  - `LegacyMapTest`:
    - `record` ardından `lookup` → `exists`.
    - Hedef çöpteyken → `exists`.
    - Hedef `forceDelete` edilince → `gone`.
    - `sourceChanged()` hash farkında `true`.
    - Aynı üçlü iki kez `record` edilirse kayıt sayısı 1 kalır.
  - `LegacyHtmlTest`:
    - `<div>a</div><div>b</div>` → `<p>a</p><p>b</p>`.
    - `<h5>x</h5>` → `<h4>x</h4>`.
    - `<div><p>a</p></div>` içindeki `p` korunur.
    - `plainText(str_repeat('kelime ', 100), 300)` uzunluğu ≤ 300 ve `…` ile biter.
    - `textLost('<p>a <script>x</script></p>', RichText::clean(...))` → `true`.
- [ ] **Step 2:** `docker compose exec -T app php artisan test --filter='LegacySchemaGuard|SourcePath|DryRun|LegacyMap|LegacyHtml'` → FAIL.
- [ ] **Step 3:** Interfaces bloğundaki sınıfları, migration'ı, komutu, config ve Docker değişikliklerini yaz.
- [ ] **Step 4:** Testler PASS. `composer check` yeşil. `migrate:rollback` temiz.
- [ ] **Step 5: Elle doğrulama (orkestratör).**
  - `docker/legacy-db.sh dump-local` çalıştırılır, ardından `docker/legacy-db.sh load storage/legacy/dumps/local-*.sql`.
  - `.env`'e `LEGACY_SITE_PATH=../MÜMDER_17.02.2026/M-MDER_Web` yazılır. `docker compose up -d app` çalıştırılır.
  - `php artisan mumder:import --dry-run` çıkış kodu `0` verir; boş adımlarla bütün sayılar 0'dır.
  - `mumder` kullanıcısıyla `mumder_legacy`'ye `INSERT` denenince yetki hatası alınır.
- [ ] **Step 6: Commit** `feat: add legacy import infrastructure`.

---

### Task 4: Kişiler, kurullar, temsilciler, mezunlar

**Files:**
- Modify: `app/Import/Legacy/Steps/PeopleStep.php`, `app/Import/Legacy/Steps/RolesStep.php`
- Create: `app/Import/Legacy/TermParser.php`, `app/Import/Legacy/KnownIssues/PeopleIssues.php`
- Test: `tests/Feature/Import/PeopleImportTest.php`, `tests/Feature/Import/RolesImportTest.php`, `tests/Unit/TermParserTest.php`
- Dokunulmaz: Görev 3'ün ortak dosyaları, `app/Models/**`

**Interfaces:**
- Consumes: Görev 3'teki `ImportContext`, `LegacyMap`, `ImportReport`, `LegacyHtml`, `LegacyText`.
- Produces: `('uyeler', id) → Person` ve `('uyelik_gorev', id[#n]) → BoardMember|Representative|Alumnus` defter kayıtları. Kurucu üye görevi ayrı bir satır üretmez; defterde `('uyelik_gorev', id) → Person` olarak tutulur (yeniden çalıştırmada `is_founder` tekrar yazılmasın diye). `TermParser::parse()` imzası eşleme tablosundaki gibidir.
- `PeopleIssues::RULES`: `list<array{match: Closure(object $row): bool, message: string, ref: string}>`. Başlangıç içeriği:
  - Rektör kategorisinde `personKey` "emin okur" olan kayıt → "Doğru ad 'Mehmet Emin Okur' olabilir; editör kontrol etmeli." (2. Bölüm · İçerik 3)
  - `yonetim-kurulu` kategorisindeki her kayıt → raporun "Yönetim Kurulu gözden geçirme listesi" bölümüne isim ve rolle yazılır (2. Bölüm · İçerik 1)

- [ ] **Step 1: Failing tests.**
  - `TermParserTest` (dataset):
    - `'1994-1996 | 1999-2003'` → `[[1994,1996],[1999,2003]]`
    - `'2025 - Günümüz'` → `[[2025,null]]`
    - `'2003'` → `[[2003,2003]]`
    - `'1996–1997'` (uzun tire) → `[[1996,1997]]`
    - `'Kurucu dönem'` → `null`
    - `null` → `null`
  - `PeopleImportTest`:
    - 3 kişilik fikstür: biri `image/Kurumsal/İl-Temsilciligi/a.webp` var, biri `placehold.co`, biri boş görsel ve boş biyografi.
    - 3 `Person` oluşur. İlkinin `photo` medyası var; `custom_properties.legacy_path` `image/Kurumsal/İl-Temsilciligi/a.webp`; `photo_alt` isimdir.
    - `placehold.co` kişisinin `photo` medyası yoktur. Rapor "yer tutucu görsel vardı", "görsel yok" ve "biyografi boş" içerir.
    - `aktif = 0` kişi çöpte oluşur.
    - `twitter_url = 'javascript:alert(1)'` → `x_url` `null` ve rapor işareti.
    - `ad_soyad = 'ADEM DOĞAN'` → isim olduğu gibi yazılır; rapor "büyük harfli isim" içerir.
    - Aynı `personKey`'e sahip iki kayıt ("Hasan GÜNEŞ" ve "HASAN GÜNEŞ") → iki ayrı `Person`; rapor "olası aynı kişi" içerir.
    - Bir non-ülke satırında `telefon` doluysa → rapor `unmappedValue('…', 'telefon', …)`.
    - İkinci çalıştırma: `Person::withTrashed()->count()` değişmez; `TableReport` "zaten aktarılmış 3".
  - `RolesImportTest`:
    - `yonetim-kurulu.presidentData` → `is_chair = true`, `sort_order = 0`.
    - `'Burs ve Muhasebe Birim Başkanı'` → `is_chair = false`.
    - `eski-baskanlar` `'1994-1996 | 1999-2003'` → aynı kişiye iki `board_members` satırı, `role = 'Başkan'`, `is_chair = true`.
    - `rektorlerimiz` `'2025 - Günümüz'` → `term_end = null`; "Prof. Dr. Emin Okur" isimli kayıt için rapor "Mehmet Emin Okur" önerisini içerir, isim değişmez.
    - `il-temsilciligi` `'Balıkesir İl Temsilcisi'` → `location_name = 'Balıkesir'`; `'Genel Koordinatör'` → `location_name = 'Genel Koordinatör'` + işaret.
    - `ulke-temsilciligi` → `scope = ulke`, `location_name = 'PAKİSTAN'`, telefon olduğu gibi; geçersiz e-posta → `null` + işaret.
    - `kurucu-uyeler` → `people.is_founder = true`, `title` boş; unvanı farklı olan kurucu → `title` dolu.
    - `eski-mezunlarimiz` → `alumni.current_position`, `is_featured = true`.
    - Bilinmeyen kategori → atlanan, neden metniyle.
    - Kişisi aktarılmamış görev → atlanan.
    - Board seed'i yoksa komut önkontrolde durur (Görev 3 davranışı burada bir kez daha sınanır).
    - `--dry-run` ile görevler "kişi aktarılmamış" diye atlanmaz. "Aktarılacak" sayısı gerçek çalıştırmanın "aktarılan" sayısına eşittir (`ImportContext::resolve()`).
    - İkinci çalıştırmada satır sayıları değişmez.
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** `PeopleStep`, `RolesStep`, `TermParser` ve `PeopleIssues` yazılır. Kural ayrıntıları eşleme tablosundadır.
- [ ] **Step 4:** PASS, `composer check` yeşil.
- [ ] **Step 5: Commit** `feat: import people, boards, representatives and alumni`.

---

### Task 5: Haberler, etkinlikler, galeriler, mükerrer adaylar

**Files:**
- Modify: `app/Import/Legacy/Steps/ContentStep.php`
- Create: `app/Import/Legacy/DuplicateDetector.php`, `app/Import/Legacy/KnownIssues/ContentIssues.php`
- Test: `tests/Feature/Import/ContentImportTest.php`, `tests/Feature/Import/ContentRerunTest.php`, `tests/Unit/DuplicateDetectorTest.php`
- Dokunulmaz: ortak dosyalar, `app/Models/**`

**Interfaces:**
- Consumes: Görev 3. Görev 2'nin `RichText` davranışı (`LegacyHtml` üzerinden).
- Produces: `('icerikler', id) → Post|Event`, `('icerikler', "id:gallery") → Gallery`.
- `DuplicateDetector::tokens(string $title): list<string>`
- `DuplicateDetector::clusters(list<array{key: string, title: string, date: CarbonImmutable}> $items): array<string, string>`: kopya anahtarı → asıl anahtar.
- `ContentIssues::RULES`, `PeopleIssues` ile aynı biçimde:
  - Metinde `/\bOlağın\b/u` → "Yazım: 'Olağan' olmalı" (2. Bölüm · İçerik 5)
  - Başlıkta "Türk Hava Yolları" → "Görsel ile metin çelişiyor; editör hangisinin doğru olduğuna karar vermeli" (2. Bölüm · İçerik 7)
  - Başlık ya da metinde büyük harfle yazılmamış "Mümder/Mumder" → "Yazım: MÜMDER" (2. Bölüm · Burs 2)
  - Başlıkta "duyuru" → "Tür Duyuru olabilir"

- [ ] **Step 1: Failing tests.**
  - `DuplicateDetectorTest`:
    - `tokens('MÜMDER 30. YIL İFTARI')` === `['yıl', 'iftar']`.
    - Aynı gün `'30. YIL İFTARI'` (k15), `'30. YIL İFTARI'` (k16), `'MÜMDER 30. YIL İFTARI'` (k17), `'2026 İFTAR'` (k18) → `['k16' => 'k15', 'k17' => 'k15', 'k18' => 'k15']`.
    - `'MÜMDER 30. Yılında Bursiyer ve Mezunlarıyla Aynı Sofrada!'` 3 gün önce → kümede değil.
    - Aynı başlık 8 gün arayla → kümede değil.
  - `ContentImportTest`:
    - Haber + 3 görsel → `Post` (`type = haber`, `status = published`, `published_at` o günün 00:00'ı İstanbul saatiyle), `cover` medyası, 2 öğeli yayımlanmış `Gallery` ve `posts.gallery_id`.
    - `excerpt` ≤ 300 karakter.
    - `body` içinde `<script>` yok.
    - `baglanti = '#'` ya da `javascript:` → `source_url = null` + işaret; geçerli `https://` korunur.
    - `aktif = 0` → `status = draft`.
    - Etkinlik + 2 görsel → `Event`, `starts_at` 00:00; rapor "saat girilmeli", "konum yok" ve aktarılmayan ikinci görseli içerir. `baglanti` doluysa `unmappedValue`.
    - Mükerrer fikstürde `possible_duplicate_of_id` bağlanır; rapor kümeyi listeler.
    - "Olağın" geçen metin aynen kalır, rapor işaretler.
    - Temizlikte metin kaybeden kayıt raporda işaretlenir.
    - Bilinmeyen `tip` → atlanan.
    - `gorseller` geçersiz JSON → kayıt aktarılır, görsel yok, rapor işaretler.
  - `ContentRerunTest`:
    - İlk aktarımdan sonra haber başlığı panel yoluyla (`$post->update`) değiştirilir. Tekrar çalıştırınca başlık korunur, `Post::withTrashed()->count()` değişmez, rapor "zaten aktarılmış".
    - Kaynakta `baslik` değiştirilince rapor "kaynakta değişmiş, güncellenmedi".
    - Haber çöpe atılınca tekrar çalıştırmada çöpte kalır.
    - `forceDelete` edilince yeniden oluşmaz; rapor "panelden silinmiş, yeniden oluşturulmadı".
    - Editörün `possible_duplicate_of_id`'yi boşalttığı haber tekrar çalıştırmada yeniden işaretlenmez.
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** `ContentStep`, `DuplicateDetector` ve `ContentIssues` yazılır. Mükerrer tespiti, adımın sonunda bu çalıştırmada yeni oluşan haberler üzerinde çalışır. Karşılaştırmaya önceden aktarılmış haberler de girer, ama onların alanı değiştirilmez.
- [ ] **Step 4:** PASS, `composer check` yeşil.
- [ ] **Step 5: Commit** `feat: import news and events with duplicate flags`.

---

### Task 6: Statik HTML — anlaşmalı kurumlar, projeler, üç sayfa metni

**Kapsam kararı** (Efe onayı, bkz. "Alınan kararlar" 1–2): Veritabanında olmayan ama eski sitede yazılı duran içerik, elle yeniden yazılmasın diye aktarılır. Yalnız aşağıdaki kaynaklar okunur. Seçici bulunamazsa o kaynak "kaynak bulunamadı" ile atlanır, komut durmaz.

| Kaynak | Seçici | Hedef | Kural |
|---|---|---|---|
| `kurum.html` | her `.card` | `partner_institutions` | `.card-title` → `name`; `.card-subtitle` → `category`; `.discount-badge` + `.card-details` → `benefit` (`"%25 İndirim. İstanbul genelinde…"`); `img@src` → `logo` medyası, `logo_alt = name`; sıra → `sort_order`; `url`, `valid_until` `null`. Anahtar: `('html', 'kurum.html#<n>')` |
| `Projeler.html` | her `.project-card` | `projects`, **taslak** (`status = draft`, Görev 9) | `.project-title` → `name`; `.project-slogan` (tırnaksız) → `summary`; `.project-description` → `body` (`<p>…</p>`); `progress = yuruyor`; sıra → `sort_order`. Görsel aktarılmaz (stok). `.project-tag`, `.project-meta`, "Destek Ol" butonu ve taahhüt bölümü aktarılmaz, raporda listelenir. Her proje "İngilizce ad; Türkçe ad ve güncel durum ★ müşteriden. Girilince yayımlayın" ile işaretlenir (3. Bölüm · İç sayfalar 4) |
| `tarihcemiz.html` | `.tarihce-container` iç HTML'i | `pages` slug `tarihcemiz` → `body` | Yalnız sayfa gövdesi boşsa ya da seeder yer tutucusuysa (`SiteStructureSeeder::PLACEHOLDER`). Değilse "sayfa düzenlenmiş, dokunulmadı". "Orbitron" gibi stil bilgisi temizlikte gider. Raporda: "Yeni metin bekleniyor (revizyon listesi)" (★ SPEC §9) |
| `degerlerimiz.html` | her `.value-card` | `pages` slug `degerlerimiz` → `body` | Her kart `<h3>başlık</h3><p>metin</p>` olur. Yer tutucu kuralı aynı |
| `baskanmesaj.html` | `.message-text` iç HTML'i | `pages` slug `baskandan-mesaj` → `body` | Yer tutucu kuralı aynı. Raporda: "Yeni metin bekleniyor (revizyon listesi)" (★ SPEC §9), "Kamu yararı yılı 2018 → 2019 kontrol edilmeli" (2. Bölüm · İçerik 6), "çift isim, fazla tırnak" (2. Bölüm · Görsel 2). Metin değiştirilmez. Başkan fotoğrafı aktarılmaz (★ yeni fotoğraf) |

Aktarılmayan statik sayfalar (raporun "Eşlenmeyen kaynak" bölümüne sabit olarak yazılır):

| Dosya | Neden |
|---|---|
| `index.html` | Sayılar, "Neler Sunuyoruz" ve başkan alıntısı ★ müşteriden ya da revize edilecek (1. Bölüm · Ana sayfa 2, 4, 6) |
| `burs.html` | Burs süreci metinleri ★ müşteriden (3. Bölüm · İç sayfalar 1). Taahhüt formu F5/F6'da |
| `iletisim.html` | İletişim bilgileri panel ayarlarına ★ müşteriden (tam adres) girilir |
| `kurumsal-kimlik.html` | "Logo ve Basın Kiti" belgeleri ★ müşteriden |
| `mediacenter.html` | Veritabanından beslenir (`icerikler`) |
| `yonetim-kurulu.html`, `denetim-kurulu.html`, `istisare.html`, `kurucu-uyeler.html`, `eski-baskanlar.html`, `il-temsilciligi.html`, `country.html`, `rektorlerimiz.html`, `eski-mezunlarimiz.html` | Veritabanından beslenir (`uyeler`, `uyelik_gorev`) |
| `navbar.html`, `footer.html` | Menü F2 seeder'ında kuruldu |

**Files:**
- Modify: `app/Import/Legacy/Steps/StaticHtmlStep.php`, `database/seeders/SiteStructureSeeder.php` (yalnız `PLACEHOLDER`'ı `public const` yapmak için)
- Create: `app/Import/Legacy/HtmlSource.php` (`DOMDocument` + `DOMXPath` sarmalayıcı: `fromFile(string $path): ?self`, `all(string $cssClass): list<DOMElement>`, `first(DOMElement|null $in, string $cssClass): ?DOMElement`, `innerHtml(DOMElement): string`, `text(DOMElement): string`)
- Test: `tests/Feature/Import/StaticHtmlImportTest.php` (fikstür HTML'ler `LegacySite::make()` ile, gerçek sayfaların kısaltılmış yapısında)
- Dokunulmaz: ortak dosyalar, `app/Models/**`

**Interfaces:**
- Consumes: Görev 3.
- Produces: `('html', '<dosya>[#n]') → PartnerInstitution|Project|Page` defter kayıtları.
- Bu adım yeni sayfa **oluşturmaz**; yalnız var olan üç sayfanın gövdesini doldurur. Ayrılmış kök slug kuralı (Faz 2 `PageForm::RESERVED_ROOT_SLUGS`) bu yüzden aktarımda ihlal edilemez.

- [ ] **Step 1: Failing tests** (`StaticHtmlImportTest`):
  - 2 kartlı `kurum.html` → 2 kurum; `benefit` rozet ve metni içerir; logo medyası ve `logo_alt` var.
  - 2 kartlı `Projeler.html` → 2 proje, ikisi de `status = draft`, çöpte değil, `Project::published()` boş; `cover` medyası yok; rapor "Türkçe ad ★" içerir.
  - Gövdesi yer tutucu olan `tarihcemiz` sayfası dolar; rapor "Yeni metin bekleniyor (revizyon listesi)" içerir. `baskandan-mesaj` için de aynı işaret.
  - Gövdesi önceden düzenlenmiş `degerlerimiz` sayfasına dokunulmaz; rapor "sayfa düzenlenmiş, dokunulmadı".
  - `baskanmesaj.html`'de "2018" geçiyorsa rapor kamu yararı işaretini içerir.
  - Dosya yoksa → atlanan, "kaynak bulunamadı".
  - Sayfa (slug) yoksa → atlanan; yeni `Page` oluşmaz.
  - İkinci çalıştırmada kurum ve proje sayısı değişmez; sayfa gövdesine yeniden yazılmaz.
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** `HtmlSource` ve `StaticHtmlStep` yazılır. Gövde HTML'i `LegacyHtml::toRichText()`'ten geçer.
- [ ] **Step 4:** PASS, `composer check` yeşil.
- [ ] **Step 5: Commit** `feat: import partner institutions, projects and page texts from static pages`.

---

### Task 7: Yönlendirme haritası, eski dosya adresleri, orijinaller ve yetim dosyalar

**Files:**
- Modify: `app/Import/Legacy/Steps/RedirectsStep.php`, `app/Import/Legacy/Steps/FilesStep.php`, `app/Http/Controllers/RedirectFallbackController.php`
- Create: `app/Import/Legacy/LegacyUrls.php` (eşleme listesi)
- Test: `tests/Feature/Import/RedirectsImportTest.php`, `tests/Feature/Import/LegacyFileRedirectTest.php`, `tests/Feature/Import/FilesStepTest.php`; mevcut yönlendirme testleri değişmeden geçer
- Dokunulmaz: `app/Models/Redirect.php`, ortak dosyalar

**Eski URL → yeni URL** (`LegacyUrls::PAGES`). Hedef `page:<slug>` ise `Page::path()` ile çözülür; `/` ile başlıyorsa olduğu gibi yazılır. Kod `301`.

| Eski yol | Hedef |
|---|---|
| `/index.html` | `/` |
| `/tarihcemiz.html` | `page:tarihcemiz` (`/hakkimizda/tarihcemiz`) |
| `/degerlerimiz.html` | `page:degerlerimiz` |
| `/baskanmesaj.html` | `page:baskandan-mesaj` |
| `/yonetim-kurulu.html` | `page:yonetim-kurulu` |
| `/denetim-kurulu.html` | `page:denetim-kurulu` |
| `/istisare.html` | `page:istisare-kurulu` |
| `/kurucu-uyeler.html`, `/eski-baskanlar.html` | `page:kurucularimiz-ve-onceki-donem-baskanlarimiz` |
| `/il-temsilciligi.html` | `page:il-temsilcilikleri` |
| `/country.html` | `page:ulke-temsilcilikleri` |
| `/rektorlerimiz.html` | `page:marmara-universitesi-ve-mumder` |
| `/kurumsal-kimlik.html`, `/downloads/mumder-logo-seti.rar` | `page:logo-ve-basin-kiti` |
| `/burs.html` | `page:burs` |
| `/iletisim.html` | `page:iletisim` |
| `/eski-mezunlarimiz.html` | `/mezunlar/degerli-mezunlarimiz` |
| `/kurum.html` | `/mezunlar/anlasmali-kurumlar` |
| `/Projeler.html` | `/faaliyetler/projeler` |
| `/mediacenter.html` | `/medya/haberler` |
| `/navbar.html`, `/footer.html` | `/` |

Yönlendirilmeyenler (raporda sabit liste): `/admin/**` (eski panel; yeni panel `/panel`, adresi duyurulmaz), `/sayfa.php`, `/js/**`, `/lib/**`, `/config/**`. Eski haberlerin kendi adresi yoktu (`mediacenter.html` içinde açılır pencere), bu yüzden tek tek haber yönlendirmesi yoktur.

**Kurallar:**
- `RedirectsStep`:
  - Her satır için `from_path` yoksa `Redirect` oluşturur.
  - Aynı `from_path` farklı bir hedefle zaten varsa dokunmaz ve "panelde farklı hedef var: X" diye raporlar.
  - Sayfa bulunamazsa satırı atlar.
  - Defter anahtarı `('redirects', from_path)`.
  - `Redirect` modelinin kendi doğrulaması (zincir yasağı) aynen geçerlidir. Hata, rapora satır hatası olarak düşer.
- `RedirectFallbackController`:
  - `redirects` tablosunda eşleşme yoksa ve yol `/uploads/` ya da `/image/` ile başlıyorsa, `legacy_path`'i bu yola (baştaki `/` olmadan, `rawurldecode` edilmiş) eşit olan ilk medya aranır.
  - Bulunursa `301` ile `$media->getUrl()`'e gider. `hits` sayılmaz.
  - Yoksa `404`.
  - Sorgu `custom_properties->legacy_path` JSON yolu üzerinden yapılır. Yalnız bu iki önekte çalışır.
- `FilesStep`:
  - `uploads/_originals/**` dosyaları `Storage::disk('local')`'da `legacy-originals/<göreli yol>` olarak kopyalanır. Var olan dosya yeniden yazılmaz. Dry-run'da kopyalanmaz.
  - Kaynak `uploads/` altında olup `ctx->referencedFiles()`'da bulunmayan dosyalar raporun "yetim dosyalar" bölümüne yazılır. `_originals` bu listeye girmez.

- [ ] **Step 1: Failing tests.**
  - `RedirectsImportTest`:
    - Seed edilmiş site yapısıyla `/tarihcemiz.html` → `/hakkimizda/tarihcemiz`, `301`.
    - `/Projeler.html` büyük harfiyle kaydedilir; `/projeler.html` `404` kalır (binary collation).
    - Panelde `/burs.html` → `/burs/burs-programi` girilmişse import ona dokunmaz ve raporlar.
    - `logo-ve-basin-kiti` sayfası silinmişse iki satır atlanır.
    - İkinci çalıştırmada `Redirect::count()` değişmez.
    - `get('/tarihcemiz.html')` → `assertRedirect('/hakkimizda/tarihcemiz')` ve `assertStatus(301)`.
  - `LegacyFileRedirectTest`:
    - `legacy_path = 'image/Kurumsal/İl-Temsilciligi/a.webp'` olan bir medya için `get('/image/Kurumsal/%C4%B0l-Temsilciligi/a.webp')` → `301`, medya URL'sine.
    - `get('/uploads/yok.webp')` → `404`.
    - `/digerleri/a.webp` medya aramaz: sorgu sayımıyla doğrulanır, `media` tablosuna sorgu gitmez.
  - `FilesStepTest`:
    - `_originals/x.jpeg` private diske kopyalanır; `public` diskte yoktur.
    - Referansı olmayan `uploads/uyeler/y.webp` raporda yetim olarak geçer.
    - Dry-run hiçbir dosya yazmaz.
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** `LegacyUrls`, `RedirectsStep`, `FilesStep` ve controller eklentisi yazılır.
- [ ] **Step 4:** PASS, `composer check` yeşil.
- [ ] **Step 5: Commit** `feat: seed legacy redirects and resolve old file urls`.

---

### Task 8: Uçtan uca doğrulama ve yerel çalıştırma

**Files:**
- Create: `tests/Feature/Import/FullImportTest.php`
- Create (orkestratör): `docs/IMPORT.md` (çalıştırma kılavuzu)
- Dokunulmaz: `app/**` (bu görev kod değiştirmez; bulunan hata ilgili görevin dosyasında ayrı bir düzeltme olarak açılır)

- [ ] **Step 1: `FullImportTest`.** Her eski kategoriden en az bir kayıt, iki içerik türü, statik HTML ve görsellerle tam bir fikstür kurulur.
  - Önce `--dry-run`: yazma sorgusu 0. Rapordaki "aktarılacak" sayıları, ardından yapılan gerçek çalıştırmanın "aktarılan" sayılarıyla tablo tablo aynı.
  - Gerçek çalıştırma: `legacy_map` satır sayısı = aktarılan toplamı. Tek bir özet activity log kaydı var.
  - İkinci gerçek çalıştırma: bütün tablolarda "aktarılan 0"; model sayıları değişmez; çıkış kodu `0`.
  - `LegacySchema::COLUMNS`'taki her `mapped` kolonun bu fikstürde dolu bir değeri var. Böylece her eşleme en az bir kez çalışır.
- [ ] **Step 2:** PASS, `composer check` yeşil.
- [ ] **Step 3: Gerçek yerel kopyayla çalıştırma (orkestratör).**
  - `migrate:fresh --seed`, ardından `mumder:import --dry-run`.
  - Rapor beklenen sayılarla karşılaştırılır: kişi 147; görev satırı 148 (147 + Hasan Güneş'in iki dönemi); haber 21; etkinlik 1; eksik görsel 10 rektör + 47 yer tutucu + 18 boş; mükerrer küme 15 ← 16, 17, 18 ve 10 ← 11; kurum 9; proje 6; yönlendirme 22.
  - Ardından gerçek çalıştırma ve tekrar çalıştırma yapılır. İkincisi "aktarılan 0" verir.
  - Panel elle gezilir: bir kişi fotoğrafı, bir haber kapağı ve galerisi açılır, `/tarihcemiz.html` tarayıcıda yönlenir.
- [ ] **Step 4: `docs/IMPORT.md` (orkestratör).** İçerik:
  - Yerel kopyanın alınması.
  - Canlı dökümün yüklenmesi (`docker/legacy-db.sh load`).
  - `LEGACY_SITE_PATH`.
  - Dry-run → rapor okuma → gerçek çalıştırma.
  - Raporun bölümleri ve editöre devredilecek işaretler.
  - Yayına geçiş (karar 5): canlı döküm **boş üretim veritabanına** aktarılır: `migrate --seed`, `mumder:create-admin`, `mumder:import --dry-run`, rapor kontrolü, `mumder:import`. Staging'de yapılan deneme aktarımları üretime taşınmaz.
- [ ] **Step 5: Kapanış (orkestratör).**
  - `docs/REVIZYON_TAKIP.md` güncellenir:
    - 2. Bölüm · İçerik 2, 3, 4, 5 ve 3. Bölüm · Ana sayfa 2: F3 kısmı tamam ("Sürüyor (F3 raporu hazır)", commit).
    - 2. Bölüm · Çalışmayan öğeler 1 ve 3. Bölüm · İç sayfalar 4: rapor bağlantısıyla.
    - Liste dışı "blok öğeleri", "Türkçe alan adları" ve "projelere yayın durumu" satırları "Tamam".
  - Faz raporu verilir, onay beklenir.
- [ ] **Step 6: Commit** `test: cover the full legacy import end to end` + `docs: add legacy import runbook`. Push, CI yeşil.

---

### Task 9: Projelere yayın durumu (taslak/yayında)

**Kaynak:** Efe kararı 2 (2026-11-29). Projeler SPEC §2'deki genel yayın kuralına bağlanır: `status` (draft/published) + `published_at`. Böylece aktarılan projeler taslak gelir.

**Ad çakışması:** `Publishable` trait'i ve `publishable()` Blueprint makrosu `status` kolonunu kullanır. Projelerde bu ad bugün ilerleme durumunu (`ProjectStatus`: yürüyor/tamamlandı/askıda) tutuyor. Bu yüzden ilerleme kolonu `progress` olarak yeniden adlandırılır. Enum adı `ProjectStatus` aynı kalır.

**Files:**
- Create: `database/migrations/2026_12_06_090000_add_publishing_to_projects_table.php`
- Modify: `app/Models/Project.php`, `database/factories/ProjectFactory.php`, `app/Filament/Resources/Projects/Schemas/ProjectForm.php`, `app/Filament/Resources/Projects/Tables/ProjectsTable.php`, `app/Filament/Widgets/DraftsWidget.php` (kaynak listesine `ProjectResource`)
- Modify (orkestratör, commit'ten önce): `docs/SPEC.md` §2 `projects` satırı → "name (Türkçe), slug, summary, body, progress (yürüyor|tamamlandı|askıda), status + published_at (yayın), cover, sort_order"
- Test: `tests/Feature/Content/ProjectTest.php`, projelere değen diğer testler (`grep -rln "Project" tests`), `tests/Feature/MigrationRollbackTest.php` değişmeden geçer
- Dokunulmaz: `app/Models/Concerns/Publishable.php`, `app/Filament/Forms/PublishSection.php`, `app/Enums/ProjectStatus.php`, import dosyaları

**Interfaces:**
- Produces:
  - `projects.progress` (string 16, index): eski `status` değerleri olduğu gibi taşınır.
  - `projects.status` (string 16, varsayılan `draft`, index) ve `projects.published_at` (nullable dateTime, index): `publishable()` makrosuyla.
  - `Project` `Publishable` kullanır. Cast `progress => ProjectStatus`. Fillable'da `progress`, `status`, `published_at` var.
  - Görev 6 projeleri `['progress' => ProjectStatus::Running, 'status' => PublishStatus::Draft]` ile oluşturur.

- [ ] **Step 1: Failing tests** (`ProjectTest`'e):
  - Yeni proje varsayılan olarak `status = draft` ve `Project::published()` sonucunda yok.
  - `status = published` ve tarih boşken kaydedilirse `published_at` dolar.
  - İleri tarihli proje `isScheduled()`.
  - `progress` `ProjectStatus` enum'una cast edilir.
  - Panel formunda `PublishSection` alanları ve "Proje durumu" etiketli `progress` seçimi var; kayıt formdan taslak ve yayında olarak oluşturulabilir.
  - Tabloda yayın durumu sütunu ve `progress` filtresi çalışır.
  - Taslak bir proje `DraftsWidget`'ta listelenir.
  - Migration testi: `status` kolonunda `tamamlandi` olan bir satır migration sonrası `progress = tamamlandi`, `status = published`, `published_at = created_at`. Var olan projeler görünür kalsın diye yayında sayılır; üretimde henüz proje yok. `down()` ters işlemi yapar.
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** Migration (`renameColumn` + `publishable()` + veri güncellemesi), model, factory, form (`PublishSection::make()` Posts formundaki gibi), tablo (yayın durumu sütunu Posts tablosundaki kalıpla) ve widget yazılır.
- [ ] **Step 4:** PASS, `composer check` yeşil, `migrate:rollback` temiz.
- [ ] **Step 5: Commit** `feat: add draft and publish states to projects`.

---

## Alınan kararlar (Efe, 2026-11-29)

1. **Statik HTML aktarımı (Görev 6): evet.** Başkan'dan Mesaj ve Tarihçe raporda "Yeni metin bekleniyor (revizyon listesi)" diye işaretlenir.
2. **Projeler çöpe değil, taslak olarak gelir.** Projelere yayın durumu eklenir (Görev 9). Görselleri alınmaz.
3. **Aynı isimli kişiler birleştirilmez.** Eski verideki 147 kayıt 147 kişi olur. "Hasan Güneş" gibi olası aynı kişiler raporda listelenir. Birleştirme panelde, görevlerin kişisi değiştirilerek editör tarafından yapılır.
4. **Eski görsel adresleri yönlendirme tablosuna satır olarak girmez.** Bilinmeyen `/uploads/…` ve `/image/…` istekleri medya kaydındaki `legacy_path` üzerinden 301'lenir (Görev 7).
5. **Tekrar çalıştırmada güncelleme yok.** Daha önce aktarılmış kayıtlar kaynakta değişse de güncellenmez, yalnız raporlanır. **Yayına geçişte canlı döküm boş üretim veritabanına aktarılır** (F8 planına ve REVIZYON_TAKIP'e işlendi).
6. **"Duyuru" başlıklı haberler** Haber türüyle aktarılır, raporda "Duyuru olabilir" diye işaretlenir.
7. **Ek:** `placehold.co` yer tutucu görselleri aktarılmaz. O kişiler görselsiz gelir, raporda "yer tutucu görsel vardı" diye listelenir.

## Faz 3 kabul kriterleri

- `mumder:import` yerel kopyada hatasız çalışır. İkinci çalıştırmada hiçbir tabloda yeni kayıt oluşmaz.
- `--dry-run` veritabanına ve `public` diske hiçbir şey yazmaz, aynı sayıları "aktarılacak" diye verir.
- Rapor her tablo için kaynak, aktarılan, zaten aktarılmış, atlanan (nedenleriyle) ve hata sayılarını verir. Eksik görseller, içerik işaretleri, eşlenmeyen değerler ve yetim dosyalar da raporda listelenir.
- `LegacySchema` eski şemadaki her kolonu kapsar. Fazla bir kolon görülürse komut yazmadan durur.
- REVIZYON_TAKIP'teki içerik düzeltmelerinin hiçbiri otomatik uygulanmaz. Hepsi raporda revizyon numarasıyla geçer.
- Eski `.html` adreslerinin hepsi 301 ile yeni yerine gider. Eski görsel adresleri yeni medyaya gider.
- `composer check` yerelde ve CI'da yeşil.

## Bilerek yapılmayanlar

- Ziyaretçi sayfaları (`/medya/haberler` vb. rotalar): F5. Yönlendirme hedefleri o rotalara göre yazıldı; F5'e kadar hedefler 404 verebilir.
- Kişi birleştirme aracı: gerekirse F5/F7'de ayrı iş olarak açılır.
- Uzak görsel indirme: eski veride yer tutucu dışında uzak görsel yok.
- Eski panel hesaplarının taşınması.
- Tekrar çalıştırmada güncelleme (`--update-changed`): karar 5'e göre yok. Canlı dökümde ihtiyaç çıkarsa ayrı karar.

# MÜMDER — Nihai Kararlar ve Uygulama Spesifikasyonu (v1)

**Tarih:** 2026-11-28 · **Kaynak:** Efe (kilitlenmiş kararlar) · **İlgili:** `MÜMDER Web Sitesi Revizyon Listesi.md`, `docs/REVIZYON_TAKIP.md`

Bu belge kararları kilitler. Revizyon listesiyle birlikte tek doğruluk kaynağı bunlardır. Çakışma olursa revizyon listesindeki Yusuf'un notları geçerlidir.

## 0. Çalışma kuralları
- Geliştirme yerelde Docker'da yapılacak: PHP 8.4, canlıyla aynı ana sürümde MariaDB. TurHost'ta PHP 8.3+ teyidi sadece deploy öncesi şart; geliştirmeye şimdi başla.
  - **VARSAYIM — doğrulanacak (2026-11-28):** Yerelde MariaDB **10.11** kullanılır. Eski sitenin canlıyı taklit eden Docker yığını da 10.11 (10.11.19) çalıştırıyor. TurHost'taki gerçek sürüm öğrenilince (§9) tek değişkenle (`MARIADB_VERSION`) değiştirilir.
- Her paketi eklemeden önce güncel sürümünü ve Laravel 13 / Filament 5 uyumluluğunu Context7 ile doğrula. Uyumsuz paketi ekleme, bana sor. Mümkün olduğunca az bağımlılık kullan.
- superpowers akışı: her faz için writing-plans → uygulama → verification-before-completion. Her fazın sonunda kısa rapor ver ve onayımı bekle.
- Revizyon maddelerini listedeki numaralarla takip et. `docs/REVIZYON_TAKIP.md` içinde her maddenin durumu ve commit'i olsun. Bitirdiğin maddeyi "Burs sayfası 2 tamam" formatında bildir.
- Eski canlı siteye ve eski veritabanına dokunma. DB dökümü ve kişisel veriler asla git'e girmez.

## 1. Yığın (kesin)
- Laravel 13, PHP 8.3+, Filament 5 (Livewire 4), MariaDB (TurHost'ta yeni bir veritabanı)
- Ön yüz: Blade bileşenleri + Tailwind CSS 4 + yalnızca gereken yerde Alpine.js, Vite
- Deploy: build GitHub Actions'ta yapılır; SSH varsa rsync, yoksa FTPS. FTP için sadece site klasörüne erişebilen ayrı bir hesap kullanılır.
- Cron: tek satır `schedule:run`. Kuyruk: database driver + `--stop-when-empty`.
- Kod kalitesi: Pint, Larastan, Pest.

Paket adayları (her birinin uyumluluğunu doğrula):
- spatie/laravel-medialibrary: görsel yükleme, WebP/AVIF dönüşümü, responsive boyutlar
- spatie/laravel-permission + Filament ile uyumlu rol/izin arayüzü
- spatie/laravel-activitylog: kim neyi ne zaman değiştirdi
- spatie/laravel-settings: site ayarları
- spatie/laravel-sitemap
- spatie/laravel-backup: günlük DB + medya yedeği, sunucu dışına
- HTML temizleyici (mews/purifier veya güncel eşdeğeri)

## 2. Veritabanı
Genel kurallar:
- utf8mb4. Foreign key'ler ve gerekli index'ler tanımlı olsun. Her migration geri alınabilir olsun.
- İçerik tablolarında soft delete olsun (panelde çöp kutusu + geri alma).
- Yayınlanabilen içeriklerde şu alanlar olsun:
  - `status` (draft/published)
  - `published_at`: ileri bir tarih girilirse zamanlanmış yayın olur.
  - `slug`: benzersiz, Türkçe karakterler dönüştürülerek üretilir.
  - SEO alanları (`seo_title`, `seo_description`, `og_image`): boş bırakılırsa otomatik üretilir.
- Sıralanabilen listelerde `sort_order` olsun (panelde sürükle-bırak).
- Zengin metin hem kaydedilirken hem basılırken izin listesiyle temizlenir. URL alanlarında sadece http, https, mailto ve tel kabul edilir.
- Hassas başvuru alanları (gelir, aile bilgisi, kimlik bilgileri vb.) `encrypted` cast ile şifreli saklanır.

### İçerik
- `posts` (haber/duyuru): type (haber|duyuru), title, slug, excerpt, body, cover, gallery, is_featured (ana sayfadaki kayan alanda gösterilir), featured_until, source_url, published_at, status, seo
- `events`: title, slug, summary, body, starts_at, ends_at, location, map_url, registration_url, cover, status. Tarihi geçen etkinlik sorgu ile kendiliğinden "Geçmiş Etkinlikler"e düşer, elle taşınmaz.
- `projects`: name (Türkçe), slug, summary, body, progress (yürüyor|tamamlandı|askıda), status + published_at (taslak/yayında, genel kural), cover, sort_order. Yayın durumu Efe kararıyla eklendi (2026-11-29): eski siteden gelen projeler taslak olarak aktarılır.
- `pages` (sabit sayfalar): title, slug, parent_id, body, template (default|board|documents|faq|contact…), seo
- `galleries` + medya
- `newsletters`: title, issue_date, pdf, cover
- `documents`: category (tüzük|faaliyet_raporu|kamu_yararı_belgesi|basın_kiti|diğer), title, year, file
- `faqs`: category (burs|üyelik|bağış), question, answer, sort_order
- `services` (Neler Sunuyoruz): title, description, image (opsiyonel), link, sort_order. `link`: `/` ile başlayan site içi yol (`/burs` gibi) ya da tam adres (https), mailto: veya tel:. `//` ya da `/\` ile başlayan yollar ve tehlikeli şemalar reddedilir (Efe kararı, 2026-11-29).
- `stats` (Sayılarla MÜMDER): label, value, suffix, sort_order

### Kişiler ve kurullar
- `people`: name, title (unvan), photo, bio, linkedin_url, is_founder
- `boards`: type (kurul|komisyon|liste), name, slug, description. Yönetim, Denetim ve İstişare kurulları ile Burs/Kadın/Genç MÜMDER komisyonları bu tabloda.
- `board_members`: person_id, board_id, role, term_start, term_end, sort_order. Önceki dönem başkanları bu kayıtlardan otomatik listelenir.
- **Rektörler (karar, 2026-11-28):** Rektörler kalıyor, yeni tablo açılmaz. `boards` içinde `type = liste` olan "Rektörlerimiz" kaydı tutulur. Kişiler `board_members` ile bağlanır, görev dönemleri `term_start` / `term_end` alanlarındadır. Ayrı bir menü sayfası olmaz; liste "Marmara Üniversitesi ve MÜMDER" sayfasının içinde gösterilir.
- `representatives`: scope (il|ülke), location_name, person_id, contact, sort_order
- `alumni`: person_id, faculty, department, graduation_year, current_position, is_featured
- `alumni_stories`: alumni_id, title, slug, body, published_at, status
- `partner_institutions`: name, logo, category, benefit, url, valid_until, sort_order

### Formlar ve KVKK
- `consent_texts`: type (iletişim|üyelik|bağış|burs|çerez), version, body, published_at. Yayınlanmış bir sürüm değiştirilemez, değişiklik yeni sürüm olarak açılır.
- `membership_applications` (Google Form'un yerine): yapılandırılmış kolonlar. İleride üye sistemine dönüşecek şekilde tasarla.
- `scholarship_periods`: title, opens_at, closes_at. Burs formu sadece açık bir dönem varken aktif olur.
- `scholarship_applications`: yapılandırılmış kolonlar, hassas alanlar şifreli.
- `form_submissions` (iletişim, bağış taahhüdü): type, data (JSON, type'a göre doğrulanır)
- Bütün başvurularda ortak alanlar: status (yeni|işlemde|tamamlandı|reddedildi), assigned_to, internal_note, consent_text_id, consented_at, ip_hash, retention_until. Saklama süresi dolan kayıtlar zamanlanmış görevle silinir.

### Site
- `menu_items`: location (header|footer), label, page_id veya url, parent_id, sort_order, is_button, button_style (outline|solid)
- `redirects`: from_path, to_path, status_code (301), hits
- Ayarlar (spatie/laravel-settings): logo, favicon, kurumun tam unvanı, adres, telefon, e-posta, sosyal medya (Instagram, Facebook, LinkedIn, X, NSosyal, YouTube), banka/IBAN hesapları (liste), kamu yararı şeridi metni, başkan alıntısı ve fotoğrafı, ana sayfa bölümlerinin açık/kapalı durumu, footer metinleri, varsayılan SEO ve OG görseli
- Sistem tabloları: users, roles, permissions, activity_log, media, jobs, cache

## 3. Yönetim paneli (Filament 5, Türkçe arayüz)
İlke: **Bütün içerik panelden yönetilir, tasarım yönetilmez.** Serbest sayfa oluşturucu (page builder) olmayacak. Sayfa şablonları sabit, sadece içerik alanları düzenlenir. Böylece kim ne girerse girsin site şık kalır.

- Her tablo için bir kaynak (resource): listeleme, arama, filtre, sıralama, toplu işlem, çöp kutusu ve geri alma.
- Taslak, zamanlanmış yayın ve yayınlamadan önce sitede önizleme.
- Görsel yüklerken kırpma ve odak noktası seçimi. Alt metin zorunlu.
- Menü yöneticisi (sürükle-bırak), yönlendirme yöneticisi ve site ayarları sayfası.
- Başvuru kutusu: üyelik, burs, bağış taahhüdü ve iletişim başvuruları. Her birinde durum takibi, kişiye atama, iç not ve yetkiye bağlı Excel/CSV dışa aktarım. Yeni başvuruda e-posta bildirimi gider.
- Gösterge paneli: yeni başvurular, yaklaşan etkinlikler, taslaklar, son değişiklikler.
- Roller:
  - Süper Admin: her şey, kullanıcı yönetimi ve ayarlar dahil
  - Editör: içerik
  - Burs Komisyonu: sadece burs başvuruları ve burs sayfaları
  - Üyelik Sorumlusu: sadece üyelik başvuruları
  - İzleyici: sadece görüntüleme
- Güvenlik:
  - Filament'in yerleşik iki adımlı girişi (MFA). Süper Admin ve başvuruları gören rollerde zorunlu.
  - Giriş denemelerine sınır.
  - Şifre değişince kullanıcının tüm oturumları kapanır.
  - Her değişiklik activity log'a yazılır.
  - Panel adresi `/panel`.

## 4. Bilgi mimarisi
- **Header:** Logo · Hakkımızda ▾ · Burs ▾ · Faaliyetler ▾ · Mezunlar ▾ · Medya ▾ · İletişim · [Üye Ol: çerçeveli] · [Destek Ol: dolu, altın vurgu rengi (Efe kararı, 2026-11-30)]
- **Alt menüler:** Revizyon listesinin 1. Bölümüyle birebir aynı. Hakkımızda iki kademeli mega menü olacak.
- **Footer:** Kurumun tam unvanı ve tam adresi, iletişim bilgileri, hızlı linkler, "Logo ve Basın Kiti", KVKK ve çerez politikası linkleri, sosyal medya (NSosyal dahil; LinkedIn: linkedin.com/in/mumderorgtr), otomatik güncellenen © yılı.
- **URL yapısı:** Türkçe ve hiyerarşik. Örnekler: `/hakkimizda/tarihcemiz`, `/burs/burs-ver`, `/medya/haberler/{slug}`, `/faaliyetler/etkinlikler/{slug}`. Her haberin ve her etkinliğin kendi URL'si olacak.
- **Varsayılan ana sayfa sırası:** kısa ve geniş manşet (varsa yanında etkinlik) → görselsiz karşılama cümlesi ve hızlı erişim → Sayılarla MÜMDER → Son Haberler ve Etkinlikler → Aramıza Katılın → Fotoğraflarla MÜMDER → Neler Sunuyoruz → Başkan’dan Mesaj → mezunlar ve iş birliği kurumları → kamu yararı → alt bilgi. Editör bölümleri yeniden sıralayabilir. Masaüstünde toplam yükseklik hedefi yaklaşık 4.000 px.
- **Bağış sayfaları** (Efe kararı, 2026-11-29; revizyon listesi 1. Bölüm · Burs sayfası 2, çakışmada Yusuf'un notları geçerli):
  - `/burs/burs-ver` asıl burs bağışı sayfasıdır: burs taahhüt formu ve hesap bilgileri.
  - `/destek-ol` genel bağış sayfasıdır. İlk seçenek "Burs Ver" ve `/burs/burs-ver`'e gider; diğer destek türleri altında yer alır.
  - Hesap bilgileri tek kaynaktan, panel ayarlarından (`DonationSettings`) gelir. Taahhüt formu ve hesap kartı tek bir bileşendir; iki sayfa da onu kullanır.
  - Menüde "Burs Ver" → `/burs/burs-ver`, "Destek Ol" butonu → `/destek-ol`. "Sponsor Ol" çağrıları `/destek-ol`'a gider.

## 5. Tasarım sistemi
- **Referans:** İlim Yayma Cemiyeti ve İlim Yayma Vakfı sitelerinin yapısı ve ağırbaşlı tonu. Görsellerini, logosunu ve metinlerini kopyalama.
- **Renk (Efe kararı, 2026-11-30: tasarım yönü D "Sıcak Kurumsal"):** Kurum rengi #003366 ve ondan türetilen tonlar (koyu #00264D / #001A33, orta #2E5C8A). Tek vurgu rengi altın: dolgu ve çizgide #C49A3A civarı; metinde açık zeminde #86631F, koyu zeminde #E3C06B (AA sağlanır). Açık zemin tonları: gökyüzü #E6F0F9, kum #F6F0E4, kâğıt #FBFAF7, beyaz. Metin #14202B civarı. Degrade serbest, ölçülü (hero, bantlar). #1565C0 hiçbir yerde kullanılmayacak. Durum renkleri (hata, başarı vb.) sadece formlarda.
- **Font:** Başlıklar Source Serif 4, metin Inter. ui-ux-pro-max Türkçe karakter desteği doğrulanmış, gerekçeli bir alternatif önerebilir, ama en fazla 2 font ailesi. Fontlar kendi sunucumuzdan woff2 olarak, Latin + Latin Extended alt kümesiyle ve `font-display: swap` ile yüklenir.
- **Yazı ölçeği (7 kademe; Efe yönergesi, 2026-11-30: "fazla soluk ve küçük"):** 15 / 18 / 21 / 26 / 34 / 46 / 64 px (masaüstü). Mobilde 15 / 17 / 20 / 24 / 28 / 34 / 42 px. Gövde metni 17–18 px; okunacak hiçbir metin 14 px'in altında değildir, gri küçük etiketler azaltılır. Satır yüksekliği metinde 1.6, başlıklarda 1.1–1.2. 64 px kademesi yalnız kayan alan başlığı ve Sayılarla rakamları içindir.
- **Boşluk:** 4 px tabanlı ölçek. Bölümler arası dikey boşluk mobilde 64, masaüstünde 96 px (Efe yönergesi, 2026-11-30). Bölümler zemin rengiyle ayrılır. İçerik genişliği en fazla 1200 px.
- **Bileşen dili:**
  - Köşeler 12–24 px (kart 16, büyük panel ve bölüm üst köşeleri 24, butonlar hap). Yumuşak, katmanlı, lacivert tonlu gölge. Kartlar hover'da hafif yükselir, görsel hafif büyür (150–250 ms).
  - Haber kartı: görsel + tarih + başlık + özet; kartın tamamı tıklanır. Afiş/logo oranındaki görseller kırpılmaz: bulanık kopyası zemin, kendisi `object-contain`.
  - Bölüm başlıkları, 9 Aralık revizyonuna göre kısa altın çizgi olmadan gösterilir.
  - Header: kenarlardan içeride, yuvarlak köşeli, gölgeli "yüzen" beyaz bar (yapışkan); Üye Ol çerçeveli, Destek Ol altın dolu. Mega menü yuvarlak köşeli gölgeli panel, sağda lacivert tanıtım kutusu.
  - İç sayfa başlığı ince bir şerit: H1, tek satır açıklama, breadcrumb.
  - Değerli Mezunlarımız: 4–5 sütunlu, eşit boyutlu kart ızgarası.
- **Yasaklar:**
  - Emoji
  - Dekoratif ikon. Sadece işlevsel ikonlar kalabilir: menü, ok, kapat, sosyal medya.
  - Arka plandaki ağ deseni
  - Kaydırınca beliren animasyonlar, yükleme ekranı, giriş videosu
  - Stok görseller, özellikle üzerinde İngilizce yazı olanlar
  - Raptiye/not kağıdı efektleri, el yazısı fontu
- **Canlılık (Efe yönergesi, 2026-11-30):** Sadelik kalır ama site canlı görünür. Header belirgindir (büyük logo alanı, 15–16 px menü). Kayan alan sayfanın en güçlü ilk izlenimidir: geniş, büyük görsel; metin görselin üzerinde, okunurluk için alttan yumuşak koyu degrade. Kartlarda görseller büyük, başlıklar güçlüdür; görselsiz tipografik kart istisnadır. Bölüm ritmi fotoğraf ve zemin tonu değişimiyle kurulur. Eski sitenin canlılığı ve görsel kullanımı korunur; yalnız revizyon listesindeki süsler (emoji, ikon yağmuru, ağ deseni, kaydırınca beliren animasyon, yükleme ekranı) kalkar.
- **Hareket:** Sadece hover/focus geçişleri (150–200 ms) ve kayan haber alanı. Kayan alanda otomatik geçiş, durdurma düğmesi ve klavyeyle gezinme olacak. `prefers-reduced-motion` ayarına uyulacak.
- **Akış:** Dört yön denendi (A Kurumsal Premium, B Editoryal, C Canlı Topluluk, D Sıcak Kurumsal). Seçim (Efe, 2026-11-30): D ana gövde; header ve "kayan haber + son etkinlik" yan yana düzeni C'den; D ile A harmanlanır (A'nın mega menüsü, koyu fotoğraf bandı, katmanlı derinliği). B elendi.

## 6. Teknik kalite
- **SEO:** Her sayfada tek H1. Sekme başlığı formatı "Sayfa Adı | MÜMDER". Canonical, otomatik OG/Twitter kartları, sitemap.xml, robots.txt. schema.org işaretlemesi: NGO, NewsArticle, Event, BreadcrumbList. Eski URL'lerin hepsi 301 ile yönlenir.
- **Performans:** Lighthouse mobil ölçümünde dört kategoride de ≥ 90. Responsive `srcset`; ilk görsel hariç lazy loading. Tam sayfa önbellek; içerik değişince ilgili önbellek otomatik temizlenir.
- **Erişilebilirlik:** WCAG 2.2 AA, yeterli kontrast, klavyeyle gezinme, görünür odak, alt metinler.
- **Güvenlik:** CSP, HSTS, frame-ancestors, istek sınırlama (rate limit). Form spam koruması: honeypot alan + minimum doldurma süresi + IP başına limit.
- **Test:**
  - Pest feature testleri: formlar, yayın kuralları, yönlendirmeler, rol yetkileri.
  - Görsel kontrol: 375 / 768 / 1024 / 1366 / 1920 px. Menünün 1024 px'te taşmamasına özellikle bak.
- **Yedek:** Günlük, sunucu dışına. Geri yükleme en az bir kez test edilecek.
- **Analitik:** Google Search Console. Çerezsiz analitik, müşteri karar verene kadar kapalı.

## 7. Veri taşıma
- Eski MariaDB dökümünden veriyi aktaran, tekrar çalıştırılabilir bir `php artisan mumder:import` komutu yaz. HTML'ler temizlenerek aktarılır. Mükerrer iftar ve burs haberleri silinmez, sadece işaretlenir; silme kararını editör verir.
- `uploads/` aynı göreli yollarla taşınır. Orijinal fotoğraflar web kökünün dışında tutulur.
- Eski URL → yeni URL eşlemeleri `redirects` tablosuna seed edilir.

## 8. Fazlar
1. Kurulum: Laravel 13 + Filament 5 + Docker + CI iskeleti, Pint/Larastan/Pest.
2. Veritabanı + panel: bütün migration'lar, modeller, Filament kaynakları, roller, ayarlar, activity log.
3. Veri importu + yönlendirme haritası.
4. Tasarım sistemi: token'lar, fontlar, Blade bileşen kütüphanesi (header + mega menü, footer, kart, şerit başlık, kayan alan, form elemanları). Bu faz bitince onayıma sun.
5. Sayfalar, şu sırayla: ana sayfa → Burs grubu → Hakkımızda grubu → Faaliyetler → Mezunlar → Medya → İletişim / Üye Ol / Destek Ol.
6. Formlar + KVKK + bildirim e-postaları (TurHost SMTP üzerinden).
7. SEO, performans, erişilebilirlik ve güvenlik sertleştirmesi; testlerin tamamlanması.
8. Yayın:
   - Staging: TurHost'ta bir alt alan adında (örneğin yeni.mumder.org.tr), noindex ve şifre korumalı.
   - Müşteri onayı.
   - Yayına geçiş: sadece belge kökü değişir; DNS ve e-postaya dokunulmaz.
   - Eski sitenin arşivlenmesi.

Sonraki aşama (v1 kapsamında değil): online bağış (iyzico veya PayTR değerlendirilecek). Mezun Hikâyeleri ve bülten arşivinin altyapısı v1'de hazır olacak.

## 9. Müşteriden beklenenler (★ = işi engelleyenler)
- ★ TurHost bilgileri: PHP 8.3+ ve intl eklentisi, MariaDB sürümü, SSH erişimi, belge kökü, alt alan adı, SMTP ve SPF bilgileri
- ★ Yeni logo (tercihen SVG) ve favicon
- Sayılarla MÜMDER rakamları, başkanın yeni fotoğrafı
- KVKK metinleri, başvuruların saklama süreleri, DMARC rapor adresi
- Sabit sayfa metinleri (Başkan'dan Mesaj, Tarihçe), komisyon içerikleri, tüzük ve rapor dosyaları
- ~~Rektörler bölümü kalacak mı?~~ Kapandı (2026-11-28): kalıyor, bkz. §2 "Rektörler".
- Burs süreci bilgileri: şartlar, burs süresi, başvuru takvimi, değerlendirme süreci, bursiyer yükümlülükleri, SSS
- Projelerin güncel durumu ve Türkçe isimleri, kurumun kendi fotoğrafları
- NSosyal hesap linki, derneğin tam adresi

Eksik içerik için yer tutucu kullan. Ama yayına yer tutucuyla çıkılmayacak; bunu yayın kontrol listesine ekle.

---

## Ek: SPEC'e ek kararlar

### A) Canlı site için geçici güvenlik düzeltmeleri (onaylı)
Eski PHP sitesi için ayrı bir branch'te (`hotfix/security`) hazırla. Canlıya yüklemeyi ben yapacağım, TurHost erişimi gelince. Kapsam:
- Biyografi, haber metni, sosyal medya ve haber linklerinde çıktıyı temizle (escape). URL alanlarında sadece http, https ve mailto kabul edilsin.
- Güvenlik başlıkları: HSTS ve frame-ancestors / X-Frame-Options. CSP önce `Content-Security-Policy-Report-Only` olarak eklensin.
- jQuery ve Summernote'u yerel dosyadan yükle ya da SRI ekle.
- Şifre değişince o kullanıcının tüm açık oturumları sonlansın.
- Değişiklikleri Docker'da yerel olarak test et. Sunucuya hangi dosyaların yükleneceğini ve adımları `docs/HOTFIX_DEPLOY.md` dosyasına yaz.
Kapsamı genişletme, yeni özellik ekleme. Kodu sen yazma, uygulayıcı ajana delege et; spec-reviewer incelesin.

### B) Belge kökü değiştirilemezse
`docs/STACK_DECISION_D_E.md` dosyasına bir yedek plan yaz: Laravel projesi `public_html` dışında durur, `public/` klasörünün içeriği `public_html`'e konur, `index.php` içindeki yollar buna göre ayarlanır.

### C) PHP sürümü
TurHost'ta PHP 8.3+ seçilemezse dur ve bana bildir. Laravel 12'ye kendiliğinden geçme.

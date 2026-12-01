# MÜMDER — Revizyon Takibi

**Kaynak:** `MÜMDER Web Sitesi Revizyon Listesi.md` (Yusuf, 26.11.2026) · **Faz tanımları:** `docs/SPEC.md` §8
**Oluşturma:** 2026-11-28 · **Toplam:** 75 madde (1. Bölüm 25 · 2. Bölüm 32 · 3. Bölüm 18)

Bildirim formatı listedeki başlık ve numaradır: "Burs sayfası 2 tamam". Aynı başlık birden fazla bölümde geçtiği için tabloda bölüm numarası da var (ör. "1. Bölüm · Burs sayfası 2").

## Kısaltmalar

**Faz:** F1 Kurulum · F2 Veritabanı + panel · F3 Veri importu + yönlendirmeler · F4 Tasarım sistemi · F5 Sayfalar · F6 Formlar + KVKK + e-posta · F7 SEO, performans, erişilebilirlik, güvenlik · F8 Yayın · v2 Sonraki aşama (v1 dışı) · İçerik: kurumun panelden gireceği düzeltme (bizim işimiz alanı sağlamak)

Bir maddede birden çok faz yazıyorsa altyapı ilk fazda, görünen sonuç son fazda gelir. Madde, son faz bitip doğrulanınca "Tamam" olur.

**Durum:** Bekliyor · Sürüyor · Tamam · Engelli (müşteri girdisi bekleniyor) · Kapsam dışı

**★** = müşteriden gelmesi gereken girdi (SPEC §9). Girdi gelmezse yer tutucu kullanılır; yayına yer tutucuyla çıkılmaz.

---

## 1. Bölüm: Yusuf'un notları

### Genel

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | Yükleme ekranı kaldırılsın | F4 | — | Tamam | 446b7a0 |
| 2 | İkonlar kaldırılsın (yalnız işlevsel ikon) | F4 | — | Tamam | 446b7a0 |
| 3 | Hareketli giriş videosu kaldırılsın | F4 | — | Tamam | 446b7a0 |
| 4 | Referans site İlim Yayma | F4 | — | Tamam | 3a26ff6 |
| 5 | Yeni logo: menü, footer, favicon | F2 (ayar alanı) · F4 · F5 | ★ Favicon | Sürüyor (resmi logo seti SVG olarak header ve footer'da; panelden yüklenen logo önceliklidir. Favicon kaldı) | da9ddce, 93019f4 |

### Üst menü

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | "Kurumsal" → "Hakkımızda" | F2 (menü verisi) · F4 | — | Sürüyor (F4 bileşeni hazır) | fb9bd93 |
| 2 | Gereksiz başlıklar kalksın; Kurumlar → Mezunlar, Projeler → Faaliyetler | F2 · F4 | — | Sürüyor (F4 bileşeni hazır) | fb9bd93 |
| 3 | Alt menüler (Burs, Faaliyetler, Mezunlar, Medya) | F2 · F4 | — | Sürüyor (F4 bileşeni hazır) | fb9bd93 |
| 4 | Sağda iki buton: Üye Ol çerçeveli, Destek Ol dolu; Destek Ol → `/destek-ol` (genel bağış sayfası), ilk seçenek Burs Ver → `/burs/burs-ver` | F2 (menü verisi) · F4 · F5 | — | Tamam | ce1b453 |

### Hakkımızda alt menüsü

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | İki kademeli yeni yapı (6 madde) | F2 · F4 (mega menü) · F5 | — | Tamam | ce1b453 |
| 2 | Kurumsal Kimlik footer'a "Logo ve Basın Kiti" olarak; Rektörlerimiz "Marmara Üniversitesi ve MÜMDER" içine (karar: kalıyor, SPEC §2) | F2 (`boards` liste) · F5 | — | Sürüyor (F2 altyapısı hazır) | 8454b7f |
| 3 | Yeni sayfalar: Komisyonlar; Tüzük ve Raporlar | F2 (boards, documents) · F5 | ★ Komisyon içerikleri, tüzük ve rapor dosyaları | Sürüyor (F2 altyapısı hazır) | 8454b7f |

### Ana sayfa

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | Karşılama alanı kayan haber/duyuru (fotoğraf/video yok) | F2 (`is_featured`) · F4 (kayan alan) · F5 | — | Tamam | ce1b453 |
| 2 | Sayılarla MÜMDER, duyuru bandının altında | F2 (`stats`) · F5 | ★ Rakamlar | Sürüyor (F2 altyapısı hazır) | c9fc03d |
| 3 | Kamu yararı bilgisi sade kurumsal şerit (metin aynı) | F2 (ayar) · F4 · F5 | — | Tamam | ce1b453 |
| 4 | Başkan mesajı kalsın, fotoğraf küçülsün | F2 (ayar) · F5 | ★ Başkanın yeni fotoğrafı | Sürüyor (F2 altyapısı hazır) | d39aa28 |
| 5 | Instagram bölümü silinsin | F5 | — | Tamam | ce1b453 |
| 6 | "Neler Sunuyoruz" revize (stok görsel, dengesiz satır, okunmayan yazı) | F2 (`services`) · F4 · F5 | — | Tamam | ce1b453 |
| 7 | "Faaliyetlerimize Destek Olabilirsiniz" butonu kalksın | F5 | — | Tamam | ce1b453 |
| 8 | Son Haberler yukarı ve daha zarif | F4 (kart) · F5 | — | Tamam | ce1b453 |

### Burs sayfası

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | Görseller ve ikonlar sadeleşsin, sıkı düzen | F5 | — | Bekliyor | |
| 2 | Burs Ver ayrı sayfa (taahhüt formu + hesap bilgileri); Burs Al kendi sayfasında. Karar (Efe, 2026-11-29): `/burs/burs-ver` asıl sayfa; `/destek-ol` genel bağış sayfası, ilk seçeneği Burs Ver. Hesap bilgileri tek kaynak (`DonationSettings`); taahhüt formu + hesap kartı tek bileşen, iki sayfa da kullanır. SPEC §4'e işlendi | F2 (sayfa, menü, ayar verisi) · F5 (bileşen, sayfalar) · F6 (form) | — | Sürüyor (F2 altyapısı hazır) | d39aa28 |

### Projeler sayfası

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | Taahhüt bölümü (form + IBAN) Projeler'den çıksın, Burs Ver'e taşınsın (ortak taahhüt + hesap bileşeni, SPEC §4) | F5 | — | Tamam | 214773b |

### Alt kısım (footer)

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | NSosyal eklensin | F2 (ayar) · F4 | ★ NSosyal hesap linki | Sürüyor (F4 bileşeni hazır) | 94e4302 |
| 2 | LinkedIn: linkedin.com/in/mumderorgtr | F2 (ayar) · F4 | — | Sürüyor (F4 bileşeni hazır) | 94e4302 |

---

## 2. Bölüm: Ek tespitler

### Genel tasarım ve açılış

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | Yazı tipleri tekleşsin (1 başlık + 1 metin fontu) | F4 | — | Tamam | 446b7a0 |

### Üst menü ve Hakkımızda

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | ~1024 px'te menü taşması | F4 · F7 (görsel test) | — | Sürüyor (F4 bileşeni hazır) | fb9bd93 |
| 2 | Menü her sayfada olsun | F4 (ortak yerleşim) | — | Sürüyor (F4 bileşeni hazır) | fb9bd93 |
| 3 | Logo seti .zip ya da PDF | F2 (`documents`: basın kiti) · F5 | ★ Logo seti dosyası | Sürüyor (F2 altyapısı hazır) | fe7391a |
| 4 | Tarihçe'deki neon başlık (Orbitron) kalksın | F4 · F5 | — | Tamam | 214773b |

### Ana sayfa

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | Ana sayfa sırası (SPEC §4) | F5 | — | Tamam | ce1b453 |
| 2 | Geçmiş etkinlikler otomatik "Geçmiş Etkinlikler"e | F2 (sorgu kapsamı + test) · F5 | — | Tamam | 6c44039 |
| 3 | Son Haberler kartları eşit ve tamamen tıklanır | F4 | — | Tamam | 7184dde |
| 4 | "Neler Sunuyoruz" düzeni (son satır, boş görsel) | F4 · F5 | — | Tamam | ce1b453 |

### Burs sayfası

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | Stok görseller çıksın | F5 | ★ Kurumun kendi fotoğrafları (yoksa görselsiz kart) | Bekliyor | |
| 2 | "Burs Kazanan Öğrenciler" metni: yıl, "MÜMDER", "IBAN" | F5 · İçerik | — | Bekliyor | |
| 3 | Sahte buton düz metin olsun | F5 | — | Bekliyor | |

### Çalışmayan öğeler

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | Rektör fotoğrafı 404 (`emin-okur.webp`) | F3 (import eksik medya raporu) · F5 | ★ Fotoğraf dosyası | Sürüyor (F3 raporu hazır: 10 rektör fotoğrafı "eksik dosya" olarak listeli, `docs/IMPORT.md` §3) | 0ac61de |
| 2 | "Kaynağa Git" butonu çalışmıyor | F2 (`source_url`, URL doğrulama) · F5 | — | Tamam | 6c44039 |
| 3 | Formlar gerçekten mail gönderiyor mu (EmailJS) | F6 (sunucu tarafı form + SMTP; EmailJS kalkar) | ★ SMTP bilgileri | Bekliyor | |

### Görsel ve sayfa düzeni

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | Projeler'deki İngilizce yazılı stok görseller, istockphoto lisansı | F5 | ★ Proje fotoğrafları | Bekliyor | |
| 2 | Başkan'dan Mesaj sayfası (tek blok metin, çift isim, fazla tırnak, bulanıklaşma) | F5 · İçerik | ★ Sabit sayfa metni | Sürüyor (F5 sayfa düzeni hazır; metin kurumdan) | 214773b |
| 3 | Footer: otomatik © yılı, tam adres | F2 (ayar) · F4 | ★ Derneğin tam adresi | Sürüyor (F4 bileşeni hazır) | 94e4302 |

### Gizlilik ve KVKK (numarasız paragraf)

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| — | Bağış aydınlatma metni + onay kutusu, burs KVKK veri sorumlusu bilgisi, çerez politikası | F2 (`consent_texts`) · F6 | ★ KVKK metinleri, saklama süreleri | Sürüyor (F2 altyapısı hazır: sürümlü, yayımlanınca değişmez) | e82255e |

### Teknik ve arama motoru

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | Her sayfada tek H1 | F4 · F5 · F7 (otomatik test) | — | Sürüyor (F5 sayfaları tek H1; F7 otomatik testi kaldı) | 214773b |
| 2 | Sekme başlığı "Sayfa Adı \| MÜMDER" | F5 · F7 (otomatik test) | — | Sürüyor (F5 hazır; F7 otomatik testi kaldı) | e7d055d |
| 3 | Mobil test | F7 | — | Bekliyor | |
| 4 | Güvenlik: admin şifresi değişsin; kod GitHub'da mı | Hotfix (şifre değişince oturumlar kapanır) · Müşteri (şifre değişimi) | ★ Şifre değişikliği müşteride | Bekliyor | |

### Sonraki aşama

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | Online bağış sayfası | v2 | ★ Ödeme sağlayıcı kararı | Kapsam dışı | |
| 2 | Mezun Hikâyeleri | F2 (`alumni_stories`) · F5 (altyapı v1'de) | İçerik kurumdan | Tamam (altyapı; içerik kurumdan) | 214773b |
| 3 | Bülten arşivi | F2 (`newsletters`) · F5 (altyapı v1'de) | İçerik kurumdan | Tamam (altyapı; içerik kurumdan) | 214773b |

### İçerik düzeltmeleri (admin paneli, medya ekibi)

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | Yönetim kurulunda eski unvanlar, eksik isimler | İçerik (F2 paneli hazır olunca) | Medya ekibi | Sürüyor (F2 altyapısı hazır) | 8454b7f |
| 2 | Boş biyografiler, taslak fotoğraflar | F3 (eksikler raporlanır) · İçerik | Medya ekibi | Sürüyor (F3 raporu hazır: boş biyografiler ve yer tutucu/eksik fotoğraflar aktarım raporunda listeli; düzeltme panelden) | 0ac61de |
| 3 | Rektör adı "Mehmet Emin Okur" | F3 (import düzeltme listesi) | — | Sürüyor (F3 raporu hazır: kayıt işaretli, ad değiştirilmedi; düzeltme panelden) | 0ac61de |
| 4 | Tekrar eden iftar ve burs haberleri | F3 (işaretlenir, silinmez) · İçerik (silme kararı editörde) | Editör | Sürüyor (F3 raporu hazır: kümeler 15 ← 16, 17, 18 ve 10 ← 11 panelde "olası mükerrer" işaretli) | 619f38d |
| 5 | "Olağın" yazım hatası | F3 (import düzeltme listesi) | — | Sürüyor (F3 raporu hazır: haber işaretli, metin değiştirilmedi; düzeltme panelden) | 619f38d |
| 6 | Kamu yararı yılı 2018 → 2019 (Başkan'dan Mesaj) | F5 · İçerik | — | Bekliyor | |
| 7 | THY haberi: görsel ve metin çelişkisi | İçerik | Editör hangisinin doğru olduğuna karar verir | Bekliyor | |

---

## 3. Bölüm: Tasarımcı gözüyle değerlendirme

### Kimlik ve görsel dil

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | Arka plandaki ağ deseni kalksın | F4 | — | Tamam | 446b7a0 |
| 2 | Emojiler kalksın | F4 (otomatik yasak testi) | — | Tamam | 446b7a0 |
| 3 | Tek lacivert (#003366), #1565C0 hiçbir yerde | F4 (otomatik yasak testi) | — | Tamam | 446b7a0 |
| 4 | Yazı ölçeği 6 kademe | F4 | — | Tamam | 446b7a0 |
| 5 | Web fontu her cihazda aynı; Caveat ve Georgia kalksın | F4 | — | Tamam | 446b7a0 |
| 6 | Kayarken beliren animasyonlar kalksın | F4 | — | Tamam | 446b7a0 |

### Sayfa uzunluğu ve boşluk

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | Ana sayfa masaüstünde ~4.000 px | F5 · F7 (ölçüm) | — | Bekliyor | |
| 2 | Bölüm boşlukları 48–64 px, zemin rengiyle ayrım | F4 | — | Tamam | 446b7a0 |
| 3 | İç sayfa başlığı ince şerit + breadcrumb | F4 | — | Tamam | 94e4302 |

### Ana sayfa

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | Üyelik bandı; sitede üyelik sayfası | F5 · F6 (form) | — | Sürüyor (F5 bant ve sayfa hazır; form F6) | 214773b |
| 2 | Aynı duyuru iki kez çıkmasın | F2 (tek kayıt modeli) · F3 (mükerrer işareti) · F5 | — | Tamam | f263523 |
| 3 | Bağış eylemi tek isim, tek sayfa. Güncellendi (Efe, 2026-11-29): genel bağış `/destek-ol`, burs bağışı `/burs/burs-ver`; iki sayfa aynı taahhüt + hesap bileşenini kullanır (SPEC §4) | F5 | — | Sürüyor (F5 sayfaları hazır; taahhüt formu F6) | 214773b |

### İç sayfalar

| No | Madde | Faz | Müşteri girdisi | Durum | Commit |
|---|---|---|---|---|---|
| 1 | Burs sayfası iskeleti (şartlar, süre, takvim, süreç, yükümlülükler, SSS) | F2 (`pages`, `faqs`) · F5 | ★ Burs süreci bilgileri | Sürüyor (F2 altyapısı hazır) | fe7391a |
| 2 | Burs dili sadeleşsin, sayı verilmesin | F5 · İçerik | — | Bekliyor | |
| 3 | Projeler IBAN'la açılmasın | F5 | — | Tamam | 214773b |
| 4 | Proje isimleri Türkçe; hâlâ yürüyor mu | F3 · İçerik | ★ Türkçe isimler, güncel durum | Sürüyor (F3: 6 proje taslak ve görselsiz aktarıldı, her biri raporda işaretli; Türkçe ad ve durum girilince yayımlanır) | e22dc9b |
| 5 | Bağış penceresi sayfaya taşınsın (`/destek-ol` ve `/burs/burs-ver`, ortak bileşen; SPEC §4) | F5 | — | Sürüyor (F5 sayfaları hazır; taahhüt formu F6) | 214773b |
| 6 | Değerli Mezunlarımız 4–5 sütunlu eşit ızgara, kartın tamamı tıklanır | F4 · F5 | — | Tamam | 214773b |

---

## Liste dışı işler

| İş | Kaynak | Durum | Branch / commit |
|---|---|---|---|
| Canlı site geçici güvenlik düzeltmesi | SPEC Ek A | Hazır, spec-reviewer onaylı. Canlıya yüklemeyi Efe yapacak | `hotfix/security` @ `4a0f2b7`, paket `dist/hotfix-security-20261128.zip` |
| Belge kökü yedek planı | SPEC Ek B | Tamam (`docs/STACK_DECISION_D_E.md` §3.5.1) | — |
| Görsel odak noktası seçimi: F2'deki iki sayı alanı (0–100) "görselin üzerine tıklayarak seç" biçimine çevrilecek | Faz 2 planı onayı (2026-11-28) | F5'te yapılacak | — |
| Kuyruk cron'u: cPanel'de her dakika `php artisan queue:work --stop-when-empty` (medya WebP dönüşümleri ve kuyruktaki diğer işler). **Ek şart:** bir görselin WebP dönüşümü henüz üretilmemişse ön yüz orijinal görseli gösterir, kırık görsel olmaz. Altyapı F2'de: `HasCoverImage::coverUrl()` üretilmemiş dönüşümde orijinale düşer (`CoverImageTest`). F4/F5 görsel bileşenleri URL'yi yalnız bu yöntemle alır; `srcset`'e yalnız üretilmiş genişlikler girer | Faz 2 Görev 1 raporu (2026-11-28) | F7 yayın planına eklenecek | — |
| MFA sıfırlama ekranı: Süper Admin, cihazını kaybeden bir kullanıcının MFA'sını panelden sıfırlayabilsin (gizli anahtar ve kurtarma kodları silinir, kullanıcı bir sonraki girişte yeniden kurar; işlem kaydına yazılır, gizli değerler yazılmaz) | Faz 2 Görev 2 onayı (2026-11-28) | F7 güvenlik sertleştirmesine eklenecek | — |
| Sunucu PHP yükleme sınırları: `upload_max_filesize` ve `post_max_size` en az 64M (bülten PDF'i 20 MB, belge 50 MB; panelin geçici yükleme sınırı F2'de 50 MB'a çıkarıldı). cPanel "MultiPHP INI Editor" ya da `.user.ini` ile | Faz 2 Görev 8 raporu (2026-11-28) | F7 yayın kontrol listesine eklenecek | — |
| Zamanlanmış işler: `model:prune` (saklama süresi dolan başvurular) ve `mumder:prune-exports` (7 günden eski dışa aktarım dosyaları; başvuru verisi içerir) günlük çalışır; cPanel'de `schedule:run` cron'u her dakika | Faz 2 Görev 10 (2026-11-28) | F7 yayın planına eklenecek (kuyruk cron'uyla birlikte) | — |
| KVKK metni, saklama süresi girilmeden yayımlanamasın (`{{KVKK_SAKLAMA_SURESI}}` yer tutucusu dolmadan "Yayınla" kapalı) | FORMS_PLAN §5 · Faz 2 Görev 10 | F6'da form açılışıyla yapılacak | — |
| Zamanlanmış işler (ek): `activitylog:clean` günlük, işlem kayıtları 365 gün saklanır (Efe onayı, 2026-11-29) | Faz 2 son inceleme (2026-11-29) | F7 yayın planına eklenecek (`schedule:run` cron'u kapsar) | `adfbf8d` |
| Onaylanmış üyelik başvuruları saklama süresi dolunca silinmez (Efe onayı, 2026-11-29); üye kaydının saklama süresi üye sistemiyle belirlenecek | Faz 2 son inceleme (2026-11-29) | F6'da karara bağlanacak | `adfbf8d` |
| Zengin metin: hizalama düğmeleri editörden kaldırılacak (temizleyici hizalamayı siliyor) | Faz 2 son inceleme (2026-11-29) | Tamam (hizalama, kod bloğu, dosya ekleme ve tablo birleştirme düğmeleri kapalı; ortak `RichBody` alanı) | `2cde387` |
| Eski içerik aktarımı: blok öğeleri açılırken kelimeler birleşiyor (`<div>a</div><div>b</div>` → "ab"); aktarım HTML'i temizlemeden önce normalleştirmeli, temizleyici test ile düzeltilmeli. Ayrılmış kök slug'lar aktarımda da doğrulanmalı | Faz 2 son inceleme (2026-11-29) | Tamam (temizleyici blok sonlarına boşluk bırakır; aktarım sayfa oluşturmaz, yalnız mevcut sayfaların gövdesini doldurur, kök slug çakışması olamaz) | `15c301b` |
| Galeri kalıcı silinince bağlı haberlerin galeri bağı uyarısız boşalıyor; sayfa/kurul korumasının aynısı eklenecek. Toplu kurul uyarısında tekil/çoğul düzeltmesi | Faz 2 son inceleme (2026-11-29) | Tamam (tekil ve toplu kalıcı silme bağlı haber varken engellenir; kurul uyarısı tekil/çoğul) | `2cde387` |
| İçerik başına OG görseli ve kapak WebP kabul ediyor; OG görseli WebP orijinaline düşebilir (sosyal ağlar için JPEG/PNG gerekir) | Faz 2 son inceleme (2026-11-29) | F5 SEO işinde | — |
| `mumder:create-admin` rol atamasını işlem kaydına yazsın | Faz 2 son inceleme (2026-11-29) | F7 güvenlik sertleştirmesinde | — |
| "Neler Sunuyoruz" kart bağlantısı `/` ile başlayan site içi yolu da kabul eder (`//`, `/\` ve tehlikeli şemalar reddedilir); SPEC §2 | Efe kararı (2026-11-29) | Tamam | `79667ad` |
| Türkçe `auth`, `passwords`, `pagination` metinleri laravel-lang 15.39.2 ile hizalandı (paket eklenmedi; SafeUrl mesajı bizim üslubumuzla kaldı) | Efe kararı (2026-11-29) | Tamam | `c377354` |
| Doğrulama mesajlarında alan adları Türkçe olsun ("Password tekrarı eşleşmiyor" → "Parola tekrarı eşleşmiyor"): `lang/tr/validation.php` `attributes` dizisine `password`, `password_confirmation`, `email`, `name` vb. | Efe, panel notları (2026-11-29) | Tamam | `e56b94b` |
| F7: Panel menüsü rol bazlı sadeleşsin. Editör ve diğer roller yalnız işine yarayan bölümleri görür; gruplar mantıklı sırada | Efe, panel notları (2026-11-29) | F7'de yapılacak | — |
| Projelere yayın durumu (taslak/yayında); ilerleme durumu `progress` kolonuna taşınır. Eski siteden gelen projeler taslak olarak aktarılır, görselleri alınmaz | Efe kararı (2026-11-29), Faz 3 planı karar 2 | Tamam | `dc6f48e` |
| F8: Yayına geçişte canlı döküm **boş üretim veritabanına** aktarılır (`migrate --seed` → `storage:link` → `mumder:create-admin` → `mumder:import --dry-run` → rapor kontrolü → `mumder:import`). Staging'deki deneme aktarımları üretime taşınmaz. TurHost adımları (SSH'li ve SSH'siz yol, salt okunur ayrı DB kullanıcısı, `CREATE DATABASE`/`USE` içermeyen döküm) `docs/IMPORT.md` §5'te | Efe kararı (2026-11-29), Faz 3 planı karar 5 | F8 yayın planına eklenecek | — |
| F8 (teslim): Dernek için Türkçe, ekran görüntülü, kısa panel kullanım kılavuzu: haber/etkinlik ekleme, sayfa düzenleme, görsel yükleme, başvuru işleme, MFA kurulumu | Efe, panel notları (2026-11-29) | F8'de teslimle birlikte | — |
| F7 (aktarım, rapor): rapordaki dosya adları Markdown için temizlenmiyor (satır sonu içeren ad tabloyu bozar); yetim listesinde `.htaccess`/`.gitkeep` gibi gizli dosyalar gürültü yapıyor; `uploads` klasörü düz bir dosyaysa yanlış neden yazılıyor; satır yazımı başarısız olunca o satırın eksik görsel ve eşlenmeyen değer bulguları raporda kalıyor; istisna metinleri (kişisel veri içerebilir) rapora giriyor; `admin_*` satır sayısı okunamazsa "Çöken adımlar"a not olarak düşüyor, adım hatası sayılmıyor; önkontrol geçmezse rapor dosyası yazılmıyor | Faz 3 son inceleme (2026-11-29) | F7'de yapılacak | — |
| F7 (aktarım, sağlamlık): dosya adlarında NFC/NFD Unicode normalizasyonu yok (canlıda eksik dosya sayısı yerelle karşılaştırılacak); geçersiz UTF-8'de `hashOf` aynı özeti üretir; `legacy_map` tablosunun varlığı önkontrolde yok; yetki denetimi rolleri açmıyor ve `SELECT … WITH GRANT OPTION` geçiyor; kopyalanmış orijinal tekrar çalıştırmada boyutuyla karşılaştırılmıyor; geri alınan satırın kopyalanmış medya dosyası diskte kalıyor; kaynakta tür Haber→Etkinlik değişirse kopya etkinlik oluşur; ilk mezun kaydı kalıcı silinirse tekrar çalıştırma önceden atlanan ikinci kaydı oluşturur; kurucu satırı sonraki çalıştırmada editörün yazdığı unvanın üstüne yazabilir; yerelde bağlama klasörü yoksa root sahipli oluşur | Faz 3 son inceleme (2026-11-29) | F7'de yapılacak | — |
| F7 (aktarım, kod ve test): iki ayrı metin kaybı denetimi var (`ContentStep::textLost` ve `LegacyHtml::textLost`), birleştirilmeli; ham HTML'de kaçışsız `<` sahte "metin kaybı" işareti verir; "MUMDER" (Ü'süz) büyük harf kuralına takılmıyor; eksik testler: etkinlik için tekrar çalıştırma, `fopen` hatası, sayfa gövdelerinin tekrar çalıştırmada değişmediği, dry-run rapor yolunun klasörü; `FullImportTest`'te sabit `62` ve keyfi `> 100` eşiği | Faz 3 son inceleme (2026-11-29) | F7'de yapılacak | — |
| F7 (zengin metin): boşluk zaten varken de boşluk ekleniyor (`a  b`); boşluk korunan kapların içine düşüyor (`<li>x </li>`), saklanan HTML biraz değişti; `trim`, çift boşluk ve `li`/`td` içindeki `div` için test yok; eklenen boşluklar 2 MB sınırına çok yakın girdiyi sınırın üstüne itebilir | Faz 3 son inceleme (2026-11-29) | F7'de yapılacak | — |
| F7 (güvenlik): eski görsel adresi çözümünde istek yolu için uzunluk sınırı yok (istek sınırlamasıyla birlikte ele alınacak) | Faz 3 son inceleme (2026-11-29) | F7'de yapılacak | — |
| F5 (Faz 4'ten): ana sayfanın tek H1'i belirlenecek (kayan alan başlığı h2; görünür ya da görsel olarak gizli bir H1) | Faz 4 son inceleme (2026-11-30) | Tamam | ce1b453 |
| F5 (Faz 4'ten): haber adresi `Post::url()` içinde elle yazılı (`/medya/haberler/{slug}`); haber rotası kurulunca rota adına geçecek. Vitrindeki `PreviewContent` ana sayfa denetleyicisine taşınacak ya da yeniden yazılacak | Faz 4 (2026-11-30) | Tamam | 6c44039 |
| F5 (Faz 4'ten): JS kapalıyken mega menü, açılır listeler ve mobil çekmece açılmaz (`x-cloak`); alt sayfalara yalnız üst başlığın sayfası ve footer'dan ulaşılır. Üst başlık sayfalarında alt sayfa listesi olacak | Faz 4 bütün inceleme (2026-11-30) | Tamam (gövdesi boş grup sayfası alt sayfa kartlarını listeler; açıklama sayfanın SEO açıklamasından) | 0021f83, d5e48c3 |
| İçerik (Faz 4'ten): başkanın fotoğrafı kaynakta yuvarlak kırpılmış; panelden kare yüklenmeli. Footer'daki kurum tam unvanı ve adresi (`{{KURUM_TAM_UNVANI}}`, `{{KURUM_ADRESI}}`) ayarlardan doldurulmalı; yer tutucuyla yayına çıkılmaz | Faz 4 (2026-11-30) | İçerik (müşteri girdisi ★ adres) | — |
| Inter `cv05` (kuyruklu l) gereksinimi kaldırıldı; Fontsource Inter dosyalarında bu varyant yok | Efe kararı (2026-11-30) | Tamam | ce1b453 |
| Yazı ölçeğine tek ek kademe: `--text-4xl` 56/40 px (Efe onayı 2026-11-30; F5'te SPEC §5 yeni ölçeğiyle büyütüldü), yalnız Sayılarla rakamları ve görselsiz kayan alan başlığı (SPEC §5 14–40 ölçeğinden bilinçli sapma, Efe'nin karakter yönergesi) | Efe yönergesi (2026-11-30) | Tamam | `446b7a0` |
| Tasarım turu (Efe, 2026-12-01: "daha çok şey bekliyorum"): görsel oranı ölçülür; afiş (oran < 1.2) ve çok geniş banner (≥ 2.0) kırpılmadan lacivert zeminde, fotoğraf tam kadraj gösterilir. Hero afişte bölünmüş düzen. Footer dört bölüm. İç sayfa başlığındaki yarım daireler kalktı. Yönetim Kurulu 4 sütun. Neler Sunuyoruz numaralı liste. Kurum logoları renkli. Başkan portresi daire. Plan: `docs/superpowers/plans/2026-12-01-tasarim-turu.md` | Efe yönergesi (2026-12-01) | Tamam | 6930299 … 309ced3 |
| Güvenlik: filament/* 5.12.0 → 5.12.3 (2026-11-28 bildirimleri; CI `composer audit` kırmızıydı) | CI (2026-12-01) | Tamam | 6e31334 |
| İçerik: eski siteden gelen 13 galeri fotoğrafının alt kısmı düz gri (kaynak dosya bozuk): "30. YIL İFTARI" #50, #58, #61, #74, #82, #86, #96, #99; "MÜMDER 30. YIL İFTARI" #152, #158, #162, #167, #171. Ana sayfa seçkisinden otomatik elenir; galeri sayfasında görünür, editör yenisini yüklemeli. Liste: `php artisan mumder:media-dimensions` | Tasarım turu (2026-12-01) | İçerik | 1a835c5 |
| İçerik: "MÜMDER Genel Kurul Duyurusu" kapağı oranı 1.26 olan bir logo görseli; fotoğraf sayılıp kırpılıyor. Kapak olarak gerçek bir fotoğraf ya da afiş yüklenmeli. Bazı anlaşmalı kurumların "logosu" dükkân fotoğrafı | Tasarım turu (2026-12-01) | İçerik | — |
| İçerik: grup sayfası kartlarında açıklama için alt sayfaların SEO açıklaması panelden doldurulmalı (şu an 17 sayfanın hiçbirinde yok) | Tasarım turu (2026-12-01) | İçerik | d5e48c3 |

## Açık noktalar

1. **Rektörler.** Kapandı (2026-11-28): kalıyor. `boards` içinde `type = liste` olan "Rektörlerimiz" kaydı + `board_members`; liste "Marmara Üniversitesi ve MÜMDER" sayfasında (SPEC §2).
2. **Üyelik ve burs formları.** 2026-11-27 kararı "Google Forms'ta kalır" idi. SPEC §2 ve F6 site içi form kuruyor. Yeni karar SPEC'tir.

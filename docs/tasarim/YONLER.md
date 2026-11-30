# MÜMDER — Tasarım yönleri (Faz 4, Görev 1)

**Tarih:** 2026-11-29 · **Kaynak:** SPEC §5 ve §4 · **Plan:** `docs/superpowers/plans/2026-11-29-faz4-tasarim-sistemi.md`

İki yön de SPEC §5'in bütün kısıtları içinde kalır:
- **Renk:** `#003366` tek kurum rengi, ondan türetilmiş 3 ton. Nötrler `#FFFFFF`, `#F5F7FA`, `#1F2933`, `#E4E7EB`. `#1565C0` yok.
- **Font:** Source Serif 4 (başlık) ve Inter (metin).
- **Ölçek:** 14 / 16 / 18 / 24 / 32 / 40 px.
- **Yerleşim:** 4 px tabanlı boşluk, bölümler 48–64 px, içerik en fazla 1200 px.
- **Yasaklar:** dekoratif ikon, emoji, desen, kaydırma animasyonu yok.

Yönler şu dört eksende birbirinden ayrılır: header düzeni, kayan alanın biçimi, bölüm ritmi ve lacivertin kullanım miktarı.

## Referans notları (yalnız yapı)

İlim Yayma Cemiyeti (`iyc.org.tr`) ve İlim Yayma Vakfı (`iyv.org.tr`) 2026-11-29'da masaüstünde incelendi. Metin, görsel ve logo alınmadı.

| Konu | İYC | İYV | MÜMDER'e alınan |
|---|---|---|---|
| Header | Koyu zemin, tek satır: logo solda, 9 başlık, arama, dil | Beyaz zemin, üstte ince renkli şerit, 110 px yükseklik, logo solda, başlıklar sağda | İki biçim de denenir: A şeritli, B tek satır |
| Karşılama | Tam genişlik fotoğraf kaydırıcısı, başlık görselin altına bindirilmiş | Tam genişlik fotoğraf, büyük başlık ve "detaylar" bağlantısı görselin üstünde | A bindirmeli, B görsel ve metin yan yana |
| Bölüm ritmi | Beyaz ve açık gri zeminler sırayla, bölüm başlıkları ortalı | Renkli tam genişlik bantlar, serif başlıklar, dairesel portreler | Zemin sırası; serif başlık |
| Sayılarla | Ortalı başlık altında 4 kalem tek satırda | "İstatistikler" | 4 kalem tek satırda |
| Haber kartı | Görsel + tarih + başlık + ayrı buton | Görsel + başlık + uzun özet + kahverengi buton | Tek kart tipi, buton yok, kartın tamamı tıklanır |
| İç sayfa başlığı | 200 px'lik fotoğraflı bant, başlık bindirilmiş | — | Kullanılmaz; SPEC ince şerit istiyor |
| Kurul sayfası | Fotoğrafsız metin listesi: "görev – AD SOYAD", üyeler virgülle | — | B'de liste düzeni denenir |
| Footer | 4 kolon: kurum, kurumsal, faaliyetler, takip | — | 4 kolon |

**Kaçınılanlar:**
- İYC'deki Instagram bölümü: Revizyon "Ana sayfa 5" ile silindi.
- İYV'deki Didot ve Poppins fontları, kahverengi ikinci renk ve dekoratif arka plan kıvrımları: SPEC §5 bunları yasaklıyor.

## ui-ux-pro-max çıktısı ve neyin alınmadığı

Sorgu: `nonprofit association alumni foundation institutional trustworthy --design-system --variance 2 --motion 1 --density 5`.

| Öneri | Karar |
|---|---|
| Stil "Minimalism & Swiss Style": sade, ızgara tabanlı, yüksek kontrast, işlevsel | Alındı, iki yönün de temeli |
| "Institutional navy + serif headings" | Alındı. Lacivert `#003366` (önerilen `#1E3A5F` değil, SPEC) |
| İkincil renk `#2563EB`, vurgu `#A16207` | Alınmadı. SPEC tek kurum rengi istiyor, ikinci mavi yasak |
| Font Outfit + Work Sans | Alınmadı. SPEC: Source Serif 4 + Inter (Efe onaylı). Outfit eski sitede kaldırılması istenen fontlardan |
| Hareket "Scroll Reveal" | Alınmadı. SPEC yasaklıyor (Revizyon 3. Bölüm · Kimlik 6) |
| Kontrast 4.5:1, görünür odak, hareket azaltma, 375/768/1024/1440 kontrolü | Alındı |

## Ortak kararlar (iki yön)

- **Ana sayfa H1:** Görünmez (`sr-only`) tek H1 "MÜMDER: Marmara Üniversitesi Mezunları Derneği". Kayan alandaki haber başlıkları `h2`, bölüm başlıkları `h2`, kart başlıkları `h3`'tür.
- **Nötrler:**

  | Token | Hex |
  |---|---|
  | `white` | `#FFFFFF` |
  | `surface-muted` | `#F5F7FA` |
  | `ink` | `#1F2933` (beyazda 14.76:1) |
  | `ink-muted` | `#52606D` (beyazda 6.46:1, `#F5F7FA`'da 6.02:1) |
  | `line` | `#E4E7EB` |

- **Yazı kademeleri:**

  | Kademe | Masaüstü | Mobil (< 768 px) | Satır yüksekliği |
  |---|---|---|---|
  | sm | 14 | 14 | 1.6 |
  | base | 16 | 16 | 1.6 |
  | lg | 18 | 18 | 1.6 |
  | xl | 24 | 24 | 1.2 |
  | 2xl | 32 | 28 | 1.2 |
  | 3xl | 40 | 32 | 1.2 |

- **Fontlar:** Inter 400/500/600, Source Serif 4 400/600.
- **İçerik genişliği:** 1200 px. Kenar boşluğu mobilde 16 px, masaüstünde 24 px.
- **Odak halkası:** 2 px `#003366`, 2 px boşluk. Lacivert zeminde beyaz.
- **Geçişler:** 150 ms. Yalnız renk, alt çizgi ve zemin değişir.
- **Yer tutucular:** Sayılarla MÜMDER, Neler Sunuyoruz ve Başkan'dan Mesaj bölümlerinin üstünde küçük "Yer tutucu" etiketi bulunur.
- **Fotoğrafsız kişi:** Yönetim Kurulu'nun 40 güncel üyesinden 12'sinin fotoğrafı yok. Bu kişilerde ad baş harfleri `surface-muted` zemin üzerinde gösterilir.

---

## Yön A — "Kurumsal Lacivert"

**Karakter:** Lacivertin geniş yüzeylerde taşındığı, şeritli ve resmî bir kurum sitesi. İYC'nin bölüm ritmine yakındır.

**Türetilmiş tonlar:**

| Token | Hex | Kullanım | Kontrast |
|---|---|---|---|
| `navy` | `#003366` | Ana renk, butonlar, Sayılarla bandı, üyelik bandı | Beyazda 12.61:1 |
| `navy-dark` | `#00264D` | Hover, üst bilgi şeridi, footer zemini | Beyaz metin 15.17:1 |
| `navy-tint` | `#E8EEF5` | Kamu yararı şeridi zemini; lacivert zeminde ikincil metin | Zemin olarak `ink` 12.63:1; `navy` zeminde metin olarak 10.8:1 |
| `navy-soft` | `#335C85` | Tarih ve etiket metni, ince vurgu çizgileri | Beyazda 6.98:1, `#F5F7FA`'da 6.5:1 |

**Köşe ve gölge:** 4 px. Gölge yok, kartlar 1 px `line` kenarlıklı.

**Header (masaüstü):**
- Üst bilgi şeridi: 36 px, `navy-dark` zemin. Solda telefon ve e-posta, sağda sosyal medya ikonları; metin 14 px, `navy-tint`.
- Ana satır: 76 px, beyaz zemin, alt kenarda 1 px `line`. Sırasıyla logo, 6 başlık (16 px, 500), Üye Ol (çerçeveli), Destek Ol (dolu).
- Hakkımızda mega menüsü: header'ın altında tam içerik genişliğinde beyaz panel. 3 kolon; kolon başlıkları serif 18 px, altındaki bağlantılar 16 px.

**Ana sayfa (SPEC §4 sırası):**

| Bölüm | Zemin | Düzen |
|---|---|---|
| Kayan haber | Görsel | Tam genişlik, masaüstü 480 px, mobil 4:3 görsel. Alttan `navy` → saydam gradyan üstünde sol alt: tarih (14, `navy-tint`), başlık (32 serif, beyaz, 2 satır), özet (16, 1 satır). Sağ altta önceki / "1 / 5" / sonraki / durdur |
| Sayılarla MÜMDER | `navy` | Ortalı başlık (32 serif, beyaz). 4 kalem tek satırda (mobilde 2×2). Rakam 40 serif beyaz, etiket 14 `navy-tint` |
| Son Haberler | Beyaz | Solda başlık (32 serif), sağda "Tüm haberler" bağlantısı. 3 eşit kart: görsel 3:2, tarih (14 `navy-soft`), başlık (18, 600), özet (16 `ink-muted`, 3 satır) |
| Neler Sunuyoruz | `surface-muted` | 3 × 2 görselsiz beyaz kart, üst kenarında 3 px `navy` çizgi. Başlık (18, 600), açıklama (16), ok bağlantısı |
| Başkan'dan Mesaj | Beyaz | Solda 160 px kare fotoğraf, sağda alıntı (24 serif, `navy`), ad (16, 600), unvan (14), "Mesajın tamamı" bağlantısı |
| Kamu yararı şeridi | `navy-tint` | Tek satırlık şerit (`py-6`), metin ortalı, 16 px, sol başta 4 px `navy` dikey çizgi |
| Üyelik bandı | `navy` | Solda başlık (24 serif, beyaz) ve tek satır; sağda beyaz dolu "Üye Ol" |
| Footer | `navy-dark` | 4 kolon: kurum (logo, tam unvan, adres), hızlı linkler, kurumsal, iletişim + sosyal. Alt satırda © ve KVKK/çerez bağlantıları, üstünde 1 px `navy-soft` ayırıcı |

**Yönetim Kurulu:**
- Şerit başlık: `surface-muted` zemin, `py-8`. Üstte breadcrumb (14), H1 (40 serif `navy`), tek satır açıklama (18 `ink-muted`).
- İçerik: önce başkan; geniş yatay kart, solda 200 px kare fotoğraf, sağda ad (24 serif) ve görev.
- Diğer 39 üye: 5 sütunlu eşit kart ızgarası (`lg`'de 4). Kare fotoğraf, ad (16, 600), görev (14 `ink-muted`).

**Mobil (375 px):**
- Üst bilgi şeridi gizlenir. Header 64 px: logo, "Menü" düğmesi, küçük "Destek Ol".
- Kayan alanda metin görselin altına iner, `navy` zeminde.
- Sayılarla 2×2. Kartlar tek sütun.
- Kurul ızgarası 2 sütun.

---

## Yön B — "Akademik Sade"

**Karakter:** Beyaz ağırlıklı, çizgilerle ayrılan, dergi düzenine yakın akademik bir site. Lacivert yazı ve ince vurgularda kullanılır. İYV'nin serif ağırlığını, İYC'nin kurul listesini alır.

**Türetilmiş tonlar:**

| Token | Hex | Kullanım | Kontrast |
|---|---|---|---|
| `navy` | `#003366` | Başlıklar, bağlantılar, dolu buton, footer üst çizgisi | Beyazda 12.61:1 |
| `navy-dark` | `#002952` | Hover | Beyaz metin 14.59:1 |
| `navy-tint` | `#EEF3F8` | Kayan alan metin paneli, üyelik bandı zemini | `ink` 13.22:1, `navy` 11.3:1 |
| `navy-soft` | `#4D7099` | Bölüm etiketi çizgileri, tarih metni | Beyazda 5.13:1, `#F5F7FA`'da 4.78:1, `navy-tint`'te 4.6:1 |

**Köşe ve gölge:** 6 px. Kartlarda kenarlık ve gölge yok. Yalnız açılır menü paneli `0 4px 12px rgba(31,41,51,.08)`.

**Header (masaüstü):**
- Tek satır, 80 px, beyaz zemin, alt kenarda 1 px `line`. Üst bilgi şeridi yok; iletişim bilgisi footer'dadır.
- Sırasıyla logo, 6 başlık (16 px, 500, `ink`; etkin olanın altında 2 px `navy` çizgi), Üye Ol (çerçeveli), Destek Ol (dolu).
- Hakkımızda mega menüsü: açılan başlığın altında 720 px genişliğinde panel. Solda 3 kolonlu bağlantılar, sağda "Hakkımızda" sayfasına giden kısa tanıtım kutusu (`navy-tint`).

**Ana sayfa (SPEC §4 sırası):**

| Bölüm | Zemin | Düzen |
|---|---|---|
| Kayan haber | Beyaz | İçerik genişliğinde ikiye bölünmüş. Solda görsel (7/12, 3:2, köşe 6), sağda `navy-tint` panel (5/12): tarih (14 `navy-soft`), başlık (32 serif `navy`), özet (16, 3 satır), "Haberi oku". Kontroller panelin altında: önceki / "1 / 5" / sonraki / durdur |
| Sayılarla MÜMDER | Beyaz | Solda bölüm etiketi (14, üstünde 24 px `navy-soft` çizgi) ve başlık (32 serif). 4 kalem aralarında dikey `line` ayırıcılarla. Rakam 40 serif `navy`, etiket 14 `ink-muted` |
| Son Haberler | `surface-muted` | Aynı etiket + başlık düzeni. 4 eşit kart, kenarlıksız: görsel 3:2 (köşe 6), tarih, başlık (18 serif, 600), özet (3 satır) |
| Neler Sunuyoruz | Beyaz | Kart yok. 2 kolonlu liste, her kalemin üstünde 1 px `line`; başlık (24 serif) ve açıklama (16). 6 kalem = 3 satır, son satır dengeli |
| Başkan'dan Mesaj | `surface-muted` | Ortalı. Alıntı (24 serif `navy`, en fazla 720 px), altında 96 px yuvarlak fotoğraf, ad ve unvan yan yana |
| Kamu yararı şeridi | Beyaz | Üstte ve altta 1 px `line`. Ortalı küçük etiket "Kamu yararına çalışan dernek" (14 `navy-soft`) ve metin (16) |
| Üyelik bandı | `navy-tint` | Solda başlık (32 serif `navy`) ve tek satır; sağda dolu "Üye Ol" ve metin bağlantısı "Üyelik hakkında" |
| Footer | `surface-muted` | Üstte 4 px `navy` çizgi. 4 kolon, metin `ink`, başlıklar 14 px 600 `navy`. Alt satırda ©, KVKK ve çerez |

**Yönetim Kurulu:**
- Şerit başlık: beyaz zemin, altta 1 px `line`, `py-8`. Breadcrumb (14), H1 (40 serif `navy`), tek satır açıklama.
- İçerik: önce başkan; `navy-tint` kutu içinde 160 px fotoğraf, ad (24 serif) ve görev.
- Diğer üyeler: 3 kolonlu sıkı liste. Her satırda 56 px kare fotoğraf (köşe 6) ya da baş harfler, ad (16, 600) ve görev (14 `ink-muted`); satırlar 1 px `line` ile ayrılır.

**Mobil (375 px):**
- Header 64 px: logo, "Menü", küçük "Destek Ol".
- Kayan alanda görsel üstte, panel altta.
- Sayılarla 2×2; dikey ayırıcılar yatay çizgiye döner.
- Haber kartları tek sütun. Neler Sunuyoruz tek kolon. Kurul listesi tek kolon.

---

## Seçim (30.11.2026)

**Seçilen yön: Yön B "Akademik Sade".** Aşama B'nin değerleri aşağıdaki tablodan ve Yön B bölümünden gelir; burada yazılan değişiklikler Yön B'nin önüne geçer. Yön A'nın üst bilgi şeridi alınmaz.

### Sabit değerler (`@theme`)

| Token | Değer | Not |
|---|---|---|
| `navy` | `#003366` | Ana renk; footer zemini |
| `navy-dark` | `#002952` | Hover |
| `navy-tint` | `#EEF3F8` | Kayan alan paneli, üyelik bandı, mega menü tanıtım kutusu; footer'da ikincil metin (`navy` üzerinde 11.3:1) |
| `navy-soft` | `#4D7099` | Tarih, bölüm etiketi çizgisi; footer'da ayırıcı çizgi |
| `white` | `#FFFFFF` | |
| `surface-muted` | `#F5F7FA` | |
| `ink` | `#1F2933` | |
| `ink-muted` | `#52606D` | |
| `line` | `#E4E7EB` | |
| `danger` | `#B42318` | Yalnız formlar (beyazda 6.6:1) |
| `success` | `#1E6B3A` | Yalnız formlar (beyazda 6.5:1) |
| `--radius-sm` / `--radius-md` | 4px / 6px | Bileşenlerde 6px (`md`) esas; 4px küçük öğeler (etiket, rozet) |
| `--shadow-sm` | `0 4px 12px rgb(31 41 51 / 0.08)` | Yalnız açılır menü panelleri |
| `--font-sans--font-feature-settings` | `"cv05"` | Inter'de kuyruklu küçük "l" ("Üye Ol"da l/I karışmasın, Efe kararı) |

Yazı kademeleri, fontlar, içerik genişliği ve odak halkası "Ortak kararlar" bölümündeki gibidir.

### Yön B'ye göre değişiklikler

1. **Footer lacivert** (Efe kararı; revizyon listesi 3. Bölüm, "footer dahil her yer lacivert"):
   - Zemin `navy` (`#003366`). Yön B'deki 4 px üst çizgi kalkar.
   - Metin ve bağlantılar beyaz; ikincil metin (adres, telif) `navy-tint`; kolon başlıkları 14 px 600 beyaz; ayırıcılar 1 px `navy-soft` (dekoratif çizgi, kontrast şartı yok).
   - Logo `tone="light"`. Odak halkası lacivert zeminde beyaz.
   - Footer'ın hemen üstündeki üyelik bandı `navy-tint` olarak kalır.
2. **Footer menüsü panelden** (Efe kararı): bağlantılar `menu_items` tablosunun `footer` konumundan gelir.
   - Footer menüsü en fazla 2 seviyedir.
   - Alt öğesi olan kök öğe bir kolon olur; kolon başlığı öğenin etiketidir.
   - Alt öğesi olmayan kök öğeler en alt satırda, © yanında listelenir.
   - Varsayılan seed: "Hakkımızda" kolonu (Hakkımızda'nın birinci seviye alt öğeleri: Biz Kimiz, Başkan'dan Mesaj, Yönetim, Kurucularımız ve Önceki Dönem Başkanlarımız, Temsilciliklerimiz, Tüzük ve Raporlar) + alt satırda "Logo ve Basın Kiti", "KVKK", "Çerez Politikası".
   - Önizlemedeki "Kurumsal" adı ve "Hızlı Linkler" kolonu kalkar. Panelden yeni kolon eklenebilir.
   - Kurum kolonu (logo, tam unvan, adres) ve İletişim kolonu (telefon, e-posta, sosyal medya) ayarlardan gelir, menüden değil.
3. **Mega menü tanıtım metni panelden** (Efe kararı): `menu_items` tablosuna isteğe bağlı `description` alanı eklenir (en fazla 200 karakter).
   - Mega menü açan üst düzey öğede doluysa sağdaki `navy-tint` kutuda gösterilir. Öğenin adresi varsa altında "{Etiket} sayfası →" bağlantısı olur.
   - Boşsa kutu basılmaz, panel yalnız kolonlardan oluşur.
   - Varsayılan: Hakkımızda için "Derneğimizin tarihçesi, değerleri, kurulları ve temsilcilikleri."
4. **Üyelik bandında "Üyelik hakkında" bağlantısı yoktur;** yalnız "Üye Ol" butonu.

### Karakter yönergesi (Efe, 30.11.2026)

"Sade" süssüz demek, cansız demek değil. SPEC §5'in yasakları geçerli kalır; karakter tipografi, fotoğraf ve kontrastla kurulur. ui-ux-pro-max'in `editorial-grid-magazine` stilinden alınanlar: asimetrik ızgara, büyük görsel, başlık hiyerarşisi, çekme alıntı (pull quote), bölüm ayırıcıları. Alınmayanlar: kaydırınca beliren animasyon, parallax, drop cap, Playfair/Georgia, mono font.

1. **Cesur serif başlıklar:**
   - Bölüm başlıkları `3xl` (40/32 px), sayfa H1'i `3xl`, Source Serif 4 600, `tracking-tight`.
   - Yeni tek bir gösterim kademesi eklenir: `--text-4xl` 56 px (mobil 40 px), satır yüksekliği 1.05, harf aralığı -0.01em. Yalnız Sayılarla MÜMDER rakamları ve görselsiz slaytın kayan alan başlığı kullanır (görselli slaytta başlık `3xl`). SPEC §5 ölçeğine (14–40) bu tek ek kademe Efe'nin yönergesiyle eklenmiştir.
2. **Fotoğrafa alan:**
   - Kayan alanda görsel 7/12 sütun, masaüstünde 440 px yükseklik; metin paneli 5/12 `navy-tint`, başlık `3xl` (en çok 4 satır). Mobilde görsel üstte tam genişlik. (İlk karar 8/12 + 4/12 idi; 1366 px'te başlık 5 satıra kırıldığı için Görev 9'da değişti.)
   - Kart görselleri 3:2 ve büyük; hover'da görsel `scale-[1.03]` (200 ms, `overflow-hidden` içinde; hareket azaltmada kapalı).
   - Görsel yoksa tipografik kart: `navy` zeminde beyaz serif başlık (öne çıkan kartta `3xl`, varsayılan kartta `2xl`, yatay küçük kartta `xl`), tarih ve özet `navy-tint`. Boş gri kutu yoktur.
3. **Dergi düzeninde haber listesi:**
   - Masaüstünde solda bir büyük öne çıkan haber (7/12: büyük görsel, `2xl` başlık, 3 satır özet), sağda alt alta 3 küçük yatay kart (5/12: solda 4:3 küçük görsel, sağda tarih + `lg` başlık).
   - Tablette öne çıkan üstte, küçükler 2 sütun; mobilde hepsi tek sütun.
4. **Sayılarla MÜMDER, sayfanın en güçlü anı:** `navy-dark` (`#002952`) zemin, rakamlar `4xl` serif beyaz, etiketler 14 px `navy-tint` (geniş harf aralığı, büyük harf değil). Kalemler arasında 1 px `navy-soft` ayırıcı. Bölüm başlığı beyaz `3xl`.
5. **Başkan alıntısı:**
   - Büyük serif alıntı: `2xl` (32/28 px), `navy`, en fazla 760 px, açılış tırnağı serif glif olarak `4xl` `navy-soft` (ikon değil, metin).
   - Altında 64 px yuvarlak fotoğraf, ad (16, 600), unvan (14 `ink-muted`) ve "Mesajın tamamı" bağlantısı.
6. **Geçişler:**
   - Kart, bağlantı ve butonlarda 150–200 ms renk, alt çizgi ve görsel ölçek geçişi.
   - Kart başlığı hover/focus'ta alt çizgi alır; kart odaklanınca bütün kartın çevresinde odak halkası görünür (`focus-within`).
7. **Vitrin kalitesi:** `/_onizleme/bilesenler` müşteriye gösterilecek kalitededir.
   - Üstte gerçek içerikle kurulmuş "Örnek ana sayfa" bileşimi bulunur (header, kayan alan, Sayılarla, dergi düzeni haberler, alıntı, kamu yararı şeridi, üyelik bandı, footer).
   - Altında başlıklı ve düzenli bir bileşen kataloğu yer alır.
   - Geliştirici notu, ham dizi dökümü ya da hizasız örnek yoktur.


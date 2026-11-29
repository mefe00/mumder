# Faz 4 · Tasarım yönleri: ekran görüntüleri ve karşılaştırma

Yön kartlarının ayrıntısı [YONLER.md](YONLER.md) dosyasında. Bu sayfada iki yönün tarayıcı kontrolü, ölçümleri ve ekran görüntüleri var.

## Önizleme adresleri (yalnız yerelde)

`docker compose up` sonrasında açılır. Üretimde ve staging'de 404 döner.

| | Ana sayfa | Yönetim Kurulu |
|---|---|---|
| Yön A, Kurumsal Lacivert | http://127.0.0.1:8090/_onizleme/yon-a | http://127.0.0.1:8090/_onizleme/yon-a/yonetim-kurulu |
| Yön B, Akademik Sade | http://127.0.0.1:8090/_onizleme/yon-b | http://127.0.0.1:8090/_onizleme/yon-b/yonetim-kurulu |

Sayfayı tam genişlikte göstermek için çerçeve sayfası kullanılır:

```
http://127.0.0.1:8090/_onizleme/cerceve/{375|768|1024|1366|1920}?yol=/_onizleme/yon-a
```

## Ekran görüntüleri

Görüntüler Chrome'da çerçeve sayfası üzerinden 1:1 ölçekte alındı. Kayan alan ilk karede durduruldu.

| Görüntü | Yön A | Yön B |
|---|---|---|
| Ana sayfa, 1366 (4 kare, yukarıdan aşağı) | [01](yon-a/ana-1366-01.png) · [02](yon-a/ana-1366-02.png) · [03](yon-a/ana-1366-03.png) · [04](yon-a/ana-1366-04.png) | [01](yon-b/ana-1366-01.png) · [02](yon-b/ana-1366-02.png) · [03](yon-b/ana-1366-03.png) · [04](yon-b/ana-1366-04.png) |
| Ana sayfa, 375 (5 kare) | [01](yon-a/ana-375-01.png) · [02](yon-a/ana-375-02.png) · [03](yon-a/ana-375-03.png) · [04](yon-a/ana-375-04.png) · [05](yon-a/ana-375-05.png) | [01](yon-b/ana-375-01.png) · [02](yon-b/ana-375-02.png) · [03](yon-b/ana-375-03.png) · [04](yon-b/ana-375-04.png) · [05](yon-b/ana-375-05.png) |
| Yönetim Kurulu, 1366 | [01](yon-a/yonetim-kurulu-1366-01.png) · [02](yon-a/yonetim-kurulu-1366-02.png) | [01](yon-b/yonetim-kurulu-1366-01.png) · [02](yon-b/yonetim-kurulu-1366-02.png) |
| Yönetim Kurulu, 375 | [01](yon-a/yonetim-kurulu-375-01.png) · [02](yon-a/yonetim-kurulu-375-02.png) | [01](yon-b/yonetim-kurulu-375-01.png) · [02](yon-b/yonetim-kurulu-375-02.png) |
| Mega menü açık, 1366 | [mega-menu-1366](yon-a/mega-menu-1366.png) | [mega-menu-1366](yon-b/mega-menu-1366.png) |
| Mobil menü açık, 375 | [mobil-menu-375](yon-a/mobil-menu-375.png) | [mobil-menu-375](yon-b/mobil-menu-375.png) · [alt menü açık](yon-b/mobil-menu-alt-375.png) |

## Karşılaştırma

| Eksen | Yön A, Kurumsal Lacivert | Yön B, Akademik Sade |
|---|---|---|
| Header | 36 px lacivert bilgi şeridi + 76 px beyaz menü satırı | Tek satır, 80 px, beyaz |
| Kayan alan | Tam genişlik görsel, metin alttan lacivert geçişin üstünde | Kapsayıcı içinde bölünmüş: solda görsel (7/12), sağda açık lacivert metin paneli |
| Sayılarla MÜMDER | Lacivert bant, beyaz rakamlar, ortalı | Beyaz zemin, başlık solda, rakamlar ince çizgilerle ayrılmış |
| Haber kartları | 3 kart, kenarlıklı, sans başlık | 4 kart, kenarlıksız, serif başlık |
| Hizmetler | 3×2 kart, üstte lacivert çizgi | 2 kolon liste, ince ayraçlar, serif başlık |
| Bölüm ritmi | Lacivert bantlar ile beyaz ve gri bölümler dönüşümlü | Beyaz ve gri dönüşümlü, lacivert yalnız vurgularda |
| Footer | Koyu lacivert zemin, beyaz yazı | Açık gri zemin, üstte 4 px lacivert çizgi |
| Yönetim Kurulu | Başkan kartı + 5 kolon fotoğraflı kart ızgarası | Açık lacivert kutuda başkan + 3 kolon kompakt liste (küçük fotoğraf, isim, görev) |
| Köşe / gölge | 4 px, gölge yok | 6 px, gölge yalnız açılır panellerde |
| Mobil menü | Çekmece, sans başlıklar | Çekmece, serif başlıklar, bulunulan bölüm açık gelir |
| Genel izlenim | Daha kurumsal ve yoğun, lacivert ağırlıklı, İYC'ye yakın | Daha sakin ve okunaklı, beyaz ağırlıklı, İYV'ye yakın |

## Ölçümler (Chrome, 29.11.2026)

| Sayfa | 375 | 768 | 1024 | 1366 |
|---|---|---|---|---|
| Yön A ana sayfa | 5796 px | 4415 px | 3352 px | 3366 px |
| Yön A Yönetim Kurulu | 7840 px | 6065 px | 4787 px | 4022 px |
| Yön B ana sayfa | 6225 px | 4820 px | 3354 px | 3428 px |
| Yön B Yönetim Kurulu | 4965 px | 3210 px | 2453 px | 2349 px |

Tablodaki değerler sayfa yüksekliğidir.

- **Yatay taşma:** 16 sayfa/genişlik kombinasyonunun hiçbirinde yok. Görünüm genişliğini aşan öğe sayısı 0.
- **1024 px header:** iki yönde de tek satır. "Destek Ol" sağ kenarı 985 px.
- **Konsol:** dört sayfada da hata yok.
- **Mobil çekmece butonları:** 343×48 px (dokunma hedefi ≥ 44). Kontrol sırasında 26–28 px'e ezildikleri görüldü, düzeltildi ve teste bağlandı.
- **Ana sayfa yüksekliği:** 1366'da yaklaşık 3400 px, yani hedeflenen ~4000 px'in altında. Sebebi, Sayılarla MÜMDER, Hizmetler ve Başkan'dan Mesaj bölümlerinin kısa yer tutucu metinlerle dolu olması.

## Açık noktalar (seçimden sonra Aşama B'de ele alınacak)

- **Inter'de küçük "l":** "Üye Ol" yazısında "I" gibi okunuyor. Aşama B'de çözülecek: font-feature `cv05` (tek katlı l) ya da başka bir yol.
- **Yön B mega menü tanıtım cümlesi:** "Derneğimizin tarihçesi, değerleri, kurulları ve temsilcilikleri." Önizleme için ajan yazdı, onay gerekiyor.
- **Bilgi şeridi (Yön A):** iletişim bilgileri boş olduğu için yalnız dernek adı görünüyor.
- **Footer "Kurumsal" kolonu:** Hakkımızda menüsünün alt öğelerinden türetiliyor. Ayrı bir menü konumu gerekip gerekmediğine karar verilecek.
- **Haber görselleri:** "İstanbul Takipte haber" kapağı logolu, kırpılmış bir görsel; kep fotoğrafı stok görsel. Bunlar içerik konusu, tasarımla ilgili değil.

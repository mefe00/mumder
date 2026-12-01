# Tasarım turu (2026-12-01)

**Kaynak:** Efe, 2026-12-01: "Fena değil, daha çok şey bekliyorum. Tasarımsal hataları düzelt; araştır, öğren, uygula." İnisiyatif orkestratörde.
**Dal:** `f5/home` · **Süreç:** F5 hafif süreç (vitrin yok, mantık testi, sayfa grubu sonunda inceleme, ekran görüntüleri /tmp altında).

## Bulgular (1366 ve 375 ekran görüntüleri, 24 sayfa)

Araştırma: ui-ux-pro-max (Non-profit → "Storytelling + Trust": gerçek fotoğraf, güven sinyali, net çağrı; gerekli metni kart eşitlemek için kesme). Akran siteler (BÜMED, ODTÜ MD) incelendi: içerik ağırlıkla **afiş**. Tasarımın asıl sorunu afişleri iyi göstermek.

1. **Logo yok.** Header ve footer'da düz "MÜMDER" yazısı var; resmi logo seti (`../images/mümder logo seti`) kullanılmıyor.
2. **Hero'da afiş + üstüne yazı.** Afiş görselinin kendi yazısı başlıkla çakışıyor ("Türk Hava Yolları'nda" ↔ "Ahmet OLMUŞTUR"). Özet karakterle kesiliyor ("hayırlara v...").
3. **Afiş/fotoğraf ayrımı yok.** Görselin oranı bilinmiyor; her yerde aynı çerçeve. Haberler listesinde öne çıkan afiş kartı 640 px boyunda, sağı boş.
4. **Neler Sunuyoruz:** 8 kart, metin uzunlukları çok farklı → yükseklikler dengesiz, satranç tahtası renkler; mobilde 8 dev kart.
5. **Başkan fotoğrafı:** beyaz kart içinde kesik daire yayı, hata gibi görünüyor.
6. **İş birliği kurumları:** ızgara kapsayıcıdan dar, son öğe ortada yalnız, logolar gri ve küçük.
7. **Footer boş:** yalnız yazı-logo, tek kolon link, iletişimde tek LinkedIn ikonu; dernek tam adı, hızlı linkler yok.
8. **İç sayfa başlığı:** sağ altta kesik iki daire (yarım güneş gibi) hata hissi veriyor.
9. **Grup sayfaları boş:** `/hakkimizda`, `/burs` "Bu sayfanın içeriği yakında yayınlanacak" diyor; alt sayfalara giden bir hub olmalı.
10. **Yönetim Kurulu:** 3 sütun büyük kart, sayfa 6.450 px.
11. **Uzunluk:** ana sayfa 1366'da 8.065 px, 375'te 13.528 px (hedef ~4.000 masaüstü).
12. **İçerik (kod dışı):** bazı eski görseller kaynağında yarısı gri (bozuk yükleme). Listesi rapora.

## Görevler

| # | Ajan | Konu | Bağımlılık |
|---|---|---|---|
| T1 | laravel-implementer (worktree) | Görsel boyutları ve yönelimi (`width`, `height` custom property, `coverRatio()`, `isPoster`) + geri doldurma komutu + HomeContent/sayfa verisine oran | — |
| T2 | frontend-implementer | Resmi logo (SVG, açık/koyu), header logosu, footer yeniden tasarımı | — |
| T3 | frontend-implementer | Hero slider: afiş → bölünmüş düzen, fotoğraf → tam kadraj; özet CSS ile kısalır | T1 |
| T4 | frontend-implementer | İç sayfa başlığı, grup hub sayfaları, Yönetim Kurulu ızgarası | — |
| T5 | frontend-implementer | Ana sayfa bölümleri: Neler Sunuyoruz listesi, başkan portresi, kurum logoları, karşılama fotoğrafları yalnız yatay | T1, T3 |
| T6 | frontend-implementer | Kart ve haber düzeni: afiş/fotoğraf çerçeveleri, öne çıkan kart oranı | T1 |

Her dalga sonunda: orkestratör `composer check`, ekran görüntüsü, commit, push. Sayfa grubu sonunda spec-reviewer.

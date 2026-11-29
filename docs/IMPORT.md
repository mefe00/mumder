# Eski site aktarımı (`mumder:import`)

Eski sitenin veritabanını ve dosyalarını yeni siteye aktarır: kişiler ve görevleri, haberler ve etkinlikler, statik sayfalardaki kurumlar, projeler ve sayfa metinleri, eski adreslerin yönlendirmeleri, orijinal görseller.

Temel kurallar:

- **Tekrar çalıştırılabilir.** Aktarılan her kayıt `legacy_map` defterine yazılır. Komut ikinci kez çalışınca deftere kayıtlı satırları atlar. Kopya oluşmaz ve panelde yapılan düzenlemelerin üstüne yazılmaz.
- **Güncelleme yapmaz.** Kaynakta değişen bir satır yeniden yazılmaz, yalnız raporda belirtilir. Panelden silinmiş bir kayıt da yeniden oluşturulmaz.
- **Düzeltme yapmaz.** Yanlış isim, unvan, mükerrer haber ve yazım hataları olduğu gibi aktarılır ve raporda işaretlenir. Düzeltmeyi editör panelden yapar.
- **Eski veriye dokunmaz.** Eski veritabanının kopyası `mumder_legacy` adlı ayrı bir veritabanına yüklenir. Uygulama kullanıcısı orada yalnız `SELECT` yapabilir. Eski site klasörü konteynere salt okunur bağlanır.
- **Kişisel veri git'e girmez.** Dökümler `storage/legacy/` altında, raporlar `storage/app/private/import-reports/` altında durur. İkisi de git dışındadır.

## 1. Kaynağı hazırlama

### Veritabanı

Yerel geliştirmede eski Docker yığınından (konteyner `mumder-db-1`) döküm alınır. Eski konteynere gönderilen tek komut, okuma yapan bir `mariadb-dump --single-transaction` komutudur:

```bash
docker/legacy-db.sh dump-local
# → storage/legacy/dumps/local-YYYYMMDD.sql
```

Canlı sitenin dökümü hosting panelinden alınır ve `storage/legacy/dumps/` altına konur. Her iki durumda yükleme aynıdır:

```bash
docker/legacy-db.sh load storage/legacy/dumps/<döküm>.sql
```

Bu komut `mumder_legacy` veritabanını silip yeniden kurar, dökümü yükler ve `mumder` kullanıcısına yalnız `SELECT` yetkisi verir. Önceki kopya silinir. Yeni veritabanına dokunulmaz.

Bağlantı ayarları `.env` dosyasındaki `LEGACY_DB_*` değişkenleridir. Boş bırakılırsa `DB_*` değerleri kullanılır. Üretimde `LEGACY_DB_USERNAME` ve `LEGACY_DB_PASSWORD` ayrıca verilmelidir. Aksi halde `DB_USERNAME` kullanılır ve bu kullanıcı salt okunur değilse koruma kalkar.

### Site dosyaları

Eski sitenin klasörü (`index.html`, `uploads/`, `image/` ...) `.env` dosyasında gösterilir. Ardından uygulama konteyneri yeniden başlatılır:

```bash
# .env
LEGACY_SITE_PATH=../MÜMDER_17.02.2026/M-MDER_Web

docker compose up -d app
```

Klasör konteynerde `/legacy-site` yoluna salt okunur bağlanır. Komut varsayılan olarak bu yolu okur. Başka bir yol için `--source=/yol` verilir.

## 2. Çalıştırma

Önce kuru çalıştırma yapılır. Veritabanına ve dosya sistemine hiçbir şey yazmaz, yalnız rapor üretir:

```bash
docker compose exec app php artisan mumder:import --dry-run
```

Rapor okunur (bkz. 3. bölüm). Sayılar beklendiği gibiyse gerçek çalıştırma yapılır:

```bash
docker compose exec app php artisan mumder:import
```

Komut önce şemayı denetler. Eski veritabanında beklenen bir tablo ya da kolon yoksa, ya da eşlemesi olmayan yeni bir tablo ya da kolon varsa hiçbir şey yazmadan durur ve farkı listeler.

Çıkış kodu:

- `0`: bütün satırlar aktarıldı, atlandı ya da zaten aktarılmıştı.
- `1`: en az bir satır hata verdi. Hatalı satırlar raporda listelenir, diğer satırlar yine aktarılır. Hata giderildikten sonra komut tekrar çalıştırılabilir. Yalnız eksik kalan satırlar eklenir.

Aktarım sırasında kayıt başına etkinlik günlüğü yazılmaz. Gerçek çalıştırmanın sonunda tek bir özet kaydı yazılır.

## 3. Rapor

Her çalıştırma `storage/app/private/import-reports/YYYYMMDD-HHMMSS[-dry-run].md` dosyasını yazar. Özet tablo konsolda da görünür.

| Bölüm | İçerik | Kim ne yapar |
|---|---|---|
| Özet | Tablo başına kaynak, aktarılan (kuru çalıştırmada "aktarılacak"), zaten aktarılmış, atlanan, hata sayıları; eksik görsel, işaret ve eşlenmeyen değer toplamları | Sayıları beklenenle karşılaştır |
| Eksik görseller | Görseli aktarılamayan kayıtlar ve nedeni: `görsel yok`, `yer tutucu görsel vardı` (placehold.co), `uzak görsel, indirilmedi`, `eksik dosya` | Editör doğru görseli panelden yükler |
| İşaretler | Kayıt başına kontrol notları: revizyon listesindeki bilinen içerik hataları, `Duyuru` başlıklı haberler, saati ya da konumu eksik etkinlik, temizlikte metin kaybı, İngilizce proje adları, yeni metin bekleyen sayfalar | Editör panelde düzeltir |
| Yönetim Kurulu gözden geçirme listesi | Yönetim kurulunun aktarılan sırası ve rolleri | Editör sırayı ve rolleri doğrular |
| Varsayımlar | Kaynakta boş olduğu için varsayılan değer yazılan alanlar (ör. eski başkanlara rol `Başkan`) | Gerekirse düzeltilir |
| Olası mükerrer haberler | Aynı hafta içinde benzer başlıklı haber kümeleri. Kopya adayı haberler panelde "olası kopya" olarak işaretlidir | Editör hangisinin kalacağına karar verir. Silme ya da birleştirme otomatik yapılmaz |
| Eşlenmeyen değerler | Kaynakta dolu olduğu halde yeni sitede yeri olmayan değerler | Gerekirse elle taşınır |
| Eşlenmeyen kaynak | Aktarılmayan statik sayfalar ve nedenleri | Bilgi |
| Aktarılmayan statik içerik | Statik sayfalardan bilerek alınmayan parçalar | Bilgi |
| Yönlendirilmeyen yollar | Yönlendirme yazılmayan eski adresler ve nedenleri | Bilgi |
| Yetim dosyalar | `uploads/` altında eski veritabanının hiç anmadığı dosyalar (test yüklemeleri vb.). Aktarılmaz | Gerekirse elle incelenir |

## 4. Ne nereye gider

- `uyeler` → kişiler (`aktif = 0` olanlar çöpe), fotoğraflar medya kütüphanesine.
- `uyelik_gorev` → kurul üyelikleri, il ve ülke temsilcilikleri, mezunlar, kurucu üye işareti. Aynı kişi birden çok kayıtta geçiyorsa birleştirilmez. Olası aynı kişiler raporda listelenir.
- `icerikler` → haberler (kapak ve galeri ile) ve etkinlikler. Yayın tarihi İstanbul saatiyle gece yarısıdır.
- `kurum.html` → anlaşmalı kurumlar (logolarıyla).
- `Projeler.html` → projeler, **taslak** ve görselsiz.
- `tarihcemiz.html`, `degerlerimiz.html`, `baskanmesaj.html` → mevcut sayfaların gövdesi. Yalnız gövde boşsa ya da hâlâ yer tutucu metinse yazılır.
- Eski sayfa adresleri (`/tarihcemiz.html` ...) → 22 kalıcı (301) yönlendirme. Panelde aynı adres için yönlendirme varsa ona dokunulmaz.
- Eski görsel adresleri (`/uploads/...`, `/image/...`) → aktarılan medyanın yeni adresine 301. Eşleme medya kaydının `legacy_path` bilgisinden yapılır.
- `uploads/_originals/` → `storage/app/private/legacy-originals/` (yalnız gerçek çalıştırmada, yayına açık değil).

## 5. Yayına geçiş

Canlı döküm **boş üretim veritabanına** aktarılır. Staging'de ya da yerelde yapılan deneme aktarımları üretime taşınmaz. Sıra şöyledir:

1. `php artisan migrate --seed`
2. `php artisan mumder:create-admin`
3. Canlı dökümü al, `docker/legacy-db.sh load <döküm>.sql`, `LEGACY_SITE_PATH` ayarla. Üretimde ayrı ve salt okunur bir `LEGACY_DB_USERNAME` ver.
4. `php artisan mumder:import --dry-run`
5. Raporu kontrol et: sayılar, eksik görseller, hatalar. Hata varsa yayına geçme.
6. `php artisan mumder:import`
7. Raporu editöre ver. İşaretler, eksik görseller ve mükerrer adaylar panelden temizlenir.

## Yerel kopyada beklenen sonuç (2026-11-29)

| Tablo | Kaynak | Aktarılan |
|---|---|---|
| `uyeler` | 147 | 147 |
| `uyelik_gorev` | 147 | 148 (bir kişinin iki ayrı başkanlık dönemi iki satır olur) |
| `icerikler` | 22 | 22 (21 haber, 1 etkinlik) |
| `html` | 18 | 18 (9 kurum, 6 proje, 3 sayfa) |
| `redirects` | 22 | 22 |

Eksik görsel 75: 10 eksik dosya (rektörler), 47 yer tutucu, 18 boş. Mükerrer kümeler: 15 ← 16, 17, 18 ve 10 ← 11.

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

Komut önce önkontrolleri yapar. Biri geçmezse hiçbir şey yazmadan durur, farkı ekrana yazar. Bu durumda rapor dosyası oluşmaz. Önkontroller:

- **Şema.** Eski veritabanında beklenen bir tablo ya da kolon yoksa, ya da eşlemesi olmayan yeni bir tablo ya da kolon varsa durur.
- **Salt okunur bağlantı.** Eski veritabanı bağlantısının kullanıcısı o veritabanında yazma yetkisine (INSERT, UPDATE, DELETE, DROP ...) sahipse durur. Bu, `LEGACY_DB_*` boş bırakıldığında `DB_*` değerlerine düşen bağlantının eski veriye yazmasını engeller.
- **Kaynak klasör.** `--source` klasörü yoksa durur.
- **Kurullar.** Yeni veritabanında kurullar (yönetim, denetim, istişare, rektörler) yoksa durur; önce `php artisan db:seed` çalıştırılır.

Çıkış kodu:

- `0`: bütün satırlar aktarıldı, atlandı ya da zaten aktarılmıştı.
- `1`: en az bir satır hata verdi, ya da bir adım çöktü.
  - Hatalı satırlar raporda listelenir, diğer satırlar yine aktarılır.
  - Bir adım bütünüyle çökerse (ör. veritabanı bağlantısı koptu) sonraki adımlar çalıştırılmaz, çünkü öncekilere dayanırlar. Neden raporun "Çöken adımlar" bölümündedir.
  - Hata giderildikten sonra komut tekrar çalıştırılabilir. Yalnız eksik kalan satırlar eklenir.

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
| Atlanan dosyalar | `uploads/` altında güvenlik nedeniyle okunmayan dosyalar (sembolik bağlantı, kaynak klasörün dışına çıkan yol) ve nedeni | Gerekirse elle incelenir |
| Aktarılmayan tablo ve kolonlar | Eski veritabanında bilerek aktarılmayan tablo ve kolonlar, her biri nedeniyle; `admin_*` tablolarının satır sayıları. Her raporda aynıdır | Bilgi |
| Çöken adımlar | Yalnız bir adım bütünüyle durursa görünür: adımın adı ve hata | Hata giderilip komut tekrar çalıştırılır |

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

Bu bölüm, eski siteden yeni bir veritabanına ilk aktarımı anlatır. MÜMDER için içerikler önce demoya aktarılıp editör tarafından gözden geçirilir. Ardından editörün onayladığı demo içerikleri ve bunlara bağlı medya [yayın planına](YAYIN_PLANI.md#içerik-aktarımı-ve-editör-incelemesi) göre üretime alınır.

Üretim TurHost'ta (cPanel) çalışır, orada Docker yoktur. Bu yüzden `docker/legacy-db.sh` ve `LEGACY_SITE_PATH` yalnız yerel geliştirme içindir. Üretimde aynı işi cPanel araçları ve `.env` ayarları yapar.

### Hazırlık

1. **Canlı dökümü al.** phpMyAdmin'de "Dışa aktar" ile, ya da SSH varsa `mariadb-dump --single-transaction` ile. Dökümde `CREATE DATABASE` ve `USE` satırları **olmamalı** (phpMyAdmin'de "CREATE DATABASE / USE ifadesi ekle" seçeneği kapalı). Aksi halde içe aktarma eski canlı veritabanının üstüne yazabilir. Döküm dosyası kişisel veri içerir: git'e girmez, iş bitince sunucudan ve yerelden silinir.
2. **Ayrı bir veritabanı aç.** cPanel → MySQL Veritabanları'nda yeni bir veritabanı (ör. `hesap_mumderlegacy`) ve ayrı bir kullanıcı (ör. `hesap_legacyro`) oluştur. Kullanıcıya bu veritabanında **yalnız SELECT** yetkisi ver. Dökümü önce yetkili bir hesapla bu veritabanına içe aktar, sonra içe aktarmada kullanılan yetkiyi geri al.
3. **Eski site dosyalarını yükle.** Eski sitenin `uploads/`, `image/` ve beş HTML dosyasını (`kurum.html`, `Projeler.html`, `tarihcemiz.html`, `degerlerimiz.html`, `baskanmesaj.html`) yeni sitenin belge kökü **dışında** bir klasöre kopyala (ör. `~/legacy-site`). Eski canlı siteye dokunulmaz, yalnız kopyası alınır.
4. **`.env` ayarları:**

   ```
   LEGACY_DB_HOST=localhost
   LEGACY_DB_DATABASE=hesap_mumderlegacy
   LEGACY_DB_USERNAME=hesap_legacyro
   LEGACY_DB_PASSWORD=...
   ```

### Sıra

SSH varsa komutlar sunucuda çalıştırılır:

1. `php artisan migrate --seed`
2. `php artisan storage:link` (medya adresleri bu bağlantı olmadan 403 verir)
3. `php artisan mumder:create-admin`
4. `php artisan mumder:import --dry-run --source=$HOME/legacy-site`
5. Raporu kontrol et (`storage/app/private/import-reports/`): sayılar yerel kopyadakiyle uyumlu mu, hata ya da çöken adım var mı, eksik dosya sayısı yereldekinden fazla mı. Fazlaysa dosya adlarındaki Türkçe karakterlerin yüklemede bozulup bozulmadığına bak. Sorun varsa yayına geçme.
6. `php artisan mumder:import --source=$HOME/legacy-site`
7. `php artisan queue:work --stop-when-empty` ile görsel dönüşümlerini bitir (cron kurulana kadar elle).
8. Raporu editöre ver. İşaretler, eksik görseller ve mükerrer adaylar panelden temizlenir.

SSH yoksa aktarım yerelde yapılır ve sonuç taşınır:

1. Yerelde boş bir veritabanında `migrate --seed`, canlı dökümle `docker/legacy-db.sh load`, `mumder:import --dry-run`, rapor kontrolü, `mumder:import`.
2. Yeni veritabanının dökümü phpMyAdmin ile üretim veritabanına içe aktarılır. `storage/app/public/` ve `storage/app/private/legacy-originals/` FTPS ile üretimdeki aynı yollara yüklenir.
3. Yönetici hesabı üretimde oluşturulur (yerelde oluşturulan hesap taşınmaz). `storage:link` için barındırma desteğinden yardım istenir ya da deploy betiği bağlantıyı kurar.

### Sonra

- `LEGACY_DB_*` değerlerini `.env`'den sil, eski veritabanı kopyasını ve `~/legacy-site` klasörünü kaldır.
- Eski adreslerin yönlendirmeleri (`/tarihcemiz.html` ...) yeni sitede çalışır. Eski site kapatılmadan önce birkaç adresi tarayıcıda dene.

## Yerel kopyada beklenen sonuç (2026-11-29)

| Tablo | Kaynak | Aktarılan |
|---|---|---|
| `uyeler` | 147 | 147 |
| `uyelik_gorev` | 147 | 148 (bir kişinin iki ayrı başkanlık dönemi iki satır olur) |
| `icerikler` | 22 | 22 (21 haber, 1 etkinlik) |
| `html` | 18 | 18 (9 kurum, 6 proje, 3 sayfa) |
| `redirects` | 22 | 22 |
| `files` | 5 | 5 (`uploads/_originals` altındaki orijinaller) |

Eksik görsel 75: 10 eksik dosya (rektörler), 47 yer tutucu, 18 boş. Mükerrer kümeler: 15 ← 16, 17, 18 ve 10 ← 11.

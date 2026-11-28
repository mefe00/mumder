# MÜMDER

MÜMDER web sitesi ve yönetim paneli. Laravel 13, Filament 5, MariaDB 10.11, Tailwind. Tüm geliştirme Docker içinde yapılır.

## Gereksinimler

- Docker
- Docker Compose (v2)

PHP, Composer ve Node'u makineye kurmak gerekmez; hepsi konteynerlerde çalışır.

## İlk kurulum

```bash
cp .env.example .env
# .env içinde DB_PASSWORD ve DB_ROOT_PASSWORD değerlerini doldurun
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose exec node npm install
```

Ardından uygulama `http://127.0.0.1:8090`, panel `http://127.0.0.1:8090/panel` adresindedir.

## Günlük komutlar

```bash
# Kalite kontrolü: Pint (biçim) + Larastan (statik analiz) + Pest (testler)
docker compose exec app composer check

# Tek tek
docker compose exec app composer lint      # biçim denetimi (düzeltmek için: vendor/bin/pint)
docker compose exec app composer analyse   # Larastan, seviye 6
docker compose exec app composer test      # Pest

# Ön yüz geliştirme sunucusu (node servisi compose ile zaten çalışır)
docker compose up -d node

# Panel kullanıcısı açma
docker compose exec app php artisan make:filament-user
```

GitHub Actions aynı `composer check` komutunu PHP 8.3 ve 8.4 üzerinde çalıştırır.

## Portlar

| Servis | Adres | Not |
| --- | --- | --- |
| Uygulama | `127.0.0.1:8090` | `php artisan serve` |
| Vite | `127.0.0.1:5173` | geliştirme sunucusu |
| MariaDB | yalnız Docker ağı | dışarıya açılmaz |

## Eski yığınla birlikte çalışma

Eski site Docker yığını `8080` portunda çalışır; bu proje `8090` kullanır. İki yığının Compose proje adı farklıdır (bu projede `mumder-v2`), bu yüzden konteyner, ağ ve veritabanı hacimleri birbirine karışmaz. İkisi aynı anda açık olabilir.

## React karşılıkları

| Laravel / Filament | React dünyasındaki karşılığı |
| --- | --- |
| Route (`routes/web.php`) | Next.js route (dosya tabanlı sayfa yolu) |
| Blade bileşeni | React bileşeni |
| Livewire | Sunucuda state tutan bileşen |
| Migration | Şema dosyası (versiyonlu veritabanı değişikliği) |
| Eloquent model | ORM modeli |

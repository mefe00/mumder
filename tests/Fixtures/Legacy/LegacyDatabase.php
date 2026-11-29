<?php

namespace Tests\Fixtures\Legacy;

use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An in-memory copy of the old site's schema (sqlite) behind the "legacy" connection.
 * All names and values here are made up; no real person data lives in the fixtures.
 */
final class LegacyDatabase
{
    private static int $counter = 0;

    /**
     * Rebuilds the "legacy" connection as a fresh sqlite :memory: database holding the five old tables.
     */
    public static function fresh(): Connection
    {
        config(['database.connections.legacy' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]]);

        DB::purge('legacy');

        $schema = Schema::connection('legacy');

        $schema->create('uyeler', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('kaynak_dataset_id', 60);
            $table->string('kaynak_id', 20);
            $table->string('ad_soyad', 191);
            $table->string('slug', 220);
            $table->string('gorsel_yolu', 255);
            $table->longText('biyografi');
            $table->string('ulke', 50)->nullable();
            $table->string('telefon', 50)->nullable();
            $table->string('eposta', 191)->nullable();
            $table->string('twitter_url', 191)->nullable();
            $table->string('instagram_url', 191)->nullable();
            $table->string('facebook_url', 191)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        $schema->create('uyelik_gorev', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('uye_id');
            $table->string('kategori', 30);
            $table->string('unvan', 191)->nullable();
            $table->string('donem', 191)->nullable();
            $table->unsignedInteger('sira_no')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        $schema->create('icerikler', function (Blueprint $table): void {
            $table->increments('id');
            $table->enum('tip', ['Haber', 'Etkinlik']);
            $table->string('baslik', 255);
            $table->longText('ozet_icerik');
            $table->longText('gorseller')->nullable();
            $table->string('baglanti', 500)->nullable();
            $table->date('yayin_tarihi');
            $table->boolean('aktif')->default(true);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        $schema->create('admin_kullanicilar', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('kullanici_adi', 100);
            $table->string('sifre_hash', 255);
            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('basarisiz_giris_sayisi')->default(0);
            $table->timestamp('kilit_bitis')->nullable();
            $table->timestamp('son_giris_tarihi')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        $schema->create('admin_giris_denemeleri', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('ip_adresi', 45);
            $table->string('kullanici_adi', 100);
            $table->boolean('basarili')->default(false);
            $table->timestamp('created_at')->nullable();
        });

        return DB::connection('legacy');
    }

    /**
     * Inserts a row into "uyeler" and returns its id.
     *
     * @param  array<string, mixed>  $overrides
     */
    public static function person(array $overrides = []): int
    {
        $n = ++self::$counter;

        return self::insert('uyeler', [
            'kaynak_dataset_id' => 'yonetim-kurulu',
            'kaynak_id' => 'k'.$n,
            'ad_soyad' => 'Deneme Kişi '.$n,
            'slug' => 'deneme-kisi-'.$n,
            'gorsel_yolu' => '',
            'biyografi' => '',
            'aktif' => 1,
            ...$overrides,
        ]);
    }

    /**
     * Inserts a row into "uyelik_gorev" for the given person and returns its id.
     *
     * @param  array<string, mixed>  $overrides
     */
    public static function role(int $personId, string $kategori, array $overrides = []): int
    {
        return self::insert('uyelik_gorev', [
            'uye_id' => $personId,
            'kategori' => $kategori,
            'unvan' => null,
            'donem' => null,
            'sira_no' => 1,
            ...$overrides,
        ]);
    }

    /**
     * Inserts a row into "icerikler" and returns its id.
     *
     * @param  array<string, mixed>  $overrides
     */
    public static function content(array $overrides = []): int
    {
        $n = ++self::$counter;

        return self::insert('icerikler', [
            'tip' => 'Haber',
            'baslik' => 'Deneme haberi '.$n,
            'ozet_icerik' => '<p>Deneme içeriği '.$n.'</p>',
            'gorseller' => null,
            'baglanti' => null,
            'yayin_tarihi' => '2026-03-07',
            'aktif' => 1,
            ...$overrides,
        ]);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function insert(string $table, array $row): int
    {
        $now = '2026-01-01 00:00:00';

        return (int) DB::connection('legacy')->table($table)->insertGetId([
            ...$row,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}

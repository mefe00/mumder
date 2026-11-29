<?php

namespace App\Import\Legacy;

use Illuminate\Database\Connection;

/**
 * The single source of truth for the old database: every table and column the importer knows about,
 * each either mapped to the new schema or deliberately left behind with a reason. Anything the old
 * database has beyond this list stops the import before it writes a thing.
 */
final class LegacySchema
{
    private const ACCOUNTS = 'ignored:Panel hesapları taşınmaz; mumder:create-admin ve panelden yeniden açılır';

    private const LOGIN_LOG = 'ignored:Eski giriş kaydı; kişisel veri (IP) taşınmaz';

    private const INSTALL_TIME = 'ignored:Eski kurulumun yazıldığı an, içerik tarihi değil';

    /**
     * table => column => 'mapped' | 'ignored:<reason>'
     *
     * @var array<string, array<string, string>>
     */
    public const COLUMNS = [
        'uyeler' => [
            'id' => 'mapped',
            'kaynak_dataset_id' => 'ignored:Yalnız kategori ayrımında (başkan işareti) ve raporda kaynak etiketi olarak kullanılır, kişiye yazılmaz',
            'kaynak_id' => 'ignored:Eski JS kimliği; yalnız raporda iz olarak yazılır',
            'ad_soyad' => 'mapped',
            'slug' => 'ignored:Yeni sitede isimden yeniden üretilir',
            'gorsel_yolu' => 'mapped',
            'biyografi' => 'mapped',
            'ulke' => 'mapped',
            'telefon' => 'mapped',
            'eposta' => 'mapped',
            'twitter_url' => 'mapped',
            'instagram_url' => 'mapped',
            'facebook_url' => 'mapped',
            'aktif' => 'mapped',
            'created_at' => self::INSTALL_TIME,
            'updated_at' => self::INSTALL_TIME,
        ],
        'uyelik_gorev' => [
            'id' => 'mapped',
            'uye_id' => 'mapped',
            'kategori' => 'mapped',
            'unvan' => 'mapped',
            'donem' => 'mapped',
            'sira_no' => 'mapped',
            'created_at' => self::INSTALL_TIME,
            'updated_at' => self::INSTALL_TIME,
        ],
        'icerikler' => [
            'id' => 'mapped',
            'tip' => 'mapped',
            'baslik' => 'mapped',
            'ozet_icerik' => 'mapped',
            'gorseller' => 'mapped',
            'baglanti' => 'mapped',
            'yayin_tarihi' => 'mapped',
            'aktif' => 'mapped',
            'created_at' => self::INSTALL_TIME,
            'updated_at' => self::INSTALL_TIME,
        ],
        'admin_kullanicilar' => [
            'id' => self::ACCOUNTS,
            'kullanici_adi' => self::ACCOUNTS,
            'sifre_hash' => 'ignored:Eski parola özetleri taşınmaz',
            'aktif' => self::ACCOUNTS,
            'basarisiz_giris_sayisi' => self::ACCOUNTS,
            'kilit_bitis' => self::ACCOUNTS,
            'son_giris_tarihi' => self::ACCOUNTS,
            'created_at' => self::ACCOUNTS,
            'updated_at' => self::ACCOUNTS,
        ],
        'admin_giris_denemeleri' => [
            'id' => self::LOGIN_LOG,
            'ip_adresi' => self::LOGIN_LOG,
            'kullanici_adi' => self::LOGIN_LOG,
            'basarili' => self::LOGIN_LOG,
            'created_at' => self::LOGIN_LOG,
        ],
    ];

    /**
     * Every column that is not imported, with the reason, per table. Tables without any are left out.
     *
     * @return array<string, array<string, string>>
     */
    public static function ignoredColumns(): array
    {
        $ignored = [];

        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $column => $decision) {
                if (str_starts_with($decision, 'ignored:')) {
                    $ignored[$table][$column] = trim(substr($decision, strlen('ignored:')));
                }
            }
        }

        return $ignored;
    }

    /**
     * Tables none of whose columns is imported.
     *
     * @return list<string>
     */
    public static function ignoredTables(): array
    {
        return array_values(array_filter(
            array_keys(self::COLUMNS),
            fn (string $table): bool => count(self::ignoredColumns()[$table] ?? []) === count(self::COLUMNS[$table]),
        ));
    }

    /**
     * Row counts of the tables that are not imported at all. A plain COUNT; nothing else is read.
     *
     * @return array<string, int>
     */
    public static function ignoredTableRowCounts(Connection $legacy): array
    {
        $counts = [];

        foreach (self::ignoredTables() as $table) {
            $counts[$table] = $legacy->table($table)->count();
        }

        return $counts;
    }

    /**
     * Compares the legacy database with COLUMNS. An empty list means it matches.
     *
     * @return list<string> Turkish messages naming each missing or unknown table and column
     */
    public static function assertMatches(Connection $legacy): array
    {
        $builder = $legacy->getSchemaBuilder();
        // sqlite has no schema to limit to; on MariaDB the list must stay inside the legacy database.
        $schema = $legacy->getDriverName() === 'sqlite' ? null : $legacy->getDatabaseName();

        $found = array_map(strtolower(...), $builder->getTableListing($schema, schemaQualified: false));
        $messages = [];

        foreach (array_keys(self::COLUMNS) as $table) {
            if (! in_array($table, $found, true)) {
                $messages[] = "Eski veritabanında beklenen tablo yok: {$table}";
            }
        }

        foreach ($found as $table) {
            if (! array_key_exists($table, self::COLUMNS)) {
                $messages[] = "Eski veritabanında eşlemesi olmayan tablo var: {$table}. LegacySchema::COLUMNS'a eklenmeli.";
            }
        }

        foreach (self::COLUMNS as $table => $columns) {
            if (! in_array($table, $found, true)) {
                continue;
            }

            $actual = array_map(strtolower(...), $builder->getColumnListing($table));

            foreach (array_keys($columns) as $column) {
                if (! in_array($column, $actual, true)) {
                    $messages[] = "Eski veritabanında beklenen kolon yok: {$table}.{$column}";
                }
            }

            foreach ($actual as $column) {
                if (! array_key_exists($column, $columns)) {
                    $messages[] = "Eski veritabanında eşlemesi olmayan kolon var: {$table}.{$column}. LegacySchema::COLUMNS'a eklenmeli.";
                }
            }
        }

        return $messages;
    }
}

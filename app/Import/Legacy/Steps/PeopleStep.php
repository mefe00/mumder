<?php

namespace App\Import\Legacy\Steps;

use App\Import\Legacy\ImportContext;
use App\Import\Legacy\LegacyHtml;
use App\Import\Legacy\LegacyMap;
use App\Import\Legacy\LegacyText;
use App\Models\Person;
use App\Support\SafeUrl;
use Throwable;

/**
 * uyeler -> people. Every old row becomes its own person; nobody is merged.
 */
class PeopleStep implements Step
{
    private const TABLE = 'uyeler';

    private const SOCIAL = ['twitter_url' => 'x_url', 'instagram_url' => 'instagram_url', 'facebook_url' => 'facebook_url'];

    public function name(): string
    {
        return 'Kişiler';
    }

    public function run(ImportContext $ctx): void
    {
        $rows = $ctx->legacy()->table('uyeler')->orderBy('id')->get();
        $table = $ctx->report->table(self::TABLE);
        $table->source($rows->count());

        // Only country representatives carry a country, phone and e-mail in the new schema.
        $countryReps = $ctx->legacy()->table('uyelik_gorev')->where('kategori', 'ulke-temsilciligi')->pluck('uye_id')->map(fn (mixed $id): string => (string) $id)->flip();

        $sameKey = [];

        foreach ($rows as $row) {
            $key = LegacyText::personKey((string) $row->ad_soyad);

            if ($key !== '') {
                $sameKey[$key][] = $row;
            }
        }

        foreach ($rows as $row) {
            $id = (string) $row->id;
            $hash = LegacyMap::hashOf((array) $row);
            $lookup = LegacyMap::lookup(self::TABLE, $id, Person::class);

            if ($lookup->exists()) {
                $table->alreadyImported($id, $lookup->sourceChanged($hash));

                continue;
            }

            if ($lookup->isGone()) {
                $table->skipped($id, 'panelden silinmiş, yeniden oluşturulmadı');

                continue;
            }

            $name = (string) $row->ad_soyad;

            if (trim($name) === '') {
                $table->skipped($id, 'isim boş');

                continue;
            }

            try {
                $this->import($ctx, $row, $hash, isset($countryReps[$id]), $sameKey[LegacyText::personKey($name)] ?? []);
            } catch (Throwable $e) {
                $table->failed($id, $e->getMessage());

                continue;
            }

            $table->imported($id);
        }
    }

    /**
     * @param  list<object>  $sameKey  every old row whose name looks the same
     */
    private function import(ImportContext $ctx, object $row, string $hash, bool $countryRep, array $sameKey): void
    {
        $id = (string) $row->id;
        $name = (string) $row->ad_soyad;
        $owner = "{$name} (uyeler #{$id} · {$row->kaynak_dataset_id} · {$row->kaynak_id})";

        $real = $ctx->checkImage($owner, (string) $row->gorsel_yolu);

        $bio = LegacyHtml::toRichText((string) $row->biyografi);

        if ($bio === null) {
            $ctx->report->flag($owner, 'biyografi boş');
        } elseif (LegacyHtml::textLost((string) $row->biyografi, $bio)) {
            $ctx->report->flag($owner, 'biyografide temizlik sırasında metin kaybı olabilir, editör kontrol etmeli');
        }

        $links = [];

        foreach (self::SOCIAL as $column => $target) {
            $value = trim((string) $row->{$column});
            $links[$target] = SafeUrl::clean($value);

            if ($value !== '' && $links[$target] === null) {
                $ctx->report->flag($owner, "geçersiz bağlantı boş bırakıldı ({$column}): {$value}");
            }
        }

        if (LegacyText::isAllCaps($name)) {
            $ctx->report->flag($owner, 'büyük harfli isim, olduğu gibi yazıldı');
        }

        $others = array_values(array_filter($sameKey, fn (object $other): bool => (string) $other->id !== $id));

        if ($others !== []) {
            $list = implode(', ', array_map(fn (object $other): string => "{$other->ad_soyad} (uyeler #{$other->id})", $others));
            $ctx->report->flag($owner, "olası aynı kişi: {$list}; birleştirilmedi");
        }

        if (! $countryRep) {
            foreach (['ulke', 'telefon', 'eposta'] as $column) {
                $value = trim((string) $row->{$column});

                if ($value !== '') {
                    $ctx->report->unmappedValue($owner, $column, $value);
                }
            }
        }

        $ctx->write(function () use ($ctx, $row, $hash, $id, $name, $real, $bio, $links): void {
            $person = Person::create([
                'name' => $name,
                'bio' => $bio,
                'photo_alt' => $real === null ? null : mb_substr($name, 0, 160),
                ...$links,
            ]);

            if ($real !== null) {
                $ctx->attachChecked($person, 'photo', $real, (string) $row->gorsel_yolu, $name);
            }

            if (! (bool) $row->aktif) {
                $person->delete();
            }

            LegacyMap::record(self::TABLE, $id, $person, $hash);
        });
    }
}

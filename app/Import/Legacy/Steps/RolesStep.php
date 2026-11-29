<?php

namespace App\Import\Legacy\Steps;

use App\Enums\RepresentativeScope;
use App\Import\Legacy\ImportContext;
use App\Import\Legacy\KnownIssues\PeopleIssues;
use App\Import\Legacy\LegacyMap;
use App\Import\Legacy\LegacyText;
use App\Import\Legacy\TermParser;
use App\Models\Alumnus;
use App\Models\Board;
use App\Models\BoardMember;
use App\Models\Person;
use App\Models\Representative;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * uyelik_gorev -> board_members, representatives, alumni and people.is_founder, by category.
 */
class RolesStep implements Step
{
    private const TABLE = 'uyelik_gorev';

    private const PRESIDENT_DATASET = 'yonetim-kurulu.presidentData';

    /** Category => [board slug, label of the chair title or null]. Boards that keep the old title as the role. */
    private const TITLED_BOARDS = [
        'yonetim-kurulu' => ['yonetim-kurulu', null],
        'denetim-kurulu' => ['denetim-kurulu', 'Denetim Kurulu Başkanı'],
        'istisare' => ['istisare-kurulu', 'İstişare Heyeti Başkanı'],
    ];

    private const CATEGORIES = [
        'yonetim-kurulu', 'denetim-kurulu', 'istisare', 'eski-baskanlar', 'rektorlerimiz',
        'kurucu-uyeler', 'il-temsilciligi', 'ulke-temsilciligi', 'eski-mezunlarimiz',
    ];

    /** @var array<string, int> */
    private array $boardIds = [];

    /** @var array<string, true> person keys that already got an alumni row in this run */
    private array $alumni = [];

    public function name(): string
    {
        return 'Görevler';
    }

    public function run(ImportContext $ctx): void
    {
        $this->boardIds = Board::query()->pluck('id', 'slug')->all();
        $this->alumni = [];

        $people = $ctx->legacy()->table('uyeler')->get()->keyBy(fn (object $row): string => (string) $row->id);
        $rows = $ctx->legacy()->table('uyelik_gorev')->orderBy('id')->get();
        $table = $ctx->report->table(self::TABLE);
        $table->source($rows->count());

        foreach ($rows as $row) {
            $id = (string) $row->id;
            $category = (string) $row->kategori;

            if (! in_array($category, self::CATEGORIES, true)) {
                $table->skipped($id, "bilinmeyen kategori: {$category}");

                continue;
            }

            $person = $people->get((string) $row->uye_id);
            $owner = ($person->ad_soyad ?? "uye_id {$row->uye_id}")." (uyelik_gorev #{$id} · {$category})";
            $hash = LegacyMap::hashOf((array) $row);

            try {
                $this->handle($ctx, $row, $person, $category, $owner, $hash);
            } catch (Throwable $e) {
                $table->failed($id, $e->getMessage());
            }
        }
    }

    private function handle(ImportContext $ctx, object $row, ?object $person, string $category, string $owner, string $hash): void
    {
        $table = $ctx->report->table(self::TABLE);
        $id = (string) $row->id;

        // Founders leave no row of their own: the ledger entry points at the person.
        $targetClass = $category === 'kurucu-uyeler' ? Person::class : $this->targetClass($category);

        // The first part of a split term decides for the whole line; later parts are looked up in their own right.
        $terms = in_array($category, ['eski-baskanlar', 'rektorlerimiz'], true) ? TermParser::parse($row->donem === null ? null : (string) $row->donem) : null;
        $terms = $this->orderedTerms($terms);
        $parts = $terms ?? [[null, null]];

        $new = [];

        foreach ($parts as $index => $term) {
            $key = $index === 0 ? $id : $id.'#'.($index + 1);
            $lookup = LegacyMap::lookup(self::TABLE, $key, $targetClass);

            if ($lookup->exists()) {
                $table->alreadyImported($key, $lookup->sourceChanged($hash));
            } elseif ($lookup->isGone()) {
                $table->skipped($key, 'panelden silinmiş, yeniden oluşturulmadı');
            } else {
                $new[$key] = $term;
            }
        }

        if ($new === []) {
            return;
        }

        $resolved = $person === null ? null : $ctx->resolve('uyeler', (string) $row->uye_id, Person::class);

        if ($resolved === null) {
            foreach (array_keys($new) as $key) {
                $table->skipped($key, "kişi aktarılmamış (uye_id {$row->uye_id})");
            }

            return;
        }

        $context = ['row' => $row, 'person' => $person, 'category' => $category, 'owner' => $owner, 'hash' => $hash];

        $this->reportKnownIssues($ctx, $row, $person, $owner);
        $this->reportTerm($ctx, $row, $category, $owner, $terms);

        if ($category === 'kurucu-uyeler') {
            $this->import($ctx, (string) array_key_first($new), fn () => $this->founder($ctx, $context, $resolved));

            return;
        }

        foreach ($new as $key => $term) {
            $this->import($ctx, (string) $key, fn () => $this->build($ctx, $context, $resolved, $key, $term));
        }
    }

    /**
     * Runs the preparation (reports, nothing written) and then the write, counting the row as imported.
     *
     * @param  callable(): ?callable  $prepare  returns the write closure, or null when the row was skipped
     */
    private function import(ImportContext $ctx, string $key, callable $prepare): void
    {
        $table = $ctx->report->table(self::TABLE);

        try {
            $write = $prepare();

            if ($write === null) {
                return;
            }

            $ctx->write($write);
        } catch (Throwable $e) {
            $table->failed($key, $e->getMessage());

            return;
        }

        $table->imported($key);
    }

    /**
     * @param  array<string, mixed>  $c
     */
    private function founder(ImportContext $ctx, array $c, Model|true $person): callable
    {
        $row = $c['row'];
        $title = trim((string) $row->unvan);
        $plain = $title === '' || LegacyText::lower($title) === LegacyText::lower('Kurucu Üye');

        // People have no order field, so a founder's sira_no has nowhere to go; say so once instead of dropping it.
        if ((int) $row->sira_no !== 0) {
            $ctx->report->note('Varsayımlar', 'kurucu-uyeler: sira_no aktarılmadı; kişilerin sıra alanı yok, kurucuların sırası panelden verilir.');
        }

        return function () use ($person, $plain, $title, $c): void {
            assert($person instanceof Person);

            $person->update(['is_founder' => true, ...($plain ? [] : ['title' => $title])]);

            LegacyMap::record(self::TABLE, (string) $c['row']->id, $person, $c['hash']);
        };
    }

    /**
     * Reports and builds what a role row needs. Returns the write closure, or null when the row is skipped.
     *
     * @param  array<string, mixed>  $c
     * @param  array{0: ?int, 1: ?int}  $term
     */
    private function build(ImportContext $ctx, array $c, Model|true $person, string $key, array $term): ?callable
    {
        $row = $c['row'];
        $category = $c['category'];
        $owner = $c['owner'];
        $unvan = trim((string) $row->unvan);
        $sort = (int) $row->sira_no;
        if (isset(self::TITLED_BOARDS[$category]) || in_array($category, ['eski-baskanlar', 'rektorlerimiz'], true)) {
            return $this->boardMember($ctx, $c, $person, $key, $term, $unvan, $sort);
        }

        if ($category === 'eski-mezunlarimiz') {
            return $this->alumnus($c, $person, $key, $unvan, $sort, $ctx);
        }

        return $this->representative($ctx, $c, $person, $key, $unvan, $sort);
    }

    /**
     * @param  array<string, mixed>  $c
     * @param  array{0: ?int, 1: ?int}  $term
     */
    private function boardMember(ImportContext $ctx, array $c, Model|true $person, string $key, array $term, string $unvan, int $sort): callable
    {
        $category = $c['category'];
        $owner = $c['owner'];

        if (isset(self::TITLED_BOARDS[$category])) {
            [$slug, $chairTitle] = self::TITLED_BOARDS[$category];
            $role = $unvan;
            $chair = $category === 'yonetim-kurulu'
                ? (string) $c['person']->kaynak_dataset_id === self::PRESIDENT_DATASET
                : ($chairTitle !== null && LegacyText::lower($unvan) === LegacyText::lower($chairTitle));

            if ($chair && $category === 'yonetim-kurulu') {
                $sort = 0;
            }

            if ($role === '') {
                $role = 'Üye';
                $ctx->report->flag($owner, "unvan boş, rol 'Üye' yazıldı");
            }
        } elseif ($category === 'eski-baskanlar') {
            $slug = 'yonetim-kurulu';
            $role = 'Başkan';
            $chair = true;
            $ctx->report->note('Varsayımlar', "eski-baskanlar: kaynakta rol yok, 'Başkan' yazıldı, yönetim kurulu başkanı olarak işaretlendi.");

            if ($unvan !== '') {
                $ctx->report->unmappedValue($owner, 'unvan', $unvan);
            }
        } else {
            $slug = 'rektorlerimiz';
            $role = 'Rektör';
            $chair = false;

            if ($unvan !== '' && LegacyText::lower($unvan) !== LegacyText::lower($role)) {
                $ctx->report->unmappedValue($owner, 'unvan', $unvan);
            }
        }

        $attributes = [
            'person_id' => $person instanceof Model ? $person->getKey() : null,
            'board_id' => $this->boardIds[$slug],
            'role' => $role,
            'is_chair' => $chair,
            'term_start' => $term[0],
            'term_end' => $term[1],
            'sort_order' => $sort,
        ];

        return function () use ($attributes, $key, $c): void {
            LegacyMap::record(self::TABLE, $key, BoardMember::create($attributes), $c['hash']);
        };
    }

    /**
     * @param  array<string, mixed>  $c
     */
    private function alumnus(array $c, Model|true $person, string $key, string $unvan, int $sort, ImportContext $ctx): ?callable
    {
        $personKey = (string) $c['row']->uye_id;

        $exists = isset($this->alumni[$personKey])
            || ($person instanceof Model && Alumnus::withTrashed()->where('person_id', $person->getKey())->exists());

        if ($exists) {
            $ctx->report->table(self::TABLE)->skipped($key, 'kişinin mezun kaydı zaten var');

            return null;
        }

        $this->alumni[$personKey] = true;

        return function () use ($person, $key, $unvan, $sort, $c): void {
            assert($person instanceof Person);

            LegacyMap::record(self::TABLE, $key, Alumnus::create([
                'person_id' => $person->getKey(),
                'current_position' => $unvan === '' ? null : $unvan,
                'is_featured' => true,
                'sort_order' => $sort,
            ]), $c['hash']);
        };
    }

    /**
     * @param  array<string, mixed>  $c
     */
    private function representative(ImportContext $ctx, array $c, Model|true $person, string $key, string $unvan, int $sort): ?callable
    {
        $owner = $c['owner'];
        $phone = null;
        $email = null;

        if ($c['category'] === 'il-temsilciligi') {
            $scope = RepresentativeScope::Province;
            $location = $this->provinceOf($unvan);

            if ($location === null) {
                $location = $unvan;
                $ctx->report->flag($owner, "il adı unvandan ayrılamadı, unvan konum olarak yazıldı: {$unvan}");
            }
        } else {
            $scope = RepresentativeScope::Country;
            $location = trim((string) $c['person']->ulke);
            $phone = trim((string) $c['person']->telefon) ?: null;
            $email = trim((string) $c['person']->eposta);

            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $ctx->report->flag($owner, "geçersiz e-posta boş bırakıldı: {$email}");
                $email = null;
            }

            $email = $email === '' ? null : $email;

            if ($unvan !== '') {
                $ctx->report->unmappedValue($owner, 'unvan', $unvan);
            }

            if ($location === '') {
                $ctx->report->table(self::TABLE)->skipped($key, 'ülke adı boş');

                return null;
            }
        }

        if ($location === '') {
            $ctx->report->table(self::TABLE)->skipped($key, 'unvan boş, konum belirlenemedi');

            return null;
        }

        return function () use ($person, $scope, $location, $phone, $email, $sort, $key, $c): void {
            assert($person instanceof Person);

            LegacyMap::record(self::TABLE, $key, Representative::create([
                'scope' => $scope,
                'location_name' => $location,
                'person_id' => $person->getKey(),
                'contact_phone' => $phone,
                'contact_email' => $email,
                'sort_order' => $sort,
            ]), $c['hash']);
        };
    }

    /**
     * Known problems of the old data (revision list), reported once per role row.
     */
    private function reportKnownIssues(ImportContext $ctx, object $row, object $person, string $owner): void
    {
        $subject = (object) [...(array) $row, 'ad_soyad' => $person->ad_soyad];

        foreach (PeopleIssues::rules() as $rule) {
            if (! ($rule['match'])($subject)) {
                continue;
            }

            if (isset($rule['section'])) {
                $ctx->report->note($rule['section'], "Revizyon: {$rule['ref']}: {$rule['message']}");
                $ctx->report->note($rule['section'], "{$person->ad_soyad} · ".trim((string) $row->unvan));
            } else {
                $ctx->report->flag($owner, $rule['message'], $rule['ref']);
            }
        }
    }

    /**
     * "Balıkesir İl Temsilcisi" gives "Balıkesir"; anything else gives null.
     */
    private function provinceOf(string $unvan): ?string
    {
        // Turkish lowercase keeps the length, so the cut points of the lowercase text fit the original.
        if (preg_match('/^(.+?)\s+il\s+temsilcisi$/u', LegacyText::lower($unvan), $m) !== 1) {
            return null;
        }

        return trim(mb_substr($unvan, 0, mb_strlen($m[1])));
    }

    /**
     * Reports a term text that could not be split into years (once per source row). Categories that
     * keep no term have nowhere to put a filled "donem", so it goes to the unmapped values.
     *
     * @param  list<array{0: ?int, 1: ?int}>|null  $terms
     */
    private function reportTerm(ImportContext $ctx, object $row, string $category, string $owner, ?array $terms): void
    {
        $text = trim((string) $row->donem);

        if (! in_array($category, ['eski-baskanlar', 'rektorlerimiz'], true)) {
            if ($text !== '') {
                $ctx->report->unmappedValue($owner, 'donem', $text);
            }

            return;
        }

        if ($terms !== null) {
            return;
        }

        $ctx->report->flag($owner, $text === '' ? 'dönem boş' : "dönem ayrıştırılamadı: {$text}");
    }

    /**
     * A range that ends before it starts cannot be stored; the whole text is then treated as unparseable.
     *
     * @param  list<array{0: ?int, 1: ?int}>|null  $terms
     * @return list<array{0: ?int, 1: ?int}>|null
     */
    private function orderedTerms(?array $terms): ?array
    {
        foreach ($terms ?? [] as [$start, $end]) {
            if ($end !== null && $end < $start) {
                return null;
            }
        }

        return $terms;
    }

    /**
     * @return class-string<Model>
     */
    private function targetClass(string $category): string
    {
        return match ($category) {
            'il-temsilciligi', 'ulke-temsilciligi' => Representative::class,
            'eski-mezunlarimiz' => Alumnus::class,
            default => BoardMember::class,
        };
    }
}

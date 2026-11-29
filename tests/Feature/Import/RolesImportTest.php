<?php

use App\Enums\RepresentativeScope;
use App\Import\Legacy\ImportPipeline;
use App\Import\Legacy\Steps\PeopleStep;
use App\Import\Legacy\Steps\RolesStep;
use App\Import\Legacy\Steps\Step;
use App\Models\Alumnus;
use App\Models\Board;
use App\Models\BoardMember;
use App\Models\Person;
use App\Models\Representative;
use Database\Seeders\BoardsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\Fixtures\Legacy\LegacyDatabase;
use Tests\Fixtures\Legacy\LegacySite;

function bindPeopleAndRolesPipeline(): void
{
    app()->instance(ImportPipeline::class, new class extends ImportPipeline
    {
        /** @return list<Step> */
        public function steps(): array
        {
            return [new PeopleStep, new RolesStep];
        }
    });
}

function rolesReport(bool $dry = false): string
{
    $disk = Storage::disk('local');
    $files = collect($disk->allFiles('import-reports'))
        ->filter(fn (string $file): bool => str_ends_with($file, '-dry-run.md') === $dry)
        ->sort()
        ->values();

    return (string) $disk->get((string) $files->last());
}

function rolesSection(string $markdown, string $heading): string
{
    return preg_match('/^## '.preg_quote($heading, '/').'\n(.*?)(?=\n## |\z)/ms', $markdown, $m) === 1 ? $m[1] : '';
}

function boardId(string $slug): int
{
    return (int) Board::query()->where('slug', $slug)->value('id');
}

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    LegacyDatabase::fresh();
    $this->seed(BoardsSeeder::class);
    Activity::query()->delete();
    $this->source = LegacySite::make();
    bindPeopleAndRolesPipeline();

    $this->run = fn (array $options = []) => $this->artisan('mumder:import', ['--source' => $this->source, ...$options]);
});

it('marks the president of the board as chair and puts him first', function () {
    $president = LegacyDatabase::person(['ad_soyad' => 'Başkan Örnek', 'kaynak_dataset_id' => 'yonetim-kurulu.presidentData']);
    LegacyDatabase::role($president, 'yonetim-kurulu', ['unvan' => 'MÜMDER BAŞKANI', 'sira_no' => 5]);
    $head = LegacyDatabase::person(['ad_soyad' => 'Birim Başkanı Örnek', 'kaynak_dataset_id' => 'yonetim-kurulu.membersData']);
    LegacyDatabase::role($head, 'yonetim-kurulu', ['unvan' => 'Burs ve Muhasebe Birim Başkanı', 'sira_no' => 2]);

    ($this->run)()->assertExitCode(0);

    $chair = BoardMember::query()->where('role', 'MÜMDER BAŞKANI')->firstOrFail();
    $unit = BoardMember::query()->where('role', 'Burs ve Muhasebe Birim Başkanı')->firstOrFail();

    expect($chair->is_chair)->toBeTrue()
        ->and($chair->sort_order)->toBe(0)
        ->and($chair->board_id)->toBe(boardId('yonetim-kurulu'))
        ->and($chair->term_start)->toBeNull()
        ->and($chair->term_end)->toBeNull()
        ->and($chair->person->name)->toBe('Başkan Örnek')
        ->and($unit->is_chair)->toBeFalse()
        ->and($unit->sort_order)->toBe(2);
});

it('lists every board member in the review list with name and role', function () {
    $a = LegacyDatabase::person(['ad_soyad' => 'Üye Bir']);
    LegacyDatabase::role($a, 'yonetim-kurulu', ['unvan' => 'Sayman']);
    $b = LegacyDatabase::person(['ad_soyad' => 'Üye İki']);
    LegacyDatabase::role($b, 'denetim-kurulu', ['unvan' => 'Denetçi']);

    ($this->run)()->assertExitCode(0);

    $list = rolesSection(rolesReport(), 'Yönetim Kurulu gözden geçirme listesi');

    expect($list)->toContain('Üye Bir · Sayman', '2. Bölüm · İçerik 1')
        ->and($list)->not->toContain('Üye İki');
});

it('chairs the audit board and the advisory board by their chair titles', function () {
    $a = LegacyDatabase::person();
    LegacyDatabase::role($a, 'denetim-kurulu', ['unvan' => 'Denetim Kurulu Başkanı']);
    $b = LegacyDatabase::person();
    LegacyDatabase::role($b, 'denetim-kurulu', ['unvan' => 'Denetim Kurulu Üyesi']);
    $c = LegacyDatabase::person();
    LegacyDatabase::role($c, 'istisare', ['unvan' => 'İstişare Heyeti Başkanı']);

    ($this->run)()->assertExitCode(0);

    expect(BoardMember::query()->where('board_id', boardId('denetim-kurulu'))->where('is_chair', true)->count())->toBe(1)
        ->and(BoardMember::query()->where('board_id', boardId('denetim-kurulu'))->count())->toBe(2)
        ->and(BoardMember::query()->where('board_id', boardId('istisare-kurulu'))->where('is_chair', true)->count())->toBe(1);
});

it('splits a former president term text into one row per term', function () {
    $id = LegacyDatabase::person(['ad_soyad' => 'Eski Başkan Örnek']);
    $role = LegacyDatabase::role($id, 'eski-baskanlar', ['donem' => '1990-1992 | 1995-1999']);

    ($this->run)()->assertExitCode(0);

    $rows = BoardMember::query()->orderBy('term_start')->get();

    expect($rows)->toHaveCount(2)
        ->and($rows->pluck('person_id')->unique()->all())->toBe([Person::query()->firstOrFail()->id])
        ->and($rows->pluck('role')->unique()->all())->toBe(['Başkan'])
        ->and($rows->pluck('is_chair')->unique()->all())->toBe([true])
        ->and($rows->pluck('board_id')->unique()->all())->toBe([boardId('yonetim-kurulu')])
        ->and($rows->map(fn (BoardMember $m): array => [$m->term_start, $m->term_end])->all())->toBe([[1990, 1992], [1995, 1999]]);

    // The second term is keyed id#2 in the ledger.
    expect(DB::table('legacy_map')->where('source_table', 'uyelik_gorev')->pluck('source_key')->sort()->values()->all())
        ->toBe(["{$role}", "{$role}#2"]);

    expect(rolesReport())->toContain("'Başkan' yazıldı");
});

it('imports rectors with open ended terms and suggests a name without changing it', function () {
    $a = LegacyDatabase::person(['ad_soyad' => 'Prof. Dr. Emin Okur']);
    LegacyDatabase::role($a, 'rektorlerimiz', ['donem' => '2025 - Günümüz']);
    $b = LegacyDatabase::person(['ad_soyad' => 'Prof. Dr. Başka Rektör']);
    LegacyDatabase::role($b, 'rektorlerimiz', ['donem' => '2003']);

    ($this->run)()->assertExitCode(0);

    $current = BoardMember::query()->where('term_start', 2025)->firstOrFail();
    $old = BoardMember::query()->where('term_start', 2003)->firstOrFail();

    expect($current->term_end)->toBeNull()
        ->and($current->role)->toBe('Rektör')
        ->and($current->is_chair)->toBeFalse()
        ->and($current->board_id)->toBe(boardId('rektorlerimiz'))
        ->and($current->person->name)->toBe('Prof. Dr. Emin Okur')
        ->and($old->term_end)->toBe(2003);

    $flags = rolesSection(rolesReport(), 'İşaretler');

    expect($flags)->toContain('Mehmet Emin Okur', '2. Bölüm · İçerik 3', 'Prof. Dr. Emin Okur')
        ->and($flags)->not->toContain('Başka Rektör (uyelik_gorev');
});

it('writes one row and reports a term text it cannot read', function () {
    $a = LegacyDatabase::person(['ad_soyad' => 'Belirsiz Dönemli']);
    LegacyDatabase::role($a, 'rektorlerimiz', ['donem' => 'Kurucu dönem']);
    $b = LegacyDatabase::person(['ad_soyad' => 'Ters Dönemli']);
    LegacyDatabase::role($b, 'rektorlerimiz', ['donem' => '2005-2001']);
    $c = LegacyDatabase::person(['ad_soyad' => 'Dönemsiz']);
    LegacyDatabase::role($c, 'eski-baskanlar', ['donem' => '']);

    ($this->run)()->assertExitCode(0);

    expect(BoardMember::query()->count())->toBe(3)
        ->and(BoardMember::query()->whereNotNull('term_start')->count())->toBe(0);

    expect(rolesSection(rolesReport(), 'İşaretler'))->toContain('dönem ayrıştırılamadı: Kurucu dönem', 'dönem ayrıştırılamadı: 2005-2001', 'dönem boş');
});

it('reports a filled term text of categories that keep no term', function () {
    foreach ([
        'yonetim-kurulu' => '2010-2012',
        'denetim-kurulu' => '2011',
        'istisare' => '2012 - Günümüz',
        'il-temsilciligi' => '2013-2014',
        'ulke-temsilciligi' => '2015',
        'eski-mezunlarimiz' => '2016',
        'kurucu-uyeler' => 'Kuruluş dönemi',
    ] as $category => $term) {
        $id = LegacyDatabase::person(['ad_soyad' => "Dönemli {$category}", 'ulke' => 'MISIR']);
        LegacyDatabase::role($id, $category, ['unvan' => 'Üye', 'donem' => $term]);
    }

    $empty = LegacyDatabase::person(['ad_soyad' => 'Dönemsiz Üye']);
    LegacyDatabase::role($empty, 'yonetim-kurulu', ['unvan' => 'Üye', 'donem' => '  ']);

    ($this->run)()->assertExitCode(0);

    $unmapped = rolesSection(rolesReport(), 'Eşlenmeyen değerler');

    foreach (['yonetim-kurulu' => '2010-2012', 'denetim-kurulu' => '2011', 'istisare' => '2012 - Günümüz', 'il-temsilciligi' => '2013-2014',
        'ulke-temsilciligi' => '2015', 'eski-mezunlarimiz' => '2016', 'kurucu-uyeler' => 'Kuruluş dönemi'] as $category => $term) {
        expect($unmapped)->toContain("Dönemli {$category} (uyelik_gorev #", "· {$category}) · donem: {$term}");
    }

    expect($unmapped)->not->toContain('Dönemsiz Üye');

    // The rows themselves are still imported, without years.
    expect(BoardMember::query()->whereNotNull('term_start')->count())->toBe(0)
        ->and(BoardMember::query()->count())->toBe(4);
});

it('writes the role Üye and flags it when a board member has no title', function () {
    $id = LegacyDatabase::person(['ad_soyad' => 'Unvansız Üye']);
    LegacyDatabase::role($id, 'yonetim-kurulu', ['unvan' => '  ']);

    ($this->run)()->assertExitCode(0);

    expect(BoardMember::query()->firstOrFail()->role)->toBe('Üye')
        ->and(rolesSection(rolesReport(), 'İşaretler'))->toContain('Unvansız Üye (uyelik_gorev', "unvan boş, rol 'Üye' yazıldı");
});

it('reports a filled title that has no place when the role is fixed', function () {
    $old = LegacyDatabase::person(['ad_soyad' => 'Eski Başkan Unvanlı']);
    LegacyDatabase::role($old, 'eski-baskanlar', ['unvan' => 'Fahri Başkan', 'donem' => '2001-2002']);
    $rector = LegacyDatabase::person(['ad_soyad' => 'Rektör Unvanlı']);
    LegacyDatabase::role($rector, 'rektorlerimiz', ['unvan' => 'Marmara Üniversitesi Rektörü', 'donem' => '2020']);
    $plain = LegacyDatabase::person(['ad_soyad' => 'Rektör Düz']);
    LegacyDatabase::role($plain, 'rektorlerimiz', ['unvan' => 'rektör', 'donem' => '2021']);
    $country = LegacyDatabase::person(['ad_soyad' => 'Ülke Unvanlı', 'ulke' => 'MISIR']);
    LegacyDatabase::role($country, 'ulke-temsilciligi', ['unvan' => 'Mısır Temsilcisi']);

    ($this->run)()->assertExitCode(0);

    $unmapped = rolesSection(rolesReport(), 'Eşlenmeyen değerler');

    expect($unmapped)->toContain('Eski Başkan Unvanlı', 'unvan: Fahri Başkan', 'Rektör Unvanlı', 'unvan: Marmara Üniversitesi Rektörü', 'Ülke Unvanlı', 'unvan: Mısır Temsilcisi')
        ->and($unmapped)->not->toContain('Rektör Düz');

    expect(BoardMember::query()->where('role', 'Başkan')->count())->toBe(1)
        ->and(BoardMember::query()->where('role', 'Rektör')->count())->toBe(2);
});

it('skips a representative without a place and says why', function () {
    $il = LegacyDatabase::person(['ad_soyad' => 'Yersiz İl']);
    $ilRole = LegacyDatabase::role($il, 'il-temsilciligi', ['unvan' => '']);
    $country = LegacyDatabase::person(['ad_soyad' => 'Yersiz Ülke', 'ulke' => '']);
    $countryRole = LegacyDatabase::role($country, 'ulke-temsilciligi');

    ($this->run)()->assertExitCode(0);

    $skipped = rolesSection(rolesReport(), 'uyelik_gorev');

    expect(Representative::query()->count())->toBe(0)
        ->and($skipped)->toContain("Atlanan · {$ilRole}: unvan boş, konum belirlenemedi", "Atlanan · {$countryRole}: ülke adı boş");
});

it('takes the province from the title of a provincial representative', function () {
    $a = LegacyDatabase::person(['ad_soyad' => 'İl Temsilcisi Örnek']);
    LegacyDatabase::role($a, 'il-temsilciligi', ['unvan' => 'Sinop İl Temsilcisi', 'sira_no' => 3]);
    $b = LegacyDatabase::person(['ad_soyad' => 'Koordinatör Örnek']);
    LegacyDatabase::role($b, 'il-temsilciligi', ['unvan' => 'Genel Koordinatör', 'sira_no' => 1]);
    $c = LegacyDatabase::person(['ad_soyad' => 'İstanbullu Örnek']);
    LegacyDatabase::role($c, 'il-temsilciligi', ['unvan' => 'İSTANBUL İL TEMSİLCİSİ']);

    ($this->run)()->assertExitCode(0);

    $reps = Representative::query()->get()->keyBy(fn (Representative $r): string => $r->person->name);

    expect($reps['İl Temsilcisi Örnek']->location_name)->toBe('Sinop')
        ->and($reps['İl Temsilcisi Örnek']->scope)->toBe(RepresentativeScope::Province)
        ->and($reps['İl Temsilcisi Örnek']->sort_order)->toBe(3)
        ->and($reps['Koordinatör Örnek']->location_name)->toBe('Genel Koordinatör')
        ->and($reps['İstanbullu Örnek']->location_name)->toBe('İSTANBUL')
        ->and($reps['Koordinatör Örnek']->contact_phone)->toBeNull();

    $flags = rolesSection(rolesReport(), 'İşaretler');

    expect($flags)->toContain('Koordinatör Örnek (uyelik_gorev', 'Genel Koordinatör')
        ->and($flags)->not->toContain('İl Temsilcisi Örnek (uyelik_gorev');
});

it('keeps the country, phone and e-mail of a country representative and drops a bad e-mail', function () {
    $a = LegacyDatabase::person([
        'ad_soyad' => 'Ülke Örnek', 'ulke' => 'PAKİSTAN', 'telefon' => '0090000000000 - 0090000000001', 'eposta' => 'ornek@example.org',
    ]);
    LegacyDatabase::role($a, 'ulke-temsilciligi', ['sira_no' => 2]);
    $b = LegacyDatabase::person(['ad_soyad' => 'Bozuk Eposta', 'ulke' => 'ALMANYA', 'telefon' => '', 'eposta' => 'bozuk-adres']);
    LegacyDatabase::role($b, 'ulke-temsilciligi');

    ($this->run)()->assertExitCode(0);

    $reps = Representative::query()->get()->keyBy(fn (Representative $r): string => $r->person->name);

    expect($reps['Ülke Örnek']->scope)->toBe(RepresentativeScope::Country)
        ->and($reps['Ülke Örnek']->location_name)->toBe('PAKİSTAN')
        ->and($reps['Ülke Örnek']->contact_phone)->toBe('0090000000000 - 0090000000001')
        ->and($reps['Ülke Örnek']->contact_email)->toBe('ornek@example.org')
        ->and($reps['Ülke Örnek']->sort_order)->toBe(2)
        ->and($reps['Bozuk Eposta']->contact_email)->toBeNull()
        ->and($reps['Bozuk Eposta']->contact_phone)->toBeNull();

    expect(rolesSection(rolesReport(), 'İşaretler'))->toContain('Bozuk Eposta', 'bozuk-adres');
});

it('marks founders on the person and keeps no row of its own', function () {
    $plain = LegacyDatabase::person(['ad_soyad' => 'Kurucu Düz']);
    $plainRole = LegacyDatabase::role($plain, 'kurucu-uyeler', ['unvan' => 'Kurucu Üye']);
    $titled = LegacyDatabase::person(['ad_soyad' => 'Kurucu Unvanlı']);
    LegacyDatabase::role($titled, 'kurucu-uyeler', ['unvan' => 'Kurucu Başkan']);

    ($this->run)()->assertExitCode(0);

    $a = Person::query()->where('name', 'Kurucu Düz')->firstOrFail();
    $b = Person::query()->where('name', 'Kurucu Unvanlı')->firstOrFail();

    expect($a->is_founder)->toBeTrue()
        ->and($a->title)->toBeNull()
        ->and($b->is_founder)->toBeTrue()
        ->and($b->title)->toBe('Kurucu Başkan')
        ->and(BoardMember::query()->count() + Representative::query()->count() + Alumnus::query()->count())->toBe(0);

    $entry = DB::table('legacy_map')->where('source_table', 'uyelik_gorev')->where('source_key', (string) $plainRole)->first();

    expect($entry->target_type)->toBe(Person::class)
        ->and($entry->target_id)->toBe($a->id);
});

it('reports once that the order of founders is not imported, in a dry run as well, without changing the counts', function () {
    foreach (['Kurucu Bir' => 3, 'Kurucu İki' => 5] as $name => $order) {
        LegacyDatabase::role(LegacyDatabase::person(['ad_soyad' => $name]), 'kurucu-uyeler', ['unvan' => 'Kurucu Üye', 'sira_no' => $order]);
    }

    ($this->run)(['--dry-run' => true])->assertExitCode(0);
    $dry = rolesReport(dry: true);

    ($this->run)()->assertExitCode(0);
    $real = rolesReport();

    foreach ([$dry, $real] as $report) {
        expect(substr_count($report, 'kurucu-uyeler: sira_no'))->toBe(1)
            ->and(rolesSection($report, 'Varsayımlar'))->toContain('kurucu-uyeler: sira_no aktarılmadı');
    }

    expect(Person::query()->where('is_founder', true)->count())->toBe(2)
        ->and(DB::table('legacy_map')->where('source_table', 'uyelik_gorev')->count())->toBe(2);
});

it('does not mention the founders order when it is the default', function () {
    LegacyDatabase::role(LegacyDatabase::person(['ad_soyad' => 'Kurucu Bir']), 'kurucu-uyeler', ['unvan' => 'Kurucu Üye', 'sira_no' => 0]);

    ($this->run)()->assertExitCode(0);

    expect(rolesReport())->not->toContain('kurucu-uyeler: sira_no');
});

it('does not write is_founder again on a second run', function () {
    $id = LegacyDatabase::person(['ad_soyad' => 'Kurucu Düz']);
    LegacyDatabase::role($id, 'kurucu-uyeler', ['unvan' => 'Kurucu Başkan']);

    ($this->run)()->assertExitCode(0);

    Person::query()->firstOrFail()->update(['is_founder' => false, 'title' => 'Editörün unvanı']);

    ($this->run)()->assertExitCode(0);

    $person = Person::query()->firstOrFail();

    expect($person->is_founder)->toBeFalse()
        ->and($person->title)->toBe('Editörün unvanı');
});

it('turns the old alumni into featured alumni', function () {
    $id = LegacyDatabase::person(['ad_soyad' => 'Mezun Örnek']);
    LegacyDatabase::role($id, 'eski-mezunlarimiz', ['unvan' => 'Genel Müdür, Örnek A.Ş.', 'sira_no' => 4]);

    ($this->run)()->assertExitCode(0);

    $alumnus = Alumnus::query()->firstOrFail();

    expect($alumnus->current_position)->toBe('Genel Müdür, Örnek A.Ş.')
        ->and($alumnus->is_featured)->toBeTrue()
        ->and($alumnus->sort_order)->toBe(4)
        ->and($alumnus->faculty)->toBeNull()
        ->and($alumnus->department)->toBeNull()
        ->and($alumnus->graduation_year)->toBeNull();
});

it('skips a second alumni row of the same person with a reason', function () {
    $id = LegacyDatabase::person(['ad_soyad' => 'Çift Mezun']);
    LegacyDatabase::role($id, 'eski-mezunlarimiz', ['unvan' => 'Bir']);
    LegacyDatabase::role($id, 'eski-mezunlarimiz', ['unvan' => 'İki']);

    ($this->run)()->assertExitCode(0);

    expect(Alumnus::query()->count())->toBe(1)
        ->and(rolesSection(rolesReport(), 'uyelik_gorev'))->toContain('kişinin mezun kaydı zaten var');
});

it('skips an unknown category with the reason', function () {
    $id = LegacyDatabase::person();
    $role = LegacyDatabase::role($id, 'gizli-kurul');

    ($this->run)()->assertExitCode(0);

    expect(BoardMember::query()->count())->toBe(0)
        ->and(rolesSection(rolesReport(), 'uyelik_gorev'))->toContain("Atlanan · {$role}: bilinmeyen kategori: gizli-kurul");
});

it('skips a role whose person was not imported', function () {
    $role = LegacyDatabase::role(999, 'yonetim-kurulu', ['unvan' => 'Üye']);

    ($this->run)()->assertExitCode(0);

    expect(BoardMember::query()->count())->toBe(0)
        ->and(rolesSection(rolesReport(), 'uyelik_gorev'))->toContain("Atlanan · {$role}: kişi aktarılmamış");
});

it('does not skip roles of people a dry run only counted', function () {
    $a = LegacyDatabase::person(['ad_soyad' => 'Deneme Bir']);
    LegacyDatabase::role($a, 'yonetim-kurulu', ['unvan' => 'Üye']);
    $b = LegacyDatabase::person(['ad_soyad' => 'Deneme İki']);
    LegacyDatabase::role($b, 'kurucu-uyeler', ['unvan' => 'Kurucu Üye']);
    LegacyDatabase::role(404, 'eski-mezunlarimiz');

    ($this->run)(['--dry-run' => true])->assertExitCode(0);

    expect(BoardMember::query()->count())->toBe(0)
        ->and(Person::query()->count())->toBe(0);

    $dry = rolesReport(dry: true);

    expect($dry)->toContain('Aktarılacak')
        ->and($dry)->toContain('| uyelik_gorev | 3 | 2 | 0 | 1 | 0 |')
        ->and($dry)->toContain('kişi aktarılmamış');
});

it('reports the same counts and findings in a dry run as in a real run', function () {
    $president = LegacyDatabase::person(['ad_soyad' => 'Başkan Örnek', 'kaynak_dataset_id' => 'yonetim-kurulu.presidentData']);
    LegacyDatabase::role($president, 'yonetim-kurulu', ['unvan' => 'MÜMDER BAŞKANI']);
    $old = LegacyDatabase::person(['ad_soyad' => 'Eski Başkan']);
    LegacyDatabase::role($old, 'eski-baskanlar', ['donem' => '1990-1992 | 1995-1999']);
    $rector = LegacyDatabase::person(['ad_soyad' => 'Prof. Dr. Emin Okur']);
    LegacyDatabase::role($rector, 'rektorlerimiz', ['donem' => '2025 - Günümüz']);
    $il = LegacyDatabase::person(['ad_soyad' => 'İl Örnek']);
    LegacyDatabase::role($il, 'il-temsilciligi', ['unvan' => 'Genel Koordinatör']);
    $country = LegacyDatabase::person(['ad_soyad' => 'Ülke Örnek', 'ulke' => 'PAKİSTAN', 'eposta' => 'bozuk']);
    LegacyDatabase::role($country, 'ulke-temsilciligi');
    $founder = LegacyDatabase::person(['ad_soyad' => 'Kurucu Örnek']);
    LegacyDatabase::role($founder, 'kurucu-uyeler', ['unvan' => 'Kurucu Başkan']);
    $alumnus = LegacyDatabase::person(['ad_soyad' => 'Mezun Örnek']);
    LegacyDatabase::role($alumnus, 'eski-mezunlarimiz', ['unvan' => 'Müdür']);
    LegacyDatabase::role($alumnus, 'eski-mezunlarimiz', ['unvan' => 'Başka müdür']);
    LegacyDatabase::role($alumnus, 'bilinmeyen');
    LegacyDatabase::role(404, 'denetim-kurulu');

    ($this->run)(['--dry-run' => true])->assertExitCode(0);

    expect(Person::query()->count())->toBe(0);

    ($this->run)()->assertExitCode(0);

    $dry = rolesReport(dry: true);
    $real = rolesReport();
    $row = fn (string $md, string $table): string => preg_match('/^\| '.$table.' \|.*$/m', $md, $m) === 1 ? $m[0] : '';

    expect($row($dry, 'uyelik_gorev'))->toBe('| uyelik_gorev | 10 | 8 | 0 | 3 | 0 |')
        ->and($row($real, 'uyelik_gorev'))->toBe($row($dry, 'uyelik_gorev'))
        ->and($row($real, 'uyeler'))->toBe($row($dry, 'uyeler'));

    foreach (['İşaretler', 'Eşlenmeyen değerler', 'Eksik görseller', 'Yönetim Kurulu gözden geçirme listesi', 'Varsayımlar', 'uyelik_gorev'] as $heading) {
        expect(rolesSection($dry, $heading))->toBe(rolesSection($real, $heading), $heading);
    }

    expect(BoardMember::query()->count())->toBe(4)
        ->and(Representative::query()->count())->toBe(2)
        ->and(Alumnus::query()->count())->toBe(1);
});

it('does not change any row count on a second run', function () {
    $a = LegacyDatabase::person(['ad_soyad' => 'Eski Başkan']);
    LegacyDatabase::role($a, 'eski-baskanlar', ['donem' => '1990-1992 | 1995-1999']);
    $b = LegacyDatabase::person(['ad_soyad' => 'Kurucu Örnek']);
    LegacyDatabase::role($b, 'kurucu-uyeler');
    $c = LegacyDatabase::person(['ad_soyad' => 'Ülke Örnek', 'ulke' => 'MISIR']);
    LegacyDatabase::role($c, 'ulke-temsilciligi');
    $d = LegacyDatabase::person(['ad_soyad' => 'Mezun Örnek']);
    LegacyDatabase::role($d, 'eski-mezunlarimiz');

    ($this->run)()->assertExitCode(0);

    $counts = fn (): array => [
        Person::withTrashed()->count(), BoardMember::query()->count(), Representative::withTrashed()->count(),
        Alumnus::withTrashed()->count(), DB::table('legacy_map')->count(),
    ];
    $before = $counts();

    ($this->run)()->assertExitCode(0);

    expect($counts())->toBe($before)
        ->and(rolesReport())->toContain('| uyelik_gorev | 4 | 0 | 5 | 0 | 0 |');
});

it('does not bring back a role deleted in the panel', function () {
    $id = LegacyDatabase::person(['ad_soyad' => 'Kurul Üyesi']);
    LegacyDatabase::role($id, 'yonetim-kurulu', ['unvan' => 'Üye']);

    ($this->run)()->assertExitCode(0);

    BoardMember::query()->firstOrFail()->delete();

    ($this->run)()->assertExitCode(0);

    expect(BoardMember::query()->count())->toBe(0)
        ->and(rolesReport())->toContain('panelden silinmiş, yeniden oluşturulmadı');
});

it('stops before writing when the boards are not seeded', function () {
    Board::query()->delete();
    LegacyDatabase::person();

    ($this->run)()->assertExitCode(1);

    expect(Person::query()->count())->toBe(0);
});

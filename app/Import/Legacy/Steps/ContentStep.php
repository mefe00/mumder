<?php

namespace App\Import\Legacy\Steps;

use App\Enums\PostType;
use App\Enums\PublishStatus;
use App\Import\Legacy\DuplicateDetector;
use App\Import\Legacy\ImportContext;
use App\Import\Legacy\KnownIssues\ContentIssues;
use App\Import\Legacy\LegacyHtml;
use App\Import\Legacy\LegacyMap;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Post;
use App\Support\SafeUrl;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;
use Throwable;

/**
 * icerikler -> posts, galleries and events, then the duplicate candidates among the news.
 *
 * Nothing is corrected: misspellings and suspicious titles are flagged, the duplicate candidates get
 * `possible_duplicate_of_id` (only on posts created in this run) and are listed in the report.
 *
 * @phpstan-type Candidate array{key: string, title: string, date: CarbonImmutable, event: bool, new: bool, model: ?Model, label: string}
 */
class ContentStep implements Step
{
    private const SECTION_DUPLICATES = 'Olası mükerrer haberler';

    private const TABLE = 'icerikler';

    private const TIMEZONE = 'Europe/Istanbul';

    public function name(): string
    {
        return 'Haber ve etkinlikler';
    }

    public function run(ImportContext $ctx): void
    {
        $table = $ctx->report->table(self::TABLE);
        $rows = $ctx->legacy()->table(self::TABLE)->orderBy('id')->get();
        $table->source($rows->count());

        /** @var list<Candidate> $candidates */
        $candidates = [];

        foreach ($rows as $row) {
            $key = (string) $row->id;
            $isEvent = $row->tip === 'Etkinlik';

            if (! $isEvent && $row->tip !== 'Haber') {
                $table->skipped($key, 'bilinmeyen tür: '.$row->tip);

                continue;
            }

            $lookup = LegacyMap::lookup(self::TABLE, $key, $isEvent ? Event::class : Post::class);
            $hash = LegacyMap::hashOf((array) $row);
            $date = $this->date($row);
            $label = ($isEvent ? 'Etkinlik' : 'Haber')." #{$key} '{$row->baslik}'";

            if ($lookup->isGone()) {
                $table->skipped($key, 'panelden silinmiş, yeniden oluşturulmadı');

                continue;
            }

            if ($lookup->exists()) {
                $table->alreadyImported($key, $lookup->sourceChanged($hash));

                if ($date !== null) {
                    $candidates[] = $this->candidate($key, $row, $date, $isEvent, false, $lookup->target, $label);
                }

                continue;
            }

            try {
                $model = $this->import($ctx, $row, $hash, $isEvent);
            } catch (Throwable $e) {
                $table->failed($key, $e->getMessage());

                continue;
            }

            $table->imported($key);

            if ($date !== null) {
                $candidates[] = $this->candidate($key, $row, $date, $isEvent, true, $model, $label);
            }
        }

        $this->duplicates($ctx, $candidates);
    }

    /**
     * Creates one new row (outside a dry run) and reports what is worth an editor's look.
     * Returns the created model, or null in a dry run.
     */
    private function import(ImportContext $ctx, object $row, string $hash, bool $isEvent): ?Model
    {
        $id = (string) $row->id;
        $title = (string) $row->baslik;
        $owner = ($isEvent ? 'Etkinlik' : 'Haber')." #{$id} · {$title}";
        $date = $this->date($row) ?? throw new RuntimeException("Geçersiz yayın tarihi: {$row->yayin_tarihi}");
        $status = (int) $row->aktif === 1 ? PublishStatus::Published : PublishStatus::Draft;

        /** @var list<array{0: string, 1: ?string}> $flags message, revision reference */
        $flags = [];

        $body = LegacyHtml::toRichText((string) $row->ozet_icerik);

        if ($this->textLost((string) $row->ozet_icerik, $body)) {
            $flags[] = ['Temizlikte metin kaybı olabilir; editör kaynakla karşılaştırmalı', null];
        }

        $short = LegacyHtml::plainText($body, 300);

        foreach (ContentIssues::rules() as $rule) {
            if ($rule['match']($row)) {
                $flags[] = [$rule['message'], $rule['ref'] === '' ? null : $rule['ref']];
            }
        }

        // The image rule runs outside write(), for new rows only and the same way in both modes.
        $paths = $this->imagePaths($row, $flags);
        $coverPath = '';
        $cover = null;
        $gallery = [];

        if ($paths !== null) {
            $coverPath = $paths[0] ?? '';
            $cover = $ctx->checkImage($owner, $coverPath);

            foreach (array_slice($paths, 1) as $path) {
                if ($isEvent) {
                    // Not imported, but the old data does point at it: it is not an orphan file.
                    $ctx->referenceFile($path);
                    $flags[] = ["Etkinlikte galeri yok, görsel aktarılmadı: {$path}", null];

                    continue;
                }

                $real = $ctx->checkImage($owner, $path);

                if ($real !== null) {
                    $gallery[] = [$path, $real];
                }
            }
        }

        $link = trim((string) $row->baglanti);
        $sourceUrl = null;

        if ($isEvent) {
            if ($link !== '') {
                $ctx->report->unmappedValue($owner, 'baglanti', $link);
            }

            $flags[] = ['Başlangıç saati yok, 00:00 yazıldı: saat girilmeli', null];
            $flags[] = ['Etkinlikte konum yok: editör girmeli', null];
        } elseif ($link !== '') {
            $sourceUrl = SafeUrl::clean($link);

            if ($sourceUrl === null) {
                $flags[] = ["Geçersiz bağlantı, kaynak adresi boş bırakıldı: {$link}", null];
            }
        }

        $model = $ctx->write(function () use ($ctx, $hash, $id, $title, $isEvent, $date, $status, $body, $short, $sourceUrl, $cover, $coverPath, $gallery): Model {
            if ($isEvent) {
                $event = Event::create([
                    'title' => $title,
                    'summary' => $short,
                    'body' => $body ?? '',
                    'starts_at' => $date,
                    'cover_alt' => mb_substr($title, 0, 160),
                    'status' => $status,
                    'published_at' => $date,
                ]);

                if ($cover !== null) {
                    $ctx->attachChecked($event, 'cover', $cover, $coverPath, $title);
                }

                LegacyMap::record(self::TABLE, $id, $event, $hash);

                return $event;
            }

            $galleryModel = null;

            if ($gallery !== []) {
                $galleryModel = Gallery::create(['title' => $title, 'status' => $status, 'published_at' => $date]);

                foreach ($gallery as $index => [$path, $real]) {
                    $n = $index + 1;
                    $suffix = " – {$n}";
                    $alt = mb_substr($title, 0, 160 - mb_strlen($suffix)).$suffix;
                    $item = $galleryModel->items()->create(['alt' => $alt, 'sort_order' => $n]);
                    $ctx->attachChecked($item, 'image', $real, $path, $alt);
                }

                LegacyMap::record(self::TABLE, "{$id}:gallery", $galleryModel, $hash);
            }

            $post = Post::create([
                'type' => PostType::Haber,
                'title' => $title,
                'excerpt' => $short,
                'body' => $body ?? '',
                'cover_alt' => mb_substr($title, 0, 160),
                'gallery_id' => $galleryModel?->id,
                'source_url' => $sourceUrl,
                'status' => $status,
                'published_at' => $date,
            ]);

            if ($cover !== null) {
                $ctx->attachChecked($post, 'cover', $cover, $coverPath, $title);
            }

            LegacyMap::record(self::TABLE, $id, $post, $hash);

            return $post;
        });

        // Flags are written once the row is safe, so a failed row leaves no flag behind.
        foreach ($flags as [$message, $ref]) {
            $ctx->report->flag($owner, $message, $ref);
        }

        return $model instanceof Model ? $model : null;
    }

    /**
     * Image paths of the row; null when the JSON is broken (flagged: the row comes without images).
     * A missing or empty list is an empty array.
     *
     * @param  list<array{0: string, 1: ?string}>  $flags
     * @return list<string>|null
     */
    private function imagePaths(object $row, array &$flags): ?array
    {
        $raw = trim((string) $row->gorseller);

        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            $flags[] = ['gorseller geçersiz JSON, görsel aktarılmadı: '.mb_substr($raw, 0, 120), null];

            return null;
        }

        $paths = [];
        $invalid = false;

        foreach ($decoded as $path) {
            if (is_string($path) && trim($path) !== '') {
                $paths[] = trim($path);
            } else {
                $invalid = true;
            }
        }

        if ($invalid) {
            $flags[] = ['gorseller içinde geçersiz öğe atlandı', null];
        }

        return $paths;
    }

    /**
     * Whether visible text went missing in cleaning. Whitespace is ignored altogether, so the result
     * does not depend on whether the sanitizer separates adjacent blocks with a space.
     */
    private function textLost(string $before, ?string $after): bool
    {
        $squash = fn (string $html): string => preg_replace('/[\s\x{00A0}]+/u', '', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '';

        return $squash($before) !== $squash((string) $after);
    }

    private function date(object $row): ?CarbonImmutable
    {
        try {
            return CarbonImmutable::parse((string) $row->yayin_tarihi, self::TIMEZONE)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return Candidate
     */
    private function candidate(string $key, object $row, CarbonImmutable $date, bool $event, bool $new, ?Model $model, string $label): array
    {
        return ['key' => ($event ? 'e' : 'p').$key, 'title' => (string) $row->baslik, 'date' => $date, 'event' => $event, 'new' => $new, 'model' => $model, 'label' => $label];
    }

    /**
     * Marks the news created in this run that look like an earlier one, and lists the clusters.
     * Earlier imports take part in the comparison but are never changed; a news and event pair is
     * only reported (the two tables share no field).
     *
     * @param  list<Candidate>  $candidates
     */
    private function duplicates(ImportContext $ctx, array $candidates): void
    {
        $byKey = [];

        foreach ($candidates as $candidate) {
            $byKey[$candidate['key']] = $candidate;
        }

        $items = fn (array $list): array => array_values(array_map(
            fn (array $c): array => ['key' => $c['key'], 'title' => $c['title'], 'date' => $c['date']],
            $list,
        ));

        $news = array_values(array_filter($candidates, fn (array $c): bool => ! $c['event']));
        $links = [];

        // First pass: news only (these get marked). Second pass: news and events together, to report
        // the clusters that have an event in them.
        foreach ([[$news, false], [$candidates, true]] as [$list, $mixed]) {
            $groups = [];

            foreach (DuplicateDetector::clusters($items($list)) as $copy => $original) {
                $groups[$original][] = $copy;
            }

            foreach ($groups as $original => $copies) {
                $members = [(string) $original, ...$copies];
                $hasEvent = array_filter($members, fn (string $k): bool => $byKey[$k]['event']) !== [];

                if ($mixed && ! $hasEvent) {
                    continue;
                }

                // A cluster made only of earlier imports was reported by the run that created it.
                if (array_filter($members, fn (string $k): bool => $byKey[$k]['new']) === []) {
                    continue;
                }

                $describe = fn (string $k): string => $byKey[$k]['label'].' ('.$byKey[$k]['date']->format('Y-m-d').')';
                $line = 'Asıl: '.$describe((string) $original).'. Kopya adayları: '.implode(', ', array_map($describe, $copies)).'.';

                $ctx->report->note(self::SECTION_DUPLICATES, $hasEvent ? $line.' Etkinlik ile haber karışık: yalnız raporlandı, işaret yazılmadı.' : $line);

                if ($mixed) {
                    continue;
                }

                foreach ($copies as $copy) {
                    // Only posts created in this run are marked; an editor may have cleared the others.
                    if ($byKey[$copy]['new']) {
                        $links[$copy] = (string) $original;
                    }
                }
            }
        }

        if ($links === []) {
            return;
        }

        $ctx->write(function () use ($links, $byKey): void {
            foreach ($links as $copy => $original) {
                $copyModel = $byKey[$copy]['model'];
                $originalModel = $byKey[$original]['model'];

                if ($copyModel instanceof Post && $originalModel instanceof Post) {
                    Post::query()->whereKey($copyModel->getKey())->update(['possible_duplicate_of_id' => $originalModel->getKey()]);
                }
            }
        });
    }
}

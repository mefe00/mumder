<?php

namespace App\Import\Legacy\Steps;

use App\Import\Legacy\ImportContext;
use App\Import\Legacy\LegacyMap;
use App\Import\Legacy\LegacyUrls;
use App\Models\Page;
use App\Models\Redirect;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Old static page addresses -> 301 redirects (LegacyUrls::PAGES).
 * Ledger keys: ('redirects', '<old path>'). A path an editor already redirected is never overwritten.
 */
class RedirectsStep implements Step
{
    private const TABLE = 'redirects';

    private const NOTES_NOT_REDIRECTED = 'Yönlendirilmeyen yollar';

    public function name(): string
    {
        return 'Yönlendirmeler';
    }

    public function run(ImportContext $ctx): void
    {
        foreach (LegacyUrls::NOT_REDIRECTED as $path => $reason) {
            $ctx->report->note(self::NOTES_NOT_REDIRECTED, "{$path}: {$reason}");
        }

        $table = $ctx->report->table(self::TABLE);

        foreach (LegacyUrls::PAGES as $from => $target) {
            $table->source(1);
            $hash = LegacyMap::hashOf(['from' => $from, 'to' => $target]);
            $lookup = LegacyMap::lookup(self::TABLE, $from, Redirect::class);

            if ($lookup->isGone()) {
                $table->skipped($from, 'panelden silinmiş, yeniden oluşturulmadı');

                continue;
            }

            if ($lookup->exists()) {
                $table->alreadyImported($from, $lookup->sourceChanged($hash));

                continue;
            }

            $to = $this->resolveTarget($target);

            if ($to === null) {
                $table->skipped($from, 'sayfa bulunamadı ya da çöpte: '.substr($target, strlen(LegacyUrls::PAGE_PREFIX)));

                continue;
            }

            $existing = Redirect::query()->where('from_path', Redirect::normalizePath($from))->first();

            if ($existing instanceof Redirect) {
                $current = (string) $existing->getRawOriginal('to_path');

                $table->skipped($from, $current === $to
                    ? 'panelde aynı yönlendirme zaten var'
                    : "panelde farklı hedef var: {$current}");

                continue;
            }

            // Same rules in a dry run (which writes nothing) and a real run, so the reports match.
            $error = Redirect::fromPathError($from) ?? Redirect::toPathError($to, $from);

            if ($error !== null) {
                $table->failed($from, $error);

                continue;
            }

            try {
                $ctx->write(function () use ($from, $to, $hash): void {
                    $redirect = Redirect::create(['from_path' => $from, 'to_path' => $to, 'status_code' => 301]);

                    LegacyMap::record(self::TABLE, $from, $redirect, $hash);
                });
            } catch (ValidationException $e) {
                $table->failed($from, implode(' ', array_merge(...array_values($e->errors()))));

                continue;
            } catch (Throwable $e) {
                $table->failed($from, $e->getMessage());

                continue;
            }

            $table->imported($from);
        }
    }

    private function resolveTarget(string $target): ?string
    {
        if (! str_starts_with($target, LegacyUrls::PAGE_PREFIX)) {
            return $target;
        }

        $page = Page::query()->where('slug', substr($target, strlen(LegacyUrls::PAGE_PREFIX)))->first();

        return $page?->path();
    }
}

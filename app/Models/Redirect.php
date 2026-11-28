<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use App\Support\SafeUrl;
use Database\Factories\RedirectFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Old path to new location. One hop only: a target is never itself the source of another redirect.
 *
 * `hits` and `last_hit_at` are written by the fallback controller, not mass assignable.
 *
 * @property int $id
 * @property string $from_path
 * @property string $to_path
 * @property int $status_code
 * @property int $hits
 */
class Redirect extends Model
{
    /** @var list<int> */
    public const STATUS_CODES = [301, 302];

    /** @use HasFactory<RedirectFactory> */
    use HasFactory, LogsChanges;

    protected $fillable = ['from_path', 'to_path', 'status_code'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Redirect $redirect): void {
            $errors = array_filter([
                'from_path' => self::fromPathError((string) $redirect->from_path, $redirect->exists ? $redirect->getKey() : null),
                'to_path' => self::toPathError((string) $redirect->to_path, (string) $redirect->from_path, $redirect->exists ? $redirect->getKey() : null),
                'status_code' => in_array($redirect->status_code, self::STATUS_CODES, true) ? null : 'Yönlendirme kodu 301 ya da 302 olmalı.',
            ]);

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }
        });
    }

    /**
     * Source paths are stored without query string, fragment or trailing slash, and percent-decoded.
     *
     * @return Attribute<never, string|null>
     */
    protected function fromPath(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => $value === null ? null : self::normalizePath($value));
    }

    /**
     * Site paths as targets lose a trailing slash (their query string stays); links are kept as typed.
     *
     * @return Attribute<never, string|null>
     */
    protected function toPath(): Attribute
    {
        return Attribute::set(function (?string $value): ?string {
            $value = $value === null ? null : trim($value);

            if ($value === null || ! str_starts_with($value, '/')) {
                return $value;
            }

            $parts = preg_split('/(?=[?#])/', $value, 2) ?: [$value];
            $path = rtrim($parts[0], '/');

            return ($path === '' ? '/' : $path).($parts[1] ?? '');
        });
    }

    /**
     * Normal form used to store and look up paths: no query or fragment, decoded, no trailing slash (except the root).
     */
    public static function normalizePath(string $path): string
    {
        $path = rawurldecode((preg_split('/[?#]/', trim($path), 2) ?: [''])[0]);
        $path = rtrim($path, '/');

        return $path === '' ? '/' : $path;
    }

    /**
     * Whether the target is a site path or an http(s) link.
     */
    public static function isValidTarget(string $target): bool
    {
        $clean = SafeUrl::clean($target, allowRelative: true);

        if ($clean === null) {
            return false;
        }

        return str_starts_with($clean, '/') || preg_match('#^https?://#i', $clean) === 1;
    }

    public static function fromPathError(string $from, ?int $ignoreId = null): ?string
    {
        $from = trim($from);

        if (! str_starts_with($from, '/') || str_starts_with($from, '//')) {
            return 'Kaynak yol tek bir / ile başlamalı.';
        }

        if (preg_match('/[\x00-\x1F\x7F]/u', $from) === 1) {
            return 'Kaynak yol geçersiz karakter içeriyor.';
        }

        $normalized = self::normalizePath($from);

        // The root is a real route; the fallback never sees it, so a redirect from it could never fire.
        if ($normalized === '/') {
            return 'Ana sayfa (/) yönlendirilemez.';
        }

        $exists = static::query()->where('from_path', $normalized)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($exists) {
            return 'Bu kaynak yol için zaten bir yönlendirme var.';
        }

        // Another redirect already leads here: this one would extend its chain.
        $isTarget = static::query()
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->pluck('to_path')
            ->contains(fn (string $target): bool => str_starts_with($target, '/') && self::normalizePath($target) === $normalized);

        return $isTarget ? 'Başka bir yönlendirme bu yola gidiyor; zincir kurulamaz.' : null;
    }

    public static function toPathError(string $to, string $from, ?int $ignoreId = null): ?string
    {
        $to = trim($to);

        if (! self::isValidTarget($to)) {
            return 'Hedef, / ile başlayan site içi bir yol ya da http/https bağlantısı olmalı.';
        }

        if (! str_starts_with($to, '/')) {
            return null;
        }

        $normalized = self::normalizePath($to);

        if ($from !== '' && $normalized === self::normalizePath($from)) {
            return 'Hedef, kaynak yolla aynı olamaz.';
        }

        $isSource = static::query()->where('from_path', $normalized)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        return $isSource ? 'Hedef başka bir yönlendirmenin kaynağı; zincir kurulamaz.' : null;
    }
}

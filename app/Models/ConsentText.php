<?php

namespace App\Models;

use App\Casts\CleanHtml;
use App\Enums\ConsentType;
use App\Models\Concerns\LogsChanges;
use Database\Factories\ConsentTextFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Versioned privacy notice. A published version is frozen: changes go into a new version.
 *
 * @property int $id
 * @property ConsentType $type
 * @property int $version
 * @property string $body
 * @property Carbon|null $published_at
 */
class ConsentText extends Model
{
    /** @use HasFactory<ConsentTextFactory> */
    use HasFactory, LogsChanges;

    protected $fillable = ['type', 'body'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'type' => ConsentType::class,
            'version' => 'integer',
            'body' => CleanHtml::class,
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $text): void {
            if (blank($text->getAttributes()['version'] ?? null)) {
                $text->version = self::nextVersionFor($text->type);
            }
        });

        // Bulk query updates skip model events; the panel offers none and the code never uses them.
        static::updating(function (self $text): void {
            if ($text->getOriginal('published_at') === null) {
                return;
            }

            if ($text->isDirty(['type', 'version', 'body', 'published_at'])) {
                throw new LogicException('Yayınlanmış KVKK metni değiştirilemez; yeni sürüm oluşturun.');
            }
        });

        static::deleting(function (): void {
            throw new LogicException('KVKK metinleri silinemez.');
        });
    }

    /**
     * The highest published version of a type (a future publish date does not count yet).
     */
    public static function current(ConsentType $type): ?self
    {
        return self::query()
            ->where('type', $type->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderByDesc('version')
            ->first();
    }

    public static function nextVersionFor(ConsentType $type): int
    {
        return (int) self::query()->where('type', $type->value)->max('version') + 1;
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    public function publish(): void
    {
        $this->forceFill(['published_at' => now()])->save();
    }

    /**
     * Draft copy of this text with the next version number.
     */
    public function createNewVersion(): self
    {
        return self::query()->create([
            'type' => $this->type,
            'body' => $this->body,
        ]);
    }
}

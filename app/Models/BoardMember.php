<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Database\Factories\BoardMemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property int $person_id
 * @property int $board_id
 * @property string $role
 * @property bool $is_chair
 * @property int|null $term_start
 * @property int|null $term_end
 */
class BoardMember extends Model
{
    /** @use HasFactory<BoardMemberFactory> */
    use HasFactory, LogsChanges;

    protected $fillable = ['person_id', 'board_id', 'role', 'is_chair', 'term_start', 'term_end', 'sort_order'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'is_chair' => 'boolean',
            'term_start' => 'integer',
            'term_end' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $member): void {
            if ($member->getAttribute('sort_order') === null) {
                $member->setAttribute('sort_order', (int) static::query()->where('board_id', $member->board_id)->max('sort_order') + 1);
            }
        });

        static::saving(function (self $member): void {
            if ($member->term_start !== null && $member->term_end !== null && $member->term_end < $member->term_start) {
                throw ValidationException::withMessages([
                    'term_end' => self::termOrderMessage(),
                ]);
            }
        });
    }

    public static function termOrderMessage(): string
    {
        return 'Dönem bitiş yılı, başlangıç yılından önce olamaz.';
    }

    /**
     * @return BelongsTo<Person, $this>
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Board, $this>
     */
    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class)->withTrashed();
    }
}

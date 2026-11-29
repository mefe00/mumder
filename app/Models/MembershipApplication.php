<?php

namespace App\Models;

use App\Models\Concerns\IsApplication;
use Database\Factories\MembershipApplicationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Membership application from the public site. Phone, national id and address are encrypted and
 * hidden from array/JSON output; the approval date, member number and linked person turn an
 * approved application into a member (SPEC §2) and are set by staff, never by mass assignment.
 *
 * @property int $id
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property string $phone
 * @property string $national_id
 * @property string|null $address
 * @property string|null $member_number
 * @property Carbon|null $approved_at
 * @property int|null $person_id
 */
class MembershipApplication extends Model
{
    /** @use HasFactory<MembershipApplicationFactory> */
    use HasFactory, IsApplication;

    /** Encrypted columns, in the order the panel reveals them. */
    public const ENCRYPTED_FIELDS = ['phone', 'national_id', 'address'];

    /**
     * ip_hash, retention_until and the conversion fields are not mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'first_name', 'last_name', 'email', 'phone', 'national_id', 'birth_year',
        'faculty', 'department', 'graduation_year', 'student_number',
        'profession', 'organization', 'city', 'country', 'address', 'wants_newsletter',
        'consent_text_id', 'consented_at', 'status', 'assigned_to', 'internal_note',
    ];

    /** @var list<string> */
    protected $hidden = ['phone', 'national_id', 'address', 'ip_hash'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'phone' => 'encrypted',
            'national_id' => 'encrypted',
            'address' => 'encrypted',
            'birth_year' => 'integer',
            'graduation_year' => 'integer',
            'wants_newsletter' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public static function retentionKey(): string
    {
        return 'membership';
    }

    /**
     * Approved applications are kept: they turn into member records, whose retention the member system
     * (F6) will define. Until then only unapproved applications expire.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()
            ->whereNotNull('retention_until')
            ->where('retention_until', '<', today())
            ->whereNull('approved_at');
    }

    /**
     * @return list<string>
     */
    protected function loggedAttributes(): array
    {
        return ['status', 'assigned_to', 'internal_note', 'approved_at', 'member_number'];
    }

    /**
     * @return BelongsTo<Person, $this>
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function fullName(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }
}

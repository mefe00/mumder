<?php

namespace App\Models;

use App\Models\Concerns\IsApplication;
use Database\Factories\ScholarshipApplicationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\File;

/**
 * Scholarship application. Contact, identity, family and income data is encrypted and hidden from
 * array/JSON output; documents live on the private `local` disk and are only reachable through the
 * signed `private-media` route. Pruning deletes the row through Eloquent, which removes the files too.
 *
 * @property int $id
 * @property int $scholarship_period_id
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 */
class ScholarshipApplication extends Model implements HasMedia
{
    /** @use HasFactory<ScholarshipApplicationFactory> */
    use HasFactory, InteractsWithMedia, IsApplication;

    public const DOCUMENT_MIME_TYPES = ['application/pdf', 'image/jpeg', 'image/png'];

    /** Maximum size of one document in kilobytes (10 MB). */
    public const DOCUMENT_MAX_KB = 10240;

    /** Encrypted columns, in the order the panel reveals them. */
    public const ENCRYPTED_FIELDS = [
        'phone', 'national_id', 'birth_date', 'address',
        'family_monthly_income', 'household_size', 'family_details', 'other_scholarship_details',
    ];

    /**
     * ip_hash and retention_until are not mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'scholarship_period_id', 'first_name', 'last_name', 'email', 'phone', 'national_id', 'birth_date',
        'faculty', 'department', 'class_year', 'gpa', 'student_number',
        'address', 'family_monthly_income', 'household_size', 'family_details',
        'has_other_scholarship', 'other_scholarship_details', 'statement',
        'consent_text_id', 'consented_at', 'status', 'assigned_to', 'internal_note',
    ];

    /** @var list<string> */
    protected $hidden = [...self::ENCRYPTED_FIELDS, 'ip_hash'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            ...array_fill_keys(self::ENCRYPTED_FIELDS, 'encrypted'),
            'class_year' => 'integer',
            'gpa' => 'decimal:2',
            'has_other_scholarship' => 'boolean',
        ];
    }

    public static function retentionKey(): string
    {
        return 'scholarship';
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('documents')
            ->useDisk('local')
            ->acceptsMimeTypes(self::DOCUMENT_MIME_TYPES)
            ->acceptsFile(fn (File $file): bool => $file->size <= self::DOCUMENT_MAX_KB * 1024);
    }

    /**
     * @return BelongsTo<ScholarshipPeriod, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(ScholarshipPeriod::class, 'scholarship_period_id');
    }

    public function fullName(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }
}

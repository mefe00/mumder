<?php

namespace App\Models;

use App\Enums\FormSubmissionType;
use App\Forms\Submissions\ContactData;
use App\Forms\Submissions\DonationPledgeData;
use App\Models\Concerns\IsApplication;
use Database\Factories\FormSubmissionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Contact message or donation pledge from the public site. `data` holds the form fields
 * and is validated per type before every save, so invalid data can never be stored.
 *
 * @property int $id
 * @property FormSubmissionType $type
 * @property string $email
 * @property array<string, mixed> $data
 */
class FormSubmission extends Model
{
    /** @use HasFactory<FormSubmissionFactory> */
    use HasFactory, IsApplication;

    /**
     * ip_hash and retention_until are set by the model itself and are not mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'type', 'email', 'data', 'consent_text_id', 'consented_at',
        'status', 'assigned_to', 'internal_note',
    ];

    /** @var list<string> */
    protected $hidden = ['ip_hash'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'type' => FormSubmissionType::class,
            'data' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $submission): void {
            // Only when the data is new or changed: a status or assignee update must keep working
            // on older rows even if the rules have been tightened since.
            if (! $submission->exists || $submission->isDirty(['type', 'data'])) {
                $submission->validateData();
            }

            if (blank($submission->email)) {
                $submission->email = mb_strtolower((string) ($submission->data['email'] ?? ''));
            }
        });
    }

    /**
     * Default key; a record's real key depends on its type (see retentionKeyForRecord()).
     */
    public static function retentionKey(): string
    {
        return FormSubmissionType::Contact->retentionKey();
    }

    public function retentionKeyForRecord(): string
    {
        return $this->type->retentionKey();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rulesFor(FormSubmissionType $type): array
    {
        return match ($type) {
            FormSubmissionType::Contact => ContactData::rules(),
            FormSubmissionType::Donation => DonationPledgeData::rules(),
        };
    }

    /**
     * @return array<string, string> field => label
     */
    public static function labelsFor(FormSubmissionType $type): array
    {
        return match ($type) {
            FormSubmissionType::Contact => ContactData::labels(),
            FormSubmissionType::Donation => DonationPledgeData::labels(),
        };
    }

    /**
     * Validates `data` against the rules of the type and keeps only the validated keys,
     * so unknown fields cannot be stored.
     *
     * @throws ValidationException
     */
    public function validateData(): void
    {
        $validated = Validator::make(
            (array) $this->data,
            self::rulesFor($this->type),
        )->validate();

        $this->data = $validated;
    }
}

<?php

namespace App\Models\Concerns;

use App\Enums\ApplicationStatus;
use App\Models\ConsentText;
use App\Models\User;
use App\Settings\RetentionSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Shared behaviour of applicant-data tables built with the applicationColumns() macro.
 *
 * - ip_hash is an HMAC of the request IP, never the address itself.
 * - retention_until is derived from RetentionSettings; expired rows are pruned (Prunable, so model events fire).
 * - The audit trail records only status, assignee and a marker for internal note changes (never the
 *   note text): the applicant's data never leaves the application table, so it cannot outlive its
 *   retention period in the activity log. When an application is deleted, the properties of every
 *   activity row about it are cleared (the events stay).
 *
 * @mixin Model
 *
 * @property ApplicationStatus $status
 */
trait IsApplication
{
    use LogsActivity {
        attributeValuesToBeLogged as protected spatieAttributeValuesToBeLogged;
    }
    use Prunable;

    /** Written to the activity log instead of an internal note value. */
    public const NOTE_CHANGED_MARKER = '[değiştirildi]';

    public static function bootIsApplication(): void
    {
        static::creating(function ($model): void {
            /** @var static $model */
            if (blank($model->getAttribute('ip_hash'))) {
                $model->setAttribute('ip_hash', self::hashIp(request()->ip()));
            }

            if (blank($model->getAttribute('retention_until'))) {
                $days = RetentionSettings::days($model->retentionKeyForRecord());

                if ($days !== null) {
                    $model->setAttribute('retention_until', today()->addDays($days));
                }
            }
        });

        // Queued so that it runs after the activity log's own "deleted" listener has written its row.
        static::whenBooted(function (): void {
            static::deleted(function ($model): void {
                /** @var static $model */
                $model->activities()->toBase()->update(['properties' => '[]']);
            });
        });
    }

    public function initializeIsApplication(): void
    {
        $this->mergeCasts([
            'status' => ApplicationStatus::class,
            'consented_at' => 'datetime',
            'retention_until' => 'date',
        ]);
    }

    /**
     * Key of this table's retention period in RetentionSettings (contact, donation, membership, scholarship).
     * A table that stores several kinds of records (form_submissions) overrides retentionKeyForRecord().
     */
    abstract public static function retentionKey(): string;

    public function retentionKeyForRecord(): string
    {
        return static::retentionKey();
    }

    public static function hashIp(?string $ip): string
    {
        return hash_hmac('sha256', (string) $ip, (string) config('app.key'));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return BelongsTo<ConsentText, $this>
     */
    public function consentText(): BelongsTo
    {
        return $this->belongsTo(ConsentText::class);
    }

    /**
     * Rows whose retention period has passed. Rows without a retention date are never pruned.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->whereNotNull('retention_until')->where('retention_until', '<', today());
    }

    /**
     * The internal note is free text about the applicant, so the log only records that it changed.
     *
     * @return array<string, mixed>
     */
    public function attributeValuesToBeLogged(string $processingEvent): array
    {
        $changes = $this->spatieAttributeValuesToBeLogged($processingEvent);

        foreach (['attributes', 'old'] as $bag) {
            if (isset($changes[$bag]['internal_note'])) {
                $changes[$bag]['internal_note'] = self::NOTE_CHANGED_MARKER;
            }
        }

        return $changes;
    }

    /**
     * Attributes written to the activity log. Never an applicant-data field; a model may add handling
     * fields of its own (membership: approval date and member number).
     *
     * @return array<int, string>
     */
    protected function loggedAttributes(): array
    {
        return ['status', 'assigned_to', 'internal_note'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly($this->loggedAttributes())
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}

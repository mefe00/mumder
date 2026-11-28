<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\AsEncryptedArrayObject;
use Illuminate\Database\Eloquent\Casts\AsEncryptedCollection;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Audit trail through spatie/laravel-activitylog; sensitive attributes are never recorded.
 *
 * @mixin Model
 */
trait LogsChanges
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logExcept($this->sensitiveAttributes())
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Attributes that must never reach the activity log: encrypted casts and credentials.
     *
     * @return array<int, string>
     */
    public function sensitiveAttributes(): array
    {
        $encrypted = [];

        foreach ($this->getCasts() as $attribute => $cast) {
            // Casts may be objects at runtime even though getCasts() is documented as strings.
            if (! is_string($cast)) { // @phpstan-ignore function.alreadyNarrowedType
                continue;
            }

            if (str_starts_with($cast, 'encrypted') || in_array($cast, [AsEncryptedArrayObject::class, AsEncryptedCollection::class], true)) {
                $encrypted[] = $attribute;
            }
        }

        return array_values(array_unique([
            ...$encrypted,
            'password',
            'remember_token',
            'app_authentication_secret',
            'app_authentication_recovery_codes',
        ]));
    }
}

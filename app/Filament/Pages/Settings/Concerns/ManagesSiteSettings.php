<?php

namespace App\Filament\Pages\Settings\Concerns;

use Filament\Pages\SettingsPage;
use Illuminate\Support\Facades\Auth;
use Spatie\LaravelSettings\Settings;

/**
 * Shared behaviour of the site settings pages: super-admin-only access (settings.update)
 * and an activity log entry per save that lists only the changed keys.
 *
 * @mixin SettingsPage
 */
trait ManagesSiteSettings
{
    /** @var array<string, mixed> */
    protected array $settingsBeforeSave = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->can('settings.update') ?? false;
    }

    public function canEdit(): bool
    {
        return static::canAccess();
    }

    protected function beforeSave(): void
    {
        $this->settingsBeforeSave = $this->currentSettings();
    }

    protected function afterSave(): void
    {
        $old = $this->settingsBeforeSave;
        $new = $this->currentSettings();

        $changed = array_values(array_filter(
            array_keys($new),
            static fn (string $key): bool => ($old[$key] ?? null) !== $new[$key],
        ));

        if ($changed === []) {
            return;
        }

        $oldValues = array_intersect_key($old, array_flip($changed));
        $newValues = array_intersect_key($new, array_flip($changed));

        activity('settings')
            ->causedBy(Auth::user())
            ->withProperties([
                'attributes' => static::withoutSecrets($newValues),
                'old' => static::withoutSecrets($oldValues),
            ])
            ->log('Ayarlar güncellendi: '.static::getNavigationLabel());
    }

    /**
     * Drop secret keys (the settings class' encrypted() list) so their values never reach the activity log.
     *
     * @param  array<string, mixed>  $values
     * @param  array<int, string>|null  $secretKeys
     * @return array<string, mixed>
     */
    protected static function withoutSecrets(array $values, ?array $secretKeys = null): array
    {
        /** @var class-string<Settings> $settings */
        $settings = static::getSettings();

        return array_diff_key($values, array_flip($secretKeys ?? $settings::encrypted()));
    }

    /**
     * @return array<string, mixed>
     */
    private function currentSettings(): array
    {
        return app(static::getSettings())->toArray();
    }
}

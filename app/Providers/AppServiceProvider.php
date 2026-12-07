<?php

namespace App\Providers;

use App\Models\FormSubmission;
use App\Models\User;
use App\Policies\ActivityPolicy;
use App\Policies\ExportPolicy;
use App\Policies\RolePolicy;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Page frames live in resources/views/layouts and are used as <x-layouts::site>.
        Blade::anonymousComponentPath(resource_path('views/layouts'), 'layouts');

        $this->registerBlueprintMacros();
        $this->registerAuthorization();
        $this->recordLastLogin();

        RateLimiter::for('public-applications', function (Request $request): array {
            $ip = FormSubmission::hashIp($request->ip());
            $limitReached = fn (Request $request, array $headers) => response()->view('pages.form-rate-limit', [], 429, $headers);

            return [
                Limit::perHour(5)->by('hour:'.$ip)->response($limitReached),
                Limit::perDay(20)->by('day:'.$ip)->response($limitReached),
            ];
        });
    }

    /**
     * The super admin passes every check. Gate::before never returns false, so all
     * other users fall through to their policies (and thus to role permissions).
     */
    private function registerAuthorization(): void
    {
        // Export downloads are the exception: ExportPolicy decides them for the super admin too.
        Gate::before(fn (User $user, string $ability, array $arguments = []): ?bool => ($arguments[0] ?? null) instanceof Export
            ? null
            : ($user->isSuperAdmin() ? true : null));

        // Models from vendor packages are not discovered in App\Policies.
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(Export::class, ExportPolicy::class);
    }

    private function recordLastLogin(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                // Quietly: a login must not show up as a change in the activity log.
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });
    }

    /**
     * Column groups shared by many tables.
     */
    private function registerBlueprintMacros(): void
    {
        Blueprint::macro('publishable', function (): void {
            /** @var Blueprint $this */
            $this->string('status', 16)->default('draft')->index();
            $this->dateTime('published_at')->nullable()->index();
        });

        Blueprint::macro('seo', function (): void {
            /** @var Blueprint $this */
            $this->string('seo_title', 70)->nullable();
            $this->string('seo_description', 170)->nullable();
        });

        Blueprint::macro('focalPoint', function (string $prefix): void {
            /** @var Blueprint $this */
            $this->unsignedTinyInteger("{$prefix}_focal_x")->default(50);
            $this->unsignedTinyInteger("{$prefix}_focal_y")->default(50);
        });

        Blueprint::macro('applicationColumns', function (): void {
            /** @var Blueprint $this */
            $this->string('status', 16)->default('yeni')->index();
            $this->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $this->text('internal_note')->nullable();
            $this->foreignId('consent_text_id')->constrained('consent_texts')->restrictOnDelete();
            $this->dateTime('consented_at');
            $this->char('ip_hash', 64);
            $this->date('retention_until')->nullable()->index();
        });
    }
}

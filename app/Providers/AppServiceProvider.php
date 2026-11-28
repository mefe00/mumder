<?php

namespace App\Providers;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\ServiceProvider;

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
        $this->registerBlueprintMacros();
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

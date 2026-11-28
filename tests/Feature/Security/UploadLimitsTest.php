<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

it('lets Livewire temporary uploads reach the 50 MB document limit', function () {
    $rules = config('livewire.temporary_file_upload.rules');

    $maxRule = collect($rules)->first(fn ($rule) => is_string($rule) && str_starts_with($rule, 'max:'));

    expect($maxRule)->not->toBeNull()
        ->and((int) substr($maxRule, 4))->toBeGreaterThanOrEqual(51200)
        ->and(Validator::make(
            ['file' => UploadedFile::fake()->create('belge.pdf', 51200, 'application/pdf')],
            ['file' => $rules],
        )->passes())->toBeTrue();
});

it('rejects temporary uploads above the 50 MB limit', function () {
    expect(Validator::make(
        ['file' => UploadedFile::fake()->create('buyuk.pdf', 51201, 'application/pdf')],
        ['file' => config('livewire.temporary_file_upload.rules')],
    )->passes())->toBeFalse();
});

it('schedules the export cleanup daily', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains($event->command, 'mumder:prune-exports'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 0 * * *');
});

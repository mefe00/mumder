<?php

use App\Models\FormSubmission;
use App\Models\MembershipApplication;
use App\Models\ScholarshipApplication;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

const SECRET_NOTE = 'Aday hakkinda gizli degerlendirme metni';

function activitiesOf(object $record): Collection
{
    return Activity::query()
        ->where('subject_type', $record->getMorphClass())
        ->where('subject_id', $record->getKey())
        ->get();
}

it('logs an internal note change as a marker, never the note text', function (string $factory) {
    Storage::fake('local');
    $record = $factory::factory()->create(['internal_note' => 'Ilk not metni']);
    $record->update(['internal_note' => SECRET_NOTE]);

    $activities = activitiesOf($record);
    $update = $activities->firstWhere('event', 'updated');

    expect($update->properties['attributes']['internal_note'])->toBe('[değiştirildi]')
        ->and($update->properties['old']['internal_note'])->toBe('[değiştirildi]')
        ->and(json_encode($activities->pluck('properties')))->not->toContain(SECRET_NOTE)->not->toContain('Ilk not metni');
})->with([
    'form submission' => [FormSubmission::class],
    'membership' => [MembershipApplication::class],
    'scholarship' => [ScholarshipApplication::class],
]);

it('keeps the note text out of the deleted event', function () {
    $record = MembershipApplication::factory()->create(['internal_note' => SECRET_NOTE]);
    $record->delete();

    $deleted = Activity::query()->where('event', 'deleted')->latest('id')->first();

    expect($deleted)->not->toBeNull()
        ->and(json_encode($deleted->properties))->not->toContain(SECRET_NOTE);
});

it('clears the properties of every activity row of a deleted application but keeps the events', function () {
    $record = MembershipApplication::factory()->create();
    $record->update(['internal_note' => SECRET_NOTE, 'status' => 'islemde']);
    activity()->performedOn($record)->event('revealed')->withProperties(['fields' => ['phone']])->log('revealed');
    $other = MembershipApplication::factory()->create();
    $other->update(['internal_note' => 'baska not']);

    expect(activitiesOf($record)->count())->toBeGreaterThanOrEqual(3);

    $record->delete();

    $rows = activitiesOf($record);

    expect($rows->pluck('event')->all())->toContain('updated', 'revealed', 'deleted')
        ->and($rows->every(fn (Activity $a): bool => $a->properties->isEmpty()))->toBeTrue()
        ->and(activitiesOf($other)->every(fn (Activity $a): bool => $a->properties->isNotEmpty()))->toBeTrue();
});

it('clears the activity properties when an application is pruned', function () {
    Storage::fake('local');
    $record = ScholarshipApplication::factory()->create();
    $record->update(['internal_note' => SECRET_NOTE]);
    $record->forceFill(['retention_until' => today()->subDay()->toDateString()])->save();

    $this->artisan('model:prune', ['--model' => ScholarshipApplication::class])->assertSuccessful();

    $rows = activitiesOf($record);

    expect(ScholarshipApplication::query()->count())->toBe(0)
        ->and($rows)->not->toBeEmpty()
        ->and($rows->every(fn (Activity $a): bool => $a->properties->isEmpty()))->toBeTrue();
});

it('schedules the activity log cleanup daily with a 365 day retention', function () {
    $events = collect(app(Schedule::class)->events())
        ->map(fn (Event $event): string => $event->command);

    expect($events->contains(fn (string $c): bool => str_contains($c, 'activitylog:clean')))->toBeTrue()
        ->and(config('activitylog.delete_records_older_than_days'))->toBe(365);
});

it('does not prune approved membership applications even when their retention has passed', function () {
    $approved = MembershipApplication::factory()->create();
    $approved->forceFill(['approved_at' => now()->subYear(), 'retention_until' => today()->subDay()->toDateString()])->save();
    $pending = MembershipApplication::factory()->create();
    $pending->forceFill(['retention_until' => today()->subDay()->toDateString()])->save();

    $this->artisan('model:prune', ['--model' => MembershipApplication::class])->assertSuccessful();

    expect(MembershipApplication::query()->pluck('id')->all())->toBe([$approved->id]);
});

it('still prunes expired form submissions and scholarship applications whatever their approval state', function () {
    Storage::fake('local');
    $submission = FormSubmission::factory()->create();
    $submission->forceFill(['retention_until' => today()->subDay()->toDateString()])->save();
    $scholarship = ScholarshipApplication::factory()->create();
    $scholarship->forceFill(['retention_until' => today()->subDay()->toDateString()])->save();

    $this->artisan('model:prune')->assertSuccessful();

    expect(FormSubmission::query()->count())->toBe(0)
        ->and(ScholarshipApplication::query()->count())->toBe(0);
});

<?php

use App\Models\MembershipApplication;
use App\Models\ScholarshipApplication;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

function prunableScholarship(string $retention): array
{
    $application = ScholarshipApplication::factory()->create();
    $media = $application->addMediaFromString("%PDF-1.4\n%%EOF\n")->usingFileName('belge.pdf')->toMediaCollection('documents');
    $application->forceFill(['retention_until' => $retention])->save();

    return [$application, $media];
}

it('prunes expired scholarship applications together with their private documents', function () {
    Storage::fake('local');

    [$expired, $expiredMedia] = prunableScholarship(today()->subDay()->toDateString());
    [$today, $todayMedia] = prunableScholarship(today()->toDateString());
    [$future, $futureMedia] = prunableScholarship(today()->addDay()->toDateString());

    $expiredPath = $expiredMedia->getPathRelativeToRoot();
    $todayPath = $todayMedia->getPathRelativeToRoot();

    Storage::disk('local')->assertExists($expiredPath);

    $this->artisan('model:prune', ['--model' => ScholarshipApplication::class])->assertSuccessful();

    expect(ScholarshipApplication::query()->pluck('id')->all())->toEqualCanonicalizing([$today->id, $future->id])
        ->and(Media::query()->whereKey($expiredMedia->getKey())->exists())->toBeFalse()
        ->and(Media::query()->whereKey($todayMedia->getKey())->exists())->toBeTrue();

    Storage::disk('local')->assertMissing($expiredPath);
    Storage::disk('local')->assertExists($todayPath);
    Storage::disk('local')->assertExists($futureMedia->getPathRelativeToRoot());
});

it('never prunes rows without a retention date', function () {
    Storage::fake('local');
    $forever = ScholarshipApplication::factory()->create();
    $membership = MembershipApplication::factory()->create();

    $this->artisan('model:prune')->assertSuccessful();

    expect(ScholarshipApplication::query()->whereKey($forever->id)->exists())->toBeTrue()
        ->and(MembershipApplication::query()->whereKey($membership->id)->exists())->toBeTrue();
});

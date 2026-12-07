<?php

namespace App\Jobs;

use App\Enums\PageFormType;
use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Filament\Resources\MembershipApplications\MembershipApplicationResource;
use App\Filament\Resources\ScholarshipApplications\ScholarshipApplicationResource;
use App\Mail\ApplicationReceived;
use App\Models\FormSubmission;
use App\Models\MembershipApplication;
use App\Models\ScholarshipApplication;
use App\Settings\GeneralSettings;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class NotifyApplication implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public readonly PageFormType $type, public readonly int $recordId) {}

    public static function recipient(PageFormType $type): ?string
    {
        $settings = app(GeneralSettings::class);

        return match ($type) {
            PageFormType::Contact => $settings->contact_notification_email,
            PageFormType::Donation => $settings->donation_notification_email,
            PageFormType::Membership => $settings->membership_notification_email,
            PageFormType::Scholarship => $settings->scholarship_notification_email,
        };
    }

    public function handle(): void
    {
        $record = $this->record();

        if ($record === null || $record->getAttribute('notice_status') === 'sent') {
            return;
        }

        $recipient = self::recipient($this->type);

        if (blank($recipient)) {
            $record->forceFill(['notice_status' => 'unconfigured'])->saveQuietly();

            return;
        }

        $resource = match ($this->type) {
            PageFormType::Membership => MembershipApplicationResource::class,
            PageFormType::Scholarship => ScholarshipApplicationResource::class,
            default => FormSubmissionResource::class,
        };

        Mail::to($recipient)->send(new ApplicationReceived($this->type, $resource::getUrl('view', ['record' => $record], panel: 'panel')));
        $record->forceFill(['notice_status' => 'sent'])->saveQuietly();
    }

    public function failed(): void
    {
        $record = $this->record();

        if ($record !== null && $record->getAttribute('notice_status') !== 'sent') {
            $record->forceFill(['notice_status' => 'failed'])->saveQuietly();
        }
    }

    private function record(): MembershipApplication|ScholarshipApplication|FormSubmission|null
    {
        return match ($this->type) {
            PageFormType::Membership => MembershipApplication::query()->find($this->recordId),
            PageFormType::Scholarship => ScholarshipApplication::query()->find($this->recordId),
            default => FormSubmission::query()->where('type', $this->type->value)->find($this->recordId),
        };
    }
}

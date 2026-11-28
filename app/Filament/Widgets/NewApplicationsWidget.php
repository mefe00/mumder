<?php

namespace App\Filament\Widgets;

use App\Enums\ApplicationStatus;
use App\Enums\FormSubmissionType;
use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Filament\Resources\MembershipApplications\MembershipApplicationResource;
use App\Filament\Resources\ScholarshipApplications\ScholarshipApplicationResource;
use App\Models\FormSubmission;
use App\Models\MembershipApplication;
use App\Models\ScholarshipApplication;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Number of applications waiting in status "yeni", one card per type. A card exists only for
 * users who may list that type, and shows a count only (no applicant data). Without any
 * permitted type the widget does not render.
 */
class NewApplicationsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 10;

    protected ?string $heading = 'Yeni başvurular';

    public static function canView(): bool
    {
        return MembershipApplicationResource::canViewAny()
            || ScholarshipApplicationResource::canViewAny()
            || FormSubmissionResource::canViewAny();
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $stats = [];

        if (MembershipApplicationResource::canViewAny()) {
            $stats[] = Stat::make('Üyelik başvuruları', MembershipApplication::query()->where('status', ApplicationStatus::New)->count())
                ->url(MembershipApplicationResource::getUrl('index', ['filters' => self::newFilter()]));
        }

        if (ScholarshipApplicationResource::canViewAny()) {
            $stats[] = Stat::make('Burs başvuruları', ScholarshipApplication::query()->where('status', ApplicationStatus::New)->count())
                ->url(ScholarshipApplicationResource::getUrl('index', ['filters' => self::newFilter()]));
        }

        if (FormSubmissionResource::canViewAny()) {
            foreach ([
                [FormSubmissionType::Contact, 'İletişim mesajları'],
                [FormSubmissionType::Donation, 'Bağış taahhütleri'],
            ] as [$type, $label]) {
                $stats[] = Stat::make($label, FormSubmission::query()->where('type', $type)->where('status', ApplicationStatus::New)->count())
                    ->url(FormSubmissionResource::getUrl('index', [
                        'filters' => ['type' => ['value' => $type->value], ...self::newFilter()],
                    ]));
            }
        }

        return $stats;
    }

    /**
     * Query string state of the "Durum" select filter of the application lists (?filters[status][value]=yeni).
     *
     * @return array<string, array<string, string>>
     */
    private static function newFilter(): array
    {
        return ['status' => ['value' => ApplicationStatus::New->value]];
    }
}

<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Which form a "form" template page shows (pages.template_options.form_type).
 */
enum PageFormType: string implements HasLabel
{
    case Membership = 'uyelik';
    case Scholarship = 'burs';
    case Donation = 'bagis';
    case Contact = 'iletisim';

    public function consentType(): ConsentType
    {
        return ConsentType::from($this->value);
    }

    public function submissionType(): ?FormSubmissionType
    {
        return FormSubmissionType::tryFrom($this->value);
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Membership => 'Üyelik başvurusu',
            self::Scholarship => 'Burs başvurusu',
            self::Donation => 'Bağış taahhüdü',
            self::Contact => 'İletişim',
        };
    }
}

<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Layout of a fixed page. Some templates take options (stored in pages.template_options).
 */
enum PageTemplate: string implements HasLabel
{
    case Default = 'default';
    case Board = 'board';
    case Founders = 'founders';
    case Representatives = 'representatives';
    case Documents = 'documents';
    case Faq = 'faq';
    case Contact = 'contact';
    case Form = 'form';

    public function getLabel(): string
    {
        return match ($this) {
            self::Default => 'Standart',
            self::Board => 'Kurul listesi',
            self::Founders => 'Kurucular ve önceki başkanlar',
            self::Representatives => 'Temsilcilikler',
            self::Documents => 'Belgeler',
            self::Faq => 'Sıkça sorulan sorular',
            self::Contact => 'İletişim',
            self::Form => 'Form sayfası',
        };
    }

    /**
     * Keys of template_options this template accepts.
     *
     * @return array<int, string>
     */
    public function optionKeys(): array
    {
        return match ($this) {
            self::Board => ['board_id'],
            self::Representatives => ['scope'],
            self::Documents, self::Faq => ['category'],
            self::Form => ['form_type'],
            default => [],
        };
    }
}

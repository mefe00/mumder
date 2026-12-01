<?php

namespace Database\Seeders;

use App\Models\Board;
use App\Models\Service;
use App\Settings\HomepageSettings;
use Illuminate\Database\Seeder;

/**
 * Real home page content: the "Neler Sunuyoruz" cards (texts of the old site) and the president's message.
 * Safe to run repeatedly: it only fills what is empty and never overwrites what was edited in the panel.
 * The "Sayılarla MÜMDER" figures are left empty on purpose (client input).
 */
class HomepageContentSeeder extends Seeder
{
    /** @var list<array{0: string, 1: string, 2: string|null}> title, description, link */
    private const SERVICES = [
        ['Burs Programları', 'İhtiyaç sahibi öğrencilerimize eğitim hayatlarında destek sağlıyoruz.', '/burs'],
        ['Kariyer Desteği', 'Mezunlarımızın iş hayatına başlamaları için rehberlik ve network imkanı sunuyoruz.', null],
        ['Networking', 'Güçlü bir mezun ağı ile profesyonel bağlantılar kurmanıza yardımcı oluyoruz.', null],
        ['Akademi & Eğitim', 'Sertifika programları ve teknik eğitimlerle gelişiminize katkı sunuyoruz.', null],
        ['Sosyal Etkinlikler', 'Geziler ve buluşmalarla mezunlarımız arasındaki bağları güçlendiriyoruz.', null],
        ['Atölye Çalışmaları', 'Derneğimiz, belirli bir konuda bilgi paylaşım ya da uygulamaların yapıldığı, temelinde paylaşım ve etkileşime dayalı, bir süre devam eden atölye çalışmaları düzenlemektedir.', null],
        ['Konferanslar & Seminerler', 'Derneğimiz, tüm üniversite öğrencilerini ve mezunlarını kapsayan, alanında en iyi isimleri organize ederek üniversite içinde ve dışında konferans ve seminerler düzenlemektedir.', null],
        ['Üye Avantaj Anlaşmaları', 'Derneğimiz, mezun ve mensuplarına yüzdelik veya belli bir tutarda indirim ve fırsat sunacak kurumlar ile anlaşmalar düzenler. Bu vesile ile mezun ve mensuplarımız anlaşmalı kurumdan alışveriş yaptıklarında indirim ve fırsatlar kazanırlar.', null],
    ];

    private const PRESIDENT_NAME = 'Mehmet Genç';

    private const PRESIDENT_TITLE = 'Yönetim Kurulu Başkanı';

    private const PRESIDENT_QUOTE = 'Marmara Üniversitesi’nin köklü geçmişinden aldığımız güçle mezunlarımız arasındaki bağları kuvvetlendirmek, yeni mezunlarımıza kariyer yolculuklarında rehberlik etmek ve üniversitemizin marka değerine katkı sağlamak için yola çıktık.';

    public function run(): void
    {
        $this->seedServices();
        $this->seedPresident();
    }

    private function seedServices(): void
    {
        // Any row, trashed ones included, means the cards are managed in the panel already.
        if (Service::withTrashed()->exists()) {
            return;
        }

        // sort_order follows the creation order.
        foreach (self::SERVICES as [$title, $description, $link]) {
            Service::query()->create([
                'title' => $title,
                'description' => $description,
                'link' => $link,
            ]);
        }
    }

    private function seedPresident(): void
    {
        $settings = app(HomepageSettings::class);

        if (blank($settings->president_name)) {
            $settings->president_name = $this->chairName() ?? self::PRESIDENT_NAME;
        }

        if (blank($settings->president_title)) {
            $settings->president_title = self::PRESIDENT_TITLE;
        }

        if (blank($settings->president_quote)) {
            $settings->president_quote = self::PRESIDENT_QUOTE;
        }

        $settings->save();
    }

    /**
     * Name of the current chair of the Yönetim Kurulu, when one is recorded.
     */
    private function chairName(): ?string
    {
        $chair = Board::query()->where('slug', 'yonetim-kurulu')->first()
            ?->currentMembers()
            ->where('is_chair', true)
            ->with('person')
            ->reorder()->orderBy('sort_order')->orderBy('id')
            ->first();

        return $chair?->person?->name;
    }
}

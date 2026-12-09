<?php

namespace App\Support;

use App\Enums\DocumentCategory;
use App\Enums\FaqCategory;
use App\Enums\PageFormType;
use App\Enums\PageTemplate;
use App\Enums\RepresentativeScope;
use App\Models\Board;
use App\Models\BoardMember;
use App\Models\Document;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Person;
use App\Models\Representative;
use App\Settings\DonationSettings;
use App\Settings\GeneralSettings;
use App\Settings\SocialSettings;
use Database\Seeders\SiteStructureSeeder;

/**
 * Data a public fixed page hands to its view "pages.page.{template}".
 *
 * Common to every template: page, body (cleaned), hasBody (the body has real text, not just markup, blanks or the seeder's placeholder), breadcrumbs (Ana Sayfa first, the page last), sectionNav (list of label, url, active and description: the child's own seo_description, null when empty or a placeholder; nothing is made up from its body).
 * Then the keys of the template (see forTemplate()); the page "baskandan-mesaj" also gets president.
 *
 * The page and every ancestor must be published; PageController resolves the chain before it calls this.
 */
final class PageData
{
    /** Slug of the "Başkan'dan Mesaj" page (same as HomeContent's). */
    private const PRESIDENT_PAGE_SLUG = 'baskandan-mesaj';

    /**
     * @param  list<Page>  $chain  root first, the page itself last; all published
     * @return array<string, mixed>
     */
    public static function for(Page $page, array $chain): array
    {
        $root = $chain[0];
        $paths = [];
        $crumbs = [['label' => 'Ana Sayfa', 'url' => '/']];

        foreach ($chain as $node) {
            $paths[] = $node->slug;
            $crumbs[] = ['label' => $node->title, 'url' => '/'.implode('/', $paths)];
        }

        $chainIds = array_map(fn (Page $node): int => $node->id, $chain);

        $sectionNav = $root->children()->published()->get()
            ->map(fn (Page $child): array => [
                'label' => $child->title,
                'url' => '/'.$root->slug.'/'.$child->slug,
                'description' => self::filled((string) $child->getAttribute('seo_description')),
                'active' => in_array($child->id, $chainIds, true),
            ])
            ->all();

        $body = RichText::clean($page->body, allowImages: true);

        return [
            'page' => $page,
            'body' => $body,
            'hasBody' => self::hasMeaningfulText($body),
            'breadcrumbs' => $crumbs,
            'sectionNav' => $sectionNav,
            ...self::forTemplate($page),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function forTemplate(Page $page): array
    {
        $options = (array) $page->template_options;

        return match ($page->template) {
            PageTemplate::Board => self::board($options),
            PageTemplate::Founders => self::founders(),
            PageTemplate::Representatives => self::representatives($options),
            PageTemplate::Documents => self::documents($options),
            PageTemplate::Faq => self::faqs($options),
            PageTemplate::Contact => self::contact(),
            PageTemplate::Form => self::form($options),
            default => $page->slug === self::PRESIDENT_PAGE_SLUG ? self::president() : [],
        };
    }

    /**
     * The chair's name, title and photo for "Başkan'dan Mesaj" (same shape as HomeContent::president(); null while the settings are empty).
     *
     * @return array{president: array{name: string, title: string, quote: string, photoUrl: string|null, url: string|null}|null}
     */
    private static function president(): array
    {
        return ['president' => app(HomeContent::class)->president(requireQuote: false)];
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{board: ?Board, members: list<array<string, mixed>>}
     */
    private static function board(array $options): array
    {
        $board = isset($options['board_id']) ? Board::query()->find((int) $options['board_id']) : null;

        if (! $board instanceof Board) {
            return ['board' => null, 'members' => []];
        }

        $members = $board->currentMembers()->with('person.media')->get()
            ->filter(fn (BoardMember $member): bool => ! $member->person->trashed())
            ->map(fn (BoardMember $member): array => self::personRow($member->person, $member->role) + [
                'isChair' => $member->is_chair,
                'termStart' => $member->term_start,
                'termEnd' => $member->term_end,
            ])
            ->values()
            ->all();

        return ['board' => $board, 'members' => $members];
    }

    /**
     * @return array{founders: list<array<string, mixed>>, formerChairs: list<array<string, mixed>>}
     */
    private static function founders(): array
    {
        $founders = Person::query()->founders()->with('media')->orderBy('name')->orderBy('id')->get()
            ->map(fn (Person $person): array => self::personRow($person, $person->title))
            ->all();

        $board = Board::query()->where('slug', 'yonetim-kurulu')->first();

        $formerChairs = $board === null ? [] : $board->formerChairs()->with('person.media')->get()
            ->filter(fn (BoardMember $member): bool => ! $member->person->trashed())
            ->map(fn (BoardMember $member): array => self::personRow($member->person, $member->role) + [
                'termStart' => $member->term_start,
                'termEnd' => $member->term_end,
            ])
            ->values()
            ->all();

        return ['founders' => $founders, 'formerChairs' => $formerChairs];
    }

    /**
     * Representatives of one scope, grouped by place in the panel's order.
     *
     * @param  array<string, mixed>  $options
     * @return array{representatives: list<array{location: string, items: list<array<string, mixed>>}>}
     */
    private static function representatives(array $options): array
    {
        $scope = RepresentativeScope::tryFrom((string) ($options['scope'] ?? ''));

        if ($scope === null) {
            return ['representatives' => []];
        }

        $groups = [];

        foreach (Representative::query()->where('scope', $scope->value)->ordered()->with('person.media')->get() as $representative) {
            if ($representative->person->trashed()) {
                continue;
            }

            $groups[$representative->location_name][] = self::personRow($representative->person, $representative->person->title) + [
                'phone' => filled($representative->contact_phone) ? $representative->contact_phone : null,
                'email' => filled($representative->contact_email) ? $representative->contact_email : null,
            ];
        }

        $result = [];

        foreach ($groups as $location => $items) {
            $result[] = ['location' => (string) $location, 'items' => $items];
        }

        return ['representatives' => $result];
    }

    /**
     * Documents of one category (all categories when the page has none), newest year first; a document without a file is not listed.
     *
     * @param  array<string, mixed>  $options
     * @return array{documents: list<array<string, mixed>>}
     */
    private static function documents(array $options): array
    {
        $query = Document::query();

        if (isset($options['category'])) {
            $category = DocumentCategory::tryFrom((string) $options['category']);

            if ($category === null) {
                return ['documents' => []];
            }

            $query->where('category', $category->value);
        }

        $documents = $query->orderByRaw('year is null')->orderByDesc('year')->orderByDesc('id')->with('media')->get()
            ->map(function (Document $document): ?array {
                $url = $document->fileUrl();

                return $url === null ? null : [
                    'title' => $document->title,
                    'year' => $document->year,
                    'category' => $document->category->getLabel(),
                    'url' => $url,
                    'type' => $document->fileType(),
                    'size' => $document->getFirstMedia('file')?->human_readable_size,
                ];
            })
            ->filter()
            ->values()
            ->all();

        return ['documents' => $documents];
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{faqs: list<array{question: string, answer: string}>}
     */
    private static function faqs(array $options): array
    {
        $query = Faq::query();

        if (isset($options['category'])) {
            $category = FaqCategory::tryFrom((string) $options['category']);

            if ($category === null) {
                return ['faqs' => []];
            }

            $query->inCategory($category);
        }

        $faqs = $query->ordered()->get()
            ->map(fn (Faq $faq): array => ['question' => $faq->question, 'answer' => RichText::clean($faq->answer)])
            ->all();

        return ['faqs' => $faqs];
    }

    /**
     * Name, address, phone and e-mail of the association and its social accounts. A value that is still a
     * "{{PLACEHOLDER}}" or empty is null; an account that is not an http(s) address is left out.
     *
     * @return array{contact: array<string, ?string>, socials: list<array{key: string, label: string, url: string}>}
     */
    private static function contact(): array
    {
        $general = app(GeneralSettings::class);
        $social = app(SocialSettings::class);

        $contact = [
            'name' => self::filled($general->org_full_name),
            'address' => self::filled($general->address),
            'phone' => self::filled($general->phone),
            'email' => self::filled($general->email),
        ];

        $names = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'x' => 'X', 'youtube' => 'YouTube', 'nsosyal' => 'NSosyal'];
        $socials = [];

        foreach ($names as $key => $label) {
            $url = self::filled($social->{$key});

            if ($url !== null && preg_match('/^https?:\/\/[^\s<>"]+$/i', $url) === 1) {
                $socials[] = ['key' => $key, 'label' => $label, 'url' => $url];
            }
        }

        return ['contact' => $contact, 'socials' => $socials];
    }

    /**
     * The form type and, for donation pages, the bank accounts from DonationSettings.
     *
     * @param  array<string, mixed>  $options
     * @return array{formType: ?PageFormType, bankAccounts: list<array<string, ?string>>}
     */
    private static function form(array $options): array
    {
        $type = PageFormType::tryFrom((string) ($options['form_type'] ?? ''));
        $accounts = [];

        if ($type === PageFormType::Donation) {
            foreach (app(DonationSettings::class)->bank_accounts as $account) {
                if (self::filled($account['iban'] ?? null) !== null) {
                    $accounts[] = $account;
                }
            }
        }

        return ['formType' => $type, 'bankAccounts' => $accounts];
    }

    /**
     * @return array<string, mixed>
     */
    private static function personRow(Person $person, ?string $role): array
    {
        return [
            'name' => $person->name,
            'role' => filled($role) ? $role : null,
            'photoUrl' => $person->photoUrl(),
            'photoSrcset' => $person->responsiveSrcset('photo'),
            'photoAlt' => (string) $person->photo_alt,
            'biography' => self::plainText((string) $person->bio) !== '' ? $person->bio : null,
            'person' => $person,
        ];
    }

    /**
     * Whether the cleaned body holds visible text: tags, entities, blanks (NBSP included) are ignored and the
     * seeder's placeholder text does not count.
     */
    private static function hasMeaningfulText(string $html): bool
    {
        $text = self::plainText($html);

        return str_contains($html, '<img ') || ($text !== '' && $text !== self::plainText(SiteStructureSeeder::PLACEHOLDER));
    }

    private static function plainText(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $text));
    }

    /**
     * The trimmed value, or null when it is empty or a "{{PLACEHOLDER}}".
     */
    private static function filled(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' || preg_match('/\{\{.*\}\}/s', $value) === 1 ? null : $value;
    }
}

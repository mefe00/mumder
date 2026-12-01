{{--
    The site footer (direction D): navy-deep, rounded top corners, a gold line on top; white text, navy-line for secondary text, navy for the
    dividers, light gold focus ring (data-surface="dark"). A setting that still holds a "{{PLACEHOLDER}}" is not printed. Gets its data itself:
    GeneralSettings (full name, address, phone, e-mail), SocialSettings, FooterSettings (copyright holder, footer text), the footer menu and
    the header menu (for the quick links).

    menu         tree of App\Support\MenuNode (SiteMenu::tree(MenuLocation::Footer)); read here when not given. The previews pass
                 the tree with draft pages included, as they do for the header.
    header-menu  tree of the header menu, where the quick links are looked up; read here when not given.
    current-path path of the current page (default request()->path()); the menu link of that page gets aria-current="page".

    Columns, left to right: the organisation (white logo, full name, footer text, social accounts); one column for every root item of
    the footer menu that has children (heading = its label, so the panel decides it: "Hakkımızda" in the seed); "Hızlı Erişim"; "İletişim"
    (address, phone, e-mail; when none is filled in, a link to the contact page, so the column is not empty). Root items without
    children stand in the bottom row beside the copyright line. 4 columns from 1024 px (the organisation 3 grid columns wide, the others 2), 2 x 2 from 768 px; on a
    phone the organisation and the contact column are full width and the link columns sit side by side.

    The quick links are the addresses in $quickPaths, looked up in the HEADER menu (label and address come from the menu). That way a page
    that is a draft, scheduled or deleted never becomes a dead link here, and a renamed menu item is renamed here too; a list kept in this
    file would know neither. An address the header menu does not have is left out; with none, the column is left out.

    The copyright line holds the copyright holder from the settings; while that is still the short name ("MÜMDER", the default) it prints the
    association's full name. The footer text (Alt bilgi metni) is the short text under the full name; while it is empty, a DRAFT sentence
    stands in for it (in line with the welcome sentence of the home page; the wording waits for the association's approval).
--}}
@props(['menu' => null, 'headerMenu' => null, 'currentPath' => null])

@php
    $general = app(\App\Settings\GeneralSettings::class);
    $social = app(\App\Settings\SocialSettings::class);
    $footerSettings = app(\App\Settings\FooterSettings::class);

    $menu ??= \App\Support\SiteMenu::tree(\App\Enums\MenuLocation::Footer);
    $headerMenu ??= \App\Support\SiteMenu::tree(\App\Enums\MenuLocation::Header);
    $currentPath ??= request()->path();

    $columns = $menu->filter(fn ($node) => $node->children->isNotEmpty())->values();
    $flat = $menu->filter(fn ($node) => $node->children->isEmpty())->values();

    // Every entry of the header menu, whatever its level.
    $everyNode = fn ($nodes) => $nodes->flatMap(fn ($node) => [$node, ...$node->children->flatMap(fn ($child) => [$child, ...$child->children->all()])->all()]);
    $allNodes = $everyNode($headerMenu);
    $quickPaths = ['burs/burs-basvurusu', 'burs/burs-ver', 'uye-ol', 'medya/haberler', 'faaliyetler/etkinlikler', 'iletisim'];
    // A group takes the address of its first child ("Medya" and "Haberler" are both /medya/haberler): an entry without children wins.
    $nodeAt = fn (string $path) => $allNodes->first(fn ($node) => $node->children->isEmpty() && $node->isCurrent($path))
        ?? $allNodes->first(fn ($node) => $node->isCurrent($path));
    $quick = collect($quickPaths)->map($nodeAt)->filter()->values();
    $contactPage = $nodeAt('iletisim');

    $names = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'x' => 'X', 'youtube' => 'YouTube', 'nsosyal' => 'NSosyal'];

    // An account that is still a placeholder ("{{NSOSYAL_LINKI}}") or is not an http(s) address is not printed.
    $accounts = collect($names)
        ->map(fn ($name, $key) => ['icon' => $key, 'label' => 'MÜMDER '.$name, 'url' => trim((string) $social->{$key})])
        ->filter(fn ($account) => preg_match('/^https?:\/\/[^\s<>"]+$/i', $account['url']) === 1);

    // Settings that still hold a "{{PLACEHOLDER}}" are not printed as they are.
    $real = fn (?string $value): string => str_contains((string) $value, '{{') ? '' : trim((string) $value);

    $fullName = 'Marmara Üniversitesi Mezun ve Mensupları Derneği';
    $orgName = $real($general->org_full_name) ?: $fullName;
    $about = $real($footerSettings->footer_text) ?: 'Marmara’nın mezunlarını buluşturuyor, öğrencilerine burs veriyor.';
    $holder = $real($footerSettings->copyright_holder);
    $holder = in_array($holder, ['', 'MÜMDER'], true) ? $fullName : $holder;

    $address = $real($general->address);
    $phone = $real($general->phone);
    $email = $real($general->email);
    $dialable = preg_replace('/[^\d+]/', '', $phone);
    $hasContact = $address !== '' || $phone !== '' || $email !== '';
    $showContact = $hasContact || $contactPage !== null;

    // The organisation takes 3 of the grid columns from 1024 px, every link column 2: 5, 7, 9 or 11 columns in all.
    $count = $columns->count() + ($quick->isNotEmpty() ? 1 : 0) + ($showContact ? 1 : 0);
    $grid = match (true) {
        $count <= 1 => 'lg:grid-cols-5',
        $count === 2 => 'lg:grid-cols-7',
        $count === 3 => 'lg:grid-cols-9',
        default => 'lg:grid-cols-11',
    };

    $link = 'inline-flex min-h-10 min-w-11 items-center break-words text-sm text-navy-line underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 hover:text-white hover:decoration-gold';
    $plain = 'inline-flex min-h-10 items-center break-words text-sm text-navy-line';
    $heading = 'font-serif text-lg font-semibold text-white';
@endphp

<footer {{ $attributes->class(['rounded-t-xl border-t-2 border-gold bg-navy-deep text-white']) }} data-surface="dark">
    <x-container class="py-14 md:py-16">
        <div @class(['grid grid-cols-2 gap-x-6 gap-y-10 md:gap-x-10 md:gap-y-12', $grid])>
            <div data-footer-org class="col-span-2 min-w-0 md:col-span-1 lg:col-span-3">
                <x-logo tone="light" size="xl" />
                <p class="mt-5 text-lg font-semibold break-words text-white">{{ $orgName }}</p>
                <p class="mt-2 max-w-prose text-sm break-words text-navy-line">{{ $about }}</p>

                @if ($accounts->isNotEmpty())
                    <ul class="mt-5 flex flex-wrap gap-2">
                        @foreach ($accounts as $account)
                            <li>
                                <a href="{{ $account['url'] }}" rel="noopener" aria-label="{{ $account['label'] }}" class="inline-flex size-11 items-center justify-center rounded-full border border-navy-mid text-navy-line transition-colors duration-200 hover:border-gold hover:text-gold-light">
                                    <x-icon :name="$account['icon']" class="size-5" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @foreach ($columns as $index => $column)
                <nav data-footer-column aria-labelledby="footer-column-{{ $index }}" class="min-w-0 lg:col-span-2">
                    <h2 id="footer-column-{{ $index }}" class="{{ $heading }}">{{ $column->label }}</h2>
                    <span aria-hidden="true" class="title-bar mt-3"></span>
                    <ul class="mt-4">
                        @foreach ($column->children as $item)
                            <li>
                                @if (filled($item->url))
                                    <a href="{{ $item->url }}" @if ($item->isCurrent($currentPath)) aria-current="page" @endif class="{{ $link }}">{{ $item->label }}</a>
                                @else
                                    <span class="{{ $plain }}">{{ $item->label }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endforeach

            @if ($quick->isNotEmpty())
                <nav data-footer-quick aria-labelledby="footer-quick" class="min-w-0 lg:col-span-2">
                    <h2 id="footer-quick" class="{{ $heading }}">Hızlı Erişim</h2>
                    <span aria-hidden="true" class="title-bar mt-3"></span>
                    <ul class="mt-4">
                        @foreach ($quick as $item)
                            <li><a href="{{ $item->url }}" @if ($item->isCurrent($currentPath)) aria-current="page" @endif class="{{ $link }}">{{ $item->label }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif

            @if ($showContact)
                <div data-footer-contact class="col-span-2 min-w-0 md:col-span-1 lg:col-span-2">
                    <h2 class="{{ $heading }}">İletişim</h2>
                    <span aria-hidden="true" class="title-bar mt-3"></span>

                    @if ($hasContact)
                        @if ($address !== '')
                            <address class="mt-4 text-sm break-words whitespace-pre-line text-navy-line not-italic">{{ $address }}</address>
                        @endif
                        <ul @class(['mt-2' => $address !== '', 'mt-4' => $address === ''])>
                            @if ($phone !== '')
                                <li>
                                    @if (preg_match('/\d/', $dialable) === 1)
                                        <a href="tel:{{ $dialable }}" class="{{ $link }}">{{ $phone }}</a>
                                    @else
                                        <span class="{{ $plain }}">{{ $phone }}</span>
                                    @endif
                                </li>
                            @endif
                            @if ($email !== '')
                                <li><a href="mailto:{{ $email }}" class="{{ $link }}">{{ $email }}</a></li>
                            @endif
                        </ul>
                    @else
                        <p class="mt-4"><a href="{{ $contactPage->url }}" @if ($contactPage->isCurrent($currentPath)) aria-current="page" @endif class="{{ $link }}">İletişim sayfası</a></p>
                    @endif
                </div>
            @endif
        </div>

        <div data-footer-legal class="mt-12 flex flex-col gap-2 border-t border-navy pt-6 text-sm lg:flex-row lg:items-center lg:justify-between lg:gap-8">
            <p class="text-navy-line">© {{ now('Europe/Istanbul')->year }} {{ $holder }}</p>

            @if ($flat->isNotEmpty())
                <nav aria-label="Yasal bağlantılar">
                    <ul class="flex flex-wrap gap-x-6">
                        @foreach ($flat as $item)
                            <li>
                                @if (filled($item->url))
                                    <a href="{{ $item->url }}" @if ($item->isCurrent($currentPath)) aria-current="page" @endif class="{{ $link }}">{{ $item->label }}</a>
                                @else
                                    <span class="{{ $plain }}">{{ $item->label }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endif
        </div>
    </x-container>
</footer>

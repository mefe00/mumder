{{--
    The site footer (direction D): navy-deep, rounded top corners, a gold line on top; white text, navy-line for secondary text, navy for the
    dividers, light gold focus ring (data-surface="dark"). A setting that still holds a "{{PLACEHOLDER}}" is not printed. Gets its data itself: GeneralSettings (name, address, phone, e-mail, logo), SocialSettings,
    FooterSettings (copyright holder, footer text) and the footer menu.

    menu         tree of App\Support\MenuNode (SiteMenu::tree(MenuLocation::Footer)); read here when not given. The previews pass
                 the tree with draft pages included, as they do for the header.
    current-path path of the current page (default request()->path()); the menu link of that page gets aria-current="page".

    Columns, left to right: the organisation (logo, full name, address, footer text), one column for every root item of the menu
    that has children (heading = its label), then the contact column (phone, e-mail, social accounts). Root items without children
    stand in the bottom row beside the copyright line. Only social accounts with a valid http(s) address are printed.
--}}
@props(['menu' => null, 'currentPath' => null])

@php
    $general = app(\App\Settings\GeneralSettings::class);
    $social = app(\App\Settings\SocialSettings::class);
    $footerSettings = app(\App\Settings\FooterSettings::class);

    $menu ??= \App\Support\SiteMenu::tree(\App\Enums\MenuLocation::Footer);
    $currentPath ??= request()->path();

    $columns = $menu->filter(fn ($node) => $node->children->isNotEmpty())->values();
    $flat = $menu->filter(fn ($node) => $node->children->isEmpty())->values();

    $names = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'x' => 'X', 'youtube' => 'YouTube', 'nsosyal' => 'NSosyal'];

    // An account that is still a placeholder ("{{NSOSYAL_LINKI}}") or is not an http(s) address is not printed.
    $accounts = collect($names)
        ->map(fn ($name, $key) => ['icon' => $key, 'label' => 'MÜMDER '.$name, 'url' => trim((string) $social->{$key})])
        ->filter(fn ($account) => preg_match('/^https?:\/\/[^\s<>"]+$/i', $account['url']) === 1);

    // Settings that still hold a "{{PLACEHOLDER}}" are not printed as they are.
    $real = fn (?string $value): string => str_contains((string) $value, '{{') ? '' : trim((string) $value);

    $orgName = $real($general->org_full_name);
    $address = $real($general->address);
    $phone = $real($general->phone);
    $email = $real($general->email);
    $hasContact = $phone !== '' || $email !== '' || $accounts->isNotEmpty();

    $total = 1 + $columns->count() + ($hasContact ? 1 : 0);
    $grid = match (true) {
        $total <= 1 => '',
        $total === 2 => 'lg:grid-cols-2',
        $total === 3 => 'lg:grid-cols-3',
        default => 'lg:grid-cols-4',
    };

    $link = 'inline-flex min-h-11 min-w-11 items-center break-words text-base text-navy-line underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-200 hover:text-white hover:decoration-gold';
    $plain = 'inline-flex min-h-11 items-center break-words text-base text-navy-line';
    $heading = 'font-serif text-lg font-semibold text-white';
@endphp

<footer {{ $attributes->class(['rounded-t-xl border-t-2 border-gold bg-navy-deep text-white']) }} data-surface="dark">
    <x-container class="py-16 md:py-20">
        <div @class(['grid gap-12 md:grid-cols-2 lg:gap-10', $grid])>
            <div data-footer-org class="min-w-0">
                <x-logo tone="light" size="lg" />
                @if ($orgName !== '')
                    <p class="mt-5 text-lg font-semibold break-words text-white">{{ $orgName }}</p>
                @endif
                @if ($address !== '')
                    <address class="mt-3 text-base break-words whitespace-pre-line text-navy-line not-italic">{{ $address }}</address>
                @endif
            </div>

            @foreach ($columns as $index => $column)
                <nav data-footer-column aria-labelledby="footer-column-{{ $index }}" class="min-w-0">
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

            @if ($hasContact)
                <div data-footer-contact class="min-w-0">
                    <h2 class="{{ $heading }}">İletişim</h2>
                    <span aria-hidden="true" class="title-bar mt-3"></span>

                    @if ($phone !== '' || $email !== '')
                        <ul class="mt-4">
                            @if ($phone !== '')
                                @php $dialable = preg_replace('/[^\d+]/', '', $phone); @endphp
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
                    @endif

                    @if ($accounts->isNotEmpty())
                        <ul class="mt-4 -ml-2.5 flex flex-wrap gap-1">
                            @foreach ($accounts as $account)
                                <li>
                                    <a href="{{ $account['url'] }}" rel="noopener" aria-label="{{ $account['label'] }}" class="inline-flex size-11 items-center justify-center rounded-full text-navy-line transition-colors duration-200 hover:bg-white/10 hover:text-gold-light">
                                        <x-icon :name="$account['icon']" class="size-6" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif
        </div>

        <div data-footer-legal class="mt-14 flex flex-col gap-4 border-t border-navy pt-8 text-sm md:flex-row md:items-center md:justify-between md:gap-8">
            <p class="text-navy-line">© {{ now('Europe/Istanbul')->year }} {{ $footerSettings->copyright_holder }}@if (filled($footerSettings->footer_text)) · {{ $footerSettings->footer_text }}@endif</p>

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

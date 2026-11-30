{{--
    The site footer, on the navy surface (a navy-soft line on top parts it from the navy-dark membership band above it): white text, navy-tint for secondary text, navy-soft for the divider, white focus ring
    (data-surface="dark"). Gets its data itself: GeneralSettings (name, address, phone, e-mail, logo), SocialSettings,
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

    $phone = trim((string) $general->phone);
    $email = trim((string) $general->email);
    $hasContact = $phone !== '' || $email !== '' || $accounts->isNotEmpty();

    $total = 1 + $columns->count() + ($hasContact ? 1 : 0);
    $grid = match (true) {
        $total <= 1 => '',
        $total === 2 => 'lg:grid-cols-2',
        $total === 3 => 'lg:grid-cols-3',
        default => 'lg:grid-cols-4',
    };

    $link = 'inline-flex min-h-10 items-center break-words text-white underline decoration-transparent decoration-2 underline-offset-4 transition-colors duration-150 hover:decoration-current';
    $plain = 'inline-flex min-h-10 items-center break-words text-navy-tint';
    $heading = 'font-serif text-xl font-semibold text-white';
@endphp

<footer {{ $attributes->class(['border-t border-navy-soft bg-navy text-white']) }} data-surface="dark">
    <x-container class="py-14 md:py-20">
        <div @class(['grid gap-10 md:grid-cols-2', $grid])>
            <div data-footer-org class="min-w-0">
                <x-logo tone="light" size="lg" />
                <p class="mt-5 text-lg font-semibold break-words text-white">{{ $general->org_full_name }}</p>
                <address class="mt-3 text-base break-words whitespace-pre-line text-navy-tint not-italic">{{ $general->address }}</address>
            </div>

            @foreach ($columns as $index => $column)
                <nav data-footer-column aria-labelledby="footer-column-{{ $index }}" class="min-w-0">
                    <h2 id="footer-column-{{ $index }}" class="{{ $heading }}">{{ $column->label }}</h2>
                    <ul class="mt-4 space-y-1">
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

                    @if ($phone !== '' || $email !== '')
                        <ul class="mt-4 space-y-1">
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
                        <ul class="-ml-2.5 mt-4 flex flex-wrap gap-1">
                            @foreach ($accounts as $account)
                                <li>
                                    <a href="{{ $account['url'] }}" rel="noopener" aria-label="{{ $account['label'] }}" class="inline-flex size-11 items-center justify-center rounded-sm text-navy-tint transition-colors duration-150 hover:bg-navy-dark hover:text-white">
                                        <x-icon :name="$account['icon']" class="size-6" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif
        </div>

        <div data-footer-legal class="mt-10 flex flex-col gap-4 border-t border-navy-soft pt-6 text-sm md:flex-row md:items-center md:justify-between md:gap-8">
            <p class="text-navy-tint">© {{ now('Europe/Istanbul')->year }} {{ $footerSettings->copyright_holder }}@if (filled($footerSettings->footer_text)) · {{ $footerSettings->footer_text }}@endif</p>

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

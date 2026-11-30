{{--
    Home page skeleton (backend). The front-end task fills in each section.

    $slides             Collection<int, Post>   slider posts (empty when the slider is off)
    $latestPosts        Collection<int, Post>   latest posts, without the slider ones
    $stats              array<int, array{label, value, suffix}>
    $services           array<int, array{title, description, link}>
    $president          ?array{name, title, quote, photoUrl, url}
    $publicBenefitText  ?string
    $sections           array<string, bool>     visibility switches (HomepageSettings::SECTIONS)

    A section is printed only when it is switched on and has data; each carries data-section="<key>".
--}}
<x-layouts::site title="Ana Sayfa" description="Marmara Üniversitesi Mezun ve Mensupları Derneği">
    <h1 class="sr-only">Marmara Üniversitesi Mezun ve Mensupları Derneği</h1>

    @if (($sections['slider'] ?? false) && $slides->isNotEmpty())
        <div data-section="slider">
            {{-- slider --}}
        </div>
    @endif

    @if (($sections['stats'] ?? false) && $stats !== [])
        <div data-section="stats">
            {{-- stats --}}
        </div>
    @endif

    @if (($sections['latest_news'] ?? false) && $latestPosts->isNotEmpty())
        <div data-section="latest_news">
            {{-- latest news --}}
        </div>
    @endif

    @if (($sections['services'] ?? false) && $services !== [])
        <div data-section="services">
            {{-- services --}}
        </div>
    @endif

    @if (($sections['president'] ?? false) && $president !== null)
        <div data-section="president">
            {{-- president message --}}
        </div>
    @endif

    @if (($sections['public_benefit'] ?? false) && filled($publicBenefitText))
        <div data-section="public_benefit">
            {{-- public benefit strip --}}
        </div>
    @endif

    @if ($sections['membership_band'] ?? false)
        <div data-section="membership_band">
            {{-- membership band --}}
        </div>
    @endif
</x-layouts::site>

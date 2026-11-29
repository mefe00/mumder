@extends('onizleme.yon-a.layout')

@section('title', 'Yönetim Kurulu')
@section('current-path', '/hakkimizda/yonetim-kurulu')

@section('content')
    @php
        $members = $content->boardMembers();
        $chair = $members->firstWhere('is_chair', true);
        $others = $members->reject(fn ($member) => $chair !== null && $member->is($chair))->values();
    @endphp

    {{-- Title strip --}}
    <div class="border-b border-line bg-surface-muted py-8">
        <div class="mx-auto max-w-site px-4 md:px-6">
            <nav aria-label="Sayfa yolu">
                <ol class="flex flex-wrap items-center gap-x-2 text-sm text-ink-muted">
                    <li class="flex items-center gap-2"><a href="/" class="underline underline-offset-2 hover:text-navy">Ana Sayfa</a><span aria-hidden="true">/</span></li>
                    <li class="flex items-center gap-2"><a href="/hakkimizda" class="underline underline-offset-2 hover:text-navy">Hakkımızda</a><span aria-hidden="true">/</span></li>
                    <li class="flex items-center gap-2"><span>Yönetim</span><span aria-hidden="true">/</span></li>
                    <li><span aria-current="page" class="font-medium text-ink">Yönetim Kurulu</span></li>
                </ol>
            </nav>
            <h1 class="mt-4 font-serif text-3xl font-semibold text-navy">Yönetim Kurulu</h1>
            <p class="mt-2 text-lg text-ink-muted">MÜMDER Yönetim Kurulu başkanı, üyeleri ve görevleri.</p>
        </div>
    </div>

    <div class="mx-auto max-w-site px-4 py-12 md:px-6 md:py-16">
        @if ($chair)
            @php($person = $chair->person)
            <section aria-labelledby="baskan-baslik">
                <h2 id="baskan-baslik" class="sr-only">Başkan</h2>
                <div class="flex overflow-hidden rounded-sm border border-line bg-white">
                    @if ($person->photoUrl('480'))
                        <img src="{{ $person->photoUrl('480') }}" alt="{{ $person->name }}" loading="eager" decoding="async" class="size-30 shrink-0 object-cover object-top sm:size-50">
                    @else
                        @include('onizleme.yon-a.partials.initials', ['name' => $person->name, 'class' => 'size-30 shrink-0 text-2xl sm:size-50'])
                    @endif
                    <div class="flex min-w-0 flex-col justify-center p-4 sm:p-8">
                        <p class="break-words font-serif text-xl font-semibold text-navy">{{ $person->name }}</p>
                        <p class="mt-1 break-words text-base text-ink-muted">{{ $chair->role }}</p>
                    </div>
                </div>
            </section>
        @endif

        @if ($others->isNotEmpty())
            <section aria-labelledby="uyeler-baslik" @class(['mt-12' => $chair])>
                <h2 id="uyeler-baslik" class="font-serif text-xl font-semibold text-navy">Kurul Üyeleri</h2>
                <ul class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-3 md:gap-6 lg:grid-cols-4 xl:grid-cols-5">
                    @foreach ($others as $member)
                        @php($person = $member->person)
                        <li class="flex min-w-0 flex-col overflow-hidden rounded-sm border border-line bg-white">
                            @if ($person->photoUrl('480'))
                                <img src="{{ $person->photoUrl('480') }}" alt="{{ $person->name }}" loading="lazy" decoding="async" class="aspect-square w-full object-cover object-top">
                            @else
                                @include('onizleme.yon-a.partials.initials', ['name' => $person->name, 'class' => 'aspect-square w-full text-2xl'])
                            @endif
                            <div class="p-4">
                                <p class="break-words text-base font-semibold text-ink">{{ $person->name }}</p>
                                <p class="mt-1 break-words text-sm text-ink-muted">{{ $member->role }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if (! $chair && $others->isEmpty())
            <p class="text-base text-ink-muted">Bu kurul için güncel üye kaydı yok.</p>
        @endif
    </div>
@endsection

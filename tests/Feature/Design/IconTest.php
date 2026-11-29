<?php

use Illuminate\Support\Facades\Blade;

const ALLOWED_ICONS = [
    'menu', 'close', 'chevron-down', 'chevron-right', 'arrow-left', 'arrow-right', 'pause', 'play', 'external',
    'instagram', 'facebook', 'linkedin', 'x', 'youtube', 'nsosyal',
];

it('renders every allowed icon hidden from assistive tech', function (string $name) {
    $html = Blade::render('<x-icon :name="$name" />', ['name' => $name]);

    expect($html)->toContain('<svg')
        ->and($html)->toContain('aria-hidden="true"')
        ->and($html)->toContain('focusable="false"')
        ->and($html)->toContain('viewBox="0 0 ')
        ->and($html)->toContain('currentColor')
        ->and($html)->not->toContain('<title')
        ->and($html)->not->toContain('aria-label');
})->with(ALLOWED_ICONS);

it('uses the given class instead of the default size', function () {
    expect(Blade::render('<x-icon name="menu" class="size-6 text-navy" />'))
        ->toContain('class="size-6 text-navy"')
        ->not->toContain('size-5')
        ->and(Blade::render('<x-icon name="menu" />'))->toContain('class="size-5"');
});

it('throws on an unknown icon name', function () {
    // Blade wraps the exception of a component in a ViewException; the cause is the InvalidArgumentException.
    try {
        Blade::render('<x-icon name="rocket" />');
    } catch (Throwable $e) {
        while ($e->getPrevious() !== null && ! $e instanceof InvalidArgumentException) {
            $e = $e->getPrevious();
        }

        expect($e)->toBeInstanceOf(InvalidArgumentException::class)
            ->and($e->getMessage())->toContain('Unknown icon [rocket]');

        return;
    }

    $this->fail('An unknown icon name must throw.');
});

<?php

use App\Enums\PostType;
use App\Enums\RoleName;
use App\Filament\Pages\VisualPageEditor;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\VisualLayout;
use App\Support\VisualSections;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('isolates the visual draft, publishes responsive layout and restores the original layout', function () {
    $this->actingAs(userWithRole('editor'));
    $editor = Livewire::test(VisualPageEditor::class);
    $sections = VisualSections::defaults('home');
    $sections[] = [
        'id' => 'custom-test', 'type' => 'custom', 'hidden' => false, 'replace' => true,
        'title' => 'Düzenleyici örnek başlık', 'buttonLabel' => 'Üyelik bağlantısı', 'buttonHref' => '/uye-ol',
        'styles' => ['desktop' => ['width' => 920], 'tablet' => ['width' => 700], 'mobile' => ['height' => 220]],
    ];

    $editor->call('saveDraft', $sections, 0);
    $this->get('/')->assertOk()->assertDontSee('Düzenleyici örnek başlık');
    $this->get('/onizleme/tasarim/home')->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('Düzenleyici örnek başlık');

    $editor->call('publishDraft', 1);
    $this->get('/')->assertOk()->assertSee('Düzenleyici örnek başlık')
        ->assertSee('width:920px', false)
        ->assertSee('@media (max-width:1023px)', false)
        ->assertSee('width:700px', false)
        ->assertSee('height:220px', false);

    $layout = VisualLayout::query()->where('target', 'home')->firstOrFail();
    expect($layout->revision)->toBe(2)->and($layout->versions()->count())->toBe(2);
    $editor->call('restoreVersion', $layout->versions()->oldest('id')->firstOrFail()->id, 2);
    $this->get('/')->assertSee('Düzenleyici örnek başlık');
    $this->get('/onizleme/tasarim/home')->assertDontSee('Düzenleyici örnek başlık');
    $editor->call('publishDraft', 3);
    $this->get('/')->assertDontSee('Düzenleyici örnek başlık');
});

it('only allows authorized editors to read visual drafts and rejects stale writes', function () {
    $this->get('/onizleme/tasarim/home')->assertForbidden();
    $this->actingAs(userWithRole(RoleName::Viewer->value))->get('/panel/gorsel-duzenleyici')->assertForbidden();
    $this->get('/onizleme/tasarim/home')->assertForbidden();

    $this->actingAs(userWithRole('editor'));
    $editor = Livewire::test(VisualPageEditor::class);
    $sections = VisualSections::defaults('home');
    $sections[0]['hidden'] = true;
    $editor->call('saveDraft', $sections, 0);
    $sections[0]['hidden'] = false;
    $editor->call('saveDraft', $sections, 0);
    $layout = VisualLayout::query()->firstOrFail();
    expect($layout->revision)->toBe(1)->and($layout->draft[0]['hidden'])->toBeTrue();
});

it('keeps independent dimensions for the two hero cards in preview, publication and copies', function () {
    Post::factory()->published()->create(['type' => PostType::Haber, 'is_featured' => true]);
    Event::factory()->published()->create();
    $this->actingAs(userWithRole('editor'));
    $editor = Livewire::test(VisualPageEditor::class);
    $sections = VisualSections::defaults('home');
    $sections[0]['parts'] = [
        'hero-slider' => ['desktop' => ['width' => 680, 'height' => 360], 'mobile' => ['width' => 280]],
        'hero-event' => ['desktop' => ['width' => 320, 'height' => 280]],
    ];
    $sections[] = [
        ...$sections[0], 'id' => 'custom-hero-copy', 'type' => 'custom', 'cloneOf' => 'hero',
        'parts' => ['hero-slider' => ['desktop' => ['width' => 510]]],
    ];
    $slider = '[data-visual-section="hero"] [data-visual-part="hero-slider"]';
    $event = '[data-visual-section="hero"] [data-visual-part="hero-event"]';
    $copy = '[data-visual-section="custom-hero-copy"] [data-visual-part="hero-slider"]';

    $editor->call('saveDraft', $sections, 0);
    $this->get('/')->assertOk()->assertDontSee('--visual-part-width:680px', false);
    $this->get('/onizleme/tasarim/home')->assertOk()->assertSee($slider.'{--visual-part-width:680px', false);

    $editor->call('publishDraft', 1);
    $this->get('/')->assertOk()
        ->assertSee('data-visual-section="hero"', false)
        ->assertSee($slider.'{--visual-part-width:680px;--visual-part-grow:0;width:var(--visual-part-width);max-width:100%;height:360px', false)
        ->assertSee($event.'{--visual-part-width:320px;--visual-part-grow:0;width:var(--visual-part-width);max-width:100%;height:280px', false)
        ->assertSee('@media (max-width:767px){'.$slider.'{--visual-part-width:280px', false)
        ->assertSee($copy.'{--visual-part-width:510px', false);
});

it('rejects unsupported part names, devices, properties and dimensions', function (array $parts) {
    $sections = VisualSections::defaults('home');
    $sections[0]['parts'] = $parts;

    expect(fn () => VisualSections::validate('home', $sections))->toThrow(ValidationException::class);
})->with([
    'selector characters' => [['bad"selector' => ['desktop' => ['width' => 500]]]],
    'unknown device' => [['hero-slider' => ['tv' => ['width' => 500]]]],
    'unknown property' => [['hero-slider' => ['tablet' => ['color' => '#FFFFFF']]]],
    'width limit' => [['hero-slider' => ['desktop' => ['width' => 2401]]]],
]);

it('copies the native fixed page heading with unique references and one h1', function () {
    $page = Page::factory()->published()->create(['title' => 'Sabit örnek sayfa']);
    $target = VisualSections::keyFor($page);
    $sections = VisualSections::defaults($target);
    $sections[] = [
        ...$sections[0], 'id' => 'custom-heading-copy', 'type' => 'custom', 'cloneOf' => 'heading',
    ];
    VisualLayout::query()->create(['target' => $target, 'published' => VisualSections::validate($target, $sections)]);

    $html = $this->get($page->path())->assertOk()->getContent();
    expect(substr_count($html, '<h1 '))->toBe(1)
        ->and($html)->toContain('data-visual-section="custom-heading-copy"')
        ->and($html)->toContain('Sabit örnek sayfa');
    expect(VisualSections::copyMarkup('<h1 id="original">A</h1><button aria-controls="original">B</button>', 'copied'))
        ->toBe('<h2 id="original-copied">A</h2><button aria-controls="original-copied">B</button>');
});

<?php

use App\Filament\Forms\RichBody;
use App\Support\RichText;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Filament\Schemas\Schema;
use Tests\Fixtures\ArticleFormFixture;

function richBody(): RichEditor
{
    return RichBody::make()->container(Schema::make(new ArticleFormFixture));
}

/**
 * @return array<int, string>
 */
function toolbarButtons(): array
{
    return collect(richBody()->getToolbarButtons())->flatten()->all();
}

/**
 * Tag names of an HTML fragment, in document order, without duplicates.
 *
 * @return array<int, string>
 */
function tagNames(string $html): array
{
    preg_match_all('/<([a-z][a-z0-9]*)/i', $html, $matches);

    return array_values(array_unique(array_map('strtolower', $matches[1])));
}

/**
 * A document the way the editor's tool produces it, keyed by toolbar button name.
 *
 * @return array<string, array<string, mixed>>
 */
function sampleDocuments(): array
{
    $text = fn (string $text, array $marks = []): array => array_filter(['type' => 'text', 'text' => $text, 'marks' => $marks]);
    $paragraph = fn (string $text): array => ['type' => 'paragraph', 'content' => [$text === '' ? [] : ['type' => 'text', 'text' => $text]]];
    $mark = fn (string $type, array $attrs = []): array => [
        'type' => 'doc',
        'content' => [['type' => 'paragraph', 'content' => [$text('metin', [array_filter(['type' => $type, 'attrs' => $attrs])])]]],
    ];

    return [
        'bold' => $mark('bold'),
        'italic' => $mark('italic'),
        'underline' => $mark('underline'),
        'strike' => $mark('strike'),
        'subscript' => $mark('subscript'),
        'superscript' => $mark('superscript'),
        'link' => $mark('link', ['href' => 'https://mumder.org.tr', 'target' => '_blank']),
        'h2' => ['type' => 'doc', 'content' => [['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [$text('baslik')]]]],
        'h3' => ['type' => 'doc', 'content' => [['type' => 'heading', 'attrs' => ['level' => 3], 'content' => [$text('baslik')]]]],
        'blockquote' => ['type' => 'doc', 'content' => [['type' => 'blockquote', 'content' => [$paragraph('alinti')]]]],
        'bulletList' => ['type' => 'doc', 'content' => [['type' => 'bulletList', 'content' => [['type' => 'listItem', 'content' => [$paragraph('madde')]]]]]],
        'orderedList' => ['type' => 'doc', 'content' => [['type' => 'orderedList', 'attrs' => ['start' => 1], 'content' => [['type' => 'listItem', 'content' => [$paragraph('madde')]]]]]],
        'table' => ['type' => 'doc', 'content' => [['type' => 'table', 'content' => [['type' => 'tableRow', 'content' => [
            ['type' => 'tableHeader', 'attrs' => ['colspan' => 1, 'rowspan' => 1], 'content' => [$paragraph('baslik')]],
            ['type' => 'tableCell', 'attrs' => ['colspan' => 1, 'rowspan' => 1], 'content' => [$paragraph('hucre')]],
        ]]]]]],
        // Buttons that change nothing in the document.
        'undo' => ['type' => 'doc', 'content' => [$paragraph('metin')]],
        'redo' => ['type' => 'doc', 'content' => [$paragraph('metin')]],
    ];
}

it('hides alignment buttons', function () {
    $buttons = toolbarButtons();

    expect($buttons)->not->toContain('alignStart')
        ->not->toContain('alignCenter')
        ->not->toContain('alignEnd')
        ->not->toContain('alignJustify')
        ->not->toContain('codeBlock')
        ->not->toContain('attachFiles');
});

it('keeps the table floating toolbar free of merge and split', function () {
    $floating = richBody()->getFloatingToolbars();

    expect($floating['table'])->not->toContain('tableMergeCells')
        ->not->toContain('tableSplitCell')
        ->toContain('tableAddRowAfter');
});

it('every remaining toolbar button survives the sanitizer', function () {
    $documents = sampleDocuments();
    $buttons = toolbarButtons();

    // A new default button in a Filament update must get a sample here before it ships.
    expect(array_diff($buttons, array_keys($documents)))->toBe([]);

    foreach ($buttons as $button) {
        $html = RichContentRenderer::make($documents[$button])->toHtml();
        $clean = RichText::clean($html);

        expect(tagNames($clean))->toEqual(tagNames($html), "toolbar button '{$button}' produces markup the sanitizer rewrites");
        expect($clean)->not->toContain('style=', "toolbar button '{$button}' writes a style attribute");
    }
});

it('drops the markup of the buttons it hides, which is why they are hidden', function () {
    $aligned = RichContentRenderer::make([
        'type' => 'doc',
        'content' => [['type' => 'paragraph', 'attrs' => ['textAlign' => 'center'], 'content' => [['type' => 'text', 'text' => 'ortada']]]],
    ])->toHtml();

    expect($aligned)->toContain('text-align')
        ->and(RichText::clean($aligned))->toBe('<p>ortada</p>');
});

it('all rich editors use RichBody', function () {
    $offenders = collect(File::allFiles(app_path('Filament')))
        ->reject(fn (SplFileInfo $file): bool => $file->getFilename() === 'RichBody.php')
        ->filter(fn (SplFileInfo $file): bool => str_contains($file->getContents(), 'RichEditor::make('))
        ->map(fn (SplFileInfo $file): string => $file->getRelativePathname())
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});

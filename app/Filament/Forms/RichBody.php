<?php

namespace App\Filament\Forms;

use App\Support\RichText;
use Filament\Forms\Components\RichEditor;

/**
 * The panel's rich text editor. Its toolbar is fitted to {@see RichText::clean()}: a button
 * stays only if the markup it produces survives the sanitizer, so what the editor shows is what gets
 * published.
 *
 * Disabled:
 *  - alignStart, alignCenter, alignEnd, alignJustify: they write `style="text-align: ..."`, and the
 *    sanitizer strips every `style` attribute, so the alignment would silently vanish on save.
 *  - codeBlock: `<pre>`/`<code>` are not in the allow-list (unwrapped to plain text).
 *  - attachFiles: embedded images are not allowed in body text; images go through the media fields.
 *
 * The table's floating toolbar drops merge and split: they write `colspan`/`rowspan`, which the
 * sanitizer also strips, so a merged table would fall apart.
 */
final class RichBody
{
    /** @var list<string> */
    public const DISABLED_BUTTONS = [
        'alignStart', 'alignCenter', 'alignEnd', 'alignJustify',
        'codeBlock', 'attachFiles',
    ];

    public static function make(string $name = 'body'): RichEditor
    {
        return RichEditor::make($name)
            ->disableToolbarButtons(self::DISABLED_BUTTONS)
            ->floatingToolbars([
                'table' => [
                    'tableAddColumnBefore', 'tableAddColumnAfter', 'tableDeleteColumn',
                    'tableAddRowBefore', 'tableAddRowAfter', 'tableDeleteRow',
                    'tableToggleHeaderRow', 'tableToggleHeaderCell',
                    'tableDelete',
                ],
            ]);
    }
}

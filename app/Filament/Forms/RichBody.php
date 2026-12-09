<?php

namespace App\Filament\Forms;

use App\Support\RichText;
use Filament\Forms\Components\RichEditor;
use Illuminate\Support\Facades\Storage;

/**
 * The panel's rich text editor. Its toolbar is fitted to {@see RichText::clean()}: a button
 * stays only if the markup it produces survives the sanitizer, so what the editor shows is what gets
 * published.
 *
 * Disabled:
 *  - alignStart, alignCenter, alignEnd, alignJustify: they write `style="text-align: ..."`, and the
 *    sanitizer strips every `style` attribute, so the alignment would silently vanish on save.
 *  - codeBlock: `<pre>`/`<code>` are not in the allow-list (unwrapped to plain text).
 * Embedded images are available only in article and page bodies.
 *
 * The table's floating toolbar drops merge and split: they write `colspan`/`rowspan`, which the
 * sanitizer also strips, so a merged table would fall apart.
 */
final class RichBody
{
    /** @var list<string> */
    private const DISABLED_BUTTONS = [
        'alignStart', 'alignCenter', 'alignEnd', 'alignJustify',
        'codeBlock',
    ];

    public static function make(string $name = 'body', bool $withImages = false): RichEditor
    {
        $editor = RichEditor::make($name)
            ->disableToolbarButtons(self::DISABLED_BUTTONS)
            ->fileAttachments($withImages)
            ->floatingToolbars([
                'table' => [
                    'tableAddColumnBefore', 'tableAddColumnAfter', 'tableDeleteColumn',
                    'tableAddRowBefore', 'tableAddRowAfter', 'tableDeleteRow',
                    'tableToggleHeaderRow', 'tableToggleHeaderCell',
                    'tableDelete',
                ],
            ]);

        if (! $withImages) {
            return $editor;
        }

        return $editor
            ->fileAttachmentsDisk('public')
            ->fileAttachmentsVisibility('public')
            ->fileAttachmentsDirectory(RichText::IMAGE_DIRECTORY)
            ->fileAttachmentsAcceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
            ->fileAttachmentsMaxSize(10240)
            ->preventFileAttachmentPathTampering()
            ->getFileAttachmentUrlUsing(static fn (mixed $file): ?string => is_string($file)
                && RichText::isImageAttachment($file) && Storage::disk('public')->exists($file)
                ? '/storage/'.$file
                : null);
    }
}

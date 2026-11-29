<?php

namespace App\Http\Controllers;

use App\Enums\MenuLocation;
use App\Settings\FooterSettings;
use App\Settings\GeneralSettings;
use App\Settings\HomepageSettings;
use App\Settings\SocialSettings;
use App\Support\Preview\PreviewContent;
use App\Support\SiteMenu;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Local-only design previews (routes/onizleme.php, guarded by LocalOnly). Reads real content, writes nothing.
 * Menus include entries of draft pages: the fixed pages are still drafts while the design is being chosen.
 */
class OnizlemeController extends Controller
{
    public function ana(string $yon, PreviewContent $content): View
    {
        return $this->page("onizleme.{$yon}.ana", $content);
    }

    public function yonetimKurulu(string $yon, PreviewContent $content): View
    {
        return $this->page("onizleme.{$yon}.yonetim-kurulu", $content);
    }

    /**
     * Shows a preview page inside an iframe of the given width. Only paths under /_onizleme/ may be framed.
     */
    public function cerceve(Request $request, string $genislik): View
    {
        // Read from the raw query string: the TrimStrings middleware would quietly strip a trailing newline.
        parse_str((string) $request->server->get('QUERY_STRING', ''), $query);
        $yol = $query['yol'] ?? null;

        abort_unless(is_string($yol) && $this->isPreviewPath($yol), 404);

        return view('onizleme.cerceve', ['genislik' => (int) $genislik, 'yol' => $yol]);
    }

    private function page(string $view, PreviewContent $content): View
    {
        return view($view, [
            'content' => $content,
            'headerMenu' => SiteMenu::tree(MenuLocation::Header, includeDrafts: true),
            'footerMenu' => SiteMenu::tree(MenuLocation::Footer, includeDrafts: true),
            'general' => app(GeneralSettings::class),
            'social' => app(SocialSettings::class),
            'footer' => app(FooterSettings::class),
            'homepage' => app(HomepageSettings::class),
        ]);
    }

    /**
     * Only plain paths below /_onizleme/: letters, digits, "/", "_" and "-". No percent-encoding, query, dots or
     * backslashes, so nothing can climb out of the prefix once the browser decodes the iframe address.
     */
    private function isPreviewPath(string $path): bool
    {
        $decoded = rawurldecode($path);

        return str_starts_with($path, '/_onizleme/')
            && preg_match('/\A[A-Za-z0-9\/_\-]+\z/', $path) === 1
            && ! str_contains($path, '//')
            && ! str_contains($decoded, '..')
            && ! str_contains($decoded, '\\');
    }
}

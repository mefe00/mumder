<?php

namespace App\Http\Controllers;

use App\Enums\MenuLocation;
use App\Settings\FooterSettings;
use App\Settings\GeneralSettings;
use App\Settings\HomepageSettings;
use App\Settings\SocialSettings;
use App\Support\HomeContent;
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
    /** Component showcase: tokens and every component of the design system, with real content. */
    public function bilesenler(PreviewContent $content): View
    {
        return $this->page('onizleme.bilesenler', $content);
    }

    /**
     * Home page design direction (a, b or c): the real home page content, seven latest posts, menus with drafts.
     * Every direction is a full HTML document and builds its own header and footer.
     */
    public function anaSayfa(HomeContent $home, PreviewContent $content, string $yon): View
    {
        return view("onizleme.ana-sayfa.{$yon}", [
            ...$home->pageData(latestLimit: 7),
            'galleryPhotos' => $content->galleryPhotos(),
            'alumni' => $content->alumni(),
            'events' => $content->events(),
            'partners' => $content->partners(),
            'headerMenu' => SiteMenu::tree(MenuLocation::Header, includeDrafts: true),
            'footerMenu' => SiteMenu::tree(MenuLocation::Footer, includeDrafts: true),
            'general' => app(GeneralSettings::class),
            'social' => app(SocialSettings::class),
            'footer' => app(FooterSettings::class),
        ]);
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

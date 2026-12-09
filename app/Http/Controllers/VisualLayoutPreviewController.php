<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\User;
use App\Models\VisualLayout;
use App\Support\HomeContent;
use App\Support\VisualSections;
use Filament\Facades\Filament;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class VisualLayoutPreviewController extends Controller
{
    public function __invoke(Request $request, string $target): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->canAccessPanel(Filament::getPanel('panel'))
            && (! $user->requiresMultiFactor() || filled($user->getAppAuthenticationSecret()))
            && VisualSections::allows($user, $target, 'update'), 403);

        $layout = VisualLayout::query()->where('target', $target)->first();
        $request->attributes->set('visual-editor.target', $target);
        $request->attributes->set('visual-editor.sections', $layout->draft ?? $layout->published ?? VisualSections::defaults($target));

        if ($target === VisualSections::HOME) {
            return $this->render(view('pages.home', app(HomeContent::class)->pageData()));
        }

        $page = VisualSections::pageFor($target);
        abort_unless($page instanceof Page, 404);

        return $this->render(app(PageController::class)->render($page));
    }

    private function render(View $view): Response
    {
        return response($view, 200, [
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex, nofollow',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}

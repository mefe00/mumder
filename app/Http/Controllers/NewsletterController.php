<?php

namespace App\Http\Controllers;

use App\Models\Newsletter;
use Illuminate\Contracts\View\View;

class NewsletterController extends Controller
{
    public const PER_PAGE = 12;

    /**
     * Bulletin issues, newest first. An issue has no publishing state: every record that is not deleted is public.
     */
    public function index(): View
    {
        $newsletters = Newsletter::query()
            ->with('media')
            ->orderByDesc('issue_date')->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return view('pages.bulten.index', [
            'newsletters' => $newsletters,
            'breadcrumbs' => [['label' => 'Medya', 'url' => null], ['label' => 'Bülten', 'url' => route('bulten.index', absolute: false)]],
        ]);
    }
}

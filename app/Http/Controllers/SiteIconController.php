<?php

namespace App\Http\Controllers;

use App\Settings\GeneralSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class SiteIconController extends Controller
{
    public function __invoke(GeneralSettings $settings): RedirectResponse
    {
        $disk = Storage::disk('public');
        $path = $settings->favicon_path;
        $url = $path !== null && $path !== '' && $disk->exists($path)
            ? $disk->url($path)
            : asset('images/marka/mumder-dikey.svg');

        return redirect($url)->header('Cache-Control', 'no-store');
    }
}

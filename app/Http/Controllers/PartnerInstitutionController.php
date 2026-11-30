<?php

namespace App\Http\Controllers;

use App\Models\PartnerInstitution;
use Illuminate\Contracts\View\View;

class PartnerInstitutionController extends Controller
{
    /**
     * Partner institutions whose benefit has not expired, in the panel's order.
     */
    public function index(): View
    {
        $partners = PartnerInstitution::query()->active()->with('media')->ordered()->get()
            ->map(fn (PartnerInstitution $partner): array => [
                'name' => $partner->name,
                'category' => filled($partner->category) ? $partner->category : null,
                'benefit' => filled($partner->benefit) ? $partner->benefit : null,
                'url' => $partner->url,
                'logoUrl' => $partner->logoUrl(),
                'logoSrcset' => $partner->responsiveSrcset('logo'),
                'logoAlt' => filled($partner->logo_alt) ? $partner->logo_alt : $partner->name,
                'validUntil' => $partner->valid_until,
            ])->all();

        return view('pages.anlasmali-kurumlar.index', [
            'partners' => $partners,
            'breadcrumbs' => [['label' => 'Mezunlar', 'url' => null], ['label' => 'Anlaşmalı Kurumlar', 'url' => route('anlasmali-kurumlar.index', absolute: false)]],
        ]);
    }
}

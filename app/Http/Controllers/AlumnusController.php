<?php

namespace App\Http\Controllers;

use App\Models\Alumnus;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class AlumnusController extends Controller
{
    /**
     * "Değerli Mezunlarımız": featured first, then the panel's order. Alumni whose person was deleted are left out.
     */
    public function index(): View
    {
        $alumni = Alumnus::query()->whereHas('person', fn (Builder $query) => $query->withoutTrashed())->with('person.media')
            ->orderByDesc('is_featured')->ordered()->get()
            ->map(function (Alumnus $alumnus): array {
                $person = $alumnus->person;

                return [
                    'name' => $person->name,
                    'position' => filled($alumnus->current_position) ? $alumnus->current_position : (filled($person->title) ? $person->title : null),
                    'faculty' => filled($alumnus->faculty) ? $alumnus->faculty : null,
                    'department' => filled($alumnus->department) ? $alumnus->department : null,
                    'graduationYear' => $alumnus->graduation_year,
                    'photoUrl' => $person->photoUrl(),
                    'photoSrcset' => $person->responsiveSrcset('photo'),
                    'photoAlt' => filled($person->photo_alt) ? $person->photo_alt : $person->name,
                ];
            })->all();

        return view('pages.mezunlar.index', [
            'alumni' => $alumni,
            'breadcrumbs' => [['label' => 'Mezunlar', 'url' => null], ['label' => 'Değerli Mezunlarımız', 'url' => route('mezunlar.index', absolute: false)]],
        ]);
    }
}

<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Zone;
use App\Services\ItineraireService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ZoneController extends Controller
{
    public function index(): View
    {
        $zones = Zone::query()
            ->where('actif', true)
            ->orderBy('nom')
            ->get();

        return view('dashboard.zones.index', compact('zones'));
    }

    public function show(Zone $zone, ItineraireService $itineraire): View
    {
        $itineraire = $itineraire->suggerer($zone);

        return view('dashboard.zones.show', compact('zone', 'itineraire'));
    }

    public function create(): View
    {
        return view('dashboard.zones.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateZone($request);

        Zone::create([
            'nom' => $validated['nom'],
            'description' => $validated['description'] ?? null,
            'actif' => true,
        ]);

        return redirect()
            ->route('dashboard.zones.index')
            ->with('success', 'La zone a été créée.');
    }

    public function edit(Zone $zone): View
    {
        return view('dashboard.zones.edit', compact('zone'));
    }

    public function update(Request $request, Zone $zone): RedirectResponse
    {
        $validated = $this->validateZone($request, $zone);

        $zone->update([
            'nom' => $validated['nom'],
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()
            ->route('dashboard.zones.index')
            ->with('success', 'La zone a été modifiée.');
    }

    public function destroy(Zone $zone): RedirectResponse
    {
        if ($zone->signalements()->exists() || $zone->collecteurs()->exists()) {
            return redirect()
                ->route('dashboard.zones.index')
                ->with('error', 'Cette zone est référencée par un signalement ou un collecteur et ne peut pas être supprimée.');
        }

        DB::transaction(function () use ($zone): void {
            $zone->actif = false;
            $zone->save();
            $zone->delete();
        });

        return redirect()
            ->route('dashboard.zones.index')
            ->with('success', 'La zone a été supprimée.');
    }

    /**
     * @return array{nom: string, description?: string|null}
     */
    private function validateZone(Request $request, ?Zone $zone = null): array
    {
        $nomRule = Rule::unique('zones', 'nom');

        if ($zone !== null) {
            $nomRule->ignore($zone->getKey());
        }

        return $request->validate([
            'nom' => [
                'required',
                'string',
                'max:100',
                $nomRule,
            ],
            'description' => ['nullable', 'string'],
        ], [
            'nom.required' => 'Le nom est obligatoire.',
            'nom.max' => 'Le nom ne peut pas dépasser 100 caractères.',
            'nom.unique' => 'Une zone porte déjà ce nom.',
            'description.string' => 'La description doit être une chaîne de caractères.',
        ]);
    }
}

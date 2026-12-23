<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\StatutSignalement;
use App\Http\Controllers\Controller;
use App\Models\Signalement;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $total = Signalement::query()->count();
        $collecte = Signalement::query()
            ->where('statut', StatutSignalement::Collecte->value)
            ->count();

        $stats = [
            'total' => $total,
            'par_statut' => [
                'en_attente' => Signalement::query()
                    ->where('statut', StatutSignalement::EnAttente->value)
                    ->count(),
                'en_cours' => Signalement::query()
                    ->where('statut', StatutSignalement::EnCours->value)
                    ->count(),
                'collecte' => $collecte,
            ],
            'par_zone' => Signalement::query()
                ->select('zone_id')
                ->selectRaw('COUNT(*) AS total')
                ->with('zone')
                ->groupBy('zone_id')
                ->orderBy('zone_id')
                ->get(),
            'derniers' => Signalement::query()
                ->with('zone')
                ->latest('created_at')
                ->limit(10)
                ->get(),
            'taux_collecte' => $total === 0
                ? 0.0
                : round(($collecte / $total) * 100, 1),
        ];

        return view('dashboard.dashboard', compact('stats'));
    }
}

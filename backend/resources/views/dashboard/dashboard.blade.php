@extends('dashboard.layouts.app')

@section('title', 'Dashboard')

@section('content')
    <section class="dashboard-welcome">
        <h1>Vue d’ensemble</h1>

        <div class="kpi-card">
            <p class="kpi-card-label">Total signalements</p>
            <p class="kpi-card-value">{{ $stats['total'] }}</p>
        </div>

        <div class="kpi-card">
            <p class="kpi-card-label">En attente</p>
            <p class="kpi-card-value">{{ $stats['par_statut']['en_attente'] }}</p>
        </div>

        <div class="kpi-card">
            <p class="kpi-card-label">En cours</p>
            <p class="kpi-card-value">{{ $stats['par_statut']['en_cours'] }}</p>
        </div>

        <div class="kpi-card">
            <p class="kpi-card-label">Collecté</p>
            <p class="kpi-card-value">{{ $stats['par_statut']['collecte'] }}</p>
        </div>

        <div class="kpi-card">
            <p class="kpi-card-label">Taux de collecte</p>
            <p class="kpi-card-value">
                {{ number_format((float) $stats['taux_collecte'], 1, ',', ' ') }} %
            </p>
        </div>
    </section>

    <section class="dashboard-welcome">
        <h2>Derniers signalements</h2>

        @if($stats['derniers']->isEmpty())
            <p>Aucun signalement pour l'instant.</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Zone</th>
                        <th scope="col">Description</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Date</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($stats['derniers'] as $signalement)
                        <tr>
                            <td>{{ $signalement->zone?->nom ?? 'Zone inconnue' }}</td>
                            <td>{{ $signalement->description ?: 'Sans description' }}</td>
                            <td>
                                <span class="status-badge status-badge--{{ $signalement->statut->value }}">
                                    <span aria-hidden="true">&#9679;</span>
                                    @switch($signalement->statut->value)
                                        @case('en_attente')
                                            En attente
                                            @break
                                        @case('en_cours')
                                            En cours
                                            @break
                                        @case('collecte')
                                            Collecté
                                            @break
                                    @endswitch
                                </span>
                            </td>
                            <td>{{ $signalement->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="dashboard-welcome">
        <h2>Signalements par zone</h2>
        @if($stats['par_zone']->isEmpty())
            <p>Aucun signalement pour l'instant.</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Zone</th>
                        <th scope="col">Nombre</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($stats['par_zone'] as $zoneCount)
                        <tr>
                            <td>{{ $zoneCount->zone?->nom ?? 'Zone inconnue' }}</td>
                            <td>{{ $zoneCount->total }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection

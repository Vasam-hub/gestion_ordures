@extends('dashboard.layouts.app')

@section('title', $zone->nom)

@section('content')
    @php
        $statutLabels = [
            'en_attente' => 'En attente',
            'en_cours' => 'En cours',
            'collecte' => 'Collecté',
        ];
    @endphp

    <div class="dashboard-welcome">
        <h1>{{ $zone->nom }}</h1>
        <p><strong>Description :</strong> {{ $zone->description ?: 'Sans description' }}</p>
        <p><strong>Statut :</strong> Actif</p>
        <a
            class="btn btn-secondary"
            style="min-height: 44px;"
            href="{{ route('dashboard.zones.index') }}"
        >
            Retour à la liste des zones
        </a>
    </div>

    @if($itineraire['ordre_visite'] !== [])
        <div class="dashboard-welcome">
            <h2>Ordre de visite suggéré</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Position</th>
                        <th scope="col">Signalement</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Distance depuis le précédent</th>
                        <th scope="col">Temps estimé</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($itineraire['ordre_visite'] as $item)
                        <tr>
                            <td>{{ $item['position'] }}</td>
                            <td>
                                <strong>#{{ $item['signalement_id'] }}</strong>
                                <br>
                                {{ $item['description'] ?: 'Sans description' }}
                            </td>
                            <td>
                                <span class="status-badge status-badge--{{ $item['statut'] }}">
                                    {{ $statutLabels[$item['statut']] }}
                                </span>
                            </td>
                            <td>
                                {{ number_format($item['distance_depuis_precedent_km'], 2, ',', ' ') }} km
                            </td>
                            <td>
                                {{ number_format($item['temps_estime_min'], 2, ',', ' ') }} min
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif($itineraire['signalements_sans_coordonnees'] !== [])
        <div class="dashboard-welcome">
            <p>Aucun signalement localisable dans cette zone.</p>
        </div>
    @else
        <div class="dashboard-welcome">
            <p>Aucun signalement dans cette zone.</p>
        </div>
    @endif

    @if($itineraire['signalements_sans_coordonnees'] !== [])
        <div class="dashboard-welcome">
            <h2>Signalements sans coordonnées</h2>
            <p>Ces signalements ne peuvent pas être optimisés.</p>
            <ul>
                @foreach($itineraire['signalements_sans_coordonnees'] as $signalement)
                    <li>
                        <strong>#{{ $signalement['signalement_id'] }}</strong>
                        — {{ $signalement['description'] ?: 'Sans description' }}
                        — {{ $signalement['created_at'] }}
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="dashboard-welcome">
        <h2>Totaux</h2>
        <p><strong>Distance totale :</strong> {{ number_format($itineraire['distance_totale_km'], 2, ',', ' ') }} km</p>
        <p><strong>Temps estimé total :</strong> {{ number_format($itineraire['temps_estime_total_min'], 2, ',', ' ') }} min</p>
    </div>
@endsection

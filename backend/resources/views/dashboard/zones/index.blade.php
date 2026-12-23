@extends('dashboard.layouts.app')

@section('title', 'Zones')

@section('content')
    @if(session('success'))
        <div class="dashboard-welcome" role="status">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="form-error" role="alert">
            {{ session('error') }}
        </div>
    @endif

    <div class="dashboard-welcome">
        <h1>Zones</h1>
        @if($zones->isNotEmpty())
            <a class="btn btn-primary" href="{{ route('dashboard.zones.create') }}">Nouvelle zone</a>
        @endif
    </div>

    @if($zones->isEmpty())
        <div class="dashboard-welcome">
            <p>Aucune zone pour l'instant.</p>
            <a class="btn btn-primary" href="{{ route('dashboard.zones.create') }}">Nouvelle zone</a>
        </div>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">Nom</th>
                    <th scope="col">Description</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($zones as $zone)
                    <tr>
                        <td>{{ $zone->nom }}</td>
                        <td>{{ $zone->description ?: 'Sans description' }}</td>
                        <td>
                            <a class="btn btn-secondary" href="{{ route('dashboard.zones.show', $zone) }}">
                                Voir
                            </a>
                            <a class="btn btn-secondary" href="{{ route('dashboard.zones.edit', $zone) }}">
                                Modifier
                            </a>
                            <form method="POST" action="{{ route('dashboard.zones.destroy', $zone) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-secondary" type="submit">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection

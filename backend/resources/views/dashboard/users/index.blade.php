@extends('dashboard.layouts.app')

@section('title', 'Comptes')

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

    <section class="dashboard-welcome">
        <h1>Comptes</h1>

        <form class="auth-form" method="GET" action="{{ route('dashboard.users.index') }}">
            <div class="form-group">
                <label class="form-label" for="role">Rôle</label>
                <select class="form-field" id="role" name="role">
                    <option value="">Tous les rôles</option>
                    @foreach($roles as $role)
                        <option
                            value="{{ $role }}"
                            @selected(($filters['role'] ?? '') === $role)
                        >
                            {{ ucfirst($role) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="actif">Activité</label>
                <select class="form-field" id="actif" name="actif">
                    <option value="">Tous les comptes</option>
                    <option value="true" @selected(($filters['actif'] ?? '') === 'true')>Actifs</option>
                    <option value="false" @selected(($filters['actif'] ?? '') === 'false')>Inactifs</option>
                </select>
            </div>

            <div>
                <button class="btn btn-secondary" type="submit">Filtrer</button>
                <a class="btn btn-tertiary" href="{{ route('dashboard.users.index') }}">Réinitialiser</a>
            </div>
        </form>

        @if($users->isNotEmpty())
            <a class="btn btn-primary" href="{{ route('dashboard.users.create') }}">Nouveau compte</a>
        @endif
    </section>

    @if($users->isEmpty())
        <section class="dashboard-welcome">
            <p>Aucun compte pour l'instant.</p>
            <a class="btn btn-primary" href="{{ route('dashboard.users.create') }}">Nouveau compte</a>
        </section>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">Nom</th>
                    <th scope="col">Email</th>
                    <th scope="col">Rôle</th>
                    <th scope="col">Actif</th>
                    <th scope="col">Zones</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ ucfirst($user->role->value) }}</td>
                        <td>{{ $user->actif ? 'Actif' : 'Inactif' }}</td>
                        <td>
                            @if($user->role === App\Enums\RoleUtilisateur::Collecteur)
                                {{ $user->zones->pluck('nom')->implode(', ') ?: 'Aucune zone' }}
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            <a class="btn btn-secondary" href="{{ route('dashboard.users.edit', $user) }}">
                                Modifier
                            </a>
                            @if($user->actif)
                                <form method="POST" action="{{ route('dashboard.users.destroy', $user) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        class="btn btn-secondary"
                                        type="submit"
                                        onclick="return confirm('Désactiver ce compte ?');"
                                    >
                                        Désactiver
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection

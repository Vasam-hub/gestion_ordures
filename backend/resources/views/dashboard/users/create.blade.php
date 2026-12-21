@extends('dashboard.layouts.app')

@section('title', 'Créer un compte')

@section('content')
    <section class="dashboard-welcome">
        <h1>Créer un compte</h1>

        <form class="auth-form" method="POST" action="{{ route('dashboard.users.store') }}">
            @csrf

            <div class="form-group">
                <label class="form-label" for="name">Nom</label>
                <input
                    class="form-field"
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    maxlength="100"
                    required
                    @error('name') aria-invalid="true" @enderror
                >
                @error('name')
                    <p class="form-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Email</label>
                <input
                    class="form-field"
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    maxlength="150"
                    required
                    @error('email') aria-invalid="true" @enderror
                >
                @error('email')
                    <p class="form-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Mot de passe</label>
                <input
                    class="form-field"
                    id="password"
                    name="password"
                    type="password"
                    minlength="8"
                    required
                    @error('password') aria-invalid="true" @enderror
                >
                @error('password')
                    <p class="form-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password_confirmation">Confirmer le mot de passe</label>
                <input
                    class="form-field"
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    minlength="8"
                    required
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="role">Rôle</label>
                <select
                    class="form-field"
                    id="role"
                    name="role"
                    required
                    @error('role') aria-invalid="true" @enderror
                >
                    <option value="collecteur" @selected(old('role', 'collecteur') === 'collecteur')>
                        Collecteur
                    </option>
                    <option value="gestionnaire" @selected(old('role') === 'gestionnaire')>
                        Gestionnaire
                    </option>
                </select>
                @error('role')
                    <p class="form-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="organisation_id">Organisation</label>
                <select
                    class="form-field"
                    id="organisation_id"
                    name="organisation_id"
                    @error('organisation_id') aria-invalid="true" @enderror
                >
                    <option value="">Aucune organisation</option>
                    @foreach($organisations as $organisation)
                        <option
                            value="{{ $organisation->id }}"
                            @selected((string) old('organisation_id') === (string) $organisation->id)
                        >
                            {{ $organisation->nom }}
                        </option>
                    @endforeach
                </select>
                @error('organisation_id')
                    <p class="form-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <fieldset class="form-group" id="zones-field">
                <legend class="form-label">Zones</legend>
                @foreach($zones as $zone)
                    <label>
                        <input
                            type="checkbox"
                            name="zone_ids[]"
                            value="{{ $zone->id }}"
                            @checked(in_array($zone->id, old('zone_ids', []), true))
                        >
                        {{ $zone->nom }}
                    </label>
                @endforeach
                @error('zone_ids')
                    <p class="form-error" role="alert">{{ $message }}</p>
                @enderror
                @error('zone_ids.*')
                    <p class="form-error" role="alert">{{ $message }}</p>
                @enderror
            </fieldset>

            <button class="btn btn-primary" type="submit">Enregistrer</button>
        </form>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const role = document.getElementById('role');
            const zones = document.getElementById('zones-field');

            function toggleZones() {
                zones.hidden = role.value !== 'collecteur';
            }

            role.addEventListener('change', toggleZones);
            toggleZones();
        });
    </script>
@endsection

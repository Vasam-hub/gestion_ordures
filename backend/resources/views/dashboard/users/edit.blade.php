@extends('dashboard.layouts.app')

@section('title', 'Modifier un compte')

@section('content')
    <section class="dashboard-welcome">
        <h1>Modifier un compte</h1>

        <form
            class="auth-form"
            method="POST"
            action="{{ route('dashboard.users.update', $user) }}"
        >
            @csrf
            @method('PATCH')

            <div class="form-group">
                <label class="form-label" for="name">Nom</label>
                <input
                    class="form-field"
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $user->name) }}"
                    maxlength="100"
                    required
                    @error('name') aria-invalid="true" @enderror
                >
                @error('name')
                    <p class="form-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="role">Rôle</label>
                <input
                    class="form-field"
                    id="role"
                    type="text"
                    value="{{ ucfirst($user->role->value) }}"
                    readonly
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="actif">Activité</label>
                <select
                    class="form-field"
                    id="actif"
                    name="actif"
                    required
                    @error('actif') aria-invalid="true" @enderror
                >
                    <option value="1" @selected((string) old('actif', $user->actif ? '1' : '0') === '1')>
                        Actif
                    </option>
                    <option value="0" @selected((string) old('actif', $user->actif ? '1' : '0') === '0')>
                        Inactif
                    </option>
                </select>
                @error('actif')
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
                            @selected(
                                (string) old('organisation_id', $user->organisation_id)
                                    === (string) $organisation->id
                            )
                        >
                            {{ $organisation->nom }}
                        </option>
                    @endforeach
                </select>
                @error('organisation_id')
                    <p class="form-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            @if($user->role->value === 'collecteur')
                <fieldset class="form-group">
                    <legend class="form-label">Zones</legend>
                    @foreach($zones as $zone)
                        <label>
                            <input
                                type="checkbox"
                                name="zone_ids[]"
                                value="{{ $zone->id }}"
                                @checked(in_array($zone->id, old('zone_ids', $selectedZoneIds), true))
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
            @endif

            <div>
                <button class="btn btn-primary" type="submit">Enregistrer</button>
                <a class="btn btn-secondary" href="{{ route('dashboard.users.index') }}">Annuler</a>
            </div>
        </form>

        @if($user->actif)
            <form
                method="POST"
                action="{{ route('dashboard.users.destroy', $user) }}"
                onsubmit="return confirm('Désactiver ce compte ?');"
            >
                @csrf
                @method('DELETE')
                <button class="btn btn-secondary" type="submit">Désactiver</button>
            </form>
        @endif
    </section>
@endsection

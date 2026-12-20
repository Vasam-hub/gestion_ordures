@extends('dashboard.layouts.app')

@section('title', 'Modifier une zone')

@section('content')
    <section class="dashboard-welcome">
        <h1>Modifier une zone</h1>

        <form class="auth-form" method="POST" action="{{ route('dashboard.zones.update', $zone) }}">
            @csrf
            @method('PATCH')

            <div class="form-group">
                <label class="form-label" for="nom">Nom</label>
                <input
                    class="form-field"
                    id="nom"
                    name="nom"
                    type="text"
                    value="{{ old('nom', $zone->nom) }}"
                    maxlength="100"
                    required
                    @error('nom') aria-invalid="true" @enderror
                >
                @error('nom')
                    <p class="form-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="description">Description</label>
                <textarea
                    class="form-field"
                    id="description"
                    name="description"
                    rows="4"
                    @error('description') aria-invalid="true" @enderror
                >{{ old('description', $zone->description) }}</textarea>
                @error('description')
                    <p class="form-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <button class="btn btn-primary" type="submit">Enregistrer</button>
                <a class="btn btn-secondary" href="{{ route('dashboard.zones.index') }}">Annuler</a>
            </div>
        </form>
    </section>
@endsection

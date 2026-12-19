<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion</title>
    <link rel="stylesheet" href="{{ asset('css/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
</head>
<body>
    <main class="auth-page">
        <section class="auth-card" aria-labelledby="login-title">
            <h1 class="auth-title" id="login-title">Connexion</h1>

            <form class="auth-form" method="POST" action="{{ route('login.store') }}">
                @csrf

                <div class="form-group">
                    <label class="form-label" for="email">Adresse e-mail</label>
                    <input
                        class="form-field"
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        autocomplete="email"
                        required
                        @if($errors->has('email')) aria-invalid="true" @endif
                    >
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Mot de passe</label>
                    <input
                        class="form-field"
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        required
                        @if($errors->has('password')) aria-invalid="true" @endif
                    >
                </div>

                <button class="btn btn-primary auth-submit" type="submit">Se connecter</button>
            </form>

            @if($errors->any())
                <div class="form-error" role="alert">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif
        </section>
    </main>
</body>
</html>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name="description" content="Changement de mot de passe obligatoire — Gestion des Fonds DGTCP">
    <title>Changement de mot de passe | Gestion des Fonds — DGTCP</title>

    <link rel="shortcut icon" href="{{ asset('assets/img/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/jetbrains-mono.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/fontawesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/login.css') }}">
</head>
<body>
    <main class="login-page">
        <div class="login-card">
            <div class="login-card__bar" aria-hidden="true"></div>

            <div class="login-card__body">
                <header class="login-card__brand">
                    <div class="login-card__logo">
                        <img src="{{ asset('assets/img/logo.png') }}" alt="Logo DGTCP">
                    </div>
                    <h1>Sécurité du compte</h1>
                    <p>Changement de mot de passe obligatoire</p>
                    <span class="org">DGTCP</span>
                </header>

                <div class="login-alert" role="status" style="margin-bottom: 1rem;">
                    <ul>
                        <li>Pour des raisons de sécurité, vous devez définir un nouveau mot de passe avant d’accéder à la plateforme.</li>
                    </ul>
                </div>

                @if ($errors->any())
                    <div class="login-alert" role="alert">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('password.force.update') }}" class="login-form">
                    @csrf

                    <div class="form-group">
                        <label for="password">Nouveau mot de passe</label>
                        <input id="password" type="password" name="password" required autocomplete="new-password" autofocus>
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation">Confirmer le mot de passe</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                    </div>

                    <button type="submit" class="login-submit">Enregistrer et continuer</button>
                </form>

                <form method="POST" action="{{ route('logout') }}" style="margin-top: 1rem; text-align: center;">
                    @csrf
                    <button type="submit" class="btn-link" style="background: none; border: none; color: inherit; text-decoration: underline; cursor: pointer;">
                        Se déconnecter
                    </button>
                </form>
            </div>
        </div>
    </main>
</body>
</html>

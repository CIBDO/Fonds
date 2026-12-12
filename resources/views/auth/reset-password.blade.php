<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name="description" content="Réinitialisation du mot de passe — Gestion des Fonds DGTCP">
    <title>Nouveau mot de passe | Gestion des Fonds — DGTCP</title>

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
                    <h1>Nouveau mot de passe</h1>
                    <p>Définissez un mot de passe sécurisé pour votre compte</p>
                    <span class="org">DGTCP</span>
                </header>

                @if ($errors->any())
                    <div class="login-alert" role="alert">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('password.store') }}" id="reset-form" novalidate>
                    @csrf
                    <input type="hidden" name="token" value="{{ $request->route('token') }}">

                    <div class="login-field">
                        <label for="email">Adresse e-mail <span class="req" aria-hidden="true">*</span></label>
                        <div class="login-input-wrap">
                            <input
                                id="email"
                                type="email"
                                name="email"
                                class="login-input @error('email') is-invalid @enderror"
                                value="{{ old('email', $request->email) }}"
                                required
                                autocomplete="username"
                                autofocus
                            >
                            <i class="fas fa-at field-icon" aria-hidden="true"></i>
                        </div>
                    </div>

                    <div class="login-field">
                        <label for="password">Nouveau mot de passe <span class="req" aria-hidden="true">*</span></label>
                        <div class="login-input-wrap">
                            <input
                                id="password"
                                type="password"
                                name="password"
                                class="login-input @error('password') is-invalid @enderror"
                                required
                                autocomplete="new-password"
                            >
                            <i class="fas fa-key field-icon" aria-hidden="true"></i>
                        </div>
                    </div>

                    <div class="login-field">
                        <label for="password_confirmation">Confirmer le mot de passe <span class="req" aria-hidden="true">*</span></label>
                        <div class="login-input-wrap">
                            <input
                                id="password_confirmation"
                                type="password"
                                name="password_confirmation"
                                class="login-input"
                                required
                                autocomplete="new-password"
                            >
                            <i class="fas fa-lock field-icon" aria-hidden="true"></i>
                        </div>
                    </div>

                    <button type="submit" class="login-submit" id="reset-submit">
                        <i class="fas fa-check" aria-hidden="true"></i>
                        <span>Enregistrer le mot de passe</span>
                    </button>
                </form>

                <p class="login-back">
                    <a href="{{ route('login') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Retour à la connexion</a>
                </p>
            </div>

            <div class="login-card__footer">
                <i class="fas fa-headset" aria-hidden="true"></i>
                Besoin d'aide ? <a href="mailto:d.keita@tresor.ml">DGTCP-DSI</a>
            </div>
        </div>
    </main>

    <footer class="login-page-footer">
        <strong>Version 1.0.0</strong> — &copy; {{ date('Y') }} DGTCP. Tous droits réservés.
    </footer>

    <script>
        document.getElementById('reset-form').addEventListener('submit', function () {
            const btn = document.getElementById('reset-submit');
            btn.disabled = true;
            btn.querySelector('span').textContent = 'Enregistrement…';
        });
    </script>
</body>
</html>

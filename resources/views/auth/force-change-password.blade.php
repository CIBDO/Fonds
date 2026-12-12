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
                </header>

                <div class="login-alert login-alert--info" role="status">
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

                <form method="POST" action="{{ route('password.force.update') }}" id="force-password-form" novalidate>
                    @csrf

                    <div class="login-field">
                        <label for="password">Nouveau mot de passe <span class="req" aria-hidden="true">*</span></label>
                        <div class="login-input-wrap">
                            <input
                                id="password"
                                type="password"
                                name="password"
                                class="login-input @error('password') is-invalid @enderror"
                                placeholder="Votre nouveau mot de passe"
                                required
                                autocomplete="new-password"
                                autofocus
                            >
                            <i class="fas fa-key field-icon" aria-hidden="true"></i>
                            <button type="button" class="login-toggle-pwd" id="toggle-password" aria-label="Afficher le mot de passe">
                                <i class="fas fa-eye" id="toggle-password-icon" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="login-field">
                        <label for="password_confirmation">Confirmer le mot de passe <span class="req" aria-hidden="true">*</span></label>
                        <div class="login-input-wrap">
                            <input
                                id="password_confirmation"
                                type="password"
                                name="password_confirmation"
                                class="login-input @error('password_confirmation') is-invalid @enderror"
                                placeholder="Confirmez le mot de passe"
                                required
                                autocomplete="new-password"
                            >
                            <i class="fas fa-lock field-icon" aria-hidden="true"></i>
                        </div>
                    </div>

                    <button type="submit" class="login-submit" id="force-password-submit">
                        <i class="fas fa-check" aria-hidden="true"></i>
                        <span>Enregistrer et continuer</span>
                    </button>
                </form>

                <div class="login-back">
                    <form method="POST" action="{{ route('logout') }}" class="login-logout-form">
                        @csrf
                        <button type="submit" class="login-logout-btn">
                            <i class="fas fa-sign-out-alt" aria-hidden="true"></i> Se déconnecter
                        </button>
                    </form>
                </div>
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
        (function () {
            const passwordInput = document.getElementById('password');
            const toggleBtn = document.getElementById('toggle-password');
            const toggleIcon = document.getElementById('toggle-password-icon');
            const form = document.getElementById('force-password-form');
            const submitBtn = document.getElementById('force-password-submit');

            toggleBtn.addEventListener('click', function () {
                const isHidden = passwordInput.type === 'password';
                passwordInput.type = isHidden ? 'text' : 'password';
                toggleIcon.classList.toggle('fa-eye', !isHidden);
                toggleIcon.classList.toggle('fa-eye-slash', isHidden);
                toggleBtn.setAttribute('aria-label', isHidden ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
            });

            form.addEventListener('submit', function () {
                submitBtn.disabled = true;
                submitBtn.querySelector('span').textContent = 'Enregistrement…';
            });
        })();
    </script>
</body>
</html>

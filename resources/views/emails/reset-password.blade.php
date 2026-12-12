<x-mail::message>
# Réinitialisation du mot de passe

Bonjour **{{ $user->name }}**,

Vous avez demandé la réinitialisation du mot de passe de votre compte sur la plateforme **Gestion des Fonds** de la Direction Générale du Trésor et de la Comptabilité Publique (DGTCP).

Cliquez sur le bouton ci-dessous pour définir un nouveau mot de passe. Ce lien est valable **{{ $count }} minutes**.

<x-mail::button :url="$url">
Réinitialiser mon mot de passe
</x-mail::button>

Si vous n’êtes pas à l’origine de cette demande, ignorez simplement cet e-mail. Votre mot de passe actuel restera inchangé.

Cordialement,<br>
**Équipe Gestion des Fonds**<br>
Direction Générale du Trésor et de la Comptabilité Publique
</x-mail::message>

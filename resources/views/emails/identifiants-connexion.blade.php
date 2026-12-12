<x-mail::message>
# Accès à la plateforme Gestion des Fonds

Bonjour **{{ $user->name }}**,

Dans le cadre de vos activités auprès de la **Direction Générale du Trésor et de la Comptabilité Publique (DGTCP)**, un compte vous a été ouvert sur la plateforme **Gestion des Fonds**.

Ce compte vous permettra d’accéder aux modules auxquels vous êtes habilité(e), selon votre profil métier.

## Vos informations de connexion

**Adresse de connexion :** {{ $user->email }}

**Mot de passe provisoire :** {{ $password }}

**Lien d’accès :** [Se connecter à la plateforme]({{ $loginUrl }})

## Première connexion — obligation de sécurité

Lors de votre **première connexion**, le système vous demandera **impérativement** de modifier ce mot de passe provisoire avant toute utilisation de la plateforme.

Choisissez un mot de passe personnel, confidentiel et suffisamment robuste. Ne le communiquez à personne.

<x-mail::button :url="$loginUrl">
Accéder à la plateforme
</x-mail::button>

Si vous n’êtes pas à l’origine de cette demande ou si vous rencontrez une difficulté de connexion, veuillez contacter immédiatement votre administrateur système.

Cordialement,<br>
**Équipe Gestion des Fonds**<br>
Direction Générale du Trésor et de la Comptabilité Publique
</x-mail::message>

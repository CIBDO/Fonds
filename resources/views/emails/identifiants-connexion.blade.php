<x-mail::message>
# Accès à la plateforme Gestion des Fonds

Bonjour **{{ $user->name }}**,

Dans le cadre de vos activités auprès de la **Direction Générale du Trésor et de la Comptabilité Publique (DGTCP)**, un compte vous a été ouvert sur la plateforme **Gestion des Fonds**.

Ce compte vous permettra d’accéder aux modules auxquels vous êtes habilité(e), selon votre profil métier.

## Vos informations de connexion

**Adresse de connexion :** {{ $user->email }}

## Définir votre mot de passe

Pour activer votre accès, cliquez sur le bouton ci-dessous afin de **choisir votre mot de passe personnel**.

Ce lien est valable **{{ $expireMinutes }} minutes**. Après définition du mot de passe, vous pourrez vous connecter à la plateforme.

<x-mail::button :url="$setPasswordUrl">
Définir mon mot de passe
</x-mail::button>

Une fois votre mot de passe créé, connectez-vous ici : [{{ $loginUrl }}]({{ $loginUrl }})

Si vous n’êtes pas à l’origine de cette demande ou si le lien a expiré, contactez votre administrateur système.

Cordialement,<br>
**Équipe Gestion des Fonds**<br>
Direction Générale du Trésor et de la Comptabilité Publique
</x-mail::message>

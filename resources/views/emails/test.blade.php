<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; color: #1f2933; line-height: 1.5;">
    <p>Bonjour,</p>

    <p>Ceci est un e-mail de test envoye depuis la configuration du serveur mail de {{ config('app.name') }}.</p>

    <p>Si vous recevez ce message, la configuration SMTP fonctionne correctement.</p>

    <p style="color: #6b7280; font-size: 0.85rem; margin-top: 2rem;">{{ config('app.name') }} &mdash; {{ now()->translatedFormat('d M Y H:i') }}</p>
</body>
</html>

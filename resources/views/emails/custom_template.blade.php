<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; color: #1f2933; line-height: 1.5;">
    {{-- $isHtml : voir App\Enums\EmailBodyFormat -- true pour un corps produit
    par l'editeur de texte enrichi (affiche tel quel, la mise en forme et les
    eventuels tableaux sont deja du HTML valide), false pour un corps en
    texte brut d'un template cree avant cet editeur (rendu comme avant). --}}
    <div>{!! ($isHtml ?? true) ? $renderedBody : nl2br(e($renderedBody)) !!}</div>

    @if ($event)
        <table style="border-collapse: collapse; margin: 1.25rem 0;">
            <tr><td style="padding: 4px 12px 4px 0; color: #6b7280;">Évènement</td><td style="padding: 4px 0; font-weight: bold;">{{ $event->name }}</td></tr>
            <tr><td style="padding: 4px 12px 4px 0; color: #6b7280;">Date</td><td style="padding: 4px 0;">{{ $event->event_date->translatedFormat('d/m/Y \à H:i') }}</td></tr>
            <tr><td style="padding: 4px 12px 4px 0; color: #6b7280;">Adresse</td><td style="padding: 4px 0;">{{ $event->address }}</td></tr>
        </table>
    @endif

    <hr style="border: none; border-top: 1px solid #e2e5e9; margin: 1.25rem 0;">

    <p style="color: #6b7280; font-size: 0.85rem;">{{ config('app.name') }}</p>
</body>
</html>

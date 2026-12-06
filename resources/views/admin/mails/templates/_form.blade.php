@php
    $template = $template ?? null;

    // old('body') n'existe qu'apres un echec de validation : a ce moment-la
    // c'est deja du HTML (l'editeur enrichi l'a synchronise dans le champ
    // cache avant l'envoi du formulaire, voir henalluxSyncBody() plus bas),
    // jamais besoin de le convertir. Sinon, un template deja enregistre mais
    // jamais rouvert dans cet editeur est encore en texte brut (voir
    // App\Enums\EmailBodyFormat::Text) : on ne convertit qu'a l'AFFICHAGE,
    // sans toucher a la valeur stockee tant que l'admin n'enregistre pas --
    // l'enregistrement bascule alors definitivement le template en HTML
    // (voir App\Services\Automation\EmailTemplateService).
    $rawBody = old('body', $template?->body ?? '');
    $isLegacyTextBody = $template
        && $template->body_format === \App\Enums\EmailBodyFormat::Text
        && old('body') === null;
    $editorInitialHtml = $isLegacyTextBody ? nl2br(e($rawBody)) : $rawBody;
@endphp

<div class="grid-2">
    <div>
        <div class="field">
            <label for="name">Nom du template</label>
            <input type="text" id="name" name="name" value="{{ old('name', $template?->name) }}" required autofocus placeholder="Ex : Rappel avant évènement">
            <p class="hint">Uniquement pour vous repérer dans la liste : n'apparaît pas dans le mail envoyé.</p>
            @error('name')<p class="error">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="subject">Objet de l'e-mail</label>
            <input type="text" id="subject" name="subject" value="{{ old('subject', $template?->subject) }}" required placeholder="Bienvenue @{{professor.first_name}} !" oninput="henalluxUpdateEmailPreview()">
            @error('subject')<p class="error">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="body-editor">Message</label>
            <div class="rte">
                <div class="rte-toolbar">
                    <button type="button" class="rte-toolbar__btn" title="Gras" onclick="henalluxRte('bold')"><strong>G</strong></button>
                    <button type="button" class="rte-toolbar__btn" title="Italique" onclick="henalluxRte('italic')"><em>I</em></button>
                    <button type="button" class="rte-toolbar__btn" title="Souligné" onclick="henalluxRte('underline')"><span style="text-decoration:underline;">S</span></button>
                    <span class="rte-toolbar__sep"></span>
                    <button type="button" class="rte-toolbar__btn" title="Liste à puces" onclick="henalluxRte('insertUnorderedList')">• Liste</button>
                    <button type="button" class="rte-toolbar__btn" title="Liste numérotée" onclick="henalluxRte('insertOrderedList')">1. Liste</button>
                    <span class="rte-toolbar__sep"></span>
                    <button type="button" class="rte-toolbar__btn" title="Insérer un lien" onclick="henalluxInsertLink()">@include('partials.icon', ['name' => 'link']) Lien</button>
                    <button type="button" class="rte-toolbar__btn" title="Insérer un tableau" onclick="henalluxInsertTable()">@include('partials.icon', ['name' => 'table']) Tableau</button>
                    <span class="rte-toolbar__sep"></span>
                    <button type="button" class="rte-toolbar__btn" title="Effacer la mise en forme" onclick="henalluxRte('removeFormat')">Effacer le format</button>
                </div>
                <div
                    id="body-editor"
                    class="rte-body"
                    contenteditable="true"
                    data-placeholder="Bonjour @{{professor.first_name}}, ..."
                    oninput="henalluxOnBodyInput()"
                    onmouseup="henalluxSaveSelection()"
                    onkeyup="henalluxSaveSelection()"
                >{!! $editorInitialHtml !!}</div>
            </div>
            <textarea id="body" name="body" hidden>{{ $rawBody }}</textarea>
            @error('body')<p class="error">{{ $message }}</p>@enderror
            <p class="hint">Utilisez le tableau pour présenter des détails en colonnes (ex : programme, tarifs...). Une variable est retirée si l'information n'existe pas pour le destinataire (ex : les variables d'évènement restent vides pour une adresse libre).</p>
            <div class="placeholder-legend">
                @foreach (($template?->variableGroups() ?? \App\Models\EmailTemplate::defaultVariableGroups()) as $group => $vars)
                    @foreach ($vars as $variable)
                        <span class="placeholder-chip" style="cursor:pointer;" onclick="henalluxInsertVariable('{{ $variable }}')" title="{{ $group }}">{{ $variable }}</span>
                    @endforeach
                @endforeach
            </div>
            @if ($template?->isSystem())
                <p class="hint">Template système : envoyé directement pour le choix/la réinitialisation du mot de passe (pas via une automatisation). Le nom peut être changé librement, mais il ne peut pas être supprimé.</p>
            @endif
        </div>
    </div>

    <div>
        <div class="field">
            <label>Aperçu (avec des données d'exemple)</label>
            <div class="email-preview">
                <div class="email-preview__subject" id="email-preview-subject"></div>
                <div class="email-preview__body" id="email-preview-body"></div>
            </div>
            <p class="hint">Jean Dupont, "Portes ouvertes" le 12 nov. 2026 à 09:00 — juste pour visualiser le rendu.</p>
        </div>
    </div>
</div>

<script>
    var HENALLUX_SAMPLE_VALUES = {
        'professor.first_name': 'Jean',
        'professor.last_name': 'Dupont',
        'professor.full_name': 'Jean Dupont',
        'event.name': 'Portes ouvertes',
        'event.date': '12 nov. 2026',
        'event.start_time': '09:00',
        'event.location': 'Site de Namur',
        'registration.status': 'Active',
        'site_name': {!! Illuminate\Support\Js::from(config('app.name')) !!},
        'reset_url': {!! Illuminate\Support\Js::from(url('/mot-de-passe/reinitialiser/exemple-de-jeton?email=jean.dupont%40henallux.be')) !!}
    };

    var henalluxSavedRange = null;

    function henalluxRenderSample(text) {
        return (text || '').replace(/\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}/g, function (match, key) {
            return Object.prototype.hasOwnProperty.call(HENALLUX_SAMPLE_VALUES, key) ? HENALLUX_SAMPLE_VALUES[key] : match;
        });
    }

    function henalluxUpdateEmailPreview() {
        var subject = document.getElementById('subject');
        var editor = document.getElementById('body-editor');
        var previewSubject = document.getElementById('email-preview-subject');
        var previewBody = document.getElementById('email-preview-body');
        if (previewSubject) { previewSubject.textContent = henalluxRenderSample(subject ? subject.value : ''); }
        // Le corps de l'editeur est toujours du HTML pret a afficher (deja
        // le cas pour un template converti a l'ouverture, voir plus haut) :
        // l'apercu utilise donc innerHTML, pas textContent.
        if (previewBody) { previewBody.innerHTML = henalluxRenderSample(editor ? editor.innerHTML : ''); }
    }

    // ---------- Editeur de texte enrichi ----------
    function henalluxSyncBody() {
        document.getElementById('body').value = document.getElementById('body-editor').innerHTML;
    }

    function henalluxSaveSelection() {
        var editor = document.getElementById('body-editor');
        var selection = window.getSelection();
        if (selection.rangeCount > 0 && editor.contains(selection.anchorNode)) {
            henalluxSavedRange = selection.getRangeAt(0).cloneRange();
        }
    }

    function henalluxRestoreSelection() {
        var editor = document.getElementById('body-editor');
        editor.focus();
        var selection = window.getSelection();
        selection.removeAllRanges();
        if (henalluxSavedRange) {
            selection.addRange(henalluxSavedRange);
            return;
        }
        var range = document.createRange();
        range.selectNodeContents(editor);
        range.collapse(false);
        selection.addRange(range);
    }

    function henalluxOnBodyInput() {
        var editor = document.getElementById('body-editor');
        // Un contenteditable vidé par l'utilisateur laisse souvent un <br>
        // (ou <div><br></div>) tout seul derrière lui : sans ce nettoyage,
        // le texte d'invite (data-placeholder, voir :empty CSS) ne
        // reviendrait jamais.
        if (editor.innerHTML === '<br>' || editor.innerHTML === '<div><br></div>') {
            editor.innerHTML = '';
        }
        henalluxSaveSelection();
        henalluxSyncBody();
        henalluxUpdateEmailPreview();
    }

    function henalluxRte(command, value) {
        henalluxRestoreSelection();
        document.execCommand(command, false, value || null);
        henalluxSaveSelection();
        henalluxSyncBody();
        henalluxUpdateEmailPreview();
    }

    function henalluxInsertLink() {
        var url = window.prompt('Adresse du lien (https://...)', 'https://');
        if (! url) { return; }
        henalluxRte('createLink', url);
    }

    function henalluxInsertTable() {
        var rows = parseInt(window.prompt('Nombre de lignes ?', '3'), 10);
        var cols = parseInt(window.prompt('Nombre de colonnes ?', '2'), 10);
        if (! rows || ! cols || rows < 1 || cols < 1) { return; }
        rows = Math.min(rows, 20);
        cols = Math.min(cols, 10);

        // Styles en ligne (pas de classe CSS) : les clients mail ignorent la
        // plupart des feuilles de style externes/<style>, seul le "style"
        // inline est fiable -- meme convention que le tableau "Détails de
        // l'évènement" deja ajoute automatiquement (voir
        // resources/views/emails/custom_template.blade.php).
        var html = '<table style="border-collapse: collapse; margin: 0.75rem 0; width: 100%;">';
        for (var r = 0; r < rows; r++) {
            html += '<tr>';
            for (var c = 0; c < cols; c++) {
                html += '<td style="border: 1px solid #d1d5db; padding: 6px 10px;">&nbsp;</td>';
            }
            html += '</tr>';
        }
        html += '</table><p><br></p>';

        henalluxRestoreSelection();
        document.execCommand('insertHTML', false, html);
        henalluxSaveSelection();
        henalluxSyncBody();
        henalluxUpdateEmailPreview();
    }

    function henalluxInsertVariable(token) {
        var subject = document.getElementById('subject');

        if (document.activeElement === subject) {
            var start = subject.selectionStart || subject.value.length;
            var end = subject.selectionEnd || subject.value.length;
            subject.value = subject.value.slice(0, start) + token + subject.value.slice(end);
            subject.focus();
            subject.selectionStart = subject.selectionEnd = start + token.length;
        } else {
            henalluxRestoreSelection();
            document.execCommand('insertText', false, token);
            henalluxSaveSelection();
        }

        henalluxSyncBody();
        henalluxUpdateEmailPreview();
    }

    document.querySelector('form').addEventListener('submit', henalluxSyncBody);

    document.addEventListener('DOMContentLoaded', henalluxUpdateEmailPreview);
</script>

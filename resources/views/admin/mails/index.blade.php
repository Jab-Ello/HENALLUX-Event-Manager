@extends('layouts.app')

@section('title', 'Gestion des mails')

@section('content')
    @php
        // Signale que c'est bien le formulaire de test qui a echoue (seul
        // formulaire de cette page a soumettre un champ "email") -- meme
        // technique que $domainModalHasErrors dans admin/domains/index.blade.php.
        $testMailHasErrors = $errors->any() && session()->hasOldInput('email');
    @endphp
    <div class="page-header">
        <h1>Gestion des mails</h1>
        <div class="actions">
            <a href="{{ route('admin.mails.templates.create') }}" class="btn btn-secondary">@include('partials.icon', ['name' => 'plus']) Nouveau template</a>
            <a href="{{ route('admin.mails.automatisations.create') }}" class="btn">@include('partials.icon', ['name' => 'plus']) Nouvelle automatisation</a>
        </div>
    </div>

    <div class="card">
        <div class="card__header">
            <h2>Automatisations</h2>
        </div>

        @if ($automations->isEmpty())
            <div class="empty-state">
                @include('partials.icon', ['name' => 'send'])
                <p>Aucune automatisation pour le moment. Créez-en une pour envoyer vos premiers mails automatiques.</p>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Règle</th>
                            <th>Quand</th>
                            <th>Pour</th>
                            <th>Alors</th>
                            <th>Statut</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($automations as $automation)
                            @php $summary = $automation->summary(); @endphp
                            <tr>
                                <td class="cell-primary">{{ $automation->name }}</td>
                                <td class="cell-muted">{{ $summary['when'] }}</td>
                                <td class="cell-muted">{{ $summary['for'] }}</td>
                                <td class="cell-muted">{{ $summary['then'] }}</td>
                                <td>
                                    @if ($automation->enabled)
                                        <span class="badge badge-success">Active</span>
                                    @else
                                        <span class="badge badge-neutral">Inactive</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <div class="actions" style="justify-content: flex-end;">
                                        @if ($automation->trigger_key === \App\Enums\AutomationTriggerType::Manual)

                                        @if( env('APP_URL') == 'http://localhost:8000')
                                            <form method="POST" action="{{ route('admin.mails.automatisations.run', $automation) }}" class="inline">
                                        @else
                                            <form method="POST" action="{{ 'https' . substr(route('admin.mails.automatisations.run', $automation),4) }}" class="inline">
                                        @endif

                                                @csrf
                                                <button type="submit" class="btn btn-sm">@include('partials.icon', ['name' => 'send']) Envoyer</button>
                                            </form>
                                        @endif

                                    @if( env('APP_URL') == 'http://localhost:8000')
                                        <form method="POST" action="{{ route('admin.mails.automatisations.toggle', $automation) }}" class="inline">
                                    @else
                                        <form method="POST" action="{{ 'https' . substr(route('admin.mails.automatisations.toggle', $automation),4) }}" class="inline">
                                    @endif

                                            @csrf
                                            <button type="submit" class="btn btn-secondary btn-sm">{{ $automation->enabled ? 'Désactiver' : 'Activer' }}</button>
                                        </form>
                                        <a href="{{ route('admin.mails.automatisations.edit', $automation) }}" class="btn btn-secondary btn-sm">Modifier</a>

                                    @if( env('APP_URL') == 'http://localhost:8000')
                                        <form method="POST" action="{{ route('admin.mails.automatisations.destroy', $automation) }}" class="inline" data-confirm="Supprimer cette automatisation ?">
                                    @else
                                        <form method="POST" action="{{ 'https' . substr(route('admin.mails.automatisations.destroy', $automation),4) }}" class="inline" data-confirm="Supprimer cette automatisation ?">
                                    @endif

                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card">
        <div class="card__header">
            <h2>Templates de contenu</h2>
        </div>

        @if ($emailTemplates->isEmpty())
            <div class="empty-state">
                @include('partials.icon', ['name' => 'mail'])
                <p>Aucun template pour le moment.</p>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Objet</th>
                            <th>Utilisé par</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($emailTemplates as $emailTemplate)
                            <tr>
                                <td class="cell-primary">{{ $emailTemplate->name }}</td>
                                <td class="cell-muted">{{ $emailTemplate->subject }}</td>
                                <td class="cell-muted">
                                    @if ($emailTemplate->isSystem())
                                        <span class="badge badge-neutral">Système — mot de passe</span>
                                    @else
                                        @php $usageCount = $emailTemplate->usingAutomations()->count(); @endphp
                                        @if ($usageCount > 0)
                                            <span class="badge badge-accent">{{ $usageCount }} automatisation(s)</span>
                                        @else
                                            <span class="hint" style="margin:0;">Non utilisé</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-right">
                                    <div class="actions" style="justify-content: flex-end;">
                                        <button type="button" class="btn btn-secondary btn-sm" data-template-id="{{ $emailTemplate->id }}" data-template-name="{{ $emailTemplate->name }}" onclick="henalluxOpenTestMailModal(this.dataset.templateId, this.dataset.templateName)">
                                            @include('partials.icon', ['name' => 'flask']) Tester
                                        </button>
                                        <a href="{{ route('admin.mails.templates.edit', $emailTemplate) }}" class="btn btn-secondary btn-sm">Modifier</a>
                                        @unless ($emailTemplate->isSystem())

                                        @if( env('APP_URL') == 'http://localhost:8000')
                                            <form method="POST" action="{{ route('admin.mails.templates.destroy', $emailTemplate) }}" class="inline" data-confirm="Supprimer ce template ?">
                                        @else
                                            <form method="POST" action="{{ 'https' . substr(route('admin.mails.templates.destroy', $emailTemplate),4)}}" class="inline" data-confirm="Supprimer ce template ?">
                                        @endif

                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <dialog id="test-mail-modal" class="app-modal">
        <div class="app-modal__header">
            <h3>Envoyer un e-mail de test</h3>
            <button type="button" class="app-modal__close" onclick="document.getElementById('test-mail-modal').close()">@include('partials.icon', ['name' => 'x'])</button>
        </div>
        <form method="POST" id="test-mail-form">
            @csrf
            {{-- Rejoue le meme role que le parametre {template} de l'URL (voir
            henalluxOpenTestMailModal ci-dessous) : sans lui, impossible de
            savoir pour quel template rouvrir la modale et reconstruire l'URL
            de soumission apres une redirection suite a une erreur de
            validation (ex : adresse mal formee). --}}
            <input type="hidden" id="test-mail-template-id" name="_template_id" value="{{ old('_template_id') }}">
            <p class="hint" style="margin-top:0;">Un aperçu de "<span id="test-mail-template-name"></span>" (données d'exemple) sera envoyé à cette adresse.</p>
            <div class="field">
                <label for="test-mail-email">Adresse e-mail</label>
                <input type="email" id="test-mail-email" name="email" value="{{ $testMailHasErrors ? old('email') : '' }}" required>
                @if ($testMailHasErrors)
                    @error('email')<p class="error">{{ $message }}</p>@enderror
                @endif
            </div>
            <div class="actions">
                <button type="submit" class="btn">Envoyer</button>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('test-mail-modal').close()">Annuler</button>
            </div>
        </form>
    </dialog>

    <script>
        var HENALLUX_TEST_MAIL_URL_TEMPLATE = '{{ route('admin.mails.templates.tester', ['template' => '__ID__']) }}';

        function henalluxOpenTestMailModal(templateId, templateName) {
            document.getElementById('test-mail-template-name').textContent = templateName;
            document.getElementById('test-mail-template-id').value = templateId;
            document.getElementById('test-mail-form').action = HENALLUX_TEST_MAIL_URL_TEMPLATE.replace('__ID__', templateId);
            document.getElementById('test-mail-modal').showModal();
        }

        document.addEventListener('DOMContentLoaded', function () {
            @if ($testMailHasErrors)
                henalluxOpenTestMailModal(document.getElementById('test-mail-template-id').value, '');
            @endif
        });
    </script>
@endsection

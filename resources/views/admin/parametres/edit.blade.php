@extends('layouts.app')

@section('title', 'Configuration du site')

@section('content')
    <div class="page-header">
        <h1>Configuration du site</h1>
    </div>

    <div class="card">
        <div class="card__header"><h2>Général</h2></div>

    @if( env('APP_URL') == 'http://localhost:8000')
        <form method="POST" action="{{ route('admin.parametres.general.update') }}">
    @else
        <form method="POST" action="{{ 'https' . substr(route('admin.parametres.general.update'),4) }}">
    @endif

            @csrf
            @method('PUT')

            <div class="field">
                <label for="site_name">Nom du site</label>
                <input type="text" id="site_name" name="site_name" value="{{ old('site_name', $siteSettings?->site_name) }}" placeholder="{{ config('app.name') }}">
                <p class="hint">Affiché dans l'en-tête, le titre de l'onglet et le pied des e-mails. Laissez vide pour utiliser la valeur par défaut du serveur.</p>
                @error('site_name')<p class="error">{{ $message }}</p>@enderror
            </div>

            <div class="actions">
                <button type="submit" class="btn">@include('partials.icon', ['name' => 'settings']) Enregistrer</button>
            </div>
        </form>
    </div>

    <div id="charges" class="card">
        <div class="card__header"><h2>Barème des charges de travail</h2></div>

        <p class="hint" style="margin-top: 0;">
            Pour respecter sa charge, un professeur doit s'inscrire à un certain NOMBRE D'ÉVÈNEMENTS (peu importe
            leur durée réelle : chaque évènement compte pour 1). Définissez ici combien d'évènements sont requis
            pour chaque palier de charge de travail.
        </p>

    @if( env('APP_URL') == 'http://localhost:8000')
        <form method="POST" action="{{ route('admin.parametres.charges.update') }}" id="workload-settings-form">
    @else
        <form method="POST" action="{{ 'https' . substr(route('admin.parametres.charges.update'),4) }}" id="workload-settings-form">
    @endif

            @csrf
            @method('PUT')

            <div class="grid-2">
                @foreach ($workloadTiers as $tier => $info)
                    @php $field = "tier_{$tier}_events"; @endphp
                    <div class="field">
                        <label for="{{ $field }}">{{ $info['label'] }}</label>
                        <input
                            type="number" step="1" min="0" max="1000"
                            id="{{ $field }}" name="{{ $field }}"
                            value="{{ old($field, $info['events']) }}"
                            required
                        >
                        <p class="hint">évènement{{ $info['events'] > 1 ? 's' : '' }} @if ($tier === 'biennial') tous les 2 ans @else par an @endif</p>
                        @error($field)<p class="error">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>

            <div class="actions">
                <button type="submit" class="btn">@include('partials.icon', ['name' => 'settings']) Enregistrer</button>
            </div>
        </form>
    </div>

    <div id="smtp" class="grid-2">
        <div class="card">
            <div class="card__header"><h2>Serveur mail (SMTP)</h2></div>
            <p class="hint" style="margin-top: 0;">
                Renseignez ici les informations du serveur mail de l'école (par exemple Office 365) pour que les
                invitations de compte et les templates de mail soient réellement envoyés aux professeurs.
            </p>

        @if( env('APP_URL') == 'http://localhost:8000')
            <form method="POST" action="{{ route('admin.parametres.smtp.update') }}">
        @else
            <form method="POST" action="{{ 'https' . substr(route('admin.parametres.smtp.update'),4) }}">
        @endif

                @csrf
                @method('PUT')

                <div class="form-row">
                    <div class="field">
                        <label for="smtp_host">Serveur SMTP</label>
                        <input type="text" id="smtp_host" name="smtp_host" value="{{ old('smtp_host', $mailSettings?->smtp_host) }}" required placeholder="smtp.office365.com">
                        @error('smtp_host')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field">
                        <label for="smtp_port">Port</label>
                        <input type="number" id="smtp_port" name="smtp_port" value="{{ old('smtp_port', $mailSettings?->smtp_port) }}" required placeholder="587">
                        @error('smtp_port')<p class="error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="field">
                    <label for="smtp_encryption">Chiffrement</label>
                    <select id="smtp_encryption" name="smtp_encryption">
                        <option value="" @selected(old('smtp_encryption', $mailSettings?->smtp_encryption) === null)>Aucun</option>
                        <option value="tls" @selected(old('smtp_encryption', $mailSettings?->smtp_encryption) === 'tls')>TLS (recommandé, port 587)</option>
                        <option value="ssl" @selected(old('smtp_encryption', $mailSettings?->smtp_encryption) === 'ssl')>SSL (port 465)</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="field">
                        <label for="smtp_username">Nom d'utilisateur</label>
                        <input type="text" id="smtp_username" name="smtp_username" value="{{ old('smtp_username', $mailSettings?->smtp_username) }}" placeholder="evenements@henallux.be">
                    </div>
                    <div class="field">
                        <label for="smtp_password">Mot de passe</label>
                        <input type="password" id="smtp_password" name="smtp_password" placeholder="{{ $mailSettings?->smtp_password ? '••••••••  (laisser vide pour conserver)' : '' }}">
                    </div>
                </div>

                <div class="form-section-title">Expéditeur</div>

                <div class="form-row">
                    <div class="field">
                        <label for="from_address">Adresse d'expédition</label>
                        <input type="email" id="from_address" name="from_address" value="{{ old('from_address', $mailSettings?->from_address) }}" required placeholder="evenements@henallux.be">
                        @error('from_address')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field">
                        <label for="from_name">Nom d'expédition</label>
                        <input type="text" id="from_name" name="from_name" value="{{ old('from_name', $mailSettings?->from_name) }}" required placeholder="{{ config('app.name') }}">
                        @error('from_name')<p class="error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="actions" style="margin-top: 1.25rem;">
                    <button type="submit" class="btn">@include('partials.icon', ['name' => 'settings']) Enregistrer</button>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card__header"><h2>Statut &amp; test</h2></div>

            @if ($mailSettings?->isComplete())
                <div class="alert alert-success">
                    @include('partials.icon', ['name' => 'check-circle'])
                    <span>Configuration complète : les e-mails sont envoyés via {{ $mailSettings->smtp_host }}.</span>
                </div>
            @else
                <div class="alert alert-info">
                    @include('partials.icon', ['name' => 'alert-triangle'])
                    <span>Configuration incomplète : les e-mails ne sont pour l'instant pas réellement envoyés (mode journal local uniquement).</span>
                </div>
            @endif

            <p class="hint">Envoyez un e-mail de test pour vérifier que ces réglages fonctionnent réellement avant de compter dessus.</p>

        @if( env('APP_URL') == 'http://localhost:8000')
            <form method="POST" action="{{ route('admin.parametres.smtp.test') }}">
        @else
            <form method="POST" action="{{ 'https' . substr(route('admin.parametres.smtp.test'),4) }}">
        @endif

                @csrf
                <div class="field">
                    <label for="test_email">Adresse de destination du test</label>
                    <input type="email" id="test_email" name="test_email" value="{{ old('test_email') }}" required placeholder="votre.adresse@henallux.be">
                </div>
                <button type="submit" class="btn btn-secondary">@include('partials.icon', ['name' => 'mail']) Envoyer un e-mail de test</button>
                @error('test_email')<p class="error">{{ $message }}</p>@enderror
            </form>
        </div>
    </div>

    <div id="sauvegardes" class="card">
        <div class="card__header">
            <h2>Sauvegarde des données</h2>

        @if( env('APP_URL') == 'http://localhost:8000')
            <form method="POST" action="{{ route('admin.parametres.backups.store') }}" data-confirm="Lancer une nouvelle sauvegarde maintenant ?" data-confirm-variant="primary">
        @else
            <form method="POST" action="{{ 'https' . substr(route('admin.parametres.backups.store'),4) }}" data-confirm="Lancer une nouvelle sauvegarde maintenant ?" data-confirm-variant="primary">
        @endif

                @csrf
                <button type="submit" class="btn btn-secondary">@include('partials.icon', ['name' => 'database']) Sauvegarder maintenant</button>
            </form>
        </div>

        <p class="hint" style="margin-top: 0;">
            Génère un instantané complet des données de la plateforme (évènements, inscriptions, professeurs, domaines,
            sections, templates et automatisations) au format JSON. Les tables techniques (sessions, files d'attente...)
            ne sont jamais incluses.
        </p>

        @if ($backups->isEmpty())
            <div class="empty-state">
                @include('partials.icon', ['name' => 'database'])
                <p>Aucune sauvegarde pour le moment.</p>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Taille</th>
                            <th>Tables</th>
                            <th>Lignes</th>
                            <th>Créée par</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($backups as $backup)
                            <tr>
                                <td class="cell-primary">{{ $backup->created_at->translatedFormat('d M Y H:i') }}</td>
                                <td class="cell-muted">{{ number_format($backup->size_bytes / 1024, 1, ',', ' ') }} Ko</td>
                                <td class="cell-muted">{{ $backup->tables_count }}</td>
                                <td class="cell-muted">{{ $backup->rows_count }}</td>
                                <td class="cell-muted">{{ $backup->creator?->full_name ?? '—' }}</td>
                                <td class="text-right">
                                    <div class="actions" style="justify-content: flex-end;">
                                        <a href="{{ route('admin.parametres.backups.download', $backup) }}" class="btn btn-secondary btn-sm">Télécharger</a>

                                    @if( env('APP_URL') == 'http://localhost:8000')
                                        <form method="POST" action="{{ route('admin.parametres.backups.destroy', $backup) }}" class="inline" data-confirm="Supprimer cette sauvegarde ? Cette action est irréversible.">
                                    @else
                                        <form method="POST" action="{{ 'https' . substr(route('admin.parametres.backups.destroy', $backup),4) }}" class="inline" data-confirm="Supprimer cette sauvegarde ? Cette action est irréversible.">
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

@endsection

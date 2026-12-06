@extends('layouts.app')

@section('title', 'Domaines & sections')

@section('content')
    @php
        $sectionModalHasErrors = $errors->any() && session()->hasOldInput('domain_id');
        $domainModalHasErrors = $errors->any() && ! $sectionModalHasErrors;
        $expandedDomainId = session('expanded_domain_id');
    @endphp

    <div class="page-header">
        <h1>Domaines &amp; sections</h1>
        <div class="actions">
            <button type="button" class="btn" onclick="document.getElementById('new-domain-modal').showModal()">
                @include('partials.icon', ['name' => 'plus']) Nouveau domaine
            </button>
        </div>
    </div>

    <div class="card">
        @if ($domains->isEmpty())
            <div class="empty-state">
                @include('partials.icon', ['name' => 'building'])
                <p>Aucun domaine pour le moment. Créez-en un pour commencer.</p>
            </div>
        @else
            <div class="domain-tree">
                @foreach ($domains as $domain)
                    @php $isExpanded = $expandedDomainId == $domain->id; @endphp
                    <div class="domain-tree__domain">
                        <div class="domain-tree__domain-header">
                            <button type="button" class="domain-tree__toggle" onclick="henalluxToggleDomain(this)" aria-expanded="{{ $isExpanded ? 'true' : 'false' }}" aria-controls="domain-body-{{ $domain->id }}">
                                <span class="domain-tree__toggle-icon">@include('partials.icon', ['name' => 'chevron-right'])</span>
                                <span class="domain-tree__domain-name">
                                    @include('partials.icon', ['name' => 'building'])
                                    <span>{{ $domain->name }}</span>
                                </span>
                            </button>
                            <div class="domain-tree__domain-badges">
                                <a href="{{ route('admin.professeurs.index', ['domaine' => $domain->id]) }}" class="badge badge-neutral badge-link" title="Voir les professeurs de ce domaine">{{ $domain->users_count }} prof.</a>
                                <a href="{{ route('admin.evenements.index', ['tri' => 'domaine', 'direction' => 'asc']) }}" class="badge badge-neutral badge-link" title="Voir les évènements, triés par domaine">{{ $domain->events_count }} évèn.</a>
                                <span class="badge badge-neutral">{{ $domain->sections->count() }} section(s)</span>
                            </div>
                            <div class="domain-tree__domain-actions">
                                <a href="{{ route('admin.domaines.edit', $domain) }}" class="btn btn-secondary btn-sm">Modifier</a>

                            @if( env('APP_URL') == 'http://localhost:8000')
                                <form method="POST" action="{{ route('admin.domaines.destroy', $domain) }}" class="inline" data-confirm="Supprimer ce domaine et ses sections ?">
                            @else
                                <form method="POST" action="{{ 'https' . substr(route('admin.domaines.destroy', $domain),4) }}" class="inline" data-confirm="Supprimer ce domaine et ses sections ?">
                            @endif

                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                </form>
                            </div>
                        </div>

                        <div class="domain-tree__body" id="domain-body-{{ $domain->id }}" @if (! $isExpanded) hidden @endif>
                            @if ($domain->sections->isNotEmpty())
                                <ul class="domain-tree__sections">
                                    @foreach ($domain->sections as $section)
                                        <li class="domain-tree__section">
                                            <div class="domain-tree__section-name">
                                                @include('partials.icon', ['name' => 'layers'])
                                                <span>{{ $section->name }}</span>
                                                <a href="{{ route('admin.professeurs.index', ['section' => $section->id]) }}" class="badge badge-neutral badge-link" title="Voir les professeurs de cette section">{{ $section->users_count }} prof.</a>
                                            </div>
                                            <div class="domain-tree__section-actions">
                                                <a href="{{ route('admin.sections.edit', $section) }}" class="btn btn-secondary btn-sm">Modifier</a>

                                            @if( env('APP_URL') == 'http://localhost:8000')
                                                <form method="POST" action="{{ route('admin.sections.destroy', $section) }}" class="inline" data-confirm="Supprimer cette section ?">
                                            @else
                                                <form method="POST" action="{{ 'https' . substr(route('admin.sections.destroy', $section),4)  }}" class="inline" data-confirm="Supprimer cette section ?">
                                            @endif

                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                                </form>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="domain-tree__empty-sections">Aucune section dans ce domaine.</p>
                            @endif

                            <div class="domain-tree__add-row">
                                <button type="button" class="domain-tree__add-section" onclick="henalluxOpenSectionModal({{ $domain->id }})" aria-label="Ajouter une section à {{ $domain->name }}" title="Ajouter une section">
                                    @include('partials.icon', ['name' => 'plus'])
                                </button>
                                <span class="hint" style="margin:0;">Ajouter une section</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <dialog id="new-domain-modal" class="app-modal">

    @if( env('APP_URL') == 'http://localhost:8000')
        <form method="POST" action="{{ route('admin.domaines.store') }}">
    @else
        <form method="POST" action="{{ 'https' . substr(route('admin.domaines.store'),4) }}">
    @endif

            @csrf
            <div class="app-modal__header">
                <h3>Nouveau domaine</h3>
                <button type="button" class="app-modal__close" onclick="document.getElementById('new-domain-modal').close()" aria-label="Fermer">
                    @include('partials.icon', ['name' => 'x'])
                </button>
            </div>

            <div class="field">
                <label for="new_domain_name">Nom du domaine</label>
                <input type="text" id="new_domain_name" name="name" value="{{ $domainModalHasErrors ? old('name') : '' }}" required placeholder="ex: Technique">
                @if ($domainModalHasErrors)
                    @error('name')<p class="error">{{ $message }}</p>@enderror
                @endif
            </div>

            <div class="actions">
                <button type="submit" class="btn">Créer</button>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('new-domain-modal').close()">Annuler</button>
            </div>
        </form>
    </dialog>

    <dialog id="new-section-modal" class="app-modal">

    @if( env('APP_URL') == 'http://localhost:8000')
        <form method="POST" action="{{ route('admin.sections.store') }}">
    @else
        <form method="POST" action="{{ 'https' . substr(route('admin.sections.store'),4)  }}">
    @endif

            @csrf
            <div class="app-modal__header">
                <h3>Nouvelle section</h3>
                <button type="button" class="app-modal__close" onclick="document.getElementById('new-section-modal').close()" aria-label="Fermer">
                    @include('partials.icon', ['name' => 'x'])
                </button>
            </div>

            <div class="field">
                <label for="new_section_domain_id">Domaine</label>
                <select id="new_section_domain_id" name="domain_id" required onchange="henalluxToggleNewSectionFields()">
                    <option value="">Choisir un domaine</option>
                    @foreach ($domains as $domain)
                        <option value="{{ $domain->id }}" @selected($sectionModalHasErrors && (string) old('domain_id') === (string) $domain->id)>{{ $domain->name }}</option>
                    @endforeach
                </select>
                @if ($sectionModalHasErrors)
                    @error('domain_id')<p class="error">{{ $message }}</p>@enderror
                @endif
            </div>

            <div class="field">
                <label for="new_section_name">Nom de la section</label>
                <input type="text" id="new_section_name" name="name" value="{{ $sectionModalHasErrors ? old('name') : '' }}" required disabled placeholder="ex: Robotique">
                @if ($sectionModalHasErrors)
                    @error('name')<p class="error">{{ $message }}</p>@enderror
                @endif
            </div>

            <div class="actions">
                <button type="submit" class="btn" id="new-section-submit" disabled>Créer</button>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('new-section-modal').close()">Annuler</button>
            </div>
        </form>
    </dialog>

    <script>
        function henalluxToggleDomain(button) {
            var expanded = button.getAttribute('aria-expanded') === 'true';
            var body = document.getElementById(button.getAttribute('aria-controls'));
            button.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            if (body) {
                body.hidden = expanded;
            }
        }

        function henalluxToggleNewSectionFields() {
            var domainId = document.getElementById('new_section_domain_id').value;
            document.getElementById('new_section_name').disabled = ! domainId;
            document.getElementById('new-section-submit').disabled = ! domainId;
        }

        function henalluxOpenSectionModal(domainId) {
            var select = document.getElementById('new_section_domain_id');
            select.value = domainId;
            henalluxToggleNewSectionFields();
            document.getElementById('new-section-modal').showModal();
        }

        document.addEventListener('DOMContentLoaded', function () {
            henalluxToggleNewSectionFields();
            @if ($domainModalHasErrors)
                document.getElementById('new-domain-modal').showModal();
            @endif
            @if ($sectionModalHasErrors)
                document.getElementById('new-section-modal').showModal();
            @endif
        });
    </script>
@endsection

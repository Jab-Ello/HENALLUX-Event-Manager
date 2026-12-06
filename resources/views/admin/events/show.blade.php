@extends('layouts.app')

@section('title', $event->name)

@section('content')
    @include('partials.breadcrumb', ['items' => [
        ['label' => 'Évènements', 'url' => route('admin.evenements.index')],
        ['label' => $event->name],
    ]])

    <div class="page-header">
        <div>
            <h1>{{ $event->name }}</h1>
            <p class="subtitle" style="display:flex; align-items:center; gap:0.4rem; flex-wrap:wrap;">
                @include('partials.event-domain-badges', ['event' => $event])
                @if ($event->isFull())
                    <span class="badge badge-danger">Complet</span>
                @endif
                <span>{{ $event->event_date->translatedFormat('d M Y à H:i') }}</span>
            </p>
        </div>
        <div class="actions">
            <a href="{{ route('admin.evenements.edit', $event) }}" class="btn btn-secondary">Modifier</a>

        @if( env('APP_URL') == 'http://localhost:8000')
            <form method="POST" action="{{ route('admin.evenements.destroy', $event) }}" class="inline" data-confirm="Supprimer cet évènement ?">
        @else
            <form method="POST" action="{{'https' . substr(route('admin.evenements.destroy', $event),4)}}" class="inline" data-confirm="Supprimer cet évènement ?">
        @endif

                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">Supprimer</button>
            </form>
        </div>
    </div>

    <div class="grid-2">
        <div>
            <div class="card">
                <div class="card__header">
                    <h2>Professeurs inscrits <span class="badge badge-neutral">{{ $event->activeRegistrations->count() }}{{ $event->max_registrations !== null ? '/'.$event->max_registrations : '' }}</span></h2>
                    @if ($availableProfesseurs->isNotEmpty())
                        <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('add-registration-modal').showModal()">
                            @include('partials.icon', ['name' => 'plus']) Inscrire un professeur
                        </button>
                    @endif
                </div>

                @if ($availableProfesseurs->isNotEmpty())
                    <dialog id="add-registration-modal" class="app-modal">

                    @if( env('APP_URL') == 'http://localhost:8000')
                        <form method="POST" action="" id="add-registration-form">
                    @else
                        <form method="POST" action="" id="add-registration-form">
                    @endif

                            @csrf
                            <div class="app-modal__header">
                                <h3>Inscrire un professeur</h3>
                                <button type="button" class="app-modal__close" onclick="document.getElementById('add-registration-modal').close()" aria-label="Fermer">
                                    @include('partials.icon', ['name' => 'x'])
                                </button>
                            </div>

                            <div class="form-row">
                                <div class="field">
                                    <label for="professeur_search">Rechercher</label>
                                    <input type="text" id="professeur_search" placeholder="Nom ou prénom..." autocomplete="off">
                                </div>
                                @if ($sections->isNotEmpty())
                                    <div class="field">
                                        <label for="professeur_section_filter">Filtrer par section</label>
                                        <select id="professeur_section_filter">
                                            <option value="">Toutes les sections</option>
                                            @foreach ($sections as $section)
                                                <option value="{{ $section->id }}">{{ $section->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                            </div>

                            <div class="field">
                                <label>Professeur</label>
                                <div class="checklist" id="professeur-candidates-list" style="max-height:220px; overflow-y:auto;">
                                    @foreach ($availableProfesseurs as $professeur)
                                        @php $existingRegistration = $registrationsByUser->get($professeur->id); @endphp
                                        <label class="checklist__item" data-name="{{ \Illuminate\Support\Str::lower($professeur->full_name) }}" data-section="{{ $professeur->section_id }}">
                                            <input type="radio" name="professeur_id_choice" value="{{ $professeur->id }}" onchange="henalluxSelectProfesseur({{ $professeur->id }})">
                                            <span>
                                                {{ $professeur->full_name }}
                                                @if ($existingRegistration)
                                                    <span class="cell-muted" style="display:block;">Déjà inscrit(e) : {{ $existingRegistration->timeSlots->map(fn ($slot) => $slot->label ?: $slot->starts_at->format('H:i').'-'.$slot->ends_at->format('H:i'))->implode(', ') ?: 'sans créneau' }}</span>
                                                @endif
                                            </span>
                                            <span class="cell-muted" style="margin-left:auto;">
                                                {{ $professeur->domain?->name }}@if ($professeur->section) &middot; {{ $professeur->section->name }} @endif
                                            </span>
                                        </label>
                                    @endforeach
                                    <p class="checklist-empty" id="professeur-candidates-empty" hidden>Aucun professeur ne correspond à la recherche.</p>
                                </div>
                            </div>

                            @if ($event->hasTimeSlots())
                                <div class="field">
                                    <label>Créneaux</label>
                                    <div class="checklist">
                                        @foreach ($event->timeSlots as $slot)
                                            <label class="checklist__item">
                                                <input type="checkbox" name="time_slot_ids[]" value="{{ $slot->id }}" class="admin-slot-checkbox">
                                                <span>{{ $slot->display_label }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    @if ($event->timeSlots->count() > 1)
                                        <label style="display:flex; align-items:center; gap:0.55rem; font-weight:400; margin:0.5rem 0 0; cursor:pointer;">
                                            <input type="checkbox" name="full_day" value="1" id="admin-full-day" style="width:auto; margin:0;">
                                            <span>Toute la journée ({{ $event->timeSlots->count() }} créneaux)</span>
                                        </label>
                                    @endif
                                    <p class="hint">Chaque créneau compte pour 1 évènement dans la charge du professeur. S'il est déjà inscrit, les créneaux cochés sont ajoutés à son inscription.</p>
                                </div>
                            @endif
                            @if ($event->hasStands())
                                <div class="field">
                                    <label for="event_stand_id">Stand (facultatif, nouvelle inscription uniquement)</label>
                                    <select id="event_stand_id" name="event_stand_id">
                                        <option value="">Aucun</option>
                                        @foreach ($event->stands as $stand)
                                            <option value="{{ $stand->id }}">{{ $stand->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            <div class="actions">
                                <button type="submit" class="btn btn-sm" id="add-registration-submit" disabled>Inscrire</button>
                                <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('add-registration-modal').close()">Annuler</button>
                            </div>
                        </form>
                    </dialog>

                    <script>
                        var henalluxRegistrationBaseUrl = '{{ url('admin/evenements/'.$event->id.'/inscrire') }}';

                        function henalluxSelectProfesseur(id) {
                            document.getElementById('add-registration-form').action = henalluxRegistrationBaseUrl + '/' + id;
                            document.getElementById('add-registration-submit').disabled = false;
                        }

                        function henalluxFilterProfesseurs() {
                            var search = document.getElementById('professeur_search').value.trim().toLowerCase();
                            var sectionFilter = document.getElementById('professeur_section_filter');
                            var sectionId = sectionFilter ? sectionFilter.value : '';
                            var items = document.querySelectorAll('#professeur-candidates-list .checklist__item');
                            var visibleCount = 0;

                            items.forEach(function (item) {
                                var matchesName = ! search || item.dataset.name.indexOf(search) !== -1;
                                var matchesSection = ! sectionId || item.dataset.section === sectionId;
                                var visible = matchesName && matchesSection;
                                item.style.display = visible ? 'flex' : 'none';
                                if (visible) {
                                    visibleCount++;
                                }
                            });

                            document.getElementById('professeur-candidates-empty').style.display = visibleCount > 0 ? 'none' : 'block';
                        }

                        document.addEventListener('DOMContentLoaded', function () {
                            var search = document.getElementById('professeur_search');
                            var sectionFilter = document.getElementById('professeur_section_filter');
                            if (search) {
                                search.addEventListener('input', henalluxFilterProfesseurs);
                            }
                            if (sectionFilter) {
                                sectionFilter.addEventListener('change', henalluxFilterProfesseurs);
                            }

                            // "Toute la journee" coche tous les creneaux ; decocher un
                            // creneau decoche "Toute la journee" (sinon full_day=1
                            // inscrirait quand meme a tous les creneaux).
                            var fullDay = document.getElementById('admin-full-day');
                            var slotCheckboxes = document.querySelectorAll('.admin-slot-checkbox');
                            if (fullDay) {
                                fullDay.addEventListener('change', function () {
                                    slotCheckboxes.forEach(function (checkbox) { checkbox.checked = fullDay.checked; });
                                });
                                slotCheckboxes.forEach(function (checkbox) {
                                    checkbox.addEventListener('change', function () {
                                        if (! checkbox.checked) {
                                            fullDay.checked = false;
                                        }
                                    });
                                });
                            }
                        });
                    </script>
                @endif

                {{-- Erreurs "metier" d'une inscription manuelle (la modale est fermee apres le rechargement). --}}
                @if ($errors->hasAny(['registration', 'time_slot_ids', 'event_stand_id']))
                    <div class="alert alert-error">
                        @include('partials.icon', ['name' => 'alert-triangle'])
                        <span>{{ $errors->first('registration') ?: ($errors->first('time_slot_ids') ?: $errors->first('event_stand_id')) }}</span>
                    </div>
                @endif

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Professeur</th>
                                @if ($event->hasTimeSlots())
                                    <th>Créneaux</th>
                                @endif
                                @if ($event->hasStands())
                                    <th>Stand</th>
                                @endif
                                <th>Fréquentation</th>
                                <th>Origine</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($event->activeRegistrations as $registration)
                                <tr>
                                    <td>
                                        <div class="avatar-name">
                                            <div class="avatar">{{ $registration->user->initials }}</div>
                                            <div>
                                                <div class="cell-primary" style="font-size: 0.88rem;">{{ $registration->user->full_name }}</div>
                                                <div class="cell-muted" style="font-size: 0.78rem;">{{ $registration->user->domain?->name }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    @if ($event->hasTimeSlots())
                                        <td>
                                            @if ($registration->timeSlots->isEmpty())
                                                <span class="cell-muted">Aucun créneau</span>
                                            @else
                                                <div class="slot-chips">
                                                    @foreach ($registration->timeSlots as $slot)
                                                        <span class="slot-chip" title="{{ $slot->display_label }}">
                                                            {{ $slot->label ?: $slot->starts_at->format('H:i').'-'.$slot->ends_at->format('H:i') }}
                                                            {{-- Retrait d'un seul creneau : seulement s'il en reste d'autres (sinon, "Desinscrire"). --}}
                                                            @if ($registration->timeSlots->count() > 1)
                                                                @php
                                                                    $removeSlotUrl = route('admin.registrations.time-slots.destroy', [$registration, $slot]);
                                                                    if (env('APP_URL') != 'http://localhost:8000') {
                                                                        $removeSlotUrl = 'https'.substr($removeSlotUrl, 4);
                                                                    }
                                                                @endphp
                                                                <form method="POST" action="{{ $removeSlotUrl }}" data-confirm="Retirer le créneau « {{ $slot->display_label }} » de l'inscription de {{ $registration->user->full_name }} ?">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button type="submit" class="slot-chip__remove" aria-label="Retirer ce créneau" title="Retirer ce créneau">&times;</button>
                                                                </form>
                                                            @endif
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                            <div class="cell-muted" style="font-size:0.75rem; margin-top:0.3rem;">Compte pour {{ $registration->countedEvents() }} évèn.</div>
                                        </td>
                                    @endif
                                    @if ($event->hasStands())
                                        <td class="cell-muted">{{ $registration->stand?->name ?? '—' }}</td>
                                    @endif
                                    <td class="cell-muted">
                                        @if ($registration->hasAttendance())
                                            {{ $registration->attendance_count }} pers.
                                        @else
                                            <span class="hint">Non renseignée</span>
                                        @endif
                                    </td>
                                    <td><span class="badge badge-neutral">{{ $registration->registered_by->label() }}</span></td>
                                    <td class="text-right">

                                    @if( env('APP_URL') == 'http://localhost:8000')
                                        <form method="POST" action="{{ route('admin.registrations.destroy', $registration) }}" class="inline" data-confirm="Désinscrire ce professeur ?">
                                    @else
                                        <form method="POST" action="{{ 'https' . substr(route('admin.registrations.destroy', $registration),4) }}" class="inline" data-confirm="Désinscrire ce professeur ?">
                                    @endif

                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Désinscrire</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7">
                                        <div class="empty-state">
                                            @include('partials.icon', ['name' => 'users'])
                                            <p>Aucun professeur inscrit pour le moment.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card__header">
                    <h2>Stands <span class="badge badge-neutral">{{ $event->stands->count() }}</span></h2>
                    <a href="{{ route('admin.evenements.stands.create', $event) }}" class="btn btn-secondary btn-sm">@include('partials.icon', ['name' => 'plus']) Nouveau stand</a>
                </div>

                {{-- Erreurs d'affectation d'un professeur a un stand (boutons "+" et "x"). --}}
                @if ($errors->hasAny(['stand_assignment', 'user_id']))
                    <div class="alert alert-error">
                        @include('partials.icon', ['name' => 'alert-triangle'])
                        <span>{{ $errors->first('stand_assignment') ?: $errors->first('user_id') }}</span>
                    </div>
                @endif

                @if ($event->stands->isEmpty())
                    <p class="hint" style="margin:0;">Aucun stand pour cet évènement.</p>
                @else
                    @php
                        $registrationsByName = $event->activeRegistrations
                            ->sortBy(fn ($registration) => \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($registration->user->full_name)));
                    @endphp
                    <div class="stand-list">
                        @foreach ($event->stands as $stand)
                            @php
                                // Inscrits qui tiennent ce stand (pastilles avec "x") / les
                                // autres, proposes par le bouton "+" : une inscription ne
                                // porte que sur un stand, en choisir un qui en tient deja
                                // un autre l'y deplace (voir RegistrationService::assignStand()).
                                [$standRegistrations, $standCandidates] = $registrationsByName
                                    ->partition(fn ($registration) => (int) $registration->event_stand_id === $stand->id);
                                $standIsFull = $stand->max_profs !== null && $standRegistrations->count() >= $stand->max_profs;
                                $standHasEligibleCandidate = $standCandidates->contains(fn ($registration) => $stand->isEligible($registration->user));
                                $assignStandUrl = route('admin.evenements.stands.professeurs.store', [$event, $stand]);
                                if (env('APP_URL') != 'http://localhost:8000') {
                                    $assignStandUrl = 'https'.substr($assignStandUrl, 4);
                                }
                            @endphp
                            <div class="stand-item">
                                <div class="stand-item__head">
                                    <div>
                                        <div class="stand-item__title">
                                            <span class="cell-primary">{{ $stand->name }}</span>
                                            <button type="button" class="stand-item__add" onclick="henalluxToggleStandAssign(this)" aria-expanded="false" aria-controls="stand-assign-{{ $stand->id }}" aria-label="Ajouter un professeur au stand {{ $stand->name }}" title="Ajouter un professeur">
                                                @include('partials.icon', ['name' => 'plus'])
                                            </button>
                                        </div>
                                        <div class="cell-muted" style="font-size:0.8rem;">
                                            @if ($stand->opens_at || $stand->closes_at)
                                                {{ optional($stand->opens_at)->format('H:i') ?? '...' }} - {{ optional($stand->closes_at)->format('H:i') ?? '...' }}
                                            @else
                                                Horaires de l'évènement
                                            @endif
                                            @if ($stand->open_to_all)
                                                &middot; Ouvert à tous
                                            @else
                                                &middot; {{ $stand->domains->count() }} domaine(s), {{ $stand->sections->count() }} section(s)
                                            @endif
                                        </div>
                                    </div>
                                    <div class="actions">
                                        <span class="badge {{ $stand->isBelowMinimum() ? 'badge-danger' : 'badge-neutral' }}">
                                            {{ $stand->active_registrations_count }}{{ $stand->max_profs !== null ? '/'.$stand->max_profs : '' }}
                                        </span>
                                        <a href="{{ route('admin.evenements.stands.edit', [$event, $stand]) }}" class="btn btn-secondary btn-sm">Modifier</a>

                                    @if( env('APP_URL') == 'http://localhost:8000')
                                        <form method="POST" action="{{ route('admin.evenements.stands.destroy', [$event, $stand]) }}" class="inline" data-confirm="Supprimer ce stand ?">
                                    @else
                                        <form method="POST" action="{{ 'https' . substr(route('admin.evenements.stands.destroy', [$event, $stand]),4) }}" class="inline" data-confirm="Supprimer ce stand ?">
                                    @endif

                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                        </form>
                                    </div>
                                </div>

                                @if ($standRegistrations->isNotEmpty())
                                    <div class="slot-chips">
                                        @foreach ($standRegistrations as $registration)
                                            @php
                                                $removeFromStandUrl = route('admin.evenements.stands.professeurs.destroy', [$event, $stand, $registration->user]);
                                                if (env('APP_URL') != 'http://localhost:8000') {
                                                    $removeFromStandUrl = 'https'.substr($removeFromStandUrl, 4);
                                                }
                                            @endphp
                                            <span class="slot-chip">
                                                {{ $registration->user->full_name }}
                                                <form method="POST" action="{{ $removeFromStandUrl }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="slot-chip__remove" aria-label="Retirer {{ $registration->user->full_name }} du stand {{ $stand->name }}" title="Retirer du stand">&times;</button>
                                                </form>
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="stand-assign" id="stand-assign-{{ $stand->id }}" hidden>
                                    @if ($standIsFull)
                                        <p class="stand-assign__hint">Stand complet ({{ $stand->max_profs }} professeur(s) maximum).</p>
                                    @elseif ($registrationsByName->isEmpty())
                                        <p class="stand-assign__hint">Aucun professeur n'est encore inscrit à cet évènement.</p>
                                    @elseif ($standCandidates->isEmpty())
                                        <p class="stand-assign__hint">Tous les professeurs inscrits sont déjà sur ce stand.</p>
                                    @elseif (! $standHasEligibleCandidate)
                                        <p class="stand-assign__hint">Aucun autre professeur inscrit n'est éligible pour ce stand.</p>
                                    @else
                                        <form method="POST" action="{{ $assignStandUrl }}" class="stand-assign__form">
                                            @csrf
                                            <select name="user_id" required aria-label="Professeur à ajouter au stand {{ $stand->name }}">
                                                <option value="">Choisir un professeur…</option>
                                                @foreach ($standCandidates as $registration)
                                                    @php
                                                        $standEligible = $stand->isEligible($registration->user);
                                                        $candidateLabel = $registration->user->full_name.(! $standEligible
                                                            ? ' (non éligible)'
                                                            : ($registration->stand ? ' (actuellement : '.$registration->stand->name.')' : ''));
                                                    @endphp
                                                    <option value="{{ $registration->user_id }}" @disabled(! $standEligible)>{{ $candidateLabel }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn btn-sm">Ajouter</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <script>
                        // Bouton "+" d'un stand : affiche/masque le formulaire d'ajout d'un professeur.
                        function henalluxToggleStandAssign(button) {
                            var panel = document.getElementById(button.getAttribute('aria-controls'));
                            var opening = panel.hidden;
                            panel.hidden = ! opening;
                            button.setAttribute('aria-expanded', opening ? 'true' : 'false');
                            if (opening) {
                                var select = panel.querySelector('select');
                                if (select) {
                                    select.focus();
                                }
                            }
                        }
                    </script>
                @endif
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card__header"><h2>Détails</h2></div>
                <dl style="margin: 0; display: grid; gap: 0.9rem;">
                    <div>
                        <div class="cell-muted" style="font-size: 0.78rem; margin-bottom: 0.15rem;">Adresse</div>
                        <div>{{ $event->address }}</div>
                    </div>
                    @if ($event->description)
                        <div>
                            <div class="cell-muted" style="font-size: 0.78rem; margin-bottom: 0.15rem;">Description</div>
                            <div>{{ $event->description }}</div>
                        </div>
                    @endif
                    @if ($event->practical_info)
                        <div>
                            <div class="cell-muted" style="font-size: 0.78rem; margin-bottom: 0.15rem;">Infos pratiques</div>
                            <div>{{ $event->practical_info }}</div>
                        </div>
                    @endif
                    <div>
                        <div class="cell-muted" style="font-size: 0.78rem; margin-bottom: 0.15rem;">Date limite d'inscription</div>
                        <div>{{ $event->registration_deadline?->translatedFormat('d M Y à H:i') ?? 'Aucune' }}</div>
                    </div>
                    <div>
                        <div class="cell-muted" style="font-size: 0.78rem; margin-bottom: 0.15rem;">Inscriptions maximum</div>
                        <div>{{ $event->max_registrations ?? 'Illimité' }}</div>
                    </div>
                </dl>
            </div>

            <div class="card">
                <div class="card__header"><h2>Inscriptions</h2></div>
                <div class="two-col-actions">
                    @if ($event->isFull())
                        <span class="badge badge-danger">Complet</span>
                    @elseif ($event->registrationsCurrentlyOpen())
                        <span class="badge badge-success">Ouvertes</span>
                    @else
                        <span class="badge badge-neutral">Fermées</span>
                    @endif

                @if( env('APP_URL') == 'http://localhost:8000')
                    <form method="POST" action="{{ route('admin.evenements.toggle', $event) }}" class="inline">
                @else
                    <form method="POST" action="{{ 'https' . substr(route('admin.evenements.toggle', $event),4) }}" class="inline">
                @endif

                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">
                            {{ $event->registration_open ? 'Fermer' : 'Ouvrir' }}
                        </button>
                    </form>
                </div>
            </div>

            @if ($event->timeSlots->isNotEmpty())
                <div class="card">
                    <div class="card__header"><h2>Tranches horaires</h2></div>
                    <ul class="list-clean">
                        @foreach ($event->timeSlots as $slot)
                            @php $slotRegistrations = $event->activeRegistrations->filter(fn ($registration) => $registration->timeSlots->contains('id', $slot->id)); @endphp
                            <li>
                                <div style="display:flex; align-items:center; justify-content:space-between; gap:0.75rem;">
                                    <span>{{ $slot->display_label }}</span>
                                    <span class="badge badge-neutral">{{ $slot->active_registrations_count }} inscrit(s)</span>
                                </div>
                                @if ($slotRegistrations->isNotEmpty())
                                    <div class="cell-muted" style="font-size:0.82rem; margin-top:0.35rem;">
                                        {{ $slotRegistrations->map(fn ($registration) => $registration->user->full_name)->sort()->implode(', ') }}
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="card">
                <div class="card__header"><h2>Mails automatiques</h2></div>
                @if ($mailTemplateStatuses->isEmpty())
                    <p class="hint" style="margin:0;">Aucune automatisation "évènement approche" active. <a href="{{ route('admin.mails.index') }}">Gérer les mails</a></p>
                @else
                    <ul class="list-clean">
                        @foreach ($mailTemplateStatuses as $status)
                            <li style="display:flex; align-items:center; justify-content:space-between; gap:0.75rem;">
                                <div>
                                    <div class="cell-primary" style="font-size: 0.86rem;">{{ $status['automation']->name }}</div>
                                    <div class="cell-muted" style="font-size: 0.78rem;">{{ $status['send_at']?->translatedFormat('d M Y H:i') ?? '—' }}</div>
                                </div>
                                @if ($status['sent'])
                                    <span class="badge badge-success">Envoyé</span>
                                @else
                                    <span class="badge badge-neutral">Prévu</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
@endsection

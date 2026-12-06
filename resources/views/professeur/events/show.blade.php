@extends('layouts.app')

@section('title', $event->name)

@section('content')
    @include('partials.breadcrumb', ['items' => [
        ['label' => 'Mes évènements', 'url' => route('professeur.events.index')],
        ['label' => $event->name],
    ]])

    <div class="page-header">
        <div>
            <h1>{{ $event->name }}</h1>
            <p class="subtitle" style="display:flex; align-items:center; gap:0.4rem; flex-wrap:wrap;">
                @include('partials.event-domain-badges', ['event' => $event])
                <span>&middot; {{ $event->event_date->translatedFormat('d M Y H:i') }}</span>
            </p>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card__header"><h2>Détails</h2></div>

            <p><strong>Adresse</strong><br>{{ $event->address }}</p>

            @if ($event->description)
                <p><strong>Description</strong><br>{{ $event->description }}</p>
            @endif

            @if ($event->practical_info)
                <p><strong>Infos pratiques</strong><br>{{ $event->practical_info }}</p>
            @endif

            <p><strong>Date limite d'inscription</strong><br>{{ $event->registration_deadline?->translatedFormat('d M Y H:i') ?? 'Aucune' }}</p>

            @if ($event->max_registrations !== null)
                @php $remaining = $event->remainingRegistrations(); @endphp
                <p><strong>Places</strong><br>{{ $remaining > 0 ? $remaining.' '.($remaining > 1 ? 'places restantes' : 'place restante').' sur '.$event->max_registrations : 'Complet ('.$event->max_registrations.' '.($event->max_registrations > 1 ? 'inscrits' : 'inscrit').')' }}</p>
            @endif
        </div>

        <div class="card">
            <div class="card__header"><h2>Inscription</h2></div>

            @error('registration')
                <div class="alert alert-error">
                    @include('partials.icon', ['name' => 'alert-triangle'])
                    <span>{{ $message }}</span>
                </div>
            @enderror

            @if ($isRegistered)
                <div class="alert alert-success">
                    @include('partials.icon', ['name' => 'check-circle'])
                    <span>Vous êtes inscrit(e) à cet évènement.</span>
                </div>
                @if ($registration->timeSlots->isNotEmpty())
                    <p class="hint muted" style="margin-bottom:0;">{{ $registration->timeSlots->count() > 1 ? 'Créneaux choisis' : 'Créneau choisi' }} :</p>
                    <div class="slot-chips">
                        @foreach ($registration->timeSlots as $slot)
                            <span class="slot-chip">{{ $slot->display_label }}</span>
                        @endforeach
                    </div>
                @endif
                <p class="hint muted">Cette inscription compte pour <strong>{{ $registration->countedEvents() }} {{ $registration->countedEvents() > 1 ? 'évènements' : 'évènement' }}</strong> dans votre charge.</p>
                @if ($registration->stand)
                    <p class="hint muted">Stand : <strong>{{ $registration->stand->name }}</strong></p>
                @endif
                <p class="hint muted">Seul un administrateur peut annuler votre inscription ou retirer un créneau.</p>
            @endif

            {{--
                Formulaire d'inscription : premiere inscription, ou ajout de
                creneaux a une inscription existante (tant qu'il en reste).
                Deux boutons d'envoi : les creneaux coches, ou "toute la
                journee" (full_day=1 : tous les creneaux restants). Pas de
                data-confirm ici : la modale de confirmation renvoie le
                formulaire sans le bouton clique, ce qui perdrait full_day.
                Evenement complet : plus de premiere inscription, mais un
                professeur deja inscrit garde sa place et peut ajouter des
                creneaux (voir RegistrationService::ensureEventHasRoom()).
            --}}
            @php
                $isOpen = $event->registrationsCurrentlyOpen();
                $isFullForMe = ! $isRegistered && $event->isFull();
            @endphp
            @if ($isOpen && ! $isFullForMe && (! $isRegistered || $availableSlots->isNotEmpty()))
                @if (! $isRegistered)
                    <p class="hint muted" style="margin-top:0;">Les inscriptions sont ouvertes pour cet évènement.</p>
                @endif

            @if( env('APP_URL') == 'http://localhost:8000')
                <form method="POST" action="{{ route('professeur.registrations.store', $event) }}">
            @else
                <form method="POST" action="{{ 'https' . substr(route('professeur.registrations.store', $event),4) }}">
            @endif

                    @csrf

                    @if ($event->hasTimeSlots())
                        <div class="field">
                            <label>{{ $isRegistered ? 'Ajouter des créneaux' : 'Créneaux horaires' }}</label>
                            <p class="hint" style="margin-top:0;">Choisissez un ou plusieurs créneaux : chaque créneau compte pour 1 évènement dans votre charge.</p>
                            <div class="checklist">
                                @foreach ($availableSlots as $slot)
                                    <label class="checklist__item">
                                        <input type="checkbox" name="time_slot_ids[]" value="{{ $slot->id }}" @checked(in_array($slot->id, (array) old('time_slot_ids', [])))>
                                        <span>{{ $slot->display_label }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('time_slot_ids')<p class="error">{{ $message }}</p>@enderror
                        </div>
                    @endif

                    @if (! $isRegistered && $eligibleStands->isNotEmpty())
                        <div class="field">
                            <label for="event_stand_id">Stand (facultatif)</label>
                            <select id="event_stand_id" name="event_stand_id">
                                <option value="">Aucun</option>
                                @foreach ($eligibleStands as $stand)
                                    <option value="{{ $stand->id }}" @selected((string) old('event_stand_id') === (string) $stand->id) @disabled($stand->isFull())>
                                        {{ $stand->name }}@if ($stand->isFull()) (complet) @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('event_stand_id')<p class="error">{{ $message }}</p>@enderror
                        </div>
                    @endif

                    <div class="btn-stack">
                        @if ($event->hasTimeSlots())
                            <button type="submit" class="btn btn-block">{{ $isRegistered ? 'Ajouter les créneaux cochés' : "S'inscrire aux créneaux cochés" }}</button>
                            @if ($availableSlots->count() > 1)
                                <button type="submit" name="full_day" value="1" class="btn btn-secondary btn-block">
                                    {{ $isRegistered ? "M'inscrire à toute la journée" : "S'inscrire à toute la journée" }}
                                    ({{ $isRegistered ? '+' : '' }}{{ $availableSlots->count() }} créneaux)
                                </button>
                            @endif
                        @else
                            <button type="submit" class="btn btn-block">S'inscrire à cet évènement</button>
                        @endif
                    </div>
                </form>
            @elseif (! $isRegistered)
                <div class="alert alert-neutral">
                    @include('partials.icon', ['name' => 'x'])
                    <span>{{ $isOpen && $isFullForMe ? "Cet évènement est complet : il n'est plus possible de s'y inscrire." : 'Les inscriptions sont fermées pour cet évènement.' }}</span>
                </div>
            @endif
        </div>

        @if ($isRegistered && $event->isPast())
            <div class="card">
                <div class="card__header"><h2>Fréquentation constatée</h2></div>
                <p class="hint muted" style="margin-top:0;">Facultatif : indiquez le nombre de personnes rencontrées lors de cet évènement. Ces chiffres alimentent la page de statistiques.</p>

            @if( env('APP_URL') == 'http://localhost:8000')
                <form method="POST" action="{{ route('professeur.registrations.attendance', $registration) }}">
            @else
                <form method="POST" action="{{ 'https' . substr(route('professeur.registrations.attendance', $registration),4) }}">
           @endif

                    @csrf
                    @method('PUT')
                    <div class="field">
                        <label for="attendance_count">Nombre de personnes</label>
                        <input type="number" min="0" max="100000" step="1" id="attendance_count" name="attendance_count" value="{{ old('attendance_count', $registration->attendance_count) }}">
                        @error('attendance_count')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field">
                        <label for="attendance_notes">Remarques (facultatif)</label>
                        <textarea id="attendance_notes" name="attendance_notes" maxlength="2000">{{ old('attendance_notes', $registration->attendance_notes) }}</textarea>
                        @error('attendance_notes')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="btn btn-secondary btn-block">Enregistrer</button>
                </form>
            </div>
        @endif
    </div>
@endsection

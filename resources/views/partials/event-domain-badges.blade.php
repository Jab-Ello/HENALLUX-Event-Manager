{{--
    Affiche les domaines/sections cibles par un evenement sous forme de badges,
    ou "Tous domaines" si aucun n'est taggue (evenement ouvert a tous - voir
    Event::isEligible()). Attend $event avec domains/sections charges.
--}}
@if ($event->domains->isEmpty() && $event->sections->isEmpty())
    <span class="badge badge-neutral">Tous domaines</span>
@else
    @foreach ($event->domains as $domain)
        <span class="badge badge-accent">{{ $domain->name }}</span>
    @endforeach
    @foreach ($event->sections as $section)
        <span class="badge badge-accent">{{ $section->name }}</span>
    @endforeach
@endif

@php
    $checked = collect(old('professeur_ids', $assignedIds))->map(fn ($id) => (int) $id)->all();
@endphp

<div class="field">
    <label>Professeurs rattachés à ce domaine</label>
    <p class="hint" style="margin-top: -0.1rem; margin-bottom: 0.5rem;">Cocher un professeur venant d'un autre domaine l'y déplace. Décocher un professeur le laisse sans domaine.</p>

    @if ($professeurs->isEmpty())
        <div class="checklist"><p class="checklist-empty">Aucun compte professeur pour le moment.</p></div>
    @else
        <div class="checklist">
            @foreach ($professeurs as $professeur)
                <label class="checklist__item">
                    <input type="checkbox" name="professeur_ids[]" value="{{ $professeur->id }}" @checked(in_array($professeur->id, $checked, true))>
                    <span>{{ $professeur->full_name }}</span>
                    <span class="cell-muted" style="margin-left:auto;">{{ $professeur->domain?->name ?? 'Sans domaine' }}</span>
                </label>
            @endforeach
        </div>
    @endif
</div>

@php
    $section = $section ?? null;
@endphp

<div class="field">
    <label for="domain_id">Domaine</label>
    <select id="domain_id" name="domain_id" required>
        <option value="">Choisir</option>
        @foreach ($domains as $domain)
            <option value="{{ $domain->id }}" @selected((string) old('domain_id', $section?->domain_id) === (string) $domain->id)>{{ $domain->name }}</option>
        @endforeach
    </select>
    @error('domain_id')<p class="error">{{ $message }}</p>@enderror
</div>

<div class="field">
    <label for="name">Nom de la section</label>
    <input type="text" id="name" name="name" value="{{ old('name', $section?->name) }}" required autofocus placeholder="ex: Robotique">
    @error('name')<p class="error">{{ $message }}</p>@enderror
</div>

@php
    $isActive = $sort === $column;
    $nextDirection = $isActive && $direction === 'asc' ? 'desc' : 'asc';
@endphp
<th>
    <a href="{{ request()->fullUrlWithQuery(['tri' => $column, 'direction' => $nextDirection]) }}" class="th-sort {{ $isActive ? 'th-sort--active' : '' }}">
        {{ $label }}
        @include('partials.icon', ['name' => $isActive ? ($direction === 'asc' ? 'arrow-up' : 'arrow-down') : 'swap-vertical'])
    </a>
</th>

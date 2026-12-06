@php
    $items = $items ?? [];
    $last = count($items) - 1;
@endphp
<div class="breadcrumb">
    @foreach ($items as $i => $item)
        @if ($i === $last || empty($item['url']))
            <span>{{ $item['label'] }}</span>
        @else
            <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
            <span>/</span>
        @endif
    @endforeach
</div>

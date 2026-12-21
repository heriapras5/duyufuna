@props([
    'color' => 'gray',
])

@php
    $colors = [
        'gold' => 'admin-badge-gold',
        'ink' => 'admin-badge-ink',
        'gray' => 'admin-badge-gray',
        'green' => 'admin-badge-green',
        'red' => 'admin-badge-red',
        'amber' => 'admin-badge-amber',
        'blue' => 'admin-badge-ink',
    ];
    $color = $colors[$color] ?? $colors['gray'];
@endphp

<span {{ $attributes->merge(['class' => 'admin-badge ' . $color]) }}>
    {{ $slot }}
</span>

@props([
    'padding' => 'md', // sm|md|lg
    'hoverable' => false,
])

@php
    $classes = 'ds-card';
    if ($padding !== 'md') {
        $classes .= " ds-card--{$padding}";
    }
    if ($hoverable) {
        $classes .= ' ds-card--hoverable';
    }
@endphp

<div {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</div>

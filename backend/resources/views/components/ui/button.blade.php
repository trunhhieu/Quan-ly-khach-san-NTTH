@props([
    'variant' => 'primary', // primary|secondary|outline|ghost|danger|link
    'size' => 'md',         // sm|md|lg
    'type' => 'button',
    'href' => null,
    'loading' => false,
    'disabled' => false,
])

@php
    $classes = "ds-btn ds-btn--{$variant} ds-btn--{$size}";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes, 'aria-disabled' => $disabled ? 'true' : null]) }}>
        @if ($loading)<span class="ds-spinner" aria-hidden="true"></span>@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $disabled || $loading ? 'disabled' : '' }} {{ $attributes->merge(['class' => $classes]) }}>
        @if ($loading)<span class="ds-spinner" aria-hidden="true"></span>@endif
        {{ $slot }}
    </button>
@endif

@props([
    'variant' => 'neutral', // success|warning|danger|info|gold|neutral
])

<span {{ $attributes->merge(['class' => "ds-badge ds-badge--{$variant}"]) }}>
    {{ $slot }}
</span>

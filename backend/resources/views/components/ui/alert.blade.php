@props([
    'variant' => 'info', // success|warning|error|info
    'title' => null,
])

<div {{ $attributes->merge(['class' => "ds-alert ds-alert--{$variant}", 'role' => $variant === 'error' ? 'alert' : 'status']) }}>
    <div>
        @if ($title)<strong>{{ $title }}</strong>@endif
        {{ $slot }}
    </div>
</div>

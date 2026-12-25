@props([
    'title' => 'Chưa có dữ liệu',
    'description' => null,
    'actionLabel' => null,
    'actionUrl' => null,
])

<div {{ $attributes->merge(['class' => 'ds-empty']) }}>
    <h3>{{ $title }}</h3>
    @if ($description)<p>{{ $description }}</p>@endif
    @if ($actionLabel && $actionUrl)
        <x-ui.button variant="primary" :href="$actionUrl">{{ $actionLabel }}</x-ui.button>
    @endif
    {{ $slot }}
</div>

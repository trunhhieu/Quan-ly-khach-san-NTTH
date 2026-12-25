@props([
    'price' => 0,
    'originalPrice' => null,
    'discount' => 0,
    'suffix' => '/ đêm',
])

<div {{ $attributes->merge(['class' => 'ds-price']) }}>
    @if ($originalPrice && (float) $originalPrice > (float) $price)
        <span class="ds-price__original">{{ number_format((float) $originalPrice, 0, ',', '.') }} ₫</span>
    @endif
    <strong class="ds-price__current">{{ number_format((float) $price, 0, ',', '.') }} ₫</strong>
    @if ($suffix)
        <span class="ds-price__suffix">{{ $suffix }}</span>
    @endif
    @if ((int) $discount > 0)
        <x-ui.badge variant="gold">Giảm {{ (int) $discount }}%</x-ui.badge>
    @endif
</div>

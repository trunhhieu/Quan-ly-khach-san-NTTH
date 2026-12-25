@props([
    'name' => '',
    'id' => null,
    'type' => 'text',
    'label' => null,
    'value' => '',
    'placeholder' => '',
    'helper' => null,
    'error' => null,
    'required' => false,
    'disabled' => false,
])

@php
    $fieldId = $id ?: ($name ? 'ds-' . str_replace(['[', ']'], '-', $name) : 'ds-input-' . uniqid());
    $hasError = !empty($error);
@endphp

<div class="ds-field">
    @if ($label)
        <label class="ds-label" for="{{ $fieldId }}">
            {{ $label }}@if ($required)<span class="ds-label-req" aria-hidden="true">*</span>@endif
        </label>
    @endif

    <input
        id="{{ $fieldId }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        @if ($required) required @endif
        @if ($disabled) disabled @endif
        {{ $attributes->merge(['class' => 'ds-input' . ($hasError ? ' is-error' : ''), 'aria-invalid' => $hasError ? 'true' : null]) }}
    >

    @if ($hasError)
        <span class="ds-error" role="alert">{{ $error }}</span>
    @elseif ($helper)
        <span class="ds-helper">{{ $helper }}</span>
    @endif
</div>

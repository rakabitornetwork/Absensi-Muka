@props(['name', 'label', 'value' => null, 'type' => 'text'])

<div>
    <label for="{{ $name }}" class="label">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'file') value="{{ old($name, $value) }}" @endif
        {{ $attributes->class('input') }}>
</div>

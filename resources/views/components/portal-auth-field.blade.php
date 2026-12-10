@props(['name', 'label', 'type' => 'text', 'value' => null])

<div class="portal-field">
    <label for="{{ $name }}">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" required
           @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
           {{ $attributes }}>
    @error($name)
        <p id="{{ $name }}-error" class="portal-field-error" role="alert">{{ $message }}</p>
    @enderror
</div>

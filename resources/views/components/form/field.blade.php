@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'step' => null, 'col' => 'col-md-6'])

<div class="{{ $col }}">
    <label for="{{ $name }}" class="form-label">{{ $label }}@if ($required) <span class="text-warning">*</span>@endif</label>
    <input type="{{ $type }}" id="{{ $name }}" name="{{ $name }}"
           @if ($type !== 'file') value="{{ old($name, $value) }}" @endif
           @if ($step) step="{{ $step }}" @endif
           @required($required)
           {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

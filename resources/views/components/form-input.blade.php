@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null])
<div class="fl-field">
    <label for="{{ $name }}">{{ $label }} @if($required)<span class="fl-required" aria-hidden="true">*</span>@else<span class="fl-optional">Optional</span>@endif</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : old($name, $value) }}"
        @required($required) aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
        @if($hint || $errors->has($name)) aria-describedby="{{ $hint ? $name.'-hint ' : '' }}{{ $errors->has($name) ? $name.'-error' : '' }}" @endif
        {{ $attributes }}>
    @if($hint)<p class="fl-field-hint" id="{{ $name }}-hint">{{ $hint }}</p>@endif
    @error($name)<p class="fl-field-error" id="{{ $name }}-error">{{ $message }}</p>@enderror
</div>

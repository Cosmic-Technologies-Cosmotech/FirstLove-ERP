@props(['name', 'label', 'required' => false, 'hint' => null])
<div class="fl-field">
    <label for="{{ $name }}">{{ $label }} @if($required)<span class="fl-required" aria-hidden="true">*</span>@else<span class="fl-optional">Optional</span>@endif</label>
    {{ $slot }}
    @if($hint)<p class="fl-field-hint" id="{{ $name }}-hint">{{ $hint }}</p>@endif
    @error($name)<p class="fl-field-error" id="{{ $name }}-error">{{ $message }}</p>@enderror
</div>

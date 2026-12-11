@props(['name', 'label', 'description', 'value' => false])
<label class="fl-toggle" for="{{ $name }}">
    <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span>
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" id="{{ $name }}" name="{{ $name }}" value="1" @checked(old($name, $value))>
</label>

@props(['role'])
@php($label = ['bacenta' => 'Bacenta leader', 'sonta' => 'Sonta leader', 'shepherd' => 'Church shepherd'][$role] ?? null)
@if($label)
<span class="member-leader-badge role-{{ $role }}" tabindex="0" aria-label="{{ $label }}" data-role-label="{{ $label }}">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@if($role === 'bacenta')<path d="M10 3h4v5h5v4h-5v9h-4v-9H5V8h5Z"/>
@elseif($role === 'sonta')<rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10v2a7 7 0 0 0 14 0v-2M12 19v3M8 22h8"/>
@else<circle cx="9" cy="5" r="2.5"/><path d="M5 21l1-10a3 3 0 0 1 6 0l2 10ZM6 13l-3 4m9-4 5-2M18 21V5a2.5 2.5 0 1 1 3-2.5"/>
@endif
</svg><span class="role-tooltip">{{ $label }}</span></span>
@endif

@props(['role'])
@php($label = ['bacenta' => 'Bacenta leader', 'sonta' => 'Sonta leader', 'shepherd' => 'Church shepherd'][$role] ?? null)
@if($label)
<span class="member-leader-badge role-{{ $role }}" tabindex="0" aria-label="{{ $label }}" data-role-label="{{ $label }}">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@if($role === 'bacenta')<path d="M10.5 3h3v5.5H19v3h-5.5V21h-3v-9.5H5v-3h5.5Z" fill="currentColor" stroke="none"/>
@elseif($role === 'sonta')<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M6 11v1a6 6 0 0 0 12 0v-1M12 18v3M9 21h6"/>
@else<circle cx="8" cy="5.5" r="2.5" fill="currentColor" stroke="none"/><path d="M4.5 20.5 6 12a2 2 0 0 1 4 0l1.5 8.5Z" fill="currentColor" stroke="none"/><path d="m10 12 4 2 3-2M17 21V5a2.5 2.5 0 0 1 5 0c0 1.4-1 2.5-2.3 2.5"/>
@endif
</svg><span class="role-tooltip">{{ $label }}</span></span>
@endif

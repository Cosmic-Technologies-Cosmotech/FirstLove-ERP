@props(['member'])
@if($member->bacenta?->bacenta_leader_id && (int) $member->bacenta->bacenta_leader_id === (int) $member->id)
    <span class="member-leader-badge" title="Bacenta leader" aria-label="Bacenta leader"><x-dashboard-icon name="crown"/><span>Leader</span></span>
@endif

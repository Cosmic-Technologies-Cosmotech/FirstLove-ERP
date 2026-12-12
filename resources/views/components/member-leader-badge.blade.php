@props(['member'])
@if($member->bacenta?->bacenta_leader_id && (int) $member->bacenta->bacenta_leader_id === (int) $member->id)
<x-leadership-badge role="bacenta"/>
@endif
@if($member->is_shepherd)<x-leadership-badge role="shepherd"/>@endif

@if($member->fellowship?->leader_id && (int) $member->fellowship->leader_id === (int) $member->id)<x-leadership-badge role="sonta"/>@endif

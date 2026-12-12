@extends('layouts.app')
@section('modern', 'true')
@section('title', 'Members present')
@section('content')
<a class="fl-back-link at-back" href="{{ route('attendance.index', ['service_id' => $serviceFilter, 'service_date' => $serviceDate]) }}">← Back to attendance results</a>
<div class="fl-page-heading"><div><p class="db-eyebrow"><span></span> BEHIND EVERY NUMBER, A PERSON.</p><h1>The family who gathered.</h1><p>{{ $selectedBacenta ? $selectedBacenta->bacenta_name : 'All Bacentas' }} · {{ $allServices ? 'All services' : ($selectedService?->name ?? 'No service configured') }} · {{ \Carbon\Carbon::parse($serviceDate)->format('d M Y') }}</p></div></div>
@include('admin.attendance.filters', ['attendanceFilterRoute' => 'attendance.present-members'])
<section class="at-register" aria-labelledby="attendees-heading">
    <div class="at-register-heading"><div><p class="db-eyebrow">PEOPLE AT THE HEART</p><h2 id="attendees-heading">Members present <span class="at-count-pill">{{ number_format($members->total()) }}</span></h2><p>Unique members identified in the submitted attendance lists.</p></div>@if($selectedBacenta)<a class="db-text-link" href="{{ route('attendance.present-members', ['service_id' => $serviceFilter, 'service_date' => $serviceDate]) }}">All Bacentas <x-dashboard-icon name="arrow"/></a>@endif</div>
    @if($reportedTotal !== null && $reportedTotal !== $members->total())<div class="at-roster-note">The reported attendance count is {{ number_format($reportedTotal) }}. The list contains {{ number_format($members->total()) }} identifiable members; reports can contain counts without member names, and a person may appear in more than one report.</div>@endif
    @if($members->isNotEmpty())
        <div class="at-attendees"><table class="fl-member-table"><thead><tr><th scope="col">Member</th><th scope="col">Phone</th><th scope="col" class="fl-register-group">Current Bacenta</th><th scope="col"><span class="db-sr-only">Profile</span></th></tr></thead><tbody>@foreach($members as $member)<tr><td><a class="db-person" href="{{ route('member.details', $member->id) }}"><span class="db-avatar db-avatar-{{ $loop->index % 3 }}"><x-member-photo :member="$member"/></span><span><strong>{{ $member->first_name }} {{ $member->last_name }} <x-member-leader-badge :member="$member"/></strong><small>{{ $member->fellowship?->name ?? 'No Sonta assigned' }}</small><small class="fl-register-mobile-group">{{ $member->bacenta?->bacenta_name ?? 'Unassigned' }}</small></span></a></td><td class="fl-register-phone">{{ $member->phone }}</td><td class="fl-register-group"><span class="db-group-badge">{{ $member->bacenta?->bacenta_name ?? 'Unassigned' }}</span></td><td><a class="fl-profile-link" href="{{ route('member.details', $member->id) }}" aria-label="View {{ $member->first_name }} {{ $member->last_name }}"><x-dashboard-icon name="arrow"/></a></td></tr>@endforeach</tbody></table></div>
    @else
        <div class="at-empty-roster"><span class="fl-card-icon"><x-dashboard-icon name="members"/></span><h3>{{ $reportedTotal !== null && $reportedTotal > 0 ? 'A count, without a member list.' : 'No members listed for this selection.' }}</h3><p>{{ $reportedTotal !== null && $reportedTotal > 0 ? 'These reports include attendance counts but no matching member records.' : 'Choose another date or service, or wait for a Bacenta to submit its report.' }}</p></div>
    @endif
    <div class="fl-pagination at-pagination">{{ $members->links() }}</div>
</section>
@endsection

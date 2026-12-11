@extends('layouts.app')
@section('modern', 'true')
@section('title', 'Attendance')
@section('content')
<div class="fl-page-heading"><div><p class="db-eyebrow"><span></span> EVERY GATHERING. EVERY PERSON.</p><h1>See the family come together.</h1><p>Attendance across every Bacenta, brought into one clear picture.</p></div><a class="db-button db-button-secondary" href="{{ route('attendance.record') }}"><x-dashboard-icon name="plus"/>Record headcount</a></div>
@if($services->isEmpty())
    <div class="fl-notice fl-notice-info"><div><strong>Start with a service.</strong><p><a href="{{ route('service.index') }}">Create a service</a> and choose the Sunday default to bring your attendance reports together.</p></div></div>
@elseif(!$sundayService)
    <div class="fl-notice fl-notice-info"><div><strong>No Sunday default is set.</strong><p>Showing {{ $allServices ? 'all services' : $selectedService->name }}. <a href="{{ route('service.index') }}">Choose a Sunday default</a> to open that service automatically.</p></div></div>
@endif
@include('admin.attendance.filters', ['attendanceFilterRoute' => 'attendance.index'])
<div class="at-service-banner"><div><span class="at-service-icon"><x-dashboard-icon name="calendar"/></span><div><p>{{ $allServices ? 'ALL SERVICES' : ($selectedService?->sunday_service ? 'SUNDAY SERVICE' : 'SERVICE REPORT') }}</p><h2>{{ $allServices ? 'All services' : ($selectedService?->name ?? 'No service configured') }}</h2><span>{{ \Carbon\Carbon::parse($serviceDate)->format('l, d F Y') }}</span></div></div><span class="at-date-status">{{ $recentDates->first() === $serviceDate ? 'Latest recorded date' : ($recentDates->isEmpty() ? 'Awaiting first reports' : 'Viewing selected date') }}</span></div>
<section class="at-metrics" aria-label="Attendance totals">
    <div class="at-metric at-metric-featured"><div><p>Membership attendance</p><x-dashboard-icon name="members"/></div><strong>{{ $membershipTotal !== null ? number_format($membershipTotal) : '—' }}</strong><span>{{ $reportedCount }} {{ $reportedCount === 1 ? 'Bacenta has' : 'Bacentas have' }} submitted reports</span></div>
    <div class="at-metric"><div><p>Usher headcount</p><x-dashboard-icon name="groups"/></div><strong>{{ $headcountTotal !== null ? number_format($headcountTotal) : '—' }}</strong><span>{{ $headcountTotal !== null ? 'Recorded by the ushering team' : 'No headcount recorded for this date' }}</span></div>
    <div class="at-metric"><div><p>Busing attendance</p><x-dashboard-icon name="bus"/></div><strong>{{ $busingTotal !== null ? number_format($busingTotal) : '—' }}</strong><span>{{ $busingTotal !== null ? 'Reported across all Bacentas' : 'No busing report for this date' }}</span></div>
    <div class="at-metric"><div><p>Active Bacentas reporting</p><x-dashboard-icon name="check"/></div><strong>{{ $reportedActiveCount }}<small> / {{ $activeCount }}</small></strong><span>{{ $pendingCount }} {{ $pendingCount === 1 ? 'active Bacenta still to report' : 'active Bacentas still to report' }}</span></div>
</section>
<p class="at-count-note">These are separate attendance measures, not a combined total. <strong>—</strong> means not recorded; <strong>0</strong> is a submitted zero count.@if($allServices) Totals include reports from every service on this date.@endif</p>
<div class="at-content-grid">
    <section class="at-register" aria-labelledby="bacenta-results-heading">
        <div class="at-register-heading"><div><p class="db-eyebrow">THE WHOLE CHURCH, TOGETHER</p><h2 id="bacenta-results-heading">Every Bacenta.</h2><p>{{ $rows->count() }} groups · active and inactive</p></div>@if($membershipTotal !== null)<a class="db-text-link" href="{{ route('attendance.present-members', ['service_id' => $serviceFilter, 'service_date' => $serviceDate]) }}">Members present <x-dashboard-icon name="arrow"/></a>@endif</div>
        @if($rows->isNotEmpty())
            <table class="at-table"><thead><tr><th scope="col">Bacenta</th><th scope="col">Members</th><th scope="col">Busing</th><th scope="col">Membership report</th><th scope="col"><span class="db-sr-only">Details</span></th></tr></thead><tbody>
            @foreach($rows as $row)
                <tr><td class="at-group-cell"><div class="at-group"><span class="at-group-avatar"><x-dashboard-icon name="groups"/></span><div><a href="{{ route('bacenta.member', $row['group']->id) }}">{{ $row['group']->bacenta_name }}</a><small>{{ $row['group']->leader ? $row['group']->leader->first_name.' '.$row['group']->leader->last_name : 'Leader not assigned' }}@if(!$row['group']->is_active)<span class="at-inactive">Inactive</span>@endif</small></div></div></td><td data-label="Members" class="at-number">{{ $row['membership'] !== null ? number_format($row['membership']) : '—' }}</td><td data-label="Busing" class="at-number">{{ $row['busing'] !== null ? number_format($row['busing']) : '—' }}</td><td data-label="Report"><span class="at-report-status {{ $row['reported'] ? 'is-reported' : '' }}">{{ $row['reported'] ? 'Received' : 'Not submitted' }}</span></td><td class="at-row-action">@if($row['reported'])<a href="{{ route('attendance.present-members', ['service_id' => $serviceFilter, 'service_date' => $serviceDate, 'bacenta_id' => $row['group']->id]) }}" aria-label="View attendees from {{ $row['group']->bacenta_name }}"><span>View attendees</span><x-dashboard-icon name="arrow"/></a>@else<span class="at-no-action" aria-hidden="true">—</span>@endif</td></tr>
            @endforeach
            </tbody></table>
        @else
            <div class="fl-empty"><span class="fl-card-icon"><x-dashboard-icon name="groups"/></span><h3>Make space for your first Bacenta.</h3><p>Bacentas and their attendance reports will appear here.</p><a class="db-button db-button-primary" href="{{ route('bacenta.index') }}">Add a Bacenta</a></div>
        @endif
    </section>
    <aside class="at-sidebar">
        <section class="at-progress-card"><p class="db-eyebrow">A COMPLETE PICTURE</p><h2>Every report counts.</h2><div class="at-progress-value"><strong>{{ $reportingPercent }}%</strong><span>of active Bacentas<br>have reported</span></div><progress value="{{ $reportedActiveCount }}" max="{{ max(1, $activeCount) }}" aria-label="{{ $reportedActiveCount }} of {{ $activeCount }} active Bacentas have submitted membership reports"></progress><p>{{ $activeCount === 0 ? 'There are no active Bacentas yet.' : ($pendingCount ? 'Follow up with the groups marked “Not submitted” to complete this picture.' : 'Every currently active Bacenta has submitted a membership report.') }}</p><small>Based on current active status.@if($allServices) A group is counted once if it reported for any service on this date.@endif</small></section>
        <section class="at-history"><div><p class="db-eyebrow">LOOK BACK</p><h2>Recent service dates</h2></div><p>{{ $allServices ? 'Across all services' : ($selectedService?->name ?? 'Your service history') }}</p>@forelse($recentDates as $date)<a class="{{ $date === $serviceDate ? 'is-selected' : '' }}" href="{{ route('attendance.index', ['service_id' => $serviceFilter, 'service_date' => $date]) }}" @if($date === $serviceDate) aria-current="date" @endif><span>{{ \Carbon\Carbon::parse($date)->format('d M Y') }}<small>{{ \Carbon\Carbon::parse($date)->format('l') }}</small></span><x-dashboard-icon name="arrow"/></a>@empty<div class="at-history-empty">Dates will appear as membership, headcount, or busing reports are recorded.</div>@endforelse</section>
    </aside>
</div>
@endsection

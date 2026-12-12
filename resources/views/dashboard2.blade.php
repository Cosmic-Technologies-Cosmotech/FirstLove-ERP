@extends('layouts.dashboard')

@section('content')
<div class="db-page-heading">
    <div>
        <p class="db-eyebrow"><span></span> {{ $isAdmin ? 'CHURCH OVERVIEW' : 'BACENTA OVERVIEW' }}</p>
        <h1>{{ $isAdmin ? 'Your church, at a glance.' : 'Your Bacenta, at a glance.' }}</h1>
        <p>A little care goes a long way. Here is how your family is growing.</p>
    </div>
    <span class="db-today"><x-dashboard-icon name="calendar"/>{{ $today->format('l, d M Y') }}</span>
</div>

<div class="db-toolbar">
    <div class="db-context"><span class="db-context-dot"></span> {{ $isAdmin ? 'Church-wide overview' : 'Your Bacenta only' }}<span class="db-context-divider">/</span> <strong>{{ $newThisMonth }}</strong> registered this month</div>
    <div class="db-actions">
        <a class="db-button db-button-secondary" href="{{ route($isAdmin ? 'attendance.record' : 'membership.index') }}"><x-dashboard-icon name="chart"/>Record attendance</a>
        <a class="db-button db-button-primary" href="{{ route($isAdmin ? 'member.create' : 'members.create') }}"><x-dashboard-icon name="plus"/>Add member</a>
    </div>
</div>

<section class="db-metrics" aria-label="Membership and attendance statistics">
    <a class="db-metric db-metric-featured" href="{{ route($isAdmin ? 'member.index' : 'members.index') }}">
        <div class="db-metric-label">Total members <span class="db-metric-icon"><x-dashboard-icon name="members"/></span></div>
        <strong class="db-metric-value">{{ number_format($totalMembers) }}</strong>
        <div class="db-metric-foot"><span class="db-stat-badge">+{{ number_format($newThisMonth) }}</span> registered in {{ $today->format('F') }} <span class="db-metric-arrow">↗</span></div>
    </a>
    @if($isAdmin)
    <a class="db-metric" href="{{ route($isAdmin ? 'bacenta.index' : 'members.index') }}">
        <div class="db-metric-label">{{ $isAdmin ? 'Active Bacentas' : 'Your active Bacenta' }} <span class="db-metric-icon db-icon-sage"><x-dashboard-icon name="groups"/></span></div>
        <strong class="db-metric-value">{{ number_format($activeGroups) }}</strong>
        <div class="db-metric-foot">{{ number_format($totalGroups) }} {{ $isAdmin ? 'groups across our church' : 'group in your account' }} <span class="db-metric-arrow">↗</span></div>
    </a>
    @else
    <a class="db-metric" href="{{ route('members.index') }}">
        <div class="db-metric-label">New members this month <span class="db-metric-icon db-icon-sage"><x-dashboard-icon name="members"/></span></div>
        <strong class="db-metric-value">{{ number_format($newThisMonth) }}</strong>
        <div class="db-metric-foot">Registered in {{ $today->format('F') }} <span class="db-metric-arrow">↗</span></div>
    </a>
    @endif
    <a class="db-metric" href="{{ route($isAdmin ? 'ministry.index' : 'members.index') }}">
        <div class="db-metric-label">Active Sontas <span class="db-metric-icon db-icon-sand"><x-dashboard-icon name="heart"/></span></div>
        <strong class="db-metric-value">{{ number_format($activeMinistries) }}</strong>
        <div class="db-metric-foot">{{ number_format($totalMinistries) }} ministries {{ $isAdmin ? 'in total' : 'with your members' }} <span class="db-metric-arrow">↗</span></div>
    </a>
    <div class="db-metric">
        <div class="db-metric-label">Reported attendance <span class="db-metric-icon db-icon-lilac"><x-dashboard-icon name="chart"/></span></div>
        <strong class="db-metric-value">{{ $latestMembership !== null ? number_format($latestMembership) : '—' }}</strong>
        <div class="db-metric-foot">{{ $latestDate ? $latestDate->format('d M Y') : 'Awaiting the first report' }}<span class="db-small-dot"></span> Membership</div>
    </div>
</section>

<section class="bo-panel shepherd-summary">
    <div><p class="db-eyebrow">PEOPLE CARING FOR PEOPLE</p><h2>{{ $isAdmin ? 'Church shepherds' : 'Shepherds in your Bacenta' }}</h2><p>Members recognised for their shepherding role.</p></div>
    <strong>{{ number_format($totalShepherds) }}</strong>
    <a class="db-button db-button-secondary" href="{{ route($isAdmin ? 'shepherds.index' : 'bacenta.shepherds') }}">View shepherds <x-dashboard-icon name="arrow"/></a>
</section>
<div class="db-content-grid">
    <section class="db-panel db-chart-panel" aria-labelledby="attendance-heading">
        <div class="db-panel-heading">
            <div><p class="db-eyebrow">GROWING TOGETHER</p><h2 id="attendance-heading">Attendance overview</h2></div>
            @if ($services->isNotEmpty())
                <form class="db-service-filter" action="{{ route($isAdmin ? 'dashboard' : 'bacenta.dashboard') }}" method="GET">
                    <label class="db-sr-only" for="dashboard-service">Service for attendance statistics</label>
                    <select id="dashboard-service" name="service_id">
                        @foreach ($services as $service)
                            <option value="{{ $service->id }}" @selected($selectedService?->id === $service->id)>{{ $service->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" aria-label="Apply service filter"><x-dashboard-icon name="arrow"/></button>
                </form>
            @endif
        </div>
        <p class="db-panel-description">Reported member counts for the last {{ $history->count() ?: '8' }} recorded service dates.</p>
        @if ($history->isNotEmpty())
            <div class="db-chart-summary"><strong>{{ number_format($averageAttendance) }}</strong><span>average per recorded service</span><span class="db-chart-legend"><i></i> Membership</span></div>
            <div class="db-chart" role="group" aria-label="Membership attendance by service date">
                <div class="db-chart-axis" aria-hidden="true"><span>{{ number_format($chartMax) }}</span><span>{{ number_format($chartMax / 2) }}</span><span>0</span></div>
                <div class="db-chart-plot">
                    <div class="db-chart-grid" aria-hidden="true"><i></i><i></i><i></i></div>
                    <div class="db-chart-bars">
                        @foreach ($history as $point)
                            <a class="db-chart-column {{ $loop->last ? 'is-latest' : '' }}" href="{{ route($isAdmin ? 'attendance.present-members' : 'membership.present-members', ['service_id' => $selectedService->id, 'service_date' => $point['date']]) }}" aria-label="{{ $point['label'] }}: {{ $point['total'] }} reported members. View attendance.">
                                <div class="db-chart-bar-area"><span class="db-chart-bar" style="--bar-height: {{ $point['total'] / $chartMax * 100 }}%"><strong>{{ number_format($point['total']) }}</strong></span></div>
                                <span class="db-chart-date">{{ $point['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
            <p class="db-chart-note">Each bar is a submitted service date. Unreported dates are not shown as zero.</p>
        @else
            <div class="db-empty db-chart-empty"><span class="db-empty-icon"><x-dashboard-icon name="chart"/></span><h3>{{ $selectedService ? 'Your story starts here.' : 'Set up your first service.' }}</h3><p>{{ $selectedService ? 'Attendance trends will appear when membership reports are submitted for this service.' : 'Create a service to start bringing your attendance reports together.' }}</p>
                <a class="db-text-link" href="{{ route($isAdmin ? ($selectedService ? 'attendance.index' : 'service.index') : 'membership.index') }}">{{ $selectedService ? 'Go to attendance' : ($isAdmin ? 'Manage services' : 'Go to attendance') }} <x-dashboard-icon name="arrow"/></a>
            </div>
        @endif
    </section>

    <section class="db-snapshot" aria-labelledby="snapshot-heading">
        <div class="db-panel-heading"><div><p class="db-eyebrow">THE LATEST PICTURE</p><h2 id="snapshot-heading">Service snapshot</h2></div><span class="db-snapshot-icon"><x-dashboard-icon name="calendar"/></span></div>
        <p class="db-snapshot-service">{{ $selectedService?->name ?? 'No service configured' }}</p>
        <p class="db-snapshot-date">{{ $latestDate ? $latestDate->format('l, d F Y') : 'No reports submitted yet' }}</p>
        <dl class="db-snapshot-values">
            <div><dt>Membership attendance</dt><dd>{{ $latestMembership !== null ? number_format($latestMembership) : '—' }}</dd></div>
            @if ($isAdmin)
                <div><dt>Usher headcount</dt><dd>{{ $latestHeadcount !== null ? number_format($latestHeadcount) : '—' }}</dd></div>
            @endif
            <div><dt>Busing attendance</dt><dd>{{ $latestBusing !== null ? number_format($latestBusing) : '—' }}</dd></div>
        </dl>
        @if($isAdmin)
        <div class="db-reporting">
            <div><span>Bacenta reports received</span><strong>{{ $reportedGroups }} / {{ $activeGroups }}</strong></div>
            <progress value="{{ $reportedGroups }}" max="{{ max(1, $activeGroups) }}" aria-label="{{ $reportedGroups }} of {{ $activeGroups }} currently active Bacentas have submitted membership reports"></progress>
            <p>{{ $latestDate ? ($activeGroups > 0 ? $reportingPercent.'% of currently active Bacentas have reported.' : 'No active Bacentas configured.') : 'Awaiting the first service report.' }}</p>
        </div>
        @endif
        <p class="db-snapshot-note">— means not recorded. Counts are separate measures and should not be added together.</p>
    </section>

    <section class="db-panel db-members-panel" aria-labelledby="members-heading">
        <div class="db-panel-heading"><div><p class="db-eyebrow">PEOPLE AT THE HEART</p><h2 id="members-heading">Recently registered</h2></div><a class="db-text-link" href="{{ route($isAdmin ? 'member.index' : 'members.index') }}">View all <x-dashboard-icon name="arrow"/></a></div>
        <p class="db-panel-description">The newest additions to your member register.</p>
        @if ($recentMembers->isNotEmpty())
            <div class="db-table-wrap">
                <table class="db-members-table">
                    <thead><tr><th scope="col">Member</th><th scope="col" class="db-group-column">Bacenta</th><th scope="col">Added</th></tr></thead>
                    <tbody>
                        @foreach ($recentMembers as $member)
                            <tr>
                                <td><a class="db-person" href="{{ route($isAdmin ? 'member.details' : 'members.detail', $member->id) }}"><span class="db-avatar db-avatar-{{ $loop->index % 3 }}">{{ mb_strtoupper(mb_substr($member->first_name, 0, 1).mb_substr($member->last_name, 0, 1)) }}</span><span><strong>{{ $member->first_name }} {{ $member->last_name }} <x-member-leader-badge :member="$member"/></strong><small>{{ $member->fellowship?->name ?? 'No Sonta assigned' }}</small><small class="db-mobile-group">{{ $member->bacenta?->bacenta_name ?? 'Unassigned' }}</small></span></a></td>
                                <td class="db-group-column"><span class="db-group-badge">{{ $member->bacenta?->bacenta_name ?? 'Unassigned' }}</span></td>
                                <td class="db-added-date">{{ $member->created_at?->format('d M Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="db-empty"><span class="db-empty-icon"><x-dashboard-icon name="members"/></span><h3>Make room for your first member.</h3><p>Add a member to start building your church register.</p><a class="db-text-link" href="{{ route($isAdmin ? 'member.create' : 'members.create') }}">Add a member <x-dashboard-icon name="arrow"/></a></div>
        @endif
    </section>

    <section class="db-panel db-birthdays-panel" aria-labelledby="birthdays-heading">
        <div class="db-panel-heading"><div><p class="db-eyebrow">A LITTLE REASON TO CELEBRATE</p><h2 id="birthdays-heading">Upcoming birthdays</h2></div><span class="db-birthday-icon"><x-dashboard-icon name="gift"/></span></div>
        <p class="db-panel-description">In the next 30 days · a little love goes a long way.</p>
        @forelse ($birthdays as $birthday)
            <a class="db-birthday" href="{{ route($isAdmin ? 'member.details' : 'members.detail', $birthday['member']->id) }}">
                <span class="db-birthday-date"><strong>{{ $birthday['date']->format('d') }}</strong><small>{{ $birthday['date']->format('M') }}</small></span>
                <span class="db-birthday-name"><strong>{{ $birthday['member']->first_name }} {{ $birthday['member']->last_name }} <x-member-leader-badge :member="$birthday['member']"/></strong><small>{{ $birthday['member']->bacenta?->bacenta_name ?? 'Unassigned' }}</small></span>
                <span class="db-birthday-when {{ $birthday['days'] === 0 ? 'is-today' : '' }}">{{ $birthday['days'] === 0 ? 'Today!' : ($birthday['days'] === 1 ? 'Tomorrow' : 'In '.$birthday['days'].' days') }}</span>
            </a>
        @empty
            <div class="db-empty db-birthday-empty"><span class="db-empty-icon"><x-dashboard-icon name="gift"/></span><h3>No birthdays coming up.</h3><p>Members with a date of birth will appear here when their birthday is within 30 days.</p></div>
        @endforelse
    </section>
</div>

@if($isAdmin)
<section class="db-followup" aria-labelledby="followup-heading">
    <div class="db-followup-heading"><span class="db-followup-icon"><x-dashboard-icon name="{{ $missingGroups->isNotEmpty() ? 'groups' : 'check' }}"/></span><div><h2 id="followup-heading">{{ !$latestDate ? 'Ready for your first reports.' : ($missingGroups->isEmpty() ? ($activeGroups ? 'All active Bacentas have reported.' : 'Add your first active Bacenta.') : $missingGroups->count().' Bacentas still to report.') }}</h2><p>{{ $latestDate ? 'Membership reports for '.$selectedService->name.' · '.$latestDate->format('d M Y').'. Based on currently active Bacentas.' : 'Reporting progress will appear once attendance is recorded for the selected service.' }}</p></div></div>
    @if ($missingGroups->isNotEmpty())
        <details class="db-missing-groups"><summary>View outstanding reports <span aria-hidden="true">↓</span></summary><div class="db-missing-list">@foreach ($missingGroups as $group)<a href="{{ route($isAdmin ? 'bacenta.member' : 'members.index', $isAdmin ? ['id' => $group->id] : []) }}">{{ $group->bacenta_name }} <x-dashboard-icon name="arrow"/></a>@endforeach</div></details>
    @endif
</section>
@endif
@endsection


@php
    $fullName = trim($member->first_name.' '.$member->middle_name.' '.$member->last_name);
    $profileRoute = $memberLogIsAdmin ? 'member.details' : 'members.detail';
    $logRoute = $memberLogIsAdmin ? 'member.attendance' : 'members.attendance';
    $selectedServiceName = $services->firstWhere('id', $serviceFilter)?->name ?? 'All services';
@endphp
<div class="ml-topline">
    <a class="fl-back-link" href="{{ route($profileRoute, $member->id) }}">← Back to member profile</a>
    <span><x-dashboard-icon name="calendar"/> ATTENDANCE JOURNEY</span>
</div>
<section class="ml-hero" aria-labelledby="member-log-name">
    <div class="ml-identity">
        <div class="ml-portrait"><x-member-photo :member="$member" :alt="$fullName" :lazy="false"/></div>
        <div><p class="db-eyebrow">EVERY GATHERING. PART OF THEIR STORY.</p><h1 id="member-log-name">{{ $fullName }} <x-member-leader-badge :member="$member"/></h1>
            <div class="ml-family"><span><x-dashboard-icon name="groups"/>{{ $member->bacenta?->bacenta_name ?? 'No Bacenta assigned' }}</span><span><x-dashboard-icon name="heart"/>{{ $member->fellowship?->name ?? 'No Sonta assigned' }}</span></div>
        </div>
    </div>
    <div class="ml-last-seen"><span>Last marked present in this selection</span><strong>{{ $summary['lastPresent'] ? \Carbon\Carbon::parse($summary['lastPresent']['date'])->format('d M Y') : 'Awaiting a record' }}</strong><small>{{ $summary['lastPresent']['service_name'] ?? 'Confirmed attendance will appear here.' }}</small></div>
    <div class="ml-hero-footer"><span>Attendance log</span><span>{{ $periodLabel }} · {{ $selectedServiceName }}</span></div>
</section>

@include('partials.form-errors')
<form class="ml-filters" method="GET" action="{{ route($logRoute, $member->id) }}" aria-label="Filter member attendance">
    <div class="fl-field"><label for="log-service">Service</label><select id="log-service" name="service_id"><option value="">All services</option>@foreach($services as $service)<option value="{{ $service->id }}" @selected((string) $serviceFilter === (string) $service->id)>{{ $service->name }}</option>@endforeach</select></div>
    <div class="fl-field"><label for="log-month">Month <span class="fl-optional">Optional</span></label><input type="month" id="log-month" name="month" value="{{ $monthFilter }}" max="{{ now()->format('Y-m') }}"></div>
    <div class="fl-field"><label for="log-status">Attendance</label><select id="log-status" name="status">@foreach(['all' => 'All statuses', 'present' => 'Present', 'absent' => 'Absent', 'unconfirmed' => 'Unconfirmed'] as $value => $label)<option value="{{ $value }}" @selected($statusFilter === $value)>{{ $label }}</option>@endforeach</select></div>
    <button type="submit" class="db-button db-button-primary"><x-dashboard-icon name="chart"/>Apply filters</button>
    <a class="at-reset" href="{{ route($logRoute, $member->id) }}">Reset</a>
</form>

<div class="ml-summary-heading"><p class="db-eyebrow">THE GATHERINGS IN VIEW</p><p>{{ $periodLabel }} · totals include all statuses for the selected service and month.</p></div>
<section class="ml-metrics" aria-label="Attendance summary">
    <div><span>Reported services</span><strong>{{ number_format($summary['reported']) }}</strong><small>One entry per service and date</small></div>
    <div class="ml-metric-present"><span>Marked present</span><strong>{{ number_format($summary['present']) }}</strong><small>Named in a submitted register</small></div>
    <div><span>Marked absent</span><strong>{{ number_format($summary['absent']) }}</strong><small>Not listed in a complete register</small></div>
    <div><span>Attendance rate</span><strong>{{ $summary['percentage'] !== null ? $summary['percentage'].'%' : '—' }}</strong><small>{{ $summary['confirmed'] ? $summary['present'].' of '.$summary['confirmed'].' confirmed services' : 'No confirmed attendance yet' }}</small></div>
</section>

<div class="ml-layout">
    <section class="ml-history" aria-labelledby="attendance-history-heading">
        <div class="ml-section-heading"><div><p class="db-eyebrow">A RECORD OF BELONGING</p><h2 id="attendance-history-heading">Gathering by gathering.</h2><p>Newest dates first. Every status comes from a submitted report.</p></div><span class="at-count-pill">{{ number_format($attendances->total()) }}</span></div>
        @if($attendances->isNotEmpty())
            <div class="ml-timeline">
                @foreach($attendances->getCollection()->groupBy(fn ($entry) => \Carbon\Carbon::parse($entry['date'])->format('F Y')) as $month => $entries)
                    <h3 class="ml-month-heading">{{ $month }}</h3>
                    <ol class="ml-entry-list">
                        @foreach($entries as $entry)
                            <li class="ml-entry">
                                <time class="ml-date" datetime="{{ $entry['date'] }}"><strong>{{ \Carbon\Carbon::parse($entry['date'])->format('d') }}</strong><span>{{ \Carbon\Carbon::parse($entry['date'])->format('D') }}</span></time>
                                <div class="ml-entry-detail"><h4>{{ $entry['service_name'] }}</h4><p><x-dashboard-icon name="groups"/>{{ $entry['bacenta_name'] }}</p>
                                    @if($entry['report_count'] > 1)<small>Overlapping reports combined into one entry.</small>@endif
                                    @if($entry['status'] === 'unconfirmed')<small>This report includes attendees without names, so this member’s status is not confirmed.</small>@endif
                                </div>
                                <span class="ml-status ml-status-{{ $entry['status'] }}">@if($entry['status'] === 'present')<x-dashboard-icon name="check"/>@else<span aria-hidden="true">{{ $entry['status'] === 'absent' ? '−' : '?' }}</span>@endif{{ $entry['status_label'] }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endforeach
            </div>
            <div class="fl-pagination ml-pagination">{{ $attendances->links() }}</div>
        @else
            <div class="ml-empty"><span class="fl-card-icon"><x-dashboard-icon name="calendar"/></span><h3>{{ $summary['reported'] ? 'No entries with this status.' : 'A new chapter, waiting to be recorded.' }}</h3><p>{{ $summary['reported'] ? 'Choose another attendance status to see the other reports in this selection.' : 'No attendance reports match this selection. Try another month or service, or return after a register is submitted.' }}</p><a class="db-button db-button-secondary" href="{{ route($logRoute, $member->id) }}">View all attendance</a></div>
        @endif
    </section>
    <aside class="ml-aside">
        <section class="ml-rhythm"><p class="db-eyebrow">SMALL MOMENTS, A BIGGER PICTURE</p><h2>A rhythm of<br>showing up.</h2><p>The latest {{ $rhythm->count() }} reported services in this selection, from oldest to newest.</p>
            @if($rhythm->isNotEmpty())<ol class="ml-rhythm-marks">@foreach($rhythm as $entry)<li class="ml-rhythm-{{ $entry['status'] }}" title="{{ \Carbon\Carbon::parse($entry['date'])->format('d M Y').' · '.$entry['service_name'].' · '.$entry['status_label'] }}"><span aria-hidden="true">{{ $entry['status'] === 'present' ? '✓' : ($entry['status'] === 'absent' ? '−' : '?') }}</span><span class="db-sr-only">{{ $entry['service_name'] }}, {{ $entry['date'] }}: {{ $entry['status_label'] }}</span></li>@endforeach</ol>@else<div class="ml-rhythm-empty">Their attendance story starts with the next submitted register.</div>@endif
            <div class="ml-rhythm-legend"><span>✓ Present</span><span>− Absent</span><span>? Unconfirmed</span></div>
            @if($summary['unconfirmed'])<div class="ml-unconfirmed"><strong>{{ $summary['unconfirmed'] }}</strong><span>unconfirmed {{ $summary['unconfirmed'] === 1 ? 'service' : 'services' }} excluded from the attendance rate.</span></div>@endif
        </section>
        <section class="ml-explanation"><span class="fl-card-icon"><x-dashboard-icon name="heart"/></span><h2>A little context matters.</h2><p>Missing reports are never counted as absences. Future dates are excluded.</p><p>Absence means the member was not listed in a complete register from their current Bacenta. Dates before their recorded joining date are excluded unless attendance was explicitly recorded.</p><p>{{ $memberLogIsAdmin ? 'Confirmed attendance from former Bacentas is preserved. Transfer dates are not tracked, so older absences should be reviewed in context.' : 'This view includes only reports submitted by your Bacenta.' }}</p></section>
    </aside>
</div>

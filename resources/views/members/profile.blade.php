@php
    $fullName = trim($member->first_name.' '.$member->middle_name.' '.$member->last_name);
    $initials = mb_strtoupper(mb_substr($member->first_name, 0, 1).mb_substr($member->last_name, 0, 1));
    $profileRoute = $memberProfileIsAdmin ? 'member.details' : 'members.detail';
    $attendanceRoute = $memberProfileIsAdmin ? 'member.attendance' : 'members.attendance';
    $hasReports = $attendanceSummary['reportedServices'] > 0;
    $hasConfirmedReports = $attendanceSummary['totalServices'] > 0;
    $phoneLink = preg_replace('/[^0-9+]/', '', $member->phone ?? '');
    $whatsappLink = preg_replace('/[^0-9]/', '', $member->whatsapp ?? '');
    $formatDate = fn ($value) => $value ? \Carbon\Carbon::parse($value)->format('d M Y') : 'Not recorded';
@endphp
<div class="mp-heading">
    <a class="fl-back-link" href="{{ route($memberProfileIsAdmin ? 'member.index' : 'members.index') }}">← Back to members</a>
    <span class="mp-register-label"><x-dashboard-icon name="members"/> MEMBER PROFILE</span>
</div>
@include('partials.form-errors')
<section class="mp-hero" aria-labelledby="member-name">
    <div class="mp-identity">
        <div class="mp-portrait">
            <div class="mp-portrait-crop"><x-member-photo :member="$member" :alt="$fullName" :lazy="false"/></div>
            <button type="button" class="mp-camera" data-open-photo aria-label="Change photo for {{ $fullName }}"><x-dashboard-icon name="camera"/></button>
        </div>
        <div class="mp-identity-copy"><p class="db-eyebrow">ONE PERSON. PART OF THE FAMILY.</p><h1 id="member-name">{{ $fullName }} <x-member-leader-badge :member="$member"/></h1><div class="mp-identity-tags"><span><x-dashboard-icon name="groups"/>{{ $member->bacenta?->bacenta_name ?? 'No Bacenta assigned' }}</span><span><x-dashboard-icon name="heart"/>{{ $member->fellowship?->name ?? 'No Sonta assigned' }}</span></div></div>
    </div>
    <div class="mp-hero-actions"><a class="db-button mp-edit-button" href="#edit-member" data-edit-member><x-dashboard-icon name="edit"/>Edit member</a><a class="mp-hero-log" href="{{ route($attendanceRoute, $member->id) }}">View attendance log <x-dashboard-icon name="arrow"/></a></div>
    <div class="mp-hero-footer"><span><x-dashboard-icon name="heart"/>Known by name. Cared for with love.</span><span>Registered {{ $formatDate($member->created_at) }}</span></div>
</section>

<div class="mp-stats">
    <div><span class="mp-stat-icon"><x-dashboard-icon name="chart"/></span><div><p>Attendance this month</p><strong>{{ $hasConfirmedReports ? $attendanceSummary['percentage'].'%' : '—' }}</strong><small>{{ $hasConfirmedReports ? $attendanceSummary['attendedServices'].' of '.$attendanceSummary['totalServices'].' reported services' : ($hasReports ? 'Awaiting member details' : 'No reports yet this month') }}</small></div></div>
    <div><span class="mp-stat-icon mp-stat-sand"><x-dashboard-icon name="calendar"/></span><div><p>Date joined</p><strong class="mp-stat-date">{{ $formatDate($member->joined_at) }}</strong><small>Part of our church family</small></div></div>
    <div><span class="mp-stat-icon"><x-dashboard-icon name="heart"/></span><div><p>Last visit</p><strong class="mp-stat-date">{{ $formatDate($member->last_visited_at) }}</strong><small>As recorded on their profile</small></div></div>
</div>

<div class="mp-content-grid">
    <div class="mp-main-column">
        <section class="mp-card" aria-labelledby="about-member">
            <div class="mp-card-heading"><div><p class="db-eyebrow">THE PERSON BEHIND THE NAME</p><h2 id="about-member">A little about {{ $member->first_name }}.</h2></div><x-dashboard-icon name="members"/></div>
            <dl class="mp-details">
                <div><dt>Phone number</dt><dd>@if($phoneLink)<a href="tel:{{ $phoneLink }}">{{ $member->phone }}</a>@else Not recorded @endif</dd></div>
                <div><dt>WhatsApp</dt><dd>@if($whatsappLink)<a href="https://wa.me/{{ $whatsappLink }}" target="_blank" rel="noopener noreferrer">{{ $member->whatsapp }} <span aria-hidden="true">↗</span></a>@else Not recorded @endif</dd></div>
                <div><dt>Date of birth</dt><dd>{{ $member->dob ? \Carbon\Carbon::parse($member->dob)->format('d F Y') : 'Not recorded' }}</dd></div>
                <div><dt>School or college</dt><dd>{{ $member->school ?: 'Not recorded' }}</dd></div>
                <div class="mp-detail-wide"><dt>Home address</dt><dd>{{ $member->address ?: 'Not recorded' }}</dd></div>
            </dl>
            @if($phoneLink || $whatsappLink)<div class="mp-contact-actions">@if($phoneLink)<a class="db-button db-button-primary" href="tel:{{ $phoneLink }}"><x-dashboard-icon name="phone"/>Call member</a>@endif @if($whatsappLink)<a class="db-button db-button-secondary" href="https://wa.me/{{ $whatsappLink }}" target="_blank" rel="noopener noreferrer"><x-dashboard-icon name="message"/>WhatsApp</a>@endif</div>@endif
        </section>
        <section class="mp-card" aria-labelledby="journey-heading">
            <div class="mp-card-heading"><div><p class="db-eyebrow">GROWING IN FAITH</p><h2 id="journey-heading">Their church journey.</h2></div><x-dashboard-icon name="heart"/></div>
            <div class="mp-belonging"><div><span>Bacenta</span><strong>{{ $member->bacenta?->bacenta_name ?? 'Not assigned' }}</strong></div><div><span>Sonta</span><strong>{{ $member->fellowship?->name ?? 'Not assigned' }}</strong></div></div>
            <div class="mp-milestones">
                @foreach(['baptized' => ['Water baptism', 'A step of faith.'], 'speaks_in_tongues' => ['Holy Spirit baptism', 'Speaks in tongues.'], 'nbs_certified' => ['NBS certification', 'Growing in the Word.']] as $field => $milestone)
                    <div class="mp-milestone {{ $member->{$field} ? 'is-complete' : '' }}"><span class="mp-milestone-mark">@if($member->{$field})<x-dashboard-icon name="check"/>@else<span></span>@endif</span><div><h3>{{ $milestone[0] }}</h3><p>{{ $milestone[1] }}</p></div><span class="mp-milestone-status">{{ $member->{$field} ? 'Recorded' : 'Not yet recorded' }}</span></div>
                @endforeach
            </div>
        </section>
    </div>
    <aside class="mp-attendance" aria-labelledby="member-attendance-heading">
        <div class="mp-attendance-title"><p class="db-eyebrow">SHOWING UP. GROWING TOGETHER.</p><span>{{ now()->format('F Y') }}</span></div>
        <h2 id="member-attendance-heading">Every gathering matters.</h2>
        <div class="mp-attendance-ring" style="--attendance: {{ $attendanceSummary['percentage'] }}%"><div><strong>{{ $hasConfirmedReports ? $attendanceSummary['percentage'].'%' : '—' }}</strong><span>{{ $hasConfirmedReports ? 'attendance' : ($hasReports ? 'unconfirmed' : 'awaiting reports') }}</span></div></div>
        <div class="mp-attendance-level"><span>{{ $hasReports ? $attendanceSummary['level'] : 'A fresh chapter.' }}</span><p>{{ $hasConfirmedReports ? $attendanceSummary['attendedServices'].' of '.$attendanceSummary['totalServices'].' reported services attended this month.' : ($hasReports ? 'Reports exist, but member attendance cannot yet be confirmed.' : 'Attendance will appear when this Bacenta submits a report.') }}</p></div>
        @if($hasReports)
            <div class="mp-recent-heading"><h3>Recent services</h3><span>This month</span></div>
            <ul class="mp-recent-services">
                @foreach($attendanceSummary['recentAttendance'] as $report)
                    @php($wasPresent = $report['status'] === 'present')
                    <li><span class="mp-report-dot {{ $wasPresent ? 'is-present' : '' }}"></span><div><strong>{{ $report['service_name'] }}</strong><span>{{ $formatDate($report['date']) }}</span></div><small>{{ $report['status_label'] }}</small></li>
                @endforeach
            </ul>
        @endif
        <a class="db-button mp-attendance-link" href="{{ route($attendanceRoute, $member->id) }}">Full attendance log <x-dashboard-icon name="arrow"/></a>
        <p class="mp-attendance-note">Based on submitted Bacenta reports. Unreported services and unconfirmed attendance are excluded from the percentage.</p>
    </aside>
</div>

<details class="mp-editor" id="edit-member" @if($errors->any()) open @endif>
    <summary><span class="mp-editor-symbol"><x-dashboard-icon name="edit"/></span><span><strong>Edit member details</strong><small>Keep their details and church journey up to date.</small></span><x-dashboard-icon name="plus" class="mp-editor-plus"/></summary>
    <form action="{{ route($memberProfileIsAdmin ? 'member.update' : 'members.update', $member->id) }}" method="POST" class="mp-edit-form">
        @csrf
        @method('PUT')
        <fieldset><legend>Personal details</legend><div class="fl-fields fl-fields-three"><x-form-input name="first_name" label="First name" :value="$member->first_name" required maxlength="255" autocomplete="given-name"/><x-form-input name="middle_name" label="Middle name" :value="$member->middle_name" maxlength="255" autocomplete="additional-name"/><x-form-input name="last_name" label="Last name" :value="$member->last_name" required maxlength="255" autocomplete="family-name"/></div><div class="fl-fields"><x-form-input name="dob" label="Date of birth" type="date" :value="$member->dob" :max="now()->subDay()->toDateString()"/><x-form-input name="school" label="School or college" :value="$member->school" maxlength="255"/></div></fieldset>
        <fieldset><legend>Stay connected</legend><div class="fl-fields"><x-form-input name="phone" label="Phone number" type="tel" :value="$member->phone" required maxlength="255" autocomplete="tel"/><x-form-input name="whatsapp" label="WhatsApp number" type="tel" :value="$member->whatsapp" maxlength="255" hint="Include the country code, e.g. +255."/></div><x-form-field name="address" label="Home address"><textarea id="address" name="address" rows="3" maxlength="1000" autocomplete="street-address">{{ old('address', $member->address) }}</textarea></x-form-field></fieldset>
        <fieldset><legend>Church family</legend><div class="fl-fields">
            @if($memberProfileIsAdmin)<x-form-field name="bacenta_id" label="Bacenta" required><select id="bacenta_id" name="bacenta_id" required>@foreach($bacentas as $group)<option value="{{ $group->id }}" @selected((string) old('bacenta_id', $member->bacenta_id) === (string) $group->id)>{{ $group->bacenta_name }}</option>@endforeach</select></x-form-field>@else<div class="fl-field"><label>Bacenta</label><div class="fl-assigned"><x-dashboard-icon name="groups"/>{{ $bacenta->bacenta_name }}</div><input type="hidden" name="bacenta_id" value="{{ $bacenta->id }}"></div>@endif
            <x-form-field name="ministry" label="Sonta"><select id="ministry" name="ministry"><option value="">No Sonta assigned</option>@foreach($ministries as $ministry)<option value="{{ $ministry->id }}" @selected((string) old('ministry', $member->ministry) === (string) $ministry->id)>{{ $ministry->name }}</option>@endforeach</select></x-form-field>
        </div><div class="fl-fields"><x-form-input name="joined_at" label="Date joined" type="date" :value="$member->joined_at" :max="now()->toDateString()"/><x-form-input name="last_visited_at" label="Last visit" type="date" :value="$member->last_visited_at" :max="now()->toDateString()"/></div><div class="fl-toggle-list"><x-form-toggle name="baptized" label="Water baptized" description="Has completed water baptism." :value="$member->baptized"/><x-form-toggle name="speaks_in_tongues" label="Speaks in tongues" description="Record their Holy Spirit baptism status." :value="$member->speaks_in_tongues"/><x-form-toggle name="nbs_certified" label="NBS certified" description="Has completed the NBS programme." :value="$member->nbs_certified"/></div></fieldset>
        <div class="fl-form-actions"><p>A little care keeps our family connected.</p><a class="db-button db-button-secondary" href="{{ route($profileRoute, $member->id) }}">Cancel</a><button type="submit" class="db-button db-button-primary"><x-dashboard-icon name="check"/>Save changes</button></div>
    </form>
</details>

<section class="bo-panel leadership-panels"><p class="db-eyebrow">CALLED TO CARE</p><h2>Church shepherd</h2>
<form action="{{ route($memberProfileIsAdmin ? 'member.shepherd' : 'members.shepherd', $member->id) }}" method="POST">@csrf @method('PATCH')
<x-form-toggle name="is_shepherd" label="Recognise as a shepherd" description="Include this member in the church shepherd directory and totals." :value="$member->is_shepherd"/>
<button class="db-button db-button-primary" type="submit">Save shepherd status</button></form></section>
@include('members.transfer-history')

<dialog class="mp-photo-dialog" data-photo-dialog @if($errors->photo->any()) data-open-on-load @endif aria-labelledby="photo-dialog-heading">
    <button type="button" class="mp-dialog-close" data-close-photo aria-label="Close photo editor">×</button>
    <p class="db-eyebrow">A FAMILIAR FACE</p><h2 id="photo-dialog-heading">Update member photo.</h2><p>Choose a clear photo of {{ $member->first_name }}.</p>
    <form action="{{ route($memberProfileIsAdmin ? 'member.image' : 'members.image') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="member_id" value="{{ $member->id }}">
        <div class="fl-photo-preview"><span>{{ $initials }}</span><img alt="New member photo preview" data-photo-preview hidden></div>
        <x-photo-guidance/>
        <label for="profile_picture" class="db-sr-only">New member photo</label><input id="profile_picture" type="file" name="profile_picture" accept="image/*" required data-photo-input aria-describedby="photo-hint photo-feedback">
        <p id="photo-feedback" class="fl-field-hint" data-photo-feedback aria-live="polite"></p>
        <button type="button" class="db-text-link photo-clear" data-clear-photo hidden>Clear selection</button>
        @foreach($errors->photo->all() as $error)<p class="fl-field-error" role="alert">{{ $error }}</p>@endforeach
        <button type="submit" class="db-button db-button-primary fl-save"><x-dashboard-icon name="check"/>Save photo</button>
    </form>
</dialog>

@extends('layouts.app')
@section('modern', 'true')
@section('title', 'Ministry register')
@section('content')
<div class="fl-page-heading"><div><p class="db-eyebrow">EVERY GIFT MATTERS</p><h1>Serving together.</h1><p>Record who ministered from {{ $sonta->name }} for a service and date.</p></div></div>
@include('partials.form-errors')
<form class="sonta-filter bo-panel" action="{{ route('sonta.register') }}" method="GET"><x-form-field name="service_id" label="Service" required><select id="service_id" name="service_id" required>@foreach($services as $service)<option value="{{ $service->id }}" @selected((int) $serviceId === $service->id)>{{ $service->name }}</option>@endforeach</select></x-form-field><x-form-input name="service_date" label="Service date" type="date" :value="$date" :max="now()->toDateString()" required/><button class="db-button db-button-secondary" type="submit">Open register</button></form>
@if($serviceId)
<form action="{{ route('sonta.register.save') }}" method="POST" class="bo-panel leadership-panels">@csrf
<input type="hidden" name="service_id" value="{{ $serviceId }}"><input type="hidden" name="service_date" value="{{ $date }}"><input type="hidden" name="revision" value="{{ $report?->revision ?? 0 }}">
<div class="bo-panel-heading"><h2>{{ $services->firstWhere('id', $serviceId)?->name }}</h2><span>{{ \Carbon\Carbon::parse($date)->format('d M Y') }}</span></div>
<p class="bo-footnote">{{ $report ? 'Saved register. Update the selection below if needed.' : 'No ministry recorded yet. Select everyone who ministered.' }}</p>
@if($preservedCount)<p class="fl-notice">{{ $preservedCount }} previously recorded members have since left this Sonta. Their ministry records are retained.</p>@endif
<div class="sonta-roster">@forelse($members as $member)<label class="sonta-person sonta-check"><span class="db-avatar"><x-member-photo :member="$member"/></span><span><strong>{{ $member->first_name }} {{ $member->last_name }} <x-member-leader-badge :member="$member"/></strong><small>{{ $member->bacenta?->bacenta_name }}</small></span><input type="checkbox" name="member_ids[]" value="{{ $member->id }}" @checked($selected->contains($member->id)) aria-label="{{ $member->first_name }} {{ $member->last_name }} ministered"></label>@empty<p class="bo-empty">No current members assigned to this Sonta.</p>@endforelse</div>
<input type="hidden" name="complete_register" value="1"><p class="bo-footnote">Saving with no members selected records that no current members ministered.</p><button type="submit" class="db-button db-button-primary">Save ministry register <x-dashboard-icon name="check"/></button>
</form>
@else<div class="bo-empty">Ask an administrator to create a service before recording ministry.</div>@endif
@endsection

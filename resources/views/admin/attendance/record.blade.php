@extends('layouts.app')
@section('modern', 'true')
@section('title', 'Record headcount')
@section('content')
<div class="fl-page-heading"><div><p class="db-eyebrow"><span></span> EVERY PERSON COUNTS.</p><h1>A gathering, counted with care.</h1><p>Record the ushering team’s headcount and keep the church’s attendance picture up to date.</p></div><a class="db-button db-button-secondary" href="{{ route('attendance.index', ['service_id' => $selectedService?->id, 'service_date' => $serviceDate]) }}"><x-dashboard-icon name="chart"/>View results</a></div>
@include('admin.attendance.recording-context', ['recordingRoute' => 'attendance.record'])
<div class="rc-layout">
    <section class="rc-entry" aria-labelledby="headcount-heading">
        <div class="rc-entry-heading"><span class="rc-entry-icon"><x-dashboard-icon name="members"/></span><div><p class="db-eyebrow">{{ $currentHeadcount ? 'KEEP THE RECORD ACCURATE' : 'A NEW ATTENDANCE RECORD' }}</p><h2 id="headcount-heading">{{ $currentHeadcount ? 'Update headcount.' : 'Record headcount.' }}</h2></div><span class="rc-state {{ $currentHeadcount ? 'is-saved' : '' }}">{{ $currentHeadcount ? 'Recorded' : 'Not recorded' }}</span></div>
        <div class="rc-selection"><strong>{{ $selectedService?->name ?? 'Choose a service to begin' }}</strong><span><x-dashboard-icon name="calendar"/>{{ \Carbon\Carbon::parse($serviceDate)->format('l, d F Y') }}</span></div>
        @if($records->count() > 1)<div class="rc-legacy-note">This service/date has {{ $records->count() }} existing entries, totalling {{ number_format($records->sum('headcount')) }}. You are editing entry #{{ $currentHeadcount->id }} only. Use the history below to select another entry.</div>@endif
        <form action="{{ route('attendance.headcount') }}" method="POST" class="rc-headcount-form">
            @csrf
            <input type="hidden" name="service_id" value="{{ $selectedService?->id }}"><input type="hidden" name="service_date" value="{{ $serviceDate }}"><input type="hidden" name="revision" value="{{ $revision }}">
            @if($currentHeadcount)<input type="hidden" name="entry_id" value="{{ $currentHeadcount->id }}">@endif
            <div class="rc-count-field"><x-form-input name="headcount" label="Total people present" type="number" :value="$currentHeadcount?->headcount" required min="0" max="2147483647" step="1" inputmode="numeric" placeholder="0" hint="Enter a whole number. Use 0 only when no one was present."/></div>
            <p class="rc-saved-value">{{ $currentHeadcount ? 'Currently saved: '.number_format($currentHeadcount->headcount).' people. Saving replaces this entry’s count.' : 'No headcount has been saved for this service and date.' }}</p>
            <div class="rc-form-footer"><span>Change the service or date using “Load register” above.</span><button type="submit" class="db-button db-button-primary" @disabled(!$selectedService)><x-dashboard-icon name="check"/>{{ $currentHeadcount ? 'Save changes' : 'Save headcount' }}</button></div>
        </form>
    </section>
    <aside class="rc-guidance"><x-dashboard-icon name="heart"/><p class="db-eyebrow">BEHIND EVERY NUMBER</p><h2>A person.<br>A place in the family.</h2><p>The usher’s count helps us understand how many people gathered, including visitors and people outside the member register.</p><div><x-dashboard-icon name="check"/><span>Count everyone present for this service.</span></div><div><x-dashboard-icon name="calendar"/><span>Check the service and date before saving.</span></div><div><x-dashboard-icon name="chart"/><span>Headcount, membership, and busing stay separate in your results.</span></div></aside>
</div>
<section class="rc-history" aria-labelledby="headcount-history"><div class="rc-history-heading"><div><p class="db-eyebrow">THE STORY SO FAR</p><h2 id="headcount-history">Recent headcounts.</h2><p>All services, newest service dates first.</p></div><span>{{ number_format($headcounts->total()) }} records</span></div>
    @if($headcounts->isNotEmpty())<div class="rc-history-list">@foreach($headcounts as $record)<article><span class="rc-history-date"><strong>{{ \Carbon\Carbon::parse($record->service_date)->format('d') }}</strong><small>{{ \Carbon\Carbon::parse($record->service_date)->format('M Y') }}</small></span><div class="rc-history-name"><h3>{{ $record->service?->name ?? 'Service' }}</h3><p>{{ \Carbon\Carbon::parse($record->service_date)->format('l') }} · Entry #{{ $record->id }}</p></div><span class="rc-history-number"><strong>{{ number_format($record->headcount) }}</strong><small>people</small></span><a class="db-button db-button-secondary" href="{{ route('attendance.record', ['entry_id' => $record->id]) }}">Edit<span class="db-sr-only"> headcount for {{ $record->service?->name }} on {{ $record->service_date }}</span><x-dashboard-icon name="edit"/></a></article>@endforeach</div><div class="fl-pagination rc-pagination">{{ $headcounts->links() }}</div>@else<div class="rc-empty"><span class="fl-card-icon"><x-dashboard-icon name="calendar"/></span><h3>Your first gathering starts the story.</h3><p>Saved headcounts will appear here, ready to review or correct.</p></div>@endif
</section>
@endsection

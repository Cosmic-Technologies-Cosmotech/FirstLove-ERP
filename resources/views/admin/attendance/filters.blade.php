<form class="at-filters" method="GET" action="{{ route($attendanceFilterRoute) }}" aria-label="Attendance filters">
    @if(isset($selectedBacenta) && $selectedBacenta)<input type="hidden" name="bacenta_id" value="{{ $selectedBacenta->id }}">@endif
    <div class="fl-field"><label for="attendance-service">Service</label><select id="attendance-service" name="service_id"><option value="all" @selected($allServices)>All services</option>@foreach($services as $service)<option value="{{ $service->id }}" @selected((string) $serviceFilter === (string) $service->id)>{{ $service->name }}{{ $service->sunday_service ? ' · Sunday default' : '' }}</option>@endforeach</select></div>
    <div class="fl-field"><label for="attendance-date">Service date <span class="fl-optional">Clear for latest</span></label><input id="attendance-date" type="date" name="service_date" value="{{ $serviceDate }}" max="{{ now()->toDateString() }}"></div>
    <button class="db-button db-button-primary" type="submit"><x-dashboard-icon name="chart"/>View results</button>
    <a class="at-reset" href="{{ route($attendanceFilterRoute) }}">Latest Sunday</a>
</form>
@if($errors->any())<div class="fl-notice fl-notice-error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

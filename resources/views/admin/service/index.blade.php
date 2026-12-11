@extends('layouts.app')
@section('modern', 'true')
@section('title', 'Services')
@section('content')
<div class="fl-page-heading"><div><p class="db-eyebrow"><span></span> GATHER. WORSHIP. GROW.</p><h1>Make room for together.</h1><p>Organise the services that bring our church family together.</p></div><a class="db-button db-button-primary" href="{{ route('service.index') }}#entry-form"><x-dashboard-icon name="plus"/>Add service</a></div>
@include('partials.form-errors')
<div class="fl-catalog-layout">
    <section class="fl-directory" aria-labelledby="directory-title">
        <div class="fl-directory-heading"><div><h2 id="directory-title">Your services <span>{{ $services->total() }}</span></h2><p>{{ $sundayService ? 'Sunday default: '.$sundayService->name : 'Choose a Sunday default to simplify attendance reporting.' }}</p></div><x-dashboard-icon name="calendar"/></div>
        <div class="fl-card-grid">
            @forelse($services as $service)
                <article class="fl-directory-card"><div class="fl-card-top"><span class="fl-card-icon"><x-dashboard-icon name="calendar"/></span>@if($service->sunday_service)<span class="fl-status is-active">Sunday default</span>@endif</div><h3>{{ $service->name }}</h3><p class="fl-card-description">{{ $service->bacenta_level ? 'A gathering within our Bacenta communities.' : 'A gathering for our church family.' }}</p><div class="fl-service-tags"><span>{{ $service->bacenta_level ? 'Bacenta level' : 'Church-wide' }}</span><span>{{ $service->is_special ? 'Special service' : 'Regular service' }}</span></div><div class="fl-card-footer"><a href="{{ route('attendance.index', ['service_id' => $service->id]) }}">View attendance <span aria-hidden="true">↗</span></a><a href="{{ route('service.index', ['edit' => $service->id]) }}#entry-form" aria-label="Edit {{ $service->name }}">Edit</a></div></article>
            @empty
                <div class="fl-empty"><span class="fl-card-icon"><x-dashboard-icon name="calendar"/></span><h3>Start with your first gathering.</h3><p>Create a service to begin recording and reviewing attendance.</p></div>
            @endforelse
        </div>
        <div class="fl-pagination">{{ $services->links() }}</div>
    </section>
    <aside class="fl-editor" id="entry-form" aria-labelledby="editor-title">
        <div class="fl-editor-heading"><span class="fl-card-icon"><x-dashboard-icon name="calendar"/></span><p class="db-eyebrow">BRING US TOGETHER</p><h2 id="editor-title">{{ $editing ? 'Edit service' : 'Create a service' }}</h2><p>Set up a gathering and make every person count.</p></div>
        <form action="{{ route('service.addEdit') }}" method="POST" class="fl-editor-form">
            @csrf
            @if($editing)<input type="hidden" name="id" value="{{ $editing->id }}">@endif
            <x-form-input name="name" label="Service name" :value="$editing?->name" required maxlength="255" placeholder="e.g. Sunday Service"/>
            <div class="fl-toggle-list"><x-form-toggle name="sunday_service" label="Sunday default" description="The default service for attendance reports." :value="$editing?->sunday_service ?? false"/><x-form-toggle name="bacenta_level" label="Bacenta-level service" description="A service held within Bacenta groups." :value="$editing?->bacenta_level ?? false"/><x-form-toggle name="is_special" label="Special service" description="A special gathering or church occasion." :value="$editing?->is_special ?? false"/></div>
            <div class="fl-inline-note">Only one service can be the Sunday default. Selecting this replaces the current default.</div>
            <button type="submit" class="db-button db-button-primary fl-save"><x-dashboard-icon name="check"/>{{ $editing ? 'Save changes' : 'Create service' }}</button>
            @if($editing)<a class="fl-cancel-edit" href="{{ route('service.index') }}#entry-form">Cancel editing</a>@endif
        </form>
    </aside>
</div>
@endsection

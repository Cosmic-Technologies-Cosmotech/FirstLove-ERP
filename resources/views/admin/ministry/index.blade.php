@extends('layouts.app')
@section('modern', 'true')
@section('title', 'Sontas')
@section('content')
<div class="fl-page-heading"><div><p class="db-eyebrow"><span></span> MANY GIFTS. ONE PURPOSE.</p><h1>A place to serve with love.</h1><p>Bring people and their gifts together through our Sontas.</p></div><a class="db-button db-button-primary" href="{{ route('ministry.index') }}#entry-form"><x-dashboard-icon name="plus"/>Add Sonta</a></div>
@include('partials.form-errors')
<div class="fl-catalog-layout">
    <section class="fl-directory" aria-labelledby="directory-title">
        <div class="fl-directory-heading"><div><h2 id="directory-title">Your Sontas <span>{{ $ministries->total() }}</span></h2><p>{{ $activeCount }} active ministries serving our church</p></div><x-dashboard-icon name="heart"/></div>
        <div class="fl-card-grid">
            @forelse($ministries as $ministry)
                <article class="fl-directory-card"><div class="fl-card-top"><span class="fl-card-icon fl-icon-sand"><x-dashboard-icon name="heart"/></span><span class="fl-status {{ $ministry->status ? 'is-active' : '' }}">{{ $ministry->status ? 'Active' : 'Inactive' }}</span></div><h3>{{ $ministry->name }}</h3><p class="fl-card-description">{{ Str::limit($ministry->description ?: 'A space to share our gifts and serve together.', 150) }}</p><p class="fl-card-subtitle">Leader: {{ $ministry->leader ? $ministry->leader->first_name.' '.$ministry->leader->last_name : 'Not assigned' }}</p><div class="fl-members-count"><x-dashboard-icon name="members"/><strong>{{ number_format($ministry->members_count) }}</strong> members</div><div class="fl-card-footer"><a href="{{ route('ministry.member', $ministry->id) }}">View members <span aria-hidden="true">↗</span></a><a href="{{ route('ministry.index', ['edit' => $ministry->id]) }}#entry-form" aria-label="Edit {{ $ministry->name }}">Edit</a></div></article>
            @empty
                <div class="fl-empty"><span class="fl-card-icon fl-icon-sand"><x-dashboard-icon name="heart"/></span><h3>Make space for every gift.</h3><p>Create your first Sonta so members can find a place to serve.</p></div>
            @endforelse
        </div>
        <div class="fl-pagination">{{ $ministries->links() }}</div>
    </section>
    <aside class="fl-editor" id="entry-form" aria-labelledby="editor-title">
        <div class="fl-editor-heading"><span class="fl-card-icon fl-icon-sand"><x-dashboard-icon name="heart"/></span><p class="db-eyebrow">SERVE TOGETHER</p><h2 id="editor-title">{{ $editing ? 'Edit Sonta' : 'Create a Sonta' }}</h2><p>A shared purpose. A team that makes a difference.</p></div>
        <form action="{{ route('ministry.addEdit') }}" method="POST" class="fl-editor-form">
            @csrf
            @if($editing)<input type="hidden" name="id" value="{{ $editing->id }}">@endif
            <x-form-input name="name" label="Sonta name" :value="$editing?->name" required maxlength="255" placeholder="e.g. Choir"/>
            <x-form-field name="description" label="Description" hint="Tell people what this ministry is about."><textarea id="description" name="description" rows="5" maxlength="1000" placeholder="How does this Sonta serve our church?">{{ old('description', $editing?->description) }}</textarea></x-form-field>
            <x-form-toggle name="status" label="Active Sonta" description="Available when assigning members to a ministry." :value="$editing?->status ?? true"/>
            @if($editing)
                <x-form-field name="leader_id" label="Sonta leader" hint="Select a member already assigned to this Sonta."><x-member-select name="leader_id" :selected="$selectedLeader" :ministry-id="$editing->id"/></x-form-field>
            @else
                <p class="fl-field-hint">Save the Sonta and assign members before choosing its leader.</p>
            @endif
            <x-form-input name="username" label="Sonta login username" :value="$editing?->username" maxlength="255" autocomplete="off" hint="Leave blank to keep login disabled."/>
            <x-form-input name="password" label="Login password" type="password" autocomplete="new-password" minlength="8" hint="At least 8 characters. Leave blank to keep the existing password."/>
            <x-form-input name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password"/>
            <button type="submit" class="db-button db-button-primary fl-save"><x-dashboard-icon name="check"/>{{ $editing ? 'Save changes' : 'Create Sonta' }}</button>
            @if($editing)<a class="fl-cancel-edit" href="{{ route('ministry.index') }}#entry-form">Cancel editing</a>@endif
        </form>
        <div class="fl-editor-note"><x-dashboard-icon name="members"/><p>Assign members to this Sonta when adding or updating their profiles.</p></div>
    </aside>
</div>
@endsection

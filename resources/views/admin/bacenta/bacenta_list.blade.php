@extends('layouts.app')
@section('modern', 'true')
@section('title', 'Bacentas')
@section('content')
<div class="fl-page-heading"><div><p class="db-eyebrow"><span></span> SMALL GROUPS. STRONG CONNECTIONS.</p><h1>A family within the family.</h1><p>Create and care for the Bacentas that keep our church connected.</p></div><a class="db-button db-button-primary" href="{{ route('bacenta.index') }}#entry-form"><x-dashboard-icon name="plus"/>Add Bacenta</a></div>
@include('partials.form-errors')
<div class="fl-catalog-layout">
    <section class="fl-directory" aria-labelledby="directory-title">
        <div class="fl-directory-heading"><div><h2 id="directory-title">Your Bacentas <span>{{ $bacentas->total() }}</span></h2><p>{{ $activeCount }} active groups across the church</p></div><a class="db-button db-button-secondary" href="{{ route('bacenta.compare') }}">Compare Bacentas <x-dashboard-icon name="chart"/></a></div>
        <div class="fl-card-grid">
            @forelse($bacentas as $group)
                <article class="fl-directory-card"><div class="fl-card-top"><span class="fl-card-icon"><x-dashboard-icon name="groups"/></span><span class="fl-status {{ $group->is_active ? 'is-active' : '' }}">{{ $group->is_active ? 'Active' : 'Inactive' }}</span></div><h3>{{ $group->bacenta_name }}</h3><p class="fl-card-subtitle">{{ $group->location }}</p><dl class="fl-card-facts"><div><dt>Leader</dt><dd>{{ $group->leader ? $group->leader->first_name.' '.$group->leader->last_name : 'Not assigned yet' }}</dd></div><div><dt>Members</dt><dd>{{ number_format($group->members_count) }}</dd></div></dl><div class="fl-card-footer"><a href="{{ route('bacenta.overview', $group->id) }}">View overview <span aria-hidden="true">↗</span></a><a href="{{ route('bacenta.member', $group->id) }}">Members</a><a href="{{ route('bacenta.index', ['edit' => $group->id]) }}#entry-form" aria-label="Edit {{ $group->bacenta_name }}">Edit</a></div></article>
            @empty
                <div class="fl-empty"><span class="fl-card-icon"><x-dashboard-icon name="groups"/></span><h3>Start your first Bacenta.</h3><p>A place for people to connect, grow, and belong. Use the form to create one.</p></div>
            @endforelse
        </div>
        <div class="fl-pagination">{{ $bacentas->links() }}</div>
    </section>
    <aside class="fl-editor" id="entry-form" aria-labelledby="editor-title">
        <div class="fl-editor-heading"><span class="fl-card-icon"><x-dashboard-icon name="groups"/></span><p class="db-eyebrow">BUILD COMMUNITY</p><h2 id="editor-title">{{ $editing ? 'Edit Bacenta' : 'Create a Bacenta' }}</h2><p>{{ $editing ? 'Keep this group and its account details up to date.' : 'A new space for our family to grow together.' }}</p></div>
        <form action="{{ route('bacenta.add') }}" method="POST" class="fl-editor-form">
            @csrf
            @if($editing)<input type="hidden" name="id" value="{{ $editing->id }}">@endif
            <x-form-input name="bacenta_name" label="Bacenta name" :value="$editing?->bacenta_name" required maxlength="255" placeholder="e.g. Njiro Bacenta"/>
            <x-form-input name="location" label="Location" :value="$editing?->location" required maxlength="255" placeholder="Area or meeting location"/>
            <x-form-field name="bacenta_leader_id" label="Bacenta leader"><select name="bacenta_leader_id" id="bacenta_leader_id"><option value="">Assign a leader later</option>@foreach($leaders as $leader)<option value="{{ $leader->id }}" @selected((string) old('bacenta_leader_id', $editing?->bacenta_leader_id) === (string) $leader->id)>{{ $leader->first_name }} {{ $leader->last_name }}</option>@endforeach</select></x-form-field>
            <x-form-toggle name="is_active" label="Active Bacenta" description="Available when assigning new members." :value="$editing?->is_active ?? true"/>
            <div class="fl-form-divider"><span>Login details</span></div>
            <x-form-input name="username" label="Username" :value="$editing?->username" required maxlength="255" autocomplete="off" autocapitalize="none" spellcheck="false" placeholder="Unique Bacenta username"/>
            <x-form-input name="password" label="Password" type="password" :required="!$editing" minlength="8" autocomplete="new-password" :hint="$editing ? 'Leave blank to keep the current password.' : 'At least 8 characters. Share it with the Bacenta leader.'"/>
            <x-form-input name="password_confirmation" label="Confirm password" type="password" :required="!$editing" minlength="8" autocomplete="new-password"/>
            <button type="submit" class="db-button db-button-primary fl-save"><x-dashboard-icon name="check"/>{{ $editing ? 'Save changes' : 'Create Bacenta' }}</button>
            @if($editing)<a class="fl-cancel-edit" href="{{ route('bacenta.index') }}#entry-form">Cancel editing</a>@endif
        </form>
    </aside>
</div>
@endsection

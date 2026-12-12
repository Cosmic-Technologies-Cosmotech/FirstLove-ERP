@extends('layouts.app')
@section('modern', 'true')
@section('title', 'Church shepherds')
@section('content')
<section class="bo-panel shepherd-summary"><div><p class="db-eyebrow">SSSHABBIE SHEPHERDING MUUSSSTTT GO</p><h2>Known, connected, cared for.</h2><p>{{ number_format($totalShepherds) }} shepherds across the church. Manage shepherd status on each member’s profile.</p></div>
<form method="GET" action="{{ route('shepherds.index') }}"><x-form-field name="bacenta_id" label="Filter by Bacenta"><select name="bacenta_id" id="bacenta_id"><option value="">All Bacentas</option>@foreach($bacentas as $group)<option value="{{ $group->id }}" @selected((string) request('bacenta_id') === (string) $group->id)>{{ $group->bacenta_name }}</option>@endforeach</select></x-form-field><button class="db-button db-button-secondary" type="submit">Apply filter</button></form></section>
@include('members.directory', ['memberDirectoryIsAdmin' => true, 'directoryTitle' => 'Church shepherds'])
@endsection

@extends('layouts.app')
@section('modern', 'true')
@section('title', 'Bacenta shepherds')
@section('content')
<section class="bo-panel shepherd-summary">
    <div><p class="db-eyebrow">SSSHABBIE SHEPHERDING MUUSSSTTT GO</p><h2>Shepherding our family.</h2><p>Shepherds currently belonging to {{ $bacenta->bacenta_name }}. Open a profile to connect with a member.</p></div>
    <strong>{{ number_format($members->total()) }}</strong>
</section>
@include('members.directory', ['memberDirectoryIsAdmin' => false, 'directoryTitle' => 'Your Bacenta shepherds'])
@endsection

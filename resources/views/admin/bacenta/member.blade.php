@extends('layouts.app')
@section('modern', 'true')
@section('title', 'Bacenta members')
@section('content')
    <a class="fl-back-link" href="{{ route('bacenta.overview', $bacentaName->id) }}">← Bacenta overview</a>
    @include('members.directory', ['memberDirectoryIsAdmin' => true, 'directoryGroup' => $bacentaName])
@endsection

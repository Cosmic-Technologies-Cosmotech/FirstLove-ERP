@extends('layouts.app')
@section('modern', 'true')
@section('title', 'Bacenta members')
@section('content')
    @include('members.directory', ['memberDirectoryIsAdmin' => true, 'directoryGroup' => $bacentaName])
@endsection

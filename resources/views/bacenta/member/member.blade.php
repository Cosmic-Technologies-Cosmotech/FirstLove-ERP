@extends('layouts.app')
@section('modern', 'true')
@section('title', 'Members')
@section('content')
    @include('members.directory', ['memberDirectoryIsAdmin' => false])
@endsection

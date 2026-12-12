@extends('layouts.app')
@section('modern', 'true')
@section('title', 'Member attendance')
@section('content')
    @include('members.attendance-log', ['memberLogIsAdmin' => false])
@endsection

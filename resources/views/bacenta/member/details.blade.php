@extends('layouts.app')
@section('modern', 'true')
@section('title', 'Member profile')
@section('content')
    @include('members.profile', ['memberProfileIsAdmin' => false])
@endsection

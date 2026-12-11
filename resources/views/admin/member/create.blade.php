@extends('layouts.app')
@section('modern', 'true')
@section('title', 'Add member')
@section('content')
    @include('members.create-form', ['memberFormIsAdmin' => true])
@endsection

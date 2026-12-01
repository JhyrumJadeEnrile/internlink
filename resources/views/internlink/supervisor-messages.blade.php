@extends('layouts.dashboard')
@section('title','Messages | InternLink')
@section('dashboard-nav')
<a href="{{ url('/supervisor') }}">Dashboard</a><a href="{{ route('supervisor.approvals') }}">Approvals</a><a href="{{ route('supervisor.company') }}">Company</a><a href="{{ route('supervisor.profile') }}">Profile</a><a class="active" href="{{ route('supervisor.messages') }}">Messages</a>
@endsection
@section('content')@include('internlink.partials.messages')@endsection

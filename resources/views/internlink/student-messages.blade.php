@extends('layouts.dashboard')
@section('title','Messages | InternLink')
@section('dashboard-nav')
<a href="{{ url('/student') }}">Dashboard</a><a href="{{ route('student.time-logs') }}">Time Logs</a><a href="{{ route('student.journal') }}">Journal</a><a href="{{ route('student.documents') }}">Documents</a><a href="{{ route('student.profile') }}">Profile</a><a class="active" href="{{ route('student.messages') }}">Messages</a>
@endsection
@section('content')@include('internlink.partials.messages')@endsection

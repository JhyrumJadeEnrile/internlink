@extends('layouts.dashboard')
@section('title','Messages | InternLink')
@section('dashboard-nav')
<a href="{{ url('/coordinator') }}">Dashboard</a><a href="{{ route('coordinator.students') }}">People</a><a href="{{ route('coordinator.required-hours') }}">Required Hours</a><a href="{{ route('coordinator.document-review') }}">Document Review</a><a href="{{ route('coordinator.ojt-report') }}">OJT Report</a><a href="{{ route('coordinator.profile') }}">Profile</a><a class="active" href="{{ route('coordinator.messages') }}">Messages</a>
@endsection
@section('content')@include('internlink.partials.messages')@endsection

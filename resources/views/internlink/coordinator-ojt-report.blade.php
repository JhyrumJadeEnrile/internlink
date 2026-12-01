@extends('layouts.dashboard')
@section('title','OJT Report | InternLink')
@section('dashboard-nav')
<a href="{{ url('/coordinator') }}">Dashboard</a><a href="{{ route('coordinator.students') }}">People</a><a href="{{ route('coordinator.required-hours') }}">Required Hours</a><a href="{{ route('coordinator.document-review') }}">Document Review</a><a class="active" href="{{ route('coordinator.ojt-report') }}">OJT Report</a><a href="{{ route('coordinator.profile') }}">Profile</a><a href="{{ route('coordinator.messages') }}">Messages</a>
@endsection
@section('content')<section class="hero"><h1>OJT Report</h1><p class="muted">Review weekly journals submitted by students.</p></section><section class="card">@include('internlink.partials.journal-review',['journals'=>$journals])</section>@endsection

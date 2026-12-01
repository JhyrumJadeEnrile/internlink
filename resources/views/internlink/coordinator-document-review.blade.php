@extends('layouts.dashboard')
@section('title','Document Review | InternLink')
@section('dashboard-nav')
<a href="{{ url('/coordinator') }}">Dashboard</a><a href="{{ route('coordinator.students') }}">People</a><a href="{{ route('coordinator.required-hours') }}">Required Hours</a><a class="active" href="{{ route('coordinator.document-review') }}">Document Review</a><a href="{{ route('coordinator.ojt-report') }}">OJT Report</a><a href="{{ route('coordinator.profile') }}">Profile</a><a href="{{ route('coordinator.messages') }}">Messages</a>
@endsection
@section('content')<section class="hero"><h1>Document Review</h1><p class="muted">Approve or return submitted SIT requirements.</p></section><section class="card">@include('internlink.partials.document-review',['documents'=>$documents])</section>@endsection

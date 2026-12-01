@extends('layouts.dashboard')
@section('title','Company Profile | InternLink')
@section('dashboard-nav')
<a href="{{ url('/supervisor') }}">Dashboard</a><a href="{{ route('supervisor.approvals') }}">Approvals</a><a class="active" href="{{ route('supervisor.company') }}">Company</a><a href="{{ route('supervisor.profile') }}">Profile</a><a href="{{ route('supervisor.messages') }}">Messages</a>
@endsection
@section('content')
<section class="hero"><h1>Company Profile</h1><p class="muted">Information on file for the host company.</p></section>
<section class="card"><div class="card-head"><div></div><a class="btn btn-primary" href="{{ route('profile.edit') }}">Edit profile</a></div><dl class="details"><div><dt>Company name</dt><dd>{{ $user->company_name ?: 'Not provided' }}</dd></div><div><dt>Supervisor</dt><dd>{{ $user->name }}</dd></div><div><dt>Contact email</dt><dd>{{ $user->email }}</dd></div><div><dt>Company department</dt><dd>{{ $user->department ?: 'Not provided' }}</dd></div></dl></section>
@endsection

@extends('layouts.dashboard')
@section('title','Student Required Hours | InternLink')
@section('dashboard-nav')
<a href="{{ url('/coordinator') }}">Dashboard</a><a href="{{ route('coordinator.students') }}">People</a><a class="active" href="{{ route('coordinator.required-hours') }}">Required Hours</a><a href="{{ route('coordinator.document-review') }}">Document Review</a><a href="{{ route('coordinator.ojt-report') }}">OJT Report</a><a href="{{ route('coordinator.profile') }}">Profile</a><a href="{{ route('coordinator.messages') }}">Messages</a>
@endsection
@section('content')
<section class="hero"><h1>Student Required Hours</h1><p class="muted">Approved hours rendered against required training hours.</p></section>
<section class="card">@forelse($placements as $placement)@php $approved=$placement->timeLogs->where('status','approved')->sum('hours'); $percent=$placement->required_hours?round($approved/$placement->required_hours*100):0; @endphp<div style="padding:16px 0;border-bottom:1px solid #E6F5FC"><div style="display:flex;justify-content:space-between;margin-bottom:10px"><b>{{ $placement->student->name }}</b><span class="muted">{{ number_format((float)$approved,1) }} / {{ $placement->required_hours }} h ({{ $percent }}%)</span></div><div class="bar"><i data-val="{{ $percent }}%" style="width:{{ $percent }}%"></i></div></div>@empty<p class="muted">No placements assigned.</p>@endforelse</section>
<section class="card"><div class="card-head"><h2>Time Log Review</h2></div>@include('internlink.partials.time-logs',['timeLogs'=>$timeLogs])</section>
@endsection

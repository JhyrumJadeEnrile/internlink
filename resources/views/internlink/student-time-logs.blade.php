@extends('layouts.dashboard')
@section('title', 'Time Logs | InternLink')
@section('dashboard-nav')
<a href="{{ url('/student') }}">Dashboard</a><a class="active" href="{{ route('student.time-logs') }}">Time Logs</a><a href="{{ route('student.journal') }}">Journal</a><a href="{{ route('student.documents') }}">Documents</a><a href="{{ route('student.profile') }}">Profile</a><a href="{{ route('student.messages') }}">Messages</a>
@endsection
@section('content')
<section class="hero"><h1>Daily Time Logs</h1><p class="muted">Submit entries that will be reviewed by your supervisor.</p></section>
<section class="card">
@if ($placement)
<form method="POST" action="{{ route('time-logs.store') }}" enctype="multipart/form-data">@csrf
<div class="form2">
<div class="field"><label>Work date</label><input type="date" name="work_date" value="{{ old('work_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
<div class="field"><label>Clock in</label><input type="time" name="clock_in" value="{{ old('clock_in') }}" required></div>
<div class="field"><label>Clock out</label><input type="time" name="clock_out" value="{{ old('clock_out') }}" required></div>
<div class="field"><label>Photo evidence</label><input type="file" name="photo" accept="image/*"></div>
<div class="field"><label>Latitude</label><input type="number" step="any" name="latitude" value="{{ old('latitude') }}"></div>
<div class="field"><label>Longitude</label><input type="number" step="any" name="longitude" value="{{ old('longitude') }}"></div>
</div><div class="form-actions"><button class="btn btn-ghost" type="button" id="capture-location">Capture location</button><button class="btn btn-primary" type="submit">Submit time log</button></div><p id="location-status" class="gps-note"></p>
</form>
@else
<p class="notice">Time logs are available after a placement is assigned.</p>
@endif
</section>
<section class="card"><div class="card-head"><h2>Time Log Registry</h2></div><div class="table-wrap"><table><thead><tr><th>Date</th><th>Time</th><th>Hours</th><th>Status</th><th>Review note</th><th>Evidence</th></tr></thead><tbody>@forelse($timeLogs as $log)<tr><td>{{ $log->work_date->format('M j, Y') }}</td><td>{{ substr($log->clock_in,0,5) }}–{{ substr($log->clock_out,0,5) }}</td><td>{{ $log->hours }}</td><td>{{ ucfirst($log->status) }}</td><td>{{ $log->remarks ?: '—' }}</td><td>@if($log->photo_path)<a href="{{ route('time-logs.evidence',$log) }}">View photo</a>@elseif($log->latitude !== null){{ $log->latitude }}, {{ $log->longitude }}@else —@endif</td></tr>@empty<tr><td colspan="6" class="muted">No time logs submitted.</td></tr>@endforelse</tbody></table></div></section>
<script>const b=document.getElementById('capture-location'),s=document.getElementById('location-status');b?.addEventListener('click',()=>{if(!navigator.geolocation){s.textContent='Location unavailable.';return}navigator.geolocation.getCurrentPosition(p=>{document.querySelector('[name=latitude]').value=p.coords.latitude.toFixed(7);document.querySelector('[name=longitude]').value=p.coords.longitude.toFixed(7);s.textContent='Location captured.'},()=>s.textContent='Location could not be captured.')});</script>
@endsection

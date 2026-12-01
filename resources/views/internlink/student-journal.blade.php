@extends('layouts.dashboard')
@section('title','Weekly Journal | InternLink')
@section('dashboard-nav')
<a href="{{ url('/student') }}">Dashboard</a><a href="{{ route('student.time-logs') }}">Time Logs</a><a class="active" href="{{ route('student.journal') }}">Journal</a><a href="{{ route('student.documents') }}">Documents</a><a href="{{ route('student.profile') }}">Profile</a><a href="{{ route('student.messages') }}">Messages</a>
@endsection
@section('content')
<section class="hero"><h1>Weekly Journal</h1><p class="muted">Week of {{ $journal?->week_start?->format('M j') ?? now()->startOfWeek()->format('M j') }}. Reflect on your tasks and what you learned.</p></section>
<section class="card"><div class="card-head"><h2>Journal editor</h2></div>
<form method="POST" action="{{ route('journals.store') }}" enctype="multipart/form-data">
@csrf
<div class="form2">
<div class="field"><label>Week starting</label><input type="date" name="week_start" value="{{ old('week_start',$journal?->week_start?->toDateString() ?? now()->startOfWeek()->toDateString()) }}" required></div>
<div class="field"><label>Current status</label><input value="{{ ucfirst($journal?->status ?? 'New') }}" readonly></div>
<div class="field" style="grid-column:span 2"><label>Summary</label><textarea name="content" rows="12" maxlength="20000" required>{{ old('content',$journal?->content) }}</textarea></div>
@if (! $journal || in_array($journal->status,['draft','returned'],true))
<div class="field journal-picture-upload" style="grid-column:span 2"><label for="journal-picture">Picture (optional)</label><input id="journal-picture" type="file" name="picture" accept=".jpg,.jpeg,.jfif,.png,.bmp,.gif,.webp,.avif,.heic,.heif"><small>JPG, JPEG, JFIF, PNG, BMP, GIF, WebP, AVIF, HEIC, or HEIF. Maximum 50 MB.</small></div>
@endif
</div>
@if ($journal?->picture_path)
<div class="journal-picture-preview">
    <span class="muted">Attached picture</span>
    <a href="{{ route('journals.picture', $journal) }}" target="_blank" rel="noopener">
        <img src="{{ route('journals.picture', $journal) }}" alt="Picture attached to this weekly journal">
    </a>
</div>
@endif
@if ($journal?->remarks)
<p class="notice">Reviewer note: {{ $journal->remarks }}</p>
@endif
@if (! $journal || in_array($journal->status,['draft','returned'],true))
<div class="form-actions"><button class="btn btn-ghost" name="action" value="draft">Save draft</button><button class="btn btn-primary" name="action" value="submit">Submit journal</button></div>
@else
<p class="notice">This journal is read-only until returned.</p>
@endif
</form></section>
<section class="card"><div class="card-head"><h2>Entries</h2></div><ul class="record-list">@forelse($journals as $entry)<li>Week of {{ $entry->week_start->format('M j, Y') }} — {{ ucfirst($entry->status) }}@if(in_array($entry->status,['draft','returned'],true)) — <a href="{{ url('/student/journal?journal_id='.$entry->id) }}">Edit</a>@endif</li>@empty<li>No previous journals.</li>@endforelse</ul></section>
@endsection

@extends('layouts.dashboard')
@section('title','Documents | InternLink')
@section('dashboard-nav')
<a href="{{ url('/student') }}">Dashboard</a><a href="{{ route('student.time-logs') }}">Time Logs</a><a href="{{ route('student.journal') }}">Journal</a><a class="active" href="{{ route('student.documents') }}">Documents</a><a href="{{ route('student.profile') }}">Profile</a><a href="{{ route('student.messages') }}">Messages</a>
@endsection
@section('content')
<section class="hero"><h1>Documents</h1><p class="muted">Upload SIT requirements for coordinator or supervisor review.</p></section>
<section class="card"><div class="card-head"><h2>Upload requirement</h2></div><form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data">@csrf<div class="form2"><div class="field"><label>Document type</label><select name="document_type" required><option value="">Select a document</option>@foreach(['MOA','Liability waiver','Resume','SIT clearance','Endorsement letter','Other'] as $type)<option value="{{ $type }}">{{ $type }}</option>@endforeach</select></div><div class="field"><label>File</label><input type="file" name="document" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required></div></div><div class="form-actions"><button class="btn btn-primary" type="submit">Upload document</button></div></form></section>
<section class="card"><div class="card-head"><h2>Document registry</h2></div><div class="table-wrap"><table><thead><tr><th>Document</th><th>File</th><th>Status</th><th>Review note</th><th></th></tr></thead><tbody>@forelse($documents as $document)<tr><td>{{ $document->document_type }}</td><td>{{ $document->original_name }}</td><td>{{ ucfirst($document->status) }}</td><td>{{ $document->remarks ?: '—' }}</td><td><a href="{{ route('documents.download',$document) }}">Download</a></td></tr>@empty<tr><td colspan="5" class="muted">No documents uploaded.</td></tr>@endforelse</tbody></table></div></section>
@endsection

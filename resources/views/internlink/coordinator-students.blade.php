@extends('layouts.dashboard')
@section('title','People | InternLink')
@section('dashboard-nav')
<a href="{{ url('/coordinator') }}">Dashboard</a><a class="active" href="{{ route('coordinator.students') }}">People</a><a href="{{ route('coordinator.required-hours') }}">Required Hours</a><a href="{{ route('coordinator.document-review') }}">Document Review</a><a href="{{ route('coordinator.ojt-report') }}">OJT Report</a><a href="{{ route('coordinator.profile') }}">Profile</a><a href="{{ route('coordinator.messages') }}">Messages</a>
@endsection
@section('content')
<section class="hero"><h1>My Students</h1><p class="muted">Assigned SIT students, host company, supervisor, and deployment status.</p></section>
<section class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Student</th><th>Program</th><th>Company</th><th>Supervisor</th><th>Deployment status</th><th>Hours</th><th>Class</th></tr></thead>
            <tbody>
                @forelse ($students as $student)
                    @php($deploymentStatus = $student->placement?->status === 'active' ? 'Deployed' : ($student->placement ? ucfirst($student->placement->status) : 'Not deployed'))
                    <tr>
                        <td><span class="av">{{ collect(explode(' ', $student->name))->map(fn ($part) => substr($part, 0, 1))->take(2)->implode('') }}</span>{{ $student->name }}</td>
                        <td>{{ $student->program?->name ?: 'Not selected' }}</td>
                        <td>{{ $student->placement?->company_name ?: 'Not assigned' }}</td>
                        <td>{{ $student->placement?->supervisor?->name ?: 'Not assigned' }}</td>
                        <td><span class="pill-sm {{ $student->placement?->status === 'active' ? 'on' : '' }}">{{ $deploymentStatus }}</span></td>
                        <td>{{ number_format((float) $student->timeLogs()->where('status', 'approved')->sum('hours'), 1) }}</td>
                        <td>{{ $student->classes->first()?->name ?: 'Not assigned' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">No students match your coordination scope.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
<section class="card">
    <div class="card-head"><h2>My Classes</h2></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Class</th><th>Program</th><th>Students</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse ($classes as $class)
                    <tr>
                        <td>{{ $class->name }}</td>
                        <td>{{ $class->program->name }}</td>
                        <td>{{ $class->students->count() }}</td>
                        <td>
                            <a class="btn btn-primary btn-sm" href="{{ route('coordinator.classes.show', $class) }}">View class list</a>
                            <a class="btn btn-ghost btn-sm" href="{{ route('coordinator.classes.edit', $class) }}">Edit class</a>
                            <form method="POST" action="{{ route('coordinator.classes.destroy', $class) }}" style="display:inline" onsubmit="return confirm('Delete this class? Student accounts and their records will be retained.');">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-ghost btn-sm" type="submit">Delete class</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">No classes created yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
<section class="card"><div class="card-head"><h2>Create a class</h2></div>@if($programs->isNotEmpty())<form method="POST" action="{{ route('coordinator-classes.store') }}">@csrf<div class="form2"><div class="field"><label>Program</label><select id="class-program" name="program_id" required><option value="">Select a program</option>@foreach($programs as $program)<option value="{{ $program->id }}">{{ $program->name }}</option>@endforeach</select></div><div class="field"><label>Class name</label><input type="text" name="name" maxlength="100" required></div></div><fieldset class="class-roster"><legend>Choose students</legend><div class="class-student-options">@foreach($classCandidates as $student)<label class="class-student-option" data-program-id="{{ $student->program_id }}"><input type="checkbox" name="student_ids[]" value="{{ $student->id }}"><span>{{ $student->name }} — {{ $student->program->name }}</span></label>@endforeach</div></fieldset><div class="form-actions"><button class="btn btn-primary">Create class</button></div></form>@else<p class="notice">Select at least one program in your profile.</p>@endif</section>
<script>const p=document.getElementById('class-program'),o=[...document.querySelectorAll('.class-student-option')];function f(){o.forEach(x=>{const m=p?.value&&x.dataset.programId===p.value;x.hidden=!m;x.querySelector('input').disabled=!m;if(!m)x.querySelector('input').checked=false})}p?.addEventListener('change',f);f()</script>
@endsection

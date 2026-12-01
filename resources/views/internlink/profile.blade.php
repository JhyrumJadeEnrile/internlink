@extends('layouts.dashboard')

@section('title', 'Profile | InternLink')

@section('dashboard-nav')
    <a href="{{ url('/' . $user->role) }}">Dashboard</a>
    @if ($user->role === 'student')
        <a href="{{ route('student.time-logs') }}">Time Logs</a>
        <a href="{{ route('student.journal') }}">Journal</a>
        <a href="{{ route('student.documents') }}">Documents</a>
    @elseif ($user->role === 'coordinator')
        <a href="{{ route('coordinator.students') }}">People</a>
        <a href="{{ route('coordinator.required-hours') }}">Required Hours</a>
        <a href="{{ route('coordinator.document-review') }}">Document Review</a>
    @else
        <a href="{{ route('supervisor.approvals') }}">Approvals</a>
        <a href="{{ route('supervisor.company') }}">Company</a>
    @endif
    @if (in_array($user->role, ['student', 'coordinator', 'supervisor'], true))
        <a class="active" href="{{ route($user->role . '.profile') }}">Profile</a>
    @else
        <a class="active" href="{{ route('profile.edit') }}">Profile</a>
    @endif
    @if (in_array($user->role, ['student', 'coordinator', 'supervisor'], true))
        <a href="{{ route($user->role . '.messages') }}">Messages</a>
    @else
        <a href="{{ url('/admin') }}">Messages</a>
    @endif
@endsection

@section('content')
<section class="hero">
    <h1>Profile</h1>
</section>

<section class="pf">
    <aside class="pf-card pf-left">
        <div class="pf-banner">
            <span class="pf-verified">✓ Verified</span>
            <div class="pf-avatar">
                {{ collect(explode(' ', $user->name))->map(fn ($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('') }}
            </div>
        </div>
        <div class="pf-name">
            <h2>{{ $user->name }}</h2>
            <span class="pf-tag">{{ ucfirst($user->role) }}</span>
        </div>
        <div class="pf-label">{{ $user->role === 'student' ? 'Program' : ($user->role === 'coordinator' ? 'Coordinated programs' : 'Company') }}</div>
        <div class="pf-chips">
            @if ($user->role === 'student')
                <span class="pf-chip alt">{{ $user->program?->name ?: 'Program not selected' }}</span>
            @elseif ($user->role === 'coordinator')
                @forelse ($programs as $program)
                    @if (in_array($program->id, $selectedProgramIds))
                        <span class="pf-chip alt">{{ $program->name }}</span>
                    @endif
                @empty
                    <span class="pf-chip">No programs selected</span>
                @endforelse
            @else
                <span class="pf-chip alt">{{ $user->company_name ?: 'Company not set' }}</span>
                <span class="pf-chip">{{ $user->department ?: 'Department not set' }}</span>
            @endif
        </div>
        <div class="pf-two">
            <div class="pf-tile"><span>Email</span><b>{{ $user->email }}</b></div>
            <div class="pf-tile"><span>Account type</span><b>{{ ucfirst($user->role) }}</b></div>
        </div>
    </aside>

    <div class="pf-right">
        <form method="POST" action="{{ route('profile.update') }}" class="pf-card">
            @csrf
            @method('PATCH')
            <div class="pf-card-t">Account details</div>
            <div class="form2">
                <div class="field">
                    <label>Full name</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="255" required>
                </div>
                <div class="field">
                    <label>Email address</label>
                    <input type="email" value="{{ $user->email }}" readonly>
                </div>

                @if ($user->role === 'student')
                    <div class="field" style="grid-column:span 2">
                        <label>Program</label>
                        <select name="program_id" required>
                            <option value="">Select your program</option>
                            @foreach ($programs as $program)
                                <option value="{{ $program->id }}" @selected(old('program_id', $user->program_id) == $program->id)>{{ $program->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @elseif ($user->role === 'supervisor')
                    <div class="field"><label>Company department</label><input type="text" name="department" value="{{ old('department', $user->department) }}" maxlength="100" required></div>
                    <div class="field"><label>Company name</label><input type="text" name="company_name" value="{{ old('company_name', $user->company_name) }}" maxlength="255" required></div>
                @endif
            </div>

            @if ($user->role === 'coordinator')
                <fieldset class="profile-programs">
                    <legend>Programs you coordinate</legend>
                    @foreach ($programs as $program)
                        <label class="program-option">
                            <input type="checkbox" name="program_ids[]" value="{{ $program->id }}" @checked(in_array($program->id, old('program_ids', $selectedProgramIds)))>
                            <span>{{ $program->name }}</span>
                        </label>
                    @endforeach
                </fieldset>
            @endif

            <div class="form-actions">
                <a class="btn btn-ghost" href="{{ url('/' . $user->role) }}">Cancel</a>
                <button class="btn btn-primary" type="submit">Save changes</button>
            </div>
        </form>
    </div>
</section>
@endsection

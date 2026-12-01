@extends('layouts.dashboard')

@section('title', 'Admin Dashboard | InternLink')

@section('content')
<section class="page-heading">
    <p class="eyebrow">Admin dashboard</p>
    <h1>Welcome, {{ $user->name }}</h1>
    <p>Accounts currently stored in the InternLink database.</p>
</section>

<section class="card">
    <div class="card-heading"><div><h2>Assign a placement</h2><p>Choose the student, coordinator, and supervisor for the placement.</p></div></div>
    <form method="POST" action="{{ route('placements.store') }}">
        @csrf
        <div class="form-grid">
            <label>Student
                <select id="placement-student" name="student_id" required>
                    <option value="">Select a student</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}" data-coordinators="{{ $student->classes->pluck('coordinator_id')->join(',') }}" @selected(old('student_id') == $student->id)>{{ $student->name }}{{ $student->program ? ' — ' . $student->program->name : '' }}</option>
                    @endforeach
                </select>
            </label>
            <label>Company, department, and supervisor
                <select name="supervisor_id" required>
                    <option value="">Select a registered company department</option>
                    @foreach ($supervisors as $supervisor)
                        <option value="{{ $supervisor->id }}" @selected(old('supervisor_id') == $supervisor->id)>{{ $supervisor->company_name }} — {{ $supervisor->department }} ({{ $supervisor->name }})</option>
                    @endforeach
                </select>
            </label>
            <label>Coordinator
                <select id="placement-coordinator" name="coordinator_id" required>
                    <option value="">Select a coordinator</option>
                    @foreach ($coordinators as $coordinator)
                        <option value="{{ $coordinator->id }}" @selected(old('coordinator_id') == $coordinator->id)>{{ $coordinator->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Required hours<input type="number" name="required_hours" min="1" max="65535" value="{{ old('required_hours', 300) }}" required></label>
        </div>
        <div class="form-actions"><button class="button" type="submit">Save placement</button></div>
    </form>
</section>

<section class="card">
    <div class="card-heading">
        <div>
            <h2>Account directory</h2>
            <p>{{ $users->count() }} {{ $users->count() === 1 ? 'account' : 'accounts' }}</p>
        </div>
        <a class="button button-secondary" href="{{ route('profile.edit') }}">Edit profile</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Name</th><th>Email</th><th>Role</th><th>Program / Company department</th><th>Class / Company</th></tr>
            </thead>
            <tbody>
                @forelse ($users as $account)
                    <tr>
                        <td>{{ $account->name }}</td>
                        <td><a href="mailto:{{ $account->email }}">{{ $account->email }}</a></td>
                        <td>{{ ucfirst($account->role) }}</td>
                        <td>{{ $account->program?->name ?: ($account->role === 'coordinator' ? ($account->programs->pluck('name')->join(', ') ?: 'No programs selected') : ($account->department ?: 'Not provided')) }}</td>
                        <td>{{ $account->role === 'student' ? ($account->classes->first()?->name ?: 'Not assigned') : ($account->company_name ?: 'Not provided') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">No accounts have been registered.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="card">
    <div class="card-heading"><div><h2>Placements</h2><p>Current student, coordinator, and supervisor assignments.</p></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Student</th><th>Coordinator</th><th>Supervisor</th><th>Company</th><th>Company department</th><th>Required hours</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($placements as $placement)
                    <tr><td>{{ $placement->student->name }}</td><td>{{ $placement->coordinator->name }}</td><td>{{ $placement->supervisor->name }}</td><td>{{ $placement->company_name }}</td><td>{{ $placement->company_department ?: 'Not provided' }}</td><td>{{ $placement->required_hours }}</td><td>{{ ucfirst($placement->status) }}</td></tr>
                @empty
                    <tr><td colspan="7" class="empty">No placements have been assigned.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<script>
    const placementCoordinator = document.getElementById('placement-coordinator');
    const placementStudent = document.getElementById('placement-student');

    function filterPlacementStudents() {
        const coordinatorId = placementCoordinator?.value;

        [...(placementStudent?.options ?? [])].forEach((option) => {
            if (!option.value) {
                return;
            }

            const allowedCoordinatorIds = (option.dataset.coordinators ?? '').split(',');
            const eligible = coordinatorId && allowedCoordinatorIds.includes(coordinatorId);
            option.hidden = !eligible;
            option.disabled = !eligible;

            if (!eligible && option.selected) {
                placementStudent.value = '';
            }
        });
    }

    placementCoordinator?.addEventListener('change', filterPlacementStudents);
    filterPlacementStudents();
</script>

<section class="card">
    <div class="card-heading"><div><h2>Time-log review</h2></div></div>
    @include('internlink.partials.time-logs', ['timeLogs' => $timeLogs])
</section>

<section class="card">
    <div class="card-heading"><div><h2>Document review</h2></div></div>
    @include('internlink.partials.document-review', ['documents' => $documents])
</section>

<section class="card">
    <div class="card-heading"><div><h2>Journal review</h2></div></div>
    @include('internlink.partials.journal-review', ['journals' => $journals])
</section>

@include('internlink.partials.messages')
@endsection

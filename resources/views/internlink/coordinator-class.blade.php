@extends('layouts.dashboard')

@section('title', $coordinatorClass->name.' | InternLink')

@section('dashboard-nav')
    <a href="{{ url('/coordinator') }}">Dashboard</a>
    <a class="active" href="{{ route('coordinator.students') }}">People</a>
    <a href="{{ route('coordinator.required-hours') }}">Required Hours</a>
    <a href="{{ route('coordinator.document-review') }}">Document Review</a>
    <a href="{{ route('coordinator.ojt-report') }}">OJT Report</a>
    <a href="{{ route('coordinator.profile') }}">Profile</a>
    <a href="{{ route('coordinator.messages') }}">Messages</a>
@endsection

@section('content')
    @php
        $weekdayNames = [
            1 => 'Monday',
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday',
            7 => 'Sunday',
        ];
    @endphp

    <section class="hero">
        <h1>{{ $coordinatorClass->name }}</h1>
        <p class="muted">{{ $coordinatorClass->program->name }} — {{ $coordinatorClass->students->count() }} students</p>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Class list</h2>
            <div>
                <a class="btn btn-ghost btn-sm" href="{{ route('coordinator.students') }}">Back to people</a>
                <a class="btn btn-primary btn-sm" href="{{ route('coordinator.classes.edit', $coordinatorClass) }}">Edit class</a>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Student</th><th>Email</th><th>Deployment status</th><th>Company</th><th>Supervisor</th></tr></thead>
                <tbody>
                    @forelse ($coordinatorClass->students->sortBy('name') as $student)
                        @php($deploymentStatus = $student->placement?->status === 'active' ? 'Deployed' : ($student->placement ? ucfirst($student->placement->status) : 'Not deployed'))
                        <tr>
                            <td>{{ $student->name }}</td>
                            <td>{{ $student->email }}</td>
                            <td><span class="pill-sm {{ $student->placement?->status === 'active' ? 'on' : '' }}">{{ $deploymentStatus }}</span></td>
                            <td>{{ $student->placement?->company_name ?: '—' }}</td>
                            <td>{{ $student->placement?->supervisor?->name ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">No students are enrolled in this class.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Assign a student</h2>
        </div>
        @if ($classCandidates->isNotEmpty())
            <form method="POST" action="{{ route('coordinator.classes.students.store', $coordinatorClass) }}">
                @csrf
                <div class="form2">
                    <div class="field">
                        <label for="class-student-assignment">Eligible unassigned student</label>
                        <select id="class-student-assignment" name="student_id" required>
                            <option value="">Select a student</option>
                            @foreach ($classCandidates as $candidate)
                                <option value="{{ $candidate->id }}" @selected(old('student_id') == $candidate->id)>
                                    {{ $candidate->name }} — {{ $candidate->email }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <p class="muted">Only unassigned students in {{ $coordinatorClass->program->name }} who are within your coordination scope are listed.</p>
                <div class="form-actions"><button class="btn btn-primary" type="submit">Assign student</button></div>
            </form>
        @else
            <p class="notice">There are no eligible unassigned students for this class.</p>
        @endif
    </section>

    <section class="card">
        <div class="card-head class-schedule-heading">
            <div>
                <h2>Weekly class schedule</h2>
                <p class="muted">These sessions repeat each week and appear on enrolled students’ calendars.</p>
            </div>
            <button class="btn btn-primary btn-sm" type="button" data-class-schedule-create>Add schedule</button>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Day</th><th>Session</th><th>Time</th><th>Location</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse ($coordinatorClass->schedules as $classSchedule)
                        <tr>
                            <td>{{ $weekdayNames[$classSchedule->weekday] }}</td>
                            <td>{{ $classSchedule->title }}</td>
                            <td>{{ substr($classSchedule->start_time, 0, 5) }}–{{ substr($classSchedule->end_time, 0, 5) }}</td>
                            <td>{{ $classSchedule->location ?: '—' }}</td>
                            <td class="class-schedule-actions">
                                <button
                                    class="btn btn-ghost btn-sm"
                                    type="button"
                                    data-class-schedule-edit
                                    data-schedule-id="{{ $classSchedule->id }}"
                                    data-update-url="{{ route('coordinator.classes.schedules.update', [$coordinatorClass, $classSchedule]) }}"
                                    data-title="{{ $classSchedule->title }}"
                                    data-weekday="{{ $classSchedule->weekday }}"
                                    data-start-time="{{ substr($classSchedule->start_time, 0, 5) }}"
                                    data-end-time="{{ substr($classSchedule->end_time, 0, 5) }}"
                                    data-location="{{ $classSchedule->location }}"
                                >Edit</button>
                                <form method="POST" action="{{ route('coordinator.classes.schedules.destroy', [$coordinatorClass, $classSchedule]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-ghost btn-sm" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">No weekly sessions have been added to this class.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <dialog
        class="schedule-dialog"
        id="class-schedule-dialog"
        data-open="{{ $errors->hasAny(['title', 'weekday', 'start_time', 'end_time', 'location']) ? 'true' : 'false' }}"
        aria-labelledby="class-schedule-dialog-title"
    >
        <form method="POST" action="{{ route('coordinator.classes.schedules.store', $coordinatorClass) }}" class="schedule-dialog-form" id="class-schedule-form">
            @csrf
            <input id="class-schedule-id" type="hidden" name="schedule_id" value="{{ old('schedule_id') }}">
            <div class="schedule-dialog-heading">
                <h2 id="class-schedule-dialog-title">Add weekly session</h2>
                <button class="schedule-dialog-close" type="button" data-class-schedule-close aria-label="Close">×</button>
            </div>
            <div class="field">
                <label for="class-schedule-title">Session name</label>
                <input id="class-schedule-title" type="text" name="title" maxlength="100" value="{{ old('title') }}" required>
            </div>
            <div class="class-schedule-form-grid">
                <div class="field">
                    <label for="class-schedule-weekday">Day</label>
                    <select id="class-schedule-weekday" name="weekday" required>
                        @foreach ($weekdayNames as $weekday => $weekdayName)
                            <option value="{{ $weekday }}" @selected((int) old('weekday', 1) === $weekday)>{{ $weekdayName }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="class-schedule-location">Location (optional)</label>
                    <input id="class-schedule-location" type="text" name="location" maxlength="150" value="{{ old('location') }}">
                </div>
                <div class="field">
                    <label for="class-schedule-start">Starts</label>
                    <input id="class-schedule-start" type="time" name="start_time" min="06:00" max="20:59" value="{{ old('start_time') }}" required>
                </div>
                <div class="field">
                    <label for="class-schedule-end">Ends</label>
                    <input id="class-schedule-end" type="time" name="end_time" min="06:00" max="20:59" value="{{ old('end_time') }}" required>
                </div>
            </div>
            <p class="muted" style="font-size:12px">Session times must be between 6:00 AM and 8:59 PM.</p>
            <div class="schedule-dialog-actions">
                <button class="btn btn-ghost" type="button" data-class-schedule-close>Cancel</button>
                <button class="btn btn-primary" type="submit">Save schedule</button>
            </div>
        </form>
    </dialog>

    <script>
        const classScheduleDialog = document.getElementById('class-schedule-dialog');
        const classScheduleForm = document.getElementById('class-schedule-form');
        const classScheduleId = document.getElementById('class-schedule-id');
        const classScheduleTitle = document.getElementById('class-schedule-title');
        const classScheduleWeekday = document.getElementById('class-schedule-weekday');
        const classScheduleStart = document.getElementById('class-schedule-start');
        const classScheduleEnd = document.getElementById('class-schedule-end');
        const classScheduleLocation = document.getElementById('class-schedule-location');
        const classScheduleHeading = document.getElementById('class-schedule-dialog-title');
        const createScheduleUrl = @json(route('coordinator.classes.schedules.store', $coordinatorClass));

        const setClassScheduleMethod = (method) => {
            let methodInput = classScheduleForm.querySelector('input[name="_method"]');

            if (!method) {
                methodInput?.remove();

                return;
            }

            if (!methodInput) {
                methodInput = document.createElement('input');
                methodInput.type = 'hidden';
                methodInput.name = '_method';
                classScheduleForm.append(methodInput);
            }

            methodInput.value = method;
        };

        const configureClassScheduleEdit = (button, populateFields = true) => {
            classScheduleForm.action = button.dataset.updateUrl;
            setClassScheduleMethod('PUT');
            classScheduleId.value = button.dataset.scheduleId;
            classScheduleHeading.textContent = 'Edit weekly session';

            if (populateFields) {
                classScheduleTitle.value = button.dataset.title;
                classScheduleWeekday.value = button.dataset.weekday;
                classScheduleStart.value = button.dataset.startTime;
                classScheduleEnd.value = button.dataset.endTime;
                classScheduleLocation.value = button.dataset.location;
            }

            classScheduleDialog.showModal();
            classScheduleTitle.focus();
        };

        document.querySelectorAll('[data-class-schedule-create]').forEach((button) => {
            button.addEventListener('click', () => {
                classScheduleForm.action = createScheduleUrl;
                setClassScheduleMethod(null);
                classScheduleId.value = '';
                classScheduleHeading.textContent = 'Add weekly session';
                classScheduleTitle.value = '';
                classScheduleWeekday.value = '1';
                classScheduleStart.value = '';
                classScheduleEnd.value = '';
                classScheduleLocation.value = '';
                classScheduleDialog.showModal();
                classScheduleTitle.focus();
            });
        });

        document.querySelectorAll('[data-class-schedule-edit]').forEach((button) => {
            button.addEventListener('click', () => configureClassScheduleEdit(button));
        });

        document.querySelectorAll('[data-class-schedule-close]').forEach((button) => {
            button.addEventListener('click', () => classScheduleDialog.close());
        });

        classScheduleDialog.addEventListener('click', (event) => {
            if (event.target === classScheduleDialog) {
                classScheduleDialog.close();
            }
        });

        if (classScheduleDialog.dataset.open === 'true') {
            const previousScheduleId = classScheduleId.value;
            const previousScheduleButton = Array.from(document.querySelectorAll('[data-class-schedule-edit]'))
                .find((button) => button.dataset.scheduleId === previousScheduleId);

            if (previousScheduleButton) {
                configureClassScheduleEdit(previousScheduleButton, false);
            } else {
                classScheduleForm.action = createScheduleUrl;
                setClassScheduleMethod(null);
                classScheduleDialog.showModal();
            }
        }
    </script>
@endsection

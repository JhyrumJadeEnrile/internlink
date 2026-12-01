@extends('layouts.dashboard')

@section('title', 'Edit '.$coordinatorClass->name.' | InternLink')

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
    <section class="hero">
        <h1>Edit {{ $coordinatorClass->name }}</h1>
        <p class="muted">{{ $coordinatorClass->program->name }}</p>
    </section>

    <section class="card">
        <form method="POST" action="{{ route('coordinator.classes.update', $coordinatorClass) }}">
            @csrf
            @method('PUT')
            <div class="field">
                <label for="class-name">Class name</label>
                <input id="class-name" type="text" name="name" maxlength="100" value="{{ old('name', $coordinatorClass->name) }}" required>
            </div>
            <fieldset class="class-roster">
                <legend>Student roster</legend>
                <div class="class-student-options">
                    @forelse ($classCandidates as $student)
                        <label class="class-student-option">
                            <input type="checkbox" name="student_ids[]" value="{{ $student->id }}" @checked(in_array($student->id, (array) old('student_ids', $coordinatorClass->students->modelKeys())))>
                            <span>{{ $student->name }}</span>
                        </label>
                    @empty
                        <p class="muted">No eligible students are available for this class.</p>
                    @endforelse
                </div>
            </fieldset>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Save changes</button>
                <a class="btn btn-ghost" href="{{ route('coordinator.classes.show', $coordinatorClass) }}">Cancel</a>
            </div>
        </form>
    </section>
@endsection

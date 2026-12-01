@extends('layouts.dashboard')

@section('title', 'Student Dashboard | InternLink')

@section('dashboard-nav')
    <a class="active" href="{{ url('/student') }}">Dashboard</a>
    <a href="{{ route('student.time-logs') }}">Time Logs</a>
    <a href="{{ route('student.journal') }}">Journal</a>
    <a href="{{ route('student.documents') }}">Documents</a>
    <a href="{{ route('student.profile') }}">Profile</a>
    <a href="{{ route('student.messages') }}">Messages</a>
@endsection

@section('content')
@php
    $requiredHours = (float) ($placement?->required_hours ?? 300);
    $approvedPercent = $requiredHours > 0 ? (int) round(min(100, $approvedHours / $requiredHours * 100)) : 0;
    $hoursLeft = max(0, $requiredHours - (float) $approvedHours);
    $doneDocuments = $documents->where('status', 'approved')->count();
@endphp

<section class="hero" id="overview">
    <h1>Welcome in,</h1>
    <div class="hero-row">
        <div class="metrics">
            <div class="metric">
                <div class="m-top"><span class="m-label">Checklist</span><span class="m-pct">{{ $doneDocuments ? min(100, (int) round($doneDocuments / 8 * 100)) : 0 }}%</span></div>
                <div class="m-track"><div class="m-fill dark" style="width:{{ $doneDocuments ? min(100, (int) round($doneDocuments / 8 * 100)) : 0 }}%"></div></div>
                <div class="m-sub">{{ $doneDocuments }} of 8 items completed</div>
            </div>
            <div class="metric">
                <div class="m-top"><span class="m-label">Training hours</span><span class="m-pct">{{ $approvedPercent }}%</span></div>
                <div class="m-track"><div class="m-fill" style="width:{{ $approvedPercent }}%"></div></div>
                <div class="m-sub">{{ number_format((float) $approvedHours, 1) }} of {{ number_format($requiredHours, 0) }} hours verified</div>
            </div>
            <div class="metric">
                <div class="m-top"><span class="m-label">Journal</span><span class="m-pct">{{ $journals->count() ? (int) round($journals->whereIn('status', ['submitted', 'approved'])->count() / max(1, $journals->count()) * 100) : 0 }}%</span></div>
                <div class="m-track"><div class="m-fill soft" style="width:{{ $journals->count() ? (int) round($journals->whereIn('status', ['submitted', 'approved'])->count() / max(1, $journals->count()) * 100) : 0 }}%"></div></div>
                <div class="m-sub">{{ $journals->whereIn('status', ['submitted', 'approved'])->count() }} weeks submitted, {{ $journals->where('status', 'draft')->count() }} draft</div>
            </div>
        </div>
        <div class="bignums">
            <div class="bignum"><div class="ico">Hours rendered</div><div class="n">{{ number_format((float) $approvedHours, 0) }}</div></div>
            <div class="bignum"><div class="ico">Hours left</div><div class="n">{{ number_format($hoursLeft, 0) }}</div></div>
            <div class="bignum"><div class="ico">Checklist</div><div class="n">{{ $doneDocuments }}/8</div></div>
        </div>
    </div>
</section>

<section class="grid c-main">
    <div class="card profile" id="student-profile">
        <div class="initials">{{ collect(explode(' ', $user->name))->map(fn ($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('') }}</div>
        <a class="photo-btn" href="{{ route('profile.edit') }}">Change profile</a>
        <div class="foot">
            <div>
                <span class="tag-line">SIT student</span>
                <b>{{ $user->name }}</b>
                <small>{{ $program?->name ?: 'Program not selected' }}</small>
            </div>
            <span class="glasspill">{{ $placement?->company_name ?: 'Not assigned' }}</span>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2>Progress</h2>
            <a class="round" title="Open time logs" href="#time-logs">↗</a>
        </div>
        @php $weeklyGoalPercent = min(100, (int) round($approvedHours / 40 * 100)); @endphp
        <div class="wk-hero">
            <div class="wk-ring">
                <svg width="150" height="150" viewBox="0 0 150 150" aria-hidden="true">
                    <circle cx="75" cy="75" r="60" fill="none" stroke="rgba(255,255,255,.7)" stroke-width="12"/>
                    <circle cx="75" cy="75" r="60" fill="none" stroke="#5AB4E5" stroke-width="12" stroke-linecap="round" stroke-dasharray="377" stroke-dashoffset="{{ 377 * (1 - $weeklyGoalPercent / 100) }}" transform="rotate(-90 75 75)"/>
                </svg>
                <div class="wk-center">
                    <div class="wk-num">{{ number_format((float) $approvedHours, 1) }}<span>h</span></div>
                    <div class="wk-sub">of 40 h</div>
                </div>
            </div>
            <div class="wk-facts">
                <div><span class="wk-k">{{ $weeklyGoalPercent }}%</span><span class="wk-v">weekly goal reached</span></div>
                <div><span class="wk-k">{{ $timeLogs->where('status', 'approved')->where('hours', '>=', 8)->count() }}</span><span class="wk-v">days at the 8 h goal</span></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div><h2>Time logs</h2><div class="muted" style="font-size:12px;margin-top:3px">Latest entries</div></div>
            <a class="round" title="Open time logs" href="#time-logs">↗</a>
        </div>
        <div class="log-list">
            @forelse ($timeLogs->take(3) as $log)
                <div class="log-row">
                    <div class="log-ico">◷</div>
                    <div class="log-main">
                        <div class="log-date">{{ $log->work_date->format('M j, Y') }}</div>
                        <div class="log-meta">{{ substr($log->clock_in, 0, 5) }} to {{ substr($log->clock_out, 0, 5) }}<span class="dot-sep">•</span>{{ number_format((float) $log->hours, 1) }} h</div>
                    </div>
                    <span class="log-status s-{{ $log->status }}">{{ ucfirst($log->status) }}</span>
                </div>
            @empty
                <p class="muted">No time logs submitted.</p>
            @endforelse
        </div>
        <div class="log-foot"><span class="muted" style="font-size:12px">{{ $timeLogs->count() }} entries this training period</span><a class="btn btn-primary btn-sm" href="{{ route('student.time-logs') }}">Open time logs</a></div>
    </div>

    <div class="card dark-panel" id="deployment-checklist" style="grid-row:span 2">
        <div class="card-head">
            <h2>Deployment checklist</h2>
            <div style="font-size:30px;font-weight:600">{{ $doneDocuments }}/8</div>
        </div>
        <div class="muted" style="font-size:12px;margin:-6px 0 14px">Your coordinator is notified automatically when all items are complete.</div>
        <div class="list">
            @foreach ([
                ['Memorandum of Agreement (MOA)', 'Signed by company and TUP-Taguig'],
                ['Liability waiver', 'Signed by student and parent or guardian'],
                ['Resume', 'Latest version, PDF format'],
                ['SIT clearance', 'Released by the SIT coordinator'],
                ['Endorsement letter', 'From the College of Education and Science'],
                ['Company acceptance', 'Host company confirmation'],
                ['Orientation attendance', 'Pre-deployment briefing'],
                ['Health and safety form', 'Required before the first time log'],
            ] as $index => $item)
                <div class="item {{ $index < $doneDocuments ? 'done' : '' }}">
                    <div class="ck">{{ $index < $doneDocuments ? '✓' : '○' }}</div>
                    <div class="txt">{{ $item[0] }}<small>{{ $item[1] }}</small></div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="card span-2">
        <div class="acc open">
            <button class="acc-head" type="button" onclick="this.parentElement.classList.toggle('open')">Requirements and documents<span class="chev">⌄</span></button>
            <div class="acc-body">Upload your MOA, waiver, resume, and clearance from the Documents tab. Status is shown for each file.</div>
        </div>
        <div class="acc"><button class="acc-head" type="button" onclick="this.parentElement.classList.toggle('open')">Host company<span class="chev">⌄</span></button><div class="acc-body">{{ $placement?->company_name ?: 'Not assigned' }}<br>Supervisor: {{ $placement?->supervisor->name ?: 'Not assigned' }}</div></div>
        <div class="acc"><button class="acc-head" type="button" onclick="this.parentElement.classList.toggle('open')">Hours summary<span class="chev">⌄</span></button><div class="acc-body">{{ number_format((float) $approvedHours, 1) }} of {{ number_format($requiredHours, 0) }} required hours verified. {{ number_format($hoursLeft, 0) }} hours remaining.</div></div>
        <div class="acc"><button class="acc-head" type="button" onclick="this.parentElement.classList.toggle('open')">Evaluation<span class="chev">⌄</span></button><div class="acc-body">Your supervisor evaluates your competencies at the end of the training period.</div></div>
    </div>

    <div class="card span-2">
        @php
            $defaultScheduleNoteDate = $today->toDateString() >= $scheduleWeekStart->toDateString()
                && $today->toDateString() <= $scheduleWeekEnd->toDateString()
                ? $today->toDateString()
                : $scheduleWeekStart->toDateString();
            $noteTextBySlot = $scheduleNotes->mapWithKeys(fn ($scheduleNote) => [
                $scheduleNote->scheduled_for->toDateString().'|'.$scheduleNote->scheduled_time => $scheduleNote->note,
            ]);
            $oldScheduleNoteDate = old('scheduled_for', $defaultScheduleNoteDate);
            $oldScheduleNoteTime = old('scheduled_time', 'all-day');
            $initialScheduleNote = $scheduleNotes->get($oldScheduleNoteDate.'|'.$oldScheduleNoteTime)?->note;
        @endphp
        <div class="cal-top">
            <div>
                <h2>Weekly schedule</h2>
                <p class="muted">
                    @if ($enrolledClass)
                        {{ $enrolledClass->name }} class times repeat every week.
                    @else
                        Class times will appear here when you are assigned to a class.
                    @endif
                    Today is highlighted. Scroll vertically to view 8:00 AM to 8:00 PM.
                </p>
            </div>
            <div class="schedule-calendar-actions">
                <button
                    class="btn btn-primary btn-sm"
                    type="button"
                    data-schedule-note-open
                    data-date="{{ $defaultScheduleNoteDate }}"
                    data-time="all-day"
                    data-note="{{ $scheduleNotes->get($defaultScheduleNoteDate.'|all-day')?->note }}"
                >Add personal note</button>
                <nav class="schedule-week-nav" aria-label="Schedule weeks">
                    <a class="pill-sm" href="{{ route('student.dashboard', ['week' => $scheduleWeekStart->copy()->subWeek()->toDateString()]) }}">Previous week</a>
                    <span class="pill-sm on">{{ $scheduleWeekStart->format('M j') }} – {{ $scheduleWeekEnd->format('M j, Y') }}</span>
                    <a class="pill-sm" href="{{ route('student.dashboard', ['week' => $scheduleWeekStart->copy()->addWeek()->toDateString()]) }}">Next week</a>
                    @if ($scheduleWeekStart->toDateString() !== $currentWeekStart->toDateString())
                        <a class="pill-sm" href="{{ route('student.dashboard', ['week' => $currentWeekStart->toDateString()]) }}">Current week</a>
                    @endif
                </nav>
            </div>
        </div>
        <div
            class="schedule-calendar"
            role="region"
            aria-label="Weekly schedule calendar, scroll to view 8 AM to 8 PM"
            tabindex="0"
        >
            <div class="weekly-calendar-grid">
                <div class="calendar-corner" aria-hidden="true"></div>
                @foreach (range(0, 6) as $dayOffset)
                    @php
                        $scheduleDate = $scheduleWeekStart->copy()->addDays($dayOffset);
                        $dateKey = $scheduleDate->toDateString();
                        $isToday = $dateKey === $today->toDateString();
                    @endphp
                    <div class="calendar-day-heading{{ $isToday ? ' is-today' : '' }}" @if ($isToday) aria-current="date" @endif>
                        <h3>{{ $scheduleDate->format('D') }}</h3>
                        <time datetime="{{ $dateKey }}">{{ $scheduleDate->format('M j') }}</time>
                        @if ($isToday)
                            <span class="pill-sm on">Today</span>
                        @endif
                    </div>
                @endforeach

                <div class="calendar-hour-label">All day</div>
                @foreach (range(0, 6) as $dayOffset)
                    @php
                        $scheduleDate = $scheduleWeekStart->copy()->addDays($dayOffset);
                        $dateKey = $scheduleDate->toDateString();
                        $isToday = $dateKey === $today->toDateString();
                        $personalNote = $scheduleNotes->get($dateKey.'|all-day');
                    @endphp
                    <div class="calendar-slot calendar-all-day-slot{{ $isToday ? ' is-today' : '' }}" role="group" aria-label="{{ $scheduleDate->format('l, M j') }} personal note">
                        @if ($personalNote)
                            <div class="calendar-note">
                                <p>{{ $personalNote->note }}</p>
                                <button
                                    class="calendar-note-trigger"
                                    type="button"
                                    data-schedule-note-open
                                    data-date="{{ $dateKey }}"
                                    data-time="all-day"
                                    data-note="{{ $personalNote->note }}"
                                >Edit note</button>
                            </div>
                        @else
                            <button
                                class="calendar-note-trigger"
                                type="button"
                                data-schedule-note-open
                                data-date="{{ $dateKey }}"
                                data-time="all-day"
                                data-note=""
                            >+ Add note</button>
                        @endif
                    </div>
                @endforeach

                @foreach ($calendarHours as $hour)
                    <div class="calendar-hour-label">{{ sprintf('%02d:00', $hour) }}</div>
                    @foreach (range(0, 6) as $dayOffset)
                        @php
                            $scheduleDate = $scheduleWeekStart->copy()->addDays($dayOffset);
                            $dateKey = $scheduleDate->toDateString();
                            $isToday = $scheduleDate->toDateString() === $today->toDateString();
                            $slotTime = sprintf('%02d:00', $hour);
                            $slotNote = $scheduleNotes->get($dateKey.'|'.$slotTime);
                            $daySchedules = $enrolledClass
                                ? $enrolledClass->schedules
                                    ->where('weekday', $scheduleDate->dayOfWeekIso)
                                    ->filter(fn ($classSchedule) => (int) substr($classSchedule->start_time, 0, 2) === $hour)
                                : collect();
                        @endphp
                        <div class="calendar-slot{{ $isToday ? ' is-today' : '' }}" role="group" aria-label="{{ $scheduleDate->format('l, M j') }} at {{ sprintf('%02d:00', $hour) }}">
                            @foreach ($daySchedules as $classSchedule)
                                <article class="calendar-event">
                                    <strong>{{ $classSchedule->title }}</strong>
                                    <time>{{ substr($classSchedule->start_time, 0, 5) }}–{{ substr($classSchedule->end_time, 0, 5) }}</time>
                                    <small>
                                        {{ $enrolledClass->name }}
                                        @if ($classSchedule->location)
                                            <span aria-hidden="true">·</span> {{ $classSchedule->location }}
                                        @endif
                                    </small>
                                </article>
                            @endforeach
                            @if ($slotNote)
                                <div class="calendar-note">
                                    <p>{{ $slotNote->note }}</p>
                                    <button
                                        class="calendar-note-trigger"
                                        type="button"
                                        data-schedule-note-open
                                        data-date="{{ $dateKey }}"
                                        data-time="{{ $slotTime }}"
                                        data-note="{{ $slotNote->note }}"
                                    >Edit note</button>
                                </div>
                            @else
                                <button
                                    class="calendar-note-trigger"
                                    type="button"
                                    data-schedule-note-open
                                    data-date="{{ $dateKey }}"
                                    data-time="{{ $slotTime }}"
                                    data-note=""
                                >+ Add note</button>
                            @endif
                        </div>
                    @endforeach
                @endforeach
            </div>
        </div>
    </div>
</section>

<dialog
    class="schedule-dialog"
    id="schedule-note-dialog"
    data-open="{{ $errors->hasAny(['note', 'scheduled_for', 'scheduled_time', 'week_start']) ? 'true' : 'false' }}"
    aria-labelledby="schedule-note-dialog-title"
>
    <form method="POST" action="{{ route('student.schedule-notes.store') }}" class="schedule-dialog-form">
        @csrf
        <input type="hidden" name="week_start" value="{{ $scheduleWeekStart->toDateString() }}">
        <div class="schedule-dialog-heading">
            <h2 id="schedule-note-dialog-title">Personal schedule note</h2>
            <button class="schedule-dialog-close" type="button" data-schedule-note-close aria-label="Close">×</button>
        </div>
        <div class="field">
            <label for="schedule-note-date">Day</label>
            <select id="schedule-note-date" name="scheduled_for" required>
                @foreach (range(0, 6) as $dayOffset)
                    @php($scheduleDate = $scheduleWeekStart->copy()->addDays($dayOffset))
                    @php($dateKey = $scheduleDate->toDateString())
                    <option
                        value="{{ $dateKey }}"
                        @selected(old('scheduled_for', $defaultScheduleNoteDate) === $dateKey)
                    >{{ $scheduleDate->format('l, M j') }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="schedule-note-time">Time</label>
            <select id="schedule-note-time" name="scheduled_time" required>
                <option value="all-day" @selected($oldScheduleNoteTime === 'all-day')>All day</option>
                @foreach ($calendarHours as $hour)
                    @php($scheduleTime = sprintf('%02d:00', $hour))
                    <option value="{{ $scheduleTime }}" @selected($oldScheduleNoteTime === $scheduleTime)>{{ $scheduleTime }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="schedule-note-text">Note</label>
            <textarea id="schedule-note-text" name="note" rows="4" maxlength="1000" placeholder="Add a note for this day and time...">{{ old('note', $initialScheduleNote) }}</textarea>
        </div>
        <p class="muted schedule-dialog-hint">Leave the note blank and save to clear it.</p>
        <div class="schedule-dialog-actions">
            <button class="btn btn-ghost" type="button" data-schedule-note-close>Cancel</button>
            <button class="btn btn-primary" type="submit">Save note</button>
        </div>
    </form>
</dialog>

<script>
    const scheduleNoteDialog = document.getElementById('schedule-note-dialog');
    const scheduleNoteDate = document.getElementById('schedule-note-date');
    const scheduleNoteTime = document.getElementById('schedule-note-time');
    const scheduleNoteText = document.getElementById('schedule-note-text');
    const scheduleNotesBySlot = @json($noteTextBySlot);

    document.querySelectorAll('[data-schedule-note-open]').forEach((button) => {
        button.addEventListener('click', () => {
            scheduleNoteDate.value = button.dataset.date;
            scheduleNoteTime.value = button.dataset.time || 'all-day';
            scheduleNoteText.value = button.dataset.note || '';
            scheduleNoteDialog.showModal();
            scheduleNoteText.focus();
        });
    });

    const updateScheduleNoteText = () => {
        const time = scheduleNoteTime.value;
        scheduleNoteText.value = scheduleNotesBySlot[`${scheduleNoteDate.value}|${time}`] || '';
    };

    scheduleNoteDate.addEventListener('change', updateScheduleNoteText);
    scheduleNoteTime.addEventListener('change', updateScheduleNoteText);

    document.querySelectorAll('[data-schedule-note-close]').forEach((button) => {
        button.addEventListener('click', () => scheduleNoteDialog.close());
    });

    scheduleNoteDialog.addEventListener('click', (event) => {
        if (event.target === scheduleNoteDialog) {
            scheduleNoteDialog.close();
        }
    });

    if (scheduleNoteDialog.dataset.open === 'true') {
        scheduleNoteDialog.showModal();
    }
</script>

@endsection

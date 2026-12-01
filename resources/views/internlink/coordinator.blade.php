@extends('layouts.dashboard')

@section('title', 'Coordinator Dashboard | InternLink')

@section('dashboard-nav')
    <a class="active" href="{{ url('/coordinator') }}">Dashboard</a>
    <a href="{{ route('coordinator.students') }}">People</a>
    <a href="{{ route('coordinator.required-hours') }}">Required Hours</a>
    <a href="{{ route('coordinator.document-review') }}">Document Review</a>
    <a href="{{ route('coordinator.ojt-report') }}">OJT Report</a>
    <a href="{{ route('coordinator.profile') }}">Profile</a>
    <a href="{{ route('coordinator.messages') }}">Messages</a>
@endsection

@section('content')
@php
    $approvedPlacementHours = $placements->sum(fn ($placement) => $placement->timeLogs->where('status', 'approved')->sum('hours'));
    $requiredPlacementHours = $placements->sum('required_hours');
    $pendingReviews = $timeLogs->where('status', 'pending')->count() + $documents->where('status', 'pending')->count() + $journals->where('status', 'submitted')->count();
@endphp

<section class="hero" id="overview">
    <h1>Welcome in,</h1>
    <div class="hero-row">
        <div class="metrics">
            <div class="metric"><div class="m-top"><span class="m-label">Managed students</span><span class="m-pct">{{ $students->count() }}</span></div><div class="m-track"><div class="m-fill dark" style="width:100%"></div></div><div class="m-sub">Students in your coordinated programs</div></div>
            <div class="metric"><div class="m-top"><span class="m-label">Active placements</span><span class="m-pct">{{ $placements->count() }}</span></div><div class="m-track"><div class="m-fill" style="width:{{ $students->count() ? min(100, round($placements->count() / $students->count() * 100)) : 0 }}%"></div></div><div class="m-sub">Managed placement records</div></div>
            <div class="metric"><div class="m-top"><span class="m-label">Needs review</span><span class="m-pct">{{ $pendingReviews }}</span></div><div class="m-track"><div class="m-fill soft" style="width:{{ min(100, $pendingReviews * 10) }}%"></div></div><div class="m-sub">Time logs, documents, and journals</div></div>
        </div>
        <div class="bignums">
            <div class="bignum"><div class="ico">Students</div><div class="n">{{ $students->count() }}</div></div>
            <div class="bignum"><div class="ico">Classes</div><div class="n">{{ $classes->count() }}</div></div>
            <div class="bignum"><div class="ico">Hours verified</div><div class="n">{{ number_format((float) $approvedPlacementHours, 0) }}</div></div>
        </div>
    </div>
</section>

<section class="grid c-main">
    <div class="card profile" id="coordinator-profile">
        <div class="initials">{{ collect(explode(' ', $user->name))->map(fn ($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('') }}</div>
        <a class="photo-btn" href="{{ route('profile.edit') }}">Edit profile</a>
        <div class="foot"><div><span class="tag-line">SIT coordinator</span><b>{{ $user->name }}</b><small>{{ $programs->pluck('name')->implode(', ') ?: 'No programs selected' }}</small></div><span class="glasspill">{{ $classes->count() }} classes</span></div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Document activity</h2><a class="round" href="{{ route('coordinator.document-review') }}">↗</a></div>
        @php $documentsReceived = $documents->count(); @endphp
        <div style="display:flex;gap:18px;align-items:flex-end;margin-bottom:4px"><div class="big-num">{{ $documentsReceived }}</div><div class="muted" style="font-size:12px;line-height:1.4;padding-bottom:6px">Documents received<br>for review</div></div>
        <div class="bc">
            <div class="muted" style="font-size:12px;margin:8px 0">Daily documents: {{ $documentActivity->first()['date']->format('M j') }} to {{ $documentActivity->last()['date']->format('M j') }}</div>
            <div class="bc-area">
            @foreach ($documentActivity as $bar)
                <div class="bc-col {{ $bar['is_today'] ? 'hi' : '' }}" role="img" aria-label="{{ $bar['aria_label'] }}"><span class="bc-val">{{ $bar['count'] }}</span><div class="bc-bar" style="height:{{ $bar['count'] ? min(170, 28 + $bar['count'] * 24) : 0 }}px"></div></div>
            @endforeach
            </div>
            <div class="bc-days">
                @foreach ($documentActivity as $bar)
                    <span @if ($bar['is_today']) class="today" aria-current="date" @endif title="{{ $bar['date']->format('l, F j, Y') }}">{{ $bar['is_today'] ? 'Today' : $bar['date']->format('D j') }}</span>
                @endforeach
            </div>
        </div>
    </div>

    @php $placementPercent = $requiredPlacementHours > 0 ? (int) round($approvedPlacementHours / $requiredPlacementHours * 100) : 0; @endphp
    <div class="card">
        <div class="card-head"><h2>Deployment readiness</h2><a class="round" href="{{ route('coordinator.required-hours') }}">↗</a></div>
        <div class="ring"><svg width="220" height="220" viewBox="0 0 220 220"><circle cx="110" cy="110" r="92" fill="none" stroke="#E0F2FE" stroke-width="14"/><circle cx="110" cy="110" r="92" fill="none" stroke="#0EA5E9" stroke-width="14" stroke-linecap="round" stroke-dasharray="578" stroke-dashoffset="{{ 578 * (1 - min(100, $placementPercent) / 100) }}" transform="rotate(-90 110 110)"/></svg><div class="center"><div class="clock">{{ $placementPercent }}%</div><div class="muted">{{ $placements->count() }} placements</div></div></div>
    </div>

    <div class="card dark-panel" style="grid-row:span 2">
        <div class="card-head"><h2>Needs attention</h2><div style="font-size:30px;font-weight:600">{{ $pendingReviews }}</div></div>
        <div class="muted" style="font-size:12px;margin:-6px 0 14px">Workflow items not yet resolved.</div>
        <div class="list">
            @forelse ($students->take(6) as $student)
                <div class="item"><div class="ck">{{ $student->classes->first()?->students_count ?? '—' }}</div><div class="txt">{{ $student->name }}<small>{{ $student->placement?->company_name ?: 'Not assigned' }}</small></div><span class="badge {{ $student->placement ? 'ok' : 'warn' }}">{{ $student->placement ? 'Assigned' : 'Pending' }}</span></div>
            @empty
                <div class="muted">No students available.</div>
            @endforelse
        </div>
    </div>

    <div class="card span-2">
        <div class="acc open"><button class="acc-head" type="button" onclick="this.parentElement.classList.toggle('open')">Automatic alerts<span class="chev">⌄</span></button><div class="acc-body">Students with completed internship requirements are ready for deployment review.</div></div>
        <div class="acc"><button class="acc-head" type="button" onclick="this.parentElement.classList.toggle('open')">Document reviews<span class="chev">⌄</span></button><div class="acc-body">{{ $documents->where('status','pending')->count() }} documents waiting for review.</div></div>
        <div class="acc"><button class="acc-head" type="button" onclick="this.parentElement.classList.toggle('open')">Hours verification<span class="chev">⌄</span></button><div class="acc-body">{{ $placementPercent }}% of required placement hours are approved.</div></div>
    </div>
</section>

@endsection

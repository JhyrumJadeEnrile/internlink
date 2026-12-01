@extends('layouts.dashboard')

@section('title', 'Supervisor Dashboard | InternLink')

@section('dashboard-nav')
    <a class="active" href="{{ url('/supervisor') }}">Dashboard</a>
    <a href="{{ route('supervisor.approvals') }}">Approvals</a>
    <a href="{{ route('supervisor.company') }}">Company</a>
    <a href="{{ route('supervisor.profile') }}">Profile</a>
    <a href="{{ route('supervisor.messages') }}">Messages</a>
@endsection

@section('content')
@php
    $allLogs = $placements->flatMap(fn ($placement) => $placement->timeLogs);
    $approvedLogs = $allLogs->where('status', 'approved');
    $pendingLogs = $allLogs->where('status', 'pending');
    $approvedHours = $approvedLogs->sum('hours');
    $requiredHours = $placements->sum('required_hours');
    $approvedPercent = $requiredHours > 0 ? (int) round($approvedHours / $requiredHours * 100) : 0;
@endphp

<section class="hero" id="overview">
    <h1>Welcome in,</h1>
    <div class="hero-row">
        <div class="metrics">
            <div class="metric"><div class="m-top"><span class="m-label">Logs approved</span><span class="m-pct">{{ $allLogs->count() ? (int) round($approvedLogs->count() / $allLogs->count() * 100) : 0 }}%</span></div><div class="m-track"><div class="m-fill dark" style="width:{{ $allLogs->count() ? (int) round($approvedLogs->count() / $allLogs->count() * 100) : 0 }}%"></div></div><div class="m-sub">{{ $approvedLogs->count() }} of {{ $allLogs->count() }} logs</div></div>
            <div class="metric"><div class="m-top"><span class="m-label">Hours verified</span><span class="m-pct">{{ $approvedPercent }}%</span></div><div class="m-track"><div class="m-fill" style="width:{{ $approvedPercent }}%"></div></div><div class="m-sub">{{ number_format((float) $approvedHours, 1) }} of {{ number_format((float) $requiredHours, 0) }} hours</div></div>
            <div class="metric"><div class="m-top"><span class="m-label">Trainees assigned</span><span class="m-pct">{{ $placements->count() }}</span></div><div class="m-track"><div class="m-fill soft" style="width:100%"></div></div><div class="m-sub">{{ $placements->count() }} active placement records</div></div>
        </div>
        <div class="bignums">
            <div class="bignum"><div class="ico">Trainees</div><div class="n">{{ $placements->count() }}</div></div>
            <div class="bignum"><div class="ico">To approve</div><div class="n">{{ $pendingLogs->count() }}</div></div>
            <div class="bignum"><div class="ico">Hours</div><div class="n">{{ number_format((float) $approvedHours, 0) }}</div></div>
        </div>
    </div>
</section>

<section class="grid c-main">
    <div class="card profile" id="supervisor-profile">
        <div class="initials">{{ collect(explode(' ', $user->name))->map(fn ($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('') }}</div>
        <a class="photo-btn" href="{{ route('profile.edit') }}">Edit profile</a>
        <div class="foot"><div><span class="tag-line">SIT supervisor</span><b>{{ $user->name }}</b><small>{{ $user->email }}</small></div><span class="glasspill">{{ $user->company_name ?: 'Company not set' }}</span></div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Log activity</h2><a class="round" href="#approvals">↗</a></div>
        <div style="display:flex;gap:18px;align-items:flex-end;margin-bottom:4px"><div class="big-num">{{ $allLogs->count() }}</div><div class="muted" style="font-size:12px;line-height:1.4;padding-bottom:6px">Logs submitted<br>for review</div></div>
        <div class="bc"><div class="bc-area">
            @foreach ([['M',$allLogs->where('work_date','>=',now()->subDays(7))->count()],['T',$approvedLogs->count()],['W',$pendingLogs->count()],['T',$allLogs->where('status','returned')->count()],['F',$allLogs->count()],['S',0],['S',0]] as $index => $bar)
                <div class="bc-col {{ $index === 2 ? 'hi' : '' }}"><span class="bc-val">{{ $bar[1] }}</span><div class="bc-bar" style="height:{{ min(170, 28 + $bar[1] * 24) }}px"></div></div>
            @endforeach
        </div><div class="bc-days">@foreach(['M','T','W','T','F','S','S'] as $day)<span>{{ $day }}</span>@endforeach</div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Hours verified</h2><a class="round" href="#approvals">↗</a></div>
        <div class="ring"><svg width="220" height="220" viewBox="0 0 220 220"><circle cx="110" cy="110" r="92" fill="none" stroke="#E0F2FE" stroke-width="14"/><circle cx="110" cy="110" r="92" fill="none" stroke="#0EA5E9" stroke-width="14" stroke-linecap="round" stroke-dasharray="578" stroke-dashoffset="{{ 578 * (1 - min(100, $approvedPercent) / 100) }}" transform="rotate(-90 110 110)"/></svg><div class="center"><div class="clock">{{ $approvedPercent }}%</div><div class="muted">{{ number_format((float) $approvedHours, 1) }} of {{ number_format((float) $requiredHours, 0) }} hours</div></div></div>
    </div>

    <div class="card dark-panel" style="grid-row:span 2" id="approvals">
        <div class="card-head"><h2>Logs to approve</h2><div style="font-size:30px;font-weight:600">{{ $pendingLogs->count() }}</div></div>
        <div class="muted" style="font-size:12px;margin:-6px 0 14px">GPS and photo stamped entries waiting for your decision.</div>
        <div class="list">
            @forelse ($pendingLogs->take(6) as $log)
                <div class="item"><div class="ck">◷</div><div class="txt">{{ $log->work_date->format('M j, Y') }}<small>{{ number_format((float) $log->hours, 1) }} h · {{ $log->latitude !== null ? 'Location captured' : 'No location' }}</small></div></div>
            @empty
                <div class="muted">Nothing to approve.</div>
            @endforelse
        </div>
    </div>

    <div class="card span-2">
        <div class="acc open"><button class="acc-head" type="button" onclick="this.parentElement.classList.toggle('open')">Trainees<span class="chev">⌄</span></button><div class="acc-body"><table><tbody>@forelse($placements as $placement)<tr><td style="padding:6px 0">{{ $placement->student->name }}</td><td style="padding:6px 0">{{ number_format((float) $placement->timeLogs->where('status','approved')->sum('hours'),1) }}/{{ $placement->required_hours }} h</td></tr>@empty<tr><td>No assigned trainees.</td></tr>@endforelse</tbody></table></div></div>
        <div class="acc"><button class="acc-head" type="button" onclick="this.parentElement.classList.toggle('open')">Journals<span class="chev">⌄</span></button><div class="acc-body">{{ $journals->where('status','submitted')->count() }} journal entries await review.</div></div>
        <div class="acc"><button class="acc-head" type="button" onclick="this.parentElement.classList.toggle('open')">Company profile<span class="chev">⌄</span></button><div class="acc-body">{{ $user->company_name ?: 'Company not set' }} · {{ $user->department ?: 'Department not set' }}.</div></div>
        <div class="acc"><button class="acc-head" type="button" onclick="this.parentElement.classList.toggle('open')">Returned logs<span class="chev">⌄</span></button><div class="acc-body">Entries with invalid worksite details must be returned with a clear review remark.</div></div>
    </div>
</section>

<section class="card" id="company-profile">
    <div class="card-head"><div><h2>Company Profile</h2><div class="muted">Information saved on your account.</div></div><a class="btn btn-primary" href="{{ route('profile.edit') }}">Edit profile</a></div>
    <dl class="details"><div><dt>Company name</dt><dd>{{ $user->company_name ?: 'Not provided' }}</dd></div><div><dt>Company department</dt><dd>{{ $user->department ?: 'Not provided' }}</dd></div><div><dt>Supervisor</dt><dd>{{ $user->name }}</dd></div><div><dt>Contact email</dt><dd>{{ $user->email }}</dd></div></dl>
</section>

<section class="card" id="trainee-review">
    <div class="card-head"><div><h2>Assigned Trainees</h2><div class="muted">{{ $placements->count() }} active placement records</div></div></div>
    @forelse ($placements as $placement)
        <div class="subsection">
            <h3>{{ $placement->student->name }}</h3>
            <p>{{ $placement->company_name }} · {{ $placement->company_department ?: 'Company department not provided' }} · {{ number_format((float) $placement->timeLogs->where('status','approved')->sum('hours'),1) }}/{{ $placement->required_hours }} approved hours</p>
            <div class="table-wrap"><table><thead><tr><th>Date</th><th>Time</th><th>Hours</th><th>Status</th><th>Evidence</th><th>Action</th></tr></thead><tbody>
                @forelse ($placement->timeLogs as $log)
                    <tr><td>{{ $log->work_date->format('M j, Y') }}</td><td>{{ substr($log->clock_in,0,5) }}–{{ substr($log->clock_out,0,5) }}</td><td>{{ $log->hours }}</td><td>{{ ucfirst($log->status) }}@if($log->remarks) — {{ $log->remarks }}@endif</td><td>@if($log->photo_path)<a href="{{ route('time-logs.evidence',$log) }}">View photo</a>@elseif($log->latitude !== null){{ $log->latitude }}, {{ $log->longitude }}@else —@endif</td><td>@if($log->status === 'pending')<form method="POST" action="{{ route('time-logs.review',$log) }}" class="inline-review">@csrf @method('PATCH')<input name="remarks" maxlength="2000" placeholder="Required if returned"><button class="btn-approve" name="status" value="approved">Approve</button><button class="btn-return" name="status" value="returned">Return</button></form>@endif</td></tr>
                @empty<tr><td colspan="6" class="muted">No time logs submitted.</td></tr>@endforelse
            </tbody></table></div>
        </div>
    @empty
        <p class="notice">No coordinator has assigned trainees to your account.</p>
    @endforelse
</section>

<section class="card" id="document-review"><div class="card-head"><h2>Document Review</h2></div>@include('internlink.partials.document-review', ['documents' => $documents])</section>
<section class="card" id="journal-review"><div class="card-head"><h2>Journal Review</h2></div>@include('internlink.partials.journal-review', ['journals' => $journals])</section>
@include('internlink.partials.messages')
@endsection

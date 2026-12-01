<div class="table-wrap">
    <table>
        <thead><tr><th>Student</th><th>Date</th><th>Time</th><th>Hours</th><th>Status</th><th>Evidence</th><th>Action</th></tr></thead>
        <tbody>
            @forelse ($timeLogs as $log)
                <tr>
                    <td>{{ $log->student->name }}</td>
                    <td>{{ $log->work_date->format('M j, Y') }}</td>
                    <td>{{ substr($log->clock_in, 0, 5) }}–{{ substr($log->clock_out, 0, 5) }}</td>
                    <td>{{ $log->hours }}</td>
                    <td>{{ ucfirst($log->status) }}</td>
                    <td>@if($log->photo_path)<a href="{{ route('time-logs.evidence', $log) }}">View photo</a>@elseif($log->latitude !== null && $log->longitude !== null){{ $log->latitude }}, {{ $log->longitude }}@else — @endif</td>
                    <td>
                        @if ($log->status === 'pending')
                            <form method="POST" action="{{ route('time-logs.review', $log) }}" class="inline-review">
                                @csrf @method('PATCH')
                                <input name="remarks" maxlength="2000" placeholder="Required if returned">
                                <button class="button button-small" name="status" value="approved">Approve</button>
                                <button class="button button-small button-danger" name="status" value="returned">Return</button>
                            </form>
                        @else
                            {{ $log->remarks ?: '—' }}
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">No time logs are waiting for review.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

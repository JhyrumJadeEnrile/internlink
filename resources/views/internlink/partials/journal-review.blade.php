<div class="table-wrap">
    <table>
        <thead><tr><th>Student</th><th>Week starting</th><th>Journal</th><th>Status</th><th>Review</th></tr></thead>
        <tbody>
            @forelse ($journals as $journal)
                <tr>
                    <td>{{ $journal->student->name }}</td>
                    <td>{{ $journal->week_start->format('M j, Y') }}</td>
                    <td class="journal-content">
                        {{ $journal->content }}
                        @if ($journal->picture_path)
                            <a class="journal-picture-review" href="{{ route('journals.picture', $journal) }}" target="_blank" rel="noopener">Preview attached picture</a>
                        @endif
                    </td>
                    <td>{{ ucfirst($journal->status) }} @if($journal->remarks) — {{ $journal->remarks }} @endif</td>
                    <td>
                        @if ($journal->status === 'submitted')
                            <form method="POST" action="{{ route('journals.review', $journal) }}" class="inline-review">
                                @csrf @method('PATCH')
                                <input name="remarks" maxlength="2000" placeholder="Required if returned">
                                <button class="button button-small" name="status" value="approved">Approve</button>
                                <button class="button button-small button-danger" name="status" value="returned">Return</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">No journals submitted for review.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

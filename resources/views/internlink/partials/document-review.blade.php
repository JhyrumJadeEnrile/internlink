<div class="table-wrap">
    <table>
        <thead><tr><th>Student</th><th>Document</th><th>File</th><th>Status</th><th>Review</th></tr></thead>
        <tbody>
            @forelse ($documents as $document)
                <tr>
                    <td>{{ $document->student->name }}</td>
                    <td>{{ $document->document_type }}</td>
                    <td>
                        <div>{{ $document->original_name }}</div>
                        @if (in_array(strtolower(pathinfo($document->file_path, PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png'], true))
                            <a class="btn btn-primary btn-sm" href="{{ route('documents.preview', $document) }}" target="_blank" rel="noopener">Preview</a>
                        @else
                            <span class="muted">Preview unavailable</span>
                        @endif
                        <a class="btn btn-ghost btn-sm" href="{{ route('documents.download', $document) }}">Download</a>
                    </td>
                    <td>{{ ucfirst($document->status) }} @if($document->remarks) — {{ $document->remarks }} @endif</td>
                    <td>
                        @if ($document->status === 'pending')
                            <form method="POST" action="{{ route('documents.review', $document) }}" class="inline-review">
                                @csrf @method('PATCH')
                                <input name="remarks" maxlength="2000" placeholder="Required if returned">
                                <button class="button button-small" name="status" value="approved">Approve</button>
                                <button class="button button-small button-danger" name="status" value="returned">Return</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">No documents submitted for review.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

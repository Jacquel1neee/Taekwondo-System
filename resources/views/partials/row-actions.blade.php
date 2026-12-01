<div class="d-flex gap-1 justify-content-end">
    <a href="{{ $edit }}" class="btn btn-sm btn-outline-primary" aria-label="Edit"><i class="bi bi-pencil"></i></a>
    <form method="POST" action="{{ $delete }}" onsubmit="return confirm('{{ $confirm ?? 'Delete this record?' }}')">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete"><i class="bi bi-trash"></i></button>
    </form>
</div>

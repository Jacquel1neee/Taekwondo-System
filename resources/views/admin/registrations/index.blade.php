@extends('layouts.admin')
@section('title', 'Registration review')
@section('content')
    @include('partials.page-header', ['icon' => 'bi-clipboard-check-fill', 'title' => 'Registration review'])
    <div class="card"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Athlete</th><th>Club</th><th>Tournament</th><th>Category</th><th>Guardian consent</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse ($entries as $entry)
                    <tr>
                        <td>{{ $entry->athlete->full_name }}<br><span class="small text-body-secondary">{{ ucfirst($entry->athlete->gender) }} · {{ $entry->athlete->dob->format('Y-m-d') }} · {{ $entry->athlete->belt_level }}</span></td>
                        <td>{{ $entry->athlete->club->name }}</td>
                        <td>{{ $entry->tournament->name }}</td>
                        <td>{{ $entry->category?->name ?? '—' }}@if ($entry->registered_weight) · {{ $entry->registered_weight }} kg @endif</td>
                        <td>{{ $entry->guardian_consented_at ? 'Self-declared: '.$entry->guardian_name.' · '.$entry->guardian_consented_at->format('Y-m-d H:i') : '—' }}</td>
                        <td><div class="d-flex gap-2">
                            <form method="POST" action="{{ route('admin.entries.approve', $entry) }}">@csrf
                                <button class="btn btn-sm btn-outline-success" type="submit">Approve</button>
                            </form>
                            <form method="POST" action="{{ route('admin.entries.reject', $entry) }}" onsubmit="const r = prompt('Reason for rejection?'); if (!r) return false; this.reject_reason.value = r;">@csrf
                                <input type="hidden" name="reject_reason">
                                <button class="btn btn-sm btn-outline-warning" type="submit">Reject</button>
                            </form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-body-secondary py-4">No registrations awaiting review.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
    <div class="mt-3">{{ $entries->links() }}</div>
@endsection

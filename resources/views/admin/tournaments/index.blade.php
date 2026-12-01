@extends('layouts.admin')
@section('title', 'Tournaments')
@section('content')
    @include('partials.page-header', ['icon' => 'bi-trophy-fill', 'title' => 'Tournaments', 'action' => ['url' => route('admin.tournaments.create'), 'label' => 'New tournament']])
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Name</th><th>Venue</th><th>Dates</th><th>Organizer</th><th>Status</th><th class="text-center">Categories</th><th class="text-center">Entries</th><th></th></tr></thead>
                <tbody>
                @forelse ($tournaments as $t)
                    <tr>
                        <td class="fw-semibold">{{ $t->name }}</td>
                        <td>{{ $t->venue }}</td>
                        <td class="text-nowrap">{{ $t->start_date->format('d M Y') }} – {{ $t->end_date->format('d M Y') }}</td>
                        <td>{{ $t->organizer }}</td>
                        <td><span class="badge text-bg-{{ ['draft' => 'secondary', 'registration_open' => 'info', 'running' => 'success', 'completed' => 'warning'][$t->status] ?? 'secondary' }}">{{ $t->statusLabel() }}</span></td>
                        <td class="text-center">{{ $t->categories_count }}</td>
                        <td class="text-center">{{ $t->entries_count }}</td>
                        <td>@include('partials.row-actions', ['edit' => route('admin.tournaments.edit', $t), 'delete' => route('admin.tournaments.destroy', $t)])</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-body-secondary py-4">No tournaments yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

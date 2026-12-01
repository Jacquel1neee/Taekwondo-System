@extends('layouts.admin')
@section('title', 'Rings')
@section('content')
    @include('partials.page-header', ['icon' => 'bi-grid-3x3-gap-fill', 'title' => 'Rings', 'action' => ['url' => route('admin.rings.create'), 'label' => 'Add ring']])
    <div class="card"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Ring</th><th>Tournament</th><th>Discipline</th><th>Chef</th><th class="text-center">Matches</th><th></th></tr></thead>
            <tbody>
            @forelse ($rings as $ring)
                <tr>
                    <td class="fw-semibold"><a href="{{ route('admin.rings.show', $ring) }}" class="link-light">{{ $ring->name }}</a></td>
                    <td>{{ $ring->tournament?->name ?? '—' }}</td>
                    <td>{{ \App\Http\Controllers\Admin\RingController::DISCIPLINES[$ring->discipline] ?? '—' }}</td>
                    <td>{{ $ring->chef?->name ?? '—' }}</td>
                    <td class="text-center">{{ $ring->bouts_count }}</td>
                    <td>@include('partials.row-actions', ['edit' => route('admin.rings.edit', $ring), 'delete' => route('admin.rings.destroy', $ring), 'confirm' => 'Delete this ring?'])</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-body-secondary py-4">No rings yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
@endsection

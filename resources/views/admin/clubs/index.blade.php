@extends('layouts.admin')
@section('title', 'Clubs')
@section('content')
    @include('partials.page-header', ['icon' => 'bi-building', 'title' => 'Clubs', 'action' => ['url' => route('admin.clubs.create'), 'label' => 'New club']])
    <div class="card"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Club</th><th>Country</th><th>Contact</th><th>Status</th><th class="text-center">Coaches</th><th class="text-center">Athletes</th><th></th></tr></thead>
            <tbody>
            @forelse ($clubs as $club)
                <tr>
                    <td class="fw-semibold">{{ $club->name }}</td>
                    <td>{{ $club->country }}</td>
                    <td class="small">{{ $club->contact_name }}<div class="text-body-secondary">{{ $club->phone }} {{ $club->email }}</div></td>
                    <td><span class="badge text-bg-{{ $club->status === 'active' ? 'success' : 'secondary' }}">{{ \App\Models\Club::STATUSES[$club->status] ?? $club->status }}</span></td>
                    <td class="text-center">{{ $club->coaches_count }}</td>
                    <td class="text-center">{{ $club->athletes_count }}</td>
                    <td>@include('partials.row-actions', ['edit' => route('admin.clubs.edit', $club), 'delete' => route('admin.clubs.destroy', $club)])</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-body-secondary py-4">No clubs yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
@endsection

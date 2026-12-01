@extends('layouts.admin')
@section('title', 'Coaches')
@section('content')
    @include('partials.page-header', ['icon' => 'bi-person-workspace', 'title' => 'Coaches', 'action' => ['url' => route('admin.coaches.create'), 'label' => 'New coach']])
    <div class="card"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Name</th><th>Club</th><th>Phone</th><th>Email</th><th>License</th><th class="text-center">Athletes</th><th></th></tr></thead>
            <tbody>
            @forelse ($coaches as $coach)
                <tr>
                    <td class="fw-semibold">{{ $coach->name }}</td>
                    <td>{{ $coach->club->name }}</td>
                    <td>{{ $coach->phone }}</td>
                    <td>{{ $coach->email }}</td>
                    <td>{{ $coach->license_no }}</td>
                    <td class="text-center">{{ $coach->athletes_count }}</td>
                    <td>@include('partials.row-actions', ['edit' => route('admin.coaches.edit', $coach), 'delete' => route('admin.coaches.destroy', $coach)])</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-body-secondary py-4">No coaches yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
@endsection

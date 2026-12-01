@extends('layouts.admin')
@section('title', 'Athletes')
@section('content')
    @include('partials.page-header', ['icon' => 'bi-person-lines-fill', 'title' => 'Athletes', 'action' => ['url' => route('admin.athletes.create'), 'label' => 'New athlete']])
    <form method="GET" class="row g-2 mb-3">
        <div class="col-12 col-md-5"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search by name"></div>
        <div class="col-8 col-md-4">
            <select name="club" class="form-select">
                <option value="">All clubs</option>
                @foreach ($clubs as $club)<option value="{{ $club->id }}" @selected(request('club') == $club->id)>{{ $club->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-4 col-md-3"><button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-search me-1"></i>Filter</button></div>
    </form>
    <div class="card"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Athlete</th><th>Gender</th><th>Age</th><th>Belt</th><th>Club</th><th>Coach</th><th></th></tr></thead>
            <tbody>
            @forelse ($athletes as $athlete)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            @if ($athlete->photoUrl())
                                <img src="{{ $athlete->photoUrl() }}" alt="" width="36" height="36" class="rounded-circle object-fit-cover">
                            @else
                                <i class="bi bi-person-circle fs-3 text-body-secondary"></i>
                            @endif
                            <span class="fw-semibold">{{ $athlete->full_name }}</span>
                        </div>
                    </td>
                    <td>{{ \App\Models\Athlete::GENDERS[$athlete->gender] ?? $athlete->gender }}</td>
                    <td>{{ $athlete->age() }}</td>
                    <td>{{ $athlete->belt_level }}</td>
                    <td>{{ $athlete->club->name }}</td>
                    <td>{{ $athlete->coach?->name ?? '—' }}</td>
                    <td>@include('partials.row-actions', ['edit' => route('admin.athletes.edit', $athlete), 'delete' => route('admin.athletes.destroy', $athlete)])</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-body-secondary py-4">No athletes found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
    <div class="mt-3">{{ $athletes->links('pagination::bootstrap-5') }}</div>
@endsection

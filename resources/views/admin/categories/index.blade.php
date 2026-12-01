@extends('layouts.admin')
@section('title', 'Categories')
@section('content')
    @include('partials.page-header', ['icon' => 'bi-diagram-3-fill', 'title' => 'Categories', 'action' => ['url' => route('admin.categories.create'), 'label' => 'New category']])
    <form method="GET" class="row g-2 mb-3">
        <div class="col-8 col-md-5">
            <select name="tournament" class="form-select">
                <option value="">All tournaments</option>
                @foreach ($tournaments as $t)<option value="{{ $t->id }}" @selected(request('tournament') == $t->id)>{{ $t->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-4 col-md-2"><button class="btn btn-outline-primary w-100" type="submit">Filter</button></div>
    </form>
    <div class="card"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Category</th><th>Tournament</th><th>Type</th><th>Gender</th><th>Age</th><th>Weight (kg)</th><th class="text-center">Participants</th><th></th></tr></thead>
            <tbody>
            @forelse ($categories as $c)
                <tr>
                    <td><a href="{{ route('admin.categories.show', $c) }}" class="fw-semibold link-light link-underline-opacity-0">{{ $c->name }}</a></td>
                    <td>{{ $c->tournament->name }}</td>
                    <td><span class="badge text-bg-{{ $c->type === 'sparring' ? 'danger' : 'info' }}">{{ \App\Models\Category::TYPES[$c->type] }}</span></td>
                    <td>{{ \App\Models\Category::GENDERS[$c->gender] }}</td>
                    <td>{{ $c->age_min ?? '–' }} – {{ $c->age_max ?? '–' }}</td>
                    <td>{{ $c->weight_min ? rtrim(rtrim($c->weight_min, '0'), '.') : '–' }} – {{ $c->weight_max ? rtrim(rtrim($c->weight_max, '0'), '.') : '–' }}</td>
                    <td class="text-center"><span class="badge text-bg-primary">{{ $c->entries_count }}</span></td>
                    <td>@include('partials.row-actions', ['edit' => route('admin.categories.edit', $c), 'delete' => route('admin.categories.destroy', $c)])</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-body-secondary py-4">No categories yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
@endsection

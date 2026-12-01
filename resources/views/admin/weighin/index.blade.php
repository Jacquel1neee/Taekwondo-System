@extends('layouts.admin')
@section('title', 'Weigh-in')
@section('content')
    @include('partials.page-header', ['icon' => 'bi-speedometer2', 'title' => 'Weigh-in'])
    <p class="text-body-secondary">Select a sparring category to record official weights for its approved athletes.</p>
    <div class="card"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Category</th><th>Tournament</th><th>Weight range (kg)</th><th class="text-center">Approved athletes</th><th></th></tr></thead>
            <tbody>
            @forelse ($categories as $c)
                <tr>
                    <td class="fw-semibold">{{ $c->name }}</td>
                    <td>{{ $c->tournament->name }}</td>
                    <td>{{ $c->weight_min ?? '–' }} – {{ $c->weight_max ?? '–' }}</td>
                    <td class="text-center"><span class="badge text-bg-primary">{{ $c->approved_count }}</span></td>
                    <td class="text-end"><a href="{{ route('admin.weighin.show', $c) }}" class="btn btn-sm btn-primary">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-body-secondary py-4">No sparring categories yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
@endsection

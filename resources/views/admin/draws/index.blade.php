@extends('layouts.admin')
@section('title', 'Draws')
@section('content')
    @include('partials.page-header', ['icon' => 'bi-diagram-2-fill', 'title' => 'Draws'])
    <div class="card"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Category</th><th>Tournament</th><th class="text-center">Eligible athletes</th><th>Draw</th><th></th></tr></thead>
            <tbody>
            @forelse ($categories as $c)
                <tr>
                    <td class="fw-semibold">{{ $c->name }}</td>
                    <td>{{ $c->tournament->name }}</td>
                    <td class="text-center"><span class="badge text-bg-primary">{{ $c->eligible_count }}</span></td>
                    <td>
                        @if ($c->bracket)
                            <span class="badge text-bg-success">Generated · {{ $c->bracket->size }} slots</span>
                        @else
                            <span class="badge text-bg-secondary">Not generated</span>
                        @endif
                    </td>
                    <td class="text-end"><a href="{{ route('admin.draws.show', $c) }}" class="btn btn-sm btn-primary">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-body-secondary py-4">No sparring categories yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
@endsection

@extends('layouts.admin')
@section('title', 'Weigh-in history')
@section('content')
    @include('partials.page-header', ['icon' => 'bi-clock-history', 'title' => 'Weigh-in history · '.$entry->athlete->full_name])
    <div class="card"><div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Date</th><th>Registered</th><th>Official</th><th>Approved</th><th>Officer</th><th>Note</th></tr></thead>
            <tbody>
            @foreach ($entry->weights as $w)
                <tr>
                    <td class="text-nowrap">{{ $w->weighed_at->format('d M Y H:i') }}</td>
                    <td>{{ $w->registered_weight ?? '—' }}</td>
                    <td class="fw-semibold">{{ $w->official_weight }}</td>
                    <td><span class="badge text-bg-{{ $w->category_approved ? 'success' : 'secondary' }}">{{ $w->category_approved ? 'Yes' : 'No' }}</span></td>
                    <td>{{ $w->officer?->name ?? '—' }}</td>
                    <td>{{ $w->note }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div></div>
    @if ($entry->category)
        <a href="{{ route('admin.weighin.show', $entry->category) }}" class="btn btn-outline-secondary mt-3"><i class="bi bi-arrow-left me-1"></i>Back</a>
    @endif
@endsection

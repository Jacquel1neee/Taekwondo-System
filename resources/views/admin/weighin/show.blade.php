@extends('layouts.admin')
@section('title', 'Weigh-in · '.$category->name)
@section('content')
    @include('partials.page-header', ['icon' => 'bi-speedometer2', 'title' => 'Weigh-in · '.$category->name])
    <p class="text-body-secondary">
        {{ $category->tournament->name }} · Allowed range {{ $category->weight_min ?? '–' }} – {{ $category->weight_max ?? '–' }} kg.
        Approving an athlete outside the range requires a note.
    </p>
    @foreach (['official_weight', 'note'] as $field)
        @error($field)<div class="alert alert-danger">{{ $message }}</div>@enderror
    @endforeach

    <div class="card"><div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Athlete</th><th>Registered</th><th>Last official</th><th>Result</th><th class="weigh-form-col">Record weigh-in</th></tr></thead>
            <tbody>
            @forelse ($entries as $entry)
                @php
                    $last = $entry->latestWeight;
                    $inRange = $last ? $category->weightWithinRange((float) $last->official_weight) : null;
                @endphp
                <tr>
                    <td class="fw-semibold">{{ $entry->athlete->full_name }}<div class="small text-body-secondary">{{ $entry->athlete->club->name }}</div></td>
                    <td>{{ $entry->registered_weight ?? '—' }}</td>
                    <td>
                        {{ $last?->official_weight ?? '—' }}
                        @if ($entry->weights_count > 0)<a href="{{ route('admin.weighin.history', $entry) }}" class="small ms-1">history ({{ $entry->weights_count }})</a>@endif
                    </td>
                    <td>
                        @if (! $last)
                            <span class="badge text-bg-secondary">Not weighed</span>
                        @elseif ($last->category_approved)
                            <span class="badge text-bg-success">Approved</span>
                        @elseif ($inRange)
                            <span class="badge text-bg-info">In range, not approved</span>
                        @else
                            <span class="badge text-bg-danger">Out of range</span>
                        @endif
                    </td>
                    <td>
                        <form method="POST" action="{{ route('admin.weighin.store', $entry) }}" class="row g-2 align-items-center">
                            @csrf
                            <div class="col-4"><input type="number" step="0.1" name="official_weight" class="form-control form-control-sm" placeholder="kg" required></div>
                            <div class="col-5"><input type="text" name="note" class="form-control form-control-sm" placeholder="Note"></div>
                            <div class="col-3 d-flex gap-2 align-items-center">
                                <div class="form-check mb-0"><input type="checkbox" class="form-check-input" name="approve" value="1" id="approve-{{ $entry->id }}" checked><label class="form-check-label small" for="approve-{{ $entry->id }}">Approve</label></div>
                                <button class="btn btn-sm btn-primary" type="submit" aria-label="Save"><i class="bi bi-check-lg"></i></button>
                            </div>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-body-secondary py-4">No approved athletes in this category.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
    <a href="{{ route('admin.weighin.index') }}" class="btn btn-outline-secondary mt-3"><i class="bi bi-arrow-left me-1"></i>Back</a>
@endsection

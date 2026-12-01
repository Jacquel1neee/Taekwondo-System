@extends('layouts.admin')
@section('title', 'Draw · '.$category->name)
@section('content')
    @include('partials.page-header', ['icon' => 'bi-diagram-2-fill', 'title' => 'Draw · '.$category->name])
    <p class="text-body-secondary">{{ $category->tournament->name }} · {{ $eligible->count() }} eligible athletes (approved and weighed in).</p>

    <div class="card mb-4">
        <div class="card-header fw-semibold"><i class="bi bi-shuffle text-warning me-2"></i>{{ $bracket ? 'Regenerate draw' : 'Generate draw' }}</div>
        <div class="card-body">
            @if ($canRegenerate)
            <form method="POST" action="{{ route('admin.draws.store', $category) }}" class="row g-3 align-items-end"
                  @if ($bracket) onsubmit="return confirm('Replace the existing draw? Match numbers and positions will change.')" @endif>
                @csrf
                <x-form.field name="start_at" label="First match time" type="datetime-local" col="col-md-4" />
                <x-form.field name="minutes_per_match" label="Minutes per match" type="number" value="5" col="col-md-3" required />
                <div class="col-md-5"><button class="btn btn-primary" type="submit"><i class="bi bi-shuffle me-1"></i>{{ $bracket ? 'Regenerate' : 'Generate' }} draw</button></div>
            </form>
            @else
                <p class="mb-0">This draw has scheduled or completed matches and cannot be regenerated.</p>
            @endif
            <p class="small text-body-secondary mt-3 mb-0">Matches are spread across this tournament's sparring rings in order. Positions are random; byes are assigned when needed. Ready matches appear in the assigned Chef's ring, and confirmed winners advance automatically. Once matches are scheduled, the draw cannot be regenerated or its participants changed.</p>
        </div>
    </div>

    @if ($medals)
        <div class="card mb-4">
            <div class="card-header fw-semibold">Medal results</div>
            <ul class="list-group list-group-flush">
                @foreach (['Gold' => $medals['gold'], 'Silver' => $medals['silver']] as $medal => $entry)
                    <li class="list-group-item">{{ $medal }}: {{ $entry->athlete->full_name }} ({{ $entry->athlete->club->name }})</li>
                @endforeach
                @foreach ($medals['bronze'] as $entry)
                    <li class="list-group-item">Bronze: {{ $entry->athlete->full_name }} ({{ $entry->athlete->club->name }})</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($bracket)
        <div class="overflow-auto pb-2">
            <div class="d-flex gap-4">
                @foreach ($rounds as $round => $matches)
                    <div class="flex-shrink-0 bracket-round">
                        <h2 class="h6 text-warning text-uppercase">{{ $matches->first()->round_name }}</h2>
                        <div class="d-flex flex-column justify-content-around gap-3 h-100">
                            @foreach ($matches as $m)
                                <div class="card card-hover">
                                    <div class="card-header d-flex justify-content-between small py-1">
                                        <span>{{ $m->match_number ? 'Match '.$m->match_number : 'Bye' }}</span>
                                        <span class="text-body-secondary">{{ $m->ring?->name }} {{ $m->scheduled_at?->format('H:i') }}</span>
                                    </div>
                                    <ul class="list-group list-group-flush small">
                                        @foreach (['red' => $m->red, 'blue' => $m->blue] as $side => $entry)
                                            <li class="list-group-item bg-transparent d-flex align-items-center gap-2 {{ $m->winner_entry_id && $m->winner_entry_id === $entry?->id ? 'fw-bold text-warning' : '' }}">
                                                <span class="badge text-bg-{{ $side === 'red' ? 'danger' : 'primary' }}">&nbsp;</span>
                                                @if ($entry)
                                                    {{ $entry->athlete->full_name }}<span class="text-body-secondary ms-auto">{{ $entry->athlete->club->name }}</span>
                                                @else
                                                    <span class="text-body-secondary">{{ $m->round === 1 ? 'Bye' : 'TBD' }}</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
    <a href="{{ route('admin.draws.index') }}" class="btn btn-outline-secondary mt-3"><i class="bi bi-arrow-left me-1"></i>Back</a>
@endsection

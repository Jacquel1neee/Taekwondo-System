@extends('layouts.admin')
@section('title', $category->name)
@section('content')
    @include('partials.page-header', ['icon' => 'bi-diagram-3-fill', 'title' => $category->name])
    <p class="text-body-secondary">
        {{ $category->tournament->name }} ·
        {{ \App\Models\Category::TYPES[$category->type] }} ·
        {{ \App\Models\Category::GENDERS[$category->gender] }}
        @if ($category->age_min || $category->age_max) · Age {{ $category->age_min ?? '–' }}–{{ $category->age_max ?? '–' }} @endif
        @if ($category->weight_min || $category->weight_max) · {{ $category->weight_min ?? '–' }}–{{ $category->weight_max ?? '–' }} kg @endif
    </p>

    @if ($category->type === 'pattern')
        @can('draws.manage')
            <div class="card mb-4">
                <div class="card-header fw-semibold">Pattern performances</div>
                <div class="card-body">
                    @if ($patternBouts->isEmpty())
                        <p>Review all registrations before scheduling. Approved athletes do not require a weigh-in for pattern.</p>
                        <form method="POST" action="{{ route('admin.pattern.schedule', $category) }}" class="row g-3">
                            @csrf
                            <x-form.select name="ring_id" label="Pattern ring" :options="$patternRings->pluck('name', 'id')" placeholder="Select ring" required />
                            <div class="col-12"><button class="btn btn-primary" type="submit">Schedule performances</button></div>
                        </form>
                    @else
                        <p class="text-body-secondary">Performances have been scheduled. Registration changes are locked.</p>
                        <ul class="mb-0">
                            @foreach ($patternBouts as $performance)
                                <li>{{ $performance->redCompetitor->name }} · {{ $performance->ring->name }} · {{ ucfirst($performance->status) }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        @endcan
    @endif

    <div class="row g-3">
        <div class="col-12 col-lg-4">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-person-plus-fill text-warning me-2"></i>Add participant</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.categories.participants.store', $category) }}" class="row g-3">
                        @csrf
                        <x-form.select name="athlete_id" label="Athlete" col="col-12" placeholder="Select athlete" required
                            :options="$available->mapWithKeys(fn ($a) => [$a->id => $a->full_name.' ('.$a->club->name.')'])" />
                        <x-form.field name="registered_weight" label="Registered weight (kg)" type="number" step="0.1" col="col-12" />
                        <div class="col-12"><button class="btn btn-primary w-100" type="submit"><i class="bi bi-plus-lg me-1"></i>Add to category</button></div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-8">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-people-fill text-warning me-2"></i>Participants ({{ $entries->count() }})</div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Athlete</th><th>Club</th><th>Age</th><th>Weight</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($entries as $entry)
                            @php $issues = $category->mismatchesFor($entry->athlete); @endphp
                            <tr>
                                <td class="fw-semibold">
                                    {{ $entry->athlete->full_name }}
                                    @if ($issues)
                                        <i class="bi bi-exclamation-triangle-fill text-warning" title="Does not match category {{ implode(' and ', $issues) }}"></i>
                                    @endif
                                </td>
                                <td>{{ $entry->athlete->club->name }}</td>
                                <td>{{ $entry->athlete->age() }}</td>
                                <td>{{ $entry->registered_weight ?? '—' }}</td>
                                <td><span class="badge text-bg-{{ ['pending' => 'secondary', 'approved' => 'success', 'rejected' => 'danger'][$entry->status] }}">{{ \App\Models\AthleteEntry::STATUSES[$entry->status] }}</span></td>
                                <td>
                                    <div class="d-flex gap-1 justify-content-end">
                                        @can('registrations.review')
                                            @if ($entry->status !== 'approved')
                                                <form method="POST" action="{{ route('admin.entries.approve', $entry) }}">@csrf
                                                    <button class="btn btn-sm btn-outline-success" type="submit" aria-label="Approve"><i class="bi bi-check-lg"></i></button>
                                                </form>
                                            @endif
                                            @if ($entry->status !== 'rejected')
                                                <form method="POST" action="{{ route('admin.entries.reject', $entry) }}" onsubmit="const r = prompt('Reason for rejection?'); if (!r) return false; this.reject_reason.value = r;">@csrf
                                                    <input type="hidden" name="reject_reason">
                                                    <button class="btn btn-sm btn-outline-warning" type="submit" aria-label="Reject"><i class="bi bi-x-lg"></i></button>
                                                </form>
                                            @endif
                                        @endcan
                                        <form method="POST" action="{{ route('admin.categories.participants.destroy', [$category, $entry]) }}" onsubmit="return confirm('Remove this participant?')">@csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Remove"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-body-secondary py-4">No participants yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary mt-3"><i class="bi bi-arrow-left me-1"></i>Back to categories</a>
@endsection

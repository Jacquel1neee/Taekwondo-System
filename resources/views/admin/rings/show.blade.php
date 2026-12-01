@extends('layouts.admin')
@section('title', $ring->name)
@section('content')
    @include('partials.page-header', ['icon' => 'bi-grid-3x3-gap-fill', 'title' => $ring->name])
    @error('chef_user_id')<div class="alert alert-danger">{{ $message }}</div>@enderror

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-person-badge text-warning me-2"></i>Chef</div>
                <div class="card-body">
                    <p class="small text-body-secondary">Each ring has its own Chef. Only that Chef can control the ring and approve its judges.</p>
                    <form method="POST" action="{{ route('admin.rings.chef', $ring) }}" class="d-grid gap-2">
                        @csrf
                        <x-form.select name="chef_user_id" label="Assigned chef" :options="$chefs->pluck('name', 'id')" :value="$ring->chef_user_id" placeholder="No chef assigned" col="col-12" />
                        <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg me-1"></i>Save chef</button>
                    </form>
                    <a href="{{ route('display.ring', $ring->id) }}" class="btn btn-outline-secondary w-100 mt-3" target="_blank"><i class="bi bi-tv me-1"></i>TV display</a>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-key text-warning me-2"></i>Judge PIN</div>
                <div class="card-body text-center">
                    @if ($pinActive)
                        <div class="display-5 fw-bold font-monospace text-primary">{{ $ring->current_pin }}</div>
                        <p class="small text-body-secondary mt-2">Valid until {{ $ring->pin_expires_at->format('d M H:i') }}</p>
                    @else
                        <p class="text-body-secondary my-4">No active PIN. The Chef generates it from the Chef panel.</p>
                    @endif
                    <div class="small text-body-secondary">Judges join at <span class="text-body">{{ route('judge.join') }}</span></div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-flag text-warning me-2"></i>Current match</div>
                <div class="card-body">
                    @if ($ring->currentBout)
                        <div class="fw-semibold">{{ $ring->currentBout->category_label ?: 'Match #'.$ring->currentBout->id }}</div>
                        <div class="text-body-secondary small">Status: {{ $ring->currentBout->status->value ?? $ring->currentBout->status }}</div>
                    @else
                        <p class="text-body-secondary mb-0">No match on this ring.</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-people text-warning me-2"></i>Judges who entered the PIN</div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Name</th><th>Status</th><th>Joined</th></tr></thead>
                        <tbody>
                        @forelse ($roster as $judge)
                            <tr>
                                <td class="fw-semibold">{{ $judge->name }}</td>
                                <td><span class="badge text-bg-{{ ['approved' => 'success', 'pending' => 'warning', 'rejected' => 'danger'][$judge->status] ?? 'secondary' }}">{{ ucfirst($judge->status) }}</span></td>
                                <td>{{ $judge->joined_at?->format('H:i:s') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-body-secondary py-4">No judges have joined yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <a href="{{ route('admin.rings.index') }}" class="btn btn-outline-secondary mt-3"><i class="bi bi-arrow-left me-1"></i>Back</a>
@endsection

@extends('layouts.admin')
@section('title', $tournament->exists ? 'Edit tournament' : 'New tournament')
@section('content')
    @include('partials.page-header', ['icon' => 'bi-trophy-fill', 'title' => $tournament->exists ? 'Edit tournament' : 'New tournament'])
    <div class="card"><div class="card-body">
        <form method="POST" action="{{ $tournament->exists ? route('admin.tournaments.update', $tournament) : route('admin.tournaments.store') }}" class="row g-3">
            @csrf
            @if ($tournament->exists) @method('PUT') @endif
            <x-form.field name="name" label="Tournament name" :value="$tournament->name" required />
            <x-form.field name="venue" label="Venue" :value="$tournament->venue" required />
            <x-form.field name="start_date" label="Start date" type="date" :value="$tournament->start_date?->format('Y-m-d')" required />
            <x-form.field name="end_date" label="End date" type="date" :value="$tournament->end_date?->format('Y-m-d')" required />
            <x-form.field name="organizer" label="Organizer" :value="$tournament->organizer" required />
            <x-form.select name="status" label="Status" :options="\App\Models\Tournament::STATUSES" :value="$tournament->status" required />
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg me-1"></i>Save</button>
                <a href="{{ route('admin.tournaments.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div></div>
@endsection

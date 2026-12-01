@extends('layouts.admin')
@section('title', $ring->exists ? 'Edit ring' : 'Add ring')
@section('content')
    @include('partials.page-header', ['icon' => 'bi-grid-3x3-gap-fill', 'title' => $ring->exists ? 'Edit ring' : 'Add ring'])
    <div class="card"><div class="card-body">
        <form method="POST" action="{{ $ring->exists ? route('admin.rings.update', $ring) : route('admin.rings.store') }}" class="row g-3">
            @csrf
            @if ($ring->exists) @method('PUT') @endif
            <x-form.field name="name" label="Ring name" :value="$ring->name" required />
            <x-form.select name="discipline" label="Discipline" :options="$disciplines" :value="$ring->discipline" placeholder="Not set" />
            <x-form.select name="tournament_id" label="Tournament" :options="$tournaments->pluck('name', 'id')" :value="$ring->tournament_id" placeholder="Not assigned" />
            <x-form.select name="chef_user_id" label="Chef" :options="$chefs->pluck('name', 'id')" :value="$ring->chef_user_id" placeholder="No chef assigned" />
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg me-1"></i>Save</button>
                <a href="{{ route('admin.rings.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div></div>
@endsection

@extends('layouts.admin')
@section('title', $club->exists ? 'Edit club' : 'New club')
@section('content')
    @include('partials.page-header', ['icon' => 'bi-building', 'title' => $club->exists ? 'Edit club' : 'New club'])
    <div class="card"><div class="card-body">
        <form method="POST" action="{{ $club->exists ? route('admin.clubs.update', $club) : route('admin.clubs.store') }}" class="row g-3">
            @csrf
            @if ($club->exists) @method('PUT') @endif
            <x-form.field name="name" label="Club name" :value="$club->name" required />
            <x-form.field name="country" label="Country" :value="$club->country" required />
            <x-form.field name="contact_name" label="Contact person" :value="$club->contact_name" />
            <x-form.field name="phone" label="Phone" :value="$club->phone" />
            <x-form.field name="email" label="Email" type="email" :value="$club->email" />
            <x-form.select name="status" label="Status" :options="\App\Models\Club::STATUSES" :value="$club->status" required />
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg me-1"></i>Save</button>
                <a href="{{ route('admin.clubs.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div></div>
@endsection

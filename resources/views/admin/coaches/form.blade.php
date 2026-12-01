@extends('layouts.admin')
@section('title', $coach->exists ? 'Edit coach' : 'New coach')
@section('content')
    @include('partials.page-header', ['icon' => 'bi-person-workspace', 'title' => $coach->exists ? 'Edit coach' : 'New coach'])
    <div class="card"><div class="card-body">
        <form method="POST" action="{{ $coach->exists ? route('admin.coaches.update', $coach) : route('admin.coaches.store') }}" class="row g-3">
            @csrf
            @if ($coach->exists) @method('PUT') @endif
            <x-form.field name="name" label="Full name" :value="$coach->name" required />
            <x-form.select name="club_id" label="Club" :options="$clubs->pluck('name', 'id')" :value="$coach->club_id" placeholder="Select club" required />
            <x-form.field name="phone" label="Phone" :value="$coach->phone" />
            <x-form.field name="email" label="Email" type="email" :value="$coach->email" />
            <x-form.field name="license_no" label="License number" :value="$coach->license_no" />
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg me-1"></i>Save</button>
                <a href="{{ route('admin.coaches.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div></div>
@endsection

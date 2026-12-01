@extends('layouts.admin')
@section('title', $athlete->exists ? 'Edit athlete' : 'New athlete')
@section('content')
    @include('partials.page-header', ['icon' => 'bi-person-lines-fill', 'title' => $athlete->exists ? 'Edit athlete' : 'New athlete'])
    <div class="card"><div class="card-body">
        <form method="POST" enctype="multipart/form-data" action="{{ $athlete->exists ? route('admin.athletes.update', $athlete) : route('admin.athletes.store') }}" class="row g-3">
            @csrf
            @if ($athlete->exists) @method('PUT') @endif
            <x-form.field name="full_name" label="Full name" :value="$athlete->full_name" required />
            <x-form.select name="gender" label="Gender" :options="\App\Models\Athlete::GENDERS" :value="$athlete->gender" placeholder="Select gender" required />
            <x-form.field name="dob" label="Date of birth" type="date" :value="$athlete->dob?->format('Y-m-d')" col="col-md-4" required />
            <x-form.field name="nationality" label="Nationality" :value="$athlete->nationality" col="col-md-4" required />
            <x-form.field name="height" label="Height (cm)" type="number" step="0.1" :value="$athlete->height" col="col-md-4" />
            <x-form.select name="belt_level" label="Belt level" :options="array_combine(\App\Models\Athlete::BELTS, \App\Models\Athlete::BELTS)" :value="$athlete->belt_level" placeholder="Select belt" required />
            <x-form.select name="club_id" label="Club" :options="$clubs->pluck('name', 'id')" :value="$athlete->club_id" placeholder="Select club" required />
            <x-form.select name="coach_id" label="Coach" :options="$coaches->pluck('name', 'id')" :value="$athlete->coach_id" placeholder="No coach" />
            <x-form.field name="photo" label="Photo" type="file" accept="image/*" />
            <x-form.field name="emergency_contact_name" label="Emergency contact name" :value="$athlete->emergency_contact_name" required />
            <x-form.field name="emergency_contact_phone" label="Emergency contact phone" :value="$athlete->emergency_contact_phone" required />
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg me-1"></i>Save</button>
                <a href="{{ route('admin.athletes.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div></div>
@endsection

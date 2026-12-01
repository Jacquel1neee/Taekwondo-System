@extends('layouts.admin')
@section('title', 'Register · '.$tournament->name)
@section('content')
    @include('partials.page-header', ['icon' => 'bi-person-plus-fill', 'title' => 'Register · '.$tournament->name])
    <p>Each submission is for one athlete. Select all their categories now; contact the organizer to change a submitted registration. All applications require review.</p>
    <div class="card"><div class="card-body">
        <form method="POST" action="{{ route('registration.store', $tournament) }}" class="row g-3">
            @csrf
            <x-form.field name="full_name" label="Athlete full name" required />
            <x-form.select name="gender" label="Gender" :options="\App\Models\Athlete::GENDERS" placeholder="Select gender" required />
            <x-form.field name="dob" label="Date of birth" type="date" required />
            <x-form.field name="nationality" label="Nationality" required />
            <x-form.select name="belt_level" label="Belt level" :options="array_combine(\App\Models\Athlete::BELTS, \App\Models\Athlete::BELTS)" placeholder="Select belt" required />
            <x-form.select name="club_id" label="Club" :options="$clubs->pluck('name', 'id')" placeholder="Select club" required />
            <x-form.field name="emergency_contact_name" label="Emergency contact name" required />
            <x-form.field name="emergency_contact_phone" label="Emergency contact phone" required />
            <x-form.field name="registered_weight" label="Registered weight (kg, sparring only)" type="number" step="0.1" />
            <fieldset class="col-12">
                <legend class="fs-6">Categories <span class="text-warning">*</span></legend>
                @forelse ($categories as $category)
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="categories[]" id="category-{{ $category->id }}" value="{{ $category->id }}"
                            @checked(is_array(old('categories')) && (in_array((string) $category->id, old('categories'), true) || in_array($category->id, old('categories'), true)))>
                        <label class="form-check-label" for="category-{{ $category->id }}">
                            {{ $category->name }} · {{ \App\Models\Category::TYPES[$category->type] }} · {{ \App\Models\Category::GENDERS[$category->gender] }}
                            @if ($category->age_min !== null || $category->age_max !== null) · Age {{ $category->age_min ?? '–' }}–{{ $category->age_max ?? '–' }} @endif
                            @if ($category->weight_min !== null || $category->weight_max !== null) · {{ $category->weight_min ?? '–' }}–{{ $category->weight_max ?? '–' }} kg @endif
                        </label>
                    </div>
                @empty
                    <p class="text-body-secondary">No categories are available. Contact the organizer.</p>
                @endforelse
            </fieldset>
            <fieldset class="col-12">
                <legend class="fs-6">Guardian consent for athletes under 18</legend>
                <div class="row g-3">
                    <x-form.field name="guardian_name" label="Parent or guardian name" />
                    <div class="col-12 form-check ms-2">
                        <input class="form-check-input" type="checkbox" id="guardian_consent" name="guardian_consent" value="1" @checked(old('guardian_consent'))>
                        <label class="form-check-label" for="guardian_consent">I confirm that the athlete's parent or guardian consents to this registration.</label>
                    </div>
                </div>
            </fieldset>
            <div class="col-12"><button class="btn btn-primary" type="submit">Submit registration</button></div>
        </form>
    </div></div>
@endsection

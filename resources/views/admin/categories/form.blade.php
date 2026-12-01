@extends('layouts.admin')
@section('title', $category->exists ? 'Edit category' : 'New category')
@section('content')
    @include('partials.page-header', ['icon' => 'bi-diagram-3-fill', 'title' => $category->exists ? 'Edit category' : 'New category'])
    <div class="card"><div class="card-body">
        <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="row g-3">
            @csrf
            @if ($category->exists) @method('PUT') @endif
            <x-form.select name="tournament_id" label="Tournament" :options="$tournaments->pluck('name', 'id')" :value="$category->tournament_id" placeholder="Select tournament" required />
            <x-form.field name="name" label="Category name" :value="$category->name" placeholder="e.g. Cadet Female Sparring" required />
            <x-form.select name="type" label="Type" :options="\App\Models\Category::TYPES" :value="$category->type" required col="col-md-4" />
            <x-form.select name="gender" label="Gender" :options="\App\Models\Category::GENDERS" :value="$category->gender" required col="col-md-4" />
            <x-form.field name="division" label="Division" :value="$category->division" col="col-md-4" />
            <x-form.field name="age_min" label="Minimum age" type="number" :value="$category->age_min" col="col-md-3" />
            <x-form.field name="age_max" label="Maximum age" type="number" :value="$category->age_max" col="col-md-3" />
            <x-form.field name="weight_min" label="Minimum weight (kg)" type="number" step="0.1" :value="$category->weight_min" col="col-md-3" />
            <x-form.field name="weight_max" label="Maximum weight (kg)" type="number" step="0.1" :value="$category->weight_max" col="col-md-3" />
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg me-1"></i>Save</button>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div></div>
@endsection

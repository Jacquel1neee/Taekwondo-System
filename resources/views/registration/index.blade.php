@extends('layouts.admin')
@section('title', 'Tournament registration')
@section('content')
    @include('partials.page-header', ['icon' => 'bi-person-plus-fill', 'title' => 'Tournament registration'])
    <p>Choose an open tournament. Athletes, guardians and coaches may submit one athlete at a time.</p>
    <div class="list-group">
        @forelse ($tournaments as $tournament)
            <a class="list-group-item list-group-item-action" href="{{ route('registration.create', $tournament) }}">
                <strong>{{ $tournament->name }}</strong> · {{ $tournament->venue }} · {{ $tournament->start_date->format('d M Y') }}
            </a>
        @empty
            <div class="list-group-item">No tournaments are currently open for registration.</div>
        @endforelse
    </div>
@endsection

@extends('layouts.admin')

@php
    $user = auth()->user();
    $isStaff = $user && ($user->isSuperAdmin() || $user->hasRole(['tournament_admin', 'registration_officer', 'weight_officer']));
@endphp

@section('content')

    {{-- Hero --}}
    <section class="card mb-4">
        <div class="card-body p-4 p-md-5 border-start border-primary border-4 rounded-start">
            <h1 class="h2 fw-bold mb-1">GTF Tournament <span class="text-warning">Management System</span></h1>
            <p class="text-body-secondary mb-3">Real-Time Competition Management Platform</p>
            <a href="{{ route('registration.index') }}" class="btn btn-primary mb-3">Tournament registration</a>
            <div class="d-flex flex-wrap gap-2">
                <span class="badge text-bg-primary"><i class="bi bi-box-seam me-1"></i>Laravel {{ app()->version() }}</span>
                @foreach ($health as $item)
                    @if (in_array($item['name'], ['Reverb', 'Database'], true))
                        <span class="badge text-bg-{{ $item['ok'] ? 'success' : 'danger' }}">
                            <i class="bi {{ $item['icon'] }} me-1"></i>{{ $item['name'] }} {{ $item['state'] }}
                        </span>
                    @endif
                @endforeach
            </div>
        </div>
    </section>

    {{-- Statistics --}}
    <section class="row g-3 mb-4" aria-label="Statistics">
        @include('dashboard.stat-card', [
            'title' => 'Tournament',
            'value' => $tournament?->statusLabel() ?? 'None active',
            'note' => $tournament?->name,
            'icon' => 'bi-trophy-fill',
            'color' => 'warning',
        ])
        @include('dashboard.stat-card', ['title' => 'Active Rings', 'value' => $rings->count(), 'icon' => 'bi-grid-3x3-gap-fill', 'color' => 'primary'])
        @include('dashboard.stat-card', ['title' => 'Live Matches', 'value' => $liveMatches, 'icon' => 'bi-play-circle-fill', 'color' => 'success'])
        @include('dashboard.stat-card', ['title' => 'Connected Judges', 'value' => $connectedJudges, 'icon' => 'bi-people-fill', 'color' => 'info'])
    </section>

    {{-- Quick Access --}}
    <section class="mb-4" aria-label="Quick access">
        <h2 class="h5 mb-3"><i class="bi bi-lightning-charge-fill text-warning me-2"></i>Quick Access</h2>
        <div class="row g-3">
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card card-hover h-100">
                    <div class="card-body d-flex flex-column">
                        <i class="bi bi-person-badge-fill fs-1 text-primary mb-2"></i>
                        <h3 class="h5">Chef Panel</h3>
                        <p class="text-body-secondary">Manage competition</p>
                        <div class="d-grid gap-2 mt-auto">
                            @auth
                                @php($chefAccess = app(\App\Services\ChefAccess::class))
                                @php($myRings = \App\Models\Ring::query()->orderBy('id')->get()->filter(fn ($r) => $chefAccess->canManageRing(auth()->user(), $r)))
                                @forelse ($myRings as $myRing)
                                    <a href="{{ route('chef.ring', ['ringId' => $myRing->id]) }}" class="btn btn-sm btn-outline-primary">{{ $myRing->name }}</a>
                                @empty
                                    <p class="small text-body-secondary mb-0">You are signed in as {{ auth()->user()->name }}, who has no ring assigned as Chef.</p>
                                    <form method="POST" action="{{ route('chef.logout') }}">
                                        @csrf
                                        <button class="btn btn-sm btn-primary w-100" type="submit">Sign in as Chef</button>
                                    </form>
                                @endforelse
                            @else
                                <a href="{{ route('chef.login') }}" class="btn btn-sm btn-primary">Chef Login</a>
                            @endauth
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card card-hover h-100">
                    <div class="card-body d-flex flex-column">
                        <i class="bi bi-clipboard-check-fill fs-1 text-primary mb-2"></i>
                        <h3 class="h5">Judge Join</h3>
                        <p class="text-body-secondary">Join a match using PIN</p>
                        <div class="d-grid gap-2 mt-auto">
                            <a href="{{ route('judge.join') }}" class="btn btn-sm btn-primary">Join Match</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card card-hover h-100">
                    <div class="card-body d-flex flex-column">
                        <i class="bi bi-tv-fill fs-1 text-primary mb-2"></i>
                        <h3 class="h5">TV Display</h3>
                        <p class="text-body-secondary">Live audience display</p>
                        <div class="d-grid gap-2 mt-auto">
                            @foreach ($rings as $ring)
                                <a href="{{ route('display.ring', ['ringId' => $ring['id']]) }}" class="btn btn-sm btn-outline-primary">{{ $ring['name'] }} Display</a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card card-hover h-100">
                    <div class="card-body d-flex flex-column">
                        <i class="bi bi-shield-lock-fill fs-1 text-warning mb-2"></i>
                        <h3 class="h5">Admin Panel</h3>
                        <p class="text-body-secondary">System administration</p>
                        <div class="d-grid gap-2 mt-auto">
                            @if ($isStaff)
                                @can('tournaments.manage')<a href="{{ route('admin.tournaments.index') }}" class="btn btn-sm btn-warning">Tournaments</a>@endcan
                                @can('rings.manage')<a href="{{ route('admin.rings.index') }}" class="btn btn-sm btn-outline-warning">Rings</a>@endcan
                                @can('categories.manage')<a href="{{ route('admin.categories.index') }}" class="btn btn-sm btn-outline-warning">Categories</a>@endcan
                                @can('athletes.manage')<a href="{{ route('admin.athletes.index') }}" class="btn btn-sm btn-outline-warning">Athletes</a>@endcan
                            @else
                                <a href="{{ route('login') }}" class="btn btn-sm btn-outline-warning">Staff Sign in</a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Rings --}}
    <section class="mb-4" aria-label="Ring overview">
        <h2 class="h5 mb-3"><i class="bi bi-grid-3x3-gap-fill text-warning me-2"></i>Rings &amp; Current Matches</h2>
        <div class="row g-3">
            @forelse ($rings as $ring)
                @include('dashboard.ring-card', ['ring' => $ring])
            @empty
                <div class="col-12"><div class="card"><div class="card-body text-body-secondary">No rings configured yet.</div></div></div>
            @endforelse
        </div>
    </section>

    <div class="row g-3 mb-4">
        {{-- Upcoming --}}
        <section class="col-12 col-lg-7" aria-label="Upcoming matches">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-calendar-event text-warning me-2"></i>Upcoming Matches</div>
                @if ($upcoming->isEmpty())
                    <div class="card-body text-body-secondary">No upcoming matches.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr><th>#</th><th>Ring</th><th>Category</th><th>Red</th><th>Blue</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($upcoming as $bout)
                                    <tr>
                                        <td class="font-monospace">{{ $bout->sequence_no }}</td>
                                        <td>{{ $bout->ring?->name }}</td>
                                        <td class="text-body-secondary">{{ $bout->category_label ?? '—' }}</td>
                                        <td>{{ $bout->redCompetitor?->name ?? '—' }}</td>
                                        <td>{{ $bout->blueCompetitor?->name ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        {{-- System health --}}
        <section class="col-12 col-lg-5" aria-label="System health">
            <div class="card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-heart-pulse-fill text-warning me-2"></i>System Health</div>
                <ul class="list-group list-group-flush">
                    @foreach ($health as $item)
                        <li class="list-group-item bg-transparent d-flex align-items-center justify-content-between">
                            <span><i class="bi {{ $item['icon'] }} text-primary me-2"></i>{{ $item['name'] }}</span>
                            <span class="badge text-bg-{{ $item['ok'] ? 'success' : 'danger' }}">{{ $item['state'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    </div>

    {{-- Activity --}}
    <section aria-label="Recent activity">
        <div class="card">
            <div class="card-header fw-semibold"><i class="bi bi-clock-history text-warning me-2"></i>Recent Activity</div>
            <ul class="list-group list-group-flush">
                @forelse ($activity as $entry)
                    <li class="list-group-item list-group-item-action bg-transparent d-flex justify-content-between gap-3">
                        <span class="text-capitalize">{{ $entry['text'] }}</span>
                        <small class="text-body-secondary font-monospace text-nowrap">{{ $entry['at']?->format('d M H:i:s') }}</small>
                    </li>
                @empty
                    <li class="list-group-item bg-transparent text-body-secondary">No activity recorded yet.</li>
                @endforelse
            </ul>
        </div>
    </section>
@endsection

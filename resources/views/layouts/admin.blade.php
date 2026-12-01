<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'GTF Tournament Management System')</title>
    @vite(['resources/scss/admin.scss', 'resources/js/admin.js'])
    @stack('head')
</head>
<body class="min-vh-100 d-flex flex-column">

    <nav class="navbar navbar-expand-md bg-body-secondary border-bottom sticky-top">
        <div class="container-xl">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-semibold" href="{{ route('home') }}">
                <i class="bi bi-trophy-fill fs-4"></i>
                <span>GTF Tournament System</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                @auth
                    <ul class="navbar-nav me-auto small">
                        @can('tournaments.manage')<li class="nav-item"><a class="nav-link" href="{{ route('admin.tournaments.index') }}">Tournaments</a></li>@endcan
                        @can('categories.manage')<li class="nav-item"><a class="nav-link" href="{{ route('admin.categories.index') }}">Categories</a></li>@endcan
                        @can('registrations.review')<li class="nav-item"><a class="nav-link" href="{{ route('admin.registrations.index') }}">Registration review</a></li>@endcan
                        @can('weights.record')<li class="nav-item"><a class="nav-link" href="{{ route('admin.weighin.index') }}">Weigh-in</a></li>@endcan
                        @can('draws.manage')<li class="nav-item"><a class="nav-link" href="{{ route('admin.draws.index') }}">Draws</a></li>@endcan
                        @can('rings.manage')<li class="nav-item"><a class="nav-link" href="{{ route('admin.rings.index') }}">Rings</a></li>@endcan
                        @can('clubs.manage')
                            <li class="nav-item"><a class="nav-link" href="{{ route('admin.clubs.index') }}">Clubs</a></li>
                            <li class="nav-item"><a class="nav-link" href="{{ route('admin.coaches.index') }}">Coaches</a></li>
                        @endcan
                        @can('athletes.manage')<li class="nav-item"><a class="nav-link" href="{{ route('admin.athletes.index') }}">Athletes</a></li>@endcan
                    </ul>
                @endauth
                <ul class="navbar-nav ms-auto align-items-md-center gap-2 gap-md-3 small">
                    <li class="nav-item text-body-secondary">
                        <i class="bi bi-clock me-1"></i>
                        <span id="clock-date">{{ now()->format('D, d M Y') }}</span>
                        <span id="clock-time" class="text-warning fw-semibold ms-1">{{ now()->format('H:i:s') }}</span>
                    </li>
                    @auth
                        <li class="nav-item text-body-secondary">
                            <i class="bi bi-person-circle me-1"></i>{{ auth()->user()->name }}
                            @if (auth()->user()->roles->isNotEmpty())
                                <span class="badge text-bg-primary ms-1">{{ auth()->user()->roles->first()->name }}</span>
                            @endif
                        </li>
                        <li class="nav-item d-flex gap-1">
                            <button type="button" class="btn btn-outline-secondary btn-sm" aria-label="Notifications"><i class="bi bi-bell"></i></button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" aria-label="Settings"><i class="bi bi-gear"></i></button>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-warning btn-sm"><i class="bi bi-box-arrow-right me-1"></i>Logout</button>
                            </form>
                        </li>
                    @else
                        <li class="nav-item">
                            <a href="{{ route('login') }}" class="btn btn-primary btn-sm"><i class="bi bi-box-arrow-in-right me-1"></i>Sign in</a>
                        </li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <main class="container-xl py-4 flex-grow-1">
        @include('partials.flash')
        @yield('content')
    </main>

    <footer class="bg-body-secondary border-top py-3 mt-4">
        <div class="container-xl d-flex flex-column flex-md-row justify-content-between gap-2 small text-body-secondary">
            <span><i class="bi bi-trophy-fill text-warning me-1"></i>GTF Tournament System</span>
            <span>Version 1.0 &middot; Laravel {{ app()->version() }} &middot; PHP {{ PHP_VERSION }}</span>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>

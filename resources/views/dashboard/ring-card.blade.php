<div class="col-12 col-lg-6">
    <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-grid-3x3-gap-fill text-primary me-2"></i>{{ $ring['name'] }}</span>
            <span class="badge text-bg-{{ $ring['live'] ? 'success' : 'secondary' }}">{{ $ring['status'] }}</span>
        </div>
        <div class="card-body">
            @if ($ring['category'] || $ring['red'])
                @if ($ring['category'])
                    <div class="text-body-secondary small mb-3"><i class="bi bi-tag me-1"></i>{{ $ring['category'] }}</div>
                @endif
                <ul class="list-group list-group-flush mb-3">
                    @if ($ring['red'])
                        <li class="list-group-item bg-transparent d-flex justify-content-between px-0">
                            <span class="text-body-secondary">Red</span>
                            <span class="fw-semibold"><span class="badge text-bg-danger me-2">&nbsp;</span>{{ $ring['red'] }}</span>
                        </li>
                    @endif
                    @if ($ring['blue'])
                        <li class="list-group-item bg-transparent d-flex justify-content-between px-0">
                            <span class="text-body-secondary">Blue</span>
                            <span class="fw-semibold"><span class="badge text-bg-primary me-2">&nbsp;</span>{{ $ring['blue'] }}</span>
                        </li>
                    @endif
                    <li class="list-group-item bg-transparent d-flex justify-content-between px-0">
                        <span class="text-body-secondary">Judges</span>
                        <span class="fw-semibold"><i class="bi bi-people text-info me-1"></i>{{ $ring['judges'] }} connected</span>
                    </li>
                    <li class="list-group-item bg-transparent d-flex justify-content-between px-0">
                        <span class="text-body-secondary">Timer</span>
                        <span class="fw-bold text-warning font-monospace fs-5"><i class="bi bi-stopwatch me-1"></i>{{ $ring['timer'] }}</span>
                    </li>
                </ul>
            @else
                <p class="text-body-secondary">No match assigned to this ring.</p>
            @endif
            <a href="{{ route('chef.ring', ['ringId' => $ring['id']]) }}" class="btn btn-primary w-100">
                <i class="bi bi-box-arrow-up-right me-1"></i>Open Ring
            </a>
        </div>
    </div>
</div>

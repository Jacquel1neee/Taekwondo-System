<div class="col-12 col-sm-6 col-xl-3">
    <div class="card h-100">
        <div class="card-body d-flex align-items-center justify-content-between">
            <div>
                <div class="text-body-secondary small text-uppercase">{{ $title }}</div>
                @if (isset($badge))
                    <span class="badge text-bg-{{ $color }} fs-6 mt-1">{{ $value }}</span>
                @else
                    <div class="h2 fw-bold mb-0">{{ $value }}</div>
                @endif
                @isset($note)
                    <div class="small text-body-secondary">{{ $note }}</div>
                @endisset
            </div>
            <i class="bi {{ $icon }} fs-1 text-{{ $color }}"></i>
        </div>
    </div>
</div>

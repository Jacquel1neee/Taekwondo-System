<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0"><i class="bi {{ $icon }} text-warning me-2"></i>{{ $title }}</h1>
    @isset($action)
        <a href="{{ $action['url'] }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ $action['label'] }}</a>
    @endisset
</div>

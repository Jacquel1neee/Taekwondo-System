@if (session('status'))
    <div class="alert alert-success d-flex align-items-center" role="alert"><i class="bi bi-check-circle-fill me-2"></i>{{ session('status') }}</div>
@endif
@if (session('warning'))
    <div class="alert alert-warning d-flex align-items-center" role="alert"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('warning') }}</div>
@endif
@if ($errors->has('draw'))
    <div class="alert alert-danger d-flex align-items-center" role="alert"><i class="bi bi-x-octagon-fill me-2"></i>{{ $errors->first('draw') }}</div>
@endif
@if ($errors->has('delete'))
    <div class="alert alert-danger d-flex align-items-center" role="alert"><i class="bi bi-x-octagon-fill me-2"></i>{{ $errors->first('delete') }}</div>
@endif

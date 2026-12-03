@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@php
    $flashToasts = [];
    if (session('success')) {
        $flashToasts[] = ['type' => 'success', 'message' => (string) session('success')];
    }
    if (session('error')) {
        $flashToasts[] = ['type' => 'danger', 'message' => (string) session('error')];
    }
    if (session('warning')) {
        $flashToasts[] = ['type' => 'warning', 'message' => (string) session('warning')];
    }
    if (session('info')) {
        $flashToasts[] = ['type' => 'info', 'message' => (string) session('info')];
    }
    if ($errors->any()) {
        $flashToasts[] = ['type' => 'danger', 'message' => (string) $errors->first()];
    }
@endphp

@if (! empty($flashToasts))
    <div id="ytFlashQueue" class="d-none" data-toasts='@json($flashToasts)'></div>
@endif

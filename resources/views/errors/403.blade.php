<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Access Restricted — {{ setting('site_name', 'YourTurf') }}</title>
    @include('partials.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, sans-serif;
            background-color: #F4F7F5;
            color: #0D1912;
        }
        h1, h2, h3 {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, sans-serif;
        }
    </style>
</head>
<body class="min-vh-100 d-flex align-items-center justify-content-center p-3">
    <div class="card border shadow-sm rounded-4 p-4 p-md-5 text-center" style="max-width: 520px; width: 100%;">
        <div class="mx-auto mb-3 rounded-circle d-inline-flex align-items-center justify-content-center bg-warning bg-opacity-15 text-warning" style="width: 64px; height: 64px;">
            <i class="bi bi-shield-lock-fill fs-2"></i>
        </div>
        <div class="small text-uppercase fw-bold text-muted mb-1" style="letter-spacing: 0.08em;">HTTP 403</div>
        <h1 class="h4 fw-bold mb-2">{{ ($exception ?? null)?->getMessage() ?: 'You do not have permission to access this area.' }}</h1>

        @auth
            <p class="small text-muted mb-4">
                You are currently signed in as <strong>{{ auth()->user()->name }}</strong> ({{ ucfirst(auth()->user()->role) }}).
                @if (request()->is('turfs/*/book/*') && ! auth()->user()->isCustomer())
                    Customer slot booking requires a <strong>Customer</strong> account.
                @endif
            </p>
        @else
            <p class="small text-muted mb-4">Please sign in with an authorized account to continue.</p>
        @endauth

        <div class="d-flex flex-wrap justify-content-center gap-2">
            @auth
                <a href="{{ dashboard_url() }}" class="btn btn-success px-3">
                    <i class="bi bi-speedometer2 me-1"></i>Go to Workspace
                </a>
                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary px-3">
                        <i class="bi bi-box-arrow-right me-1"></i>Sign Out &amp; Switch Account
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-success px-4">Sign In</a>
            @endauth
            <a href="{{ route('turfs.index') }}" class="btn btn-outline-dark px-3">Browse Turfs</a>
        </div>
    </div>
</body>
</html>

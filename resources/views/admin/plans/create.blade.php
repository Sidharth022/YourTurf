@extends('layouts.dashboard')

@section('title', 'Create SaaS Plan')

@section('content')
    <div class="mb-4">
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('admin.plans.index') }}">Plans</a></li><li class="breadcrumb-item active">Create Plan</li></ol></nav>
        <h1 class="h3 mb-0">Create SaaS Owner Plan</h1>
    </div>

    <div class="card p-4" style="max-width: 920px;">
        <form action="{{ route('admin.plans.store') }}" method="POST">
            @csrf
            @include('admin.plans._form', ['plan' => null])
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">Create Plan</button>
                <a href="{{ route('admin.plans.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
@endsection

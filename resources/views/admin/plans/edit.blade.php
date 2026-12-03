@extends('layouts.dashboard')

@section('title', 'Edit Plan: ' . $plan->name)

@section('content')
    <div class="mb-4">
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('admin.plans.index') }}">Plans</a></li><li class="breadcrumb-item active">Edit {{ $plan->name }}</li></ol></nav>
        <h1 class="h3 mb-0">Edit Plan: {{ $plan->name }}</h1>
    </div>

    <div class="card p-4" style="max-width: 920px;">
        <form action="{{ route('admin.plans.update', $plan) }}" method="POST">
            @csrf
            @method('PUT')
            @include('admin.plans._form', ['plan' => $plan])
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">Save Changes</button>
                <a href="{{ route('admin.plans.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
@endsection

@extends('layouts.app')

@section('title', $title)
@section('header', $title)

@section('content')
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="bi bi-cone-striped fs-1 text-warning d-block mb-3"></i>
            <h2 class="h5">This screen is coming in {{ $task }}</h2>
            <p class="text-body-secondary mb-0">
                You can see this page because your role has access to it.
            </p>
        </div>
    </div>
@endsection

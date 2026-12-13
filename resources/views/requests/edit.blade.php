@extends('layouts.app')

@section('title', 'Edit ' . $clearanceRequest->request_number)
@section('header', 'Edit ' . $clearanceRequest->request_number)
@section('subheader', __('Drafts can be edited until they are submitted.'))

@section('content')
    <form method="POST" action="{{ route('requests.update', $clearanceRequest) }}" novalidate>
        @csrf
        @method('PUT')
        @include('requests._form', ['cancelUrl' => route('requests.show', $clearanceRequest)])
    </form>
@endsection

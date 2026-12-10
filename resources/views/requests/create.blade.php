@extends('layouts.app')

@section('title', 'New Clearance Request')
@section('header', 'New Clearance Request')
@section('subheader', 'Fill in the three sections below, then save the request as a draft.')

@section('content')
    <form method="POST" action="{{ route('requests.store') }}" novalidate>
        @csrf
        @include('requests._form', ['cancelUrl' => route('requests.index')])
    </form>
@endsection

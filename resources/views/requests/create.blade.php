@extends('layouts.app')

@section('title', 'New Clearance Request')
@section('header', 'New Clearance Request')
@section('subheader', 'Saved as a draft. You can review it before submitting it to the reporting manager.')

@section('content')
    <form method="POST" action="{{ route('requests.store') }}" novalidate>
        @csrf
        @include('requests._form', ['cancelUrl' => route('requests.index')])
    </form>
@endsection

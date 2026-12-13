@extends('layouts.app')

@section('title', __('New Department'))
@section('header', __('New Department'))
@section('subheader', __('Save the department first, then add its clearance items.'))

@section('content')
    <form method="POST" action="{{ route('admin.departments.store') }}" novalidate>
        @csrf
        @include('admin.departments._details')
    </form>
@endsection

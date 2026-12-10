@extends('layouts.app')

@section('title', 'New Department')
@section('header', 'New Department')
@section('subheader', 'Save the department first, then add its clearance items.')

@section('content')
    <form method="POST" action="{{ route('admin.departments.store') }}" novalidate>
        @csrf
        @include('admin.departments._details')
    </form>
@endsection

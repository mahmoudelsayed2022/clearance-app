@extends('layouts.app')

@section('title', __('New User'))
@section('header', __('New User'))

@section('content')
    <form method="POST" action="{{ route('admin.users.store') }}" novalidate>
        @csrf
        @include('admin.users._form')
    </form>
@endsection

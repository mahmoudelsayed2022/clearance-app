@extends('layouts.app')

@section('title', 'New User')
@section('header', 'New User')

@section('content')
    <form method="POST" action="{{ route('admin.users.store') }}" novalidate>
        @csrf
        @include('admin.users._form')
    </form>
@endsection

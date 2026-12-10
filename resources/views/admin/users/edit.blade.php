@extends('layouts.app')

@section('title', 'Edit ' . $user->name)
@section('header', 'Edit ' . $user->name)
@section('subheader', $user->email)

@section('content')
    <form method="POST" action="{{ route('admin.users.update', $user) }}" novalidate>
        @csrf
        @method('PUT')
        @include('admin.users._form')
    </form>
@endsection

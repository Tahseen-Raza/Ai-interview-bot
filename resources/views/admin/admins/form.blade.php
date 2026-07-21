@extends('layouts.admin')

@section('content')
@php $isEdit = $user->exists; @endphp

<h3 class="mb-3">{{ $isEdit ? 'Edit Admin' : 'Add Admin' }}</h3>

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="m-0 ps-3">
            @foreach ($errors->all() as $e)
                <li>{{ $e }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ $isEdit ? route('admin.admins.update',$user) : route('admin.admins.store') }}">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Name</label>
            <input type="text" name="name" class="form-control" required
                   value="{{ old('name', $user->name) }}">
        </div>
        <div class="col-md-6">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required
                   value="{{ old('email', $user->email) }}">
        </div>

        <div class="col-md-6">
            <label class="form-label">{{ $isEdit ? 'New Password (optional)' : 'Password' }}</label>
            <input type="password" name="password" class="form-control" {{ $isEdit ? '' : 'required' }}>
        </div>
        <div class="col-md-6">
            <label class="form-label">{{ $isEdit ? 'Confirm New Password' : 'Confirm Password' }}</label>
            <input type="password" name="password_confirmation" class="form-control" {{ $isEdit ? '' : 'required' }}>
        </div>
    </div>

    <div class="mt-3">
        <button class="btn btn-brand">{{ $isEdit ? 'Update' : 'Create' }}</button>
        <a href="{{ route('admin.admins.index') }}" class="btn btn-secondary">Cancel</a>
    </div>
</form>
@endsection

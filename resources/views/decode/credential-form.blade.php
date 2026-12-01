@extends('layouts.app')

@section('title', $credential->exists ? 'Edit Decode Credential' : 'Add Decode Credential')

@section('content')
<div class="page-header"><div class="container-xl d-flex justify-content-between align-items-center">
    <h2 class="page-title">{{ $credential->exists ? 'Edit Decode Credential' : 'Add Decode Credential' }}</h2>
    <a class="btn btn-outline-secondary" href="{{ route('decode-credentials.index') }}">Back</a>
</div></div>
<div class="page-body"><div class="container-xl">
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <form class="card" method="POST" action="{{ $credential->exists ? route('decode-credentials.update', $credential) : route('decode-credentials.store') }}">
        @csrf
        @if($credential->exists) @method('PUT') @endif
        <div class="card-body row g-3">
            @foreach(['name' => 'Name', 'email' => 'Email', 'username' => 'Username'] as $field => $label)
                <div class="col-md-6">
                    <label class="form-label required" for="{{ $field }}">{{ $label }}</label>
                    <input class="form-control" type="{{ $field === 'email' ? 'email' : 'text' }}" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $credential->{$field}) }}" required>
                </div>
            @endforeach
            <div class="col-md-6">
                <label class="form-label {{ $credential->exists ? '' : 'required' }}" for="designation">Designation</label>
                <select class="form-select" name="designation" id="designation" @required(!$credential->exists)>
                    <option value="">Select a designation</option>
                    @foreach(\App\Enums\DecodeCredentialDesignation::cases() as $designation)
                        <option value="{{ $designation->value }}" @selected(old('designation', $credential->designation?->value) === $designation->value)>{{ $designation->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="role">Role</label>
                <select class="form-select" name="role" id="role" required>
                    <option value="">Select a role</option>
                    @foreach(\App\Enums\DecodeCredentialRole::cases() as $role)
                        <option value="{{ $role->value }}" @selected(old('role', $credential->role?->value) === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
            </div>
            @foreach(['password' => 'Password', 'password_confirmation' => 'Confirm Password'] as $field => $label)
                <div class="col-md-6">
                    <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                    <div class="input-group input-group-flat">
                        <input class="form-control" type="password" id="{{ $field }}" name="{{ $field }}" autocomplete="new-password" maxlength="72" @required(!$credential->exists)>
                        @include('decode.password-toggle', ['target' => $field, 'label' => strtolower($label)])
                    </div>
                </div>
            @endforeach
            @if($credential->exists)<div class="form-hint">Leave both password fields blank to keep the current password.</div>@endif
        </div>
        <div class="card-footer"><button class="btn btn-primary">Save Credential</button></div>
    </form>
</div></div>
@endsection

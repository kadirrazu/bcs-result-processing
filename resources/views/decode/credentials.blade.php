@extends('layouts.app')

@section('title', 'Decode Credentials')

@section('content')
<div class="page-header"><div class="container-xl d-flex justify-content-between align-items-center">
    <h2 class="page-title">Decode Credentials</h2>
    <a class="btn btn-primary" href="{{ route('decode-credentials.create') }}">Add Credential</a>
</div></div>
<div class="page-body"><div class="container-xl">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="card"><div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead><tr><th>Name</th><th>Email</th><th>Username</th><th>Designation</th><th>Role</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($credentials as $credential)
                <tr>
                    <td>{{ $credential->name }}</td><td>{{ $credential->email }}</td>
                    <td>{{ $credential->username }}</td><td>{{ $credential->designation?->value ?? '—' }}</td><td>{{ $credential->role->label() }}</td>
                    <td>
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('decode-credentials.edit', $credential) }}">Edit</a>
                        <form class="d-inline" method="POST" action="{{ route('decode-credentials.destroy', $credential) }}" onsubmit="return confirm('Remove this Decode credential?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Remove</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary">No Decode credentials yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>@if($credentials->hasPages())<div class="card-footer">{{ $credentials->links() }}</div>@endif</div>
</div></div>
@endsection

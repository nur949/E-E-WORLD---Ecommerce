@extends('layouts.admin')
@section('title', $profile ? 'My profile' : ($user->exists ? 'Edit user' : 'Add user'))
@section('pretitle', $profile ? 'Account' : 'Admin users')

@section('content')
<form method="POST" enctype="multipart/form-data"
      action="{{ $profile ? route('admin.profile.update') : ($user->exists ? route('admin.users.update', $user) : route('admin.users.store')) }}">
    @csrf
    @if ($profile || $user->exists) @method('PUT') @endif
    <div class="row row-cards">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Name</label>
                            <input class="form-control" name="name" value="{{ old('name', $user->name) }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" value="{{ old('email', $user->email) }}" required>
                        </div>
                        @unless ($profile)
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Role</label>
                                <select name="role" class="form-select">
                                    <option value="admin" @selected(old('role', $user->role) === 'admin')>Administrator</option>
                                    <option value="editor" @selected(old('role', $user->role) === 'editor')>Editor</option>
                                </select>
                            </div>
                        @endunless
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Photo</label>
                            <input type="file" name="avatar" class="form-control" accept="image/*">
                        </div>
                    </div>
                    <div class="form-section-title mt-2">{{ $user->exists ? 'Change password (leave blank to keep current)' : 'Password' }}</div>
                    <div class="row">
                        @if ($profile)
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Current password</label>
                                <input type="password" class="form-control" name="current_password" autocomplete="current-password">
                            </div>
                        @endif
                        <div class="col-md-4 mb-3">
                            <label class="form-label">New password</label>
                            <input type="password" class="form-control" name="password" autocomplete="new-password" {{ $user->exists ? '' : 'required' }}>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Confirm password</label>
                            <input type="password" class="form-control" name="password_confirmation" autocomplete="new-password">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="sticky-actions mt-3">
        <button class="btn btn-primary">{!! icon('check') !!} Save</button>
        @unless ($profile)<a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Cancel</a>@endunless
    </div>
</form>
@endsection

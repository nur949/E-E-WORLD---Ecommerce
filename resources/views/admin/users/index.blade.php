@extends('layouts.admin')
@section('title', 'Admin users')
@section('pretitle', 'System')
@section('actions')
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary">{!! icon('plus') !!} Add user</a>
@endsection

@section('content')
<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead><tr><th>User</th><th>Role</th><th>Last sign in</th><th class="w-1"></th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            @if ($u->avatar)
                                <span class="avatar avatar-sm" style="background-image:url({{ media($u->avatar) }})"></span>
                            @else
                                <span class="avatar avatar-sm bg-green-lt">{{ strtoupper(mb_substr($u->name, 0, 2)) }}</span>
                            @endif
                            <div>{{ $u->name }}<div class="small text-secondary">{{ $u->email }}</div></div>
                        </div>
                    </td>
                    <td><span class="badge {{ $u->role === 'admin' ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ ucfirst($u->role) }}</span></td>
                    <td class="small text-secondary">{{ $u->last_login_at ? dhaka_time(\Illuminate\Support\Carbon::parse($u->last_login_at)) : 'Never' }}</td>
                    <td class="text-nowrap">
                        <div class="btn-list flex-nowrap">
                            <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            @if ($u->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.destroy', $u) }}" data-confirm="Delete {{ $u->name }}?">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger btn-icon">{!! icon('trash') !!}</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
<p class="text-secondary small mt-3">Administrators manage everything. Editors manage content and enquiries but not admin users.</p>
@endsection

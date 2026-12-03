@extends('layouts.edmms', [
    'pageTitle' => 'User Management',
    'activeMenu' => 'users',
    'extraStyles' => ['css/devices.css'],
    'extraScripts' => ['assets/js/master.js'],
])

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-12">
        <div class="card devices-clay-card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="devices-clay-title">
                    <span class="devices-clay-title-icon">
                        <i class="bi bi-person-gear"></i>
                    </span>
                    <span>User Management</span>
                </div>
                <button type="button" class="btn btn-clay-primary" data-open-user="1">
                    <i class="bi bi-plus-circle"></i> Tambah User
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive devices-table-shell">
                    <table class="table align-middle clay-table">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Terakhir Login</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="userTableBody">
                            @forelse ($users as $userItem)
                                <tr>
                                    <td>{{ $userItem->full_name ?? '-' }}</td>
                                    <td>{{ $userItem->username ?? '-' }}</td>
                                    <td>{{ $userItem->email ?? '-' }}</td>
                                    <td>{{ $userItem->role_name ?? '-' }}</td>
                                    <td>{{ $userItem->last_login_at ? \Carbon\Carbon::parse($userItem->last_login_at)->format('d M Y H:i') : '-' }}</td>
                                    <td>
                                        <div class="device-action-group">
                                            <button type="button" class="btn-clay-action btn-edit" data-action="edit"
                                                data-item='@json($userItem)'><i class="bi bi-pencil"></i> Edit</button>
                                            <button type="button" class="btn-clay-action btn-delete" data-action="delete"
                                                data-id="{{ $userItem->id }}"><i class="bi bi-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Belum ada data user.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade clay-modal" id="userModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="userForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="userModalTitle">Tambah User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" value="">
                    <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role_id" class="form-select">
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="is_active" class="form-select">
                            <option value="1">Aktif</option>
                            <option value="0">Non-Aktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-clay-soft" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-clay-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

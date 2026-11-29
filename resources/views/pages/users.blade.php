@extends('layouts.edmms', [
    'pageTitle' => 'User Management',
    'activeMenu' => 'users',
    'extraStyles' => ['css/pages.css'],
    'extraScripts' => ['assets/js/master.js'],
])

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-12">
        <div class="card page-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div><i class="bi bi-person-badge"></i> User Management</div>
                <button type="button" class="btn btn-sm btn-light" data-open-user="1" data-bs-toggle="modal"
                    data-bs-target="#userModal">
                    <i class="bi bi-plus-circle"></i> Tambah User
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped align-middle">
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
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-action="edit"
                                            data-item='@json($userItem)'>Edit</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-action="delete"
                                            data-id="{{ $userItem->id }}">Delete</button>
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

<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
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
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

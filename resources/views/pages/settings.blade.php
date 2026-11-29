@extends('layouts.edmms', [
    'pageTitle' => 'Settings',
    'activeMenu' => 'settings',
    'extraStyles' => ['css/pages.css'],
    'extraScripts' => ['assets/js/settings.js'],
])

@section('content')
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card page-card h-100">
            <div class="card-header"><i class="bi bi-person-circle"></i> Informasi Akun</div>
            <div class="card-body">
                <p class="mb-2"><strong>Nama:</strong> {{ auth()->user()->full_name }}</p>
                <p class="mb-2"><strong>Username:</strong> {{ auth()->user()->username }}</p>
                <p class="mb-2"><strong>Role:</strong> {{ auth()->user()->role_name }}</p>
                <p class="mb-0"><strong>Versi Aplikasi:</strong> {{ config('edmms.version') }}</p>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card page-card h-100">
            <div class="card-header"><i class="bi bi-shield-lock"></i> Ubah Password</div>
            <div class="card-body">
                <form id="passwordForm">
                    <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">
                    <div class="mb-3">
                        <label class="form-label">Password Lama</label>
                        <input type="password" name="old_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password Baru</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Konfirmasi Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan Password</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

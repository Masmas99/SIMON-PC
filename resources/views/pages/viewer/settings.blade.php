@extends('layouts.edmms', [
    'pageTitle' => 'Settings',
    'activeMenu' => 'settings',
    'extraStyles' => ['css/devices.css'],
    'extraScripts' => ['assets/js/settings.js'],
])

@section('content')
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card devices-clay-card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div class="devices-clay-title">
                    <span class="devices-clay-title-icon">
                        <i class="bi bi-person-circle"></i>
                    </span>
                    <span>Informasi Akun</span>
                </div>
            </div>
            <div class="card-body">
                <ul class="activity-list">
                    <li>
                        <div class="activity-icon"><i class="bi bi-person"></i></div>
                        <div class="activity-details">
                            <div class="activity-time">Nama Lengkap</div>
                            <div class="activity-text">{{ auth()->user()->full_name }}</div>
                        </div>
                    </li>
                    <li>
                        <div class="activity-icon"><i class="bi bi-at"></i></div>
                        <div class="activity-details">
                            <div class="activity-time">Username</div>
                            <div class="activity-text">{{ auth()->user()->username }}</div>
                        </div>
                    </li>
                    <li>
                        <div class="activity-icon"><i class="bi bi-shield-check"></i></div>
                        <div class="activity-details">
                            <div class="activity-time">Role</div>
                            <div class="activity-text">{{ auth()->user()->role_name }}</div>
                        </div>
                    </li>
                    <li>
                        <div class="activity-icon"><i class="bi bi-info-circle"></i></div>
                        <div class="activity-details">
                            <div class="activity-time">Versi Aplikasi</div>
                            <div class="activity-text">{{ config('simonpc.short_name') }} v{{ config('simonpc.version') }}</div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card devices-clay-card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div class="devices-clay-title">
                    <span class="devices-clay-title-icon">
                        <i class="bi bi-shield-lock"></i>
                    </span>
                    <span>Ubah Password</span>
                </div>
            </div>
            <div class="card-body">
                <form id="passwordForm">
                    <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">
                    <div class="devices-filter-panel mb-3">
                        <div class="mb-3">
                            <label class="form-label">Password Lama</label>
                            <input type="password" name="old_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password Baru</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-1">
                            <label class="form-label">Konfirmasi Password</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-clay-primary w-100 justify-content-center py-2">
                        <i class="bi bi-check2-circle"></i> Simpan Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

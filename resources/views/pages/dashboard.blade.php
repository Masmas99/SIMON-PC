@extends('layouts.edmms', [
    'pageTitle' => 'Dashboard',
    'activeMenu' => 'dashboard',
    'extraScripts' => ['assets/js/dashboard.js'],
])

@section('content')
<div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-3">
    <div class="col">
        <div class="stat-card bg-devices">
            <i class="bi bi-pc-display-horizontal stat-icon"></i>
            <div class="stat-label">Total Device</div>
            <div class="stat-value" id="statTotalDevices">0</div>
        </div>
    </div>
    <div class="col">
        <div class="stat-card bg-online">
            <i class="bi bi-wifi stat-icon"></i>
            <div class="stat-label">Online Device</div>
            <div class="stat-value" id="statOnlineDevices">0</div>
        </div>
    </div>
    <div class="col">
        <div class="stat-card bg-offline">
            <i class="bi bi-wifi-off stat-icon"></i>
            <div class="stat-label">Offline Device</div>
            <div class="stat-value" id="statOfflineDevices">0</div>
        </div>
    </div>
    <div class="col">
        <div class="stat-card bg-employees">
            <i class="bi bi-people stat-icon"></i>
            <div class="stat-label">Employees</div>
            <div class="stat-value" id="statTotalEmployees">0</div>
        </div>
    </div>
    <div class="col">
        <div class="stat-card bg-alert">
            <i class="bi bi-bell stat-icon"></i>
            <div class="stat-label">Active Alert</div>
            <div class="stat-value" id="statActiveAlerts">0</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-wifi"></i> Tren Perangkat Online (24 Jam Terakhir)
            </div>
            <div class="card-body chart-card-body">
                <canvas id="trendChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-clock-history"></i> Recent Activity
            </div>
            <div class="card-body p-0">
                <ul class="activity-list px-3" id="recentActivityList">
                    <li class="text-muted small text-center py-3">Memuat...</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-terminal"></i> Recent Command
            </div>
            <div class="card-body p-0">
                <ul class="activity-list px-3" id="recentCommandsList">
                    <li class="text-muted small text-center py-3">Memuat...</li>
                </ul>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-pc-display-horizontal"></i> Recent Device
            </div>
            <div class="card-body p-0 px-3" id="recentDevicesList">
                <div class="text-muted small text-center py-3">Memuat...</div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if (session('just_logged_in'))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        Swal.fire({
            title: 'Selamat datang, {{ e(auth()->user()->full_name ?? auth()->user()->username ?? "User") }}!',
            html: '<p style="margin:0.3rem 0 0 0;">Selamat datang kembali di {{ e(config("edmms.short_name")) }}.</p>',
            icon: 'success',
            showConfirmButton: true,
            confirmButtonText: 'Lanjut',
            allowOutsideClick: false
        });
    });
</script>
@endif
@endpush

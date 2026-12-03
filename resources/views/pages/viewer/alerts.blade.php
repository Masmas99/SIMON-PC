@extends('layouts.edmms', [
    'pageTitle' => 'Alerts',
    'activeMenu' => 'alerts',
    'extraStyles' => ['css/devices.css'],
    'extraScripts' => ['assets/js/alerts.js'],
])

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-12">
        <div class="card devices-clay-card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="devices-clay-title">
                    <span class="devices-clay-title-icon">
                        <i class="bi bi-bell"></i>
                    </span>
                    <span>Alerts &amp; Notifikasi Sistem</span>
                </div>
                <button id="refreshAlertsBtn" type="button" class="btn btn-clay-soft">
                    <i class="bi bi-arrow-clockwise"></i> Refresh
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive devices-table-shell">
                    <table class="table align-middle clay-table" id="alertsTable">
                        <thead>
                            <tr>
                                <th>Device</th>
                                <th>Tipe</th>
                                <th>Pesan</th>
                                <th>Severity</th>
                                <th>Dibuat</th>
                                <th>Diselesaikan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Memuat alert...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

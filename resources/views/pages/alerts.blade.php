@extends('layouts.edmms', [
    'pageTitle' => 'Alerts',
    'activeMenu' => 'alerts',
    'extraStyles' => ['css/pages.css'],
    'extraScripts' => ['assets/js/alerts.js'],
])

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="card page-card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div><i class="bi bi-bell"></i> Alerts</div>
                <button id="refreshAlertsBtn" class="btn btn-sm btn-outline-primary">Refresh</button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered mb-0" id="alertsTable">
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

@extends('layouts.edmms', [
    'pageTitle' => 'Monitoring History',
    'activeMenu' => 'monitoring',
    'activeSubmenu' => 'history',
    'extraStyles' => ['css/monitoring.css', 'css/devices.css'],
    'extraScripts' => ['assets/js/monitoring.js'],
])

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-12">
        <div class="card devices-clay-card h-100">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="devices-clay-title">
                    <span class="devices-clay-title-icon">
                        <i class="bi bi-clock-history"></i>
                    </span>
                    <span>Monitoring History Device</span>
                </div>
            </div>
            <div class="card-body">
                <form class="devices-filter-panel" id="historyFilterForm">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label for="historyDeviceId" class="form-label">Pilih Device</label>
                            <select id="historyDeviceId" class="form-select"></select>
                        </div>
                        <div class="col-md-3">
                            <label for="historyFrom" class="form-label">Dari</label>
                            <input id="historyFrom" type="datetime-local" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label for="historyTo" class="form-label">Sampai</label>
                            <input id="historyTo" type="datetime-local" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <button type="button" id="refreshHistoryBtn" class="btn btn-clay-primary w-100 justify-content-center">
                                <i class="bi bi-arrow-clockwise"></i> Refresh
                            </button>
                        </div>
                    </div>
                </form>

                <div class="table-responsive devices-table-shell">
                    <table class="table align-middle clay-history-table" id="historyTable">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>CPU</th>
                                <th>RAM</th>
                                <th>Disk</th>
                                <th>Upload</th>
                                <th>Download</th>
                                <th>Internet</th>
                                <th>Suhu</th>
                                <th>Uptime</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">Pilih device dan rentang waktu untuk melihat history.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

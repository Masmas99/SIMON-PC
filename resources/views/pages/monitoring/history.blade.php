@extends('layouts.edmms', [
    'pageTitle' => 'Monitoring History',
    'activeMenu' => 'monitoring',
    'activeSubmenu' => 'history',
    'extraStyles' => ['css/monitoring.css'],
    'extraScripts' => ['assets/js/monitoring.js'],
])

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-12">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-clock-history"></i> Monitoring History Device
            </div>
            <div class="card-body">
                <form class="row g-3 align-items-end mb-3" id="historyFilterForm">
                    <div class="col-sm-4">
                        <label for="historyDeviceId" class="form-label">Pilih Device</label>
                        <select id="historyDeviceId" class="form-select"></select>
                    </div>
                    <div class="col-sm-3">
                        <label for="historyFrom" class="form-label">Dari</label>
                        <input id="historyFrom" type="datetime-local" class="form-control">
                    </div>
                    <div class="col-sm-3">
                        <label for="historyTo" class="form-label">Sampai</label>
                        <input id="historyTo" type="datetime-local" class="form-control">
                    </div>
                    <div class="col-sm-2 text-end">
                        <button type="button" id="refreshHistoryBtn" class="btn btn-primary w-100">Refresh</button>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover table-bordered" id="historyTable">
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

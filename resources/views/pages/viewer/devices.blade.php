@extends('layouts.edmms', [
    'pageTitle' => 'Devices',
    'activeMenu' => 'devices',
    'extraStyles' => ['css/devices.css'],
    'extraScripts' => ['assets/js/devices.js'],
])

@section('content')
@php
    $latestAgentVersion = \App\Http\Controllers\AgentInstallerController::latestAgentVersion();
@endphp
<!-- ================= DEVICES TABLE CARD (VIEWER READ-ONLY) ================= -->
<div class="row g-3 mb-3">
    <div class="col-lg-12">
        <div class="card devices-clay-card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="devices-clay-title">
                    <span class="devices-clay-title-icon">
                        <i class="bi bi-pc-display-horizontal"></i>
                    </span>
                    <span>Daftar Perangkat</span>
                </div>
                <span class="devices-updated-pill">
                    <i class="bi bi-eye"></i> Mode Lihat (Read-Only)
                </span>
            </div>
            <div class="card-body">
                <div class="devices-filter-panel">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label for="deviceSearchInput" class="form-label">Cari Device</label>
                            <input id="deviceSearchInput" type="search" class="form-control"
                                placeholder="Hostname, IP, Agent Version, Employee">
                        </div>
                        <div class="col-md-3">
                            <label for="deviceStatusFilter" class="form-label">Filter Status</label>
                            <select id="deviceStatusFilter" class="form-select">
                                <option value="">Semua Status</option>
                                <option value="online">Online</option>
                                <option value="offline">Offline</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="deviceEmployeeFilter" class="form-label">Filter Employee</label>
                            <select id="deviceEmployeeFilter" class="form-select">
                                <option value="">Semua Employee</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="devices-meta-bar">
                    <div id="deviceLastUpdatedLabel" class="devices-updated-pill">
                        <i class="bi bi-clock-history"></i> Terakhir diperbarui: -
                    </div>
                    <button id="deviceRefreshButton" type="button" class="btn btn-clay-soft">
                        <i class="bi bi-arrow-clockwise"></i> Segarkan
                    </button>
                </div>

                <div class="table-responsive devices-table-shell">
                    <table class="table align-middle" id="devicesTable" data-latest-agent-version="{{ $latestAgentVersion }}">
                        <thead>
                            <tr>
                                <th>Hostname</th>
                                <th>IP Address</th>
                                <th>Status</th>
                                <th>Agent Version</th>
                                <th>Last Seen</th>
                                <th>Employee</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Device Detail Modal -->
<div class="modal fade clay-modal" id="deviceDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Device</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="deviceDetailContent" class="row gy-3"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-clay-soft" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

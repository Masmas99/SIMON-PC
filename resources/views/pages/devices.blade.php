@extends('layouts.edmms', [
    'pageTitle' => 'Devices',
    'activeMenu' => 'devices',
    'extraStyles' => ['css/devices.css'],
    'extraScripts' => ['assets/js/devices.js'],
])

@section('content')
@php
    $latestAgentVersion = \App\Http\Controllers\AgentInstallerController::latestAgentVersion();
    $canManageAgents = auth()->user()?->hasRole(['super_admin', 'admin']) ?? false;
@endphp
<!-- ================= DEVICES TABLE CARD ================= -->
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
                <div class="d-flex align-items-center flex-wrap gap-2">
                    @if ($canManageAgents)
                    <button id="updateAllAgentsButton" type="button" class="btn btn-clay-soft"
                        title="Kirim perintah auto-update ke semua PC Online ke versi v{{ $latestAgentVersion }}">
                        <i class="bi bi-cloud-arrow-down-fill text-primary"></i> Update Semua Agent (v{{ $latestAgentVersion }})
                    </button>
                    @endif
                    <button id="addDeviceButton" type="button" class="btn btn-clay-primary">
                        <i class="bi bi-plus-circle"></i> Tambah Device
                    </button>
                </div>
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

<!-- Device Form Modal -->
<div class="modal fade clay-modal" id="deviceFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form id="deviceForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="deviceModalTitle">Tambah Device</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" value="">
                    <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">

                    <div class="row g-3">
                        <div class="col-md-6 device-basic-field">
                            <label class="form-label">Hostname</label>
                            <input type="text" name="hostname" class="form-control" required>
                        </div>
                        <div class="col-md-6 device-advanced-field">
                            <label class="form-label">Agent Version</label>
                            <input type="text" name="agent_version" class="form-control">
                        </div>
                        <div class="col-md-6 device-advanced-field">
                            <label class="form-label">Agent UUID</label>
                            <input type="text" name="agent_uuid" class="form-control">
                        </div>
                        <div class="col-md-6 device-advanced-field">
                            <label class="form-label">API Token</label>
                            <input type="text" name="api_token" class="form-control">
                        </div>
                        <div class="col-md-6 device-advanced-field">
                            <label class="form-label">MAC Address</label>
                            <input type="text" name="mac_address" class="form-control">
                        </div>
                        <div class="col-md-6 device-advanced-field">
                            <label class="form-label">IP Address</label>
                            <input type="text" name="ip_address" class="form-control">
                        </div>
                        <div class="col-md-6 device-basic-field">
                            <label class="form-label">Server / Agent URL</label>
                            <input type="url" name="server_url" class="form-control">
                        </div>
                        <div class="col-md-6 device-advanced-field">
                            <label class="form-label">Public IP</label>
                            <input type="text" name="public_ip" class="form-control">
                        </div>
                        <div class="col-md-6 device-advanced-field">
                            <label class="form-label">OS Name</label>
                            <input type="text" name="os_name" class="form-control">
                        </div>
                        <div class="col-md-6 device-advanced-field">
                            <label class="form-label">OS Version</label>
                            <input type="text" name="os_version" class="form-control">
                        </div>
                        <div class="col-md-6 device-advanced-field">
                            <label class="form-label">OS Build</label>
                            <input type="text" name="os_build" class="form-control">
                        </div>
                        <div class="col-md-6 device-advanced-field">
                            <label class="form-label">Serial Number</label>
                            <input type="text" name="serial_number" class="form-control">
                        </div>
                        <div class="col-md-6 device-advanced-field">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="offline">Offline</option>
                                <option value="online">Online</option>
                            </select>
                        </div>
                        <div class="col-md-6 device-basic-field">
                            <label class="form-label">Assign Employee</label>
                            <select name="employee_id" id="deviceEmployeeId" class="form-select">
                                <option value="">Tanpa Karyawan</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-clay-soft" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="deviceFormSubmit" class="btn btn-clay-primary">Simpan</button>
                </div>
            </form>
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

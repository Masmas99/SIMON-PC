@extends('layouts.edmms', [
    'pageTitle' => 'Devices',
    'activeMenu' => 'devices',
    'extraStyles' => ['css/pages.css'],
    'extraScripts' => ['assets/js/devices.js'],
])

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div><i class="bi bi-pc-display-horizontal"></i> Devices</div>
                <button id="addDeviceButton" type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal"
                    data-bs-target="#deviceFormModal">
                    <i class="bi bi-plus-circle"></i> Tambah Device
                </button>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-3">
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

                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div id="deviceLastUpdatedLabel" class="text-muted">Terakhir diperbarui: -</div>
                    <button id="deviceRefreshButton" type="button" class="btn btn-sm btn-outline-secondary">Segarkan</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped" id="devicesTable">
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

<div class="modal fade" id="deviceFormModal" tabindex="-1" aria-hidden="true">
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
                        <div class="col-md-6 device-basic-field">
                            <label class="form-label">IP Address</label>
                            <input type="text" name="ip_address" class="form-control" required>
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
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="deviceFormSubmit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="deviceDetailModal" tabindex="-1" aria-hidden="true">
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
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

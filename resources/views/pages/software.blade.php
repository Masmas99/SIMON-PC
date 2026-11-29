@extends('layouts.edmms', [
    'pageTitle' => 'Software Inventory',
    'activeMenu' => 'software',
    'extraStyles' => ['css/devices.css'],
    'extraScripts' => ['assets/js/software.js'],
])

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-12">
        <div class="card devices-clay-card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="devices-clay-title">
                    <span class="devices-clay-title-icon">
                        <i class="bi bi-box-seam"></i>
                    </span>
                    <span>Software Inventory</span>
                </div>
            </div>
            <div class="card-body">
                <div class="devices-filter-panel">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5 col-lg-4">
                            <label for="softwareDeviceId" class="form-label">Pilih Device</label>
                            <select id="softwareDeviceId" class="form-select"></select>
                        </div>
                    </div>
                </div>

                <div class="table-responsive devices-table-shell">
                    <table class="table align-middle clay-table" id="softwareTable">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Versi</th>
                                <th>Publisher</th>
                                <th>Tanggal Install</th>
                                <th>Dicatat Pada</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Memuat data software...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

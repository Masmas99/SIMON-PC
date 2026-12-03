@extends('layouts.edmms', [
    'pageTitle' => 'Hardware',
    'activeMenu' => 'hardware',
    'extraStyles' => ['css/pages.css'],
    'extraScripts' => ['assets/js/hardware.js'],
])

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header"><i class="bi bi-cpu"></i> Hardware Inventory</div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-sm-4">
                        <label for="hardwareDeviceId" class="form-label">Pilih Device</label>
                        <select id="hardwareDeviceId" class="form-select"></select>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-body">
                        <div id="hardwareDeviceInfo" class="fw-semibold mb-3">Memuat device...</div>
                        <div class="row" id="hardwareDetail"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

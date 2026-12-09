@extends('layouts.edmms', [
    'pageTitle' => 'Monitoring Realtime',
    'activeMenu' => 'monitoring',
    'activeSubmenu' => 'realtime',
    'extraStyles' => ['css/monitoring.css'],
    'extraScripts' => ['assets/js/monitoring.js'],
])

@section('content')
<div class="row g-3">
    <div class="col-lg-12">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div><i class="bi bi-list-check"></i> Daftar Device Monitoring</div>
                <button id="refreshMonitoringBtn" class="btn btn-sm btn-outline-primary">Refresh</button>
            </div>
            <div class="card-body p-3">
                <div id="monitoringCards" class="monitoring-card-grid"></div>
                <div id="monitoringEmptyState" class="text-center text-muted py-5 d-none">Memuat data...</div>
                <div class="monitor-status-legend" aria-label="Keterangan status perangkat">
                    <span class="monitor-legend-item"><span class="monitor-legend-badge is-online">Online</span> Perangkat aktif</span>
                    <span class="monitor-legend-item"><span class="monitor-legend-badge is-offline">Offline</span> Perangkat tidak aktif</span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="screenshotModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Preview Layar Device</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="screenshotPreviewContainer" class="text-center mb-3">
                    <img id="screenshotPreviewImage" src="" class="img-fluid rounded" alt="Screenshot perangkat">
                </div>
                <div id="screenshotDetails" class="row gx-3 gy-2"></div>
                <div id="screenshotPreviewCaption" class="text-muted small mt-3"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

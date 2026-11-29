@extends('layouts.edmms', [
    'pageTitle' => 'Monitoring Lokasi (Map)',
    'activeMenu' => 'monitoring',
    'activeSubmenu' => 'map',
    'extraStyles' => ['css/devices.css'],
])

@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
<style>
    #deviceLocationMap {
        height: 540px;
        width: 100%;
        border-radius: 20px;
        z-index: 1;
        box-shadow: var(--clay-shadow-inset);
    }

    .map-device-list {
        max-height: 540px;
        overflow-y: auto;
        padding-right: 4px;
    }

    .map-device-item {
        background: #f8fafc;
        border: 1px solid rgba(255, 255, 255, 0.9);
        border-radius: 16px;
        padding: 0.85rem 1rem;
        margin-bottom: 0.65rem;
        cursor: pointer;
        box-shadow: 4px 4px 10px rgba(166, 180, 200, 0.2), -4px -4px 10px #ffffff;
        transition: all 0.2s ease;
    }

    .map-device-item:hover,
    .map-device-item.active {
        background: #ffffff;
        border-color: #3b82f6;
        transform: translateY(-2px);
        box-shadow: 8px 8px 16px rgba(37, 99, 235, 0.16), -4px -4px 12px #ffffff;
    }

    .map-pin-dot {
        width: 18px;
        height: 18px;
        border-radius: 50%;
        border: 3px solid #ffffff;
        box-shadow: 0 3px 10px rgba(15, 23, 42, 0.35);
    }

    .map-pin-dot.online {
        background: #10b981;
        box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.28), 0 3px 10px rgba(15, 23, 42, 0.35);
    }

    .map-pin-dot.offline {
        background: #64748b;
    }

    @media (max-width: 991.98px) {
        #deviceLocationMap {
            height: 380px;
        }
        .map-device-list {
            max-height: 320px;
        }
    }
</style>

<div class="row g-3 mb-3">
    <div class="col-lg-12">
        <div class="card devices-clay-card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="devices-clay-title">
                    <span class="devices-clay-title-icon">
                        <i class="bi bi-geo-alt-fill"></i>
                    </span>
                    <span>Peta Lokasi Device</span>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span id="mapMappedCount" class="devices-updated-pill">
                        <i class="bi bi-pin-map"></i> 0 device terpetakan
                    </span>
                    <button id="refreshMapBtn" type="button" class="btn btn-clay-primary">
                        <i class="bi bi-arrow-clockwise"></i> Refresh
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="devices-filter-panel">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-7">
                            <label for="mapSearchInput" class="form-label">Cari Device / Lokasi</label>
                            <input id="mapSearchInput" type="search" class="form-control"
                                placeholder="Cari hostname, kota/lokasi, atau IP...">
                        </div>
                        <div class="col-md-5">
                            <label for="mapStatusFilter" class="form-label">Filter Status</label>
                            <select id="mapStatusFilter" class="form-select">
                                <option value="">Semua Status</option>
                                <option value="online">Online</option>
                                <option value="offline">Offline</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-lg-8">
                        <div id="deviceLocationMap"></div>
                    </div>
                    <div class="col-lg-4">
                        <div class="map-device-list" id="mapDeviceList">
                            <div class="text-center text-muted py-5">Memuat lokasi device...</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('assets/js/monitoring-map.js') }}"></script>
@endpush

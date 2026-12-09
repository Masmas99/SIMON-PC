@extends('layouts.edmms', [
    'pageTitle' => 'Commands',
    'activeMenu' => 'commands',
    'extraStyles' => ['css/devices.css'],
    'extraScripts' => ['assets/js/commands.js'],
])

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card devices-clay-card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div class="devices-clay-title">
                    <span class="devices-clay-title-icon">
                        <i class="bi bi-terminal"></i>
                    </span>
                    <span>Buat Perintah Remote</span>
                </div>
            </div>
            <div class="card-body">
                <form id="createCommandForm">
                    <div class="devices-filter-panel mb-3">
                        <div class="mb-3">
                            <label for="commandDeviceId" class="form-label">Pilih Device</label>
                            <select id="commandDeviceId" class="form-select" required>
                                <option value="">Memuat device...</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="commandType" class="form-label">Tipe Perintah</label>
                            <select id="commandType" class="form-select" required>
                                <option value="restart">Restart</option>
                                <option value="shutdown">Shutdown</option>
                                <option value="sleep">Sleep</option>
                                <option value="lock">Lock</option>
                                <option value="logoff">Logoff</option>
                                <option value="message">Popup Message</option>
                                @if (config('simonpc.features.wake_on_lan'))
                                    <option value="wake">Wake-on-LAN (Nyalakan PC)</option>
                                @endif
                            </select>
                        </div>
                        <div class="mb-1">
                            <label for="commandPayload" class="form-label">Payload (opsional)</label>
                            <textarea id="commandPayload" class="form-control" rows="4"
                                placeholder="Pesan untuk Popup Message"></textarea>
                            <div id="commandPayloadHelp" class="form-text text-muted mt-2">
                                Kosongkan jika perintah tidak membutuhkan teks tambahan.
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-clay-primary w-100 justify-content-center py-2">
                        <i class="bi bi-send-fill"></i> Kirim Perintah
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card devices-clay-card h-100">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="devices-clay-title">
                    <span class="devices-clay-title-icon">
                        <i class="bi bi-list-check"></i>
                    </span>
                    <span>Riwayat Perintah Remote</span>
                </div>
                <button type="button" id="cancelAllPendingBtn" class="btn btn-sm btn-outline-danger d-none">
                    <i class="bi bi-x-octagon"></i> Batalkan Semua Pending
                </button>
            </div>
            <div class="card-body d-flex flex-column">
                <div class="table-responsive devices-table-shell flex-grow-1">
                    <table class="table align-middle clay-table" id="commandsTable">
                        <thead>
                            <tr>
                                <th>Device</th>
                                <th>Perintah</th>
                                <th>Payload</th>
                                <th>Status</th>
                                <th>Hasil</th>
                                <th>User</th>
                                <th>Dibuat</th>
                                <th>Dieksekusi</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 mt-2 border-top"
                    id="commandsPagination">
                    <div id="commandsPageInfo" class="devices-updated-pill">Memuat perintah...</div>
                    <div class="d-flex gap-2">
                        <button type="button" id="commandsPrevBtn" class="btn btn-clay-soft" disabled>
                            <i class="bi bi-chevron-left"></i> Previous
                        </button>
                        <button type="button" id="commandsNextBtn" class="btn btn-clay-soft" disabled>
                            Next <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

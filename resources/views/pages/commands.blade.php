@extends('layouts.edmms', [
    'pageTitle' => 'Commands',
    'activeMenu' => 'commands',
    'extraStyles' => ['css/pages.css'],
    'extraScripts' => ['assets/js/commands.js'],
])

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card page-card h-100 commands-panel">
            <div class="card-header"><i class="bi bi-play-circle"></i> Buat Perintah Remote</div>
            <div class="card-body">
                <form id="createCommandForm">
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
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="commandPayload" class="form-label">Payload (opsional)</label>
                        <textarea id="commandPayload" class="form-control" rows="4"
                            placeholder="Pesan untuk Popup Message"></textarea>
                        <div id="commandPayloadHelp" class="form-text text-muted">
                            Kosongkan jika perintah tidak membutuhkan teks tambahan.
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Kirim Perintah</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card page-card h-100">
            <div class="card-header"><i class="bi bi-list-check"></i> Riwayat Perintah Remote</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered mb-0" id="commandsTable">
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
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 border-top"
                    id="commandsPagination">
                    <div id="commandsPageInfo" class="text-muted">Memuat perintah...</div>
                    <div>
                        <button type="button" id="commandsPrevBtn" class="btn btn-sm btn-outline-secondary me-2" disabled>Previous</button>
                        <button type="button" id="commandsNextBtn" class="btn btn-sm btn-outline-secondary" disabled>Next</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

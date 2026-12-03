@extends('layouts.edmms', [
    'pageTitle' => 'Divisions',
    'activeMenu' => 'divisions',
    'extraStyles' => ['css/devices.css'],
    'extraScripts' => ['assets/js/master.js'],
])

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-12">
        <div class="card devices-clay-card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="devices-clay-title">
                    <span class="devices-clay-title-icon">
                        <i class="bi bi-diagram-3"></i>
                    </span>
                    <span>Divisions</span>
                </div>
                <button type="button" class="btn btn-clay-primary" data-open-division="1">
                    <i class="bi bi-plus-circle"></i> Tambah Divisi
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive devices-table-shell">
                    <table class="table align-middle clay-table">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Deskripsi</th>
                                <th>Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="divisionTableBody">
                            @forelse ($divisions as $division)
                                <tr>
                                    <td>{{ $division->name ?? '-' }}</td>
                                    <td>{{ $division->description ?? '-' }}</td>
                                    <td>{{ $division->created_at?->format('d M Y H:i') ?? '-' }}</td>
                                    <td>
                                        <div class="device-action-group">
                                            <button type="button" class="btn-clay-action btn-edit" data-action="edit"
                                                data-item='@json($division)'><i class="bi bi-pencil"></i> Edit</button>
                                            <button type="button" class="btn-clay-action btn-delete" data-action="delete"
                                                data-id="{{ $division->id }}"><i class="bi bi-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Belum ada data divisi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade clay-modal" id="divisionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="divisionForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="divisionModalTitle">Tambah Divisi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" value="">
                    <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">
                    <div class="mb-3">
                        <label class="form-label">Nama Divisi</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-clay-soft" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-clay-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@extends('layouts.edmms', [
    'pageTitle' => 'Divisions',
    'activeMenu' => 'divisions',
    'extraStyles' => ['css/pages.css'],
    'extraScripts' => ['assets/js/master.js'],
])

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-12">
        <div class="card page-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div><i class="bi bi-diagram-3"></i> Divisions</div>
                <button type="button" class="btn btn-sm btn-light" data-open-division="1" data-bs-toggle="modal"
                    data-bs-target="#divisionModal">
                    <i class="bi bi-plus-circle"></i> Tambah Divisi
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped align-middle">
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
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-action="edit"
                                            data-item='@json($division)'>Edit</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-action="delete"
                                            data-id="{{ $division->id }}">Delete</button>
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

<div class="modal fade" id="divisionModal" tabindex="-1" aria-hidden="true">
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
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@extends('layouts.edmms', [
    'pageTitle' => 'Employees',
    'activeMenu' => 'employees',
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
                        <i class="bi bi-people"></i>
                    </span>
                    <span>Employees</span>
                </div>
                <button type="button" class="btn btn-clay-primary" data-open-employee="1">
                    <i class="bi bi-plus-circle"></i> Tambah Karyawan
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive devices-table-shell">
                    <table class="table align-middle clay-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama</th>
                                <th>Jabatan</th>
                                <th>Divisi</th>
                                <th>Email</th>
                                <th>Telepon</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="employeeTableBody">
                            @forelse ($employees as $employee)
                                <tr>
                                    <td>{{ $employee->employee_code ?? '-' }}</td>
                                    <td>{{ $employee->full_name ?? '-' }}</td>
                                    <td>{{ $employee->position ?? '-' }}</td>
                                    <td>{{ $employee->division_name ?? '-' }}</td>
                                    <td>{{ $employee->email ?? '-' }}</td>
                                    <td>{{ $employee->phone ?? '-' }}</td>
                                    <td>
                                        <div class="device-action-group">
                                            <button type="button" class="btn-clay-action btn-edit" data-action="edit"
                                                data-item='@json($employee)'><i class="bi bi-pencil"></i> Edit</button>
                                            <button type="button" class="btn-clay-action btn-delete" data-action="delete"
                                                data-id="{{ $employee->id }}"><i class="bi bi-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Belum ada data karyawan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade clay-modal" id="employeeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="employeeForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="employeeModalTitle">Tambah Karyawan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" value="">
                    <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Kode Pegawai</label>
                            <input type="text" name="employee_code" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Jabatan</label>
                            <input type="text" name="position" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Divisi</label>
                            <select name="division_id" class="form-select">
                                <option value="">Tanpa Divisi</option>
                                @foreach ($divisions as $division)
                                    <option value="{{ $division->id }}">{{ $division->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Telepon</label>
                            <input type="text" name="phone" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="is_active" class="form-select">
                                <option value="1">Aktif</option>
                                <option value="0">Non-Aktif</option>
                            </select>
                        </div>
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

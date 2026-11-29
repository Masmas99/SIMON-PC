@extends('layouts.edmms', [
    'pageTitle' => 'Software Inventory',
    'activeMenu' => 'software',
    'extraStyles' => ['css/pages.css'],
    'extraScripts' => ['assets/js/software.js'],
])

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header"><i class="bi bi-box-seam"></i> Software Inventory</div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-sm-4">
                        <label for="softwareDeviceId" class="form-label">Pilih Device</label>
                        <select id="softwareDeviceId" class="form-select"></select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-striped" id="softwareTable">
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

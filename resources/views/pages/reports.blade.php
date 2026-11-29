@extends('layouts.edmms', [
    'pageTitle' => 'Reports',
    'activeMenu' => 'reports',
    'extraStyles' => ['css/pages.css'],
])

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card page-card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted">Total Devices</div>
                        <h3 class="mb-0">{{ $summary['devices'] }}</h3>
                    </div>
                    <i class="bi bi-pc-display-horizontal fs-2 text-primary"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card page-card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted">Online / Offline</div>
                        <h3 class="mb-0">{{ $summary['online_devices'] }} / {{ $summary['offline_devices'] }}</h3>
                    </div>
                    <i class="bi bi-activity fs-2 text-success"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card page-card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted">Users &amp; Employees</div>
                        <h3 class="mb-0">{{ $summary['users'] }} / {{ $summary['employees'] }}</h3>
                    </div>
                    <i class="bi bi-people fs-2 text-info"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card page-card">
            <div class="card-header"><i class="bi bi-bell"></i> Recent Alerts</div>
            <div class="card-body">
                <ul class="list-group list-group-flush">
                    @forelse ($alerts as $alert)
                        @php
                            $badgeClass = $alert->severity === 'critical' ? 'danger' : ($alert->severity === 'warning' ? 'warning' : 'secondary');
                        @endphp
                        <li class="list-group-item px-0">
                            <div class="d-flex justify-content-between">
                                <span>{{ $alert->message ?? '-' }}</span>
                                <span class="badge bg-{{ $badgeClass }}">{{ $alert->severity ?? '-' }}</span>
                            </div>
                            <div class="text-muted small">
                                Device: {{ $alert->hostname ?? '-' }} &bull;
                                {{ $alert->created_at ? \Carbon\Carbon::parse($alert->created_at)->format('d M Y H:i') : '-' }}
                            </div>
                        </li>
                    @empty
                        <li class="list-group-item px-0 text-muted text-center">Belum ada alert.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card page-card">
            <div class="card-header"><i class="bi bi-clock-history"></i> Recent Activity</div>
            <div class="card-body">
                <ul class="list-group list-group-flush">
                    @forelse ($activity as $item)
                        <li class="list-group-item px-0">
                            <div class="fw-semibold">{{ $item->action ?? '-' }}</div>
                            <div class="text-muted small">{{ $item->description ?? '-' }}</div>
                            <div class="text-muted small">
                                By {{ $item->full_name ?? '-' }} &bull;
                                {{ $item->created_at ? \Carbon\Carbon::parse($item->created_at)->format('d M Y H:i') : '-' }}
                            </div>
                        </li>
                    @empty
                        <li class="list-group-item px-0 text-muted text-center">Belum ada aktivitas.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

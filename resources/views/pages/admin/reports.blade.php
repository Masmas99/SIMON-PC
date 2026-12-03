@extends('layouts.edmms', [
    'pageTitle' => 'Reports',
    'activeMenu' => 'reports',
    'extraStyles' => ['css/devices.css'],
])

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card bg-devices">
            <i class="bi bi-pc-display-horizontal stat-icon"></i>
            <div class="stat-label">Total Devices</div>
            <div class="stat-value">{{ $summary['devices'] }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card bg-online">
            <i class="bi bi-activity stat-icon"></i>
            <div class="stat-label">Online / Offline</div>
            <div class="stat-value">{{ $summary['online_devices'] }} / {{ $summary['offline_devices'] }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card bg-employees">
            <i class="bi bi-people stat-icon"></i>
            <div class="stat-label">Users &amp; Employees</div>
            <div class="stat-value">{{ $summary['users'] }} / {{ $summary['employees'] }}</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card devices-clay-card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div class="devices-clay-title">
                    <span class="devices-clay-title-icon">
                        <i class="bi bi-bell"></i>
                    </span>
                    <span>Recent Alerts</span>
                </div>
            </div>
            <div class="card-body">
                <ul class="activity-list">
                    @forelse ($alerts as $alert)
                        @php
                            $badgeClass = $alert->severity === 'critical' ? 'danger' : ($alert->severity === 'warning' ? 'warning text-dark' : 'secondary');
                        @endphp
                        <li>
                            <div class="activity-icon">
                                <i class="bi bi-exclamation-triangle"></i>
                            </div>
                            <div class="activity-details">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span class="activity-text">{{ $alert->message ?? '-' }}</span>
                                    <span class="badge rounded-pill bg-{{ $badgeClass }}">{{ $alert->severity ?? '-' }}</span>
                                </div>
                                <div class="activity-time mt-1">
                                    Device: {{ $alert->hostname ?? '-' }} &middot;
                                    {{ $alert->created_at ? \Carbon\Carbon::parse($alert->created_at)->format('d M Y H:i') : '-' }}
                                </div>
                            </div>
                        </li>
                    @empty
                        <li class="justify-content-center text-muted">Belum ada alert.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card devices-clay-card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div class="devices-clay-title">
                    <span class="devices-clay-title-icon">
                        <i class="bi bi-clock-history"></i>
                    </span>
                    <span>Recent Activity</span>
                </div>
            </div>
            <div class="card-body">
                <ul class="activity-list">
                    @forelse ($activity as $item)
                        <li>
                            <div class="activity-icon">
                                <i class="bi bi-lightning-charge"></i>
                            </div>
                            <div class="activity-details">
                                <div class="activity-text">{{ $item->action ?? '-' }}</div>
                                <div class="small text-muted">{{ $item->description ?? '-' }}</div>
                                <div class="activity-time mt-1">
                                    By {{ $item->full_name ?? 'System' }} &middot;
                                    {{ $item->created_at ? \Carbon\Carbon::parse($item->created_at)->format('d M Y H:i') : '-' }}
                                </div>
                            </div>
                        </li>
                    @empty
                        <li class="justify-content-center text-muted">Belum ada aktivitas.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

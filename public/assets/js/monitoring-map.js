(function () {
    'use strict';

    const baseUrl = window.edmmsBaseUrl || '';
    let map = null;
    let markerLayer = null;
    let markersById = {};
    let allDevices = [];

    function escapeHtml(value) {
        return String(value ?? '-')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function createPinIcon(status) {
        const cls = String(status).toLowerCase() === 'online' ? 'online' : 'offline';
        return L.divIcon({
            className: 'custom-simon-pin',
            html: `<div class="map-pin-dot ${cls}"></div>`,
            iconSize: [18, 18],
            iconAnchor: [9, 9],
            popupAnchor: [0, -10],
        });
    }

    function buildPopupHtml(device) {
        const isOnline = String(device.status).toLowerCase() === 'online';
        const statusBadge = isOnline
            ? '<span class="badge bg-success">Online</span>'
            : '<span class="badge bg-secondary">Offline</span>';
        const gmapsUrl = `https://www.google.com/maps?q=${encodeURIComponent(device.latitude)},${encodeURIComponent(device.longitude)}`;

        return `
            <div style="min-width: 210px; font-family: 'Segoe UI', sans-serif;">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                    <strong>${escapeHtml(device.hostname)}</strong>
                    ${statusBadge}
                </div>
                <div class="small text-muted mb-1">
                    <i class="bi bi-geo-alt"></i> ${escapeHtml(device.location_label || 'Lokasi terdeteksi')}
                </div>
                <div class="small mb-1">
                    <strong>IP:</strong> ${escapeHtml(device.ip_address || '-')}
                    ${device.public_ip ? ` &middot; <strong>Public:</strong> ${escapeHtml(device.public_ip)}` : ''}
                </div>
                <div class="small mb-2">
                    <strong>CPU:</strong> ${device.cpu_usage ?? '-'}% &middot;
                    <strong>RAM:</strong> ${device.ram_usage ?? '-'}%
                </div>
                <a href="${gmapsUrl}" target="_blank" rel="noopener" class="btn btn-sm btn-primary w-100 text-white">
                    <i class="bi bi-box-arrow-up-right"></i> Buka di Google Maps
                </a>
            </div>
        `;
    }

    function renderMapAndList() {
        const searchVal = (document.getElementById('mapSearchInput')?.value || '').trim().toLowerCase();
        const statusVal = (document.getElementById('mapStatusFilter')?.value || '').trim().toLowerCase();
        const listEl = document.getElementById('mapDeviceList');
        const countEl = document.getElementById('mapMappedCount');

        const filtered = allDevices.filter((d) => {
            if (statusVal && String(d.status).toLowerCase() !== statusVal) {
                return false;
            }
            if (searchVal) {
                const hay = [d.hostname, d.location_label, d.ip_address, d.public_ip, d.employee_name]
                    .filter(Boolean)
                    .join(' ')
                    .toLowerCase();
                if (!hay.includes(searchVal)) {
                    return false;
                }
            }
            return true;
        });

        markerLayer.clearLayers();
        markersById = {};
        const bounds = [];

        filtered.forEach((device) => {
            const lat = parseFloat(device.latitude);
            const lng = parseFloat(device.longitude);
            if (Number.isFinite(lat) && Number.isFinite(lng)) {
                const marker = L.marker([lat, lng], { icon: createPinIcon(device.status) })
                    .bindPopup(buildPopupHtml(device))
                    .addTo(markerLayer);
                markersById[device.id] = marker;
                bounds.push([lat, lng]);
            }
        });

        if (countEl) {
            countEl.innerHTML = `<i class="bi bi-pin-map"></i> ${bounds.length} / ${filtered.length} device terpetakan`;
        }

        if (bounds.length === 1) {
            map.setView(bounds[0], 13);
        } else if (bounds.length > 1) {
            map.fitBounds(bounds, { padding: [40, 40], maxZoom: 14 });
        }

        if (!listEl) return;

        if (filtered.length === 0) {
            listEl.innerHTML = '<div class="text-center text-muted py-5">Tidak ada device yang cocok.</div>';
            return;
        }

        listEl.innerHTML = filtered.map((device) => {
            const isOnline = String(device.status).toLowerCase() === 'online';
            const badge = isOnline
                ? '<span class="badge bg-success">Online</span>'
                : '<span class="badge bg-secondary">Offline</span>';
            const hasCoords = Number.isFinite(parseFloat(device.latitude)) && Number.isFinite(parseFloat(device.longitude));
            const locText = hasCoords
                ? escapeHtml(device.location_label || `${device.latitude}, ${device.longitude}`)
                : 'Koordinat belum tersedia (tunggu koneksi public IP)';

            return `
                <div class="map-device-item" data-device-id="${escapeHtml(device.id)}">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold text-dark">${escapeHtml(device.hostname)}</span>
                        ${badge}
                    </div>
                    <div class="small text-muted">
                        <i class="bi bi-geo-alt-fill text-primary"></i> ${locText}
                    </div>
                    <div class="small text-muted mt-1">
                        IP: ${escapeHtml(device.ip_address || '-')} ${device.public_ip ? `&middot; ${escapeHtml(device.public_ip)}` : ''}
                    </div>
                </div>
            `;
        }).join('');
    }

    function loadMapDevices() {
        window.edmmsFetch(`${baseUrl}/ajax/monitoring?action=map`)
            .then((res) => {
                allDevices = Array.isArray(res.data) ? res.data : [];
                renderMapAndList();
            })
            .catch((err) => {
                const listEl = document.getElementById('mapDeviceList');
                if (listEl) {
                    listEl.innerHTML = `<div class="text-center text-danger py-4">${escapeHtml(err.message)}</div>`;
                }
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const mapEl = document.getElementById('deviceLocationMap');
        if (!mapEl || typeof L === 'undefined') {
            return;
        }

        map = L.map('deviceLocationMap').setView([-2.5489, 118.0149], 5);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors',
        }).addTo(map);
        markerLayer = L.layerGroup().addTo(map);

        document.getElementById('mapSearchInput')?.addEventListener('input', renderMapAndList);
        document.getElementById('mapStatusFilter')?.addEventListener('change', renderMapAndList);
        document.getElementById('refreshMapBtn')?.addEventListener('click', loadMapDevices);

        document.getElementById('mapDeviceList')?.addEventListener('click', function (e) {
            const item = e.target.closest('.map-device-item');
            if (!item) return;

            document.querySelectorAll('.map-device-item.active').forEach((el) => el.classList.remove('active'));
            item.classList.add('active');

            const id = item.getAttribute('data-device-id');
            const marker = markersById[id];
            if (marker) {
                map.flyTo(marker.getLatLng(), 14, { duration: 0.7 });
                marker.openPopup();
            } else if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'info',
                    title: 'Lokasi Belum Tersedia',
                    text: 'Device ini belum memiliki koordinat lokasi. Pastikan device pernah terhubung ke internet (Public IP) lalu klik Refresh.',
                });
            }
        });

        loadMapDevices();
    });
})();

(function () {
    'use strict';

    const baseUrl = window.edmmsBaseUrl || '';
    let map = null;
    let markerLayer = null;
    let markersById = {};
    let allDevices = [];
    let canEdit = false;
    let hasInitialFit = false;

    // Pin picker state
    let pickingDevice = null;
    let pickerMarker = null;

    function escapeHtml(value) {
        return String(value ?? '-')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function sourceBadgeHtml(source) {
        if (source === 'manual') {
            return '<span class="map-source-pill manual"><i class="bi bi-pin-angle-fill"></i> Pin Manual</span>';
        }
        if (source === 'gps') {
            return '<span class="map-source-pill gps"><i class="bi bi-crosshair"></i> GPS Windows</span>';
        }
        if (source === 'ip') {
            return '<span class="map-source-pill ip"><i class="bi bi-wifi"></i> Perkiraan IP</span>';
        }
        return '';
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
        const editBtn = canEdit
            ? `<button type="button" class="btn btn-sm btn-outline-primary w-100 mt-1 js-start-pin-pick" data-device-id="${escapeHtml(device.id)}">
                   <i class="bi bi-crosshair2"></i> Atur Lokasi Tepat
               </button>`
            : '';

        return `
            <div style="min-width: 220px; font-family: 'Segoe UI', sans-serif;">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                    <strong>${escapeHtml(device.hostname)}</strong>
                    ${statusBadge}
                </div>
                <div class="mb-1">${sourceBadgeHtml(device.location_source)}</div>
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
                ${editBtn}
            </div>
        `;
    }

    function updatePickerMarker(lat, lng, shouldCenter) {
        const latNum = parseFloat(lat);
        const lngNum = parseFloat(lng);
        if (!Number.isFinite(latNum) || !Number.isFinite(lngNum)) return;

        const coordsInput = document.getElementById('pinCoordsInput');
        if (coordsInput) {
            coordsInput.value = `${latNum.toFixed(6)}, ${lngNum.toFixed(6)}`;
        }

        if (!pickerMarker) {
            pickerMarker = L.marker([latNum, lngNum], { draggable: true }).addTo(map);
            pickerMarker.on('dragend', function () {
                const pos = pickerMarker.getLatLng();
                if (coordsInput) {
                    coordsInput.value = `${pos.lat.toFixed(6)}, ${pos.lng.toFixed(6)}`;
                }
            });
        } else {
            pickerMarker.setLatLng([latNum, lngNum]);
        }

        if (shouldCenter) {
            map.flyTo([latNum, lngNum], Math.max(map.getZoom(), 16), { duration: 0.6 });
        }
    }

    function startPinPicking(deviceId) {
        if (!canEdit) return;
        const device = allDevices.find((d) => String(d.id) === String(deviceId));
        if (!device) return;

        pickingDevice = device;
        const bar = document.getElementById('mapPinPickerBar');
        const nameEl = document.getElementById('pinPickerDeviceName');
        const coordsInput = document.getElementById('pinCoordsInput');
        const labelInput = document.getElementById('pinLabelInput');
        const mapEl = document.getElementById('deviceLocationMap');

        if (nameEl) nameEl.textContent = device.hostname;
        if (labelInput) labelInput.value = device.location_source === 'manual' ? (device.location_label || '') : '';
        if (bar) bar.classList.remove('d-none');
        if (mapEl) mapEl.classList.add('pin-picking-active');

        map.closePopup();

        const lat = parseFloat(device.latitude);
        const lng = parseFloat(device.longitude);
        if (Number.isFinite(lat) && Number.isFinite(lng)) {
            updatePickerMarker(lat, lng, true);
        } else {
            if (coordsInput) coordsInput.value = '';
            if (pickerMarker) {
                map.removeLayer(pickerMarker);
                pickerMarker = null;
            }
        }

        bar?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function stopPinPicking() {
        pickingDevice = null;
        if (pickerMarker) {
            map.removeLayer(pickerMarker);
            pickerMarker = null;
        }
        document.getElementById('mapPinPickerBar')?.classList.add('d-none');
        document.getElementById('deviceLocationMap')?.classList.remove('pin-picking-active');
    }

    function parseCoordsText(text) {
        const parts = String(text || '').split(',').map((s) => parseFloat(s.trim()));
        if (parts.length !== 2 || !Number.isFinite(parts[0]) || !Number.isFinite(parts[1])) {
            return null;
        }
        if (parts[0] < -90 || parts[0] > 90 || parts[1] < -180 || parts[1] > 180) {
            return null;
        }
        return { lat: parts[0], lng: parts[1] };
    }

    function savePickedLocation(resetAuto) {
        if (!pickingDevice) return;
        const saveBtn = document.getElementById('pinSaveBtn');

        let body = {
            device_id: pickingDevice.id,
        };

        if (resetAuto) {
            body.reset_auto = true;
        } else {
            const parsed = parseCoordsText(document.getElementById('pinCoordsInput')?.value);
            if (!parsed) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Koordinat Belum Dipilih',
                        text: 'Klik titik di peta, klik tombol "GPS Saya", atau masukkan koordinat format: -6.208800, 106.845600',
                    });
                }
                return;
            }
            body.latitude = parsed.lat;
            body.longitude = parsed.lng;
            body.location_label = (document.getElementById('pinLabelInput')?.value || '').trim();
        }

        if (saveBtn) saveBtn.disabled = true;

        window.edmmsFetch(`${baseUrl}/ajax/monitoring?action=update_location`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body),
        })
            .then((res) => {
                stopPinPicking();
                loadMapDevices();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: res.message || 'Lokasi device diperbarui.',
                        timer: 1800,
                        showConfirmButton: false,
                    });
                }
            })
            .catch((err) => {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: err.message });
                }
            })
            .finally(() => {
                if (saveBtn) saveBtn.disabled = false;
            });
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
            countEl.innerHTML = `<i class="bi bi-broadcast text-success"></i> Live &middot; ${bounds.length} / ${filtered.length} device terpetakan`;
        }

        if (!pickingDevice && !hasInitialFit && bounds.length > 0) {
            hasInitialFit = true;
            if (bounds.length === 1) {
                map.setView(bounds[0], 15);
            } else {
                map.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });
            }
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
                : 'Koordinat belum tersedia';
            const pinActionBtn = canEdit
                ? `<button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 js-start-pin-pick" data-device-id="${escapeHtml(device.id)}" title="Atur titik lokasi tepat di peta">
                       <i class="bi bi-crosshair2"></i> Set Lokasi
                   </button>`
                : '';

            return `
                <div class="map-device-item" data-device-id="${escapeHtml(device.id)}">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold text-dark">${escapeHtml(device.hostname)}</span>
                        ${badge}
                    </div>
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                        ${sourceBadgeHtml(device.location_source)}
                        ${pinActionBtn}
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

        canEdit = mapEl.getAttribute('data-can-edit') === '1';

        const streetLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors',
        });

        const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: 'Tiles &copy; Esri',
        });

        map = L.map('deviceLocationMap', {
            center: [-2.5489, 118.0149],
            zoom: 5,
            layers: [streetLayer],
        });

        L.control.layers({
            'Peta Jalan': streetLayer,
            'Satelit': satelliteLayer,
        }, null, { position: 'topright' }).addTo(map);

        markerLayer = L.layerGroup().addTo(map);

        map.on('click', function (e) {
            if (!pickingDevice) return;
            updatePickerMarker(e.latlng.lat, e.latlng.lng, false);
        });

        document.getElementById('mapSearchInput')?.addEventListener('input', function () {
            hasInitialFit = false;
            renderMapAndList();
        });
        document.getElementById('mapStatusFilter')?.addEventListener('change', function () {
            hasInitialFit = false;
            renderMapAndList();
        });
        document.getElementById('refreshMapBtn')?.addEventListener('click', function () {
            hasInitialFit = false;
            loadMapDevices();
        });

        // Pin picker controls
        document.getElementById('pinCoordsInput')?.addEventListener('change', function () {
            const parsed = parseCoordsText(this.value);
            if (parsed) {
                updatePickerMarker(parsed.lat, parsed.lng, true);
            }
        });

        document.getElementById('pinUseMyGpsBtn')?.addEventListener('click', function () {
            if (!navigator.geolocation) {
                Swal?.fire({ icon: 'warning', title: 'Tidak Didukung', text: 'Browser Anda tidak mendukung GPS / Geolocation.' });
                return;
            }
            const btn = this;
            btn.disabled = true;
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    btn.disabled = false;
                    updatePickerMarker(pos.coords.latitude, pos.coords.longitude, true);
                },
                function (err) {
                    btn.disabled = false;
                    Swal?.fire({
                        icon: 'warning',
                        title: 'GPS Tidak Dapat Diakses',
                        text: err.message || 'Pastikan izin lokasi browser aktif dan akses melalui HTTPS.',
                    });
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });

        document.getElementById('pinSaveBtn')?.addEventListener('click', () => savePickedLocation(false));
        document.getElementById('pinResetAutoBtn')?.addEventListener('click', () => savePickedLocation(true));
        document.getElementById('pinCancelBtn')?.addEventListener('click', stopPinPicking);

        // Delegate "Set Lokasi" button inside both list & Leaflet popups
        document.addEventListener('click', function (e) {
            const pickBtn = e.target.closest('.js-start-pin-pick');
            if (pickBtn) {
                e.stopPropagation();
                startPinPicking(pickBtn.getAttribute('data-device-id'));
                return;
            }

            const item = e.target.closest('.map-device-item');
            if (!item) return;

            document.querySelectorAll('.map-device-item.active').forEach((el) => el.classList.remove('active'));
            item.classList.add('active');

            const id = item.getAttribute('data-device-id');
            const marker = markersById[id];
            if (marker) {
                map.flyTo(marker.getLatLng(), 16, { duration: 0.7 });
                marker.openPopup();
            } else if (canEdit) {
                startPinPicking(id);
            } else if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'info',
                    title: 'Lokasi Belum Tersedia',
                    text: 'Device ini belum memiliki koordinat lokasi.',
                });
            }
        });

        loadMapDevices();
        setInterval(function () {
            if (!pickingDevice) {
                loadMapDevices();
            }
        }, 10000);
    });
})();

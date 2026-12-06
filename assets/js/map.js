/**
 * Rendezvouya — Mini-Carte interactive (Leaflet + OpenStreetMap) & Calcul de distance (Haversine)
 */
document.addEventListener('DOMContentLoaded', () => {
    const TUNIS_DEFAULT = { lat: 36.8065, lng: 10.1815 };

    const haversineKm = (lat1, lon1, lat2, lon2) => {
        const toRad = (deg) => (deg * Math.PI) / 180;
        const R = 6371;
        const dLat = toRad(lat2 - lat1);
        const dLon = toRad(lon2 - lon1);
        const a =
            Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
            Math.sin(dLon / 2) * Math.sin(dLon / 2);
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    };

    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const formatDist = (km) => {
        if (km < 1) return `${Math.round(km * 1000)} m de vous`;
        return `${km.toFixed(1)} km de vous`;
    };

    // ------------------------------------------------------------------
    // 1. MINI-CARTE ANNUAIRE MEDECINS + DISTANCE SUR LES CARTES
    // ------------------------------------------------------------------
    const dirMapEl = document.getElementById('doctors-mini-map');
    if (dirMapEl && typeof L !== 'undefined') {
        let doctors = [];
        try {
            doctors = JSON.parse(dirMapEl.dataset.doctors || '[]');
        } catch (err) {
            doctors = [];
        }

        const map = L.map(dirMapEl).setView([TUNIS_DEFAULT.lat, TUNIS_DEFAULT.lng], 11);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; OpenStreetMap',
        }).addTo(map);

        let userMarker = null;
        let userCoords = { ...TUNIS_DEFAULT };
        const statusEl = document.getElementById('map-location-status');

        const doctorMarkers = [];
        doctors.forEach((doc) => {
            if (doc.lat === null || doc.lng === null) return;
            const marker = L.circleMarker([doc.lat, doc.lng], {
                radius: 8,
                fillColor: '#dc2626',
                color: '#ffffff',
                weight: 2.5,
                opacity: 1,
                fillOpacity: 0.95,
            }).addTo(map);

            const safeName = escapeHtml(doc.name);
            const safeSpec = escapeHtml(doc.specialty);
            const safeFee = escapeHtml(doc.fee);
            const safeAddr = escapeHtml(doc.address || doc.governorate);
            const safeId = encodeURIComponent(String(doc.id ?? ''));

            marker.bindPopup(
                `<div style="min-width:190px;font-family:Inter,sans-serif;">
                    <strong style="font-size:0.95rem;">${safeName}</strong><br>
                    <span style="color:#b91c1c;font-weight:600;font-size:0.82rem;">${safeSpec}</span> &bull;
                    <strong>${safeFee} TND</strong><br>
                    <small style="color:#475569;">${safeAddr}</small><br>
                    <a href="index.php?action=doctor_profile&id=${safeId}" style="display:inline-block;margin-top:6px;font-weight:600;color:#b91c1c;">Voir le profil &rarr;</a>
                </div>`
            );
            doctorMarkers.push({ doc, marker });
        });

        const updateDistances = (coords, isRealGps) => {
            userCoords = coords;

            if (userMarker) {
                userMarker.setLatLng([coords.lat, coords.lng]);
            } else {
                userMarker = L.circleMarker([coords.lat, coords.lng], {
                    radius: 9,
                    fillColor: '#2563eb',
                    color: '#ffffff',
                    weight: 3,
                    opacity: 1,
                    fillOpacity: 1,
                }).addTo(map).bindPopup('<strong>Votre position</strong>');
            }

            if (statusEl) {
                statusEl.textContent = isRealGps
                    ? 'Position GPS détectée — distances calculées depuis votre position.'
                    : 'Position par défaut (Tunis) — cliquez sur « Me localiser » pour votre position GPS.';
            }

            const cards = document.querySelectorAll('.doctor-card[data-lat][data-lng]');
            cards.forEach((card) => {
                const lat = parseFloat(card.dataset.lat || '');
                const lng = parseFloat(card.dataset.lng || '');
                const badge = card.querySelector('.js-distance-badge');
                if (!Number.isNaN(lat) && !Number.isNaN(lng) && badge) {
                    const km = haversineKm(coords.lat, coords.lng, lat, lng);
                    card.dataset.distanceKm = km.toFixed(3);
                    badge.innerHTML = `<i class="fa-solid fa-route" aria-hidden="true"></i> à ${formatDist(km)}`;
                    badge.classList.remove('is-hidden');
                }
            });

            if (isRealGps) {
                map.setView([coords.lat, coords.lng], 12);
            } else if (doctorMarkers.length > 0) {
                const bounds = L.latLngBounds([[coords.lat, coords.lng]]);
                doctorMarkers.forEach(({ doc }) => bounds.extend([doc.lat, doc.lng]));
                map.fitBounds(bounds, { padding: [30, 30], maxZoom: 12 });
            }
        };

        const serverLat = parseFloat(dirMapEl.dataset.userLat || String(TUNIS_DEFAULT.lat));
        const serverLng = parseFloat(dirMapEl.dataset.userLng || String(TUNIS_DEFAULT.lng));
        const serverHasGps = dirMapEl.dataset.hasGps === '1';

        const redirectWithCoords = (lat, lng) => {
            const url = new URL(window.location.href);
            url.searchParams.set('action', 'directory');
            url.searchParams.set('lat', lat.toFixed(6));
            url.searchParams.set('lng', lng.toFixed(6));
            url.searchParams.set('page', '1');
            window.location.href = url.toString();
        };

        const locateUser = (forceReload = false) => {
            if (!navigator.geolocation) {
                updateDistances({ lat: serverLat, lng: serverLng }, serverHasGps);
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const lat = pos.coords.latitude;
                    const lng = pos.coords.longitude;
                    // Si le serveur n'avait pas encore la vraie position GPS (ou clic manuel), recharger trié du plus proche au plus loin
                    if (forceReload || !serverHasGps) {
                        redirectWithCoords(lat, lng);
                        return;
                    }
                    updateDistances({ lat, lng }, true);
                },
                () => updateDistances({ lat: serverLat, lng: serverLng }, serverHasGps),
                { enableHighAccuracy: false, timeout: 5000 }
            );
        };

        // Afficher immédiatement les distances avec les coordonnées serveur (déjà triées du plus proche au plus loin)
        updateDistances({ lat: serverLat, lng: serverLng }, serverHasGps);
        if (!serverHasGps) {
            locateUser(false);
        }

        const locateBtn = document.getElementById('btn-locate-me');
        if (locateBtn) {
            locateBtn.addEventListener('click', () => locateUser(true));
        }

        const sortBtn = document.getElementById('btn-sort-nearest');
        const gridEl = document.getElementById('doctors-cards-grid');
        if (sortBtn && gridEl) {
            sortBtn.addEventListener('click', () => {
                const cards = Array.from(gridEl.querySelectorAll('.doctor-card'));
                cards.sort((a, b) => {
                    const da = parseFloat(a.dataset.distanceKm || '99999');
                    const db = parseFloat(b.dataset.distanceKm || '99999');
                    return da - db;
                });
                cards.forEach((c) => gridEl.appendChild(c));
                sortBtn.classList.add('btn-primary');
                sortBtn.classList.remove('btn-outline');
            });
        }
    }

    // ------------------------------------------------------------------
    // 2. MINI-CARTE SUR LE PROFIL PUBLIC D'UN MEDECIN
    // ------------------------------------------------------------------
    const singleMapEl = document.getElementById('doctor-single-map');
    if (singleMapEl && typeof L !== 'undefined') {
        const lat = parseFloat(singleMapEl.dataset.lat || '');
        const lng = parseFloat(singleMapEl.dataset.lng || '');
        const label = singleMapEl.dataset.label || 'Cabinet médical';
        if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
            const sMap = L.map(singleMapEl).setView([lat, lng], 14);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; OpenStreetMap',
            }).addTo(sMap);

            L.circleMarker([lat, lng], {
                radius: 9,
                fillColor: '#dc2626',
                color: '#ffffff',
                weight: 2.5,
                fillOpacity: 1,
            }).addTo(sMap).bindPopup(`<strong>${escapeHtml(label)}</strong>`).openPopup();

            const distEl = document.getElementById('single-doc-distance');
            if (distEl) {
                const applySingleDist = (uLat, uLng) => {
                    const km = haversineKm(uLat, uLng, lat, lng);
                    distEl.innerHTML = `<i class="fa-solid fa-route" aria-hidden="true"></i> à ${formatDist(km)}`;
                    distEl.classList.remove('is-hidden');
                };
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(
                        (pos) => applySingleDist(pos.coords.latitude, pos.coords.longitude),
                        () => applySingleDist(TUNIS_DEFAULT.lat, TUNIS_DEFAULT.lng),
                        { timeout: 4000 }
                    );
                } else {
                    applySingleDist(TUNIS_DEFAULT.lat, TUNIS_DEFAULT.lng);
                }
            }
        }
    }

    // ------------------------------------------------------------------
    // 3. BOUTON "UTILISER MA POSITION" DANS MON PROFIL (MEDECIN)
    // ------------------------------------------------------------------
    const useCoordsBtn = document.getElementById('btn-use-my-coords');
    if (useCoordsBtn) {
        useCoordsBtn.addEventListener('click', () => {
            if (!navigator.geolocation) return;
            navigator.geolocation.getCurrentPosition((pos) => {
                const latInput = document.getElementById('prof_lat');
                const lngInput = document.getElementById('prof_lng');
                if (latInput) latInput.value = pos.coords.latitude.toFixed(6);
                if (lngInput) lngInput.value = pos.coords.longitude.toFixed(6);
            });
        });
    }
});

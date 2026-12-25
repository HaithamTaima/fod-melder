// Lagekarte: zeigt alle Meldungen, Heatmap und wählt den Ort für neue Meldungen.
(function () {
    const config = JSON.parse(document.getElementById('map-config').textContent);
    const center = [config.center.lat, config.center.lng];

    const map = L.map('map').setView(center, config.zoom);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    // Erlaubter Meldebereich (muss zur Prüfung im Server passen).
    const r = config.radius;
    const bounds = L.latLngBounds([center[0] - r, center[1] - r], [center[0] + r, center[1] + r]);
    L.rectangle(bounds, { color: '#2563eb', weight: 1, fill: false, dashArray: '6 6', interactive: false }).addTo(map);

    const colors = { high: '#dc2626', medium: '#f59e0b', low: '#16a34a', resolved: '#94a3b8' };
    const markers = L.layerGroup().addTo(map);
    let heat = null;

    // Text sicher einfügen (kein HTML aus der Datenbank ausführen).
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    async function loadReports() {
        const url = new URL(config.dataUrl, window.location.origin);
        if (document.getElementById('toggle-resolved').checked) {
            url.searchParams.set('hide_resolved', '1');
        }

        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!response.ok) {
            return;
        }
        const reports = await response.json();

        markers.clearLayers();
        reports.forEach((report) => {
            const color = report.status === 'resolved' ? colors.resolved : colors[report.priority];
            L.circleMarker([report.lat, report.lng], {
                radius: 8, color: '#fff', weight: 2, fillColor: color, fillOpacity: 0.95,
            })
                .bindPopup(
                    `<strong>#${report.id} ${escapeHtml(report.type_label)}</strong><br>` +
                    `${escapeHtml(report.priority_label)} · ${escapeHtml(report.status_label)}<br>` +
                    `<small>${escapeHtml(report.created_at)}</small><br>` +
                    `${escapeHtml(report.description)}<br>` +
                    `<a href="${encodeURI(report.url)}">Details ansehen</a>`
                )
                .addTo(markers);
        });

        if (heat) {
            map.removeLayer(heat);
        }
        heat = L.heatLayer(reports.map((x) => [x.lat, x.lng, x.weight]), { radius: 40, blur: 30, maxZoom: 15, max: 0.6, minOpacity: 0.35 });
        if (document.getElementById('toggle-heat').checked) {
            heat.addTo(map);
        }
    }

    document.getElementById('toggle-resolved').addEventListener('change', loadReports);
    document.getElementById('toggle-heat').addEventListener('change', (event) => {
        if (!heat) return;
        event.target.checked ? heat.addTo(map) : map.removeLayer(heat);
    });

    // Klick auf die Karte: Ort ins Formular übernehmen.
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const coordsText = document.getElementById('coords-text');
    let pick = null;

    function setPick(latlng) {
        if (!bounds.contains(latlng)) {
            coordsText.textContent = 'Dieser Ort liegt außerhalb des Flughafengeländes.';
            return;
        }
        latInput.value = latlng.lat.toFixed(7);
        lngInput.value = latlng.lng.toFixed(7);
        coordsText.textContent = `${latInput.value}, ${lngInput.value}`;

        if (pick) {
            pick.setLatLng(latlng);
        } else {
            pick = L.marker(latlng, { draggable: true, title: 'Neue Meldung' }).addTo(map);
            pick.on('dragend', () => setPick(pick.getLatLng()));
        }
    }

    map.on('click', (event) => setPick(event.latlng));

    // GPS des Handys nutzen: praktisch für Mitarbeiter direkt auf dem Vorfeld.
    const locateButton = document.getElementById('locate-me');
    if (!navigator.geolocation) {
        locateButton.hidden = true;
    }
    locateButton.addEventListener('click', () => {
        locateButton.disabled = true;
        locateButton.textContent = 'Standort wird ermittelt …';
        navigator.geolocation.getCurrentPosition(
            (position) => {
                const latlng = L.latLng(position.coords.latitude, position.coords.longitude);
                setPick(latlng);
                if (bounds.contains(latlng)) {
                    map.setView(latlng, 17);
                }
                locateButton.disabled = false;
                locateButton.textContent = 'Meinen Standort verwenden';
            },
            () => {
                coordsText.textContent = 'Standort nicht verfügbar. Bitte auf die Karte klicken.';
                locateButton.disabled = false;
                locateButton.textContent = 'Meinen Standort verwenden';
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    });

    // Nach einem Validierungsfehler den gewählten Ort wieder anzeigen.
    if (latInput.value && lngInput.value) {
        setPick(L.latLng(parseFloat(latInput.value), parseFloat(lngInput.value)));
    }

    loadReports();
})();

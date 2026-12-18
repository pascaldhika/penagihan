(function () {
	'use strict';

	var toggle = document.getElementById('mapToggle');
	var panel  = document.getElementById('mapPicker');
	var mapEl  = document.getElementById('map');
	var hint   = document.getElementById('mapHint');
	var useBtn = document.getElementById('mapUse');
	var lat = document.getElementById('lat');
	var lng = document.getElementById('lng');
	var acc = document.getElementById('acc');
	if (!toggle || !panel || !mapEl || !useBtn) return;

	var DEFAULT_CENTER = [-7.9797, 112.6304]; // Malang
	var map = null, marker = null, picked = null;

	var pinIcon = function () {
		return L.divIcon({
			className: 'map-pin-wrap',
			html: '<div class="map-pin"></div>',
			iconSize: [28, 28],
			iconAnchor: [14, 28]
		});
	};

	function setPoint(ll) {
		picked = ll;
		if (!marker) {
			marker = L.marker(ll, { draggable: true, icon: pinIcon() }).addTo(map);
			marker.on('dragend', function () { picked = marker.getLatLng(); });
		} else {
			marker.setLatLng(ll);
		}
		useBtn.disabled = false;
		hint.textContent = 'Lokasi dipilih. Tekan "Gunakan lokasi ini" untuk menyimpan.';
	}

	function ensureMap() {
		if (map) return;
		var la = parseFloat(lat.value), lo = parseFloat(lng.value);
		var has = isFinite(la) && isFinite(lo);

		map = L.map(mapEl).setView(has ? [la, lo] : DEFAULT_CENTER, has ? 18 : 15);
		L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
			maxZoom: 19,
			attribution: '&copy; OpenStreetMap'
		}).addTo(map);
		map.on('click', function (e) { setPoint(e.latlng); });
		if (has) setPoint(L.latLng(la, lo));
	}

	toggle.addEventListener('click', function () {
		var open = panel.hidden;          // sedang tertutup -> akan dibuka
		panel.hidden = !open;
		toggle.setAttribute('aria-expanded', String(open));
		if (!open) return;

		if (typeof L === 'undefined') {
			hint.textContent = 'Peta gagal dimuat (Leaflet tidak ditemukan).';
			return;
		}
		ensureMap();
		// Penting: ukur ulang setelah panel terlihat
		setTimeout(function () { map.invalidateSize(); }, 50);
	});

	useBtn.addEventListener('click', function () {
		if (!picked) return;
		lat.value = picked.lat.toFixed(7);
		lng.value = picked.lng.toFixed(7);
		acc.value = 0;
		window.__lokasiManual = true;

		var gps = document.getElementById('gps');
		var txt = document.getElementById('gpsText');
		var crd = document.getElementById('gpsCoord');
		if (gps) gps.setAttribute('data-state', 'ok');
		if (txt) txt.textContent = 'Lokasi dipilih manual';
		if (crd) crd.textContent = lat.value + ', ' + lng.value;

		panel.hidden = true;
		toggle.setAttribute('aria-expanded', 'false');
	});
})();
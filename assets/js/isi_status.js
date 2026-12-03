(function () {
	'use strict';

	var form = document.getElementById('dlForm');
	if (!form) return;

	/* ================= GPS ================= */
	var lat = document.getElementById('lat');
	var lng = document.getElementById('lng');
	var acc = document.getElementById('acc');
	var box = document.getElementById('gps');
	var txt = document.getElementById('gpsText');
	var coord = document.getElementById('gpsCoord');
	var retry = document.getElementById('gpsRetry');

	var watchId = null, timer = null, best = null;
	var TARGET_ACC = 25;     // meter: berhenti lebih awal jika sudah seakurat ini
	var MAX_WAIT = 15000;    // ms: batas waktu mencari sinyal terbaik

	function setState(state, msg) {
		box.setAttribute('data-state', state);
		txt.textContent = msg;
	}

	function stop() {
		if (watchId !== null) { navigator.geolocation.clearWatch(watchId); watchId = null; }
		if (timer) { clearTimeout(timer); timer = null; }
		retry.disabled = false;
	}

	function commit(p) {
		lat.value = p.coords.latitude.toFixed(7);
		lng.value = p.coords.longitude.toFixed(7);
		acc.value = Math.round(p.coords.accuracy || 0);
		coord.textContent = lat.value + ', ' + lng.value + ' (± ' + acc.value + ' m)';
	}

	function finish() {
		stop();
		if (best) {
			commit(best);
			setState('ok', 'Lokasi terkunci');
		} else {
			setState('err', 'Lokasi belum terdeteksi. Pastikan GPS aktif, lalu tekan "Ambil ulang".');
		}
	}

	function startGps() {
		if (!('geolocation' in navigator)) {
			setState('err', 'Perangkat/browser tidak mendukung GPS.');
			return;
		}
		stop();
		best = null;
		lat.value = lng.value = acc.value = '';
		coord.textContent = '';
		retry.disabled = true;
		setState('loading', 'Mengambil lokasi…');

		timer = setTimeout(finish, MAX_WAIT);
		watchId = navigator.geolocation.watchPosition(function (p) {
			if (!best || p.coords.accuracy < best.coords.accuracy) {
				best = p;
				commit(p);
				setState('loading', 'Memperbaiki akurasi…');
			}
			if (p.coords.accuracy <= TARGET_ACC) finish();
		}, function (err) {
			if (err.code === 1) {
				stop();
				setState('err', 'Izin lokasi ditolak. Aktifkan izin lokasi untuk situs ini, lalu tekan "Ambil ulang".');
			} else if (err.code === 2 && !best) {
				stop();
				setState('err', 'Lokasi tidak tersedia. Aktifkan GPS dan coba lagi.');
			}
			// timeout (3): biarkan timer menutup dengan hasil terbaik yang ada
		}, { enableHighAccuracy: true, timeout: MAX_WAIT, maximumAge: 0 });
	}

	retry.addEventListener('click', startGps);
	startGps();

	/* ================= Foto ================= */
	var input = document.getElementById('foto');
	var prev = document.getElementById('fotoPrev');
	var empty = document.getElementById('fotoEmpty');
	var info = document.getElementById('fotoInfo');
	var prevUrl = null;

	function fmt(n) {
		return n > 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB';
	}

	function compress(file) {
		return new Promise(function (resolve) {
			if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return resolve(file);
			var url = URL.createObjectURL(file);
			var im = new Image();
			im.onload = function () {
				var max = 1600, w = im.naturalWidth, h = im.naturalHeight;
				var s = Math.min(1, max / Math.max(w, h));
				var c = document.createElement('canvas');
				c.width = Math.round(w * s); c.height = Math.round(h * s);
				c.getContext('2d').drawImage(im, 0, 0, c.width, c.height);
				URL.revokeObjectURL(url);
				c.toBlob(function (b) {
					if (!b || b.size >= file.size) return resolve(file);
					resolve(new File([b], 'foto.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
				}, 'image/jpeg', 0.82);
			};
			im.onerror = function () { URL.revokeObjectURL(url); resolve(file); };
			im.src = url;
		});
	}

	function showPreview(file) {
		if (prevUrl) URL.revokeObjectURL(prevUrl);
		prevUrl = URL.createObjectURL(file);
		prev.src = prevUrl;
		prev.hidden = false;
		empty.classList.add('has-img');
		info.textContent = 'Foto siap diunggah (' + fmt(file.size) + '). Ketuk gambar untuk mengganti.';
	}

	input.addEventListener('change', function () {
		var f = input.files && input.files[0];
		if (!f) { prev.hidden = true; empty.classList.remove('has-img'); return; }
		compress(f).then(function (out) {
			if (out !== f) {
				try {
					var dt = new DataTransfer();
					dt.items.add(out);
					input.files = dt.files;
				} catch (e) { out = f; }
			}
			showPreview(out);
		});
	});

	/* ================= Submit ================= */
	var btn = document.getElementById('submitBtn');
	form.addEventListener('submit', function (e) {
		if (!form.checkValidity()) {
			e.preventDefault();
			form.reportValidity();
			return;
		}
		if (!lat.value || !lng.value) {
			e.preventDefault();
			setState('err', 'Lokasi GPS belum terambil. Tekan "Ambil ulang" dan izinkan akses lokasi.');
			box.scrollIntoView({ behavior: 'smooth', block: 'center' });
			return;
		}
		btn.disabled = true;
		btn.lastChild.textContent = ' Menyimpan…';
	});
})();
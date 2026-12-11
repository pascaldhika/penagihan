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
		if (window.__lokasiManual) return;      // lokasi manual jangan ditimpa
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
		window.__lokasiManual = false;          // "Ambil ulang" = kembali ke GPS
		best = null;
		lat.value = lng.value = acc.value = '';
		coord.textContent = '';
		retry.disabled = true;
		setState('loading', 'Mengambil lokasi…');

		timer = setTimeout(finish, MAX_WAIT);
		watchId = navigator.geolocation.watchPosition(function (p) {
			if (window.__lokasiManual) return;  // abaikan GPS jika sudah pilih manual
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

		/* ================= Foto (banyak) ================= */
	var MAX_FOTO = 5;
	var input = document.getElementById('foto');
	var empty = document.getElementById('fotoEmpty');
	var info = document.getElementById('fotoInfo');
	var list = document.getElementById('fotoList');
	var files = [];      // daftar foto yang sudah dikompres
	var urls = [];       // object URL pratinjau (dibersihkan tiap render)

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

	/* Tulis daftar file ke input agar ikut terkirim sebagai foto[] */
	function syncInput() {
		try {
			var dt = new DataTransfer();
			files.forEach(function (f) { dt.items.add(f); });
			input.files = dt.files;
		} catch (e) { /* browser lama: input tetap berisi pilihan terakhir */ }
	}

	function render() {
		urls.forEach(function (u) { URL.revokeObjectURL(u); });
		urls = [];
		list.textContent = '';

		files.forEach(function (f, i) {
			var u = URL.createObjectURL(f);
			urls.push(u);

			var item = document.createElement('div');
			item.className = 'thumb';

			var img = document.createElement('img');
			img.src = u;
			img.alt = 'Foto ' + (i + 1);

			var del = document.createElement('button');
			del.type = 'button';
			del.className = 'thumb-del';
			del.setAttribute('aria-label', 'Hapus foto ' + (i + 1));
			del.textContent = '\u00d7';
			del.addEventListener('click', function () {
				files.splice(i, 1);
				syncInput();
				render();
			});

			item.appendChild(img);
			item.appendChild(del);
			list.appendChild(item);
		});

		list.hidden = files.length === 0;
		empty.lastChild.textContent = files.length
			? ' Tambah foto (' + files.length + '/' + MAX_FOTO + ')'
			: ' Ambil / pilih foto';

		if (files.length) {
			var total = files.reduce(function (a, f) { return a + f.size; }, 0);
			info.textContent = files.length + ' foto siap diunggah (' + fmt(total) + ').';
		} else {
			info.textContent = 'JPG, PNG, atau WebP. Maksimal ' + MAX_FOTO + ' foto, otomatis dikecilkan sebelum diunggah.';
		}
	}

	/* Jangan buka pemilih foto bila sudah penuh (jangan di-disable: file tidak akan terkirim) */
	input.addEventListener('click', function (e) {
		if (files.length >= MAX_FOTO) {
			e.preventDefault();
			info.textContent = 'Maksimal ' + MAX_FOTO + ' foto. Hapus salah satu untuk menambah.';
		}
	});

	input.addEventListener('change', function () {
		var picked = Array.prototype.slice.call(input.files || []);
		if (!picked.length) return;

		var room = MAX_FOTO - files.length;
		var over = picked.length > room;
		picked = picked.slice(0, Math.max(0, room));

		Promise.all(picked.map(compress)).then(function (out) {
			files = files.concat(out);
			syncInput();
			render();
			if (over) info.textContent += ' (sebagian foto diabaikan, maksimal ' + MAX_FOTO + ').';
		});
	});

	render();

	/* ================= Submit ================= */
	var btn = document.getElementById('submitBtn');
	form.addEventListener('submit', function (e) {
		if (!form.checkValidity()) {
			e.preventDefault();
			form.reportValidity();
			return;
		}
		if (!files.length) {
			e.preventDefault();
			info.textContent = 'Foto wajib diunggah.';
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
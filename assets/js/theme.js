(function () {
	'use strict';
	var KEY = 'ekspedisi-theme';
	var root = document.documentElement;
	var theme = 'light'; // default terang

	try {
		var saved = localStorage.getItem(KEY);
		if (saved === 'dark' || saved === 'light') theme = saved;
	} catch (e) {}

	// Dipasang segera (skrip ada di <head>) agar tidak kedip
	root.setAttribute('data-theme', theme);

	function apply(t) {
		theme = t;
		root.setAttribute('data-theme', t);

		var meta = document.querySelector('meta[name="theme-color"]');
		if (meta) meta.setAttribute('content', t === 'dark' ? '#0a0e27' : '#f3f6fb');

		var btn = document.getElementById('themeToggle');
		if (btn) {
			btn.setAttribute('aria-pressed', t === 'dark' ? 'true' : 'false');
			btn.setAttribute('aria-label', t === 'dark' ? 'Beralih ke tema terang' : 'Beralih ke tema gelap');
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		apply(theme);
		var btn = document.getElementById('themeToggle');
		if (!btn) return;
		btn.addEventListener('click', function () {
			var next = theme === 'dark' ? 'light' : 'dark';
			apply(next);
			try { localStorage.setItem(KEY, next); } catch (e) {}
		});
	});
})();
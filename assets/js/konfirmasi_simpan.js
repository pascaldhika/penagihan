document.addEventListener('click', function (e) {
    const tombol = e.target.closest('#submitBtn');
    if (!tombol) return;

    const status = document.getElementById('status').value;
    // Status belum dipilih: biarkan validasi yang sudah ada menanganinya
    if (!status) return;

    const yakin = window.confirm(
        'Simpan status "' + status + '"?\n\nData yang sudah disimpan tidak bisa diubah lagi.'
    );

    if (!yakin) {
        e.preventDefault();
        e.stopImmediatePropagation();
    }
}, true);
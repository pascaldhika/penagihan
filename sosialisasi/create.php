<?php
require_once '../layout/_top.php';
require_once '../helper/connection.php';
require_once 'media_helper.php';

// Hanya superadmin yang boleh menambah data
$is_superadmin = isset($_SESSION['login']['role']) && $_SESSION['login']['role'] == 'superadmin';
?>

<style>
    /* Section memenuhi tinggi layar agar tidak ada area putih di bagian bawah */
    .analytics-section {
        min-height: 100vh;
        margin-bottom: 0 !important;
    }

    /* ===== Tampilan HP / layar kecil (desktop tidak terpengaruh) ===== */
    @media (max-width: 768px) {
        .analytics-section {
            padding-left: 12px !important;
            padding-right: 12px !important;
        }
        .analytics-section .metric-value {
            font-size: 18px !important;
        }
        .analytics-section .chart-card {
            padding: 12px !important;
            min-height: 0 !important;
        }
        .analytics-section .card-body {
            padding: 14px !important;
        }

        /* Form: label di atas, kolom isian di bawahnya selebar layar */
        .form-ntp,
        .form-ntp tbody,
        .form-ntp tr,
        .form-ntp td {
            display: block;
            width: 100% !important;
        }
        .form-ntp {
            border-spacing: 0 !important;
        }
        .form-ntp tr {
            margin-bottom: 10px;
        }
        .form-ntp td {
            padding: 3px 0 !important;
        }
        .form-ntp td:empty {
            display: none;
        }
        .form-ntp td:first-child:not([colspan]) {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.75);
        }
        /* Font 16px mencegah iPhone melakukan zoom otomatis saat mengetik */
        .form-ntp .form-control {
            height: 42px;
            font-size: 16px;
        }
        .form-ntp .btn {
            min-height: 40px;
            margin-right: 6px;
        }
    }
</style>

<section class="analytics-section" id="analytics">
    <div class="dashboard-container">
        <br><br>
        <!-- Key Metrics Overview -->
        <div class="metrics-grid">
            <div class="metric-item">
                <div class="metric-value">TAMBAH DATA</div>
            </div>
        </div>

        <?php if (!$is_superadmin) : ?>
            <div class="alert alert-danger">Anda tidak memiliki akses untuk menambah data.</div>
            <a href="./index.php" class="btn btn-light">Kembali</a>
        <?php else : ?>

        <!-- Chart Cards -->
        <div class="charts-grid">
            <div class="chart-card">

        <div class="row">
        <div class="col-12">
        <div class="card" data-bs-theme="dark">
            <div class="card-body bg-dark text-white">
                <form id="formMedia" action="./store.php" method="POST" enctype="multipart/form-data">
                    <table cellpadding="8" class="w-100 form-ntp" style="border-collapse: separate; border-spacing: 0 12px;">

                    <tr>
                        <td style="width: 200px;">Kegiatan</td>
                        <td><input class="form-control" type="text" name="judul" maxlength="255" required></td>
                    </tr>

                    <tr>
                        <td>Tanggal</td>
                        <td><input class="form-control" type="date" name="tanggal" required></td>
                    </tr>

                    <tr>
                        <td>Foto / Video</td>
                        <td>
                            <input class="form-control" type="file" name="foto[]" accept="image/*,video/*" multiple required>
                            <div class="text-white-50 mt-1" style="font-size: 12px;">
                                Foto: jpg, png, gif, webp (maks <?= MAKS_FOTO_MB ?>MB). Video: mp4, webm, mov, m4v (maks <?= MAKS_VIDEO_MB ?>MB). Bisa memilih beberapa file sekaligus.
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td></td>
                        <td>
                            <input class="btn btn-primary" type="submit" name="upload" value="Simpan">
                            <a href="./index.php" class="btn btn-light">Kembali</a>
                        </td>
                    </tr>

                    </table>
                    <div id="progressWrap" class="mt-3" style="display: none;">
                        <div class="progress" style="height: 22px;">
                            <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-info" style="width: 0%;">0%</div>
                        </div>
                        <div id="progressText" class="text-white-50 mt-1" style="font-size: 12px;"></div>
                    </div>
                </form>
            </div>
        </div>
        </div>
        </div>

            </div>
        </div>

        <?php endif; ?>
    </div>
    <br>
    <br>
    <br>
</section>

<?php
require_once '../layout/_bottom.php';
?>
<script>
// Upload dengan progress bar (penting untuk video berukuran besar)
(function () {
    var form = document.getElementById('formMedia');
    if (!form || !window.FormData || !window.XMLHttpRequest) return;
    var wrap  = document.getElementById('progressWrap');
    var bar   = document.getElementById('progressBar');
    var teks  = document.getElementById('progressText');
    var tombol = form.querySelector('input[type="submit"]');
    if (!tombol) return;

    function gagal(pesan) {
        teks.style.color = '#ff8e82';
        teks.textContent = pesan;
        bar.classList.remove('progress-bar-animated');
        tombol.disabled = false;
    }

    form.addEventListener('submit', function (e) {
        var file = form.querySelector('input[type="file"]');
        if (!file || !file.files.length) return; // tanpa file: kirim biasa
        e.preventDefault();

        var xhr = new XMLHttpRequest();
        xhr.open('POST', form.getAttribute('action'));
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        wrap.style.display = 'block';
        teks.style.color = '';
        teks.textContent = 'Mengunggah...';
        bar.style.width = '0%';
        bar.textContent = '0%';
        bar.classList.add('progress-bar-animated');
        tombol.disabled = true;

        xhr.upload.onprogress = function (ev) {
            if (!ev.lengthComputable) return;
            var p = Math.round(ev.loaded / ev.total * 100);
            bar.style.width = p + '%';
            bar.textContent = p + '%';
            teks.textContent = (ev.loaded / 1048576).toFixed(1) + ' MB dari ' + (ev.total / 1048576).toFixed(1) + ' MB' + (p >= 100 ? ' (menyimpan...)' : '');
        };
        xhr.onload = function () {
            var r = null;
            try { r = JSON.parse(xhr.responseText); } catch (x) {}
            if (r && r.ok) { window.location.href = r.redirect; }
            else if (r) { gagal(r.message || 'Upload gagal'); }
            else { gagal('Upload gagal (kode ' + xhr.status + '). Ukuran file mungkin melebihi batas server.'); }
        };
        xhr.onerror = function () { gagal('Koneksi terputus saat upload. Silakan coba lagi.'); };
        xhr.send(new FormData(form));
    });
})();
</script>

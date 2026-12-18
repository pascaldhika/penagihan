<?php
// Fungsi bantu foto dan video SOSIALISASI (dipakai index, edit, store, update, delete)

// Format yang diizinkan saat upload
const FOTO_UPLOAD_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
const VIDEO_EXT       = ['mp4', 'webm', 'mov', 'm4v'];

// Batas ukuran per file. Ubah sesuai kebutuhan.
// Catatan: server (php.ini: upload_max_filesize dan post_max_size) harus mengizinkan ukuran yang sama atau lebih besar.
const MAKS_FOTO_MB  = 10;
const MAKS_VIDEO_MB = 500;

// Jenis file dari ekstensinya: 'foto', 'video', atau 'lain' (data lama bisa berisi dokumen)
function jenis_dari_nama($nama) {
    $ext = strtolower(pathinfo((string) $nama, PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg', 'jpeg', 'jfif', 'png', 'gif', 'webp', 'bmp'], true)) return 'foto';
    if (in_array($ext, VIDEO_EXT, true)) return 'video';
    return 'lain';
}

// Ubah isi kolom foto (JSON / satu nama file) menjadi array nama file
function daftar_media($raw) {
    $raw = trim((string) $raw);
    if ($raw === '') return [];
    $arr = json_decode($raw, true);
    if (is_array($arr)) {
        return array_values(array_filter(array_map(function ($f) { return basename((string) $f); }, $arr)));
    }
    return [basename($raw)];
}

// Hitung jumlah foto, video, dan file lain
function hitung_media($raw) {
    $jml = ['foto' => 0, 'video' => 0, 'lain' => 0];
    foreach (daftar_media($raw) as $f) {
        $jml[jenis_dari_nama($f)]++;
    }
    return $jml;
}

// Proses upload foto dan video dari $_FILES[$field]. Mengembalikan daftar nama file yang berhasil disimpan.
// $dilewati bertambah untuk setiap file yang ditolak (format salah, terlalu besar, atau gagal tersimpan).
function proses_upload_media($field, $folder, &$dilewati) {
    $baru = [];
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field]['name'])) return $baru;

    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }

    $finfo  = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
    $jumlah = count($_FILES[$field]['name']);

    for ($i = 0; $i < $jumlah; $i++) {
        $err = $_FILES[$field]['error'][$i];
        if ($err === UPLOAD_ERR_NO_FILE) continue; // tidak ada file dipilih

        $tmp    = $_FILES[$field]['tmp_name'][$i];
        $ukuran = $_FILES[$field]['size'][$i];
        $ext    = strtolower(pathinfo($_FILES[$field]['name'][$i], PATHINFO_EXTENSION));
        $ok     = false;

        if ($err === UPLOAD_ERR_OK) {
            if (in_array($ext, FOTO_UPLOAD_EXT, true)) {
                // Foto: harus gambar sungguhan
                $ok = $ukuran <= MAKS_FOTO_MB * 1048576 && @getimagesize($tmp) !== false;
            } elseif (in_array($ext, VIDEO_EXT, true)) {
                // Video: isi file harus bertipe video (bukan sekadar ekstensi)
                $ok = $ukuran <= MAKS_VIDEO_MB * 1048576;
                if ($ok && $finfo) {
                    $mime = finfo_file($finfo, $tmp);
                    $ok   = is_string($mime) && strpos($mime, 'video/') === 0;
                }
            }
        }

        if (!$ok) {
            $dilewati++;
            continue;
        }

        $nama_baru = date('YmdHis') . '_' . $i . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (move_uploaded_file($tmp, $folder . $nama_baru)) {
            $baru[] = $nama_baru;
        } else {
            $dilewati++;
        }
    }

    if ($finfo) finfo_close($finfo);
    return $baru;
}

// Pesan standar untuk file yang dilewati
function pesan_dilewati($n) {
    return "$n file dilewati: foto (jpg, png, gif, webp) maks " . MAKS_FOTO_MB . "MB, video (mp4, webm, mov, m4v) maks " . MAKS_VIDEO_MB . "MB";
}

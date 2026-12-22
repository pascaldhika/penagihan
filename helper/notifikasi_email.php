<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Kirim email ke petugas pemilik data ntpcetakulang (ntpcetakulang.user_id = user.username).
 * Tidak pernah melempar exception: kegagalan email hanya dicatat di error_log,
 * supaya tidak membatalkan data yang sudah tersimpan.
 */
function kirimNotifikasiStatus(mysqli $db, string $id, array $data): bool
{
    try {
        $st = $db->prepare(
            "SELECT u.email
             FROM `ntpcetakulang` d
             INNER JOIN `user` u ON u.username = d.user_id
             WHERE d.id = ?
             LIMIT 1"
        );
        $st->bind_param('s', $id);
        $st->execute();
        $petugas = $st->get_result()->fetch_assoc();
        $st->close();

        $tujuan = trim((string)($petugas['email'] ?? ''));
        if (!filter_var($tujuan, FILTER_VALIDATE_EMAIL)) {
            error_log("[notifikasi_email] Email petugas kosong/tidak valid, id=$id");
            return false;
        }

        $cfg = require __DIR__ . '/mail_config.php';

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = $cfg['host'];
        $mail->Port       = $cfg['port'];
        $mail->SMTPAuth   = true;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Username   = $cfg['username'];
        $mail->Password   = $cfg['password'];
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 10;

        $mail->setFrom($cfg['username'], $cfg['from_name']);
        $mail->addAddress($tujuan);

        // Cegah baris baru masuk ke subject
        $nopol = preg_replace('/[\r\n]+/', ' ', (string)($data['Nopol'] ?? ''));
        $mail->Subject = "Status $nopol: " . ($data['Status'] ?? '');

        $data['Link data'] = rtrim($cfg['app_url'], '/')
            . '/ntpcetakulang/edit.php?id=' . rawurlencode($id);

        $baris = '';
        $teks  = '';
        foreach ($data as $label => $nilai) {
            $nilai = trim((string)$nilai) !== '' ? (string)$nilai : '-';
            $aman  = htmlspecialchars($nilai, ENT_QUOTES, 'UTF-8');

            // Alamat web dijadikan link yang bisa diklik
            if (preg_match('~^https?://~i', $nilai)) {
                $aman = '<a href="' . $aman . '">' . $aman . '</a>';
            }

            $baris .= '<tr><td style="padding:4px 12px 4px 0;color:#555">'
                . htmlspecialchars((string)$label, ENT_QUOTES, 'UTF-8')
                . '</td><td style="padding:4px 0"><b>' . $aman . '</b></td></tr>';
            $teks .= "$label: $nilai\n";
        }

        $mail->isHTML(true);
        $mail->Body    = "<p>Status kendaraan berikut sudah diisi:</p><table>$baris</table>"
                       . '<p style="color:#888;font-size:12px">Email otomatis, mohon tidak dibalas.</p>';
        $mail->AltBody = "Status kendaraan berikut sudah diisi:\n\n$teks";

        return $mail->send();
    } catch (Throwable $ex) {
        error_log('[notifikasi_email] ' . $ex->getMessage());
        return false;
    }
}
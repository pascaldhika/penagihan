<?php
ini_set('display_errors', '1');
ini_set('error_log', __DIR__ . '/tes_notif.log');
error_reporting(E_ALL);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require __DIR__ . '/helper/connection.php';
require __DIR__ . '/helper/notifikasi_email.php';

$id = (string)($_GET['id'] ?? '');
echo '<pre>';

try {
    $st = $connection->prepare(
        "SELECT d.id, d.nopol, d.user_id, u.id AS id_user, u.email
         FROM ntpcetakulang d
         LEFT JOIN `user` u ON u.username = d.user_id
         WHERE d.id = ?"
    );
    $st->bind_param('s', $id);
    $st->execute();
    var_dump($st->get_result()->fetch_assoc());

    var_dump(kirimNotifikasiStatus($connection, $id, ['Nopol' => 'TES', 'Status' => 'Dimiliki']));
} catch (Throwable $e) {
    echo $e->getMessage() . "\n";
}

echo @file_get_contents(__DIR__ . '/tes_notif.log');
<?php
$dbhost = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "u497036057_penagihan";

$connection = mysqli_connect($dbhost, $dbusername, $dbpassword,  $dbname);

function koneksiVehicles(): mysqli
{
    $db = new mysqli(
        'localhost',
        'root',   // ganti: user database paksamson
        '',          // ganti: password-nya
        'u497036057_paksamson'
    );
    $db->set_charset('utf8mb4');
    return $db;
}

// $dbhost = "localhost";
// $dbusername = "u497036057_penagihan";
// $dbpassword = "Samsat45!";
// $dbname = "u497036057_penagihan";

// $connection = mysqli_connect($dbhost, $dbusername, $dbpassword,  $dbname);

// function koneksiVehicles(): mysqli
// {
//     $db = new mysqli(
//         'localhost',
//         'u497036057_paksamson',   // ganti: user database paksamson
//         '7tmSDB/7nK3>',          // ganti: password-nya
//         'u497036057_paksamson'
//     );
//     $db->set_charset('utf8mb4');
//     return $db;
// }
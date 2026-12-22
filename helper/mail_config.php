<?php
declare(strict_types=1);

// JANGAN commit berkas ini ke Git (masukkan ke .gitignore).
return [
    'host'      => 'smtp.gmail.com',
    'port'      => 587,
    'username'  => 'hallosamsatponorogo@gmail.com',
    // App Password Google (16 karakter, tanpa spasi), BUKAN password login Gmail
    'password'  => getenv('SMTP_PASSWORD') ?: 'ayrhzgzgywxoixvh',
    'from_name' => 'Hallo Samsat Ponorogo',
    'app_url'   => 'http://localhost/penagihan',
];
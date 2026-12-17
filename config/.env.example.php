<?php
/**
 * Contoh Konfigurasi Environment (Salin ke config/.env.php untuk lokal XAMPP)
 * Untuk deployment Cloud / Vercel, isi variabel berikut di Environment Variables dashboard.
 */
return [
    'DB_HOST'    => 'localhost',
    'DB_PORT'    => '3306',
    'DB_NAME'    => 'manvirza_equipment',
    'DB_USER'    => 'root',
    'DB_PASS'    => '',
    'DB_CHARSET' => 'utf8mb4',
    'DB_SSL'     => 'false',
    'DB_SSL_CA'  => '',
    'APP_ENV'        => 'local',
    'APP_NAME'       => 'MANVIRZA Equipment',
    'BASE_URL'       => '/manvirzaequipmentproject',
    'GEMINI_API_KEY' => '',
    'GEMINI_MODEL'   => 'gemini-3.5-flash-lite',
];

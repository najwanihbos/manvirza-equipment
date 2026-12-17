<?php
require_once __DIR__ . '/includes/auth.php';
logout_user();
session_start();
set_flash('info', 'Anda telah keluar dari akun.');
header('Location: ' . app_url('login.php'));
exit;


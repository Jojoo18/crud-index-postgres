<?php
require 'config.php';
try {
    $pdo = db();
    $versi = $pdo->query('SELECT version()')->fetchColumn();
    $baris = $pdo->query('SELECT COUNT(*) FROM pelanggan')->fetchColumn();
    echo 'Terhubung!<br>' . htmlspecialchars($versi) . '<br>Jumlah baris: ' . $baris;
} catch (Throwable $e) {
    echo 'Gagal: ' . htmlspecialchars($e->getMessage());
}
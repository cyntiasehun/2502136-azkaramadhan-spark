<?php
date_default_timezone_set('Asia/Jakarta');

$host     = 'localhost';
$dbname   = 'db_spark';
$username = 'spark_user';
$password = 'user123';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die("Koneksi database SPARK gagal: " . $e->getMessage());
}
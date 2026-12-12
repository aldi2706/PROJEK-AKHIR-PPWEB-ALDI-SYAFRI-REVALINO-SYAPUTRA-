<?php
session_start();
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email    = mysqli_real_escape_string($koneksi, $_POST['email']);
    $password = $_POST['password'];

    // Cek apakah koneksi database berfungsi
    if (!$koneksi) {
        die("Koneksi database error: " . mysqli_connect_error());
    }

    // Cari user berdasarkan email
    Query:
    $query = mysqli_query($koneksi, "SELECT * FROM users WHERE email = '$email'");
    
    if (mysqli_num_rows($query) === 1) {
        $user = mysqli_fetch_assoc($query);

        // Cek kecocokan password (teks biasa atau hash)
        if ($password === $user['password'] || password_verify($password, $user['password'])) {
            
            // Berhasil Login
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['role']    = $user['role'];

            if ($user['role'] == 'client') {
                header("Location: dashboard-client.php");
            } elseif ($user['role'] == 'talent') {
                header("Location: dashboard-talent.php");
            } elseif ($user['role'] == 'admin') {
                header("Location: dashboard-admin.php");
            }
            exit;
        } else {
            // Jika password salah, tampilkan pesan spesifik untuk cek
            echo "<script>alert('Password salah! Cek inputan Anda.'); window.location='login.php';</script>";
            exit;
        }
    } else {
        // Jika email tidak ditemukan di database yang sedang terhubung
        echo "<script>alert('Email tidak ditemukan di database!'); window.location='login.php';</script>";
        exit;
    }
}
?>
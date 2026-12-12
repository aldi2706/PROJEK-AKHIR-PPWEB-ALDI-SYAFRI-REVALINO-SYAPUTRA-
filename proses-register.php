<?php
// Panggil file koneksi yang sudah Anda buat
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name     = mysqli_real_escape_string($koneksi, $_POST['name']);
    $email    = mysqli_real_escape_string($koneksi, $_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT); // Mengamankan password dengan enkripsi hash
    $role     = mysqli_real_escape_string($koneksi, $_POST['role']);
    $phone    = mysqli_real_escape_string($koneksi, $_POST['phone']);

    // Cek apakah email sudah terdaftar sebelumnya
    $cek_email = mysqli_query($koneksi, "SELECT * FROM users WHERE email = '$email'");
    if (mysqli_num_rows($cek_email) > 0) {
        echo "<script>alert('Email sudah digunakan! Silakan gunakan email lain.'); window.location='register.php';</script>";
        exit;
    }

    // Query untuk memasukkan data ke tabel users
    $query = "INSERT INTO users (name, email, password, role, phone) VALUES ('$name', '$email', '$password', '$role', '$phone')";

    if (mysqli_query($koneksi, $query)) {
        echo "<script>alert('Registrasi berhasil! Silakan login.'); window.location='login.php';</script>";
    } else {
        echo "Error: " . $query . "<br>" . mysqli_error($koneksi);
    }
}
?>
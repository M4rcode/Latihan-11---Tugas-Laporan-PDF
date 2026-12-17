<?php

include("config.php");

$email    = $_POST['email'];
$password = $_POST['password'];

$query = mysqli_execute_query($db, "SELECT * FROM users WHERE email=?", [$email]);
$user  = mysqli_fetch_assoc($query);

if( !$user || !password_verify($password, $user['password']) ){
    echo "<script>alert('Email atau password salah, coba lagi'); window.location='login.html';</script>";
    exit;
}

$_SESSION['user'] = [
    'id'           => (int)$user['id_user'],
    'nama_lengkap' => $user['nama'],
    'email'        => $user['email'],
    'role'         => $user['role'],
];

echo "<script>alert('Login berhasil! Selamat datang, " . $user['nama'] . "'); window.location='" . ($user['role'] === 'admin' ? 'admin-dashboard.php' : 'dashboard.php') . "';</script>";

?>
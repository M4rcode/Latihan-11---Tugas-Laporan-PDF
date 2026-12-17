<?php

include("config.php");

$nama     = $_POST['fullname'];
$email    = $_POST['email'];
$no_hp    = $_POST['phone'];
$nisn     = $_POST['nisn'];
$password = $_POST['password'];
$konfirm  = $_POST['confirm_password'];

if( $password != $konfirm ){
    echo "<script>alert('Konfirmasi password tidak sama, coba lagi'); window.location='register.html';</script>";
    exit;
}

$cek = mysqli_execute_query($db, "SELECT * FROM users WHERE email=?", [$email]);
if( mysqli_num_rows($cek) > 0 ){
    echo "<script>alert('Email sudah terdaftar, silakan login'); window.location='login.html';</script>";
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);
mysqli_execute_query($db, "INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'siswa')", [$nama, $email, $hash]);
$id_user = mysqli_insert_id($db);

mysqli_execute_query($db, "INSERT INTO siswa (id_user, nisn, nama_lengkap, no_hp) VALUES (?, ?, ?, ?)", [$id_user, $nisn, $nama, $no_hp]);

echo "<script>alert('Registrasi berhasil! Silakan login'); window.location='login.html';</script>";

?>
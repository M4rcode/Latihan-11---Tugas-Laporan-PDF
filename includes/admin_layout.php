<?php

function require_admin(): void {
    if (empty($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
        flash('error', 'Silakan login sebagai admin terlebih dahulu.');
        redirect('login.html');
    }
}

function admin_header(string $title, string $active): void {
    $name = $_SESSION['user']['nama_lengkap'] ?? 'Admin';
    ?>
    <!DOCTYPE html><html lang="id"><head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> | Admin PPDB SMK Nusantara</title><link rel="stylesheet" href="auth.css">
    </head><body>
    <header class="auth-header">
      <a class="brand" href="admin-dashboard.php"><span class="brand-logo">⌂</span><span>SMK<br><b>Nusantara</b></span></a>
      <a class="back-link" href="logout.php">Logout</a>
    </header>
    <main class="student-shell">
      <div class="student-top"><div><h1><?= e($title) ?></h1><p>Panel Admin PPDB Online SMK Nusantara · Tahun Ajaran <?= e((string)PPDB_TAHUN) ?></p></div><p>Halo, <b><?= e($name) ?></b> (Admin)</p></div>
      <div class="student-layout">
        <aside class="student-sidebar"><nav class="student-nav">
          <a class="<?= $active==='dashboard'?'active':'' ?>" href="admin-dashboard.php">▦ Dashboard</a>
          <a class="<?= $active==='users'?'active':'' ?>" href="admin-users.php">♙ Manajemen User</a>
          <a href="laporan-pdf.php" target="_blank">▤ Laporan PDF</a>
          <a class="nav-logout" href="logout.php">↪ Keluar</a>
        </nav></aside>
        <section class="student-main-card">
    <?php
}

function admin_footer(): void {
    echo '</section></div></main></body></html>';
}

function status_tampil(string $status, ?string $tanggalKirim): string {
    return ($status === 'menunggu' && $tanggalKirim === null) ? 'draft' : $status;
}

function status_label(string $status): string {
    return [
        'draft'        => 'Draft',
        'menunggu'     => 'Menunggu verifikasi',
        'diverifikasi' => 'Terverifikasi',
        'diterima'     => 'Diterima',
        'ditolak'      => 'Ditolak',
    ][$status] ?? ucfirst($status);
}

function status_class(string $status): string {
    return [
        'draft'        => 'status-draft',
        'menunggu'     => 'status-submitted',
        'diverifikasi' => 'status-verified',
        'diterima'     => 'status-accepted',
        'ditolak'      => 'status-rejected',
    ][$status] ?? '';
}

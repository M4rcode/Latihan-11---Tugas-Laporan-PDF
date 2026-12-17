<?php
function student_header(string $title, string $active): void {
    $name = $_SESSION['user']['nama_lengkap'] ?? 'Siswa';
    ?>
    <!DOCTYPE html><html lang="id"><head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> | PPDB Online SMK Nusantara</title><link rel="stylesheet" href="auth.css">
    </head><body>
    <header class="auth-header">
      <a class="brand" href="dashboard.php"><span class="brand-logo">⌂</span><span>SMK<br><b>Nusantara</b></span></a>
      <a class="back-link" href="logout.php">Logout</a>
    </header>
    <main class="student-shell">
      <div class="student-top"><div><h1><?= e($title) ?></h1><p>PPDB Online SMK Nusantara · Tahun Ajaran <?= e((string)PPDB_TAHUN) ?></p></div><p>Halo, <b><?= e($name) ?></b></p></div>
      <div class="student-layout">
        <aside class="student-sidebar"><nav class="student-nav">
          <a class="<?= $active==='dashboard'?'active':'' ?>" href="dashboard.php">▦ Dashboard</a>
          <a class="<?= $active==='profil'?'active':'' ?>" href="profil.php">♙ Profil Siswa</a>
          <a class="<?= $active==='pendaftaran'?'active':'' ?>" href="pendaftaran.php">▤ Pendaftaran</a>
          <a class="<?= $active==='dokumen'?'active':'' ?>" href="dokumen.php">▧ Upload Dokumen</a>
          <a class="<?= $active==='bukti'?'active':'' ?>" href="bukti-pendaftaran.php">▤ Bukti Pendaftaran</a>
          <a class="nav-logout" href="logout.php">↪ Keluar</a>
        </nav></aside>
        <section class="student-main-card">
    <?php
}
function student_footer(): void {
    echo '</section></div></main></body></html>';
}
function current_registration(PDO $pdo, int $userId): ?array {
    $stmt = $pdo->prepare(
        'SELECT p.id_pendaftaran AS id, p.id_jurusan AS jurusan_id, p.no_pendaftaran AS nomor_pendaftaran,
                p.tahun_ajaran, p.tanggal_daftar AS created_at, p.catatan AS catatan_admin,
                CASE WHEN p.status="menunggu" AND NOT EXISTS(SELECT 1 FROM riwayat_status r WHERE r.id_pendaftaran=p.id_pendaftaran AND r.status_sebelumnya="draft")
                     THEN "draft" ELSE p.status END AS status,
                (SELECT MIN(r.tanggal_perubahan) FROM riwayat_status r WHERE r.id_pendaftaran=p.id_pendaftaran AND r.status_sebelumnya="draft") AS tanggal_kirim,
                j.nama_jurusan, j.kode_jurusan
         FROM pendaftaran p
         JOIN siswa s ON s.id_siswa=p.id_siswa
         LEFT JOIN jurusan j ON j.id_jurusan=p.id_jurusan
         WHERE s.id_user=:uid AND p.tahun_ajaran=:tahun
         LIMIT 1'
    );
    $stmt->execute(['uid'=>$userId, 'tahun'=>PPDB_TAHUN]);
    $row = $stmt->fetch();
    return $row ?: null;
}

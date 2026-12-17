<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/admin_layout.php';
require_admin();

$pdo = db();

$jumlahSiswa = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='siswa'")->fetchColumn();
$jumlahAdmin = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();

$rows = $pdo->query(
    'SELECT p.status,
            (SELECT MIN(r.tanggal_perubahan) FROM riwayat_status r
             WHERE r.id_pendaftaran=p.id_pendaftaran AND r.status_sebelumnya="draft") AS tanggal_kirim
     FROM pendaftaran p'
)->fetchAll();
$hitung = ['draft' => 0, 'menunggu' => 0, 'diverifikasi' => 0, 'diterima' => 0, 'ditolak' => 0];
foreach ($rows as $r) {
    $st = status_tampil((string)$r['status'], $r['tanggal_kirim']);
    $hitung[$st] = ($hitung[$st] ?? 0) + 1;
}
$totalPendaftaran = count($rows);

$perJurusan = $pdo->query(
    'SELECT j.nama_jurusan, j.kode_jurusan, j.kuota, COUNT(p.id_pendaftaran) AS jumlah
     FROM jurusan j LEFT JOIN pendaftaran p ON p.id_jurusan=j.id_jurusan
     GROUP BY j.id_jurusan, j.nama_jurusan, j.kode_jurusan, j.kuota
     ORDER BY j.nama_jurusan'
)->fetchAll();

$userBaru = $pdo->query(
    'SELECT nama, email, role, created_at FROM users ORDER BY created_at DESC, id_user DESC LIMIT 5'
)->fetchAll();

admin_header('Dashboard Admin', 'dashboard');
if ($m = flash('success')) echo '<div class="alert alert-success">' . e($m) . '</div>';
?>
<h2>Selamat datang, <?= e($_SESSION['user']['nama_lengkap']) ?>!</h2>
<p class="muted">Ringkasan akun dan pendaftaran PPDB Online SMK Nusantara.</p>

<div class="stat-grid">
  <div class="stat-card"><small>Akun Calon Siswa</small><strong><?= $jumlahSiswa ?></strong></div>
  <div class="stat-card"><small>Akun Admin</small><strong><?= $jumlahAdmin ?></strong></div>
  <div class="stat-card"><small>Total Pendaftaran</small><strong><?= $totalPendaftaran ?></strong></div>
</div>
<div class="stat-grid" style="margin-top:0">
  <div class="stat-card"><small>Belum Dikirim (Draft)</small><strong><?= $hitung['draft'] ?></strong></div>
  <div class="stat-card"><small>Menunggu Verifikasi</small><strong><?= $hitung['menunggu'] ?></strong></div>
  <div class="stat-card"><small>Terverifikasi</small><strong><?= $hitung['diverifikasi'] ?></strong></div>
  <div class="stat-card"><small>Diterima</small><strong><?= $hitung['diterima'] ?></strong></div>
  <div class="stat-card"><small>Ditolak</small><strong><?= $hitung['ditolak'] ?></strong></div>
</div>

<div class="module-list">
  <div class="module-card"><span class="module-icon">♙</span><div><b>Manajemen User</b><small>Tambah, ubah, dan hapus akun siswa maupun admin</small><a href="admin-users.php">Kelola User →</a></div></div>
</div>

<h3 style="font-size:15px;color:#153b70;margin:24px 0 0">Pendaftar per Jurusan</h3>
<table class="data-table">
  <tr><th>Jurusan</th><th>Kuota</th><th>Jumlah Pendaftar</th></tr>
  <?php foreach ($perJurusan as $j): ?>
    <tr>
      <td><?= e($j['nama_jurusan']) ?> (<?= e($j['kode_jurusan']) ?>)</td>
      <td><?= (int)$j['kuota'] ?></td>
      <td><?= (int)$j['jumlah'] ?></td>
    </tr>
  <?php endforeach; ?>
</table>

<h3 style="font-size:15px;color:#153b70;margin:24px 0 0">Akun Terbaru</h3>
<table class="data-table">
  <tr><th>Nama</th><th>Email</th><th>Role</th><th>Terdaftar</th></tr>
  <?php foreach ($userBaru as $u): ?>
    <tr>
      <td><?= e($u['nama']) ?></td>
      <td><?= e($u['email']) ?></td>
      <td><span class="status-pill <?= $u['role']==='siswa' ? 'status-verified' : '' ?>"><?= e(strtoupper($u['role'])) ?></span></td>
      <td><?= e(date('d-m-Y H:i', strtotime((string)$u['created_at']))) ?></td>
    </tr>
  <?php endforeach; ?>
</table>
<?php admin_footer(); ?>

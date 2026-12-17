<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/admin_layout.php';
require_admin();

$pdo = db();
$adminId = (int)$_SESSION['user']['id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    $hapusId = (int)($_POST['id_user'] ?? 0);

    $st = $pdo->prepare('SELECT id_user, nama, role FROM users WHERE id_user=:id');
    $st->execute(['id' => $hapusId]);
    $target = $st->fetch();

    if (!verify_csrf()) {
        $errors[] = 'Token keamanan tidak valid. Muat ulang halaman.';
    } elseif (!$target) {
        $errors[] = 'User tidak ditemukan.';
    } elseif ($hapusId === $adminId) {
        $errors[] = 'Anda tidak dapat menghapus akun yang sedang dipakai.';
    } elseif ($target['role'] === 'admin'
        && (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn() <= 1) {
        $errors[] = 'Admin terakhir tidak dapat dihapus.';
    } else {
        $fq = $pdo->prepare(
            'SELECT b.nama_file FROM berkas b
             JOIN pendaftaran p ON p.id_pendaftaran=b.id_pendaftaran
             JOIN siswa s ON s.id_siswa=p.id_siswa
             WHERE s.id_user=:id'
        );
        $fq->execute(['id' => $hapusId]);
        $files = $fq->fetchAll(PDO::FETCH_COLUMN);

        $del = $pdo->prepare('DELETE FROM users WHERE id_user=:id');
        $del->execute(['id' => $hapusId]);

        foreach ($files as $f) {
            $path = __DIR__ . '/storage/dokumen/' . basename((string)$f);
            if (is_file($path)) @unlink($path);
        }
        flash('success', 'User "' . $target['nama'] . '" berhasil dihapus.');
        redirect('admin-users.php');
    }
}

$cari = trim((string)($_GET['cari'] ?? ''));
$role = (string)($_GET['role'] ?? '');
if (!in_array($role, ['', 'siswa', 'admin'], true)) $role = '';

$sql = 'SELECT u.id_user, u.nama, u.email, u.role, u.created_at, s.nisn, s.no_hp, p.no_pendaftaran
        FROM users u
        LEFT JOIN siswa s ON s.id_user=u.id_user
        LEFT JOIN pendaftaran p ON p.id_siswa=s.id_siswa
        WHERE 1=1';
$params = [];
if ($cari !== '') {
    $sql .= ' AND (u.nama LIKE :cari1 OR u.email LIKE :cari2 OR s.nisn LIKE :cari3)';
    $params['cari1'] = $params['cari2'] = $params['cari3'] = '%' . $cari . '%';
}
if ($role !== '') {
    $sql .= ' AND u.role=:role';
    $params['role'] = $role;
}
$sql .= ' ORDER BY u.id_user DESC';
$st = $pdo->prepare($sql);
$st->execute($params);
$users = $st->fetchAll();

admin_header('Manajemen User', 'users');
if ($m = flash('success')) echo '<div class="alert alert-success">' . e($m) . '</div>';
if ($errors) { echo '<div class="alert alert-error">'; foreach ($errors as $er) echo '<p>' . e($er) . '</p>'; echo '</div>'; }
?>
<h2>Daftar User</h2>
<p class="muted">Kelola akun calon siswa dan admin. Menghapus akun siswa juga menghapus pendaftaran dan dokumennya.</p>

<form method="get" action="admin-users.php" class="form-actions" style="align-items:flex-end;margin-top:12px">
  <div class="form-field" style="flex:1;min-width:200px"><label for="cari">Cari nama / email / NISN</label><input id="cari" name="cari" value="<?= e($cari) ?>" placeholder="Ketik kata kunci"></div>
  <div class="form-field" style="min-width:150px"><label for="role">Role</label>
    <select id="role" name="role">
      <option value="">Semua</option>
      <option value="siswa" <?= $role==='siswa'?'selected':'' ?>>Siswa</option>
      <option value="admin" <?= $role==='admin'?'selected':'' ?>>Admin</option>
    </select>
  </div>
  <button class="btn-secondary" type="submit" style="min-height:43px">Cari</button>
  <a class="btn-primary" href="admin-user-form.php" style="min-height:43px">+ Tambah User</a>
</form>

<?php if (!$users): ?>
  <div class="empty-state" style="margin-top:16px">Tidak ada user yang cocok.</div>
<?php else: ?>
<div style="overflow-x:auto">
<table class="data-table">
  <tr><th>Nama</th><th>Email</th><th>Role</th><th>NISN</th><th>No. HP</th><th>No. Pendaftaran</th><th>Terdaftar</th><th>Aksi</th></tr>
  <?php foreach ($users as $u): ?>
    <tr>
      <td><b><?= e($u['nama']) ?></b><?= (int)$u['id_user']===$adminId ? ' <small class="muted">(Anda)</small>' : '' ?></td>
      <td><?= e($u['email']) ?></td>
      <td><span class="status-pill <?= $u['role']==='siswa' ? 'status-verified' : '' ?>"><?= e(strtoupper($u['role'])) ?></span></td>
      <td><?= e($u['nisn'] ?? '-') ?></td>
      <td><?= e($u['no_hp'] ?? '-') ?></td>
      <td><?= e($u['no_pendaftaran'] ?? '-') ?></td>
      <td><?= e(date('d-m-Y', strtotime((string)$u['created_at']))) ?></td>
      <td style="white-space:nowrap">
        <a class="btn-secondary" href="admin-user-form.php?id=<?= (int)$u['id_user'] ?>">Edit</a>
        <?php if ((int)$u['id_user'] !== $adminId): ?>
        <form method="post" action="admin-users.php" style="display:inline" onsubmit="return confirm('Hapus user <?= e($u['nama']) ?>? Data pendaftaran dan dokumennya ikut terhapus.')">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="aksi" value="hapus">
          <input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>">
          <button class="btn-secondary btn-danger" type="submit">Hapus</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
</table>
</div>
<p class="muted" style="font-size:12px">Total: <?= count($users) ?> user</p>
<?php endif; ?>
<?php admin_footer(); ?>

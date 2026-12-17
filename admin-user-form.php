<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/admin_layout.php';
require_admin();

$pdo = db();
$adminId = (int)$_SESSION['user']['id'];
$id = (int)($_GET['id'] ?? 0);
$isEdit = $id > 0;
$errors = [];

$u = ['nama' => '', 'email' => '', 'role' => 'siswa', 'nisn' => '', 'no_hp' => ''];
if ($isEdit) {
    $st = $pdo->prepare('SELECT u.id_user, u.nama, u.email, u.role, s.id_siswa, s.nisn, s.no_hp
                         FROM users u LEFT JOIN siswa s ON s.id_user=u.id_user WHERE u.id_user=:id');
    $st->execute(['id' => $id]);
    $found = $st->fetch();
    if (!$found) {
        flash('success', 'User tidak ditemukan.');
        redirect('admin-users.php');
    }
    $u = array_merge($u, $found);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'nama'     => trim((string)($_POST['nama'] ?? '')),
        'email'    => strtolower(trim((string)($_POST['email'] ?? ''))),
        'role'     => $isEdit ? (string)$u['role'] : (string)($_POST['role'] ?? ''),
        'nisn'     => trim((string)($_POST['nisn'] ?? '')),
        'no_hp'    => preg_replace('/\D+/', '', (string)($_POST['no_hp'] ?? '')),
        'password' => (string)($_POST['password'] ?? ''),
        'konfirm'  => (string)($_POST['konfirm'] ?? ''),
    ];

    if (!verify_csrf()) $errors[] = 'Token keamanan tidak valid. Muat ulang halaman.';
    if (mb_strlen($data['nama']) < 3) $errors[] = 'Nama minimal 3 karakter.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Masukkan alamat email yang valid.';
    if (!in_array($data['role'], ['siswa', 'admin'], true)) $errors[] = 'Pilih role user.';

    if (!$isEdit || $data['password'] !== '') {
        if (strlen($data['password']) < 8) $errors[] = 'Password minimal 8 karakter.';
        if ($data['password'] !== $data['konfirm']) $errors[] = 'Konfirmasi password tidak sama.';
    }

    if ($data['role'] === 'siswa') {
        if (!preg_match('/^[0-9]{10}$/', $data['nisn'])) $errors[] = 'NISN harus 10 digit angka.';
        if (!preg_match('/^[0-9]{9,15}$/', $data['no_hp'])) $errors[] = 'Nomor HP harus 9–15 digit.';
    }

    if (!$errors) {
        $c = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email=:email AND id_user<>:id');
        $c->execute(['email' => $data['email'], 'id' => $id]);
        if ((int)$c->fetchColumn() > 0) $errors[] = 'Email sudah dipakai user lain.';

        if ($data['role'] === 'siswa') {
            $c = $pdo->prepare('SELECT COUNT(*) FROM siswa WHERE nisn=:nisn AND id_user<>:id');
            $c->execute(['nisn' => $data['nisn'], 'id' => $id]);
            if ((int)$c->fetchColumn() > 0) $errors[] = 'NISN sudah dipakai siswa lain.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            if ($isEdit) {
                if ($data['password'] !== '') {
                    $st = $pdo->prepare('UPDATE users SET nama=:nama, email=:email, password=:pass WHERE id_user=:id');
                    $st->execute(['nama' => $data['nama'], 'email' => $data['email'],
                                  'pass' => password_hash($data['password'], PASSWORD_DEFAULT), 'id' => $id]);
                } else {
                    $st = $pdo->prepare('UPDATE users SET nama=:nama, email=:email WHERE id_user=:id');
                    $st->execute(['nama' => $data['nama'], 'email' => $data['email'], 'id' => $id]);
                }
                if ($data['role'] === 'siswa') {
                    if (!empty($u['id_siswa'])) {
                        $st = $pdo->prepare('UPDATE siswa SET nama_lengkap=:nama, nisn=:nisn, no_hp=:hp WHERE id_user=:id');
                    } else {
                        $st = $pdo->prepare('INSERT INTO siswa (id_user, nama_lengkap, nisn, no_hp) VALUES (:id, :nama, :nisn, :hp)');
                    }
                    $st->execute(['nama' => $data['nama'], 'nisn' => $data['nisn'], 'hp' => $data['no_hp'], 'id' => $id]);
                }
            } else {
                $st = $pdo->prepare('INSERT INTO users (nama, email, password, role) VALUES (:nama, :email, :pass, :role)');
                $st->execute(['nama' => $data['nama'], 'email' => $data['email'],
                              'pass' => password_hash($data['password'], PASSWORD_DEFAULT), 'role' => $data['role']]);
                $newId = (int)$pdo->lastInsertId();
                if ($data['role'] === 'siswa') {
                    $st = $pdo->prepare('INSERT INTO siswa (id_user, nama_lengkap, nisn, no_hp) VALUES (:id, :nama, :nisn, :hp)');
                    $st->execute(['id' => $newId, 'nama' => $data['nama'], 'nisn' => $data['nisn'], 'hp' => $data['no_hp']]);
                }
            }
            $pdo->commit();

            if ($isEdit && $id === $adminId) {
                $_SESSION['user']['nama_lengkap'] = $data['nama'];
                $_SESSION['user']['email'] = $data['email'];
            }
            flash('success', $isEdit ? 'Data user berhasil diperbarui.' : 'User baru berhasil ditambahkan.');
            redirect('admin-users.php');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($ex->getMessage());
            $errors[] = 'Data user gagal disimpan. Periksa kembali isian Anda.';
        }
    }
    $u = array_merge($u, $data);
}

admin_header($isEdit ? 'Edit User' : 'Tambah User', 'users');
if ($errors) { echo '<div class="alert alert-error">'; foreach ($errors as $er) echo '<p>' . e($er) . '</p>'; echo '</div>'; }
?>
<h2><?= $isEdit ? 'Edit Data User' : 'Tambah User Baru' ?></h2>
<p class="muted"><?= $isEdit ? 'Kosongkan password jika tidak ingin menggantinya.' : 'Isi data akun baru. NISN dan nomor HP wajib diisi untuk role siswa.' ?></p>

<form method="post" action="admin-user-form.php<?= $isEdit ? '?id=' . $id : '' ?>">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<div class="form-grid">
  <div class="form-field"><label for="nama">Nama Lengkap *</label><input id="nama" name="nama" required value="<?= e((string)$u['nama']) ?>"></div>
  <div class="form-field"><label for="email">Email *</label><input id="email" type="email" name="email" required value="<?= e((string)$u['email']) ?>"></div>

  <div class="form-field"><label for="role">Role *</label>
    <?php if ($isEdit): ?>
      <input value="<?= e(strtoupper((string)$u['role'])) ?>" disabled>
      <small class="muted" style="font-size:11px">Role tidak dapat diubah setelah akun dibuat.</small>
    <?php else: ?>
      <select id="role" name="role" required>
        <option value="siswa" <?= $u['role']==='siswa'?'selected':'' ?>>Siswa</option>
        <option value="admin" <?= $u['role']==='admin'?'selected':'' ?>>Admin</option>
      </select>
    <?php endif; ?>
  </div>
  <div class="form-field"></div>

  <?php if (!$isEdit || $u['role'] === 'siswa'): ?>
  <div class="form-field"><label for="nisn">NISN (khusus siswa)</label><input id="nisn" name="nisn" maxlength="10" pattern="[0-9]{10}" value="<?= e((string)($u['nisn'] ?? '')) ?>" placeholder="10 digit angka"></div>
  <div class="form-field"><label for="no_hp">Nomor HP (khusus siswa)</label><input id="no_hp" name="no_hp" value="<?= e((string)($u['no_hp'] ?? '')) ?>" placeholder="08xxxxxxxxxx"></div>
  <?php endif; ?>

  <div class="form-field"><label for="password">Password <?= $isEdit ? '(opsional)' : '*' ?></label><input id="password" type="password" name="password" minlength="8" <?= $isEdit ? '' : 'required' ?> placeholder="Minimal 8 karakter"></div>
  <div class="form-field"><label for="konfirm">Konfirmasi Password</label><input id="konfirm" type="password" name="konfirm" minlength="8" <?= $isEdit ? '' : 'required' ?> placeholder="Ulangi password"></div>
</div>
<div class="form-actions">
  <button class="btn-primary" type="submit"><?= $isEdit ? 'Simpan Perubahan' : 'Tambah User' ?></button>
  <a class="btn-secondary" href="admin-users.php">Kembali</a>
</div>
</form>
<?php admin_footer(); ?>

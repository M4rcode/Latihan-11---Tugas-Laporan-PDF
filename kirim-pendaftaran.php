<?php
declare(strict_types=1);
require_once __DIR__.'/includes/bootstrap.php';
require_once __DIR__.'/includes/student_layout.php';
require_student();
$pdo=db();$uid=(int)$_SESSION['user']['id'];$reg=current_registration($pdo,$uid);$errors=[];$checks=[];
if(!$reg){flash('error','Pilih jurusan terlebih dahulu sebelum mengirim pendaftaran.');redirect('pendaftaran.php');}
$q=$pdo->prepare('SELECT * FROM siswa WHERE id_user=:uid');$q->execute(['uid'=>$uid]);$s=$q->fetch()?:[];
$required=['nik'=>'NIK','tempat_lahir'=>'Tempat lahir','tanggal_lahir'=>'Tanggal lahir','jenis_kelamin'=>'Jenis kelamin','alamat'=>'Alamat','asal_sekolah'=>'Asal sekolah'];
foreach($required as $field=>$label)$checks[$label]=!empty($s[$field]);
$dq=$pdo->prepare('SELECT jenis_berkas FROM berkas WHERE id_pendaftaran=:pid');$dq->execute(['pid'=>$reg['id']]);$uploaded=$dq->fetchAll(PDO::FETCH_COLUMN);
foreach(['pas_foto'=>'Pas foto','kartu_keluarga'=>'Kartu Keluarga','akta_kelahiran'=>'Akta Kelahiran','rapor'=>'Rapor'] as $k=>$label)$checks[$label]=in_array($k,$uploaded,true);
$checks['Pilihan jurusan']=!empty($reg['jurusan_id']);
$allReady=!in_array(false,$checks,true);
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!verify_csrf())$errors[]='Token keamanan tidak valid.';
 elseif($reg['status']!=='draft')$errors[]='Pendaftaran ini sudah pernah dikirim.';
 elseif(!$allReady)$errors[]='Masih ada data profil atau dokumen yang belum lengkap.';
 else{
  try{
   $pdo->beginTransaction();
   $hist=$pdo->prepare('INSERT INTO riwayat_status(id_pendaftaran,status_sebelumnya,status_baru,catatan,id_admin) VALUES(:pid,"draft","menunggu","Dikirim oleh calon siswa",:uid)');
   $hist->execute(['pid'=>$reg['id'],'uid'=>$uid]);
   $pdo->commit();
   flash('success','Pendaftaran berhasil dikirim dan menunggu verifikasi admin.');
   redirect('bukti-pendaftaran.php');
  }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();error_log($ex->getMessage());$errors[]='Pendaftaran gagal dikirim. Silakan coba kembali.';}
 }
}
student_header('Periksa & Kirim Pendaftaran','pendaftaran');
if($m=flash('success'))echo '<div class="alert alert-success">'.e($m).'</div>';
if($errors){echo '<div class="alert alert-error">';foreach($errors as $er)echo '<p>'.e($er).'</p>';echo '</div>';}
?>
<h2>Finalisasi Pendaftaran</h2>
<p class="muted">Pastikan seluruh data sudah benar. Setelah dikirim, siswa tidak dapat mengubah profil, jurusan, atau dokumen sampai admin membuka prosedur koreksi.</p>
<div class="alert alert-info">Nomor pendaftaran: <b><?=e($reg['nomor_pendaftaran'])?></b> · Jurusan: <b><?=e($reg['nama_jurusan']??'-')?></b> · Tahun ajaran: <b><?=e($reg['tahun_ajaran'])?></b></div>
<h3 style="font-size:14px;color:#153b70">Checklist kelengkapan</h3>
<div class="check-list">
<?php foreach($checks as $label=>$ok): ?><div class="check-item"><span class="<?=$ok?'check':'check missing'?>"><?=$ok?'✓':'!'?></span><?=e($label)?> — <?=$ok?'Lengkap':'Belum lengkap'?></div><?php endforeach; ?>
</div>
<?php if($reg['status']==='draft'): ?>
 <form method="post" action="kirim-pendaftaran.php">
  <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
  <div class="form-actions"><button class="btn-primary" type="submit" <?=$allReady?'':'disabled style="opacity:.5;cursor:not-allowed"'?>>Kirim Pendaftaran</button><a class="btn-secondary" href="dashboard.php">Kembali</a></div>
 </form>
<?php else: ?><div class="alert alert-success">Status saat ini: <b><?=e(strtoupper($reg['status']))?></b>. Pendaftaran sudah dikirim.</div><?php endif; ?>
<?php student_footer(); ?>

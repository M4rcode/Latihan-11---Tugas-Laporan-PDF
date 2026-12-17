<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_student();

$documentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$documentId || $documentId < 1) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}

$userId = (int) $_SESSION['user']['id'];
$stmt = db()->prepare(
    'SELECT d.nama_file AS nama_file_simpan, d.mime_type
     FROM berkas d
     INNER JOIN pendaftaran p ON p.id_pendaftaran = d.id_pendaftaran
     INNER JOIN siswa s ON s.id_siswa = p.id_siswa
     WHERE d.id_berkas = :id AND d.jenis_berkas = "pas_foto" AND s.id_user = :uid
     LIMIT 1'
);
$stmt->execute(['id' => $documentId, 'uid' => $userId]);
$document = $stmt->fetch();

if (!$document || !in_array($document['mime_type'], ['image/jpeg', 'image/png'], true)) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}

$filename = basename((string)$document['nama_file_simpan']);
$path = __DIR__ . '/storage/dokumen/' . $filename;
if (!is_file($path)) {
    http_response_code(404);
    exit('File foto tidak tersedia.');
}

header('Content-Type: ' . $document['mime_type']);
header('Content-Length: ' . (string)filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
header('Content-Disposition: inline; filename="foto-pendaftar"');
readfile($path);
exit;

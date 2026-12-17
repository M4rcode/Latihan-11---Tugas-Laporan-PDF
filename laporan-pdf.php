<?php

include("config.php");

if( !isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin' ){
    header('Location: login.html');
    exit;
}

require('fpdf/fpdf.php');

function teks($s){
    return iconv('UTF-8', 'windows-1252//TRANSLIT', (string)$s);
}

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();

$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 8, 'LAPORAN DATA PENDAFTAR PPDB ONLINE', 0, 1, 'C');
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 7, 'SMK NUSANTARA - TAHUN AJARAN 2026/2027', 0, 1, 'C');
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, 'Dicetak pada: ' . date('d-m-Y H:i'), 0, 1, 'C');

$pdf->Cell(10, 7, '', 0, 1);

$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(10, 7, 'NO', 1, 0, 'C');
$pdf->Cell(40, 7, 'NO. PENDAFTARAN', 1, 0, 'C');
$pdf->Cell(28, 7, 'NISN', 1, 0, 'C');
$pdf->Cell(60, 7, 'NAMA LENGKAP', 1, 0, 'C');
$pdf->Cell(55, 7, 'ASAL SEKOLAH', 1, 0, 'C');
$pdf->Cell(50, 7, 'JURUSAN', 1, 0, 'C');
$pdf->Cell(32, 7, 'STATUS', 1, 1, 'C');

$pendaftar = mysqli_query($db,
    "SELECT p.no_pendaftaran, p.status, s.nisn, s.nama_lengkap, s.asal_sekolah, j.nama_jurusan,
            (SELECT COUNT(*) FROM riwayat_status r WHERE r.id_pendaftaran = p.id_pendaftaran AND r.status_sebelumnya = 'draft') AS terkirim
     FROM pendaftaran p
     JOIN siswa s ON s.id_siswa = p.id_siswa
     JOIN jurusan j ON j.id_jurusan = p.id_jurusan
     ORDER BY p.id_pendaftaran");

$label = [
    'menunggu'     => 'Menunggu',
    'diverifikasi' => 'Terverifikasi',
    'diterima'     => 'Diterima',
    'ditolak'      => 'Ditolak',
];

$pdf->SetFont('Arial', '', 10);
$no = 1;
while( $row = mysqli_fetch_array($pendaftar) ){
    $status = ($row['status'] == 'menunggu' && $row['terkirim'] == 0) ? 'Draft' : $label[$row['status']];

    $pdf->Cell(10, 6, $no++, 1, 0, 'C');
    $pdf->Cell(40, 6, teks($row['no_pendaftaran']), 1, 0);
    $pdf->Cell(28, 6, teks($row['nisn']), 1, 0);
    $pdf->Cell(60, 6, teks($row['nama_lengkap']), 1, 0);
    $pdf->Cell(55, 6, teks($row['asal_sekolah'] ?: '-'), 1, 0);
    $pdf->Cell(50, 6, teks($row['nama_jurusan']), 1, 0);
    $pdf->Cell(32, 6, $status, 1, 1);
}

$pdf->Cell(10, 4, '', 0, 1);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(0, 6, 'Total pendaftar: ' . ($no - 1) . ' orang', 0, 1);

$pdf->Output('I', 'laporan-pendaftar.pdf');

?>

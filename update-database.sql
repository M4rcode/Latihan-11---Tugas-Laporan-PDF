USE ppdb_smk_nusantara_2;

ALTER TABLE siswa MODIFY jenis_kelamin ENUM('L','P') NULL;

ALTER TABLE siswa
  ADD COLUMN IF NOT EXISTS nik        CHAR(16)     NULL,
  ADD COLUMN IF NOT EXISTS kelurahan  VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS kecamatan  VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS kabupaten  VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS provinsi   VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS kode_pos   VARCHAR(10)  NULL,
  ADD COLUMN IF NOT EXISTS nama_ayah  VARCHAR(150) NULL,
  ADD COLUMN IF NOT EXISTS nama_ibu   VARCHAR(150) NULL,
  ADD COLUMN IF NOT EXISTS no_hp_wali VARCHAR(20)  NULL;

ALTER TABLE berkas
  ADD COLUMN IF NOT EXISTS nama_file_asli    VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS mime_type         VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS status_verifikasi ENUM('pending','valid','invalid') NOT NULL DEFAULT 'pending';

ALTER TABLE berkas ADD UNIQUE KEY IF NOT EXISTS uq_berkas_jenis (id_pendaftaran, jenis_berkas);

INSERT IGNORE INTO jurusan (kode_jurusan, nama_jurusan, kuota, deskripsi, status) VALUES
('TKJ', 'Teknik Komputer dan Jaringan',   36, 'Kompetensi jaringan komputer dan infrastruktur digital', 1),
('RPL', 'Rekayasa Perangkat Lunak',       36, 'Kompetensi pemrograman dan pengembangan perangkat lunak', 1),
('AKL', 'Akuntansi dan Keuangan Lembaga', 36, 'Kompetensi akuntansi dan pengelolaan keuangan',          1),
('BDP', 'Bisnis Daring dan Pemasaran',    36, 'Kompetensi pemasaran dan bisnis digital',                1);

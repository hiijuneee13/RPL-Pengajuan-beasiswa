-- Skema mengikuti ERD Tugas Pertemuan 12 (+ kolom ipk & motivasi pada pengajuan)
CREATE TABLE IF NOT EXISTS mahasiswa (
    nim      TEXT PRIMARY KEY,
    nama     TEXT NOT NULL,
    email    TEXT NOT NULL,
    prodi    TEXT NOT NULL,
    password TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS admin (
    id_admin TEXT PRIMARY KEY,
    nama     TEXT NOT NULL,
    email    TEXT NOT NULL,
    password TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS program_beasiswa (
    id_program   TEXT PRIMARY KEY,
    nama_program TEXT NOT NULL,
    deskripsi    TEXT,
    tgl_buka     TEXT NOT NULL,
    tgl_tutup    TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS pengajuan (
    id_pengajuan  INTEGER PRIMARY KEY AUTOINCREMENT,
    nim           TEXT NOT NULL REFERENCES mahasiswa(nim),
    id_program    TEXT NOT NULL REFERENCES program_beasiswa(id_program),
    tgl_pengajuan TEXT NOT NULL,
    ipk           REAL NOT NULL,
    motivasi      TEXT NOT NULL,
    status        TEXT NOT NULL DEFAULT 'Diajukan'
                  CHECK (status IN ('Draf','Diajukan','Diverifikasi','Perlu Perbaikan')),
    UNIQUE (nim, id_program)
);

CREATE TABLE IF NOT EXISTS berkas (
    id_berkas    INTEGER PRIMARY KEY AUTOINCREMENT,
    id_pengajuan INTEGER NOT NULL REFERENCES pengajuan(id_pengajuan),
    jenis_berkas TEXT NOT NULL,
    path_file    TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS verifikasi (
    id_verifikasi  INTEGER PRIMARY KEY AUTOINCREMENT,
    id_pengajuan   INTEGER NOT NULL UNIQUE REFERENCES pengajuan(id_pengajuan),
    id_admin       TEXT NOT NULL REFERENCES admin(id_admin),
    hasil          TEXT NOT NULL,
    catatan        TEXT,
    tgl_verifikasi TEXT NOT NULL
);

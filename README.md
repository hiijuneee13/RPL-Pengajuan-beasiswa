# Modul Pengajuan Beasiswa (PHP Native)

Tugas RPL Pertemuan 14 – Implementasi. Mengimplementasikan 3 fitur dari SRS
"Pengajuan Beasiswa" (Tugas Pertemuan 11) dan desain Tugas Pertemuan 12.

Disusun oleh: Rizal Maulana Hakimullah – NIM 254107060012 – SIB 2F

## 3 Fitur yang Diimplementasikan

| Fitur | FR pada SRS | Komponen desain (Pert. 12) | File utama |
|-------|-------------|----------------------------|------------|
| 1. Daftar program dibuka & pilih program | FR-01, FR-02 | Program Module | `public/index.php`, `src/ProgramRepository.php` |
| 2. Formulir, unggah berkas, validasi, kirim pengajuan (status "Diajukan") | FR-03 – FR-07 | Formulir Service, Validation Service, Pengajuan Service | `public/ajukan.php`, `src/PengajuanValidator.php`, `src/PengajuanService.php` |
| 3. Verifikasi admin & status/riwayat pengajuan | FR-09, FR-10, FR-11, FR-12 | Verification Module, Pengajuan Service | `public/admin.php`, `public/admin_detail.php`, `public/riwayat.php`, `src/VerifikasiService.php` |

Di luar cakupan (sama seperti SRS): login asli (dibuat login sederhana untuk demo), notifikasi (FR-08),
draf (FR-13), ekspor rekap (FR-14), WhatsApp (FR-15).

## Cara Menjalankan

Kebutuhan: PHP 8.1+ dengan ekstensi `pdo_sqlite`, `mbstring`, `fileinfo` (sudah ada di XAMPP).
Tidak perlu install database, tabel dan data demo dibuat otomatis saat pertama dibuka.

```bash
php -S localhost:8000 -t public
```

Buka http://localhost:8000. Akun demo (password `password123`):

| Role | Username |
|------|----------|
| Mahasiswa | `254107060012` atau `254107060013` |
| Admin | `ADM01` |

Menjalankan unit test:

```bash
php tests/run.php
```

## Struktur Proyek

```
public/       halaman web (index, ajukan, riwayat, admin, login) + api/ + assets/
src/          kode aplikasi (Service, Repository, Validator, Auth)
database/     schema.sql (sesuai ERD Pertemuan 12)
tests/        unit test (15 kasus)
docs/         API.md
scripts/      build.sh
.github/      workflows/ci.yml  (lint -> test -> build)
storage/      berkas upload (di luar folder public)
```

Pola desain: Controller tipis (`public/*.php`) memanggil Service; Service memakai Repository/PDO
(pemisahan presentasi dan logika sesuai slide Pertemuan 14).

## Traceability FR → Kode → Test

| FR | Kode | Test |
|----|------|------|
| FR-01 | `ProgramRepository::daftarDibuka` | TC-01 |
| FR-02 | `ProgramRepository::isDibuka`, `PengajuanService::kirim` | TC-02 |
| FR-05 | `PengajuanService::kirim` (cegah pengajuan ganda) | TC-05 |
| FR-06 | `PengajuanValidator::validate` | TC-06 (6 kasus) |
| FR-07 | `PengajuanService::kirim` | TC-07 |
| FR-09 | `VerifikasiService::daftarMasuk` | TC-09 |
| FR-10 | `VerifikasiService::verifikasi` | TC-10 (2 kasus) |
| FR-11 | `VerifikasiService::verifikasi` (update status) | TC-11 |
| FR-12 | `PengajuanService::riwayat` | TC-12 |

NFR yang tercakup: NFR-SEC-01 (akses berkas & halaman per role, CSRF, password di-hash),
NFR-SEC-02 (PDF/JPG/PNG maks. 2 MB), NFR-PORT-01 (tampilan responsif).

## Catatan Asumsi

- Tabel `pengajuan` ditambah kolom `ipk` dan `motivasi` agar formulir punya isi.
- Berkas wajib: Transkrip Nilai dan Surat Keterangan Aktif Kuliah.
- Satu mahasiswa hanya bisa mengajukan satu kali per program. Perbaikan ulang setelah status
  "Perlu Perbaikan" belum dibuat (bisa jadi pengembangan lanjutan).
- Status diperbarui langsung saat admin menyimpan verifikasi (notifikasi FR-08 tidak diimplementasikan).

## Alur Git untuk Tugas (GitFlow sederhana)

```bash
git init
git add . && git commit -m "chore: inisialisasi proyek"
git branch -M main
git checkout -b develop

# kerjakan di branch fitur
git checkout -b feature/pengajuan-beasiswa
git add . && git commit -m "feat: fitur program, pengajuan, dan verifikasi beasiswa (FR-01..FR-12)"
git remote add origin <url-repo-github>
git push -u origin develop
git push -u origin feature/pengajuan-beasiswa
```

Lalu di GitHub buat **Pull Request** `feature/pengajuan-beasiswa` → `develop`, tunggu CI hijau
(lint + test + build), minta review, lalu merge. Rilis: merge `develop` → `main` dan beri tag
(mis. `git tag v1.0.0`).

## Skenario Demo (5 menit)

1. Login mahasiswa `254107060012` → tampil daftar program (BSW-03 tidak tampil karena sudah ditutup) – Fitur 1.
2. Klik "Pilih & Ajukan" → kirim form kosong/berkas salah → muncul pesan kesalahan – Fitur 2 (validasi).
3. Isi lengkap + unggah 2 berkas → status "Diajukan" muncul di Riwayat – Fitur 2 & 3.
4. Logout, login admin `ADM01` → Pengajuan Masuk → Detail → buka berkas → simpan "Diverifikasi" – Fitur 3.
5. Login mahasiswa lagi → status berubah. Tunjukkan `php tests/run.php` (15 lulus), tab Actions (CI hijau), dan `docs/API.md`.

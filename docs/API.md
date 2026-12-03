# Dokumentasi API – Modul Pengajuan Beasiswa

Aplikasi berbasis PHP native. Dua endpoint JSON disediakan untuk kebutuhan integrasi,
sedangkan halaman web lain memakai form HTML biasa (dicantumkan di bagian bawah).
Autentikasi memakai session cookie dari `login.php`.

Base URL lokal: `http://localhost:8000`

## Endpoint JSON

| Metode | Path | Akses | Deskripsi | FR |
|--------|------|-------|-----------|----|
| GET | `/api/programs.php` | Publik | Daftar program beasiswa yang masa pendaftarannya masih dibuka | FR-01 |
| GET | `/api/pengajuan.php` | Admin | Daftar pengajuan masuk | FR-09 |
| GET | `/api/pengajuan.php?status=Diajukan` | Admin | Filter pengajuan berdasarkan status (`Diajukan`, `Diverifikasi`, `Perlu Perbaikan`) | FR-09 |

### GET /api/programs.php

Respons `200 OK`:

```json
{
  "data": [
    {
      "id_program": "BSW-01",
      "nama_program": "Beasiswa Prestasi Akademik",
      "deskripsi": "Untuk mahasiswa dengan prestasi akademik baik. ...",
      "tgl_buka": "2026-11-23",
      "tgl_tutup": "2026-12-23"
    }
  ]
}
```

### GET /api/pengajuan.php?status=Diajukan

Respons `200 OK`:

```json
{
  "data": [
    {
      "id_pengajuan": 1,
      "nim": "254107060012",
      "id_program": "BSW-01",
      "tgl_pengajuan": "2026-12-03",
      "ipk": 3.8,
      "motivasi": "Saya sangat membutuhkan bantuan biaya kuliah.",
      "status": "Diajukan",
      "nama": "Rizal Maulana Hakimullah",
      "nama_program": "Beasiswa Prestasi Akademik"
    }
  ]
}
```

Kode kesalahan:

| Kode | Penyebab |
|------|----------|
| 401 | Belum login (`/api/pengajuan.php`) |
| 403 | Login, tetapi bukan admin |
| 405 | Metode selain GET |

## Halaman Web (form)

| Metode | Path | Role | Deskripsi | FR |
|--------|------|------|-----------|----|
| GET/POST | `/login.php` | Semua | Masuk (NIM atau ID admin + password) | prasyarat |
| GET | `/index.php` | Mahasiswa | Daftar program dibuka, tombol pilih & ajukan | FR-01, FR-02 |
| GET | `/ajukan.php?program={id}` | Mahasiswa | Menampilkan formulir pengajuan | FR-03 |
| POST | `/ajukan.php` | Mahasiswa | Kirim pengajuan (`multipart/form-data`) | FR-04..FR-07 |
| GET | `/riwayat.php` | Mahasiswa | Status & riwayat pengajuan sendiri | FR-12 |
| GET | `/admin.php?status=` | Admin | Daftar pengajuan masuk + filter status | FR-09 |
| GET/POST | `/admin_detail.php?id={id}` | Admin | Detail pengajuan dan simpan hasil verifikasi | FR-10, FR-11 |
| GET | `/berkas.php?id={id}` | Admin / pemilik | Melihat berkas yang diunggah | NFR-SEC-01 |

### POST /ajukan.php – field

| Field | Tipe | Aturan |
|-------|------|--------|
| `csrf` | hidden | Token dari form, wajib |
| `id_program` | hidden | Program harus ada dan masih dibuka |
| `ipk` | teks | Angka 0–4 (boleh koma desimal) |
| `motivasi` | teks | Minimal 20 karakter |
| `transkrip` | file | PDF/JPG/PNG, maks. 2 MB |
| `surat_aktif` | file | PDF/JPG/PNG, maks. 2 MB |

Hasil sukses: pengajuan tersimpan dengan status `Diajukan`, lalu redirect ke `/riwayat.php`.
Hasil gagal: form tampil kembali dengan daftar pesan kesalahan (tidak ada data yang disimpan).

### POST /admin_detail.php – field

| Field | Aturan |
|-------|--------|
| `id` | ID pengajuan |
| `hasil` | `Diverifikasi` atau `Perlu Perbaikan` |
| `catatan` | Wajib jika hasil `Perlu Perbaikan` |

Pengajuan yang sudah diverifikasi tidak dapat diverifikasi ulang.

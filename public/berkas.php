<?php
// Unduh/lihat berkas: hanya admin atau pemilik pengajuan (NFR-SEC-01)
require __DIR__ . '/../src/bootstrap.php';

use App\Auth;
use App\PengajuanService;

$user = Auth::user();
if ($user === null) {
    http_response_code(401);
    exit('Silakan login terlebih dahulu.');
}

$berkas = (new PengajuanService(db(), UPLOAD_DIR))->cariBerkas((int) ($_GET['id'] ?? 0));
if ($berkas === null) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}
if ($user['role'] === 'mahasiswa' && $berkas['nim'] !== $user['id']) {
    http_response_code(403);
    exit('Anda tidak berhak membuka berkas ini.');
}

$path = UPLOAD_DIR . '/' . basename($berkas['path_file']);
if (!is_file($path)) {
    http_response_code(404);
    exit('File fisik tidak ada.');
}

$mime = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
header('Content-Type: ' . ($mime[$ext] ?? 'application/octet-stream'));
header('Content-Disposition: inline; filename="' . basename($path) . '"');
header('X-Content-Type-Options: nosniff');
readfile($path);

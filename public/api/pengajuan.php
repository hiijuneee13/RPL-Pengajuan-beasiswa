<?php
// GET /api/pengajuan.php?status=Diajukan -> daftar pengajuan masuk (JSON, khusus admin)
require __DIR__ . '/../../src/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method tidak diizinkan']);
    exit;
}

$user = App\Auth::user();
if ($user === null) {
    http_response_code(401);
    echo json_encode(['error' => 'Belum login']);
    exit;
}
if ($user['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Hanya untuk admin']);
    exit;
}

$data = (new App\VerifikasiService(db()))->daftarMasuk($_GET['status'] ?? null);
echo json_encode(['data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

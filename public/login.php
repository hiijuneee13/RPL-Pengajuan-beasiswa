<?php
require __DIR__ . '/../src/bootstrap.php';

use App\Auth;

$user = Auth::user();
if ($user) {
    redirect($user['role'] === 'admin' ? 'admin.php' : 'index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::csrfValid()) {
        $error = 'Sesi form tidak valid, muat ulang halaman.';
    } elseif (Auth::attempt(db(), trim((string) ($_POST['id'] ?? '')), (string) ($_POST['password'] ?? ''))) {
        $user = Auth::user();
        redirect($user['role'] === 'admin' ? 'admin.php' : 'index.php');
    } else {
        $error = 'NIM/ID atau password salah.';
    }
}

$title = 'Masuk';
require __DIR__ . '/partials/header.php';
?>
<div class="card narrow">
    <h1>Masuk</h1>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <?= Auth::csrfField() ?>
        <label for="id">NIM / ID Admin</label>
        <input type="text" id="id" name="id" required autofocus>
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>
        <p><button class="btn" type="submit">Masuk</button></p>
    </form>
    <p class="muted">Akun demo (password: <code>password123</code>):<br>
        Mahasiswa <code>254107060012</code> atau <code>254107060013</code><br>
        Admin <code>ADM01</code></p>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

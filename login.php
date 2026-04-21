<?php
require_once 'includes/bootstrap.php';

if (is_logged_in()) redirect('/dashboard.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $account  = $ACCOUNTS[$username] ?? null;

    if ($account && $account['password'] === $password) {
        session_regenerate_id(true);
        $_SESSION['username'] = $username;
        $_SESSION['role']     = $account['role'];
        flash('success', "Selamat datang, $username!");
        redirect('/dashboard.php');
    }
    flash('danger', 'Username atau password salah.');
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — V3GEN</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="/static/style.css" rel="stylesheet">
</head>
<body class="auth-body">

<div class="flash-float">
  <?php foreach (get_flashes() as $f): ?>
    <div class="alert alert-<?= h($f['type']) ?> alert-dismissible fade show border-0 shadow-sm">
      <i class="bi bi-exclamation-circle-fill me-2"></i><?= h($f['msg']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endforeach; ?>
</div>

<div class="login-wrap">
  <div class="login-card">
    <div class="text-center mb-4">
      <div class="login-logo mb-3"><i class="bi bi-hexagon-fill"></i></div>
      <h2 class="fw-bold brand-text mb-0">V3GEN</h2>
      <p class="text-muted small mb-0">Payroll Management System</p>
    </div>

    <form method="POST" action="/login.php" autocomplete="off">
      <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">

      <div class="mb-3">
        <label class="form-label text-muted small fw-semibold text-uppercase ls-1">Username</label>
        <div class="input-group">
          <span class="input-group-text bg-transparent border-end-0">
            <i class="bi bi-person text-muted"></i>
          </span>
          <input type="text" name="username" class="form-control border-start-0 ps-0"
                 placeholder="Masukkan username" autofocus required>
        </div>
      </div>

      <div class="mb-4">
        <label class="form-label text-muted small fw-semibold text-uppercase ls-1">Password</label>
        <div class="input-group">
          <span class="input-group-text bg-transparent border-end-0">
            <i class="bi bi-lock text-muted"></i>
          </span>
          <input type="password" name="password" id="pwdField"
                 class="form-control border-start-0 ps-0"
                 placeholder="Masukkan password" required>
          <button type="button" class="input-group-text bg-transparent" id="togglePwd">
            <i class="bi bi-eye text-muted" id="eyeIcon"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
        <i class="bi bi-box-arrow-in-right me-2"></i>Login
      </button>
    </form>

    <hr class="opacity-10 my-4">
    <div class="row g-2 text-center">
      <div class="col-6">
        <div class="role-hint">
          <div class="small fw-bold text-warning"><i class="bi bi-shield-fill-check me-1"></i>Admin</div>
          <code class="small text-muted">admin / a2root</code>
        </div>
      </div>
      <div class="col-6">
        <div class="role-hint">
          <div class="small fw-bold text-secondary"><i class="bi bi-eye me-1"></i>User (Read)</div>
          <code class="small text-muted">user2read / guest</code>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  document.getElementById('togglePwd').addEventListener('click', () => {
    const f = document.getElementById('pwdField');
    const i = document.getElementById('eyeIcon');
    const show = f.type === 'password';
    f.type = show ? 'text' : 'password';
    i.className = show ? 'bi bi-eye-slash text-muted' : 'bi bi-eye text-muted';
  });
</script>
</body>
</html>

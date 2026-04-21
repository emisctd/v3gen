<?php
$cur = basename($_SERVER['PHP_SELF'], '.php');
function nav_active(string $pages): string {
    global $cur;
    foreach (explode(',', $pages) as $p) {
        if (trim($p) === $cur) return 'active';
    }
    return '';
}
?>
<nav class="navbar navbar-expand-lg navbar-dark" id="mainNav">
  <div class="container-fluid px-4">
    <a class="navbar-brand d-flex align-items-center gap-2" href="/dashboard.php">
      <span class="brand-icon"><i class="bi bi-hexagon-fill"></i></span>
      <span class="fw-bold fs-5 brand-text">V3GEN</span>
    </a>
    <button class="navbar-toggler border-0" type="button"
            data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav me-auto gap-1">
        <li class="nav-item">
          <a class="nav-link nav-pill <?= nav_active('dashboard') ?>" href="/dashboard.php">
            <i class="bi bi-speedometer2"></i> Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link nav-pill <?= nav_active('members,members_create,members_edit') ?>"
             href="/members.php">
            <i class="bi bi-people-fill"></i> Members
          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link nav-pill dropdown-toggle
             <?= nav_active('payments,payments_add,payments_weekly,payments_weekly_history') ?>"
             href="#" data-bs-toggle="dropdown">
            <i class="bi bi-cash-stack"></i> Payments
          </a>
          <ul class="dropdown-menu dropdown-menu-dark border-0 shadow">
            <li>
              <a class="dropdown-item" href="/payments.php">
                <i class="bi bi-list-ul me-2"></i>History Pembayaran
              </a>
            </li>
            <?php if (is_admin()): ?>
            <li>
              <a class="dropdown-item" href="/payments_add.php">
                <i class="bi bi-plus-circle me-2"></i>Add Pay
              </a>
            </li>
            <?php endif; ?>
            <li><hr class="dropdown-divider opacity-25"></li>
            <li>
              <a class="dropdown-item" href="/payments_weekly.php">
                <i class="bi bi-calendar-week me-2"></i>Weekly Pay
                <span class="badge bg-xctd ms-1">XCTD</span>
              </a>
            </li>
            <li>
              <a class="dropdown-item" href="/payments_weekly_history.php">
                <i class="bi bi-clock-history me-2"></i>Weekly History
              </a>
            </li>
          </ul>
        </li>
      </ul>

      <ul class="navbar-nav">
        <li class="nav-item dropdown">
          <a class="nav-link d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
            <span class="avatar-pill"><i class="bi bi-person-fill"></i></span>
            <span>
              <?= h($_SESSION['username']) ?>
              <span class="badge ms-1 <?= $_SESSION['role'] === 'admin' ? 'bg-danger' : 'bg-secondary' ?>">
                <?= h($_SESSION['role']) ?>
              </span>
            </span>
          </a>
          <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end border-0 shadow">
            <?php if (is_admin()): ?>
            <li>
              <h6 class="dropdown-header text-warning">
                <i class="bi bi-shield-fill-check me-1"></i>Admin Global
              </h6>
            </li>
            <li><hr class="dropdown-divider opacity-25"></li>
            <?php endif; ?>
            <li>
              <a class="dropdown-item text-danger" href="/logout.php">
                <i class="bi bi-box-arrow-right me-2"></i>Logout
              </a>
            </li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>

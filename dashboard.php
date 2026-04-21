<?php
require_once 'includes/bootstrap.php';
require_login();

ensure_weekly_obligations();
[$week, $year] = get_iso_week();

$pdo = get_db();
$total_members   = (int)$pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
$xctd_count      = (int)$pdo->query("SELECT COUNT(*) FROM members WHERE LOWER(team)='xctd'")->fetchColumn();
$total_payments  = (int)$pdo->query("SELECT COUNT(*) FROM payments")->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM weekly_obligations WHERE is_paid=0 AND week_number=? AND year=?");
$stmt->execute([$week, $year]);
$unpaid_this_week = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(amount_due),0) FROM weekly_obligations
     WHERE is_paid=0 AND (year<? OR (year=? AND week_number<=?))"
);
$stmt->execute([$year, $year, $week]);
$total_outstanding = (int)$stmt->fetchColumn();

$pageTitle = 'Dashboard';
include 'includes/header.php';
?>

<div class="page-header mb-3 d-flex justify-content-between align-items-start flex-wrap gap-2">
  <div>
    <h4 class="fw-bold mb-0"><i class="bi bi-speedometer2 me-2 text-primary"></i>Dashboard</h4>
    <small class="text-muted">Week <?= $week ?>, <?= $year ?></small>
  </div>
  <span class="badge bg-secondary py-2 px-2">
    <i class="bi bi-calendar-event me-1"></i><?= date('d M Y') ?>
  </span>
</div>

<!-- Stat cards: 2-col on mobile, 4-col on lg -->
<div class="row g-2 g-md-3 mb-3 mb-md-4">
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-people-fill"></i></div>
      <div>
        <div class="stat-value"><?= $total_members ?></div>
        <div class="stat-label">Members</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-star-fill"></i></div>
      <div>
        <div class="stat-value"><?= $xctd_count ?></div>
        <div class="stat-label">Tim XCTD</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon bg-success-subtle text-success"><i class="bi bi-cash-stack"></i></div>
      <div>
        <div class="stat-value"><?= $total_payments ?></div>
        <div class="stat-label">Pembayaran</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card <?= $unpaid_this_week > 0 ? 'stat-card-danger' : '' ?>">
      <div class="stat-icon <?= $unpaid_this_week > 0 ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?>">
        <i class="bi bi-calendar-x"></i>
      </div>
      <div>
        <div class="stat-value <?= $unpaid_this_week > 0 ? 'text-danger' : '' ?>"><?= $unpaid_this_week ?></div>
        <div class="stat-label">Belum Bayar</div>
      </div>
    </div>
  </div>
</div>

<?php if ($total_outstanding > 0): ?>
<div class="alert alert-warning border-0 shadow-sm d-flex align-items-start align-items-sm-center gap-3 mb-3 mb-md-4 flex-column flex-sm-row">
  <i class="bi bi-exclamation-triangle-fill fs-4 flex-shrink-0"></i>
  <div class="flex-grow-1">
    <strong>Tunggakan XCTD</strong><br class="d-sm-none">
    Total outstanding: <strong><?= format_idr($total_outstanding) ?></strong>
  </div>
  <a href="/payments_weekly.php" class="btn btn-warning btn-sm text-nowrap w-100 w-sm-auto" style="max-width:140px">
    <i class="bi bi-arrow-right-circle me-1"></i>Kelola
  </a>
</div>
<?php endif; ?>

<div class="row g-3">
  <!-- Quick Actions -->
  <div class="col-12 col-md-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header fw-semibold">
        <i class="bi bi-lightning-fill text-primary me-2"></i>Quick Actions
      </div>
      <div class="card-body d-flex flex-column gap-2 pt-3">
        <?php if (is_admin()): ?>
          <a href="/members_create.php" class="btn btn-outline-primary text-start">
            <i class="bi bi-person-plus-fill me-2"></i>Tambah Member Baru
          </a>
          <a href="/payments_add.php" class="btn btn-outline-success text-start">
            <i class="bi bi-plus-circle-fill me-2"></i>Add Pay
          </a>
          <a href="/payments_weekly.php" class="btn btn-outline-warning text-start">
            <i class="bi bi-calendar-week-fill me-2"></i>Kelola Weekly Pay XCTD
          </a>
        <?php else: ?>
          <a href="/members.php" class="btn btn-outline-primary text-start">
            <i class="bi bi-people-fill me-2"></i>Lihat Daftar Member
          </a>
          <a href="/payments.php" class="btn btn-outline-success text-start">
            <i class="bi bi-list-ul me-2"></i>History Pembayaran
          </a>
          <a href="/payments_weekly.php" class="btn btn-outline-warning text-start">
            <i class="bi bi-calendar-week me-2"></i>Status Weekly XCTD
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Info Sistem -->
  <div class="col-12 col-md-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header fw-semibold">
        <i class="bi bi-info-circle-fill text-info me-2"></i>Info Sistem
      </div>
      <div class="card-body pt-3">
        <table class="table table-sm table-borderless mb-0">
          <tr>
            <td class="text-muted" style="width:45%">Role</td>
            <td>
              <span class="badge <?= is_admin() ? 'bg-danger' : 'bg-secondary' ?>">
                <?= h($_SESSION['role']) ?>
              </span>
            </td>
          </tr>
          <tr>
            <td class="text-muted">Username</td>
            <td><code class="small"><?= h($_SESSION['username']) ?></code></td>
          </tr>
          <tr>
            <td class="text-muted">ISO Week</td>
            <td class="small">Week <?= $week ?> / <?= $year ?></td>
          </tr>
          <tr>
            <td class="text-muted">Kewajiban XCTD</td>
            <td class="fw-bold text-xctd small">IDR. 200.000/minggu</td>
          </tr>
          <tr>
            <td class="text-muted">Split XCTD</td>
            <td><span class="badge bg-xctd">÷ 3 per payout</span></td>
          </tr>
        </table>
        <?php if (!is_admin()): ?>
          <div class="alert alert-secondary border-0 mt-3 mb-0 small py-2">
            <i class="bi bi-lock-fill me-1"></i>Mode baca saja.
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>

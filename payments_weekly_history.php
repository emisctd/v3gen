<?php
require_once 'includes/bootstrap.php';
require_login();

$pdo = get_db();
$history = $pdo->query(
    "SELECT wo.*, m.nama
     FROM weekly_obligations wo
     JOIN members m ON wo.member_id = m.id
     WHERE LOWER(m.team) = 'xctd'
     ORDER BY wo.year DESC, wo.week_number DESC, m.nama"
)->fetchAll();

$grouped = [];
foreach ($history as $row) {
    $key = $row['year'] . '-W' . str_pad($row['week_number'], 2, '0', STR_PAD_LEFT);
    $grouped[$key][] = $row;
}

$pageTitle = 'Weekly History';
include 'includes/header.php';
?>

<div class="page-header mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
  <div>
    <h4 class="fw-bold mb-0">
      <i class="bi bi-clock-history me-2 text-secondary"></i>Weekly History
      <span class="badge bg-xctd ms-1">XCTD</span>
    </h4>
    <small class="text-muted">Riwayat kewajiban mingguan</small>
  </div>
  <a href="/payments_weekly.php" class="btn btn-outline-warning btn-sm">
    <i class="bi bi-calendar-week me-1"></i>Minggu Ini
  </a>
</div>

<?php if ($grouped): ?>
  <?php foreach ($grouped as $weekLabel => $rows):
    $paid_count   = count(array_filter($rows, fn($r) => $r['is_paid']));
    $unpaid_count = count($rows) - $paid_count;
    $total_due    = array_sum(array_column($rows, 'amount_due'));
    $total_paid   = array_sum(array_map(fn($r) => $r['is_paid'] ? $r['amount_due'] : 0, $rows));
  ?>
  <div class="card border-0 shadow-sm mb-3">
    <!-- Week header -->
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="fw-bold"><?= h($weekLabel) ?></span>
        <?php if ($unpaid_count === 0): ?>
          <span class="badge bg-success"><i class="bi bi-check2-all me-1"></i>Lunas</span>
        <?php else: ?>
          <span class="badge bg-danger"><?= $unpaid_count ?> belum bayar</span>
        <?php endif; ?>
      </div>
      <div class="text-muted" style="font-size:.8rem">
        <span class="d-none d-sm-inline">Total: <?= format_idr($total_due) ?> &nbsp;·&nbsp; </span>
        Terbayar: <span class="text-success fw-semibold"><?= format_idr($total_paid) ?></span>
      </div>
    </div>
    <!-- Rows -->
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-sm table-hover table-cards align-middle mb-0">
          <thead>
            <tr>
              <th class="ps-3 ps-md-4">Member</th>
              <th class="d-none d-sm-table-cell">Kewajiban</th>
              <th>Status</th>
              <th class="d-none d-md-table-cell">Waktu Bayar</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
              <td data-label="Member" class="ps-3 ps-md-4 fw-semibold"><?= h($r['nama']) ?></td>
              <td data-label="Kewajiban" class="d-none d-sm-table-cell"><?= format_idr($r['amount_due']) ?></td>
              <td data-label="Status">
                <?php if ($r['is_paid']): ?>
                  <span class="badge bg-success"><i class="bi bi-check2 me-1"></i>Lunas</span>
                <?php else: ?>
                  <span class="badge bg-danger"><i class="bi bi-x me-1"></i>Belum</span>
                <?php endif; ?>
              </td>
              <td data-label="Bayar" class="text-muted small d-none d-md-table-cell">
                <?= $r['paid_at'] ? substr($r['paid_at'], 0, 16) : '—' ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
<?php else: ?>
<div class="empty-state text-center">
  <i class="bi bi-calendar-x display-4 text-muted"></i>
  <p class="text-muted mt-3">Belum ada riwayat weekly.</p>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

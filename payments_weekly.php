<?php
require_once 'includes/bootstrap.php';
require_login();

ensure_weekly_obligations();
[$week, $year] = get_iso_week();
$pdo = get_db();

$stmt = $pdo->prepare(
    "SELECT m.id AS mid, m.nama, m.lokasi,
            wo.id AS oid, wo.amount_due, wo.is_paid, wo.paid_at
     FROM members m
     JOIN weekly_obligations wo ON m.id = wo.member_id
     WHERE LOWER(m.team) = 'xctd'
       AND wo.week_number = ? AND wo.year = ?
     ORDER BY m.nama"
);
$stmt->execute([$week, $year]);
$current_rows = $stmt->fetchAll();

$stmt2 = $pdo->prepare(
    "SELECT m.id, m.nama,
            COUNT(wo.id)       AS unpaid_weeks,
            SUM(wo.amount_due) AS total_debt
     FROM members m
     JOIN weekly_obligations wo ON m.id = wo.member_id
     WHERE LOWER(m.team) = 'xctd'
       AND wo.is_paid = 0
       AND (wo.year < ? OR (wo.year = ? AND wo.week_number <= ?))
     GROUP BY m.id"
);
$stmt2->execute([$year, $year, $week]);
$debt_map = [];
foreach ($stmt2->fetchAll() as $r) $debt_map[$r['id']] = $r;

$total_debt   = array_sum(array_column($debt_map, 'total_debt'));
$total_unpaid = array_sum(array_column($debt_map, 'unpaid_weeks'));

$pageTitle = 'Weekly Pay XCTD';
include 'includes/header.php';
?>

<div class="page-header mb-3 d-flex align-items-start justify-content-between flex-wrap gap-2">
  <div>
    <h4 class="fw-bold mb-0">
      <i class="bi bi-calendar-week-fill me-2 text-warning"></i>Weekly Pay
      <span class="badge bg-xctd ms-1">XCTD</span>
    </h4>
    <small class="text-muted">Week <?= $week ?> / <?= $year ?> &nbsp;·&nbsp; <?= date('d M Y') ?></small>
  </div>
  <a href="/payments_weekly_history.php" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-clock-history me-1"></i>History
  </a>
</div>

<!-- Banner -->
<?php if ($total_debt > 0): ?>
<div class="alert alert-danger border-0 shadow-sm d-flex align-items-start gap-3 mb-3 mb-md-4">
  <i class="bi bi-exclamation-triangle-fill fs-4 flex-shrink-0 mt-1"></i>
  <div>
    <strong><?= $total_unpaid ?> minggu belum dibayar</strong><br>
    Total tunggakan: <strong><?= format_idr($total_debt) ?></strong>
  </div>
</div>
<?php else: ?>
<div class="alert alert-success border-0 shadow-sm d-flex align-items-center gap-2 mb-3 mb-md-4">
  <i class="bi bi-check-circle-fill fs-5"></i>
  <strong>Semua member XCTD sudah lunas!</strong>
</div>
<?php endif; ?>

<!-- Table -->
<?php if ($current_rows): ?>
<div class="card border-0 shadow-sm mb-3">
  <div class="card-header fw-semibold">
    <i class="bi bi-calendar-check me-2"></i>Status Minggu Ini — Week <?= $week ?>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover table-cards align-middle mb-0">
        <thead>
          <tr>
            <th class="ps-3 ps-md-4">Member</th>
            <th class="d-none d-sm-table-cell">Kewajiban</th>
            <th>Status</th>
            <th>Tunggakan</th>
            <?php if (is_admin()): ?>
              <th class="text-end pe-3 pe-md-4">Aksi</th>
            <?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($current_rows as $row):
            $debt  = $debt_map[$row['mid']] ?? null;
            $weeks = $debt ? (int)$debt['unpaid_weeks'] : 0;
            $total = $debt ? (int)$debt['total_debt']   : 0;
          ?>
          <tr class="<?= !$row['is_paid'] ? 'table-danger-subtle' : '' ?>">
            <td data-label="Member" class="ps-3 ps-md-4">
              <div class="fw-semibold"><?= h($row['nama']) ?></div>
              <div class="text-muted small"><i class="bi bi-geo-alt me-1"></i><?= h($row['lokasi']) ?></div>
            </td>
            <td data-label="Kewajiban" class="d-none d-sm-table-cell">
              <?= format_idr($row['amount_due']) ?>
            </td>
            <td data-label="Status">
              <?php if ($row['is_paid']): ?>
                <span class="badge bg-success"><i class="bi bi-check2 me-1"></i>Lunas</span>
                <?php if ($row['paid_at']): ?>
                  <div class="text-muted small mt-1 d-none d-md-block"><?= substr($row['paid_at'],0,10) ?></div>
                <?php endif; ?>
              <?php else: ?>
                <span class="badge bg-danger"><i class="bi bi-x me-1"></i>Belum</span>
              <?php endif; ?>
            </td>
            <td data-label="Tunggakan">
              <?php if ($weeks > 0): ?>
                <span class="text-danger fw-bold small"><?= format_idr($total) ?></span>
                <div class="text-muted" style="font-size:.72rem"><?= $weeks ?>× minggu</div>
              <?php else: ?>
                <span class="text-success small"><i class="bi bi-check-circle me-1"></i>Lunas</span>
              <?php endif; ?>
            </td>
            <?php if (is_admin()): ?>
            <td class="pe-3 pe-md-4 td-actions">
              <div class="d-flex flex-wrap gap-1 justify-content-end">
                <?php if (!$row['is_paid']): ?>
                <form method="POST" action="/payments_weekly_pay.php">
                  <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
                  <input type="hidden" name="oid" value="<?= $row['oid'] ?>">
                  <button type="submit" class="btn btn-sm btn-success">
                    <i class="bi bi-check-lg me-1"></i><span class="d-none d-sm-inline">Bayar </span>Minggu Ini
                  </button>
                </form>
                <?php endif; ?>
                <?php if ($weeks > 0): ?>
                <form method="POST" action="/payments_weekly_pay_all.php">
                  <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
                  <input type="hidden" name="mid" value="<?= $row['mid'] ?>">
                  <button type="submit" class="btn btn-sm btn-warning text-dark">
                    <i class="bi bi-check-all me-1"></i><span class="d-none d-sm-inline">Lunasi </span>Semua
                  </button>
                </form>
                <?php endif; ?>
              </div>
            </td>
            <?php endif; ?>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php else: ?>
<div class="empty-state text-center">
  <i class="bi bi-people display-4 text-muted"></i>
  <p class="text-muted mt-3">Belum ada member tim XCTD.</p>
  <?php if (is_admin()): ?>
    <a href="/members_create.php" class="btn btn-primary btn-sm mt-1">Tambah Member XCTD</a>
  <?php endif; ?>
</div>
<?php endif; ?>

<!-- Info -->
<div class="card border-0 shadow-sm weekly-info-box">
  <div class="card-body py-3">
    <h6 class="fw-semibold mb-2 small"><i class="bi bi-info-circle-fill text-info me-2"></i>Aturan Weekly Pay XCTD</h6>
    <ul class="small text-muted mb-0 ps-3">
      <li>Wajib <strong>IDR. 200.000/minggu</strong> per member XCTD.</li>
      <li>Tidak dibayar → tunggakan <strong>bertambah</strong> minggu berikutnya.</li>
      <li><em>Bayar Minggu Ini</em> = lunas minggu berjalan saja.</li>
      <li><em>Lunasi Semua</em> = lunas seluruh tunggakan sekaligus.</li>
    </ul>
  </div>
</div>

<?php include 'includes/footer.php'; ?>

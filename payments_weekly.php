<?php
require_once 'includes/bootstrap.php';
require_login();

ensure_weekly_obligations();
[$week, $year] = get_iso_week();
$pdo = get_db();

// Current week rows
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

// Total debt per member (all unpaid up to current week)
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
foreach ($stmt2->fetchAll() as $r) {
    $debt_map[$r['id']] = $r;
}

$pageTitle = 'Weekly Pay XCTD';
include 'includes/header.php';
?>

<div class="page-header mb-4 d-flex align-items-start justify-content-between flex-wrap gap-2">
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

<!-- Summary banner -->
<?php
$total_unpaid  = array_sum(array_column($debt_map, 'unpaid_weeks'));
$total_debt    = array_sum(array_column($debt_map, 'total_debt'));
?>
<?php if ($total_debt > 0): ?>
<div class="alert alert-danger border-0 shadow-sm d-flex align-items-center gap-3 mb-4">
  <i class="bi bi-exclamation-triangle-fill fs-3 flex-shrink-0"></i>
  <div>
    <strong><?= $total_unpaid ?> minggu belum dibayar</strong> dari seluruh member XCTD<br>
    <span class="fs-6">Total tunggakan: <strong><?= format_idr($total_debt) ?></strong></span>
  </div>
</div>
<?php else: ?>
<div class="alert alert-success border-0 shadow-sm d-flex align-items-center gap-2 mb-4">
  <i class="bi bi-check-circle-fill fs-5"></i>
  <strong>Semua member XCTD sudah lunas hingga minggu ini!</strong>
</div>
<?php endif; ?>

<!-- Weekly table -->
<?php if ($current_rows): ?>
<div class="card border-0 shadow-sm">
  <div class="card-header border-0 bg-transparent fw-semibold py-3">
    <i class="bi bi-calendar-check me-2"></i>Status Minggu Ini (Week <?= $week ?>)
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th class="ps-4">Member</th>
            <th>Lokasi</th>
            <th>Kewajiban</th>
            <th>Status</th>
            <th>Total Tunggakan</th>
            <?php if (is_admin()): ?>
              <th class="text-end pe-4">Aksi</th>
            <?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($current_rows as $row):
            $debt  = $debt_map[$row['mid']] ?? null;
            $weeks = $debt ? $debt['unpaid_weeks'] : 0;
            $total = $debt ? $debt['total_debt']   : 0;
          ?>
          <tr class="<?= !$row['is_paid'] ? 'table-danger-subtle' : '' ?>">
            <td class="ps-4 fw-semibold"><?= h($row['nama']) ?></td>
            <td class="text-muted small"><i class="bi bi-geo-alt me-1"></i><?= h($row['lokasi']) ?></td>
            <td><?= format_idr($row['amount_due']) ?></td>
            <td>
              <?php if ($row['is_paid']): ?>
                <span class="badge bg-success">
                  <i class="bi bi-check2 me-1"></i>Lunas
                </span>
                <div class="small text-muted mt-1"><?= substr($row['paid_at'] ?? '', 0, 16) ?></div>
              <?php else: ?>
                <span class="badge bg-danger">
                  <i class="bi bi-x me-1"></i>Belum Bayar
                </span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($weeks > 0): ?>
                <span class="text-danger fw-bold"><?= format_idr($total) ?></span>
                <div class="small text-muted"><?= $weeks ?> minggu tertunggak</div>
              <?php else: ?>
                <span class="text-success small"><i class="bi bi-check-circle me-1"></i>Lunas semua</span>
              <?php endif; ?>
            </td>
            <?php if (is_admin()): ?>
            <td class="text-end pe-4">
              <div class="d-flex gap-1 justify-content-end flex-wrap">
                <?php if (!$row['is_paid']): ?>
                <form method="POST" action="/payments_weekly_pay.php">
                  <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
                  <input type="hidden" name="oid" value="<?= $row['oid'] ?>">
                  <button type="submit" class="btn btn-sm btn-success">
                    <i class="bi bi-check-lg me-1"></i>Bayar Minggu Ini
                  </button>
                </form>
                <?php endif; ?>
                <?php if ($weeks > 1 || (!$row['is_paid'] && $weeks >= 1)): ?>
                <form method="POST" action="/payments_weekly_pay_all.php">
                  <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
                  <input type="hidden" name="mid" value="<?= $row['mid'] ?>">
                  <button type="submit" class="btn btn-sm btn-warning text-dark"
                          title="Lunasi semua tunggakan (<?= format_idr($total) ?>)">
                    <i class="bi bi-check-all me-1"></i>Lunasi Semua
                    <?php if ($total > 0): ?>
                      <span class="badge bg-dark ms-1 small"><?= format_idr($total) ?></span>
                    <?php endif; ?>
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
<div class="empty-state text-center py-5">
  <i class="bi bi-people display-4 text-muted"></i>
  <p class="text-muted mt-3">Belum ada member tim XCTD terdaftar.</p>
  <?php if (is_admin()): ?>
    <a href="/members_create.php" class="btn btn-primary mt-1">Tambah Member XCTD</a>
  <?php endif; ?>
</div>
<?php endif; ?>

<!-- Info box -->
<div class="card border-0 shadow-sm mt-4">
  <div class="card-body">
    <h6 class="fw-semibold mb-2"><i class="bi bi-info-circle-fill text-info me-2"></i>Aturan Weekly Pay XCTD</h6>
    <ul class="small text-muted mb-0">
      <li>Setiap member tim XCTD wajib membayar <strong>IDR. 200.000 per minggu</strong>.</li>
      <li>Jika tidak dibayar, tunggakan <strong>terus bertambah</strong> ke minggu berikutnya.</li>
      <li>Klik <em>Bayar Minggu Ini</em> untuk mencatat lunas minggu berjalan saja.</li>
      <li>Klik <em>Lunasi Semua</em> untuk melunasi seluruh tunggakan sekaligus.</li>
    </ul>
  </div>
</div>

<?php include 'includes/footer.php'; ?>

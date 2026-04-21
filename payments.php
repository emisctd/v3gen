<?php
require_once 'includes/bootstrap.php';
require_login();

$pdo = get_db();
$payments = $pdo->query(
    "SELECT p.*, m.nama, m.team
     FROM payments p JOIN members m ON p.member_id = m.id
     ORDER BY p.created_at DESC"
)->fetchAll();

$pageTitle = 'History Pembayaran';
include 'includes/header.php';
?>

<div class="page-header mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
  <div>
    <h4 class="fw-bold mb-0"><i class="bi bi-list-ul me-2 text-success"></i>History Pembayaran</h4>
    <small class="text-muted"><?= count($payments) ?> transaksi</small>
  </div>
  <?php if (is_admin()): ?>
    <a href="/payments_add.php" class="btn btn-success btn-sm">
      <i class="bi bi-plus-circle-fill me-1"></i>Add Pay
    </a>
  <?php endif; ?>
</div>

<?php if ($payments): ?>
<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover table-cards align-middle mb-0">
        <thead>
          <tr>
            <th class="ps-3 ps-md-4">Member</th>
            <th>Tim</th>
            <th>Jumlah Asli</th>
            <th>Hasil Split</th>
            <th class="d-none d-lg-table-cell">Catatan</th>
            <th class="d-none d-md-table-cell">Tanggal</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
          <tr>
            <td data-label="Member" class="ps-3 ps-md-4 fw-semibold"><?= h($p['nama']) ?></td>
            <td data-label="Tim">
              <?php if (strtolower($p['team']) === 'xctd'): ?>
                <span class="badge bg-xctd"><i class="bi bi-star-fill me-1"></i>XCTD</span>
              <?php else: ?>
                <span class="badge bg-secondary"><?= h($p['team']) ?></span>
              <?php endif; ?>
            </td>
            <td data-label="Jumlah Asli"><?= format_idr($p['original_amount']) ?></td>
            <td data-label="Hasil Split">
              <?php if ($p['is_xctd'] && $p['split_amount'] !== null): ?>
                <span class="fw-bold text-xctd"><?= format_idr($p['split_amount']) ?></span>
                <span class="text-muted small ms-1">÷3</span>
              <?php else: ?>
                <span class="text-muted small">—</span>
              <?php endif; ?>
            </td>
            <td data-label="Catatan" class="text-muted small d-none d-lg-table-cell">
              <?= h($p['notes'] ?: '—') ?>
            </td>
            <td data-label="Tanggal" class="text-muted small d-none d-md-table-cell">
              <?= substr($p['created_at'], 0, 16) ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php else: ?>
<div class="empty-state text-center">
  <i class="bi bi-cash-stack display-4 text-muted"></i>
  <p class="text-muted mt-3 mb-2">Belum ada data pembayaran.</p>
  <?php if (is_admin()): ?>
    <a href="/payments_add.php" class="btn btn-success btn-sm mt-1">
      <i class="bi bi-plus-circle-fill me-1"></i>Tambah Pembayaran
    </a>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

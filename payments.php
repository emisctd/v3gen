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

<div class="page-header mb-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
  <div>
    <h4 class="fw-bold mb-0"><i class="bi bi-list-ul me-2 text-success"></i>History Pembayaran</h4>
    <small class="text-muted"><?= count($payments) ?> transaksi</small>
  </div>
  <?php if (is_admin()): ?>
    <a href="/payments_add.php" class="btn btn-success">
      <i class="bi bi-plus-circle-fill me-2"></i>Add Pay
    </a>
  <?php endif; ?>
</div>

<?php if ($payments): ?>
<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th class="ps-4 text-muted fw-normal">#</th>
            <th>Member</th>
            <th>Tim</th>
            <th>Jumlah Asli</th>
            <th>Hasil Split</th>
            <th>Catatan</th>
            <th>Tanggal</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
          <tr>
            <td class="ps-4 text-muted small"><?= $p['id'] ?></td>
            <td class="fw-semibold"><?= h($p['nama']) ?></td>
            <td>
              <?php if (strtolower($p['team']) === 'xctd'): ?>
                <span class="badge bg-xctd"><i class="bi bi-star-fill me-1"></i>XCTD</span>
              <?php else: ?>
                <span class="badge bg-secondary"><?= h($p['team']) ?></span>
              <?php endif; ?>
            </td>
            <td><?= format_idr($p['original_amount']) ?></td>
            <td>
              <?php if ($p['is_xctd'] && $p['split_amount'] !== null): ?>
                <span class="fw-bold text-warning"><?= format_idr($p['split_amount']) ?></span>
                <small class="text-muted ms-1">÷3</small>
              <?php else: ?>
                <span class="text-muted small">—</span>
              <?php endif; ?>
            </td>
            <td class="text-muted small"><?= h($p['notes'] ?: '—') ?></td>
            <td class="text-muted small"><?= substr($p['created_at'], 0, 16) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php else: ?>
<div class="empty-state text-center py-5">
  <i class="bi bi-cash-stack display-4 text-muted"></i>
  <p class="text-muted mt-3 mb-2">Belum ada data pembayaran.</p>
  <?php if (is_admin()): ?>
    <a href="/payments_add.php" class="btn btn-success mt-1">
      <i class="bi bi-plus-circle-fill me-2"></i>Tambah Pembayaran
    </a>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

<?php
require_once 'includes/bootstrap.php';
require_login();

$pdo = get_db();
$members = $pdo->query("SELECT * FROM members ORDER BY team, nama")->fetchAll();

$pageTitle = 'Members';
include 'includes/header.php';
?>

<div class="page-header mb-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
  <div>
    <h4 class="fw-bold mb-0"><i class="bi bi-people-fill me-2 text-primary"></i>Daftar Members</h4>
    <small class="text-muted"><?= count($members) ?> member terdaftar</small>
  </div>
  <?php if (is_admin()): ?>
    <a href="/members_create.php" class="btn btn-primary">
      <i class="bi bi-person-plus-fill me-2"></i>Tambah Member
    </a>
  <?php endif; ?>
</div>

<?php if ($members): ?>
<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th class="ps-4 text-muted fw-normal">#</th>
            <th>Nama</th>
            <th>Lokasi</th>
            <th>Tim</th>
            <th>Bergabung</th>
            <?php if (is_admin()): ?>
              <th class="text-end pe-4">Aksi</th>
            <?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($members as $m): ?>
          <tr>
            <td class="ps-4 text-muted small"><?= $m['id'] ?></td>
            <td class="fw-semibold"><?= h($m['nama']) ?></td>
            <td><i class="bi bi-geo-alt text-muted me-1"></i><?= h($m['lokasi']) ?></td>
            <td>
              <?php if (strtolower($m['team']) === 'xctd'): ?>
                <span class="badge bg-xctd"><i class="bi bi-star-fill me-1"></i>XCTD</span>
              <?php else: ?>
                <span class="badge bg-secondary"><?= h($m['team']) ?></span>
              <?php endif; ?>
            </td>
            <td class="text-muted small"><?= substr($m['created_at'], 0, 10) ?></td>
            <?php if (is_admin()): ?>
            <td class="text-end pe-4">
              <div class="btn-group btn-group-sm">
                <a href="/members_edit.php?id=<?= $m['id'] ?>" class="btn btn-outline-primary">
                  <i class="bi bi-pencil-fill"></i>
                </a>
                <button type="button" class="btn btn-outline-danger"
                        data-bs-toggle="modal" data-bs-target="#del<?= $m['id'] ?>">
                  <i class="bi bi-trash-fill"></i>
                </button>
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

<?php if (is_admin()): foreach ($members as $m): ?>
<div class="modal fade" id="del<?= $m['id'] ?>" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content border-0 shadow">
      <div class="modal-header border-0">
        <h6 class="modal-title text-danger"><i class="bi bi-trash-fill me-2"></i>Hapus Member</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body small">
        Yakin hapus <strong><?= h($m['nama']) ?></strong>?
        Semua data pembayaran terkait juga akan dihapus.
      </div>
      <div class="modal-footer border-0 pt-0">
        <button class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
        <form method="POST" action="/members_delete.php">
          <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="id" value="<?= $m['id'] ?>">
          <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php endforeach; endif; ?>

<?php else: ?>
<div class="empty-state text-center py-5">
  <i class="bi bi-people display-4 text-muted"></i>
  <p class="text-muted mt-3 mb-2">Belum ada member terdaftar.</p>
  <?php if (is_admin()): ?>
    <a href="/members_create.php" class="btn btn-primary mt-1">
      <i class="bi bi-person-plus-fill me-2"></i>Tambah Member Pertama
    </a>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

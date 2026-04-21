<?php
require_once 'includes/bootstrap.php';
require_admin();

$pdo     = get_db();
$members = $pdo->query("SELECT * FROM members ORDER BY team, nama")->fetchAll();
$result  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $member_id = (int)($_POST['member_id'] ?? 0);
    $raw       = preg_replace('/[^0-9]/', '', $_POST['amount'] ?? '');
    $amount    = (int)$raw;
    $notes     = trim($_POST['notes'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM members WHERE id=?");
    $stmt->execute([$member_id]);
    $member = $stmt->fetch();

    if (!$member || $amount <= 0) {
        flash('danger', 'Member atau jumlah tidak valid.');
    } else {
        $is_xctd     = strtolower($member['team']) === 'xctd';
        $split_amount = $is_xctd ? intdiv($amount, 3) : null;

        $ins = $pdo->prepare(
            "INSERT INTO payments (member_id, original_amount, split_amount, is_xctd, notes)
             VALUES (?,?,?,?,?)"
        );
        $ins->execute([$member_id, $amount, $split_amount, $is_xctd ? 1 : 0, $notes]);

        $result = [
            'nama'            => $member['nama'],
            'team'            => $member['team'],
            'is_xctd'         => $is_xctd,
            'original_amount' => $amount,
            'split_amount'    => $split_amount,
            'notes'           => $notes,
        ];
        flash('success', 'Pembayaran berhasil dicatat.');
    }
}

// Build members JSON for JS preview
$membersJson = json_encode(array_map(fn($m) => [
    'id'   => $m['id'],
    'team' => strtolower($m['team']),
], $members));

$pageTitle = 'Add Pay';
include 'includes/header.php';
?>

<div class="page-header mb-4">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-1">
      <li class="breadcrumb-item"><a href="/payments.php">Payments</a></li>
      <li class="breadcrumb-item active">Add Pay</li>
    </ol>
  </nav>
  <h4 class="fw-bold mb-0"><i class="bi bi-plus-circle-fill me-2 text-success"></i>Add Pay</h4>
</div>

<!-- Result card (shown after submit) -->
<?php if ($result): ?>
<div class="card border-0 shadow-sm mb-4 result-card <?= $result['is_xctd'] ? 'result-xctd' : '' ?>">
  <div class="card-body">
    <div class="d-flex align-items-center gap-3 mb-3">
      <div class="result-icon">
        <i class="bi bi-check-circle-fill text-success fs-2"></i>
      </div>
      <div>
        <h5 class="mb-0 fw-bold"><?= h($result['nama']) ?></h5>
        <?php if (strtolower($result['team']) === 'xctd'): ?>
          <span class="badge bg-xctd"><i class="bi bi-star-fill me-1"></i>XCTD</span>
        <?php else: ?>
          <span class="badge bg-secondary"><?= h($result['team']) ?></span>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($result['is_xctd']): ?>
    <div class="xctd-split-display p-3 rounded-3 mb-3">
      <div class="row align-items-center text-center g-3">
        <div class="col">
          <div class="small text-muted mb-1">Jumlah Input</div>
          <div class="fs-5 fw-bold"><?= format_idr($result['original_amount']) ?></div>
        </div>
        <div class="col-auto">
          <div class="split-arrow">
            <i class="bi bi-arrow-right"></i>
            <div class="small text-muted">÷ 3</div>
          </div>
        </div>
        <div class="col">
          <div class="small text-muted mb-1">Hasil per Orang</div>
          <div class="fs-4 fw-bold text-warning"><?= format_idr($result['split_amount']) ?></div>
        </div>
      </div>
    </div>
    <div class="small text-muted">
      <i class="bi bi-info-circle me-1"></i>
      Tim XCTD: payout otomatis dibagi 3.
      <?= format_idr($result['original_amount']) ?> ÷ 3 = <strong><?= format_idr($result['split_amount']) ?></strong>
    </div>
    <?php else: ?>
    <div class="d-flex gap-3">
      <div>
        <div class="small text-muted">Jumlah Dibayar</div>
        <div class="fs-5 fw-bold"><?= format_idr($result['original_amount']) ?></div>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($result['notes']): ?>
    <div class="mt-2 small text-muted"><i class="bi bi-chat-left-text me-1"></i><?= h($result['notes']) ?></div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<!-- Form -->
<div class="row justify-content-center">
  <div class="col-md-7 col-lg-5">
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4">
        <form method="POST" action="/payments_add.php" id="payForm">
          <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">

          <div class="mb-3">
            <label class="form-label fw-semibold">Member <span class="text-danger">*</span></label>
            <select name="member_id" id="memberSelect" class="form-select" required>
              <option value="">— Pilih member —</option>
              <?php foreach ($members as $m): ?>
                <option value="<?= $m['id'] ?>"
                        data-team="<?= h(strtolower($m['team'])) ?>"
                        <?= (isset($_POST['member_id']) && $_POST['member_id'] == $m['id']) ? 'selected' : '' ?>>
                  <?= h($m['nama']) ?>
                  (<?= strtolower($m['team']) === 'xctd' ? '★ XCTD' : h($m['team']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Jumlah (IDR) <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text bg-transparent">IDR.</span>
              <input type="text" name="amount" id="amountInput" class="form-control"
                     placeholder="0" inputmode="numeric"
                     value="<?= isset($_POST['amount']) ? h($_POST['amount']) : '' ?>" required>
            </div>
          </div>

          <!-- Live preview for XCTD -->
          <div id="xctdPreview" class="mb-3 d-none">
            <div class="xctd-preview-box p-3 rounded-3 text-center">
              <div class="small text-muted mb-2"><i class="bi bi-star-fill me-1"></i>XCTD — Preview Split</div>
              <div class="d-flex align-items-center justify-content-center gap-3">
                <div>
                  <div class="small text-muted">Input</div>
                  <div class="fw-bold" id="prevOriginal">IDR. 0</div>
                </div>
                <div class="text-muted"><i class="bi bi-arrow-right"></i> ÷3 <i class="bi bi-arrow-right"></i></div>
                <div>
                  <div class="small text-muted">Per Orang</div>
                  <div class="fw-bold text-warning fs-5" id="prevSplit">IDR. 0</div>
                </div>
              </div>
            </div>
          </div>

          <div class="mb-4">
            <label class="form-label fw-semibold">Catatan</label>
            <input type="text" name="notes" class="form-control"
                   placeholder="Opsional" value="<?= isset($_POST['notes']) ? h($_POST['notes']) : '' ?>">
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success flex-fill fw-semibold">
              <i class="bi bi-check-lg me-2"></i>Simpan Pembayaran
            </button>
            <a href="/payments.php" class="btn btn-outline-secondary flex-fill">Batal</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php
$extraScripts = <<<'JS'
<script>
const memberSel  = document.getElementById('memberSelect');
const amountInp  = document.getElementById('amountInput');
const preview    = document.getElementById('xctdPreview');
const prevOrig   = document.getElementById('prevOriginal');
const prevSplit  = document.getElementById('prevSplit');

function fmtIdr(n) {
  return 'IDR. ' + n.toLocaleString('id-ID');
}

function updatePreview() {
  const opt    = memberSel.options[memberSel.selectedIndex];
  const isXctd = opt && opt.dataset.team === 'xctd';
  const raw    = amountInp.value.replace(/[^0-9]/g, '');
  const amount = parseInt(raw) || 0;

  if (isXctd && amount > 0) {
    preview.classList.remove('d-none');
    prevOrig.textContent  = fmtIdr(amount);
    prevSplit.textContent = fmtIdr(Math.floor(amount / 3));
  } else {
    preview.classList.add('d-none');
  }

  // format input
  if (raw) {
    amountInp.value = parseInt(raw).toLocaleString('id-ID');
  }
}

memberSel.addEventListener('change', updatePreview);
amountInp.addEventListener('input', updatePreview);

// strip formatting before submit
document.getElementById('payForm').addEventListener('submit', function () {
  amountInp.value = amountInp.value.replace(/[^0-9]/g, '');
});
</script>
JS;
include 'includes/footer.php';
?>

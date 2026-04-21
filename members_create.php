<?php
require_once 'includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nama   = trim($_POST['nama']   ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');
    $team   = trim($_POST['team']   ?? '');

    if (!$nama || !$lokasi || !$team) {
        save_old(['nama', 'lokasi', 'team']);
        flash('warning', 'Semua field wajib diisi.');
    } else {
        $pdo = get_db();
        $stmt = $pdo->prepare("INSERT INTO members (nama, lokasi, team) VALUES (?,?,?)");
        $stmt->execute([$nama, $lokasi, $team]);
        // seed weekly obligations if xctd
        if (strtolower($team) === 'xctd') ensure_weekly_obligations();
        clear_old();
        flash('success', "Member \"$nama\" berhasil ditambahkan.");
        redirect('/members.php');
    }
}

$pageTitle = 'Tambah Member';
include 'includes/header.php';
?>

<div class="page-header mb-4">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-1">
      <li class="breadcrumb-item"><a href="/members.php">Members</a></li>
      <li class="breadcrumb-item active">Tambah</li>
    </ol>
  </nav>
  <h4 class="fw-bold mb-0">
    <i class="bi bi-person-plus-fill me-2 text-primary"></i>Tambah Member Baru
  </h4>
</div>

<div class="row justify-content-center">
  <div class="col-md-7 col-lg-5">
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4">
        <form method="POST" action="/members_create.php">
          <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">

          <div class="mb-3">
            <label class="form-label fw-semibold">Nama <span class="text-danger">*</span></label>
            <input type="text" name="nama" class="form-control"
                   value="<?= old('nama') ?>" placeholder="Nama lengkap" required autofocus>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Lokasi <span class="text-danger">*</span></label>
            <input type="text" name="lokasi" class="form-control"
                   value="<?= old('lokasi') ?>" placeholder="Kota / daerah" required>
          </div>
          <div class="mb-4">
            <label class="form-label fw-semibold">Tim <span class="text-danger">*</span></label>
            <input type="text" name="team" id="teamInput" class="form-control"
                   value="<?= old('team') ?>"
                   placeholder="Nama tim (contoh: xctd, ops, dev)" required
                   list="teamList">
            <datalist id="teamList">
              <option value="xctd"><option value="ops"><option value="dev"><option value="marketing">
            </datalist>
            <div id="xctdNote" class="mt-2 d-none">
              <div class="alert alert-warning border-0 py-2 mb-0 small">
                <i class="bi bi-star-fill me-1"></i>
                Tim <strong>XCTD</strong>: kewajiban <strong>IDR. 200.000/minggu</strong> &
                setiap payout otomatis dibagi <strong>÷ 3</strong>.
              </div>
            </div>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-fill">
              <i class="bi bi-check-lg me-2"></i>Simpan
            </button>
            <a href="/members.php" class="btn btn-outline-secondary flex-fill">Batal</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php
$extraScripts = <<<JS
<script>
  const ti = document.getElementById('teamInput');
  const xn = document.getElementById('xctdNote');
  function chk() { xn.classList.toggle('d-none', ti.value.trim().toLowerCase() !== 'xctd'); }
  ti.addEventListener('input', chk);
  chk();
</script>
JS;
include 'includes/footer.php';
?>

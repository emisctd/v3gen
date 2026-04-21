<?php
require_once 'includes/bootstrap.php';
require_admin();

$id  = (int)($_GET['id'] ?? 0);
$pdo = get_db();
$stmt = $pdo->prepare("SELECT * FROM members WHERE id=?");
$stmt->execute([$id]);
$member = $stmt->fetch();

if (!$member) {
    flash('danger', 'Member tidak ditemukan.');
    redirect('/members.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nama   = trim($_POST['nama']   ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');
    $team   = trim($_POST['team']   ?? '');

    if (!$nama || !$lokasi || !$team) {
        save_old(['nama', 'lokasi', 'team']);
        flash('warning', 'Semua field wajib diisi.');
    } else {
        $upd = $pdo->prepare("UPDATE members SET nama=?, lokasi=?, team=? WHERE id=?");
        $upd->execute([$nama, $lokasi, $team, $id]);
        if (strtolower($team) === 'xctd') ensure_weekly_obligations();
        clear_old();
        flash('success', "Member \"$nama\" berhasil diupdate.");
        redirect('/members.php');
    }
}

$pageTitle = 'Edit Member';
include 'includes/header.php';
?>

<div class="page-header mb-4">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-1">
      <li class="breadcrumb-item"><a href="/members.php">Members</a></li>
      <li class="breadcrumb-item active">Edit</li>
    </ol>
  </nav>
  <h4 class="fw-bold mb-0">
    <i class="bi bi-pencil-fill me-2 text-warning"></i>Edit Member
  </h4>
</div>

<div class="row justify-content-center">
  <div class="col-md-7 col-lg-5">
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4">
        <form method="POST" action="/members_edit.php?id=<?= $id ?>">
          <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">

          <div class="mb-3">
            <label class="form-label fw-semibold">Nama <span class="text-danger">*</span></label>
            <input type="text" name="nama" class="form-control"
                   value="<?= old('nama', $member['nama']) ?>" required autofocus>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Lokasi <span class="text-danger">*</span></label>
            <input type="text" name="lokasi" class="form-control"
                   value="<?= old('lokasi', $member['lokasi']) ?>" required>
          </div>
          <div class="mb-4">
            <label class="form-label fw-semibold">Tim <span class="text-danger">*</span></label>
            <input type="text" name="team" id="teamInput" class="form-control"
                   value="<?= old('team', $member['team']) ?>" required list="teamList">
            <datalist id="teamList">
              <option value="xctd"><option value="ops"><option value="dev"><option value="marketing">
            </datalist>
            <div id="xctdNote" class="mt-2 d-none">
              <div class="alert alert-warning border-0 py-2 mb-0 small">
                <i class="bi bi-star-fill me-1"></i>
                Tim <strong>XCTD</strong>: kewajiban <strong>IDR. 200.000/minggu</strong> &
                setiap payout dibagi <strong>÷ 3</strong>.
              </div>
            </div>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-warning flex-fill text-dark fw-semibold">
              <i class="bi bi-check-lg me-2"></i>Update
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

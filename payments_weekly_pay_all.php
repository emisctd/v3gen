<?php
require_once 'includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/payments_weekly.php');
verify_csrf();

$mid = (int)($_POST['mid'] ?? 0);
[$week, $year] = get_iso_week();
$pdo = get_db();
$pdo->prepare(
    "UPDATE weekly_obligations
     SET is_paid=1, paid_at=CURRENT_TIMESTAMP
     WHERE member_id=? AND is_paid=0
       AND (year < ? OR (year = ? AND week_number <= ?))"
)->execute([$mid, $year, $year, $week]);

flash('success', 'Semua tunggakan berhasil dilunasi.');
redirect('/payments_weekly.php');

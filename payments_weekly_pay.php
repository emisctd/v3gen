<?php
require_once 'includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/payments_weekly.php');
verify_csrf();

$oid = (int)($_POST['oid'] ?? 0);
$pdo = get_db();
$pdo->prepare("UPDATE weekly_obligations SET is_paid=1, paid_at=CURRENT_TIMESTAMP WHERE id=?")
    ->execute([$oid]);

flash('success', 'Pembayaran minggu ini berhasil dicatat.');
redirect('/payments_weekly.php');

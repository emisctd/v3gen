<?php
require_once 'includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/members.php');
verify_csrf();

$id  = (int)($_POST['id'] ?? 0);
$pdo = get_db();
$stmt = $pdo->prepare("SELECT nama FROM members WHERE id=?");
$stmt->execute([$id]);
$row = $stmt->fetch();

if ($row) {
    $pdo->prepare("DELETE FROM members WHERE id=?")->execute([$id]);
    flash('success', "Member \"{$row['nama']}\" berhasil dihapus.");
} else {
    flash('danger', 'Member tidak ditemukan.');
}
redirect('/members.php');

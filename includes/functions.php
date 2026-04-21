<?php
function format_idr(?int $amount): string {
    if ($amount === null) return 'IDR. 0';
    return 'IDR. ' . number_format($amount, 0, ',', '.');
}

function get_iso_week(): array {
    return [(int)date('W'), (int)date('o')]; // ISO week, ISO year
}

function ensure_weekly_obligations(): void {
    $pdo   = get_db();
    $today = new DateTime();

    $stmt = $pdo->query("SELECT id, created_at FROM members WHERE LOWER(team) = 'xctd'");
    foreach ($stmt->fetchAll() as $m) {
        $cur  = new DateTime($m['created_at']);
        $cur->setTime(0, 0, 0);
        $seen = [];
        while ($cur <= $today) {
            $wk  = (int)$cur->format('W');
            $yr  = (int)$cur->format('o'); // ISO year
            $key = "$yr-$wk";
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $ins = $pdo->prepare(
                    "INSERT OR IGNORE INTO weekly_obligations
                     (member_id, week_number, year, amount_due) VALUES (?,?,?,?)"
                );
                $ins->execute([$m['id'], $wk, $yr, WEEKLY_AMOUNT]);
            }
            $cur->modify('+7 days');
        }
    }
}

function h(mixed $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function old(string $key, mixed $default = ''): string {
    return h($_SESSION['old'][$key] ?? $default);
}

function save_old(array $keys): void {
    foreach ($keys as $k) {
        $_SESSION['old'][$k] = $_POST[$k] ?? '';
    }
}

function clear_old(): void {
    unset($_SESSION['old']);
}

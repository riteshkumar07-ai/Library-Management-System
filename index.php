<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';
require_login();

$totalBooks   = (int)$pdo->query("SELECT COALESCE(SUM(total_copies), 0) FROM book")->fetchColumn();
$issuedBooks  = (int)$pdo->query("SELECT COUNT(*) FROM issue WHERE return_date IS NULL")->fetchColumn();
$overdueBooks = (int)$pdo->query("SELECT COUNT(*) FROM v_overdue_books")->fetchColumn();
$unpaidFines  = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fine WHERE paid_status = 'Unpaid'")->fetchColumn();
?>
<h1>Dashboard</h1>
<div class="stats-grid">
    <div class="card stat-box"><h3>Total Book Copies</h3><p><?= $totalBooks ?></p></div>
    <div class="card stat-box"><h3>Currently Issued</h3><p><?= $issuedBooks ?></p></div>
    <div class="card stat-box"><h3>Overdue Books</h3><p><?= $overdueBooks ?></p></div>
    <div class="card stat-box"><h3>Unpaid Fines</h3><p><?= number_format($unpaidFines, 2) ?></p></div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

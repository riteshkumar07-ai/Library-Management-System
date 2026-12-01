<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';
require_login();

$rows = $pdo->query("SELECT * FROM v_overdue_books ORDER BY days_overdue DESC")->fetchAll();
?>
<h1>Overdue Books</h1>
<div class="card">
    <table>
        <thead>
            <tr><th>Issue ID</th><th>Book</th><th>Member</th><th>Phone</th><th>Due Date</th><th>Days Overdue</th><th>Accrued Fine</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= (int)$r['issue_id'] ?></td>
                <td><?= e($r['title']) ?></td>
                <td><?= e($r['member_name']) ?></td>
                <td><?= e($r['phone']) ?></td>
                <td><?= e($r['due_date']) ?></td>
                <td><?= (int)$r['days_overdue'] ?></td>
                <td><?= number_format((float)$r['accrued_fine'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';
require_login();

$rows = $pdo->query("SELECT * FROM v_issued_books ORDER BY due_date ASC")->fetchAll();
?>
<h1>Currently Issued Books</h1>
<div class="card">
    <table>
        <thead>
            <tr><th>Issue ID</th><th>Book</th><th>Member</th><th>Type</th><th>Issued By</th><th>Issue Date</th><th>Due Date</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= (int)$r['issue_id'] ?></td>
                <td><?= e($r['title']) ?></td>
                <td><?= e($r['member_name']) ?></td>
                <td><?= e($r['member_type']) ?></td>
                <td><?= e($r['issued_by']) ?></td>
                <td><?= e($r['issue_date']) ?></td>
                <td><?= e($r['due_date']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

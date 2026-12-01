<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';
require_login();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_fine_id'])) {
    $fineId = (int)$_POST['pay_fine_id'];
    $stmt = $pdo->prepare("UPDATE fine SET paid_status = 'Paid', paid_date = CURDATE() WHERE fine_id = :id AND paid_status = 'Unpaid'");
    $stmt->execute(['id' => $fineId]);
    $msg = "Fine marked as Paid.";
}

$fines = $pdo->query("
    SELECT f.*, m.name AS member_name, b.title
    FROM fine f
    JOIN issue i ON f.issue_id = i.issue_id
    JOIN member m ON i.member_id = m.member_id
    JOIN book b ON i.book_id = b.book_id
    ORDER BY f.fine_id DESC
")->fetchAll();
?>
<h1>Fines</h1>
<?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<div class="card">
    <table>
        <thead>
            <tr><th>Fine ID</th><th>Member</th><th>Book</th><th>Amount</th><th>Status</th><th>Paid Date</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php foreach ($fines as $f): ?>
            <tr>
                <td><?= (int)$f['fine_id'] ?></td>
                <td><?= e($f['member_name']) ?></td>
                <td><?= e($f['title']) ?></td>
                <td><?= number_format((float)$f['amount'], 2) ?></td>
                <td><?= e($f['paid_status']) ?></td>
                <td><?= e($f['paid_date'] ?? '-') ?></td>
                <td>
                    <?php if ($f['paid_status'] === 'Unpaid'): ?>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="pay_fine_id" value="<?= (int)$f['fine_id'] ?>">
                            <button type="submit" class="btn btn-sm">Mark Paid</button>
                        </form>
                    <?php else: ?>
                        Paid
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

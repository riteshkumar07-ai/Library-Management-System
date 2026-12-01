<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';
require_login();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $issueId = (int)($_POST['issue_id'] ?? 0);

    if ($issueId <= 0) {
        $error = "Please select a valid issued record.";
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT issue_id, book_id, due_date, return_date,
                       GREATEST(0, DATEDIFF(CURDATE(), due_date)) AS days_late
                FROM issue
                WHERE issue_id = :issue_id
                FOR UPDATE
            ");
            $stmt->execute(['issue_id' => $issueId]);
            $issue = $stmt->fetch();

            if (!$issue) {
                throw new RuntimeException("Issue record not found.");
            }
            if ($issue['return_date'] !== null) {
                throw new RuntimeException("This book has already been returned.");
            }

            $daysLate = (int)$issue['days_late'];
            $fineAmount = $daysLate * 2.00;

            $ret = $pdo->prepare("UPDATE issue SET return_date = CURDATE() WHERE issue_id = :issue_id");
            $ret->execute(['issue_id' => $issueId]);

            $inc = $pdo->prepare("UPDATE book SET available_copies = available_copies + 1 WHERE book_id = :book_id");
            $inc->execute(['book_id' => $issue['book_id']]);

            if ($daysLate > 0) {
                $fIns = $pdo->prepare("
                    INSERT INTO fine (issue_id, amount, paid_status, paid_date)
                    VALUES (:issue_id, :amount, 'Unpaid', NULL)
                ");
                $fIns->execute([
                    'issue_id' => $issueId,
                    'amount'   => $fineAmount,
                ]);
                $message = "Book returned {$daysLate} day(s) late. Fine created: " . number_format($fineAmount, 2) . ".";
            } else {
                $message = "Book returned on time. No fine generated.";
            }

            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $ex->getMessage();
        }
    }
}

$activeIssues = $pdo->query("
    SELECT i.issue_id, b.title, m.name AS member_name, i.issue_date, i.due_date,
           GREATEST(0, DATEDIFF(CURDATE(), i.due_date)) AS days_late
    FROM issue i
    JOIN book b ON i.book_id = b.book_id
    JOIN member m ON i.member_id = m.member_id
    WHERE i.return_date IS NULL
    ORDER BY i.due_date ASC
")->fetchAll();
?>
<h1>Return Book</h1>
<?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<form method="post" action="return_book.php" class="card">
    <label for="issue_id">Select Active Issued Book</label>
    <select id="issue_id" name="issue_id" required>
        <option value="">-- Select Issued Record --</option>
        <?php foreach ($activeIssues as $row): ?>
            <?php $estFine = (int)$row['days_late'] * 2; ?>
            <option value="<?= (int)$row['issue_id'] ?>">
                #<?= (int)$row['issue_id'] ?> — <?= e($row['title']) ?> (<?= e($row['member_name']) ?>) | Due: <?= e($row['due_date']) ?> | Late: <?= (int)$row['days_late'] ?>d (Est. Fine: <?= $estFine ?>)
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit" class="btn">Process Return</button>
</form>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

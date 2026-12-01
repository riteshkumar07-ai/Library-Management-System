<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';
require_login();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $memberId = (int)($_POST['member_id'] ?? 0);
    $bookId   = (int)($_POST['book_id'] ?? 0);
    $staffId  = (int)$_SESSION['staff_id'];

    if ($memberId <= 0 || $bookId <= 0) {
        $error = "Please select both a valid member and a book.";
    } else {
        try {
            $pdo->beginTransaction();

            $mStmt = $pdo->prepare("SELECT member_id, name, member_type, status FROM member WHERE member_id = :id FOR UPDATE");
            $mStmt->execute(['id' => $memberId]);
            $member = $mStmt->fetch();

            if (!$member) {
                throw new RuntimeException("Member not found.");
            }
            if ($member['status'] !== 'Active') {
                throw new RuntimeException("Cannot issue book: member status is " . $member['status'] . ".");
            }

            $cStmt = $pdo->prepare("SELECT COUNT(*) AS active_count FROM issue WHERE member_id = :id AND return_date IS NULL");
            $cStmt->execute(['id' => $memberId]);
            $activeCount = (int)$cStmt->fetch()['active_count'];
            $maxLimit = ($member['member_type'] === 'Faculty') ? 5 : 3;

            if ($activeCount >= $maxLimit) {
                throw new RuntimeException("Borrow limit reached: {$member['member_type']}s can hold at most {$maxLimit} books.");
            }

            $bStmt = $pdo->prepare("SELECT book_id, title, available_copies FROM book WHERE book_id = :id FOR UPDATE");
            $bStmt->execute(['id' => $bookId]);
            $book = $bStmt->fetch();

            if (!$book) {
                throw new RuntimeException("Book not found.");
            }
            if ((int)$book['available_copies'] <= 0) {
                throw new RuntimeException("Cannot issue book: no copies available.");
            }

            $ins = $pdo->prepare("
                INSERT INTO issue (book_id, member_id, staff_id, issue_date, due_date, return_date)
                VALUES (:book_id, :member_id, :staff_id, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY), NULL)
            ");
            $ins->execute([
                'book_id'   => $bookId,
                'member_id' => $memberId,
                'staff_id'  => $staffId,
            ]);

            $upd = $pdo->prepare("UPDATE book SET available_copies = available_copies - 1 WHERE book_id = :id");
            $upd->execute(['id' => $bookId]);

            $pdo->commit();
            $message = "Book issued successfully! Due date is 14 days from today.";
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $ex->getMessage();
        }
    }
}

$members = $pdo->query("SELECT member_id, name, member_type, status FROM member ORDER BY name")->fetchAll();
$books   = $pdo->query("SELECT book_id, title, author, available_copies FROM book ORDER BY title")->fetchAll();
?>
<h1>Issue Book</h1>
<?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<form method="post" action="issue_book.php" class="card">
    <label for="member_id">Member</label>
    <select id="member_id" name="member_id" required>
        <option value="">-- Select Member --</option>
        <?php foreach ($members as $m): ?>
            <option value="<?= (int)$m['member_id'] ?>">
                <?= e($m['name']) ?> (<?= e($m['member_type']) ?>, <?= e($m['status']) ?>)
            </option>
        <?php endforeach; ?>
    </select>

    <label for="book_id">Book</label>
    <select id="book_id" name="book_id" required>
        <option value="">-- Select Book --</option>
        <?php foreach ($books as $b): ?>
            <option value="<?= (int)$b['book_id'] ?>">
                <?= e($b['title']) ?> — <?= e($b['author']) ?> (Available: <?= (int)$b['available_copies'] ?>)
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit" class="btn">Issue Book</button>
</form>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

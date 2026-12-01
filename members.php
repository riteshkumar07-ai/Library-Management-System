<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';
require_login();

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add_member';

    if ($action === 'add_member') {
        $name   = trim($_POST['name'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $phone  = trim($_POST['phone'] ?? '');
        $type   = $_POST['member_type'] ?? 'Student';
        $status = $_POST['status'] ?? 'Active';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '') {
            $err = "Please enter valid member details.";
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO member (name, email, phone, member_type, join_date, status)
                    VALUES (:name, :email, :phone, :type, CURDATE(), :status)
                ");
                $stmt->execute([
                    'name'   => $name,
                    'email'  => $email,
                    'phone'  => $phone,
                    'type'   => in_array($type, ['Student', 'Faculty'], true) ? $type : 'Student',
                    'status' => in_array($status, ['Active', 'Suspended'], true) ? $status : 'Active',
                ]);
                $msg = "Member added successfully.";
            } catch (PDOException $e) {
                $err = "Could not add member (email may already exist).";
            }
        }
    } elseif ($action === 'toggle_status') {
        $memberId = (int)($_POST['member_id'] ?? 0);
        $newStatus = ($_POST['new_status'] ?? 'Active') === 'Suspended' ? 'Suspended' : 'Active';
        $upd = $pdo->prepare("UPDATE member SET status = :status WHERE member_id = :id");
        $upd->execute(['status' => $newStatus, 'id' => $memberId]);
        $msg = "Member status updated.";
    }
}

$members = $pdo->query("SELECT * FROM member ORDER BY member_id DESC")->fetchAll();
?>
<h1>Members</h1>
<?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>

<form method="post" class="card">
    <h2>Add Member</h2>
    <input type="hidden" name="action" value="add_member">
    <label>Name</label><input type="text" name="name" required>
    <label>Email</label><input type="email" name="email" required>
    <label>Phone</label><input type="text" name="phone" required>
    <label>Member Type</label>
    <select name="member_type">
        <option value="Student">Student</option>
        <option value="Faculty">Faculty</option>
    </select>
    <label>Status</label>
    <select name="status">
        <option value="Active">Active</option>
        <option value="Suspended">Suspended</option>
    </select>
    <button type="submit" class="btn">Add Member</button>
</form>

<div class="card">
    <h2>All Members</h2>
    <table>
        <thead>
            <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Type</th><th>Joined</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php foreach ($members as $m): ?>
            <tr>
                <td><?= (int)$m['member_id'] ?></td>
                <td><?= e($m['name']) ?></td>
                <td><?= e($m['email']) ?></td>
                <td><?= e($m['phone']) ?></td>
                <td><?= e($m['member_type']) ?></td>
                <td><?= e($m['join_date']) ?></td>
                <td><?= e($m['status']) ?></td>
                <td>
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="action" value="toggle_status">
                        <input type="hidden" name="member_id" value="<?= (int)$m['member_id'] ?>">
                        <input type="hidden" name="new_status" value="<?= $m['status'] === 'Active' ? 'Suspended' : 'Active' ?>">
                        <button type="submit" class="btn btn-sm">
                            <?= $m['status'] === 'Active' ? 'Suspend' : 'Activate' ?>
                        </button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

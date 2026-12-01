<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';
require_login();

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_book') {
        $isbn   = trim($_POST['isbn'] ?? '');
        $title  = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $pub    = trim($_POST['publisher'] ?? '');
        $year   = (int)($_POST['pub_year'] ?? 0);
        $catId  = (int)($_POST['category_id'] ?? 0);
        $copies = (int)($_POST['total_copies'] ?? 1);

        if ($isbn === '' || $title === '' || $author === '' || $pub === '' || $catId <= 0 || $copies < 1) {
            $err = "Please fill all required book fields properly.";
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO book (isbn, title, author, publisher, pub_year, category_id, total_copies, available_copies)
                    VALUES (:isbn, :title, :author, :pub, :year, :cat_id, :total, :avail)
                ");
                $stmt->execute([
                    'isbn'   => $isbn,
                    'title'  => $title,
                    'author' => $author,
                    'pub'    => $pub,
                    'year'   => $year,
                    'cat_id' => $catId,
                    'total'  => $copies,
                    'avail'  => $copies,
                ]);
                $msg = "Book added successfully.";
            } catch (PDOException $e) {
                $err = "Could not add book (check if ISBN already exists).";
            }
        }
    } elseif ($action === 'delete_book') {
        $bookId = (int)($_POST['book_id'] ?? 0);
        try {
            $del = $pdo->prepare("DELETE FROM book WHERE book_id = :id");
            $del->execute(['id' => $bookId]);
            $msg = "Book deleted successfully.";
        } catch (PDOException $e) {
            $err = "Cannot delete book because it has existing issue history.";
        }
    }
}

$search = trim($_GET['q'] ?? '');
$catFilter = (int)($_GET['category_id'] ?? 0);

$sql = "
    SELECT b.*, c.category_name
    FROM book b
    JOIN category c ON b.category_id = c.category_id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (b.title LIKE :q1 OR b.author LIKE :q2)";
    $params['q1'] = "%$search%";
    $params['q2'] = "%$search%";
}
if ($catFilter > 0) {
    $sql .= " AND b.category_id = :cat";
    $params['cat'] = $catFilter;
}
$sql .= " ORDER BY b.title";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();
$categories = $pdo->query("SELECT * FROM category ORDER BY category_name")->fetchAll();
?>
<h1>Books</h1>
<?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>

<form method="get" class="card filter-form">
    <input type="text" name="q" placeholder="Search by title or author..." value="<?= e($search) ?>">
    <select name="category_id">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c['category_id'] ?>" <?= $catFilter === (int)$c['category_id'] ? 'selected' : '' ?>>
                <?= e($c['category_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn">Search</button>
</form>

<form method="post" class="card">
    <h2>Add New Book</h2>
    <input type="hidden" name="action" value="add_book">
    <label>ISBN</label><input type="text" name="isbn" required>
    <label>Title</label><input type="text" name="title" required>
    <label>Author</label><input type="text" name="author" required>
    <label>Publisher</label><input type="text" name="publisher" required>
    <label>Publication Year</label><input type="number" name="pub_year" value="2026" required>
    <label>Category</label>
    <select name="category_id" required>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c['category_id'] ?>"><?= e($c['category_name']) ?></option>
        <?php endforeach; ?>
    </select>
    <label>Total Copies</label><input type="number" name="total_copies" min="1" value="1" required>
    <button type="submit" class="btn">Add Book</button>
</form>

<div class="card">
    <h2>Book List (<?= count($books) ?>)</h2>
    <table>
        <thead>
            <tr><th>ISBN</th><th>Title</th><th>Author</th><th>Category</th><th>Year</th><th>Available / Total</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php foreach ($books as $b): ?>
            <tr>
                <td><?= e($b['isbn']) ?></td>
                <td><?= e($b['title']) ?></td>
                <td><?= e($b['author']) ?></td>
                <td><?= e($b['category_name']) ?></td>
                <td><?= (int)$b['pub_year'] ?></td>
                <td><?= (int)$b['available_copies'] ?> / <?= (int)$b['total_copies'] ?></td>
                <td>
                    <form method="post" style="display:inline;" onsubmit="return confirm('Delete this book?');">
                        <input type="hidden" name="action" value="delete_book">
                        <input type="hidden" name="book_id" value="<?= (int)$b['book_id'] ?>">
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

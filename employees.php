<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

// Delete (always POST, never a plain link, so a crawler or a stray click can't delete data).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'delete') {
    verify_csrf();
    $id = (int) post('employee_id');
    // ON DELETE CASCADE removes this employee's salary, attendance and works_on rows too.
    if (db_exec('DELETE FROM employee WHERE employee_id = ?', 'i', [$id])) {
        flash('success', "Employee #$id deleted.");
    }
    redirect('employees.php');
}

// Optional search: ?q=text matches name, address or degree.
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $like = '%' . $q . '%';
    $employees = db_all(
        'SELECT * FROM employee WHERE name LIKE ? OR address LIKE ? OR degree LIKE ? ORDER BY employee_id',
        'sss', [$like, $like, $like]
    );
} else {
    $employees = db_all('SELECT * FROM employee ORDER BY employee_id');
}

$pageTitle = 'Employees';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1>Employees</h1>
    <a href="employee_form.php" class="btn btn-primary">+ Add employee</a>
</div>

<form method="get" class="searchbar">
    <input type="text" name="q" value="<?= h($q) ?>" placeholder="Search by name, city or degree">
    <button class="btn">Search</button>
    <?php if ($q !== ''): ?><a href="employees.php" class="btn btn-ghost">Clear</a><?php endif; ?>
</form>

<section class="card">
    <?php if (!$employees): ?>
        <p class="muted">No employees found.</p>
    <?php else: ?>
    <table class="table">
        <tr><th>ID</th><th>Name</th><th>Address</th><th>Degree</th><th>Joined</th><th class="right">Actions</th></tr>
        <?php foreach ($employees as $e): ?>
        <tr>
            <td><?= $e['employee_id'] ?></td>
            <td><a href="employee_view.php?id=<?= $e['employee_id'] ?>"><?= h($e['name']) ?></a></td>
            <td><?= h($e['address']) ?></td>
            <td><?= h($e['degree']) ?></td>
            <td><?= h($e['joining_date']) ?></td>
            <td class="right actions">
                <a href="employee_view.php?id=<?= $e['employee_id'] ?>" class="btn btn-sm">View</a>
                <a href="employee_form.php?id=<?= $e['employee_id'] ?>" class="btn btn-sm">Edit</a>
                <form method="post" data-confirm="Delete <?= h($e['name']) ?> and all of their records?"
                      onsubmit="return confirm(this.dataset.confirm);">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="employee_id" value="<?= $e['employee_id'] ?>">
                    <button class="btn btn-sm btn-danger">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

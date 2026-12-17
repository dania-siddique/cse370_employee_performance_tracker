<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

// Optional filter: ?employee_id=103 shows only that employee's payments.
$filterId = (int) ($_GET['employee_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (post('action') === 'add') {
        $employeeId = (int) post('employee_id');
        $payDate    = post('pay_date');
        $main       = post('main_salary');
        $bonus      = post('bonus') === '' ? '0' : post('bonus');   // empty bonus = 0

        if ($employeeId <= 0 || !valid_date($payDate) || !is_numeric($main) || !is_numeric($bonus)
            || $main < 0 || $bonus < 0) {
            flash('error', 'Please fill in every field with valid, non-negative amounts.');
        } else {
            db_exec('INSERT INTO salary (employee_id, pay_date, main_salary, bonus) VALUES (?, ?, ?, ?)',
                    'isdd', [$employeeId, $payDate, $main, $bonus]);
            flash('success', 'Payment recorded.');
        }
    }

    if (post('action') === 'delete') {
        db_exec('DELETE FROM salary WHERE salary_id = ?', 'i', [(int) post('salary_id')]);
        flash('success', 'Payment deleted.');
    }
    redirect('salary.php' . ($filterId ? "?employee_id=$filterId" : ''));
}

$employees = db_all('SELECT employee_id, name FROM employee ORDER BY name');

// Build the WHERE part only when filtering, still using a placeholder for the value.
$where  = $filterId ? 'WHERE s.employee_id = ?' : '';
$types  = $filterId ? 'i' : '';
$params = $filterId ? [$filterId] : [];

$payments = db_all(
    "SELECT s.*, e.name, (s.main_salary + s.bonus) AS total
     FROM salary s JOIN employee e ON e.employee_id = s.employee_id
     $where
     ORDER BY s.pay_date DESC, e.name",
    $types, $params
);

// Monthly totals: GROUP BY the year-month part of the date.
$monthly = db_all(
    "SELECT DATE_FORMAT(s.pay_date, '%Y-%m') AS month,
            COUNT(*) AS payments,
            SUM(s.main_salary) AS main_total,
            SUM(s.bonus) AS bonus_total,
            SUM(s.main_salary + s.bonus) AS grand_total
     FROM salary s
     $where
     GROUP BY month
     ORDER BY month DESC",
    $types, $params
);

$pageTitle = 'Salary';
require __DIR__ . '/includes/header.php';
?>
<h1>Salary &amp; payroll</h1>

<div class="grid-2">
    <section class="card">
        <h2>Record a payment</h2>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <label>Employee
                <select name="employee_id" required>
                    <option value="">— choose —</option>
                    <?php foreach ($employees as $e): ?>
                        <option value="<?= $e['employee_id'] ?>" <?= $e['employee_id'] == $filterId ? 'selected' : '' ?>>
                            <?= h($e['name']) ?> (#<?= $e['employee_id'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Pay date <input type="date" name="pay_date" value="<?= date('Y-m-d') ?>" required></label>
            <label>Main salary <input type="number" name="main_salary" min="0" step="0.01" required></label>
            <label>Bonus <input type="number" name="bonus" min="0" step="0.01" value="0"></label>
            <button class="btn btn-primary">Save payment</button>
        </form>
    </section>

    <section class="card">
        <h2>Monthly totals</h2>
        <?php if (!$monthly): ?><p class="muted">No payments yet.</p><?php else: ?>
        <table class="table">
            <tr><th>Month</th><th class="right">Payments</th><th class="right">Bonus</th><th class="right">Total</th></tr>
            <?php foreach ($monthly as $m): ?>
            <tr>
                <td><?= h($m['month']) ?></td>
                <td class="right"><?= $m['payments'] ?></td>
                <td class="right"><?= money($m['bonus_total']) ?></td>
                <td class="right"><strong><?= money($m['grand_total']) ?></strong></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </section>
</div>

<section class="card">
    <div class="page-head">
        <h2>Payments</h2>
        <form method="get" class="searchbar inline">
            <select name="employee_id">
                <option value="0">All employees</option>
                <?php foreach ($employees as $e): ?>
                    <option value="<?= $e['employee_id'] ?>" <?= $e['employee_id'] == $filterId ? 'selected' : '' ?>><?= h($e['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn">Filter</button>
        </form>
    </div>
    <?php if (!$payments): ?><p class="muted">No payments found.</p><?php else: ?>
    <table class="table">
        <tr><th>Date</th><th>Employee</th><th class="right">Main</th><th class="right">Bonus</th><th class="right">Total</th><th class="right">Actions</th></tr>
        <?php foreach ($payments as $p): ?>
        <tr>
            <td><?= h($p['pay_date']) ?></td>
            <td><a href="employee_view.php?id=<?= $p['employee_id'] ?>"><?= h($p['name']) ?></a></td>
            <td class="right"><?= money($p['main_salary']) ?></td>
            <td class="right"><?= money($p['bonus']) ?></td>
            <td class="right"><strong><?= money($p['total']) ?></strong></td>
            <td class="right">
                <form method="post" onsubmit="return confirm('Delete this payment?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="salary_id" value="<?= $p['salary_id'] ?>">
                    <button class="btn btn-sm btn-danger">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

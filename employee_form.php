<?php
/*
 * One page for both "add" and "edit":
 *   employee_form.php        -> add a new employee
 *   employee_form.php?id=103 -> edit employee 103
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$isEdit = $id > 0;

$employee = ['name' => '', 'address' => '', 'degree' => '', 'joining_date' => date('Y-m-d'), 'bank_account' => ''];
if ($isEdit) {
    $employee = db_one('SELECT * FROM employee WHERE employee_id = ?', 'i', [$id]);
    if (!$employee) {
        flash('error', "Employee #$id not found.");
        redirect('employees.php');
    }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    // Keep what the user typed so the form can be re-shown if there are errors.
    foreach (['name', 'address', 'degree', 'joining_date', 'bank_account'] as $field) {
        $employee[$field] = post($field);
    }

    // Server-side validation (the browser's "required" can be bypassed).
    if ($employee['name'] === '' || mb_strlen($employee['name']) > 50)       $errors[] = 'Name is required (max 50 characters).';
    if ($employee['address'] === '' || mb_strlen($employee['address']) > 100) $errors[] = 'Address is required (max 100 characters).';
    if ($employee['degree'] === '' || mb_strlen($employee['degree']) > 30)    $errors[] = 'Degree is required (max 30 characters).';
    if (!valid_date($employee['joining_date']))                                $errors[] = 'Joining date must be a valid date.';
    if (!preg_match('/^[0-9]{6,30}$/', $employee['bank_account']))             $errors[] = 'Bank account must be 6–30 digits.';

    if (!$errors) {
        $values = [$employee['name'], $employee['address'], $employee['degree'],
                   $employee['joining_date'], $employee['bank_account']];
        if ($isEdit) {
            db_exec('UPDATE employee SET name = ?, address = ?, degree = ?, joining_date = ?, bank_account = ?
                     WHERE employee_id = ?', 'sssssi', [...$values, $id]);
            flash('success', 'Employee updated.');
        } else {
            db_exec('INSERT INTO employee (name, address, degree, joining_date, bank_account)
                     VALUES (?, ?, ?, ?, ?)', 'sssss', $values);
            $id = $conn->insert_id;                  // the new AUTO_INCREMENT id
            flash('success', "Employee added with ID $id.");
        }
        redirect("employee_view.php?id=$id");
    }
}

$pageTitle = $isEdit ? 'Edit employee' : 'Add employee';
require __DIR__ . '/includes/header.php';
?>
<h1><?= $pageTitle ?></h1>

<section class="card narrow">
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= h($err) ?></div><?php endforeach; ?>

    <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Full name
            <input type="text" name="name" value="<?= h($employee['name']) ?>" maxlength="50" required>
        </label>
        <label>Address / city
            <input type="text" name="address" value="<?= h($employee['address']) ?>" maxlength="100" required>
        </label>
        <label>Degree
            <input type="text" name="degree" value="<?= h($employee['degree']) ?>" maxlength="30" placeholder="e.g. BSc CSE" required>
        </label>
        <label>Joining date
            <input type="date" name="joining_date" value="<?= h($employee['joining_date']) ?>" required>
        </label>
        <label>Bank account number
            <input type="text" name="bank_account" value="<?= h($employee['bank_account']) ?>" pattern="[0-9]{6,30}" required>
        </label>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Add employee' ?></button>
            <a href="<?= $isEdit ? "employee_view.php?id=$id" : 'employees.php' ?>" class="btn btn-ghost">Cancel</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

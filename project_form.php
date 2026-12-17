<?php
/*
 * Add / edit a project and choose its team.
 *   project_form.php         -> new project
 *   project_form.php?id=1003 -> edit project 1003
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$isEdit = $id > 0;

$project = ['project_name' => '', 'due_date' => '', 'submission_date' => null, 'rating' => null];
$team = [];                                   // employee_ids currently on the project

if ($isEdit) {
    $project = db_one('SELECT * FROM project WHERE project_id = ?', 'i', [$id]);
    if (!$project) {
        flash('error', "Project #$id not found.");
        redirect('projects.php');
    }
    $team = array_column(db_all('SELECT employee_id FROM works_on WHERE project_id = ?', 'i', [$id]), 'employee_id');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $project['project_name']    = post('project_name');
    $project['due_date']        = post('due_date');
    $project['submission_date'] = post('submission_date') ?: null;   // empty box = NULL
    $project['rating']          = post('rating') === '' ? null : (int) post('rating');
    $team = array_map('intval', $_POST['team'] ?? []);

    if ($project['project_name'] === '' || mb_strlen($project['project_name']) > 50) $errors[] = 'Project name is required (max 50 characters).';
    if (!valid_date($project['due_date'])) $errors[] = 'Due date must be a valid date.';
    if ($project['submission_date'] !== null && !valid_date($project['submission_date'])) $errors[] = 'Submission date is not a valid date.';
    if ($project['rating'] !== null && ($project['rating'] < 1 || $project['rating'] > 5)) $errors[] = 'Rating must be 1 to 5.';
    if ($project['rating'] !== null && $project['submission_date'] === null) $errors[] = 'A project can only be rated after it is submitted.';

    if (!$errors) {
        // A transaction makes the project row and its team rows succeed or fail together.
        $conn->begin_transaction();
        try {
            $values = [$project['project_name'], $project['due_date'], $project['submission_date'], $project['rating']];
            if ($isEdit) {
                db_exec('UPDATE project SET project_name = ?, due_date = ?, submission_date = ?, rating = ?
                         WHERE project_id = ?', 'sssii', [...$values, $id]);
                db_exec('DELETE FROM works_on WHERE project_id = ?', 'i', [$id]);   // re-insert the team below
            } else {
                db_exec('INSERT INTO project (project_name, due_date, submission_date, rating)
                         VALUES (?, ?, ?, ?)', 'sssi', $values);
                $id = $conn->insert_id;
            }
            foreach (array_unique($team) as $employeeId) {
                db_exec('INSERT INTO works_on (employee_id, project_id) VALUES (?, ?)', 'ii', [$employeeId, $id]);
            }
            $conn->commit();
            flash('success', $isEdit ? 'Project updated.' : "Project created with ID $id.");
            redirect("project_view.php?id=$id");
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();                     // undo everything from this request
            $errors[] = 'Could not save the project: ' . $e->getMessage();
            if (!$isEdit) $id = 0;
        }
    }
}

$employees = db_all('SELECT employee_id, name FROM employee ORDER BY name');

$pageTitle = $isEdit ? 'Edit project' : 'New project';
require __DIR__ . '/includes/header.php';
?>
<h1><?= $pageTitle ?></h1>

<section class="card narrow">
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= h($err) ?></div><?php endforeach; ?>

    <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Project name
            <input type="text" name="project_name" value="<?= h($project['project_name']) ?>" maxlength="50" required>
        </label>
        <label>Due date
            <input type="date" name="due_date" value="<?= h($project['due_date']) ?>" required>
        </label>
        <label>Submission date <span class="muted">(leave empty while in progress)</span>
            <input type="date" name="submission_date" value="<?= h($project['submission_date'] ?? '') ?>">
        </label>
        <label>Rating <span class="muted">(after submission)</span>
            <select name="rating">
                <option value="">Not rated</option>
                <?php for ($r = 5; $r >= 1; $r--): ?>
                    <option value="<?= $r ?>" <?= (string) $project['rating'] === (string) $r ? 'selected' : '' ?>>
                        <?= str_repeat('★', $r) . str_repeat('☆', 5 - $r) ?> (<?= $r ?>)
                    </option>
                <?php endfor; ?>
            </select>
        </label>

        <fieldset>
            <legend>Team members</legend>
            <div class="checkbox-grid">
                <?php foreach ($employees as $e): ?>
                    <label class="checkbox">
                        <input type="checkbox" name="team[]" value="<?= $e['employee_id'] ?>"
                            <?= in_array($e['employee_id'], $team) ? 'checked' : '' ?>>
                        <?= h($e['name']) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Create project' ?></button>
            <a href="<?= $isEdit ? "project_view.php?id=$id" : 'projects.php' ?>" class="btn btn-ghost">Cancel</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
/*
 * Project Overview — the finished version of the original Sep 2024 feature
 * (enter a Project ID, see its card with due date, submission date, rating and team).
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$project = db_one('SELECT * FROM project WHERE project_id = ?', 'i', [$id]);
if (!$project) {
    flash('error', "No project found with ID $id.");
    redirect('projects.php');
}

$team = db_all(
    'SELECT e.employee_id, e.name, e.degree
     FROM works_on w JOIN employee e ON e.employee_id = w.employee_id
     WHERE w.project_id = ?
     ORDER BY e.name',
    'i', [$id]
);

[$label, $class] = project_status($project);

// Days early (+) or late (-) compared with the due date.
$daysDiff = null;
if ($project['submission_date'] !== null) {
    $daysDiff = (int) (new DateTime($project['submission_date']))->diff(new DateTime($project['due_date']))->format('%r%a');
}

$pageTitle = $project['project_name'];
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1>Project overview</h1>
    <div>
        <a href="project_form.php?id=<?= $id ?>" class="btn">Edit</a>
        <a href="projects.php" class="btn btn-ghost">All projects</a>
    </div>
</div>

<section class="project-card">
    <div class="project-details">
        <p>Project ID: <span><?= $project['project_id'] ?></span></p>
        <p>Project name: <span><?= h($project['project_name']) ?></span></p>
        <p><span class="badge <?= $class ?>"><?= $label ?></span></p>
    </div>
    <div class="date-box">
        <p>Due date</p>
        <span><?= h($project['due_date']) ?></span>
    </div>
    <div class="date-box">
        <p>Submission date</p>
        <span><?= h($project['submission_date'] ?? 'Not yet') ?></span>
        <?php if ($daysDiff !== null): ?>
            <small><?= $daysDiff > 0 ? "$daysDiff day(s) early" : ($daysDiff < 0 ? abs($daysDiff) . ' day(s) late' : 'on the due date') ?></small>
        <?php endif; ?>
    </div>
    <div class="date-box">
        <p>Rating</p>
        <?= stars($project['rating']) ?>
    </div>
</section>

<section class="card">
    <h2>Team (<?= count($team) ?>)</h2>
    <?php if (!$team): ?>
        <p class="muted">No one is assigned yet. <a href="project_form.php?id=<?= $id ?>">Assign a team</a></p>
    <?php else: ?>
    <table class="table">
        <tr><th>Emp ID</th><th>Name</th><th>Degree</th></tr>
        <?php foreach ($team as $m): ?>
        <tr>
            <td><?= $m['employee_id'] ?></td>
            <td><a href="employee_view.php?id=<?= $m['employee_id'] ?>"><?= h($m['name']) ?></a></td>
            <td><?= h($m['degree']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

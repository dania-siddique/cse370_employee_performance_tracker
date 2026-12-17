<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'delete') {
    verify_csrf();
    $id = (int) post('project_id');
    // works_on rows for this project disappear too (ON DELETE CASCADE).
    if (db_exec('DELETE FROM project WHERE project_id = ?', 'i', [$id])) {
        flash('success', "Project #$id deleted.");
    }
    redirect('projects.php');
}

// "Find by Project ID" box — the feature from the original Sep 2024 draft.
if (isset($_GET['find'])) {
    $findId = (int) $_GET['find'];
    if (db_one('SELECT project_id FROM project WHERE project_id = ?', 'i', [$findId])) {
        redirect("project_view.php?id=$findId");
    }
    flash('error', "No project found with ID {$findId}.");
    redirect('projects.php');
}

// Every project with its team as one comma-separated string.
// LEFT JOIN keeps projects that have no team yet.
$projects = db_all(
    "SELECT p.*, COUNT(w.employee_id) AS team_size,
            GROUP_CONCAT(e.name ORDER BY e.name SEPARATOR ', ') AS team
     FROM project p
     LEFT JOIN works_on w ON w.project_id = p.project_id
     LEFT JOIN employee e ON e.employee_id = w.employee_id
     GROUP BY p.project_id, p.project_name, p.due_date, p.submission_date, p.rating
     ORDER BY (p.submission_date IS NULL) DESC, p.due_date"
);

$pageTitle = 'Projects';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1>Projects</h1>
    <a href="project_form.php" class="btn btn-primary">+ New project</a>
</div>

<form method="get" class="searchbar">
    <input type="number" name="find" placeholder="Find by Project ID, e.g. 1003" min="1" required>
    <button class="btn">Open</button>
</form>

<section class="card">
    <?php if (!$projects): ?><p class="muted">No projects yet.</p><?php else: ?>
    <table class="table">
        <tr><th>ID</th><th>Project</th><th>Team</th><th>Due</th><th>Submitted</th><th>Rating</th><th>Status</th><th class="right">Actions</th></tr>
        <?php foreach ($projects as $p): [$label, $class] = project_status($p); ?>
        <tr>
            <td><?= $p['project_id'] ?></td>
            <td><a href="project_view.php?id=<?= $p['project_id'] ?>"><?= h($p['project_name']) ?></a></td>
            <td class="small"><?= h($p['team'] ?? '—') ?></td>
            <td><?= h($p['due_date']) ?></td>
            <td><?= h($p['submission_date'] ?? '—') ?></td>
            <td><?= stars($p['rating']) ?></td>
            <td><span class="badge <?= $class ?>"><?= $label ?></span></td>
            <td class="right actions">
                <a href="project_form.php?id=<?= $p['project_id'] ?>" class="btn btn-sm">Edit</a>
                <form method="post" data-confirm="Delete project <?= h($p['project_name']) ?>?"
                      onsubmit="return confirm(this.dataset.confirm);">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="project_id" value="<?= $p['project_id'] ?>">
                    <button class="btn btn-sm btn-danger">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

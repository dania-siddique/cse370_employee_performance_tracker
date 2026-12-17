<?php
/*
 * Employee profile: details + performance + projects + salary + attendance.
 * Each section is a separate query on a different table, all filtered by employee_id.
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$employee = db_one('SELECT * FROM employee WHERE employee_id = ?', 'i', [$id]);
if (!$employee) {
    flash('error', "Employee #$id not found.");
    redirect('employees.php');
}

$perf = db_one('SELECT * FROM performance_summary WHERE employee_id = ?', 'i', [$id]);

$projects = db_all(
    'SELECT p.* FROM project p
     JOIN works_on w ON w.project_id = p.project_id
     WHERE w.employee_id = ?
     ORDER BY p.due_date DESC',
    'i', [$id]
);

$salaries = db_all('SELECT * FROM salary WHERE employee_id = ? ORDER BY pay_date DESC', 'i', [$id]);

$attendance = db_all(
    'SELECT * FROM attendance WHERE employee_id = ? ORDER BY att_date DESC LIMIT 10',
    'i', [$id]
);

$pageTitle = $employee['name'];
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1><?= h($employee['name']) ?> <span class="id-tag">#<?= $employee['employee_id'] ?></span></h1>
    <a href="employee_form.php?id=<?= $id ?>" class="btn">Edit</a>
</div>

<div class="grid-2">
    <section class="card">
        <h2>Details</h2>
        <dl class="details">
            <dt>Address</dt><dd><?= h($employee['address']) ?></dd>
            <dt>Degree</dt><dd><?= h($employee['degree']) ?></dd>
            <dt>Joined</dt><dd><?= h($employee['joining_date']) ?></dd>
            <dt>Bank account</dt><dd><?= h($employee['bank_account']) ?></dd>
        </dl>
    </section>

    <section class="card highlight">
        <h2>Performance</h2>
        <div class="perf-big"><?= $perf['total_points'] ?> <span>points</span></div>
        <div class="badge badge-orange"><?= h($perf['rank_title']) ?></div>
        <dl class="details">
            <dt>Projects completed</dt><dd><?= $perf['projects_done'] ?></dd>
            <dt>Average rating</dt><dd><?= $perf['avg_rating'] ?? '—' ?></dd>
            <dt>Days present / late</dt><dd><?= $perf['days_present'] ?> / <?= $perf['late_days'] ?></dd>
        </dl>
    </section>
</div>

<section class="card">
    <h2>Projects</h2>
    <?php if (!$projects): ?><p class="muted">Not assigned to any project.</p><?php else: ?>
    <table class="table">
        <tr><th>ID</th><th>Project</th><th>Due</th><th>Submitted</th><th>Rating</th><th>Status</th></tr>
        <?php foreach ($projects as $p): [$label, $class] = project_status($p); ?>
        <tr>
            <td><?= $p['project_id'] ?></td>
            <td><a href="project_view.php?id=<?= $p['project_id'] ?>"><?= h($p['project_name']) ?></a></td>
            <td><?= h($p['due_date']) ?></td>
            <td><?= h($p['submission_date'] ?? '—') ?></td>
            <td><?= stars($p['rating']) ?></td>
            <td><span class="badge <?= $class ?>"><?= $label ?></span></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</section>

<div class="grid-2">
    <section class="card">
        <h2>Salary history</h2>
        <?php if (!$salaries): ?><p class="muted">No payments yet.</p><?php else: ?>
        <table class="table">
            <tr><th>Date</th><th class="right">Main</th><th class="right">Bonus</th><th class="right">Total</th></tr>
            <?php foreach ($salaries as $s): ?>
            <tr>
                <td><?= h($s['pay_date']) ?></td>
                <td class="right"><?= money($s['main_salary']) ?></td>
                <td class="right"><?= money($s['bonus']) ?></td>
                <td class="right"><strong><?= money($s['main_salary'] + $s['bonus']) ?></strong></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Recent attendance</h2>
        <?php if (!$attendance): ?><p class="muted">No attendance records.</p><?php else: ?>
        <table class="table">
            <tr><th>Date</th><th>Check-in</th><th>Status</th></tr>
            <?php foreach ($attendance as $a): ?>
            <tr>
                <td><?= h($a['att_date']) ?></td>
                <td><?= h(substr($a['check_in'], 0, 5)) ?></td>
                <td><?= is_late($a['check_in'])
                        ? '<span class="badge badge-amber">Late</span>'
                        : '<span class="badge badge-green">On time</span>' ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

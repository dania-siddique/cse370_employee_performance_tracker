<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$today = date('Y-m-d');

// Headline numbers (each is one aggregate query).
$employeeCount = db_one('SELECT COUNT(*) AS n FROM employee')['n'];
$activeProjects = db_one('SELECT COUNT(*) AS n FROM project WHERE submission_date IS NULL')['n'];
$presentToday = db_one('SELECT COUNT(*) AS n FROM attendance WHERE att_date = ?', 's', [$today])['n'];
$payroll = db_one(
    'SELECT COALESCE(SUM(main_salary + bonus), 0) AS total
     FROM salary WHERE pay_date >= CURDATE() - INTERVAL 3 MONTH'
)['total'];

// Top 5 from the performance view.
$top = db_all('SELECT * FROM performance_summary ORDER BY total_points DESC, name LIMIT 5');

// Unfinished projects, closest deadline first, with team names joined in.
$deadlines = db_all(
    "SELECT p.project_id, p.project_name, p.due_date, p.submission_date,
            GROUP_CONCAT(e.name ORDER BY e.name SEPARATOR ', ') AS team
     FROM project p
     LEFT JOIN works_on w ON w.project_id = p.project_id
     LEFT JOIN employee e ON e.employee_id = w.employee_id
     WHERE p.submission_date IS NULL
     GROUP BY p.project_id, p.project_name, p.due_date, p.submission_date
     ORDER BY p.due_date
     LIMIT 5"
);

// Today's check-ins.
$checkins = db_all(
    'SELECT e.employee_id, e.name, a.check_in
     FROM attendance a JOIN employee e ON e.employee_id = a.employee_id
     WHERE a.att_date = ?
     ORDER BY a.check_in',
    's', [$today]
);

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<h1>Dashboard</h1>
<p class="muted">Today is <?= h(date('l, j F Y')) ?></p>

<section class="stats">
    <a class="stat" href="employees.php"><span class="stat-num"><?= $employeeCount ?></span><span>Employees</span></a>
    <a class="stat" href="projects.php"><span class="stat-num"><?= $activeProjects ?></span><span>Active projects</span></a>
    <a class="stat" href="attendance.php"><span class="stat-num"><?= $presentToday ?>/<?= $employeeCount ?></span><span>Checked in today</span></a>
    <a class="stat" href="salary.php"><span class="stat-num"><?= money($payroll) ?></span><span>Salary paid (last 3 months)</span></a>
</section>

<div class="grid-2">
    <section class="card">
        <h2>Top performers</h2>
        <table class="table">
            <tr><th>#</th><th>Employee</th><th>Points</th><th>Title</th></tr>
            <?php foreach ($top as $i => $row): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><a href="employee_view.php?id=<?= $row['employee_id'] ?>"><?= h($row['name']) ?></a></td>
                    <td><strong><?= $row['total_points'] ?></strong></td>
                    <td><?= h($row['rank_title']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <a href="performance.php" class="link-more">Full leaderboard →</a>
    </section>

    <section class="card">
        <h2>Upcoming deadlines</h2>
        <?php if (!$deadlines): ?>
            <p class="muted">No active projects.</p>
        <?php else: ?>
        <table class="table">
            <tr><th>Project</th><th>Due</th><th>Status</th></tr>
            <?php foreach ($deadlines as $p): [$label, $class] = project_status($p); ?>
                <tr>
                    <td><a href="project_view.php?id=<?= $p['project_id'] ?>"><?= h($p['project_name']) ?></a>
                        <div class="small muted"><?= h($p['team'] ?? 'No team yet') ?></div></td>
                    <td><?= h($p['due_date']) ?></td>
                    <td><span class="badge <?= $class ?>"><?= $label ?></span></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </section>
</div>

<section class="card">
    <h2>Today's check-ins</h2>
    <?php if (!$checkins): ?>
        <p class="muted">Nobody has checked in yet. <a href="attendance.php">Record attendance</a></p>
    <?php else: ?>
    <table class="table">
        <tr><th>Employee</th><th>Check-in</th><th>Status</th></tr>
        <?php foreach ($checkins as $c): ?>
            <tr>
                <td><?= h($c['name']) ?></td>
                <td><?= h(substr($c['check_in'], 0, 5)) ?></td>
                <td><?= is_late($c['check_in'])
                        ? '<span class="badge badge-amber">Late</span>'
                        : '<span class="badge badge-green">On time</span>' ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

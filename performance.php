<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

// All the maths lives in the performance_summary VIEW (see database/schema.sql),
// so this page is just one SELECT.
$rows = db_all('SELECT * FROM performance_summary ORDER BY total_points DESC, name');

$pageTitle = 'Performance';
require __DIR__ . '/includes/header.php';
?>
<h1>Performance leaderboard</h1>

<section class="card rules">
    <h2>How points are earned</h2>
    <ul>
        <li>Each submitted and rated project: <strong>rating × 10</strong> (a 4★ project = 40 points)</li>
        <li>Project submitted on or before its due date: <strong>+10</strong></li>
        <li>On-time check-in (by <?= substr(LATE_AFTER, 0, 5) ?>): <strong>+2</strong> &nbsp;·&nbsp; late check-in: <strong>−1</strong></li>
    </ul>
    <p class="muted small">Titles: 200+ Principal Engineer · 150+ Lead Developer · 100+ Senior Developer · 50+ Developer · below 50 Junior Developer</p>
</section>

<section class="card">
    <table class="table">
        <tr>
            <th>#</th><th>Employee</th>
            <th class="right">Projects</th><th class="right">Avg rating</th>
            <th class="right">Days present</th><th class="right">Late</th>
            <th class="right">Project pts</th><th class="right">Attendance pts</th>
            <th class="right">Total</th><th>Title</th>
        </tr>
        <?php foreach ($rows as $i => $r): ?>
        <tr class="<?= $i === 0 ? 'top-row' : '' ?>">
            <td><?= $i + 1 ?></td>
            <td><a href="employee_view.php?id=<?= $r['employee_id'] ?>"><?= h($r['name']) ?></a></td>
            <td class="right"><?= $r['projects_done'] ?></td>
            <td class="right"><?= $r['avg_rating'] ?? '—' ?></td>
            <td class="right"><?= $r['days_present'] ?></td>
            <td class="right"><?= $r['late_days'] ?></td>
            <td class="right"><?= $r['project_points'] ?></td>
            <td class="right"><?= $r['attendance_points'] ?></td>
            <td class="right"><strong><?= $r['total_points'] ?></strong></td>
            <td><span class="badge badge-orange"><?= h($r['rank_title']) ?></span></td>
        </tr>
        <?php endforeach; ?>
    </table>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

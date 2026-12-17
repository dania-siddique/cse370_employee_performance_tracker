<?php
/*
 * Top of every page. Before including it, a page may set:
 *   $pageTitle  - text for the browser tab and the page heading
 *   $hideNav    - true on the login page (no menu)
 */
$pageTitle = $pageTitle ?? APP_NAME;
$hideNav   = $hideNav ?? false;
$current   = basename($_SERVER['PHP_SELF']);

// Menu: file => label. Related pages light up the same menu item.
$menu = [
    'dashboard.php'   => ['Dashboard',   ['dashboard.php']],
    'employees.php'   => ['Employees',   ['employees.php', 'employee_form.php', 'employee_view.php']],
    'attendance.php'  => ['Attendance',  ['attendance.php']],
    'salary.php'      => ['Salary',      ['salary.php']],
    'projects.php'    => ['Projects',    ['projects.php', 'project_form.php', 'project_view.php']],
    'performance.php' => ['Performance', ['performance.php']],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?> · <?= h(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php if (!$hideNav): ?>
<header class="topbar">
    <a class="brand" href="dashboard.php">EMP<span>Tracker</span></a>
    <nav>
        <?php /* nav* names: this file shares variables with the page that includes it,
                 so generic names like $label would overwrite the page's own. */ ?>
        <?php foreach ($menu as $navFile => [$navLabel, $navGroup]): ?>
            <a href="<?= $navFile ?>" class="<?= in_array($current, $navGroup, true) ? 'active' : '' ?>"><?= $navLabel ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="user">
        <a href="account.php" class="<?= $current === 'account.php' ? 'active' : '' ?>">
            <?= h(current_user()['first_name'] ?? '') ?>
        </a>
        <a href="logout.php" class="logout">Log out</a>
    </div>
</header>
<?php endif; ?>
<main class="<?= $hideNav ? 'centered' : 'container' ?>">
<?php show_flash(); ?>

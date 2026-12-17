<?php
/*
 * Small helper functions used on every page.
 */

/** Escape text before printing it into HTML (stops XSS attacks). */
function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Send the browser to another page and stop running this one. */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Read a trimmed value from the submitted form. */
function post(string $key, string $default = ''): string
{
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : $default;
}

/** Store a one-time message to show on the next page load. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Print (and clear) any stored flash messages. */
function show_flash(): void
{
    foreach ($_SESSION['flash'] ?? [] as $f) {
        echo '<div class="alert alert-' . h($f['type']) . '">' . h($f['message']) . '</div>';
    }
    unset($_SESSION['flash']);
}

/* ---------- CSRF protection ----------
 * Every POST form carries a secret token that only our pages know.
 * A malicious site cannot read it, so it cannot forge a form submission. */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid or expired form. Go back, refresh the page and try again.');
    }
}

/* ---------- Formatting ---------- */

function money($amount): string
{
    return number_format((float) $amount, 2);
}

function stars($rating): string
{
    if ($rating === null) {
        return '<span class="muted">Not rated</span>';
    }
    $r = (int) $rating;
    return '<span class="stars">' . str_repeat('★', $r) . str_repeat('☆', 5 - $r) . '</span>';
}

function is_late(string $checkIn): bool
{
    return $checkIn > LATE_AFTER;   // 'HH:MM:SS' strings compare correctly
}

/** Turn a project row into a status label + CSS class. */
function project_status(array $p): array
{
    if ($p['submission_date'] === null) {
        return $p['due_date'] < date('Y-m-d')
            ? ['Overdue', 'badge-red']
            : ['In progress', 'badge-blue'];
    }
    return $p['submission_date'] <= $p['due_date']
        ? ['Submitted on time', 'badge-green']
        : ['Submitted late', 'badge-amber'];
}

/** Check that a string is a real date in YYYY-MM-DD format. */
function valid_date(string $d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

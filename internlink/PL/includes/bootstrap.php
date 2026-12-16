<?php
// Included at the top of every page of the Presentation tier.
require_once __DIR__ . '/autoload.php';

session_start();

/** Escape text before printing it in HTML. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** The value the user typed (to refill a form after a server-side error). */
function old(string $field, ?array $source = null): string
{
    $source = $source ?? $_POST;
    return e(is_scalar($source[$field] ?? null) ? $source[$field] : '');
}

/** ' class="invalid"' when the Business Layer returned an error for this field. */
function inv(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' class="invalid"' : '';
}

/** The error message box under a field (filled by the server or by validation.js). */
function err(array $errors, string $field): string
{
    return '<div class="field-error">' . e($errors[$field] ?? '') . '</div>';
}

/** Format a date like 07 Nov 2026. */
function fmtDate(string $date): string
{
    return date('d M Y', strtotime($date));
}

/** CSS class of a status badge. */
function statusClass(string $status): string
{
    return [
        'Submitted'    => 'st-submitted',
        'Under Review' => 'st-review',
        'Accepted'     => 'st-accepted',
        'Rejected'     => 'st-rejected',
    ][$status] ?? 'st-submitted';
}

/** Redirect to another page and stop. */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

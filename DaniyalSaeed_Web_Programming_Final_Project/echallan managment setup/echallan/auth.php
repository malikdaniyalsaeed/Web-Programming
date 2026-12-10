<?php
// Shared auth helpers — every protected page includes THIS file only.
// FIX: session_start() was duplicated in index.php / vehicle_report.php.
// Now it lives in exactly one place.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

function is_logged_in(): bool {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

function is_admin(): bool {
    return is_logged_in() && ($_SESSION['role'] ?? '') === 'admin';
}

function is_user(): bool {
    return is_logged_in() && ($_SESSION['role'] ?? '') === 'user';
}

function current_user_id(): int {
    return (int) ($_SESSION['user_id'] ?? 0);
}

// The vehicle number of the logged-in USER (null for admin)
function current_vehicle_number(): ?string {
    return $_SESSION['vehicle_number'] ?? null;
}

function require_login(): void {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit;
    }
}

function require_admin(): void {
    require_login();
    if (!is_admin()) {
        // A normal user tried to open an admin page
        header("Location: user_dashboard.php");
        exit;
    }
}

function require_user(): void {
    require_login();
    if (!is_user()) {
        header("Location: index.php");
        exit;
    }
}

// Short helper for safe output (prevents XSS)
function e(?string $s): string {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

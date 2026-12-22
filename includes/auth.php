<?php
session_start();

$scriptName = $_SERVER['SCRIPT_NAME'] ?? '/';
$segments = array_values(array_filter(explode('/', trim($scriptName, '/'))));
$appBase = $segments ? '/' . $segments[0] : '';

// Redirect to login if no user is in the session
if (empty($_SESSION['user'])) {
    header("Location: $appBase/index.php");
    exit;
}

/**
 * Return the logged-in user array, or null if not logged in.
 */
function current_user() {
    return $_SESSION['user'] ?? null;
}

/**
 * Return the connected user's fonction/role.
 */
function current_role() {
    return $_SESSION['user']['fonction'] ?? null;
}

/**
 * Require one of the given roles. Redirects to login if not logged in,
 * or to the user's own dashboard if they lack a required role.
 */
function require_role(array $allowed) {
    global $appBase;
    $role = current_role();
    if ($role === null) {
        header("Location: $appBase/index.php");
        exit;
    }
    if (!in_array($role, $allowed, true)) {
        $targets = [
            'etud' => $appBase . '/dashboard/etud/exams.php',
            'prof' => $appBase . '/dashboard/prof/exams.php',
            'admin' => $appBase . '/userManagment.php',
        ];
        header("Location: $targets[$role]");
        exit;
    }
}

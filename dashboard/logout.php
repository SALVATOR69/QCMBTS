<?php
session_start();
session_unset();
session_destroy();
setcookie(session_name(), '', time() - 3600, '/');

$scriptName = $_SERVER['SCRIPT_NAME'] ?? '/';
$segments = array_values(array_filter(explode('/', trim($scriptName, '/'))));
$appBase = $segments ? '/' . $segments[0] : '';

header("Location: $appBase/index.php");
exit;

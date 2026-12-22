<?php
require_once("../includes/auth.php");
require_once("../includes/db/connection.php");
require_role(['prof']);

$scriptName = $_SERVER['SCRIPT_NAME'] ?? '/';
$segments = array_values(array_filter(explode('/', trim($scriptName, '/'))));
$appBase = $segments ? '/' . $segments[0] : '';

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $stm = $con->prepare("DELETE FROM exams WHERE id = ? AND prof_id = ?");
    $stm->bind_param('ii', $id, $_SESSION['user']['id']);
    $stm->execute();
}
header("Location: $appBase/dashboard/prof/exams.php");
exit;

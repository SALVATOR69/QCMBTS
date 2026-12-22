<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$user = $_SESSION['user'] ?? null;
$loggedIn = !empty($user);
$role = $loggedIn ? $user['fonction'] : null;

$scriptName = $_SERVER['SCRIPT_NAME'] ?? '/';
$segments = array_values(array_filter(explode('/', trim($scriptName, '/'))));
$appBase = $segments ? '/' . $segments[0] : '';

$navLinks = [];

if ($loggedIn) {
    $navLinks = [
        'etud' => [
            ['Mes examens', $appBase . '/dashboard/etud/exams.php'],
        ],
        'prof' => [
            ['Modules', $appBase . '/moduleManagment.php'],
            ['Classes', $appBase . '/classeManagment.php'],
            ['Publier un examen', $appBase . '/dashboard/prof/exams.php'],
        ],
        'admin' => [
            ['Utilisateurs', $appBase . '/userManagment.php'],
            ['Modules', $appBase . '/moduleManagment.php'],
            ['Classes', $appBase . '/classeManagment.php'],
        ],
    ][$role] ?? [];
    $navLinks[] = ['Déconnexion', $appBase . '/dashboard/logout.php'];
} else {
    $navLinks = [
        ['Connexion', $appBase . '/index.php'],
    ];
}

?>
<header class="nav-container">
    
    <div class="nav-head">
        <img class="nav-head-img" src="" alt="BTSlogo">
        <h3 class="nav-head-txt">QCMEval</h3>
    </div>
    
    <div class="nav-container-link"> 
        <?php foreach ($navLinks as $link): ?>
            <a class="nav-link" href="<?= $link[1] ?>"><?= $link[0] ?></a>
        <?php endforeach; ?>
    </div>
    
    <div class="nav-foot">
        <?php if ($loggedIn): ?>
            <h3 class="nav-foot-txt">Bonjour. <span><?= htmlspecialchars($user['nom']) ?></span> (<?= htmlspecialchars($role) ?>)</h3>
        <?php else: ?>
            <h3 class="nav-foot-txt">Bonjour. <span>Invité</span></h3>
        <?php endif; ?>
        <img class="nav-img" src="" alt="pfp">
    </div>

</header>

<?php session_start() ?>

<?php
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '/';
$segments = array_values(array_filter(explode('/', trim($scriptName, '/'))));
$appBase = $segments ? '/' . $segments[0] : '';

$roles = ['etud' => $appBase . '/dashboard/etud/exams.php', 'prof' => $appBase . '/dashboard/prof/exams.php', 'admin' => $appBase . '/userManagment.php'];

$cnx_res = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    include("includes/db/connection.php");

    $email = $_POST['email'];
    $pwd = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email = ?";
    $pres = $con->prepare($sql);
    $pres->bind_param('s', $email);
    $pres->execute();
    $res = $pres->get_result();

    if ($res->num_rows == 0) {
        $cnx_res = "Email Invalid";
    } else {
        $cred = $res->fetch_assoc();
        if (!($cred['pwd'] === $pwd)) {
            $cnx_res = "Password Invalid";
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int)$cred['id'],
                'nom' => $cred['nom'],
                'email' => $cred['email'],
                'fonction' => $cred['fonction'],
            ];
            $target = $roles[$cred['fonction']] ?? 'index.php';
            header("Location: " . $target);
            exit;
        }
    }
}
?>

<section class="login-container">

    <form class="login-form" action="" method="post">
        <fieldset>
            <legend>Connexion</legend>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" required autocomplete="email">

            <label for="password">Mot de passe</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">

            <button type="submit">Se connecter</button>
        </fieldset>
    </form>
    <?php
    echo "<div class=\"cnx-res\">";
    echo $cnx_res;
    echo "</div>";
    ?>
</section>

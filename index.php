<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceuil</title>
    <link rel="stylesheet" href="styles/main.css">

</head>
<body>
    <?php
    session_start();
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/';
    $segments = array_values(array_filter(explode('/', trim($scriptName, '/'))));
    $appBase = $segments ? '/' . $segments[0] : '';
    if (!empty($_SESSION['user'])) {
        $r = $_SESSION['user']['fonction'];
        $to = ['etud' => $appBase . '/dashboard/etud/exams.php', 'prof' => $appBase . '/dashboard/prof/exams.php', 'admin' => $appBase . '/userManagment.php'][$r] ?? $appBase . '/index.php';
        header("Location: $to");
        exit;
    }
    ?>
    <!--  -->
    <!-- Hamburger Menue -->
    <!--  -->
    <?php   include("includes/sidebar.php");    ?>


    <!--  -->
    <!-- main landing page -->
    <!--  -->
    <div class="hero-bg"></div>
    <main class="hero-container"> 
        

        <!-- andiro fl bg chi animation or stuff with javascript -->
        <section class="hero-title">
            <!-- BIg title -->
            <h1 class="hero-title-txt" >Bienvenue Dans QCMEval.</h1>
        </section>
        <section class="hero-pg" >
            <!-- intoduction paragraph uk... -->
            <p class="hero-pg-txt">
                Une gestion académique simplifiée, au même endroit.<br>
                Bienvenue sur votre espace de gestion !<br>
                Cette plateforme vous permet de gérer facilement les utilisateurs, les filières, les modules et les classes. <br>
                Accédez rapidement aux différentes fonctionnalités et gardez toutes vos données organisées grâce à une interface claire, intuitive et facile à utiliser.
            </p>
        </section>
    </main>
    
    <!--  -->
    <!-- FORMUM DE SIGN UP -->
    <!--  -->
    <section class="hero-container">

    <?php   include("includes/login.php");  ?>

    </section>

</body>
</html>

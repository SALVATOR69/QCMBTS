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
        $cnx_res = "";
        if( $_SERVER['REQUEST_METHOD'] === 'POST'){

        include("includes/db/connection.php");
        
        $email = $_POST['email'];
        $pwd = $_POST['password'];
        
        $sql = "SELECT * FROM users WHERE email = ?";
        $pres = $con->prepare($sql);
        $pres->bind_param('s', $email);
        $pres->execute();
        $res = $pres->get_result();
        
        if($res->num_rows == 0){
            $cnx_res = "Email Invalid";
        }
        else{
            $cred = $res->fetch_assoc();
            if (!($cred['pwd'] === $pwd)) {
                $cnx_res = "Password Invalid";
            }else
                $cnx_res = "Connected";
        }  
    }
    
    echo "<div class=\"cnx-res\">";
        echo $cnx_res;
    echo "</div>";
        ?>
</section>
<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once("includes/auth.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modules</title>
    <link rel="stylesheet" href="styles/main.css">
    <link rel="stylesheet" href="styles/module.css">
</head>
<body>
<?php   include("includes/sidebar.php");    ?>

<div class="container tittle-container">
    <h1 class="title">Module Manager</h1>
</div>

<?php 
    include("includes/db/connection.php");
    $sql = "SELECT * FROM modules AS m LEFT JOIN users AS u ON u.id = m.prof";
    $stm = $con->query($sql);
?>
<div class="container table-container">
    <table>
            
        <tr>
            <th>code</th><th>libelle</th><th>mass horaire</th><th>prof</th><th>action</th>
        </tr>
        <?php 
        $i = 0;
        while($res = $stm->fetch_assoc()){
            // print_r($res);
            echo "<tr class=\"tr".($i++%2)."\">";
            echo "<td>".$res['code']    ."</td>";
            echo "<td>".$res['libelle'] ."</td>";
            echo "<td>".$res['nb_heurs']."</td>";
            echo "<td>".$res['nom']     ."</td>";
            echo "<td>
                <a href=\"?action=modify&code=".$res['code']."\" >modify</a> 
                <a href=\"?action=delete&code=".$res['code']."\" >delete</a> 
            </td>";
            echo "</tr>";
        }
        $sql = "SELECT id, nom FROM users where fonction = 'prof'";
        $pstm = $con->query($sql);
        ?>

        <?php
            if (isset($_GET['action'])){
                $sql = "";
                $code = $_GET['code'];

                if($_GET['action'] === 'delete') {
                    $sql = "DELETE FROM modules WHERE code = ?";

                    $stm = $con->prepare($sql);
                    $stm->bind_param('s', $code);
                    $stm->execute();
                    header("Location: moduleManagment.php");
                    exit;
                }

                if ($_GET['action'] === 'modify') {
                    $sql = "SELECT * FROM modules AS m LEFT JOIN users AS u ON m.prof = u.id WHERE m.code = ?";

                    $stm = $con->prepare($sql);
                    $stm->bind_param('s', $code);
                    $stm->execute();

                    $line = $stm->get_result()->fetch_assoc();
                    // code to load data from db to inputs so when it's saved it changes it in the db 
                    // idk if I can do it w php or do I have to javascript it
                }
            }
        ?>
        <form action="" method="post">
        <tr>
            <td><?php echo "<input type=\"text\" name=\"code\" placeholder=\"code\" value=\"".($line['code']??'')."\" required>"; ?></td>
            <td><?php echo "<input type=\"text\" name=\"libelle\" placeholder=\"libelle\" value=\"".($line['libelle']??'')."\" required>"; ?></td>
            <td><?php echo "<input type=\"text\" name=\"nb_heurs\" placeholder=\"nombre d'heurs\" value=\"".($line['nb_heurs']??'')."\" required>"; ?></td>
            <td>
                <select name="profs">
                    <?php 
                        while($res = $pstm->fetch_assoc()){
                            echo "<option value=\"".($res['id'])."\"".(($line['prof']??null) == $res['id']?" selected":"").">";
                            echo $res['nom'];
                            echo "</option>";
                        }
                    ?>
                </select>
            </td>
            <td>
                <input type="submit" value="save / new">
                <!-- logic to save if code not exists in db else modify it  -->
                <!-- MOSTLY DONE JUST NEED TO BLOCK WRITING ON THE CODE WHEN MODULE LOADED   -->
            </td>
        </tr>
        </form>
    <?php 
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $sql = "SELECT * FROM modules WHERE code = ?";
            $stm = $con->prepare($sql);
            $stm->bind_param('s', $_POST['code']);
            $stm->execute();
            $res = $stm->get_result();
            if ($res->num_rows == 0) {
                $addsql = "INSERT INTO modules (code, libelle, nb_heurs, prof) VALUES (?, ?, ?, ?)";
                $stm = $con->prepare($addsql);
                $stm->bind_param(
                    'ssii',
                    $_POST['code'],
                    $_POST['libelle'],
                    $_POST['nb_heurs'],
                    $_POST['profs']
                );
                $stm->execute();
                header("Location: moduleManagment.php");
                exit;
            }else{
                $updtsql = "UPDATE modules SET libelle = ?, nb_heurs = ?, prof = ? WHERE code = ?";
                $stm = $con->prepare($updtsql);
                $stm->bind_param(
                    'siis',
                    $_POST['libelle'],
                    $_POST['nb_heurs'],
                    $_POST['profs'],
                    $_POST['code']
                );
                $stm->execute();
                header("Location: moduleManagment.php");
                exit;
            }
        }

    ?>

    </table>
</div>

</body>
</html>
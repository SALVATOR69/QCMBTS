<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="styles/main.css">
</head>
<body>
<?php   include("includes/sidebar.php");    ?>

<h1>Module Manager</h1>

<?php 
    include("includes/db/connection.php");
    $sql = "SELECT * FROM modules AS m LEFT JOIN users AS u ON u.id = m.prof";
    $stm = $con->query($sql);
?>
<table>

    <tr>
        <th>code</th><th>libelle</th><th>mass horaire</th><th>prof</th><th>action</th>
    </tr>
    <?php 
    
    while($res = $stm->fetch_assoc()){
        // print_r($res);
        echo "<tr>";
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
    $stm = $con->query($sql);
    ?>
    <form action="" method="post">
    <tr>
        <td>
            <input type="text" name="code" id="" placeholder="code">
        </td>
        <td>
            <input type="text" name="libelle" id="" placeholder="libelle">

        </td>
        <td>
            <input type="text" name="nb_heurs" id="" placeholder="nombre d'heurs">

        </td>
        <td>

            <select name="profList" id="">
                <?php 
                    while($res = $stm->fetch_assoc()){
                        echo "<option value=\"".$res['id']."\">";
                        echo $res['nom'];
                        echo "</option>";
                    }

                    if (isset($_GET['action'])){
                        $sql = "";
                        $code = $_GET['code'];
                        if($_GET['action'] === 'delete') 
                            $sql = "DELETE FROM modules WHERE code = ?";
                        if ($_GET['action'] === 'modify') {
                            // code to load data from db to inputs so when it's saved it changes it in the db 
                            // idk if I can do it w php or do I have to javascript it
                        }
                        $stm = $con->prepare($sql);
                        $stm->bind_param('s', $code);
                        $stm->execute();
                    }
                ?>
            </select>
        </td>
        <td>
            <a href="?action=add">save / new</a>
            <!-- logic to save if code not exists in db else modify it  -->
        </td>
    </tr>
    </form>
</table>
    
</body>
</html>

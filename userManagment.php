<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once("includes/auth.php");
include("includes/db/connection.php");

function h($v){ return htmlspecialchars($v ?? '', ENT_QUOTES); }

$roles = ['etud', 'prof', 'admin'];
$err = "";
$edit = null;

// DELETE
if (($_GET['action'] ?? '') === 'delete') {
    $stm = $con->prepare("DELETE FROM users WHERE id = ?");
    $stm->bind_param('i', $_GET['id']);
    $stm->execute();
    header("Location: userManagment.php");
    exit;
}

// SAVE (insert if id is 0, update otherwise)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = (int)($_POST['id'] ?? 0);
    $nom      = trim($_POST['nom']);
    $email    = trim($_POST['email']);
    $fonction = $_POST['fonction'];
    $pwd      = $_POST['pwd'];

    // keep what the user typed in case of an error
    $edit = ['id' => $id, 'nom' => $nom, 'email' => $email, 'fonction' => $fonction];

    // is the email already used by someone else?
    $stm = $con->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
    $stm->bind_param('si', $email, $id);
    $stm->execute();
    $taken = $stm->get_result()->num_rows > 0;

    if (!in_array($fonction, $roles)) {
        $err = "Fonction invalide.";
    } elseif ($taken) {
        $err = "Cet email est déjà utilisé.";
    } elseif ($id == 0 && $pwd === '') {
        $err = "Le mot de passe est obligatoire pour un nouvel utilisateur.";
    } else {
        if ($id == 0) {
            $stm = $con->prepare("INSERT INTO users (nom, email, pwd, fonction) VALUES (?, ?, ?, ?)");
            $stm->bind_param('ssss', $nom, $email, $pwd, $fonction);
        } elseif ($pwd !== '') {
            $stm = $con->prepare("UPDATE users SET nom = ?, email = ?, pwd = ?, fonction = ? WHERE id = ?");
            $stm->bind_param('ssssi', $nom, $email, $pwd, $fonction, $id);
        } else {
            $stm = $con->prepare("UPDATE users SET nom = ?, email = ?, fonction = ? WHERE id = ?");
            $stm->bind_param('sssi', $nom, $email, $fonction, $id);
        }
        $stm->execute();
        header("Location: userManagment.php");
        exit;
    }
}

// LOAD for modify (not after a failed save, so the typed values stay)
if (($_GET['action'] ?? '') === 'modify' && $edit === null) {
    $stm = $con->prepare("SELECT id, nom, email, fonction FROM users WHERE id = ?");
    $stm->bind_param('i', $_GET['id']);
    $stm->execute();
    $edit = $stm->get_result()->fetch_assoc();
}

// DATA FOR DISPLAY
$list = $con->query("SELECT id, nom, email, fonction FROM users");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilisateurs</title>
    <link rel="stylesheet" href="styles/main.css">
    <link rel="stylesheet" href="styles/module.css">
</head>
<body>
<?php include("includes/sidebar.php"); ?>

<div class="container tittle-container">
    <h1 class="title">User Manager</h1>
</div>

<div class="container table-container">
    <?php if ($err) echo "<p class=\"cnx-res\">".h($err)."</p>"; ?>

    <form id="userForm" action="" method="post">
        <input type="hidden" name="id" value="<?= h($edit['id'] ?? 0) ?>">
    </form>
    <table>
        <tr>
            <th>nom</th><th>email</th><th>fonction</th><th>mot de passe</th><th>action</th>
        </tr>
        <?php
        $i = 0;
        while ($res = $list->fetch_assoc()) {
            echo "<tr class=\"tr".($i++ % 2)."\">";
            echo "<td>".h($res['nom'])."</td>";
            echo "<td>".h($res['email'])."</td>";
            echo "<td>".h($res['fonction'])."</td>";
            echo "<td>••••••</td>";
            echo "<td>
                <a href=\"?action=modify&id=".(int)$res['id']."\">modify</a>
                <a href=\"?action=delete&id=".(int)$res['id']."\">delete</a>
            </td>";
            echo "</tr>";
        }
        ?>
        <tr>
            <td>
                <input form="userForm" type="text" name="nom" placeholder="nom"
                    value="<?= h($edit['nom'] ?? '') ?>" required>
            </td>
            <td>
                <input form="userForm" type="email" name="email" placeholder="email"
                    value="<?= h($edit['email'] ?? '') ?>" required>
            </td>
            <td>
                <select form="userForm" name="fonction">
                    <?php foreach ($roles as $r) { ?>
                        <option value="<?= $r ?>" <?= (($edit['fonction'] ?? '') === $r) ? 'selected' : '' ?>>
                            <?= $r ?>
                        </option>
                    <?php } ?>
                </select>
            </td>
            <td>
                <input form="userForm" type="password" name="pwd"
                    placeholder="<?= $edit && $edit['id'] ? 'vide = inchangé' : 'mot de passe' ?>"
                    <?= ($edit && $edit['id']) ? '' : 'required' ?>>
            </td>
            <td>
                <input form="userForm" type="submit" value="save / new">
            </td>
        </tr>
    </table>
</div>

</body>
</html>
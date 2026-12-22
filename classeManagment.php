<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once("includes/auth.php");
include("includes/db/connection.php");

function h($v){ return htmlspecialchars($v ?? '', ENT_QUOTES); }

// DELETE
if (($_GET['action'] ?? '') === 'delete') {
    $stm = $con->prepare("DELETE FROM classes WHERE libelle = ?");
    $stm->bind_param('s', $_GET['libelle']);
    $stm->execute();
    header("Location: classeManagment.php");
    exit;
}

// SAVE (insert if new, update if it exists, links are rewritten each time)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $libelle = trim($_POST['libelle']);
    $anne = $_POST['anne'];
    $mods = $_POST['modules'] ?? [];

    $stm = $con->prepare("SELECT libelle FROM classes WHERE libelle = ?");
    $stm->bind_param('s', $libelle);
    $stm->execute();
    $exists = $stm->get_result()->num_rows > 0;

    if (!$exists) {
        $stm = $con->prepare("INSERT INTO classes (libelle, anne) VALUES (?, ?)");
        $stm->bind_param('ss', $libelle, $anne);
        $stm->execute();
    } else {
        $stm = $con->prepare("UPDATE classes SET anne = ? WHERE libelle = ?");
        $stm->bind_param('ss', $anne, $libelle);
        $stm->execute();
    }

    $stm = $con->prepare("DELETE FROM classe_modules WHERE libelle = ?");
    $stm->bind_param('s', $libelle);
    $stm->execute();

    $stm = $con->prepare("INSERT INTO classe_modules (libelle, code) VALUES (?, ?)");
    foreach ($mods as $code) {
        $stm->bind_param('ss', $libelle, $code);
        $stm->execute();
    }
    header("Location: classeManagment.php");
    exit;
}

// LOAD for modify
$edit = null;
$editMods = [];
if (($_GET['action'] ?? '') === 'modify') {
    $stm = $con->prepare("SELECT libelle, anne FROM classes WHERE libelle = ?");
    $stm->bind_param('s', $_GET['libelle']);
    $stm->execute();
    $edit = $stm->get_result()->fetch_assoc();

    $stm = $con->prepare("SELECT code FROM classe_modules WHERE libelle = ?");
    $stm->bind_param('s', $_GET['libelle']);
    $stm->execute();
    $r = $stm->get_result();
    while ($row = $r->fetch_assoc()) $editMods[] = $row['code'];
}

// DATA FOR DISPLAY
$list = $con->query("
    SELECT c.libelle, c.anne, GROUP_CONCAT(m.libelle SEPARATOR ', ') AS modules
    FROM classes c
    LEFT JOIN classe_modules cm ON cm.libelle = c.libelle
    LEFT JOIN modules m ON m.code = cm.code
    GROUP BY c.libelle, c.anne
");
$allMods = $con->query("SELECT code, libelle FROM modules");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Classes</title>
    <link rel="stylesheet" href="styles/main.css">
    <link rel="stylesheet" href="styles/module.css">
</head>
<body>
<?php include("includes/sidebar.php"); ?>

<div class="container tittle-container">
    <h1 class="title">Class Manager</h1>
</div>

<div class="container table-container">
    <form id="classForm" action="" method="post"></form>
    <table>
        <tr>
            <th>classe</th><th>année</th><th>modules</th><th>action</th>
        </tr>
        <?php
        $i = 0;
        while ($res = $list->fetch_assoc()) {
            echo "<tr class=\"tr".($i++ % 2)."\">";
            echo "<td>".h($res['libelle'])."</td>";
            echo "<td>".h($res['anne'])."</td>";
            echo "<td>".h($res['modules'])."</td>";
            echo "<td>
                <a href=\"?action=modify&libelle=".urlencode($res['libelle'])."\">modify</a>
                <a href=\"?action=delete&libelle=".urlencode($res['libelle'])."\">delete</a>
            </td>";
            echo "</tr>";
        }
        ?>
        <tr>
            <td>
                <input form="classForm" type="text" name="libelle" placeholder="libelle"
                    value="<?= h($edit['libelle'] ?? '') ?>" <?= $edit ? 'readonly' : '' ?> required>
            </td>
            <td>
                <input form="classForm" type="date" name="anne"
                    value="<?= h($edit['anne'] ?? '') ?>" required>
            </td>
            <td>
                <?php while ($m = $allMods->fetch_assoc()) { ?>
                    <label>
                        <input form="classForm" type="checkbox" name="modules[]"
                            value="<?= h($m['code']) ?>"
                            <?= in_array($m['code'], $editMods) ? 'checked' : '' ?>>
                        <?= h($m['libelle']) ?>
                    </label>
                <?php } ?>
            </td>
            <td>
                <input form="classForm" type="submit" value="save / new">
            </td>
        </tr>
    </table>
</div>

</body>
</html>
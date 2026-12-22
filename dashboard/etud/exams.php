<?php
require_once("../../includes/auth.php");
require_once("../../includes/db/connection.php");
require_role(['etud']);

$user = current_user();

$scriptName = $_SERVER['SCRIPT_NAME'] ?? '/';
$segments = array_values(array_filter(explode('/', trim($scriptName, '/'))));
$appBase = $segments ? '/' . $segments[0] : '';

// Ensure exams table exists (with duration)
$con->query("
    CREATE TABLE IF NOT EXISTS exams (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        module_code VARCHAR(50) NOT NULL,
        prof_id INT NOT NULL,
        duration_min INT NOT NULL DEFAULT 30,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");
try { $con->query("ALTER TABLE exams ADD COLUMN duration_min INT NOT NULL DEFAULT 30 AFTER module_code"); } catch (Throwable $e) {}

// All published exams (visible to students)
$exams = $con->query("
    SELECT e.id, e.title, e.module_code, e.duration_min, m.libelle AS module_libelle, u.nom AS prof_nom, e.created_at
    FROM exams e
    LEFT JOIN modules m ON m.code = e.module_code
    LEFT JOIN users u ON u.id = e.prof_id
    ORDER BY e.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes examens - QCMEval</title>
    <link rel="stylesheet" href="../../styles/main.css">
</head>
<body>
<?php include("../../includes/sidebar.php"); ?>

<div class="container tittle-container">
    <h1 class="title">Examens disponibles</h1>
</div>

<div class="container table-container">
    <table>
        <tr>
            <th>Titre</th><th>Module</th><th>Professeur</th><th>Durée</th><th>Action</th>
        </tr>
        <?php $hasExams = false; while ($e = $exams->fetch_assoc()): $hasExams = true; ?>
            <tr>
                <td><?= htmlspecialchars($e['title']) ?></td>
                <td><?= htmlspecialchars($e['module_libelle'] ?? $e['module_code']) ?></td>
                <td><?= htmlspecialchars($e['prof_nom'] ?? '—') ?></td>
                <td><?= (int)$e['duration_min'] ?> min</td>
                <td>
                    <a href="<?= $appBase ?>/dashboard/etud/take_exam.php?id=<?= (int)$e['id'] ?>">Passer l'examen</a>
                </td>
            </tr>
        <?php endwhile; ?>
        <?php if (!$hasExams): ?>
            <tr><td colspan="5">Aucun examen disponible pour le moment.</td></tr>
        <?php endif; ?>
    </table>
</div>
</body>
</html>

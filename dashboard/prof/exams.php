<?php
require_once("../../includes/auth.php");
require_once("../../includes/db/connection.php");
require_role(['prof']);

$user = current_user();

// Ensure exams table exists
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
$con->query("
    CREATE TABLE IF NOT EXISTS exam_questions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        exam_id INT NOT NULL,
        question TEXT NOT NULL,
        points INT NOT NULL DEFAULT 1,
        sort_order INT NOT NULL DEFAULT 0,
        FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");
$con->query("
    CREATE TABLE IF NOT EXISTS exam_choices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        question_id INT NOT NULL,
        choice_text TEXT NOT NULL,
        is_correct TINYINT(1) NOT NULL DEFAULT 0,
        sort_order INT NOT NULL DEFAULT 0,
        FOREIGN KEY (question_id) REFERENCES exam_questions(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// ---- Create or update exam with QCM questions ----
$editExamId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['publish'])) {
    $title = trim($_POST['title']);
    $module_code = trim($_POST['module_code']);
    $duration = (int)($_POST['duration_min'] ?? 30);
    $questions = $_POST['question'] ?? [];
    $choices = $_POST['choice'] ?? [];
    $correct = $_POST['correct'] ?? [];

    if ($title === '' || $module_code === '' || empty($questions)) {
        $msg = "Titre, module et au moins une question sont obligatoires.";
    } else {
        $con->autocommit(FALSE);
        try {
            if ($editExamId > 0) {
                $chk = $con->prepare("SELECT id FROM exams WHERE id = ? AND prof_id = ?");
                $chk->bind_param('ii', $editExamId, $user['id']);
                $chk->execute();
                if ($chk->get_result()->num_rows === 0) {
                    throw new Exception("Examen introuvable.");
                }
                $stm = $con->prepare("UPDATE exams SET title = ?, module_code = ?, duration_min = ? WHERE id = ?");
                $stm->bind_param('ssii', $title, $module_code, $duration, $editExamId);
                $stm->execute();
                $examId = $editExamId;
                $con->query("DELETE FROM exam_choices WHERE question_id IN (SELECT id FROM exam_questions WHERE exam_id = $examId)");
                $con->query("DELETE FROM exam_questions WHERE exam_id = $examId");
            } else {
                $stm = $con->prepare("INSERT INTO exams (title, module_code, prof_id, duration_min) VALUES (?, ?, ?, ?)");
                $stm->bind_param('ssii', $title, $module_code, $user['id'], $duration);
                $stm->execute();
                $examId = $stm->insert_id;
            }

            foreach ($questions as $qIndex => $qText) {
                $qText = trim($qText);
                if ($qText === '') continue;
                $qstm = $con->prepare("INSERT INTO exam_questions (exam_id, question, sort_order) VALUES (?, ?, ?)");
                $qstm->bind_param('isi', $examId, $qText, $qIndex);
                $qstm->execute();
                $qId = $qstm->insert_id;

                $qChoices = $choices[$qIndex] ?? [];
                $qCorrect = $correct[$qIndex] ?? -1;
                foreach ($qChoices as $cIndex => $cText) {
                    $cText = trim($cText);
                    if ($cText === '') continue;
                    $isCorrect = (is_array($qCorrect) && isset($qCorrect[$cIndex])) ? 1 : 0;
                    $cstm = $con->prepare("INSERT INTO exam_choices (question_id, choice_text, is_correct, sort_order) VALUES (?, ?, ?, ?)");
                    $cstm->bind_param('isii', $qId, $cText, $isCorrect, $cIndex);
                    $cstm->execute();
                }
            }
            $con->commit();
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } catch (Throwable $e) {
            $con->rollback();
            $msg = "Erreur: " . $e->getMessage();
        } finally {
            $con->autocommit(TRUE);
        }
    }
}

// ---- Delete exam ----
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $con->prepare("DELETE FROM exams WHERE id = ? AND prof_id = ?")->bind_param('ii', $id, $user['id'])->execute();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// ---- Modules taught by this prof ----
$mods = $con->query("SELECT code, libelle FROM modules WHERE prof = {$user['id']}");

// ---- Exams published by this prof ----
$exams = $con->query("
    SELECT e.id, e.title, m.libelle AS module_libelle, e.duration_min, e.created_at
    FROM exams e
    LEFT JOIN modules m ON m.code = e.module_code
    WHERE e.prof_id = {$user['id']}
    ORDER BY e.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publier un examen - QCMEval</title>
    <link rel="stylesheet" href="../../styles/main.css">
    <style>
        .qcm-block { border:1px solid #ccc; padding:1rem; margin:1rem 0; border-radius:8px; background:#fafafa; }
        .qcm-block label.q-title { display:block; font-weight:bold; margin-bottom:.5rem; }
        .choice-row { display:flex; gap:.5rem; margin:.4rem 0; align-items:center; }
        .choice-row input[type="text"] { flex:1; }
        .rem-q { color:#c00; cursor:pointer; margin-left:.5rem; font-weight:bold; }
        .btn-add { color:#060; cursor:pointer; font-weight:bold; }
        .btn-submit{padding:.5rem 1rem;cursor:pointer;}
    </style>
</head>
<body>
<?php include("../../includes/sidebar.php"); ?>

<div class="container tittle-container">
    <h1 class="title">Publier un examen QCM</h1>
    <?php if ($msg) echo "<p class=\"cnx-res\">$msg</p>"; ?>
</div>

<div class="container table-container">
    <form method="post" action="" id="examForm">
        <div style="margin-bottom:1rem;">
            <label style="display:block;margin-bottom:.4rem;">Titre de l'examen</label>
            <input type="text" name="title" placeholder="Ex: Contrôle continu - Maths" required
                value="<?= htmlspecialchars($editExam['title'] ?? '') ?>">
        </div>
        <div style="margin-bottom:1rem;">
            <label style="display:block;margin-bottom:.4rem;">Module</label>
            <select name="module_code" required>
                <option value="">-- Choisir un module --</option>
                <?php
                $mods->data_seek(0);
                while ($m = $mods->fetch_assoc()):
                    $selected = ($editExam && $editExam['module_code'] === $m['code']) ? 'selected' : '';
                ?>
                    <option value="<?= htmlspecialchars($m['code']) ?>" <?= $selected ?>><?= htmlspecialchars($m['libelle']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div style="margin-bottom:1rem;">
            <label style="display:block;margin-bottom:.4rem;">Durée (minutes)</label>
            <input type="number" name="duration_min" value="<?= htmlspecialchars($editExam['duration_min'] ?? 30) ?>" min="1" required>
        </div>

        <h3 style="margin-top:1.5rem;">Questions QCM</h3>
        <div id="questionsContainer">
            <?php
            $editExam = null;
            $editQuestions = [];
            if (isset($_GET['edit'])) {
                $eid = (int)$_GET['edit'];
                $est = $con->prepare("SELECT * FROM exams WHERE id = ? AND prof_id = ?");
                $est->bind_param('ii', $eid, $user['id']);
                $est->execute();
                $editExam = $est->get_result()->fetch_assoc();
                if ($editExam) {
                    $qst = $con->prepare("SELECT * FROM exam_questions WHERE exam_id = ? ORDER BY sort_order");
                    $qst->bind_param('i', $eid);
                    $qst->execute();
                    $eqRes = $qst->get_result();
                    while ($eq = $eqRes->fetch_assoc()) {
                        $cst = $con->prepare("SELECT * FROM exam_choices WHERE question_id = ? ORDER BY sort_order");
                        $cst->bind_param('i', $eq['id']);
                        $cst->execute();
                        $choices = $cst->get_result()->fetch_all(MYSQLI_ASSOC);
                        $editQuestions[] = ['question' => $eq, 'choices' => $choices];
                    }
                }
            }
            if ($editQuestions): $qi = 0; foreach ($editQuestions as $eq): ?>
                <div class="qcm-block" data-qi="<?= $qi ?>">
                    <label class="q-title">Question <?= $qi + 1 ?></label>
                    <input type="text" name="question[<?= $qi ?>]" value="<?= htmlspecialchars($eq['question']['question']) ?>" required>
                    <div id="choices-<?= $qi ?>">
                        <?php $ci = 0; foreach ($eq['choices'] as $ch): ?>
                            <div class="choice-row">
                                <input type="radio" name="correct[<?= $qi ?>]" value="<?= $ci ?>" <?= ($ch['is_correct'] ? 'checked' : '') ?>>
                                <input type="text" name="choice[<?= $qi ?>][]" value="<?= htmlspecialchars($ch['choice_text']) ?>" required>
                                <span class="rem-q" onclick="this.parentElement.remove()">✕</span>
                            </div>
                        <?php $ci++; endforeach; ?>
                    </div>
                    <div class="choice-row">
                        <button type="button" class="btn-add" onclick="addChoice(<?= $qi ?>)">+ Ajouter un choix</button>
                        <span class="rem-q" onclick="removeQuestion(<?= $qi ?>)">Supprimer question</span>
                    </div>
                </div>
            <?php $qi++; endforeach;
            else: ?>
                <div class="qcm-block" data-qi="0">
                    <label class="q-title">Question 1</label>
                    <input type="text" name="question[0]" placeholder="Entrez la question" required>
                    <div id="choices-0"></div>
                    <div class="choice-row">
                        <button type="button" class="btn-add" onclick="addChoice(0)">+ Ajouter un choix (4 choix, 1 correct)</button>
                        <span class="rem-q" onclick="removeQuestion(0)">Supprimer question</span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <button type="button" class="btn-add" onclick="addQuestion()">+ Ajouter une question</button>
        <button type="submit" name="publish" class="btn-submit" style="margin-top:1rem;">Publier l'examen</button>
    </form>

    <h3 style="margin-top:2rem;">Examens publiés</h3>
    <table>
        <tr>
            <th>Titre</th><th>Module</th><th>Durée</th><th>Publié le</th><th>Action</th>
        </tr>
        <?php while ($e = $exams->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($e['title']) ?></td>
                <td><?= htmlspecialchars($e['module_libelle'] ?? $e['module_code']) ?></td>
                <td><?= (int)$e['duration_min'] ?> min</td>
                <td><?= htmlspecialchars($e['created_at']) ?></td>
                <td>
                    <a href="?edit=<?= (int)$e['id'] ?>">Modifier</a>
                    <a href="?delete=<?= (int)$e['id'] ?>" onclick="return confirm('Supprimer cet examen ?')">Supprimer</a>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
</div>

<script>
let qCount = <?= $editQuestions ? count($editQuestions) : 1 ?>;
function addQuestion() {
    const qi = qCount++;
    const block = document.createElement('div');
    block.className = 'qcm-block';
    block.setAttribute('data-qi', qi);
    block.innerHTML = `
        <label class="q-title">Question ${qi + 1}</label>
        <input type="text" name="question[${qi}]" placeholder="Entrez la question" required>
        <div id="choices-${qi}"></div>
        <div class="choice-row">
            <button type="button" class="btn-add" onclick="addChoice(${qi})">+ Ajouter un choix</button>
            <span class="rem-q" onclick="removeQuestion(${qi})">Supprimer question</span>
        </div>
    `;
    document.getElementById('questionsContainer').appendChild(block);
}
function removeQuestion(qi) {
    document.querySelector(`.qcm-block[data-qi="${qi}"]`).remove();
}
function addChoice(qi) {
    const container = document.getElementById(`choices-${qi}`);
    const ci = container.querySelectorAll('.choice-row').length;
    if (ci >= 4) { alert("Maximum 4 choix par question."); return; }
    const row = document.createElement('div');
    row.className = 'choice-row';
    row.innerHTML = `
        <input type="radio" name="correct[${qi}]" value="${ci}">
        <input type="text" name="choice[${qi}][]" placeholder="Choix ${ci + 1}" required>
        <span class="rem-q" onclick="this.parentElement.remove()">✕</span>
    `;
    container.appendChild(row);
}
</script>
</body>
</html>

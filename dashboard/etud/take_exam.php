<?php
require_once("../../includes/auth.php");
require_once("../../includes/db/connection.php");
require_role(['etud']);

$user = current_user();

$scriptName = $_SERVER['SCRIPT_NAME'] ?? '/';
$segments = array_values(array_filter(explode('/', trim($scriptName, '/'))));
$appBase = $segments ? '/' . $segments[0] : '';

try { $con->query("ALTER TABLE exams ADD COLUMN duration_min INT NOT NULL DEFAULT 30 AFTER module_code"); } catch (Throwable $e) {}

$examId = (int)($_GET['id'] ?? 0);
if ($examId <= 0) {
    header("Location: $appBase/dashboard/etud/exams.php");
    exit;
}

// Load exam
$est = $con->prepare("SELECT * FROM exams WHERE id = ?");
$est->bind_param('i', $examId);
$est->execute();
$exam = $est->get_result()->fetch_assoc();
if (!$exam) {
    header("Location: $appBase/dashboard/etud/exams.php");
    exit;
}

// Load questions with choices
$qst = $con->prepare("
    SELECT q.id, q.question, q.points, q.sort_order,
           c.id AS choice_id, c.choice_text, c.is_correct, c.sort_order AS c_sort
    FROM exam_questions q
    LEFT JOIN exam_choices c ON c.question_id = q.id
    WHERE q.exam_id = ?
    ORDER BY q.sort_order, c.sort_order
");
$qst->bind_param('i', $examId);
$qst->execute();
$res = $qst->get_result();

$questions = [];
while ($row = $res->fetch_assoc()) {
    $qId = $row['id'];
    if (!isset($questions[$qId])) {
        $questions[$qId] = [
            'id' => $qId,
            'question' => $row['question'],
            'points' => (int)$row['points'],
            'choices' => [],
        ];
    }
    if ($row['choice_id'] !== null) {
        $questions[$qId]['choices'][] = [
            'id' => $row['choice_id'],
            'text' => $row['choice_text'],
            'is_correct' => (int)$row['is_correct'],
        ];
    }
}
$questions = array_values($questions);

if (empty($questions)) {
    header("Location: $appBase/dashboard/etud/exams.php");
    exit;
}

// Check if already attempted
$ast = $con->prepare("SELECT id, score, finished_at FROM exam_attempts WHERE exam_id = ? AND student_id = ?");
$ast->bind_param('ii', $examId, $user['id']);
$ast->execute();
$existingAttempt = $ast->get_result()->fetch_assoc();

// ---- Submit answers ----
$result = null;
$score = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_exam']) && !$existingAttempt['finished_at']) {
    $answers = $_POST['answer'] ?? [];
    $score = 0;
    $details = [];

    foreach ($questions as $q) {
        $qId = $q['id'];
        $selectedChoiceId = isset($answers[$qId]) ? (int)$answers[$qId] : null;
        $correctChoice = null;
        foreach ($q['choices'] as $c) {
            if ($c['is_correct']) { $correctChoice = $c['id']; break; }
        }
        if ($selectedChoiceId === null) {
            $points = 0;
        } elseif ($selectedChoiceId === $correctChoice) {
            $points = $q['points'];
        } else {
            $points = -1;
        }
        $score += $points;
        $details[] = ['question_id' => $qId, 'choice_id' => $selectedChoiceId];
    }

    $con->autocommit(FALSE);
    try {
        if ($existingAttempt) {
            $ast2 = $con->prepare("UPDATE exam_attempts SET score = ?, finished_at = NOW() WHERE id = ?");
            $ast2->bind_param('ii', $score, $existingAttempt['id']);
            $ast2->execute();
            $attemptId = $existingAttempt['id'];
            $con->query("DELETE FROM exam_answers WHERE attempt_id = $attemptId");
        } else {
            $ast3 = $con->prepare("INSERT INTO exam_attempts (exam_id, student_id, score, finished_at) VALUES (?, ?, ?, NOW())");
            $ast3->bind_param('iii', $examId, $user['id'], $score);
            $ast3->execute();
            $attemptId = $ast3->insert_id;
        }
        foreach ($details as $d) {
            $ins = $con->prepare("INSERT INTO exam_answers (attempt_id, question_id, choice_id) VALUES (?, ?, ?)");
            $choiceId = $d['choice_id'] ?? null;
            $ins->bind_param('iii', $attemptId, $d['question_id'], $choiceId);
            $ins->execute();
        }
        $con->commit();
        header("Location: " . $_SERVER['PHP_SELF'] . "?id=$examId&result=1");
        exit;
    } catch (Throwable $e) {
        $con->rollback();
        $result = ['error' => $e->getMessage()];
    } finally {
        $con->autocommit(TRUE);
    }
}

if (isset($_GET['result']) && $existingAttempt) {
    $score = $existingAttempt['score'];
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($exam['title']) ?> - QCMEval</title>
    <link rel="stylesheet" href="../../styles/main.css">
</head>
<body>
<?php include("../../includes/sidebar.php"); ?>

<div class="container tittle-container">
    <h1 class="title"><?= htmlspecialchars($exam['title']) ?></h1>
    <p><strong>Module:</strong> <?= htmlspecialchars($exam['module_code']) ?> &nbsp;|&nbsp; <strong>Durée:</strong> <?= (int)$exam['duration_min'] ?> min</p>
</div>

<div class="container table-container">
<?php if ($existingAttempt && $existingAttempt['finished_at']): ?>
    <div style="border:1px solid #ccc; padding:1.5rem; margin:1rem 0; border-radius:8px; background:#fff; max-width:800px;">
        <h2>Résultat</h2>
        <p style="color:#c00; font-weight:bold;">Vous avez déjà passé cet examen.</p>
        <div style="border:2px solid #060; padding:1rem; border-radius:6px; background:#eef7ee; margin-top:1rem;">
            <p>Votre score: <span style="font-size:2rem; font-weight:bold; color:#060;"><?= (int)$existingAttempt['score'] ?></span> point(s)</p>
            <p>(+1 correct, -1 incorrect, 0 non répondu)</p>
        </div>
        <a href="<?= $appBase ?>/dashboard/etud/exams.php" class="btn-submit">Retour aux examens</a>
    </div>
<?php elseif ($result && isset($result['error'])): ?>
    <p class="cnx-res"><?= htmlspecialchars($result['error']) ?></p>
<?php elseif ($score !== null): ?>
    <div style="border:1px solid #ccc; padding:1.5rem; margin:1rem 0; border-radius:8px; background:#fff; max-width:800px;">
        <h2>Résultat</h2>
        <div style="border:2px solid #060; padding:1rem; border-radius:6px; background:#eef7ee; margin-top:1rem;">
            <p>Votre score: <span style="font-size:2rem; font-weight:bold; color:#060;"><?= (int)$score ?></span> point(s)</p>
            <p>(+1 correct, -1 incorrect, 0 non répondu)</p>
        </div>
        <a href="<?= $appBase ?>/dashboard/etud/exams.php" class="btn-submit">Retour aux examens</a>
    </div>
<?php else: ?>
    <div style="border:1px solid #ccc; padding:1.5rem; margin:1rem 0; border-radius:8px; background:#fff; max-width:800px;">
        <form method="post" action="" id="examForm">
            <div style="font-size:1.2rem; font-weight:bold; color:#c00; margin-bottom:1rem; text-align:center;">Temps restant: <span id="timeDisplay"><?= (int)$exam['duration_min'] * 60 ?></span>s</div>
            <input type="hidden" name="exam_id" value="<?= (int)$examId ?>">
            <?php foreach ($questions as $q): ?>
                <div style="border:1px solid #ddd; padding:1rem; margin:1rem 0; border-radius:6px; background:#fbfbfb;">
                    <div style="font-weight:bold; margin-bottom:.8rem; font-size:1.1rem;"><?= (array_search($q, $questions) + 1) ?>. <?= htmlspecialchars($q['question']) ?></div>
                    <?php foreach ($q['choices'] as $c): ?>
                        <label style="display:block; margin:.5rem 0; cursor:pointer;">
                            <input type="radio" name="answer[<?= $q['id'] ?>]" value="<?= $c['id'] ?>" style="margin-right:.5rem;">
                            <?= htmlspecialchars($c['text']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
            <button type="submit" name="submit_exam" style="padding:.6rem 1.2rem;cursor:pointer;background:#060;color:#fff;border:none;border-radius:4px;">Soumettre l'examen</button>
        </form>
    </div>

    <script>
        let timeLeft = <?= (int)$exam['duration_min'] * 60 ?>;
        const timerEl = document.getElementById('timeDisplay');
        const timerInterval = setInterval(() => {
            timeLeft--;
            const m = Math.floor(timeLeft / 60);
            const s = timeLeft % 60;
            timerEl.textContent = m.toString().padStart(2,'0') + ':' + s.toString().padStart(2,'0');
            if (timeLeft <= 0) {
                clearInterval(timerInterval);
                document.getElementById('examForm').submit();
            }
        }, 1000);
    </script>
<?php endif; ?>
</div>
</body>
</html>

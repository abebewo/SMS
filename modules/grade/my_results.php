<?php
require '../../includes/auth.php';
requireRole(['student']);
require '../../config/db.php';

$pageTitle = "My Results";
$asset_prefix = '../../assets/';

// Link logged-in user to student profile
$stmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

if (!$student) {
    $error = "Student profile not linked to your account. Contact admin.";
} else {
    $stmt = $pdo->prepare("SELECT subject, exam_type, score FROM grades WHERE student_id = ? ORDER BY subject, exam_type");
    $stmt->execute([$student['id']]);
    $grades = $stmt->fetchAll();
}

require '../../includes/header.php';
?>
<div class="card">
    <div class="card-header"><h2 class="card-title">📊 My Academic Results</h2></div>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php elseif (empty($grades)): ?>
        <div class="alert alert-warning">No results recorded yet.</div>
    <?php else: ?>
        <div class="table-container">
            <table class="table">
                <thead><tr><th>Subject</th><th>Exam Type</th><th>Score</th><th>Grade</th></tr></thead>
                <tbody>
                    <?php foreach ($grades as $g): 
                        $score = (float)$g['score'];
                        $letter = $score >= 90 ? 'A' : ($score >= 80 ? 'B' : ($score >= 70 ? 'C' : ($score >= 60 ? 'D' : 'F')));
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($g['subject']) ?></td>
                        <td><?= ucfirst($g['exam_type']) ?></td>
                        <td><?= $score ?>%</td>
                        <td><span style="font-weight:600; color: <?= $letter==='F'?'var(--danger)':'var(--success)' ?>"><?= $letter ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require '../../includes/footer.php'; ?>
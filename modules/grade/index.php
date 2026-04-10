<?php
/**
 * modules/grades/index.php
 * Teacher grade submission: Class → Subject → Exam Type → Bulk entry
 */
require '../../includes/auth.php';
requireRole(['admin', 'teacher']);
require '../../config/db.php';

$pageTitle = "Submit Grades";
$asset_prefix = '../../assets/';
$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// Available options
$subjects = ['Mathematics', 'Physics', 'Chemistry', 'Biology', 'English', 'History', 'Computer Science', 'Geography', 'Economics', 'Literature'];
$exam_types = [
    'quiz' => 'Quiz',
    'midterm' => 'Midterm Exam',
    'project' => 'Project',
    'final' => 'Final Exam'
];

// 🔹 Fetch classes (teachers see ONLY their assigned classes)
if ($role === 'admin') {
    $classes = $pdo->query("SELECT id, name FROM classes ORDER BY name ASC")->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT id, name FROM classes WHERE teacher_id = ? ORDER BY name ASC");
    $stmt->execute([$user_id]);
    $classes = $stmt->fetchAll();
}

// 🔹 Handle Grade Submission (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        setFlash('Invalid security token.', 'error');
    } else {
        $class_id   = $_POST['class_id'] ?? '';
        $subject    = $_POST['subject'] ?? '';
        $exam_type  = $_POST['exam_type'] ?? '';
        $scores     = $_POST['scores'] ?? [];

        if (empty($class_id) || empty($subject) || empty($exam_type)) {
            setFlash('Please select class, subject, and exam type.', 'error');
        } else {
            $pdo->beginTransaction();
            try {
                // Prepare upsert statement
                $upsert = $pdo->prepare("
                    INSERT INTO grades (student_id, subject, exam_type, score) 
                    VALUES (?, ?, ?, ?) 
                    ON DUPLICATE KEY UPDATE score = VALUES(score)
                ");

                $saved = 0;
                foreach ($scores as $student_id => $score) {
                    if ($score !== '' && is_numeric($score) && $score >= 0 && $score <= 100) {
                        $upsert->execute([$student_id, $subject, $exam_type, (float)$score]);
                        $saved++;
                    }
                }
                
                $pdo->commit();
                setFlash("✅ Saved $saved grade(s) successfully!", 'success');
            } catch (PDOException $e) {
                $pdo->rollBack();
                error_log("Grade Submission Error: " . $e->getMessage());
                setFlash('Failed to save grades. Check logs.', 'error');
            }
        }
    }
    // Post/Redirect/Get to prevent resubmission
    $query = http_build_query(array_filter([
        'class_id' => $_POST['class_id'] ?? '',
        'subject' => $_POST['subject'] ?? '',
        'exam_type' => $_POST['exam_type'] ?? ''
    ]));
    header("Location: index.php?$query");
    exit;
}

// 🔹 Fetch students & existing grades for display
$students = [];
$grade_map = [];
$class_id = $_GET['class_id'] ?? '';
$subject = $_GET['subject'] ?? '';
$exam_type = $_GET['exam_type'] ?? '';

if ($class_id) {
    $stmt = $pdo->prepare("SELECT id, full_name FROM students WHERE class_id = ? ORDER BY full_name ASC");
    $stmt->execute([$class_id]);
    $students = $stmt->fetchAll();

    if (!empty($students) && $subject && $exam_type) {
        $ids = array_column($students, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("
            SELECT student_id, score FROM grades 
            WHERE student_id IN ($placeholders) AND subject = ? AND exam_type = ?
        ");
        $stmt->execute([...$ids, $subject, $exam_type]);
        while ($row = $stmt->fetch()) {
            $grade_map[$row['student_id']] = $row['score'];
        }
    }
}

require '../../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">📝 Submit Student Grades</h2>
        <p style="color: var(--text-muted); margin-top: 0.5rem;">
            Role: <strong><?= ucfirst($role) ?></strong> 
            <?php if ($role === 'teacher'): ?>
                | Assigned Classes: <strong><?= count($classes) ?></strong>
            <?php endif; ?>
        </p>
    </div>

    <!-- Filter Form -->
    <form method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; padding: 1rem; background: var(--bg); border-radius: var(--radius);">
        <div class="form-group" style="margin: 0;">
            <label class="form-label">Class *</label>
            <select name="class_id" class="form-select" required>
                <option value="">Select Class...</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $class_id == $c['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin: 0;">
            <label class="form-label">Subject *</label>
            <select name="subject" class="form-select" required>
                <option value="">Select Subject...</option>
                <?php foreach ($subjects as $sub): ?>
                    <option value="<?= $sub ?>" <?= $subject === $sub ? 'selected' : '' ?>>
                        <?= $sub ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin: 0;">
            <label class="form-label">Exam Type *</label>
            <select name="exam_type" class="form-select" required>
                <option value="">Select Type...</option>
                <?php foreach ($exam_types as $key => $label): ?>
                    <option value="<?= $key ?>" <?= $exam_type === $key ? 'selected' : '' ?>>
                        <?= $label ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="display: flex; align-items: flex-end;">
            <button type="submit" class="btn btn-secondary" style="width: 100%;">🔍 Load Students</button>
        </div>
    </form>

    <!-- Grade Entry Table -->
    <?php if (!empty($students) && $subject && $exam_type): ?>
    <form method="POST" data-validate>
        <input type="hidden" name="class_id" value="<?= htmlspecialchars($class_id) ?>">
        <input type="hidden" name="subject" value="<?= htmlspecialchars($subject) ?>">
        <input type="hidden" name="exam_type" value="<?= htmlspecialchars($exam_type) ?>">
        
        <div style="margin-bottom: 1rem; padding: 0.75rem; background: #f8fafc; border-radius: var(--radius);">
            <strong>📊 Entering:</strong> 
            <?= htmlspecialchars($subject) ?> • <?= $exam_types[$exam_type] ?> • 
            <?= htmlspecialchars($classes[array_search($class_id, array_column($classes, 'id'))]['name'] ?? 'Class') ?>
        </div>

        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 10%;">#</th>
                        <th style="width: 50%;">Student Name</th>
                        <th style="width: 40%;">Score (0-100)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $index => $s): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= htmlspecialchars($s['full_name']) ?></td>
                        <td>
                            <input type="number" 
                                   name="scores[<?= $s['id'] ?>]" 
                                   class="form-input" 
                                   value="<?= htmlspecialchars($grade_map[$s['id']] ?? '') ?>" 
                                   min="0" max="100" step="0.01" 
                                   placeholder="Enter score"
                                   style="max-width: 150px;">
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php csrfField(); ?>
        <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
            <button type="submit" class="btn btn-primary">💾 Save All Grades</button>
            <a href="index.php" class="btn btn-secondary">↩️ Clear Selection</a>
        </div>
    </form>

    <?php elseif ($class_id && (!$subject || !$exam_type)): ?>
        <div class="alert alert-warning">Please select Subject and Exam Type to continue.</div>
    <?php elseif ($class_id && empty($students)): ?>
        <div class="alert alert-warning">No students found in this class.</div>
    <?php elseif (empty($classes)): ?>
        <div class="alert alert-warning">
            🚫 No classes assigned to your account.<br>
            <small>Contact the administrator to assign you to a class.</small>
        </div>
    <?php endif; ?>
</div>

<?php require '../../includes/footer.php'; ?>
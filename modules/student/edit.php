<?php
/**
 * modules/students/edit.php
 * Displays edit form & handles POST update.
 */
require '../../includes/auth.php';
requireRole(['admin']);
require '../../config/db.php';

$id = $_GET['id'] ?? null;
if (!$id || !is_numeric($id)) {
    setFlash('Invalid student ID.', 'error');
    header('Location: index.php');
    exit;
}

$pageTitle = "Edit Student";
$asset_prefix = '../../assets/';
$error = '';

// Fetch student
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch();
if (!$student) {
    setFlash('Student not found.', 'error');
    header('Location: index.php');
    exit;
}

// Fetch classes for dropdown
$classes = $pdo->query("SELECT id, name FROM classes ORDER BY name ASC")->fetchAll();

// Handle POST update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $full_name = trim($_POST['full_name'] ?? '');
        $dob       = !empty($_POST['dob']) ? $_POST['dob'] : null;
        $gender    = !empty($_POST['gender']) ? $_POST['gender'] : null;
        $class_id  = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;

        if (empty($full_name)) {
            $error = 'Full name is required.';
        } else {
            try {
                $upd = $pdo->prepare("UPDATE students SET full_name=?, dob=?, gender=?, class_id=? WHERE id=?");
                $upd->execute([$full_name, $dob, $gender, $class_id, $id]);
                setFlash('Student updated successfully!', 'success');
                header('Location: index.php');
                exit;
            } catch (PDOException $e) {
                $error = 'Update failed. Please try again.';
                error_log("Student Edit Error: " . $e->getMessage());
            }
        }
    } else {
        $error = 'Invalid security token.';
    }
}

require '../../includes/header.php';
?>
<div class="card" style="max-width: 600px; margin: 0 auto;">
    <div class="card-header"><h2 class="card-title">✏️ Edit: <?= htmlspecialchars($student['full_name']) ?></h2></div>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST" action="?id=<?= $id ?>" data-validate>
        <div class="form-group">
            <label class="form-label">Full Name *</label>
            <input type="text" name="full_name" class="form-input" value="<?= htmlspecialchars($student['full_name']) ?>" required maxlength="100">
        </div>
        <div class="form-group">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="dob" class="form-input" value="<?= htmlspecialchars($student['dob'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Gender</label>
            <select name="gender" class="form-select">
                <option value="">Select...</option>
                <option value="M" <?= $student['gender'] === 'M' ? 'selected' : '' ?>>Male</option>
                <option value="F" <?= $student['gender'] === 'F' ? 'selected' : '' ?>>Female</option>
                <option value="Other" <?= $student['gender'] === 'Other' ? 'selected' : '' ?>>Other</option>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Class</label>
            <select name="class_id" class="form-select">
                <option value="">Unassigned</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $student['class_id'] == $c['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php csrfField(); ?>
        <button type="submit" class="btn btn-primary">Update Student</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
<?php require '../../includes/footer.php'; ?>
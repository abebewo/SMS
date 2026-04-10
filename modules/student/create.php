<?php
/**
 * modules/students/create.php
 * Admin-only student creation form.
 */
require '../../includes/auth.php';
requireRole(['admin']);
require '../../config/db.php';

$pageTitle = "Add Student";
$asset_prefix = '../../assets/';

// Fetch classes for dropdown
$classes = $pdo->query("SELECT id, name FROM classes ORDER BY name ASC")->fetchAll();

require '../../includes/header.php';
?>
<div class="card" style="max-width: 600px; margin: 0 auto;">
    <div class="card-header"><h2 class="card-title">➕ Add New Student</h2></div>
    <form method="POST" action="store.php" data-validate>
        <div class="form-group">
            <label class="form-label">Full Name *</label>
            <input type="text" name="full_name" class="form-input" required maxlength="100" placeholder="e.g., John Doe">
        </div>
        <div class="form-group">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="dob" class="form-input">
        </div>
        <div class="form-group">
            <label class="form-label">Gender</label>
            <select name="gender" class="form-select">
                <option value="">Select...</option>
                <option value="M">Male</option>
                <option value="F">Female</option>
                <option value="Other">Other</option>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Class</label>
            <select name="class_id" class="form-select">
                <option value="">Unassigned</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php csrfField(); ?>
        <button type="submit" class="btn btn-primary">Create Student</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
<?php require '../../includes/footer.php'; ?>
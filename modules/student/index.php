<?php
/**
 * modules/students/index.php
 * Lists students with search, pagination-ready structure, and action buttons.
 */
require '../../includes/auth.php';
requireRole(['admin', 'teacher']);
require '../../config/db.php';

$pageTitle = "Manage Students";
$asset_prefix = '../../assets/';

$search = $_GET['q'] ?? '';
$sql = "SELECT s.id, s.full_name, s.dob, s.gender, c.name as class_name 
        FROM students s 
        LEFT JOIN classes c ON s.class_id = c.id";
$params = [];
if ($search) {
    $sql .= " WHERE s.full_name LIKE ?";
    $params[] = "%$search%";
}
$sql .= " ORDER BY s.full_name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

require '../../includes/header.php';
?>
<div class="card">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
        <h2 class="card-title">👨‍🎓 Student Directory</h2>
        <a href="create.php" class="btn btn-primary">+ Add Student</a>
    </div>

    <form method="GET" style="margin-bottom:1rem;">
        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search by name..." class="form-input" style="max-width:300px;">
    </form>

    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>DOB</th>
                    <th>Gender</th>
                    <th>Class</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                    <tr><td colspan="6" style="text-align:center;">No students found.</td></tr>
                <?php else: ?>
                    <?php foreach ($students as $s): ?>
                    <tr>
                        <td><?= $s['id'] ?></td>
                        <td><?= htmlspecialchars($s['full_name']) ?></td>
                        <td><?= $s['dob'] ?: '-' ?></td>
                        <td><?= $s['gender'] ?: '-' ?></td>
                        <td><?= htmlspecialchars($s['class_name'] ?? 'Unassigned') ?></td>
                        <td>
                            <a href="edit.php?id=<?= $s['id'] ?>" class="btn btn-sm">Edit</a>
                            <button class="btn btn-sm btn-danger btn-delete" data-id="<?= $s['id'] ?>" data-url="delete.php">Delete</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require '../../includes/footer.php'; ?>
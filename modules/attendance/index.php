<?php
/**
 * modules/attendance/index.php
 * Attendance tracking grid with date/class filters, bulk save, and upsert logic.
 */
require '../../includes/auth.php';
requireRole(['admin', 'teacher']);
require '../../config/db.php';

$pageTitle = "Attendance Tracker";
$asset_prefix = '../../assets/';

// 1. Date & Class Filter Handling
$date = $_GET['date'] ?? date('Y-m-d');
$class_id = $_GET['class_id'] ?? '';

$dateObj = DateTime::createFromFormat('Y-m-d', $date);
if (!$dateObj) {
    $date = date('Y-m-d');
}

// 2. Fetch Students (filtered by class if selected)
$sql = "SELECT s.id, s.full_name, c.name as class_name 
        FROM students s 
        LEFT JOIN classes c ON s.class_id = c.id";
$params = [];
if ($class_id) {
    $sql .= " WHERE s.class_id = ?";
    $params[] = $class_id;
}
$sql .= " ORDER BY c.name ASC, s.full_name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

// 3. Fetch Existing Attendance for Selected Date
$att_sql = "SELECT student_id, status FROM attendance WHERE date = ?";
$att_params = [$date];
if ($class_id) {
    $att_sql .= " AND student_id IN (SELECT id FROM students WHERE class_id = ?)";
    $att_params[] = $class_id;
}
$att_stmt = $pdo->prepare($att_sql);
$att_stmt->execute($att_params);
$attendance_map = [];
while ($row = $att_stmt->fetch()) {
    $attendance_map[$row['student_id']] = $row['status'];
}

// 4. Handle Form Submission (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        setFlash('Invalid security token.', 'error');
    } else {
        $statuses = $_POST['status'] ?? [];
        try {
            $pdo->beginTransaction();
            
            // Upsert query: inserts new or updates existing attendance record
            $upsert = $pdo->prepare("
                INSERT INTO attendance (student_id, date, status) 
                VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE status = VALUES(status)
            ");
            
            foreach ($students as $s) {
                $status = $statuses[$s['id']] ?? 'absent';
                if (!in_array($status, ['present', 'absent', 'late'])) {
                    $status = 'absent'; // Fallback
                }
                $upsert->execute([$s['id'], $date, $status]);
            }
            
            $pdo->commit();
            setFlash('Attendance saved successfully!', 'success');
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Attendance Save Error: " . $e->getMessage());
            setFlash('Failed to save attendance. Check logs.', 'error');
        }
    }
    // Post/Redirect/Get pattern to prevent resubmission
    header("Location: index.php?date=" . urlencode($date) . "&class_id=" . urlencode($class_id));
    exit;
}

// 5. Load Classes for Filter Dropdown
$classes = $pdo->query("SELECT id, name FROM classes ORDER BY name ASC")->fetchAll();
require '../../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">📅 Attendance Tracker</h2>
    </div>

    <!-- Filters -->
    <form method="GET" class="table-container" style="box-shadow:none; border:none; padding:1rem 1.5rem; background:transparent; margin-bottom:1.5rem; display:flex; gap:1rem; flex-wrap:wrap; align-items:flex-end;">
        <div class="form-group" style="margin-bottom:0; min-width:200px;">
            <label class="form-label">Date</label>
            <input type="date" name="date" value="<?= htmlspecialchars($date) ?>" class="form-input">
        </div>
        <div class="form-group" style="margin-bottom:0; min-width:200px;">
            <label class="form-label">Class (Optional)</label>
            <select name="class_id" class="form-select">
                <option value="">All Classes</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $class_id == $c['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">🔍 Filter</button>
    </form>

    <!-- Attendance Form -->
    <form method="POST" data-validate>
        <input type="hidden" name="attendance_date" value="<?= htmlspecialchars($date) ?>">
        
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width:10%;">#</th>
                        <th style="width:35%;">Student Name</th>
                        <th style="width:25%;">Class</th>
                        <th style="width:30%;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr><td colspan="4" style="text-align:center;">No students found for selected filters.</td></tr>
                    <?php else: ?>
                        <?php foreach ($students as $index => $s): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= htmlspecialchars($s['full_name']) ?></td>
                            <td><?= htmlspecialchars($s['class_name'] ?? 'Unassigned') ?></td>
                            <td>
                                <select name="status[<?= $s['id'] ?>]" class="form-select" style="max-width:150px;">
                                    <option value="present" <?= ($attendance_map[$s['id']] ?? 'absent') === 'present' ? 'selected' : '' ?>>✅ Present</option>
                                    <option value="absent" <?= ($attendance_map[$s['id']] ?? 'absent') === 'absent' ? 'selected' : '' ?>>❌ Absent</option>
                                    <option value="late" <?= ($attendance_map[$s['id']] ?? 'absent') === 'late' ? 'selected' : '' ?>>⏰ Late</option>
                                </select>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php csrfField(); ?>
        <div style="margin-top:1.5rem; display:flex; gap:1rem;">
            <button type="submit" class="btn btn-primary">💾 Save Attendance</button>
            <a href="index.php" class="btn btn-secondary">↩️ Reset Filters</a>
        </div>
    </form>
</div>

<?php require '../../includes/footer.php'; ?>
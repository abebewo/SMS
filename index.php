<?php
/**
 * student-management/index.php
 * Main Dashboard with role-aware content
 */

require 'includes/auth.php'; // Session guard
require 'config/db.php';

$pageTitle = 'Dashboard';
$asset_prefix = 'assets/';

// ✅ DEFINE ROLE HERE (BEFORE ANY OUTPUT)
$role = $_SESSION['role'] ?? 'student';

// Fetch stats...
$stats = ['students' => 0, 'classes' => 0, 'attendance_today' => 0, 'teachers' => 0, 'my_grades' => 0];

try {
    if ($role !== 'student') {
        $stats['students'] = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
        $stats['classes']  = $pdo->query("SELECT COUNT(*) FROM classes")->fetchColumn();
        $stmt = $pdo->query("SELECT COUNT(*) FROM attendance WHERE date = CURDATE()");
        $stats['attendance_today'] = $stmt->fetchColumn();
        
        if ($role === 'admin') {
            $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'");
            $stats['teachers'] = $stmt->fetchColumn();
        }
    }

    if ($role === 'student') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM grades WHERE student_id = (SELECT id FROM students WHERE user_id = ? LIMIT 1)");
        $stmt->execute([$_SESSION['user_id']]);
        $stats['my_grades'] = $stmt->fetchColumn();
    }
} catch (PDOException $e) {
    error_log("Dashboard Stats Error: " . $e->getMessage());
}

// Recent activity
$recent_activity = [];
if ($role !== 'student') {
    $stmt = $pdo->query("SELECT a.date, a.status, s.full_name FROM attendance a JOIN students s ON a.student_id = s.id ORDER BY a.date DESC, a.id DESC LIMIT 5");
    $recent_activity = $stmt->fetchAll();
}

require 'includes/header.php';
?>

<!-- Welcome Banner -->
<div class="card" style="margin-bottom: 1.5rem;">
    <h2 style="margin-bottom: 0.5rem;">👋 Welcome back, <?= htmlspecialchars($_SESSION['username']) ?>!</h2>
    <p style="color: var(--text-muted);">
        Role: <strong><?= ucfirst($role) ?></strong> | Today: <?= date('l, F j, Y') ?>
    </p>
</div>

<!-- Stats Grid -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <?php if ($role !== 'student'): ?>
        <div class="card" style="margin-bottom:0; text-align:center;">
            <h3 style="font-size:2rem; margin-bottom:0.25rem; color:var(--primary);"><?= number_format($stats['students']) ?></h3>
            <p style="color:var(--text-muted); font-size:0.9rem;">Total Students</p>
        </div>
        <div class="card" style="margin-bottom:0; text-align:center;">
            <h3 style="font-size:2rem; margin-bottom:0.25rem; color:var(--success);"><?= number_format($stats['classes']) ?></h3>
            <p style="color:var(--text-muted); font-size:0.9rem;">Active Classes</p>
        </div>
        <div class="card" style="margin-bottom:0; text-align:center;">
            <h3 style="font-size:2rem; margin-bottom:0.25rem; color:var(--warning);"><?= number_format($stats['attendance_today']) ?></h3>
            <p style="color:var(--text-muted); font-size:0.9rem;">Marked Today</p>
        </div>
        <?php if ($role === 'admin'): ?>
        <div class="card" style="margin-bottom:0; text-align:center;">
            <h3 style="font-size:2rem; margin-bottom:0.25rem; color:var(--secondary);"><?= number_format($stats['teachers']) ?></h3>
            <p style="color:var(--text-muted); font-size:0.9rem;">Teachers</p>
        </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="card" style="margin-bottom:0; text-align:center; width:100%;">
            <h3 style="font-size:2rem; margin-bottom:0.25rem; color:var(--primary);"><?= number_format($stats['my_grades']) ?></h3>
            <p style="color:var(--text-muted); font-size:0.9rem;">Grades Recorded</p>
        </div>
    <?php endif; ?>
</div>

<!-- Quick Actions -->
<div class="card">
    <h3 class="card-title">⚡ Quick Actions</h3>
    <div style="display:flex; flex-wrap:wrap; gap:0.75rem; margin-top:1rem;">
        <?php if ($role === 'admin'): ?>
            <a href="modules/admin/users.php" class="btn btn-primary">👥 Manage Users</a>
            <a href="modules/students/index.php" class="btn btn-secondary">📚 Manage Students</a>
            <a href="modules/attendance/index.php" class="btn btn-secondary">📅 Attendance</a>
        <?php elseif ($role === 'teacher'): ?>
            <a href="modules/grades/index.php" class="btn btn-primary">📝 Submit Grades</a>
            <a href="modules/attendance/index.php" class="btn btn-secondary">📅 Mark Attendance</a>
        <?php else: ?>
            <a href="modules/grades/my_results.php" class="btn btn-primary">📊 View My Results</a>
        <?php endif; ?>
    </div>
</div>

<!-- Recent Activity -->
<?php if (!empty($recent_activity)): ?>
<div class="card" style="margin-top:1.5rem;">
    <h3 class="card-title">📝 Recent Attendance</h3>
    <div class="table-container" style="margin-top:1rem;">
        <table class="table">
            <thead><tr><th>Date</th><th>Student</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($recent_activity as $act): 
                    $statusStyle = match($act['status']) {
                        'present' => 'background:#dcfce7; color:#166534;',
                        'absent'  => 'background:#fee2e2; color:#991b1b;',
                        'late'    => 'background:#fef3c7; color:#92400e;',
                        default   => 'background:#f1f5f9; color:#475569;'
                    };
                ?>
                <tr>
                    <td><?= htmlspecialchars($act['date']) ?></td>
                    <td><?= htmlspecialchars($act['full_name']) ?></td>
                    <td><span style="padding:0.25rem 0.5rem; border-radius:9999px; font-size:0.85rem; font-weight:500; <?= $statusStyle ?>"><?= ucfirst($act['status']) ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
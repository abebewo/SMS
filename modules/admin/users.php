<?php
/**
 * modules/admin/users.php
 * Admin-only user management: Create accounts, view credentials, reset passwords.
 * Students & teachers CANNOT register themselves.
 */
require '../../includes/auth.php';
requireRole(['admin']);
require '../../config/db.php';

$pageTitle = "User Management";
$asset_prefix = '../../assets/';
$success = '';
$error = '';

// 🔹 HANDLE ACCOUNT CREATION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid security token.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $role     = $_POST['role'] ?? 'student';
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($email) || empty($password)) {
            $error = 'All fields are required.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif (!in_array($role, ['student', 'teacher'])) {
            $error = 'Invalid role selected.';
        } else {
            try {
                $check = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                $check->execute([$username, $email]);
                if ($check->fetch()) {
                    $error = 'Username or email already exists.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$username, $email, $hash, $role]);
                    
                    // ✅ Show credentials clearly for admin to copy/give to user
                    $success = "✅ Account Created!<br>
                                👤 Username: <strong>" . htmlspecialchars($username) . "</strong><br>
                                🔑 Password: <strong>" . htmlspecialchars($password) . "</strong><br>
                                🎭 Role: <strong>" . ucfirst($role) . "</strong><br>
                                <small style='color:var(--text-muted);'>⚠️ Give these credentials to the user. Passwords are encrypted and cannot be recovered.</small>";
                }
            } catch (PDOException $e) {
                error_log("User Creation Error: " . $e->getMessage());
                $error = 'Database error. Check logs.';
            }
        }
    }
}

// 🔹 HANDLE PASSWORD RESET
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid security token.';
    } else {
        $user_id = $_POST['user_id'] ?? 0;
        $new_pass = $_POST['new_password'] ?? '';
        if ($user_id && strlen($new_pass) >= 6) {
            $hash = password_hash($new_pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$hash, $user_id]);
            $success = "🔑 Password reset successfully for user ID #$user_id. New password: <strong>" . htmlspecialchars($new_pass) . "</strong>";
        } else {
            $error = 'Invalid user or password too short.';
        }
    }
}

// Fetch all users
$users = $pdo->query("SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC")->fetchAll();

require '../../includes/header.php';
?>

<div class="card">
    <div class="card-header"><h2 class="card-title">👥 User Management</h2></div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- ➕ CREATE USER FORM -->
    <form method="POST" action="" data-validate style="margin-bottom: 2rem; padding: 1.5rem; background: var(--bg); border-radius: var(--radius);">
        <h3 style="margin-bottom: 1rem; font-size: 1.1rem;">➕ Create New Account</h3>
        <input type="hidden" name="action" value="create">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
            <div class="form-group" style="margin:0;">
                <label class="form-label">Username *</label>
                <input type="text" name="username" class="form-input" required maxlength="50" placeholder="e.g., student_01">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Email *</label>
                <input type="email" name="email" class="form-input" required placeholder="name@school.com">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Role *</label>
                <select name="role" class="form-select" required>
                    <option value="student">Student</option>
                    <option value="teacher">Teacher</option>
                </select>
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Set Password *</label>
                <input type="password" name="password" class="form-input" required minlength="6" placeholder="Min 6 characters">
            </div>
        </div>
        <?php csrfField(); ?>
        <button type="submit" class="btn btn-primary" style="margin-top: 1rem;">Create Account</button>
    </form>

    <!-- 📋 EXISTING USERS TABLE -->
    <h3 style="margin-bottom: 1rem; font-size: 1.1rem;">📋 Registered Users (<?= count($users) ?>)</h3>
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="6" style="text-align:center; padding: 2rem;">No users created yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= $u['id'] ?></td>
                        <td><?= htmlspecialchars($u['username']) ?></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td>
                            <span style="padding:0.25rem 0.5rem; border-radius:9999px; font-size:0.85rem; font-weight:500; 
                                background: <?= $u['role']==='admin'?'#dbeafe':($u['role']==='teacher'?'#dcfce7':'#f1f5f9') ?>;
                                color: <?= $u['role']==='admin'?'#1e40af':($u['role']==='teacher'?'#166534':'#475569') ?>;">
                                <?= ucfirst($u['role']) ?>
                            </span>
                        </td>
                        <td><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                        <td>
                            <button class="btn btn-sm" onclick="document.getElementById('reset-<?= $u['id'] ?>').style.display='block'">Reset Password</button>
                            <div id="reset-<?= $u['id'] ?>" style="display:none; margin-top:0.5rem; padding:0.5rem; background:#f8fafc; border-radius:4px;">
                                <form method="POST" style="display:flex; gap:0.5rem;">
                                    <input type="hidden" name="action" value="reset">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <input type="password" name="new_password" class="form-input" placeholder="New password" required minlength="6" style="flex:1; padding:0.3rem;">
                                    <?php csrfField(); ?>
                                    <button type="submit" class="btn btn-sm btn-primary">Save</button>
                                    <button type="button" class="btn btn-sm btn-secondary" onclick="this.parentElement.parentElement.style.display='none'">Cancel</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require '../../includes/footer.php'; ?>
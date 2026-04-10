<?php
/**
 * includes/header.php
 * 
 * Reusable HTML head, navigation bar, and alert container.
 * Expects: $pageTitle (string) - Sets browser tab title
 * Expects: $asset_prefix (string, optional) - Relative path to assets/ folder
 */

// Default asset path (adjust if including from nested directories like modules/students/)
$asset_prefix = $asset_prefix ?? 'assets/';
$pageTitle = $pageTitle ?? 'Dashboard';
$userRole = $_SESSION['role'] ?? 'student';
$username = $_SESSION['username'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title><?= htmlspecialchars($pageTitle) ?> | SchoolMS</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="<?= $asset_prefix ?>css/style.css">
</head>
<body>
    <header class="header">
        <div class="container nav">
            <a href="../index.php" class="nav-brand">🏫 SchoolMS</a>
            
            <nav class="nav-links">
                <?php if ($userRole === 'admin'): ?>
                    <a href="../index.php" class="nav-link">Dashboard</a>
                    <a href="students/index.php" class="nav-link">Students</a>
                    <a href="../modules/teachers/index.php" class="nav-link">Teachers</a>
                <?php elseif ($userRole === 'teacher'): ?>
                    <a href="../index.php" class="nav-link">Dashboard</a>
                    <a href="attendance/index.php" class="nav-link">Attendance</a>
                    <a href="grades/index.php" class="nav-link">Grades</a>
                <?php else: ?>
                    <a href="../index.php" class="nav-link">Dashboard</a>
                    <a href="grades/view.php" class="nav-link">My Grades</a>
                <?php endif; ?>
            </nav>

            <div class="nav-user">
                <span>👤 <?= htmlspecialchars($username) ?> <small>(<?= htmlspecialchars(ucfirst($userRole)) ?>)</small></span>
                <a href="../modules/auth/logout.php" class="btn btn-sm btn-secondary btn-logout">Logout</a>
            </div>
        </div>
    </header>

    <main class="container">
        <?php
        // Display flash messages (auto-cleared after display)
        if (isset($_SESSION['flash_message'])): ?>
            <div class="alert alert-<?= htmlspecialchars($_SESSION['flash_type'] ?? 'success') ?>">
                <?= htmlspecialchars($_SESSION['flash_message']) ?>
            </div>
            <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
        <?php endif; ?>
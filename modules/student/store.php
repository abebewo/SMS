<?php
/**
 * modules/students/store.php
 * Handles POST from create.php. Inserts into DB.
 */
require '../../includes/auth.php';
requireRole(['admin']);
require '../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    setFlash('Invalid security token.', 'error');
    header('Location: create.php');
    exit;
}

$full_name = trim($_POST['full_name'] ?? '');
$dob       = !empty($_POST['dob']) ? $_POST['dob'] : null;
$gender    = !empty($_POST['gender']) ? $_POST['gender'] : null;
$class_id  = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;

if (empty($full_name)) {
    setFlash('Full name is required.', 'error');
    header('Location: create.php');
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO students (full_name, dob, gender, class_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$full_name, $dob, $gender, $class_id]);
    setFlash('Student added successfully!', 'success');
} catch (PDOException $e) {
    error_log("Student Store Error: " . $e->getMessage());
    setFlash('Failed to add student. Check logs.', 'error');
}

header('Location: index.php');
exit;
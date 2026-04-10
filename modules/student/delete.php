<?php
/**
 * modules/students/delete.php
 * AJAX delete handler (JSON response) matching assets/js/app.js
 */
require '../../includes/auth.php';
requireRole(['admin']);
require '../../config/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit;
}

$id = $_POST['id'] ?? null;
if (!$id || !is_numeric($id)) {
    echo json_encode(['success' => false, 'message' => 'Invalid student ID.']);
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
    $stmt->execute([$id]);
    
    echo json_encode(['success' => $stmt->rowCount() > 0, 'message' => 'Student deleted successfully.']);
} catch (PDOException $e) {
    error_log("Student Delete Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error during deletion.']);
}
exit;
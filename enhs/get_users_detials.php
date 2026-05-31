<?php
require_once 'config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    http_response_code(403);
    exit();
}

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'No ID provided']);
    exit();
}

$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT id, username, email, full_name, user_type, status FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($user ?: ['error' => 'User not found']);
?>
<?php
require_once 'config.php';

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'No ID provided']);
    exit();
}

$book_id = $_GET['id'];
$stmt = $pdo->prepare("SELECT id, title, available_quantity FROM books WHERE id = ? OR isbn = ?");
$stmt->execute([$book_id, $book_id]);
$book = $stmt->fetch();

if ($book && $book['available_quantity'] > 0) {
    echo json_encode(['success' => true, 'title' => $book['title'], 'available' => $book['available_quantity']]);
} else {
    echo json_encode(['success' => false, 'message' => 'Book not found or not available']);
}
?>
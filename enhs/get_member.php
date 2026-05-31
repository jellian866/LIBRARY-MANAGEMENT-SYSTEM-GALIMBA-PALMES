<?php
require_once 'config.php';

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false]);
    exit();
}

$member_id = $_GET['id'];
$stmt = $pdo->prepare("SELECT id, full_name, member_type, status FROM members WHERE member_id = ?");
$stmt->execute([$member_id]);
$member = $stmt->fetch();

if ($member && $member['status'] == 'active') {
    echo json_encode(['success' => true, 'name' => $member['full_name'], 'type' => $member['member_type'], 'id' => $member['id']]);
} else {
    echo json_encode(['success' => false, 'message' => 'Member not found or inactive']);
}
?>
<?php
require 'db.php';
$data = json_decode(file_get_contents('php://input'), true);
$user_id = intval($data['user_id'] ?? 0);
$avatar_url = $data['avatar_url'] ?? '';

if (!$user_id || !$avatar_url) {
    http_response_code(400);
    echo json_encode(['error' => '缺少使用者或圖片資料']);
    exit();
}

$stmt = $conn->prepare("UPDATE users SET avatar_url = ? WHERE id = ?");
$stmt->bind_param("si", $avatar_url, $user_id);
$stmt->execute();

echo json_encode(['success' => true, 'avatar_url' => $avatar_url]);
?>
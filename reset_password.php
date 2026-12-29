<?php
require 'db.php';
$data = json_decode(file_get_contents('php://input'), true);
$username = trim($data['username'] ?? '');
$new_password = $data['new_password'] ?? '';

if (!$username || !$new_password) {
    http_response_code(400);
    echo json_encode(['error' => '請輸入帳號與新密碼']);
    exit();
}

$hash = password_hash($new_password, PASSWORD_DEFAULT);
$stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE username = ?");
$stmt->bind_param("ss", $hash, $username);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo json_encode(['success' => true, 'message' => '密碼已更新']);
} else {
    http_response_code(404);
    echo json_encode(['error' => '找不到此帳號或密碼相同']);
}
?>
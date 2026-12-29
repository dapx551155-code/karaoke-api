<?php
require 'db.php';

$data = json_decode(file_get_contents("php://input"), true);
$username = trim($data['username'] ?? '');
$password = $data['password'] ?? '';

if (empty($username) || empty($password)) {
    http_response_code(400);
    echo json_encode(["error" => "請輸入帳號與密碼"]);
    exit();
}

$stmt = $conn->prepare("SELECT id, username, password_hash, avatar_url FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if ($user && password_verify($password, $user['password_hash'])) {
    echo json_encode([
        "success" => true,
        "user_id" => (int)$user['id'],
        "username" => $user['username'],
        'avatar_url' => $user['avatar_url'] ?? ''
    ], JSON_UNESCAPED_UNICODE);
} else {
    http_response_code(401);
    echo json_encode(["error" => "帳號或密碼錯誤"]);
}
?>
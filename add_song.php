<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

$title = trim($data['title'] ?? '');
$artist = trim($data['artist'] ?? '');
$language = strtoupper(trim($data['language'] ?? 'ZH'));

if ($title === '' || $artist === '') {
    http_response_code(400);
    echo json_encode(["error" => "歌名和歌手為必填欄位"]);
    exit();
}

if ($language !== 'ZH' && $language !== 'EN') {
    $language = 'ZH';
}

// 檢查歌庫是否已經有相同歌名與歌手（避免重複）
$check = $conn->prepare("SELECT id, title, artist, language FROM songs WHERE title = ? AND artist = ? LIMIT 1");
$check->bind_param("ss", $title, $artist);
$check->execute();
$existing = $check->get_result()->fetch_assoc();
$check->close();

if ($existing) {
    echo json_encode($existing);
    exit();
}

// 新增至 songs 資料表
$stmt = $conn->prepare("INSERT INTO songs (title, artist, language) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $title, $artist, $language);

if ($stmt->execute()) {
    $newId = $conn->insert_id;
    echo json_encode([
        "id" => $newId,
        "title" => $title,
        "artist" => $artist,
        "language" => $language
    ]);
} else {
    http_response_code(500);
    echo json_encode(["error" => "新增歌曲失敗：" . $conn->error]);
}

$stmt->close();
$conn->close();
?>
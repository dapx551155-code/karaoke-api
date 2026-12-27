<?php
require 'db.php';

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
if (mb_strlen($q) < 1) {
    echo json_encode([]);
    exit();
}

$like = "%$q%";
$stmt = $conn->prepare("SELECT id, title, artist, language FROM songs WHERE title LIKE ? OR artist LIKE ? LIMIT 20");
$stmt->bind_param("ss", $like, $like);
$stmt->execute();
$result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode($result, JSON_UNESCAPED_UNICODE);
?>
<?php
require 'db.php';

$method = $_SERVER['REQUEST_METHOD'];

// 1. GET：讀取某位使用者的所有唱歌紀錄
if ($method === 'GET') {
    $user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
    if ($user_id <= 0) {
        echo json_encode([]);
        exit();
    }

    $sql = "SELECT r.id, r.user_id, r.song_id, s.title AS songTitle, s.artist, s.language,
                   r.date, r.location, r.has_ai_score AS hasAiScore, r.score, r.key_shift AS keyShift, r.notes
            FROM records r
            JOIN songs s ON r.song_id = s.id
            WHERE r.user_id = ?
            ORDER BY r.has_ai_score DESC, r.score DESC, r.date DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // 轉換資料型別給 Angular 使用
    foreach ($rows as &$row) {
        $row['id'] = (int)$row['id'];
        $row['user_id'] = (int)$row['user_id'];
        $row['song_id'] = (int)$row['song_id'];
        $row['hasAiScore'] = ((int)$row['hasAiScore']) === 1;
        $row['score'] = $row['score'] !== null ? (float)$row['score'] : null;
        $row['keyShift'] = (int)$row['keyShift'];
    }

    echo json_encode($rows, JSON_UNESCAPED_UNICODE);
}

// 2. POST：新增一筆唱歌紀錄
elseif ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    $user_id = (int)($data['user_id'] ?? 0);
    $song_id = (int)($data['song_id'] ?? 0);
    $date = $data['date'] ?? date('Y-m-d');
    $location = $data['location'] ?? '';
    $has_ai = !empty($data['hasAiScore']) ? 1 : 0;
    $score = ($has_ai === 1 && isset($data['score'])) ? round((float)$data['score'], 2) : null;
    $key_shift = (int)($data['keyShift'] ?? 0);
    $notes = $data['notes'] ?? '';

    $stmt = $conn->prepare("INSERT INTO records (user_id, song_id, date, location, has_ai_score, score, key_shift, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iissidis", $user_id, $song_id, $date, $location, $has_ai, $score, $key_shift, $notes);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "id" => $stmt->insert_id]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "新增失敗：" . $stmt->error]);
    }
}

// 3. PUT：修改一筆唱歌紀錄 (Edit)
elseif ($method === 'PUT') {
    $data = json_decode(file_get_contents("php://input"), true);
    $id = (int)($data['id'] ?? 0);
    $user_id = (int)($data['user_id'] ?? 0);
    $date = $data['date'] ?? date('Y-m-d');
    $location = $data['location'] ?? '';
    $has_ai = !empty($data['hasAiScore']) ? 1 : 0;
    $score = ($has_ai === 1 && isset($data['score'])) ? round((float)$data['score'], 2) : null;
    $key_shift = (int)($data['keyShift'] ?? 0);
    $notes = $data['notes'] ?? '';

    $stmt = $conn->prepare("UPDATE records SET date=?, location=?, has_ai_score=?, score=?, key_shift=?, notes=? WHERE id=? AND user_id=?");
    $stmt->bind_param("ssidisii", $date, $location, $has_ai, $score, $key_shift, $notes, $id, $user_id);

    if ($stmt->execute()) {
        echo json_encode(["success" => true]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "修改失敗：" . $stmt->error]);
    }
}

// 4. DELETE：刪除一筆唱歌紀錄 (Delete)
elseif ($method === 'DELETE') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

    $stmt = $conn->prepare("DELETE FROM records WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $id, $user_id);

    if ($stmt->execute()) {
        echo json_encode(["success" => true]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "刪除失敗：" . $stmt->error]);
    }
}
?>
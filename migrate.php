<?php
// Schema changes, run by Railway before each deploy. Safe to run repeatedly.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = new mysqli(
    getenv('MYSQLHOST') ?: 'localhost',
    getenv('MYSQLUSER') ?: 'root',
    getenv('MYSQLPASSWORD') ?: '',
    getenv('MYSQLDATABASE') ?: 'karaoke_db',
    (int)(getenv('MYSQLPORT') ?: 3306)
);

$columns = array_column($conn->query("SELECT COLUMN_NAME AS name FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'")->fetch_all(MYSQLI_ASSOC), 'name');

if (!$columns) {
    echo "users table not found, nothing to migrate\n";
} elseif (in_array('avatar_url', $columns, true)) {
    echo "users.avatar_url already exists\n";
} else {
    $conn->query("ALTER TABLE users ADD COLUMN avatar_url LONGTEXT NULL");
    echo "added users.avatar_url\n";
}

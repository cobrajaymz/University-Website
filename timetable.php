<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$db   = new SQLite3('/var/www/html/users.db');
$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

$db->exec('
    CREATE TABLE IF NOT EXISTS timetables (
        id         INTEGER PRIMARY KEY AUTOINCREMENT,
        title      TEXT NOT NULL,
        semester   TEXT NOT NULL,
        uploaded_by TEXT NOT NULL,
        file_name  TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )
');

// ── LIST ───────────────────────────────────────────
if ($action === 'list') {
    $result = $db->query('SELECT * FROM timetables ORDER BY created_at DESC');
    $files  = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) $files[] = $row;
    echo json_encode(['success' => true, 'timetables' => $files]);
}

// ── UPLOAD (Department only) ────────────────────────
elseif ($action === 'upload') {
    $title       = trim($data['title']       ?? '');
    $semester    = trim($data['semester']    ?? '');
    $uploaded_by = trim($data['uploaded_by'] ?? '');
    $file_name   = trim($data['file_name']   ?? '');
    $file_data   = trim($data['file_data']   ?? '');

    if (!$title || !$semester || !$uploaded_by || !$file_name || !$file_data) {
        echo json_encode(['success' => false, 'error' => 'Missing fields']); exit;
    }

    $upload_dir = '/var/www/html/uploads/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0775, true);
    $safe_name  = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file_name);
    file_put_contents($upload_dir . $safe_name, base64_decode($file_data));

    $stmt = $db->prepare('INSERT INTO timetables (title, semester, uploaded_by, file_name) VALUES (?, ?, ?, ?)');
    $stmt->bindValue(1, $title,       SQLITE3_TEXT);
    $stmt->bindValue(2, $semester,    SQLITE3_TEXT);
    $stmt->bindValue(3, $uploaded_by, SQLITE3_TEXT);
    $stmt->bindValue(4, $safe_name,   SQLITE3_TEXT);
    $stmt->execute();
    echo json_encode(['success' => true]);
}

// ── DELETE (Department only) ────────────────────────
elseif ($action === 'delete') {
    $id = intval($data['id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false, 'error' => 'Missing id']); exit; }

    // get filename to delete the actual file
    $row = $db->querySingle("SELECT file_name FROM timetables WHERE id = $id", true);
    if ($row && $row['file_name']) {
        $path = '/var/www/html/uploads/' . $row['file_name'];
        if (file_exists($path)) unlink($path);
    }
    $stmt = $db->prepare('DELETE FROM timetables WHERE id = ?');
    $stmt->bindValue(1, $id, SQLITE3_INTEGER);
    $stmt->execute();
    echo json_encode(['success' => true]);
}

else {
    echo json_encode(['success' => false, 'error' => 'Unknown action']);
}

$db->close();
?>
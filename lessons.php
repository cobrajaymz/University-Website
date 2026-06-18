<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$db = new SQLite3('/var/www/html/users.db');
$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

// GET ALL LESSONS
if ($action === 'list') {
    $result = $db->query('SELECT * FROM lessons ORDER BY created_at DESC');
    $lessons = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $lessons[] = $row;
    }
    echo json_encode(['success' => true, 'lessons' => $lessons]);
}

// ADD LESSON (professor only)
elseif ($action === 'add') {
    $title       = $data['title']       ?? '';
    $subject     = $data['subject']     ?? '';
    $description = $data['description'] ?? '';
    $professor   = $data['professor']   ?? '';
    $file_name   = $data['file_name']   ?? '';
    $file_data   = $data['file_data']   ?? '';

    if (!$title || !$professor) {
        echo json_encode(['success' => false, 'error' => 'Missing fields']);
        exit;
    }

    // Save file if provided
    $saved_file = '';
    if ($file_name && $file_data) {
        $upload_dir = '/var/www/html/uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0775, true);
        $safe_name = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file_name);
        $file_bytes = base64_decode($file_data);
        file_put_contents($upload_dir . $safe_name, $file_bytes);
        $saved_file = $safe_name;
    }

    $stmt = $db->prepare('INSERT INTO lessons (title, subject, description, professor, file_name) VALUES (?, ?, ?, ?, ?)');
    $stmt->bindValue(1, $title,       SQLITE3_TEXT);
    $stmt->bindValue(2, $subject,     SQLITE3_TEXT);
    $stmt->bindValue(3, $description, SQLITE3_TEXT);
    $stmt->bindValue(4, $professor,   SQLITE3_TEXT);
    $stmt->bindValue(5, $saved_file,  SQLITE3_TEXT);
    $stmt->execute();

    echo json_encode(['success' => true]);
}

// DELETE LESSON (professor who owns it)
elseif ($action === 'delete') {
    $id        = $data['id']        ?? 0;
    $professor = $data['professor'] ?? '';

    $stmt = $db->prepare('DELETE FROM lessons WHERE id = ? AND professor = ?');
    $stmt->bindValue(1, $id,        SQLITE3_INTEGER);
    $stmt->bindValue(2, $professor, SQLITE3_TEXT);
    $stmt->execute();

    echo json_encode(['success' => true]);
}

else {
    echo json_encode(['success' => false, 'error' => 'Unknown action']);
}

$db->close();
?>

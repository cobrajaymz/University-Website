<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$db   = new SQLite3('/var/www/html/users.db');
$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

// ── LIST USERS ─────────────────────────────────────────────────────────────
if ($action === 'list') {
    $result = $db->query('SELECT id, username, full_name, role FROM users ORDER BY role, full_name');
    $users  = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) $users[] = $row;
    echo json_encode(['success' => true, 'users' => $users]);
}

// ── CREATE USER ────────────────────────────────────────────────────────────
elseif ($action === 'create') {
    $username  = trim($data['username']  ?? '');
    $password  = trim($data['password']  ?? '');
    $full_name = trim($data['full_name'] ?? '');
    $role      = trim($data['role']      ?? '');

    if (!$username || !$password || !$full_name || !$role) {
        echo json_encode(['success' => false, 'error' => 'All fields are required']); exit;
    }

    $allowed_roles = ['Student', 'Professor', 'Department', 'Admin'];
    if (!in_array($role, $allowed_roles)) {
        echo json_encode(['success' => false, 'error' => 'Invalid role']); exit;
    }

    // check username not taken
    $chk = $db->prepare('SELECT id FROM users WHERE username = ?');
    $chk->bindValue(1, $username, SQLITE3_TEXT);
    if ($chk->execute()->fetchArray()) {
        echo json_encode(['success' => false, 'error' => 'Username already exists']); exit;
    }

    $stmt = $db->prepare('INSERT INTO users (username, password, role, full_name) VALUES (?, ?, ?, ?)');
    $stmt->bindValue(1, $username,  SQLITE3_TEXT);
    $stmt->bindValue(2, $password,  SQLITE3_TEXT);
    $stmt->bindValue(3, $role,      SQLITE3_TEXT);
    $stmt->bindValue(4, $full_name, SQLITE3_TEXT);
    $stmt->execute();
    echo json_encode(['success' => true, 'id' => $db->lastInsertRowID()]);
}

// ── RESET PASSWORD ─────────────────────────────────────────────────────────
elseif ($action === 'reset_password') {
    $id       = intval($data['id']       ?? 0);
    $password = trim($data['password']   ?? '');

    if (!$id || !$password) {
        echo json_encode(['success' => false, 'error' => 'Missing fields']); exit;
    }

    $stmt = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
    $stmt->bindValue(1, $password, SQLITE3_TEXT);
    $stmt->bindValue(2, $id,       SQLITE3_INTEGER);
    $stmt->execute();
    echo $db->changes() > 0
        ? json_encode(['success' => true])
        : json_encode(['success' => false, 'error' => 'User not found']);
}

// ── DELETE USER ────────────────────────────────────────────────────────────
elseif ($action === 'delete') {
    $id = intval($data['id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false, 'error' => 'Missing id']); exit; }

    // prevent deleting own account
    $username = trim($data['username'] ?? '');
    $self = $db->prepare('SELECT username FROM users WHERE id = ?');
    $self->bindValue(1, $id, SQLITE3_INTEGER);
    $row = $self->execute()->fetchArray();
    if ($row && $row['username'] === $username) {
        echo json_encode(['success' => false, 'error' => 'Cannot delete your own account']); exit;
    }

    $stmt = $db->prepare('DELETE FROM users WHERE id = ?');
    $stmt->bindValue(1, $id, SQLITE3_INTEGER);
    $stmt->execute();
    echo $db->changes() > 0
        ? json_encode(['success' => true])
        : json_encode(['success' => false, 'error' => 'User not found']);
}

// ── STATS ──────────────────────────────────────────────────────────────────
elseif ($action === 'stats') {
    $stats = [];
    foreach (['Student','Professor','Department','Admin'] as $role) {
        $r = $db->querySingle("SELECT COUNT(*) FROM users WHERE role = '$role'");
        $stats[$role] = $r;
    }
    echo json_encode(['success' => true, 'stats' => $stats]);
}

else {
    echo json_encode(['success' => false, 'error' => 'Unknown action']);
}

$db->close();
?>

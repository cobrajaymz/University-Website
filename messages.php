<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$db = new SQLite3('/var/www/html/users.db');
$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

// GET INBOX
if ($action === 'inbox') {
    $username = $data['username'] ?? '';
    $stmt = $db->prepare(
        'SELECT * FROM messages 
         WHERE receiver = ? 
         OR is_broadcast = 1
         ORDER BY created_at DESC'
    );
    $stmt->bindValue(1, $username, SQLITE3_TEXT);
    $result = $stmt->execute();
    $messages = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $messages[] = $row;
    }
    echo json_encode(['success' => true, 'messages' => $messages]);
}

// SEND MESSAGE
elseif ($action === 'send') {
    $sender       = $data['sender']       ?? '';
    $receiver     = $data['receiver']     ?? '';
    $subject      = $data['subject']      ?? '';
    $body         = $data['body']         ?? '';
    $is_broadcast = intval($data['is_broadcast'] ?? 0);

    if ($is_broadcast) $receiver = 'all';

    $stmt = $db->prepare(
        'INSERT INTO messages (sender, receiver, subject, body, is_broadcast) 
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->bindValue(1, $sender,       SQLITE3_TEXT);
    $stmt->bindValue(2, $receiver,     SQLITE3_TEXT);
    $stmt->bindValue(3, $subject,      SQLITE3_TEXT);
    $stmt->bindValue(4, $body,         SQLITE3_TEXT);
    $stmt->bindValue(5, $is_broadcast, SQLITE3_INTEGER);
    $stmt->execute();
    echo json_encode(['success' => true]);
}

// DELETE MESSAGE (only receiver or sender can delete)
elseif ($action === 'delete') {
    $id       = intval($data['id']       ?? 0);
    $username = trim($data['username']   ?? '');

    if (!$id) { echo json_encode(['success' => false, 'error' => 'Missing id']); exit; }

    // Allow deletion if user is the receiver or the sender
    $stmt = $db->prepare('DELETE FROM messages WHERE id = ? AND (receiver = ? OR sender = ? OR is_broadcast = 1)');
    $stmt->bindValue(1, $id,       SQLITE3_INTEGER);
    $stmt->bindValue(2, $username, SQLITE3_TEXT);
    $stmt->bindValue(3, $username, SQLITE3_TEXT);
    $stmt->execute();

    if ($db->changes() > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Message not found or permission denied']);
    }
}

// GET USERS LIST
elseif ($action === 'users') {
    $result = $db->query('SELECT username, full_name, role FROM users');
    $users = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $users[] = $row;
    }
    echo json_encode(['success' => true, 'users' => $users]);
}

// DEBUG
elseif ($action === 'debug') {
    $result = $db->query('SELECT * FROM messages ORDER BY created_at DESC');
    $messages = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $messages[] = $row;
    }
    echo json_encode(['success' => true, 'all_messages' => $messages]);
}

else {
    echo json_encode(['success' => false, 'error' => 'Unknown action']);
}

$db->close();
?>

<?php
session_start();
require __DIR__ . "/../config/db.php";

header('Content-Type: application/json');

function chat_log($msg){
    $p = __DIR__ . '/../manager/chat.log';
    @file_put_contents($p, date('c') . ' ' . $msg . PHP_EOL, FILE_APPEND | LOCK_EX);
}

$data = json_decode(file_get_contents("php://input"), true);

// POST: create message. Use session user if sender_id not provided
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $sender = $data['sender_id'] ?? $_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? null;
    $receiver = $data['receiver_id'] ?? null; // null => public
    $msg = trim($data['message'] ?? '');

    if($msg && $sender){
        if($receiver === "" || $receiver === null){
            $stmt = $conn->prepare("INSERT INTO messages (sender_id, message, created_at) VALUES (?, ?, NOW())");
            if(!$stmt){ chat_log('CHAT INSERT PREPARE FAILED: ' . $conn->error); }
            $stmt->bind_param("is", $sender, $msg);
        } else {
            $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, created_at) VALUES (?,?,?,NOW())");
            if(!$stmt){ chat_log('CHAT INSERT PREPARE FAILED R: ' . $conn->error); }
            $stmt->bind_param("iis", $sender, $receiver, $msg);
        }
        if(isset($stmt) && $stmt){
            if(!$stmt->execute()) chat_log('CHAT INSERT EXECUTE FAILED: ' . $stmt->error);
            else chat_log('MSG INSERTED sender=' . $sender . ' receiver=' . ($receiver?:'NULL') . ' msg=' . substr($msg,0,200));
        }
    }
    echo json_encode(['status'=>'ok']);
    exit;
}

// GET: return messages. Accept GET param `user` (receiver id) for private dialog; empty => public
$receiver = isset($_GET['user']) ? ($_GET['user'] === '' ? null : intval($_GET['user'])) : null;
$sender = $_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0;

if($receiver){
    // 1-to-1 between $sender and $receiver
    $sql = "SELECT m.*, u.fullname AS sender_name, r.fullname AS receiver_name FROM messages m JOIN users u ON m.sender_id=u.id LEFT JOIN users r ON r.id = m.receiver_id WHERE (m.sender_id={$sender} AND m.receiver_id={$receiver}) OR (m.sender_id={$receiver} AND m.receiver_id={$sender}) ORDER BY m.created_at ASC";
} else {
    // public messages (treat receiver_id NULL OR 0 as public depending on existing data)
    $sql = "SELECT m.*, u.fullname AS sender_name, r.fullname AS receiver_name FROM messages m JOIN users u ON m.sender_id=u.id LEFT JOIN users r ON r.id = m.receiver_id WHERE (m.receiver_id IS NULL OR m.receiver_id = 0) ORDER BY m.created_at ASC";
}

$result = $conn->query($sql);
$messages = [];
if(!$result){
    chat_log('CHAT SELECT FAILED: ' . $conn->error . ' SQL: ' . $sql);
    echo json_encode(['status'=>'error','error'=>'db_error','message'=>'Failed to load messages']);
    exit;
}

while($row = $result->fetch_assoc()){
    $messages[] = $row;
}
chat_log('GET MESSAGES count=' . count($messages));
echo json_encode($messages);

<?php
session_start();
include(__DIR__ . "/../config/db.php");
header('Content-Type: application/json');

function chat_log($msg){
    $p = __DIR__ . '/chat.log';
    @file_put_contents($p, date('c') . ' ' . $msg . PHP_EOL, FILE_APPEND | LOCK_EX);
}

$senderId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? null;
$fullname = $_SESSION['full_name'] ?? $_SESSION['user']['fullname'] ?? $_SESSION['username'] ?? 'User';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $msg = trim($data['message'] ?? '');
    if(!$senderId){
        chat_log('NO_SENDER session keys: ' . json_encode($_SESSION));
        echo json_encode(['status'=>'error','error'=>'no_sender']);
        exit;
    }

    if($msg && $senderId){
        // optional receiver and reply_to
        $receiverId = isset($data['receiver_id']) && $data['receiver_id'] !== '' ? (int)$data['receiver_id'] : null;
        $replyTo = isset($data['reply_to']) && $data['reply_to'] ? (int)$data['reply_to'] : null;

        if($receiverId){
            $stmt = $conn->prepare("INSERT INTO messages(sender_id, receiver_id, message, reply_to) VALUES (?, ?, ?, ?)");
            if(!$stmt){ chat_log('PREPARE FAILED R: ' . $conn->error); echo json_encode(['status'=>'error','error'=>$conn->error]); exit; }
            $stmt->bind_param("iisi", $senderId, $receiverId, $msg, $replyTo);
        } else {
            $stmt = $conn->prepare("INSERT INTO messages(sender_id, message, reply_to) VALUES (?, ?, ?)");
            if(!$stmt){ chat_log('PREPARE FAILED: ' . $conn->error); echo json_encode(['status'=>'error','error'=>$conn->error]); exit; }
            $stmt->bind_param("isi", $senderId, $msg, $replyTo);
        }

        if(!$stmt->execute()){
            chat_log('EXECUTE FAILED: ' . $stmt->error);
            echo json_encode(['status'=>'error','error'=>$stmt->error]);
            exit;
        }
        chat_log('MSG INSERTED sender=' . $senderId . ' receiver=' . ($receiverId?:'NULL') . ' msg=' . substr($msg,0,200));
    }
    echo json_encode(['status'=>'ok']);
    exit;
}

$receiverParam = $_GET['user'] ?? $_GET['receiver_id'] ?? '';
$receiverId = ($receiverParam === '' || $receiverParam === null) ? null : (int)$receiverParam;

// Default: public messages only. If receiver selected, show 1:1 thread between current user and receiver.
if($receiverId){
    $sql = "SELECT m.id, m.message, m.created_at, m.receiver_id, m.reply_to, u.fullname AS sender_name, r.fullname AS receiver_name
            FROM messages m
            JOIN users u ON u.id = m.sender_id
            LEFT JOIN users r ON r.id = m.receiver_id
            WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
            ORDER BY m.created_at DESC LIMIT 100";
    $stmt = $conn->prepare($sql);
    if(!$stmt){
        chat_log('SELECT PREPARE FAILED PRIV: ' . $conn->error);
        echo json_encode([]);
        exit;
    }
    $stmt->bind_param('iiii', $senderId, $receiverId, $receiverId, $senderId);
    $stmt->execute();
    $res = $stmt->get_result();
} else {
    $sql = "SELECT m.id, m.message, m.created_at, m.receiver_id, m.reply_to, u.fullname AS sender_name, r.fullname AS receiver_name
            FROM messages m
            JOIN users u ON u.id = m.sender_id
            LEFT JOIN users r ON r.id = m.receiver_id
            WHERE (m.receiver_id IS NULL OR m.receiver_id = 0)
            ORDER BY m.created_at DESC LIMIT 100";
    $res = $conn->query($sql);
}

$messages = [];
if(!$res){
    chat_log('SELECT FAILED: ' . $conn->error . ' SQL: ' . $sql);
    echo json_encode(['status'=>'error','error'=>'db_error','message'=>'Failed to load messages']);
    exit;
}

while($row = $res->fetch_assoc()) $messages[] = $row;
$out = array_reverse($messages);
chat_log('GET MESSAGES count=' . count($out));
echo json_encode($out);

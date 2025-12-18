<?php
session_start();
include("../config/db.php");

$input = json_decode(file_get_contents("php://input"), true);

if($_SERVER['REQUEST_METHOD']=="POST"){
    $sender = intval($input['sender'] ?? 0);
    $receiver = intval($input['receiver'] ?? 0);
    $message = trim($input['message'] ?? '');
    $clear = $input['clear'] ?? false;

    if($clear && $sender && $receiver){
        // Чатты тазалоо
        $stmt = $conn->prepare("DELETE FROM messages WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)");
        $stmt->bind_param("iiii",$sender,$receiver,$receiver,$sender);
        $stmt->execute();
        echo json_encode(["status"=>"cleared"]); exit;
    }

    if($sender && $receiver && $message){
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?,?,?)");
        $stmt->bind_param("iis",$sender,$receiver,$message);
        $stmt->execute();
        echo json_encode(["status"=>"ok"]); exit;
    }
    exit;
}

// GET суралса – билдирүүлөрдү чыгарат
$sender = intval($_GET['sender'] ?? 0);
$receiver = intval($_GET['receiver'] ?? 0);

if(!$sender || !$receiver){ echo json_encode([]); exit; }

$sql = "SELECT m.id, m.sender_id, m.receiver_id, m.message, m.created_at,
        IF(m.sender_id=$sender,'You',
            COALESCE(e.fullname, em.fullname)) AS sender_name
        FROM messages m
        LEFT JOIN employees e ON e.id=m.sender_id
        LEFT JOIN employee_managers em ON em.id=m.sender_id
        WHERE (m.sender_id=$sender AND m.receiver_id=$receiver)
           OR (m.sender_id=$receiver AND m.receiver_id=$sender)
        ORDER BY m.created_at ASC";

$res = $conn->query($sql);
$out = [];
while($row = $res->fetch_assoc()){
    $out[] = $row;
}
echo json_encode($out);

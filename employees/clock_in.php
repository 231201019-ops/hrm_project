<?php
session_start();
include("../config/db.php");

if (!isset($_SESSION['user']) && !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$sessionUserId = $_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? null;

function fetchEmployeeIdFromUser_simple($conn, $userId){
    if(!$userId) return null;
    $q = $conn->prepare("SELECT id FROM employees WHERE user_id=? LIMIT 1");
    if(!$q) return null;
    $q->bind_param("i", $userId);
    $q->execute();
    $res = $q->get_result();
    $row = $res->fetch_assoc();
    return $row['id'] ?? null;
}

$bindId = $sessionUserId;

if (isset($_POST['clock_in'])) {

    // detect attendance user column
    $userCol = null;
    $colsRes = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='attendance'");
    if($colsRes){
        $cols = [];
        while($r = $colsRes->fetch_assoc()) $cols[] = $r['COLUMN_NAME'];
        foreach(['user_id','user','employee_id','userid'] as $c){
            if(in_array($c, $cols)) { $userCol = $c; break; }
        }
    }
    if(!$userCol) $userCol = 'user_id';
    // detect in-column name
    $inCol = null;
    foreach(['clock_in','check_in','checkin'] as $c){ if(in_array($c,$cols)){ $inCol=$c; break; } }
    if($inCol){
        // if attendance references employees.id, resolve it
        if($userCol === 'employee_id'){
            $resolved = fetchEmployeeIdFromUser_simple($conn, $sessionUserId);
            if($resolved) $bindId = (int)$resolved; else { $_SESSION['error']='No employee record found.'; header('Location: employee_dashboard.php'); exit; }
        }
        $sql = "INSERT INTO attendance (`".$userCol."`, `".$inCol."`) VALUES (?, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $bindId);
    } else {
        if($userCol === 'employee_id'){
            $resolved = fetchEmployeeIdFromUser_simple($conn, $sessionUserId);
            if($resolved) $bindId = (int)$resolved; else { $_SESSION['error']='No employee record found.'; header('Location: employee_dashboard.php'); exit; }
        }
        $sql = "INSERT INTO attendance (`".$userCol."`) VALUES (?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $bindId);
    }

    if ($stmt->execute()) {
        header("Location: employee_dashboard.php?success=1");
        exit;
    } else {
        echo "Error: " . $conn->error;
    }
} else {
    echo "Invalid request!";
}
?>

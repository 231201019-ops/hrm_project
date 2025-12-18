<?php
session_start();
include(__DIR__ . "/../config/db.php");

// Only managers can add adjustments
if(!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['employee_manager','hr','admin'])){
    header('Location: ../index.php');
    exit;
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $employeeId = intval($_POST['user_id'] ?? 0); // This is employees.id from the form
    $type = trim($_POST['type'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $note = trim($_POST['note'] ?? '');
    
    if($employeeId && $type && $amount > 0){
        // First get the user_id from employees table
        $stmt = $conn->prepare("SELECT user_id FROM employees WHERE id=?");
        $stmt->bind_param("i", $employeeId);
        $stmt->execute();
        $empResult = $stmt->get_result();
        $empRow = $empResult->fetch_assoc();
        $actualUserId = $empRow['user_id'] ?? null;
        $stmt->close();
        
        // Detect adjustments table structure
        $userColName = 'user_id'; // default
        $colsRes = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='adjustments'");
        if($colsRes){
            $cols = [];
            while($r = $colsRes->fetch_assoc()) $cols[] = $r['COLUMN_NAME'];
            foreach(['employee_id','user_id','id'] as $c){
                if(in_array($c, $cols)) { $userColName = $c; break; }
            }
        }
        
        // Choose the right ID based on table structure
        $bindId = $employeeId; // default to employee_id
        if($userColName === 'user_id' && $actualUserId){
            $bindId = $actualUserId; // use user_id from employees table
        } elseif($userColName === 'employee_id'){
            $bindId = $employeeId; // use employees.id
        }
        
        // Check if note column exists
        $hasNote = false;
        if($colsRes){
            $colsRes = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='adjustments'");
            $cols = [];
            while($r = $colsRes->fetch_assoc()) $cols[] = $r['COLUMN_NAME'];
            $hasNote = in_array('note', $cols) || in_array('notes', $cols) || in_array('description', $cols);
        }
        
        if($hasNote){
            $noteCol = in_array('note', $cols) ? 'note' : (in_array('notes', $cols) ? 'notes' : 'description');
            $stmt = $conn->prepare("INSERT INTO adjustments(`".$userColName."`, type, amount, `".$noteCol."`, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->bind_param("isds", $bindId, $type, $amount, $note);
        } else {
            $stmt = $conn->prepare("INSERT INTO adjustments(`".$userColName."`, type, amount, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->bind_param("isd", $bindId, $type, $amount);
        }
        
        if($stmt->execute()){
            $_SESSION['success'] = 'Корректировка успешно добавлена!';
        } else {
            $_SESSION['error'] = 'Ошибка при добавлении корректировки: ' . $stmt->error;
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = 'Заполните все обязательные поля!';
    }
    
    // Redirect back to employee view
    header('Location: view_employee.php?id=' . $employeeId);
    exit;
} else {
    header('Location: employees.php');
    exit;
}

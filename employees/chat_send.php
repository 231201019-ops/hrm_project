<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['role']) || $_SESSION['role']!=='employee'){
    exit('Access denied');
}

$user_id = $_SESSION['user_id'];
$message = trim($_POST['message'] ?? '');
$manager_id = (int)($_POST['manager_id'] ?? 0);

$emp_res = $conn->query("SELECT id FROM employees WHERE user_id=$user_id LIMIT 1");
$employee_id = $emp_res->fetch_assoc()['id'] ?? 0;

if($message && $manager_id && $employee_id){
    $stmt = $conn->prepare("INSERT INTO employee_requests (employee_id, manager_id, subject, message, created_at) VALUES (?,?,?,?,NOW())");
    $subject = "Employee Message";
    $stmt->bind_param("iiss", $employee_id, $manager_id, $subject, $message);
    if($stmt->execute()){
        echo "Билдирүү ийгиликтүү жөнөтүлдү!";
    } else echo "Ката чыкты!";
} else {
    echo "Билдирүү жана менеджер тандалсын!";
}
?>

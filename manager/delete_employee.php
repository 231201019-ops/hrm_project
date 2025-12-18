<?php
// delete_employee.php
require_once 'auth.php';
require_role(['hr','admin']);
require_once 'config.php';

if (!isset($_GET['id'])) {
    die('Employee ID missing.');
}

$id = (int)$_GET['id'];

// Delete employee
$stmt = $pdo->prepare("DELETE FROM users WHERE id=? AND role='employee'");
$stmt->execute([$id]);

header("Location: employee_list.php");
exit;
?>
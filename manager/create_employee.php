<?php
// manager/create_employee.php

session_start();
include(__DIR__ . "/../config/db.php"); // MySQLi connection $conn

// Employee Manager же HR/Admin гана кире алат
if(!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['employee_manager','hr','admin'])){
    header("Location: ../index.php");
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = $_POST['fullname'] ?? '';
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $salary_hour = $_POST['salary_hour'] ?? '';

    if($fullname && $username && $password && $salary_hour){
        $password_hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users (fullname, username, password, salary_hour, role) VALUES (?, ?, ?, ?, 'employee')");
        if(!$stmt){
            die("SQL Error: ".$conn->error);
        }
        $stmt->bind_param("sssd", $fullname, $username, $password_hashed, $salary_hour);
        if($stmt->execute()){
            $message = "Employee successfully created!";
        } else {
            $message = "Error: " . $stmt->error;
        }
    } else {
        $message = "Please fill all fields!";
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Create Employee</title>
</head>
<body>
<h2>Create Employee Account</h2>

<?php if($message): ?>
    <p><strong><?= htmlspecialchars($message) ?></strong></p>
<?php endif; ?>

<form method="post">
    <label>Full Name:</label><br>
    <input type="text" name="fullname" required><br><br>

    <label>Username:</label><br>
    <input type="text" name="username" required><br><br>

    <label>Password:</label><br>
    <input type="password" name="password" required><br><br>

    <label>Hourly Salary:</label><br>
    <input type="number" name="salary_hour" step="0.01" required><br><br>

    <button type="submit">Create</button>
</form>

<br>
<a href="dashboard.php">Back to Dashboard</a>
</body>
</html>

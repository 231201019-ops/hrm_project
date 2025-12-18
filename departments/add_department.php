<?php
session_start();
ob_start();
if(!isset($_SESSION['username']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}
include("../config/db.php");

$error = "";
$success = "";

if($_SERVER['REQUEST_METHOD'] == "POST"){
    $name = trim($_POST['name'] ?? '');
    if($name == ''){
        $error = "Бөлүмдүн аты бош болбошу керек!";
    } else {
        $stmt = $conn->prepare("INSERT INTO departments (name) VALUES (?)");
        $stmt->bind_param("s", $name);
        if($stmt->execute()){
            $success = "Бөлүм ийгиликтүү кошулду!";
        } else {
            $error = "Ката: ".$conn->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="ky">
<head>
    <meta charset="UTF-8">
    <title>Бөлүм кошуу</title>
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <link rel="stylesheet" href="design.css">
</head>
<body class="p-4">
<div class="container">
<h3>📌 Бөлүм кошуу</h3>
<?php if($error) echo "<div class='alert alert-danger'>$error</div>"; ?>
<?php if($success) echo "<div class='alert alert-success'>$success</div>"; ?>

<form method="POST" class="card p-3 shadow col-md-6">
    <div class="mb-3">
        <label>Бөлүмдүн аталышы</label>
        <input type="text" name="name" class="form-control" required>
    </div>
    <button class="btn btn-primary">Сактоо</button>
    <a href="view_departments.php" class="btn btn-secondary">Артка</a>
</form>
</div>
</body>
</html>
<?php ob_end_flush(); ?>

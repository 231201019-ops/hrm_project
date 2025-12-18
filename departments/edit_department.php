<?php
session_start();
ob_start();
if(!isset($_SESSION['username']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}
include("../config/db.php");

if(!isset($_GET['id'])) die("ID табылган жок!");
$id = intval($_GET['id']);

$stmt = $conn->prepare("SELECT * FROM departments WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();
$department = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$department) die("Бөлүм табылган жок!");

$error = "";
$success = "";

if($_SERVER['REQUEST_METHOD'] == "POST"){
    $name = trim($_POST['name'] ?? '');
    if($name == ''){
        $error = "Бөлүмдүн аты бош болбошу керек!";
    } else {
        $stmt2 = $conn->prepare("UPDATE departments SET name=? WHERE id=?");
        $stmt2->bind_param("si",$name,$id);
        if($stmt2->execute()){
            $success = "Бөлүм ийгиликтүү жаңыртылды!";
            $department['name'] = $name;
        } else {
            $error = "Ката: ".$conn->error;
        }
        $stmt2->close();
    }
}
?>
<!DOCTYPE html>
<html lang="ky">
<head>
    <meta charset="UTF-8">
    <title>Бөлүмдү жаңыртуу</title>
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <link rel="stylesheet" href="design.css">
</head>
<body class="p-4">
<div class="container">
<h3>✏ Бөлүмдү жаңыртуу</h3>
<?php if($error) echo "<div class='alert alert-danger'>$error</div>"; ?>
<?php if($success) echo "<div class='alert alert-success'>$success</div>"; ?>

<form method="POST" class="card p-3 shadow col-md-6">
    <div class="mb-3">
        <label>Бөлүмдүн аты</label>
        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($department['name']) ?>" required>
    </div>
    <button class="btn btn-primary">Сактоо</button>
    <a href="view_departments.php" class="btn btn-secondary">Артка</a>
</form>
</div>
</body>
</html>
<?php ob_end_flush(); ?>

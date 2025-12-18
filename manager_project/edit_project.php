<?php
session_start();
include("../config/db.php");

// project_manager текшерүү
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'project_manager'){
    header("Location: ../index.php");
    exit;
}

if(!isset($_GET['id'])){
    die("Проект табылган жок!");
}
$id = intval($_GET['id']);

// Проектти алуу
$stmt = $conn->prepare("SELECT * FROM projects WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$project = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$project) die("Проект табылган жок.");

$msg = "";

// Жаңыртуу
if(isset($_POST['update_project'])){
    $name        = trim($_POST['name']);
    $client      = trim($_POST['client']);
    $start_date  = trim($_POST['start_date']);
    $end_date    = trim($_POST['end_date']);
    $status      = trim($_POST['status']);

    $stmt = $conn->prepare("UPDATE projects SET name=?, client=?, start_date=?, end_date=?, status=? WHERE id=?");
    $stmt->bind_param("sssssi", $name,$client,$start_date,$end_date,$status,$id);

    if($stmt->execute()){
        $msg = "<div class='alert alert-success'>Жаңыртылды!</div>";
    } else {
        $msg = "<div class='alert alert-danger'>Ката: ".$conn->error."</div>";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Проектти өзгөртүү</title>
<link rel="stylesheet" href="../assets/bootstrap.min.css">
</head>
<body class="p-4">

<a href="dashboard.php?page=list" class="btn btn-secondary mb-3">← Артка кайтуу</a>

<div class="card col-md-6 shadow">
<div class="card-body">
<h4>Проектти өзгөртүү</h4>
<?= $msg ?>

<form method="POST">

<label>Проект аты</label>
<input type="text" class="form-control" name="name" value="<?= htmlspecialchars($project['name']) ?>" required>

<label>Клиент</label>
<input type="text" class="form-control" name="client" value="<?= htmlspecialchars($project['client']) ?>" required>

<label>Башталыш күнү</label>
<input type="date" class="form-control" name="start_date" value="<?= $project['start_date'] ?>">

<label>Аяктоо күнү</label>
<input type="date" class="form-control" name="end_date" value="<?= $project['end_date'] ?>">

<label>Status</label>
<select class="form-control" name="status">
    <option <?= $project['status']=="Planned"?"selected":"" ?>>Planned</option>
    <option <?= $project['status']=="Ongoing"?"selected":"" ?>>Ongoing</option>
    <option <?= $project['status']=="Completed"?"selected":"" ?>>Completed</option>
</select>

<button class="btn btn-primary mt-3 w-100" name="update_project">Сактоо</button>
</form>

</div>
</div>

</body>
</html>

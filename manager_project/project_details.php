<?php
session_start();

// Project Manager гана кире алат
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'project_manager'){
    header("Location: ../index.php"); exit;
}

// DB байланышын кошуу
include("../config/db.php");

$id = (int)($_GET['id'] ?? 0);
$msg = "";

// Project маалыматтарын алуу
$project_res = $conn->query("SELECT * FROM projects WHERE id=$id");
if(!$project_res) die("Query катасы: ".$conn->error);
$project = $project_res->fetch_assoc();

// Projectке жооптуу кызматкерлер
$employees_res = $conn->query("
    SELECT e.full_name, pa.role
    FROM project_assignments pa
    JOIN employees e ON pa.employee_id = e.user_id
    WHERE pa.project_id = $id
");

// Бардык кызматкерлерди тизмелөө (кошуу үчүн dropdown)
$all_employees_res = $conn->query("SELECT user_id, full_name FROM employees");

// -----------------
// Жооптуу кызматкерди кошуу
// -----------------
if(isset($_POST['assign_employee'])){
    $employee_id = (int)$_POST['employee_id'];
    $role = trim($_POST['role']);

    // Duplicate текшерүү
    $check = $conn->query("SELECT * FROM project_assignments WHERE project_id=$id AND employee_id=$employee_id");
    if($check->num_rows == 0){
        $stmt = $conn->prepare("INSERT INTO project_assignments (project_id, employee_id, role) VALUES (?,?,?)");
        $stmt->bind_param("iis", $id, $employee_id, $role);
        if($stmt->execute()){
            $msg = "<div class='alert alert-success'>Кызматкер ийгиликтүү кошулду!</div>";
        } else {
            $msg = "<div class='alert alert-danger'>Ката чыкты: ".$conn->error."</div>";
        }
        $stmt->close();
    } else {
        $msg = "<div class='alert alert-warning'>Бул кызматкер буга чейин жооптуу!</div>";
    }

    // Тизмени жаңылоо
    $$employees_res = $conn->query(
"SELECT e.full_name, pa.role
 FROM project_assignments pa
 JOIN employees e ON pa.employee_id = e.user_id
 WHERE pa.project_id = $id"
);

}
?>

<!DOCTYPE html>
<html>
<head>
<title>Project Details</title>
<link rel="stylesheet" href="../assets/bootstrap.min.css">
</head>
<body>
<div class="container mt-4">
<h3>Project Details: <?= htmlspecialchars($project['name']) ?></h3>
<p>Клиент: <?= htmlspecialchars($project['client']) ?></p>
<p>Башталыш: <?= $project['start_date'] ?> | Аяктоо: <?= $project['end_date'] ?></p>
<p>Status: <?= htmlspecialchars($project['status']) ?></p>

<hr>
<h5>Жооптуу кызматкерлер</h5>
<?= $msg ?>
<table class="table table-bordered">
<tr><th>Кызматкер</th><th>Роль</th></tr>
<?php while($emp = $employees_res->fetch_assoc()): ?>
<tr>
<td><?= htmlspecialchars($emp['full_name']) ?></td>
<td><?= htmlspecialchars($emp['role']) ?></td>
</tr>
<?php endwhile; ?>
</table>

<hr>
<h5>Жаңы жооптуу кызматкер кошуу</h5>
<form method="POST">
<div class="mb-2">
<label>Кызматкерди тандаңыз</label>
<select name="employee_id" class="form-control" required>
<option value="">Тандаңыз</option>
<?php while($e = $all_employees_res->fetch_assoc()): ?>
<option value="<?= $e['user_id'] ?>"><?= htmlspecialchars($e['full_name']) ?></option>
<?php endwhile; ?>
</select>
</div>

<div class="mb-2">
<label>Роль тандаңыз</label>
<select name="role" class="form-control" required>
<option value="">Тандаңыз</option>
<option value="Manager">Manager</option>
<option value="Developer">Developer</option>
<option value="Tester">Tester</option>
<option value="Designer">Designer</option>
<option value="QA">QA</option>
</select>
</div>

<button type="submit" name="assign_employee" class="btn btn-success">Кошуу</button>
</form>
</div>
</body>
</html>

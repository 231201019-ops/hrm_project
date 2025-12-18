<?php
session_start();
include("../config/db.php");
$msg="";

// Тек Employee Manager кире алат
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'employee_manager'){
    header("Location: ../index.php");
    exit;
}

if($_SERVER['REQUEST_METHOD']=="POST"){
    $fullname = trim($_POST['fullname']);
    $username = trim($_POST['username']);
    $position = trim($_POST['position']);
    $salary = trim($_POST['salary']) ?: null;

    if($fullname && $username){
        // First create the user
        $password = password_hash("123456", PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, password, role, fullname) VALUES (?, ?, 'employee', ?)");
        $stmt->bind_param("sss",$username,$password,$fullname);
        if($stmt->execute()){
            $user_id = $stmt->insert_id;
            
            // Then create the employee with the user_id (dynamic salary column if exists)
            $salaryCol = null; $empCols = [];
            $empColsRes = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='employees'");
            if($empColsRes){
                while($r = $empColsRes->fetch_assoc()) $empCols[] = $r['COLUMN_NAME'];
                foreach(['salary_hour','hourly_rate','salary','rate','wage','pay_rate'] as $c){ if(in_array($c,$empCols)){ $salaryCol=$c; break; } }
            }
            $manager_id = $_SESSION['user_id'] ?? null;
            if($salaryCol){
                $stmt2 = $conn->prepare("INSERT INTO employees (user_id, full_name, position, manager_id, `".$salaryCol."`) VALUES (?, ?, ?, ?, ?)");
                $stmt2->bind_param("issid", $user_id, $fullname, $position, $manager_id, $salary);
            } else {
                $stmt2 = $conn->prepare("INSERT INTO employees (user_id, full_name, position, manager_id) VALUES (?, ?, ?, ?)");
                $stmt2->bind_param("issi", $user_id, $fullname, $position, $manager_id);
            }
            if($stmt2->execute()){
                $_SESSION['success'] = "Сотрудник успешно добавлен! Пароль: 123456";
                header("Location: employees.php");
                exit;
            } else $msg="<div class='alert alert-danger'>Ошибка при добавлении сотрудника!</div>";
        } else $msg="<div class='alert alert-danger'>Ошибка при создании пользователя!</div>";
    } else $msg="<div class='alert alert-warning'>Заполните имя и имя пользователя!</div>";
}

include("header.php");
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">➕ Добавить сотрудника</h3>
        <a href="employees.php" class="btn btn-back">← Назад</a>
    </div>

    <?php if(!empty($msg)) echo $msg; ?>

    <div class="card manager-card">
        <div class="card-header">
            <h5 class="mb-0">📋 Информация сотрудника</h5>
        </div>
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label for="fullname" class="form-label">Полное имя *</label>
                    <input type="text" id="fullname" name="fullname" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="username" class="form-label">Имя пользователя *</label>
                    <input type="text" id="username" name="username" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="position" class="form-label">Должность</label>
                    <input type="text" id="position" name="position" class="form-control">
                </div>
                <div class="mb-3">
                    <label for="salary" class="form-label">Зарплата (в час)</label>
                    <input type="number" id="salary" name="salary" class="form-control" step="0.01" placeholder="Например: 150.00">
                </div>
                <div class="alert alert-info">
                    ℹ️ Начальный пароль: <strong>123456</strong>
                </div>
                <button type="submit" class="btn btn-primary">💾 Добавить</button>
            </form>
        </div>
    </div>
</div>

<?php include("footer.php"); ?>

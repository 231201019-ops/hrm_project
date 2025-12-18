<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'employee_manager'){
    header("Location: ../index.php");
    exit;
}

$id = intval($_GET['id'] ?? 0);
if($id <= 0) header("Location: employees.php");

// Алгачкы маалымат
$res = $conn->query("SELECT e.*, u.username, u.id AS uid FROM employees e LEFT JOIN users u ON e.user_id = u.id WHERE e.id=$id LIMIT 1");
if($res->num_rows!=1) die("Кызматкер табылган жок!");
$employee = $res->fetch_assoc();
$employee['fullname'] = $employee['fullname'] ?? $employee['full_name'] ?? '';

// Detect salary column in employees table and current value
$salaryCol = null;
$empCols = [];
$empColsRes = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='employees'");
if($empColsRes){
    while($r = $empColsRes->fetch_assoc()) $empCols[] = $r['COLUMN_NAME'];
    foreach(['salary_hour','hourly_rate','salary','rate','wage','pay_rate'] as $c){
        if(in_array($c, $empCols)) { $salaryCol = $c; break; }
    }
}
$employeeSalaryValue = $salaryCol ? ($employee[$salaryCol] ?? '') : '';

$msg="";

if($_SERVER['REQUEST_METHOD']=="POST"){
    $fullname = trim($_POST['fullname']);
    $username = trim($_POST['username']);
    $position = trim($_POST['position']);
    $password = trim($_POST['password']);
    $salary = !empty($_POST['salary']) ? floatval($_POST['salary']) : 0;

    if($fullname && $username){
        // User таблицага жаңыртуу же кошуу
        if($employee['user_id']){
            if($password){
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt1 = $conn->prepare("UPDATE users SET username=?, password=?, fullname=?, salary_hour=?, role='employee' WHERE id=?");
                $stmt1->bind_param("sssdi",$username,$hash,$fullname,$salary,$employee['uid']);
                $stmt1->execute();
                $stmt1->close();
            } else {
                $stmt1 = $conn->prepare("UPDATE users SET username=?, fullname=?, salary_hour=?, role='employee' WHERE id=?");
                $stmt1->bind_param("ssdi",$username,$fullname,$salary,$employee['uid']);
                $stmt1->execute();
                $stmt1->close();
            }
        } else {
            // Эгер user_id жок болсо жаңы user түзүү
            $pass = password_hash($password ?: '123456', PASSWORD_DEFAULT);
            $stmt1 = $conn->prepare("INSERT INTO users (username,password,role,fullname,salary_hour) VALUES (?,?,'employee',?,?)");
            $stmt1->bind_param("sssd",$username,$pass,$fullname,$salary);
            $stmt1->execute();
            $new_uid = $stmt1->insert_id;
            $stmt1->close();
            // employees.user_id жаңыртуу
            $stmt2 = $conn->prepare("UPDATE employees SET user_id=? WHERE id=?");
            $stmt2->bind_param("ii",$new_uid,$id);
            $stmt2->execute();
            $stmt2->close();
        }

        // Employees таблица жаңыртуу (динамикалык salary колонкасы менен)
        if($salaryCol){
            $stmt3 = $conn->prepare("UPDATE employees SET full_name=?, position=?, `".$salaryCol."`=? WHERE id=?");
            $stmt3->bind_param("ssdi", $fullname, $position, $salary, $id);
        } else {
            $stmt3 = $conn->prepare("UPDATE employees SET full_name=?, position=? WHERE id=?");
            $stmt3->bind_param("ssi", $fullname, $position, $id);
        }
        if($stmt3->execute()){
            $msg="<div class='alert alert-success'>Кызматкер ийгиликтүү жаңыртылды!</div>";
            // Жаңыртылган маанилер
            $employee['fullname']=$fullname;
            $employee['username']=$username;
            $employee['position']=$position;
            if($salaryCol){ $employee[$salaryCol] = $salary; }
        } else {
            $msg="<div class='alert alert-danger'>Ошибка обновления!</div>";
        }
        $stmt3->close();
    } else {
        $msg="<div class='alert alert-warning'>Имя и имя пользователя обязательны!</div>";
    }
}

include("header.php");
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">✏️ Редактирование сотрудника</h3>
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
                    <input type="text" id="fullname" name="fullname" class="form-control" value="<?= htmlspecialchars($employee['fullname']) ?>" required>
                </div>
                <div class="mb-3">
                    <label for="username" class="form-label">Имя пользователя *</label>
                    <input type="text" id="username" name="username" class="form-control" value="<?= htmlspecialchars($employee['username'] ?? '') ?>" required>
                </div>
                <div class="mb-3">
                    <label for="position" class="form-label">Должность</label>
                    <input type="text" id="position" name="position" class="form-control" value="<?= htmlspecialchars($employee['position']) ?>">
                </div>
                <div class="mb-3">
                    <label for="salary" class="form-label">Зарплата (в час)</label>
                    <input type="number" id="salary" name="salary" class="form-control" step="0.01" value="<?= htmlspecialchars($employeeSalaryValue) ?>" placeholder="Например: 150.00">
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Пароль (оставьте пусто, чтобы не менять)</label>
                    <input type="password" id="password" name="password" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary">💾 Сохранить</button>
            </form>
        </div>
    </div>
</div>

<?php include("footer.php"); ?>

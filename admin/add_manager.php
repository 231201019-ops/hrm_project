<?php
session_start();
if(!isset($_SESSION['username']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

include("../config/db.php");
include("../includes/header.php");
include("../includes/sidebar.php");

$error = "";
$success = "";

if($_SERVER['REQUEST_METHOD'] == "POST"){
    $fullname = trim($_POST['fullname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = trim($_POST['role'] ?? '');

    if($fullname && $username && $password && $role){
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users (fullname, username, password, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $fullname, $username, $hashed, $role);

        if($stmt->execute()){
            $success = "Менеджер ийгиликтүү кошулду!";
        } else {
            $error = "Каталык: " . $conn->error;
        }
    } else {
        $error = "Бардык талааларды толтуруңуз!";
    }
}
?>

<div class="main">
    <div class="container mt-4" style="max-width:600px;">
        <h3>Менеджер кошуу</h3>

        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label>Толук аты</label>
                <input type="text" name="fullname" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Логин</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Сырсөз</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Роль</label>
                <select name="role" class="form-control" required>
                    <option value="">-- Тандоо --</option>
                    <option value="employee_manager">Кызматкерлердин менеджери</option>
                    <option value="sales_manager">Сатуу менеджери</option>
                    <option value="project_manager">Проект менеджери</option>
                    <option value="salary_manager">Айлык акы берүүчү менеджер</option>
                    <option value="vip_manager">VIP кызматкерлер менен байланыш курган менеджер</option>
                </select>
            </div>
            <button class="btn btn-primary">Кошуу</button>
        </form>
    </div>
</div>

<style>
.main {
    margin-left: 250px; /* sidebar туурасы */
    padding: 20px;
}

body.dark-mode { 
    background:#1e1e2f; 
    color:#fff; 
}

body.dark-mode .card, body.dark-mode .container {
    background:#2e2e3e;
    color:#fff;
}

input.form-control, select.form-control {
    background:#fff;
    color:#000;
}

body.dark-mode input.form-control, body.dark-mode select.form-control {
    background:#3b3b4d;
    color:#fff;
}
</style>

<?php include("../includes/footer.php"); ?>


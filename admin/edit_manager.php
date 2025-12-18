<?php
session_start();
if(!isset($_SESSION['username']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

include("../config/db.php");
include("../includes/header.php");
include("../includes/sidebar.php");

$id = intval($_GET['id'] ?? 0);
if(!$id) header("Location: users_employees.php");

// Алгачкы маалымат
$stmt = $conn->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
$manager = $res->fetch_assoc();
$stmt->close();

if(!$manager){
    header("Location: users_employees.php");
    exit;
}

$error = "";
$success = "";

if($_SERVER['REQUEST_METHOD'] == "POST"){
    $fullname = trim($_POST['fullname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = trim($_POST['role'] ?? '');

    if($fullname && $username && $role){
        if($password){
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET fullname=?, username=?, password=?, role=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssi", $fullname, $username, $hashed, $role, $id);
        } else {
            $sql = "UPDATE users SET fullname=?, username=?, role=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssi", $fullname, $username, $role, $id);
        }

        if($stmt->execute()){
            $success = "Менеджер ийгиликтүү өзгөртүлдү!";
            $manager['fullname'] = $fullname;
            $manager['username'] = $username;
            $manager['role'] = $role;
        } else {
            $error = "Каталык: ".$conn->error;
        }
        $stmt->close();
    } else {
        $error = "Бардык талааларды толтуруңуз!";
    }
}
?>

<div class="main">
    <div class="container mt-4" style="max-width:600px;">
        <h3>Менеджерди өзгөртүү</h3>

        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label>Толук аты</label>
                <input type="text" name="fullname" class="form-control" value="<?php echo htmlspecialchars($manager['fullname']); ?>" required>
            </div>

            <div class="mb-3">
                <label>Логин</label>
                <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($manager['username']); ?>" required>
            </div>

            <div class="mb-3">
                <label>Сырсөз (жаңы сырсөз жазсаңыз гана өзгөрөт)</label>
                <input type="password" name="password" class="form-control">
            </div>

            <div class="mb-3">
                <label>Роль</label>
                <select name="role" class="form-control" required>
                    <option value="">-- Тандоо --</option>
                    <option value="employee_manager" <?php if($manager['role']=='employee_manager') echo 'selected'; ?>>Кызматкерлердин менеджери</option>
                    <option value="sales_manager" <?php if($manager['role']=='sales_manager') echo 'selected'; ?>>Сатуу менеджери</option>
                    <option value="project_manager" <?php if($manager['role']=='project_manager') echo 'selected'; ?>>Проект менеджери</option>
                    <option value="salary_manager" <?php if($manager['role']=='salary_manager') echo 'selected'; ?>>Айлык акы берүүчү менеджер</option>
                    <option value="vip_manager" <?php if($manager['role']=='vip_manager') echo 'selected'; ?>>VIP кызматкерлер менен байланыш курган менеджер</option>
                </select>
            </div>

            <button class="btn btn-primary">Өзгөртүү</button>
            <a href="users_employees.php" class="btn btn-secondary">Артка</a>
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

body.dark-mode .container {
    background:#2e2e3e;
    color:#fff;
}

body.dark-mode input.form-control, body.dark-mode select.form-control {
    background:#3b3b4d;
    color:#fff;
}
</style>

<?php include("../includes/footer.php"); ?>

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
if(!$id){
    header("Location: employees.php");
    exit;
}

// Employees маалымат
$stmt = $conn->prepare("
    SELECT e.*, u.username 
    FROM employees e 
    LEFT JOIN users u ON e.user_id = u.id 
    WHERE e.id=?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
$emp = $res->fetch_assoc();

if(!$emp){
    header("Location: employees.php");
    exit;
}

$error = "";
$success = "";

// Departments тизмеси dropdown үчүн
$dept_res = $conn->query("SELECT id, name FROM departments ORDER BY name ASC");

if($_SERVER['REQUEST_METHOD'] == "POST"){
    $fullname      = trim($_POST['fullname']);
    $email         = trim($_POST['email']);
    $department_id = intval($_POST['department_id']);
    $position      = trim($_POST['position']);
    $phone         = trim($_POST['phone']);
    $username      = trim($_POST['username']);
    $password      = trim($_POST['password']);

    if(!$fullname || !$email || !$username){
        $error = "Бардык негизги талааларды толтуруңуз!";
    } else {
        // users таблицасы UPDATE
        if($password){
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $u = $conn->prepare("UPDATE users SET username=?, password=?, fullname=? WHERE id=?");
            $u->bind_param("sssi", $username, $hash, $fullname, $emp['user_id']);
        } else {
            $u = $conn->prepare("UPDATE users SET username=?, fullname=? WHERE id=?");
            $u->bind_param("ssi", $username, $fullname, $emp['user_id']);
        }
        $u->execute();

        // employees таблицасы UPDATE
        $e = $conn->prepare("UPDATE employees SET fullname=?, email=?, department_id=?, position=?, phone=? WHERE id=?");
        $e->bind_param("ssissi", $fullname, $email, $department_id, $position, $phone, $id);

        if($e->execute()){
            $success = "Маалымат ийгиликтүү жаңыртылды!";
        } else {
            $error = "Каталык: ".$conn->error;
        }
    }
}
?>

<div class="container mt-4">
    <h3>Кызматкерди өзгөртүү</h3>

    <?php if($error) echo "<div class='alert alert-danger'>$error</div>"; ?>
    <?php if($success) echo "<div class='alert alert-success'>$success</div>"; ?>

    <form method="POST">
        
        <div class="mb-3">
            <label>Толук аты</label>
            <input type="text" name="fullname" class="form-control"
                   value="<?php echo htmlspecialchars($emp['fullname']); ?>" required>
        </div>

        <div class="mb-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control"
                   value="<?php echo htmlspecialchars($emp['email']); ?>" required>
        </div>

        <div class="mb-3">
            <label>Бөлүм (Department)</label>
            <select name="department_id" class="form-control">
                <option value="">-- Тандоо --</option>
                <?php while($dept = $dept_res->fetch_assoc()): ?>
                    <option value="<?php echo $dept['id']; ?>"
                        <?php if($dept['id'] == $emp['department_id']) echo "selected"; ?>>
                        <?php echo htmlspecialchars($dept['name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>Кызматы (Position)</label>
            <input type="text" name="position" class="form-control"
                   value="<?php echo htmlspecialchars($emp['position']); ?>">
        </div>

        <div class="mb-3">
            <label>Телефон</label>
            <input type="text" name="phone" class="form-control"
                   value="<?php echo htmlspecialchars($emp['phone']); ?>">
        </div>

        <div class="mb-3">
            <label>Логин</label>
            <input type="text" name="username" class="form-control"
                   value="<?php echo htmlspecialchars($emp['username']); ?>" required>
        </div>

        <div class="mb-3">
            <label>Жаңы пароль (ошондой калтырсаңыз — өзгөрбөйт)</label>
            <input type="password" name="password" class="form-control">
        </div>

        <button class="btn btn-primary">Сактоо</button>
        <a href="employees.php" class="btn btn-secondary">Артка</a>

    </form>
</div>

<?php include("../includes/footer.php"); ?>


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

<?php
session_start();
if(!isset($_SESSION['username']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

include("../config/db.php");
include("../includes/header.php");
include("../includes/sidebar.php");

$errors = [];
$success = "";

// Departments тизмесин алуу
$dept_res = $conn->query("SELECT id, name FROM departments ORDER BY name ASC");

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $fullname      = trim($_POST['fullname'] ?? '');
    $email         = trim($_POST['email'] ?? '');
    $position      = trim($_POST['position'] ?? '');
    $phone         = trim($_POST['phone'] ?? '');
    $username      = trim($_POST['username'] ?? '');
    $password      = trim($_POST['password'] ?? '');
    $department_id = intval($_POST['department_id'] ?? 0);

    if(!$fullname) $errors[] = "Толук аты киргизиңиз.";
    if(!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Туура email киргизиңиз.";
    if(!$username) $errors[] = "Логин киргизиңиз.";
    if(!$password) $errors[] = "Пароль киргизиңиз.";

    if(empty($errors)){
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // Алгач users таблицага кошуу
        $stmt1 = $conn->prepare("INSERT INTO users (username, password, role, fullname) VALUES (?, ?, 'employee', ?)");
        $stmt1->bind_param("sss", $username, $hash, $fullname);

        if($stmt1->execute()){
            $user_id = $stmt1->insert_id;

            // Employees таблицага кошуу
            $stmt2 = $conn->prepare("INSERT INTO employees (user_id, fullname, email, department_id, position, phone) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt2->bind_param("isssis", $user_id, $fullname, $email, $department_id, $position, $phone);

            if($stmt2->execute()){
                $success = "Кызматкер ийгиликтүү кошулду!";
                $fullname = $email = $position = $phone = $username = $password = "";
            } else {
                $errors[] = "Employees кошуу ката: ".$conn->error;
            }
            $stmt2->close();
        } else {
            if($conn->errno == 1062) $errors[] = "Бул логин же email колдонулган.";
            else $errors[] = "Users кошуу ката: ".$conn->error;
        }
        $stmt1->close();
    }
}
?>

<div class="container mt-4">
    <h3>Кызматкер кошуу (department менен)</h3>

    <?php if($success) echo "<div class='alert alert-success'>$success</div>"; ?>
    <?php if(!empty($errors)) echo "<div class='alert alert-danger'><ul><li>".implode("</li><li>", $errors)."</li></ul></div>"; ?>

    <form method="POST">
        <div class="mb-3">
            <label>Толук аты</label>
            <input type="text" name="fullname" class="form-control" value="<?php echo htmlspecialchars($fullname ?? ''); ?>" required>
        </div>

        <div class="mb-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
        </div>

        <div class="mb-3">
            <label>Бөлүм</label>
            <select name="department_id" class="form-control">
                <option value="">-- Тандоо --</option>
                <?php while($dept = $dept_res->fetch_assoc()): ?>
                    <option value="<?php echo $dept['id']; ?>" <?php if(($department_id ?? 0)==$dept['id']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($dept['name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>Кызматы</label>
            <input type="text" name="position" class="form-control" value="<?php echo htmlspecialchars($position ?? ''); ?>">
        </div>

        <div class="mb-3">
            <label>Телефон</label>
            <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($phone ?? ''); ?>">
        </div>

        <div class="mb-3">
            <label>Логин</label>
            <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($username ?? ''); ?>" required>
        </div>

        <div class="mb-3">
            <label>Пароль</label>
            <input type="text" name="password" class="form-control" value="<?php echo htmlspecialchars($password ?? ''); ?>" required>
        </div>

        <button class="btn btn-primary">Сактоо</button>
        <a href="employees.php" class="btn btn-secondary">Артка</a>
    </form>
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

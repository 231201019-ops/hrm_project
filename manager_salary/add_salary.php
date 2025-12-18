<?php
session_start();
include("../config/db.php");

// Роль текшерүү
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'salary_manager'){
    header("Location: ../index.php"); 
    exit;
}

$success = '';
$error = '';

// Форманы жөнөтүү
if(isset($_POST['add_salary'])){
    $employee_id = $_POST['employee_id'];
    $amount = $_POST['amount'];
    $month = $_POST['month'];  // string
    $year = (int)$_POST['year'];    // integer
    $status = $_POST['status']; 

    if($employee_id && $amount && $month && $year && $status){
        $stmt = $conn->prepare("INSERT INTO salaries (employee_id, amount, month, year, status) VALUES (?,?,?,?,?)");
        $stmt->bind_param("idsis", $employee_id, $amount, $month, $year, $status); // ✅ i-d-s-i-s

        if($stmt->execute()){
            $success = "Айлык ийгиликтүү кошулду!";
        } else {
            $error = "Ката чыкты: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = "Бардык талааларды толтуруңуз!";
    }
}

// Кызматкерлерди тизмелөө
$employees = $conn->query("SELECT id, full_name FROM employees ORDER BY full_name ASC");
?>
<?php include("header.php"); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
<h3>➕ Айлык кошуу</h3>
<a href="salaries_list.php" class="btn btn-outline-secondary">← Артка</a>
</div>

<?php if($success): ?>
<div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>
<?php if($error): ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<form method="POST" class="card p-3 shadow-sm">

    <label>Кызматкер:</label>
    <select name="employee_id" class="form-control mb-2" required>
        <option value="">Тандаңыз</option>
        <?php while($e = $employees->fetch_assoc()): ?>
            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['full_name']) ?></option>
        <?php endwhile; ?>
    </select>

    <label>Айлык суммасы ($):</label>
    <input type="number" step="0.01" name="amount" class="form-control mb-2" required>

    <label>Ай:</label>
    <select name="month" class="form-control mb-2" required>
        <option>January</option><option>February</option><option>March</option>
        <option>April</option><option>May</option><option>June</option>
        <option>July</option><option>August</option><option>September</option>
        <option>October</option><option>November</option><option>December</option>
    </select>

    <label>Жыл:</label>
    <input type="number" name="year" class="form-control mb-2" required value="<?= date('Y'); ?>">

    <label>Статус:</label>
    <select name="status" class="form-control mb-3" required>
        <option value="paid">Paid</option>
        <option value="pending">Pending</option>
        <option value="cancelled">Cancelled</option>
    </select>

    <button class="btn btn-success" name="add_salary">💾 Сактоо</button>
    <a href="salaries_list.php" class="btn btn-secondary">Жокко чыгаруу</a>
</form>

<?php include("footer.php"); ?>

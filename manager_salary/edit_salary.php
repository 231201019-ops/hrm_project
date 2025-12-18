<?php
session_start();
include("../config/db.php");

// Роль текшерүү
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'salary_manager'){
    header("Location: ../index.php"); 
    exit;
}

// ID текшерүү
if(!isset($_GET['id']) || !is_numeric($_GET['id'])){
    header("Location: salaries_list.php");
    exit;
}

$id = (int)$_GET['id'];

// Айлык маалыматты алуу
$stmt = $conn->prepare("SELECT * FROM salaries WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$salary = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$salary){
    header("Location: salaries_list.php");
    exit;
}

// Update
if(isset($_POST['update_salary'])){
    $amount = $_POST['amount'];
    $month = $_POST['month'];
    $year = $_POST['year'];
    $status = $_POST['status'];

    $stm = $conn->prepare("UPDATE salaries SET amount=?, month=?, year=?, status=? WHERE id=?");
    $stm->bind_param("dissi", $amount, $month, $year, $status, $id);
    $stm->execute();
    $stm->close();

    $success = "Айлык ийгиликтүү жаңыртылды!";
}
?>
<?php include("header.php"); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
<h3>✏ Айлыкты өзгөртүү</h3>
<a href="salaries_list.php" class="btn btn-outline-secondary">← Артка</a>
</div>

<?php if(isset($success)) echo "<div class='alert alert-success'>$success</div>"; ?>

<form method="POST" class="card p-3 shadow-sm">

<label>Айлык суммасы:</label>
<input type="number" step="0.01" name="amount" class="form-control mb-2"
       value="<?= htmlspecialchars($salary['amount']) ?>" required>

<label>Ай:</label>
<select name="month" class="form-control mb-2" required>
    <?php 
    $months = ["January","February","March","April","May","June",
               "July","August","September","October","November","December"];
    foreach($months as $m): ?>
        <option value="<?= $m ?>" <?= ($salary['month']==$m ? "selected":"") ?>>
            <?= $m ?>
        </option>
    <?php endforeach; ?>
</select>

<label>Жыл:</label>
<input type="number" name="year" class="form-control mb-2"
       value="<?= htmlspecialchars($salary['year']) ?>" required>

<label>Статус:</label>
<select name="status" class="form-control mb-2">
    <option value="paid" <?= $salary['status']=="paid"?"selected":"" ?>>Paid</option>
    <option value="pending" <?= $salary['status']=="pending"?"selected":"" ?>>Pending</option>
</select>

<button class="btn btn-success" name="update_salary">💾 Сактоо</button>
<a href="salaries_list.php" class="btn btn-secondary">Жокко чыгаруу</a>

</form>

<?php include("footer.php"); ?>

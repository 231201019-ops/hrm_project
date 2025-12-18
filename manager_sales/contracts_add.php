<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'sales_manager'){
    header("Location: ../index.php");
    exit;
}

// Check if contracts table exists
$has_contracts = false;
$tcheck = $conn->query("SHOW TABLES LIKE 'contracts'");
if($tcheck && $tcheck->num_rows > 0){
    $has_contracts = true;
}

if($has_contracts && isset($_POST['add_contract'])){
    $employee_id = $_POST['employee_id'];
    $file = $_FILES['file_path']['name'];
    $tmp = $_FILES['file_path']['tmp_name'];

    $folder = "uploads/contracts/";
    if(!is_dir($folder)) mkdir($folder, 0777, true);

    $path = $folder . time() . "_" . $file;

    if(move_uploaded_file($tmp, $path)){
        $conn->query("INSERT INTO contracts (employee_id, file_path) VALUES ('$employee_id', '$path')");
        $success = "Договор ийгиликтүү кошулду!";
    } else {
        $error = "Файлды кошууда ката кетти!";
    }
}

// кызматкерлердин тизмеси
$employees = $has_contracts ? $conn->query("SELECT id, full_name FROM employees ORDER BY full_name ASC") : null;
?>
<?php include("header.php"); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="text-success">➕ Договор кошуу</h3>
    <a href="contracts.php" class="btn btn-back">← Артка</a>
</div>

<?php if(!$has_contracts): ?>
<div class="alert alert-warning">
    <h5>⚠️ Таблица договоров жок</h5>
    <p>Администратор таблицаны түзгөндөн кийин договор кошуу жеткиликтүү болот.</p>
</div>
<?php endif; ?>
<?php if(isset($success)): ?>
<div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<?php if(isset($error)): ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<div class="row justify-content-center">
<div class="col-md-8">
<div class="sales-form">
    <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label class="form-label">Кызматкер тандаңыз:</label>
            <select name="employee_id" class="form-control" required>
                <option value="">Тандаңыз</option>
                <?php while($e = $employees->fetch_assoc()): ?>
                    <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['full_name']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Договор файлын жүктөө:</label>
            <input type="file" name="file_path" class="form-control" required>
        </div>

        <button class="btn btn-sales-primary w-100" name="add_contract">💾 Кошуу</button>
    </form>
</div>
</div>
</div>

<?php include("footer.php"); ?>

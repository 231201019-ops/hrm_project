<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'sales_manager'){
    header("Location: ../index.php");
    exit;
}

$contracts = $conn->query("SELECT id, file_path FROM contracts ORDER BY id DESC");
// Check tables exist
$has_contracts = false;
$check1 = $conn->query("SHOW TABLES LIKE 'contracts'");
if($check1 && $check1->num_rows > 0){
    $has_contracts = true;
}

if($has_contracts && isset($_POST['upload'])){
    $contract_id = $_POST['contract_id'];
    $file = $_FILES['signed_file']['name'];
    $tmp = $_FILES['signed_file']['tmp_name'];

    $folder = "uploads/signed/";
    if(!is_dir($folder)) mkdir($folder, 0777, true);

    $path = $folder . time() . "_" . $file;

    if(move_uploaded_file($tmp, $path)){
        $conn->query("INSERT INTO signed_documents (contract_id, signed_file) 
                      VALUES ('$contract_id', '$path')");
        $success = "Файл ийгиликтүү жүктөлдү!";
    } else {
        $error = "Файлды жүктөө учурунда ката кетти!";
    }
}
?>
<?php include("header.php"); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="text-success">📝 Кол коюлган документ жүктөө</h3>
    <a href="signed_docs.php" class="btn btn-back">← Артка</a>
</div>

<?php if(isset($success)): ?>
<div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<?php if(isset($error)): ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<div class="row justify-content-center">
<div class="col-md-8">
<div class="sales-form">

    <?php if(!$has_contracts): ?>
    <div class="alert alert-warning">
        <h5>⚠️ Таблица договоров жок</h5>
        <p>Администратор таблицаны түзгөндөн кийин бул функция иштейт.</p>
    </div>
    <?php else: ?>
    <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label class="form-label">Договор тандаңыз:</label>
            <select name="contract_id" class="form-control" required>
                <option value="">Тандаңыз</option>
                <?php while($c = $contracts->fetch_assoc()): ?>
                    <option value="<?= $c['id'] ?>">Договор #<?= $c['id'] ?></option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Файл жүктөө:</label>
            <input type="file" name="signed_file" class="form-control" required>
        </div>

        <button class="btn btn-sales-primary w-100" name="upload">📤 Жүктөө</button>
    </form>
    <?php endif; ?>
</div>
</div>
</div>

<?php include("footer.php"); ?>

<?php
session_start();
include("../config/db.php");
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'sales_manager'){
    header("Location: ../index.php"); exit;
}

$id = (int)($_GET['id'] ?? 0);
$message = "";

$stmt = $conn->prepare("SELECT * FROM sales WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
if(!$data){ echo "Маалымат табылган жок!"; exit; }

if($_SERVER['REQUEST_METHOD']=="POST"){
    $client = $_POST['client'];
    $amount = $_POST['amount'];
    $sale_date = $_POST['sale_date'];
    $status = $_POST['status'] ?? 'Pending';

    if($client && $amount && $sale_date){
        $stmt = $conn->prepare("UPDATE sales SET client=?, amount=?, sale_date=?, status=? WHERE id=?");
        $stmt->bind_param("sdssi",$client,$amount,$sale_date,$status,$id);
        if($stmt->execute()){
            $message = "<div class='alert alert-success'>Ийгиликтүү жаңыртылды!</div>";
        } else $message = "<div class='alert alert-danger'>Ката чыкты!</div>";
    } else $message = "<div class='alert alert-danger'>Бардык талааларды толтуруңуз!</div>";
}
?>
<?php include("header.php"); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="text-success">✏️ Сатуу өзгөртүү</h3>
    <a href="sales_list.php" class="btn btn-back">← Артка</a>
</div>

<div class="row justify-content-center">
<div class="col-md-8">
<div class="sales-form">
<?= $message ?>
<form method="POST">
    <div class="mb-3">
        <label class="form-label">Клиент:</label>
        <input type="text" name="client" class="form-control" value="<?= $data['client'] ?>" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Сумма (₺):</label>
        <input type="number" name="amount" step="0.01" class="form-control" value="<?= $data['amount'] ?>" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Дата:</label>
        <input type="date" name="sale_date" class="form-control" value="<?= $data['sale_date'] ?>" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Статус:</label>
        <select name="status" class="form-control">
            <option value="Pending" <?= $data['status']=='Pending'?'selected':'' ?>>⏳ Pending</option>
            <option value="Completed" <?= $data['status']=='Completed'?'selected':'' ?>>✓ Completed</option>
            <option value="Cancelled" <?= $data['status']=='Cancelled'?'selected':'' ?>>✗ Cancelled</option>
        </select>
    </div>

    <button class="btn btn-sales-primary w-100 mt-4">💾 Жаңыртуу</button>
</form>
</div>
</div>
</div>

<?php include("footer.php"); ?>

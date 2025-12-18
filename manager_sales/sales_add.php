<?php
session_start();
include("../config/db.php");
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'sales_manager'){
    header("Location: ../index.php"); exit;
}

$message = "";

// Получаем список сотрудников
$employees = $conn->query("SELECT e.id, e.user_id, e.full_name FROM employees e ORDER BY e.full_name");

if($_SERVER['REQUEST_METHOD']=="POST"){
    $client = $_POST['client'];
    $amount = $_POST['amount'];
    $sale_date = $_POST['sale_date'];
    $employee_id = isset($_POST['employee_id']) ? (int)$_POST['employee_id'] : 0; // employees.id
    $status = $_POST['status'] ?? 'Pending';

    if($client && $amount && $sale_date){
        $stmt = $conn->prepare("INSERT INTO sales (employee_id, client, amount, sale_date, status) VALUES (?,?,?,?,?)");
        $stmt->bind_param("isdss",$employee_id,$client,$amount,$sale_date,$status);
        if($stmt->execute()){
            $message = "<div class='alert alert-success'>Сатуу ийгиликтүү кошулду!</div>";
        } else $message = "<div class='alert alert-danger'>Ката чыкты!</div>";
    } else $message = "<div class='alert alert-danger'>Бардык талааларды толтуруңуз!</div>";
}
?>
<?php include("header.php"); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="text-success">➕ Жаңы сатуу</h3>
    <a href="sales_list.php" class="btn btn-back">← Артка</a>
</div>

<div class="row justify-content-center">
<div class="col-md-8">
<div class="sales-form">
<?= $message ?>
<form method="POST">
    <div class="mb-3">
        <label class="form-label">Клиент:</label>
        <input type="text" name="client" class="form-control" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Продавец (сотрудник):</label>
        <select name="employee_id" class="form-control" required>
            <option value="">-- Выберите продавца --</option>
            <?php if($employees && $employees->num_rows > 0): ?>
                <?php while($emp = $employees->fetch_assoc()): ?>
                    <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['full_name']) ?></option>
                <?php endwhile; ?>
            <?php endif; ?>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Сумма (₺):</label>
        <input type="number" name="amount" step="0.01" class="form-control" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Дата:</label>
        <input type="date" name="sale_date" class="form-control" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Статус:</label>
        <select name="status" class="form-control">
            <option value="Pending">⏳ Pending</option>
            <option value="Completed">✓ Completed</option>
            <option value="Cancelled">✗ Cancelled</option>
        </select>
    </div>

    <button class="btn btn-sales-primary w-100 mt-4">💾 Сактоо</button>
</form>
</div>
</div>
</div>

<?php include("footer.php"); ?>

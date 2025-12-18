<?php
session_start();
include("../config/db.php");

// VIP менеджер гана кире алат
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'vip_manager'){
    header("Location: ../index.php");
    exit;
}

if(!isset($_GET['id']) || !is_numeric($_GET['id'])){
    die("ID табылган жок!");
}

$id = intval($_GET['id']);

// Клиентти алуу
$stmt = $conn->prepare("SELECT * FROM vip_clients WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();
$client = $stmt->get_result()->fetch_assoc();

if(!$client){
    die("Клиент табылган жок!");
}

$error = ""; 
$success = "";

if($_SERVER['REQUEST_METHOD'] == "POST"){
    $name = trim($_POST['name'] ?? '');
    $company = trim($_POST['company'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if(!$name || !$phone){
        $error = "Аты жана телефон сөзсүз толтурулушу керек!";
    } else {
        $stmt2 = $conn->prepare("UPDATE vip_clients SET name=?, company=?, phone=?, email=?, address=?, notes=? WHERE id=?");
        $stmt2->bind_param("ssssssi",$name,$company,$phone,$email,$address,$notes,$id);

        if($stmt2->execute()){
            $success = "Маалыматтар ийгиликтүү жаңыртылды!";
            // Клиент массивин жаңыртуу, форма үчүн
            $client['name'] = $name;
            $client['company'] = $company;
            $client['phone'] = $phone;
            $client['email'] = $email;
            $client['address'] = $address;
            $client['notes'] = $notes;
        } else {
            $error = "Ката: ".$conn->error;
        }
    }
}
?>
<?php include("header.php"); ?>

<div class="d-flex justify-content-between align-items-center mb-4 page-header">
    <h3>✏ VIP Клиентти оңдоо</h3>
    <a href="vip_list.php" class="btn btn-back">← Артка</a>
</div>

<?php if($error): ?>
<div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if($success): ?>
<div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="row justify-content-center">
<div class="col-md-8">
<div class="vip-card">
<form method="POST">
    <div class="mb-3">
        <label>Аты *</label>
        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($client['name'] ?? '') ?>" required>
    </div>

    <div class="mb-3">
        <label>Компания</label>
        <input type="text" name="company" class="form-control" value="<?= htmlspecialchars($client['company'] ?? '') ?>">
    </div>

    <div class="mb-3">
        <label>Телефон *</label>
        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($client['phone'] ?? '') ?>" required>
    </div>

    <div class="mb-3">
        <label>Email</label>
        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($client['email'] ?? '') ?>">
    </div>

    <div class="mb-3">
        <label>Адрес</label>
        <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($client['address'] ?? '') ?>">
    </div>

    <div class="mb-3">
        <label>Белгеме</label>
        <textarea name="notes" class="form-control"><?= htmlspecialchars($client['notes'] ?? '') ?></textarea>
    </div>

    <button class="btn btn-vip mt-3 w-100">💾 Жаңыртуу</button>
</form>
</div>

<?php include("footer.php"); ?>

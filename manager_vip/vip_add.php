<?php
session_start();
include("../config/db.php");
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'vip_manager'){
    header("Location: ../index.php"); exit;
}

$message = "";

if($_SERVER["REQUEST_METHOD"]=="POST"){
    $name = trim($_POST['name']);
    $company = trim($_POST['company']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    $notes = trim($_POST['notes']);

    if($name && $phone){
        $stmt = $conn->prepare("INSERT INTO vip_clients (name, company, phone, email, address, notes) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("ssssss",$name,$company,$phone,$email,$address,$notes);
        if($stmt->execute()){
            $message="<div class='alert alert-success'>VIP клиент кошулду!</div>";
        } else {
            $message="<div class='alert alert-danger'>Ката: ".$conn->error."</div>";
        }
        $stmt->close();
    } else $message="<div class='alert alert-warning'>Аты жана телефон сөзсүз толтурулсун!</div>";
}
?>
<?php include("header.php"); ?>

<div class="d-flex justify-content-between align-items-center mb-4 page-header">
    <h3>➕ Жаңы VIP клиент кошуу</h3>
    <a href="vip_list.php" class="btn btn-back">← Артка</a>
</div>

<div class="row justify-content-center">
<div class="col-md-8">
<div class="vip-card">
<?= $message ?>
<form method="POST">
<label>Аты *</label>
<input type="text" name="name" class="form-control" required>

<label>Компания</label>
<input type="text" name="company" class="form-control">

<label>Телефон *</label>
<input type="text" name="phone" class="form-control" required>

<label>Email</label>
<input type="email" name="email" class="form-control">

<label>Адрес</label>
<input type="text" name="address" class="form-control">

<label>Белгеме</label>
<textarea name="notes" class="form-control"></textarea>

<button class="btn btn-vip mt-3 w-100">💾 Сактоо</button>
</form>
</div>
</div>
</div>

<?php include("footer.php"); ?>

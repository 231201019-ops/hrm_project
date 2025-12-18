<?php
session_start();
if(!isset($_SESSION['username']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

include("../config/db.php");

$msg = "";

// Эгер форма тапшырылса
if(isset($_POST['submit'])){
    $name = trim($_POST['name']);
    $manager_id = $_POST['manager_id'] ? intval($_POST['manager_id']) : NULL;

    if($name == ""){
        $msg = "<div class='alert alert-danger'>Бөлүмдүн атын жазыңыз.</div>";
    } else {
        $stmt = $conn->prepare("INSERT INTO departments (name, manager_id) VALUES (?, ?)");
        $stmt->bind_param("si", $name, $manager_id);
        if($stmt->execute()){
            // багыттоо
            header("Location: departments.php");
            exit;
        } else {
            $msg = "<div class='alert alert-danger'>Ката: ".$conn->error."</div>";
        }
        $stmt->close();
    }
}

// Бул жерде гана HTML чыгат
include("../includes/header.php");
include("../includes/sidebar.php");
?>


<div class="main">
    <h3>Бөлүм кошуу</h3>

    <?= $msg ?>

    <form method="POST">
        <div class="mb-3">
            <label>Бөлүмдүн аты:</label>
            <input type="text" name="name" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>Менеджер ID (эгер жок болсо, бош калтырыңыз):</label>
            <input type="number" name="manager_id" class="form-control">
        </div>

        <button class="btn btn-success mt-3" name="submit">Сактоо</button>
        <a href="departments.php" class="btn btn-secondary mt-3">Артка</a>
    </form>
</div>

<?php include("../includes/footer.php"); ?>

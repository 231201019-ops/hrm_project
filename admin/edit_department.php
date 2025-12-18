<?php
session_start();
if(!isset($_SESSION['username']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

include("../config/db.php");
include("../includes/header.php");
include("../includes/sidebar.php");

if(!isset($_GET['id']) || !is_numeric($_GET['id'])){
    die("Бөлүм табылган жок!");
}

$id = intval($_GET['id']);

// Бөлүмдүн маалыматтарын алуу
$stmt = $conn->prepare("SELECT * FROM departments WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$dept = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$dept){
    die("Бөлүм табылган жок!");
}

$msg = "";

if(isset($_POST['submit'])){
    $name = trim($_POST['name']);
    $manager_id = $_POST['manager_id'] ? intval($_POST['manager_id']) : NULL;

    if($name == ""){
        $msg = "<div class='alert alert-danger'>Бөлүмдүн атын жазыңыз.</div>";
    } else {
        $stmt = $conn->prepare("UPDATE departments SET name=?, manager_id=? WHERE id=?");
        $stmt->bind_param("sii", $name, $manager_id, $id);
        if($stmt->execute()){
            $msg = "<div class='alert alert-success'>Бөлүм ийгиликтүү жаңыртылды!</div>";
            // Бөлүм массивин жаңыртуу
            $dept['name'] = $name;
            $dept['manager_id'] = $manager_id;
        } else {
            $msg = "<div class='alert alert-danger'>Ката: ".$conn->error."</div>";
        }
        $stmt->close();
    }
}
?>

<div class="main">
    <h3>Бөлүмдү өзгөртүү</h3>

    <?= $msg ?>

    <form method="POST">
        <div class="mb-3">
            <label>Бөлүмдүн аты:</label>
            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($dept['name'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
            <label>Менеджер ID (эгер жок болсо, бош калтырыңыз):</label>
            <input type="number" name="manager_id" class="form-control" value="<?= htmlspecialchars($dept['manager_id'] ?? '') ?>">
        </div>

        <button class="btn btn-primary" name="submit">Сактоо</button>
        <a href="departments.php" class="btn btn-secondary">Артка</a>
    </form>
</div>

<?php include("../includes/footer.php"); ?>

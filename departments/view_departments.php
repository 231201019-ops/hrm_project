<?php
session_start();
if(!isset($_SESSION['username']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}
include("../config/db.php");
$res = $conn->query("SELECT * FROM departments ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="ky">
<head>
<meta charset="UTF-8">
<title>Бөлүмдөр</title>
<link rel="stylesheet" href="../assets/bootstrap.min.css">
<link rel="stylesheet" href="design.css">
</head>
<body class="p-4">
<div class="container">
<h3>📂 Бөлүмдөр</h3>
<a href="add_department.php" class="btn btn-success mb-3">Бөлүм кошуу</a>
<?php if($res->num_rows == 0): ?>
    <div class="alert alert-info">Бөлүмдөр табылган жок.</div>
<?php else: ?>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>#</th>
                <th>Бөлүм</th>
                <th>Өзгөртүү / Өчүрүү</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $res->fetch_assoc()): ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td>
                    <a href="edit_department.php?id=<?= $row['id'] ?>" class="btn btn-primary btn-sm">Өзгөртүү</a>
                    <a href="delete_department.php?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Бул бөлүмдү өчүрөсүзбү?')">Өчүрүү</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
<?php endif; ?>
</div>
</body>
</html>

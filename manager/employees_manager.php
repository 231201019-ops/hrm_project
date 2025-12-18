<?php
session_start();
include("../config/db.php");

// Ролду текшерүү
if(!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['employee_manager','project_manager','hr_manager'])){
    header("Location: ../login.php"); 
    exit;
}

// Акыркы резюме алуу
$result = $conn->query("
SELECT 
    e.id AS emp_id, 
    e.fullname, 
    e.email, 
    e.position, 
    e.department, 
    e.phone,
    r.file_path AS resume_file, 
    r.uploaded_at AS resume_uploaded, 
    r.id AS resume_id
FROM employees e
LEFT JOIN resumes r 
    ON r.uploaded_at = (
        SELECT MAX(uploaded_at) 
        FROM resumes r2 
        WHERE r2.employee_id = e.id
    )
ORDER BY e.id ASC
");
?>

<!DOCTYPE html>
<html lang="ky">
<head>
<meta charset="UTF-8">
<title>Кызматкерлер Менеджери</title>
<link rel="stylesheet" href="../assets/bootstrap.min.css">
</head>
<body>
<div class="d-flex">

    <!-- Sidebar -->
    <?php include("sidebar.php"); ?>

    <!-- Content -->
    <div class="flex-grow-1 p-4" style="margin-left:240px;">

        <h3>Кызматкерлер Менеджери</h3>

        <table class="table table-bordered table-striped mt-3">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Толук аты</th>
                    <th>Email</th>
                    <th>Позиция</th>
                    <th>Бөлүм</th>
                    <th>Телефон</th>
                    <th>Резюме</th>
                    <th>Жүктөлгөн убакыт</th>
                    <th>Аction</th>
                </tr>
            </thead>

            <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['emp_id'] ?></td>
                    <td><?= htmlspecialchars($row['fullname']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= htmlspecialchars($row['position']) ?></td>
                    <td><?= htmlspecialchars($row['department']) ?></td>
                    <td><?= htmlspecialchars($row['phone']) ?></td>

                    <td>
                        <?php 
                        $path = "../uploads/resumes/" . $row['resume_file'];
                        if($row['resume_file'] && file_exists($path)): ?>
                            <a href="<?= $path ?>" target="_blank" class="btn btn-sm btn-primary">Көрүү</a>
                        <?php else: ?>
                            <span class="text-muted">Жүктөлө элек</span>
                        <?php endif; ?>
                    </td>

                    <td><?= $row['resume_uploaded'] ?: '-' ?></td>

                    <td>
                        <?php if($row['resume_id']): ?>
                            <a href="resume_delete.php?id=<?= $row['resume_id'] ?>" 
                               class="btn btn-danger btn-sm"
                               onclick="return confirm('Чын эле өчүрөсүзбү?')">
                                Өчүрүү
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

    </div>
</div>
</body>
</html>

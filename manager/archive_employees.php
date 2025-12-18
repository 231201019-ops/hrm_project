<?php
session_start();
include("../config/db.php");

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'hr_manager'){
    header("Location: ../index.php");
    exit;
}

// Архивге көчүрүлгөн кызматкерлер
$result = $conn->query("SELECT id, fullname, department, job_title, email
                        FROM employees
                        WHERE status='archived'
                        ORDER BY fullname ASC");

include("header.php");
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">📦 Архив сотрудников</h3>
        <a href="dashboard.php" class="btn btn-back">← Панель управления</a>
    </div>

    <div class="card manager-card">
        <div class="card-header">
            <h5 class="mb-0">Архивированные сотрудники</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="employeesTable" class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Имя</th>
                            <th>Отдел</th>
                            <th>Должность</th>
                            <th>Email</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $i=1; while($row=$result->fetch_assoc()): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><?= htmlspecialchars($row['fullname']) ?></td>
                            <td><?= htmlspecialchars($row['department'] ?? '–') ?></td>
                            <td><?= htmlspecialchars($row['job_title'] ?? '–') ?></td>
                            <td><?= htmlspecialchars($row['email'] ?? '–') ?></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include("footer.php"); ?>

<script>
$(document).ready(function(){
    $('#employeesTable').DataTable({
        "pageLength": 10,
        "lengthMenu": [5, 10, 25, 50]
    });
});
</script>

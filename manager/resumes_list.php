<?php
session_start();
include("../config/db.php");

// Кирүү укугу
if(!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['employee_manager','project_manager','hr_manager','admin'])){
    header("Location: ../login.php");
    exit;
}

// Ensure resumes table exists to avoid runtime errors
$chk = $conn->query("SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='resumes'");
$exists = 0;
if($chk){ $row = $chk->fetch_assoc(); $exists = intval($row['cnt'] ?? 0); }
if($exists === 0){
    $sql = "CREATE TABLE resumes (\n        id INT AUTO_INCREMENT PRIMARY KEY,\n        employee_id INT NOT NULL,\n        file_path VARCHAR(255) NOT NULL,\n        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,\n        CONSTRAINT fk_resumes_employee FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->query($sql);
}

// === Резюмени өчүрүү ===
if(isset($_GET['delete'])){
    $del_id = (int)$_GET['delete'];

    $res = $conn->query("SELECT file_path FROM resumes WHERE id=$del_id");
    if($row = $res->fetch_assoc()){
        $file = realpath(__DIR__ . "/../uploads/resumes/" . $row['file_path']);
        if($file && file_exists($file)) unlink($file);

        $conn->query("DELETE FROM resumes WHERE id=$del_id");
    }

    header("Location: resumes_list.php");
    exit;
}


$empCols = [];
$colRes = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='employees'");
if($colRes){ while($r = $colRes->fetch_assoc()) $empCols[] = $r['COLUMN_NAME']; }

$colName = in_array('fullname', $empCols) ? 'e.fullname' : (in_array('full_name', $empCols) ? 'e.full_name' : "''");
$colEmail = in_array('email', $empCols) ? 'e.email' : "''";
$colPosition = in_array('position', $empCols) ? 'e.position' : "''";
$colDept = in_array('department', $empCols) ? 'e.department' : (in_array('department_id',$empCols) ? 'e.department_id' : "''");
$colPhone = in_array('phone', $empCols) ? 'e.phone' : "''";

$sql = "
SELECT 
    e.id AS emp_id,
    {$colName} AS fullname,
    {$colEmail} AS email,
    {$colPosition} AS position,
    {$colDept} AS department,
    {$colPhone} AS phone,
    r.id AS resume_id,
    r.file_path,
    r.uploaded_at
FROM employees e
LEFT JOIN resumes r
    ON r.id = (
        SELECT id 
        FROM resumes 
        WHERE employee_id = e.id
        ORDER BY uploaded_at DESC
        LIMIT 1
    )
ORDER BY e.id ASC;
";

$result = $conn->query($sql);

include("header.php");
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">📄 Резюме сотрудников</h3>
        <a href="dashboard.php" class="btn btn-back">← Панель управления</a>
    </div>

    <div class="card manager-card">
        <div class="card-header">
            <h5 class="mb-0">Все резюме</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="resumesTable" class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Сотрудник</th>
                            <th>Email</th>
                            <th>Позиция</th>
                            <th>Отдел</th>
                            <th>Телефон</th>
                            <th>Резюме</th>
                            <th>Загружено</th>
                            <th>Действие</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php 
                    $i = 1;
                    while($row = $result->fetch_assoc()):
                        $file_real = realpath(__DIR__ . "/../uploads/resumes/" . $row['file_path']);
                        $file_web  = "../uploads/resumes/" . $row['file_path'];
                    ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><?= htmlspecialchars($row['fullname']) ?></td>
                            <td><?= htmlspecialchars($row['email']) ?></td>
                            <td><?= htmlspecialchars($row['position'] ?? '–') ?></td>
                            <td><?= htmlspecialchars($row['department'] ?? '–') ?></td>
                            <td><?= htmlspecialchars($row['phone'] ?? '–') ?></td>
                            <td>
                                <?php if($row['file_path'] && $file_real && file_exists($file_real)): ?>
                                    <a href="<?= $file_web ?>" target="_blank" class="btn btn-primary btn-sm">📥 Скачать</a>
                                <?php else: ?>
                                    <span class="text-muted">–</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $row['uploaded_at'] ?? '–' ?></td>
                            <td>
                                <?php if($row['resume_id']): ?>
                                    <a href="resumes_list.php?delete=<?= $row['resume_id'] ?>"
                                       onclick="return confirm('Удалить это резюме?')"
                                       class="btn btn-danger btn-sm">🗑️</a>
                                <?php else: ?>
                                    <span class="text-muted">–</span>
                                <?php endif; ?>
                            </td>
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
    $('#resumesTable').DataTable({
        "pageLength": 10,
        "lengthMenu": [5, 10, 25, 50]
    });
});
</script>
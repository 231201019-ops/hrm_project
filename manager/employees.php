<?php
session_start();
include("../config/db.php");

// Тек Employee Manager ролу кире алат
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'employee_manager'){
    header("Location: ../index.php");
    exit;
}

$msg = "";

// Delete функциясы
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    // user_id алуу
    $res = $conn->query("SELECT user_id FROM employees WHERE id=$id LIMIT 1");
    $emp = $res->fetch_assoc();
    $conn->query("DELETE FROM employees WHERE id=$id");
    if($emp['user_id']) $conn->query("DELETE FROM users WHERE id=".$emp['user_id']);
    $_SESSION['success'] = "Кызматкер өчүрүлдү!";
    header("Location: employees.php");
    exit;
}

// Бардык кызматкерлерди алуу
$result = $conn->query("SELECT e.*, u.username FROM employees e LEFT JOIN users u ON e.user_id=u.id ORDER BY e.id DESC");

include("header.php");
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">👥 Управление сотрудниками</h3>
        <a href="dashboard.php" class="btn btn-back">← Панель управления</a>
    </div>

    <?php if(!empty($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?= $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <div class="card manager-card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Все сотрудники</h5>
            <a href="employees_add.php" class="btn btn-success btn-sm">➕ Добавить сотрудника</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="employeesTable" class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Имя</th>
                            <th>Имя пользователя</th>
                            <th>Позиция</th>
                            <th>Действие</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while($row=$result->fetch_assoc()): 
                        $name = $row['fullname'] ?? $row['full_name'] ?? $row['username'] ?? '';
                    ?>
                        <tr>
                            <td><?= $row['id'] ?></td>
                            <td><?= htmlspecialchars($name) ?></td>
                            <td><?= htmlspecialchars($row['username'] ?? '–') ?></td>
                            <td><?= htmlspecialchars($row['position'] ?? '–') ?></td>
                            <td>
                                <a href="view_employee.php?id=<?= $row['id'] ?>" class="btn btn-info btn-sm">📖</a>
                                <a href="employees_edit.php?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm">✏️</a>
                                <a href="employees.php?delete=<?= $row['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Вы уверены?')">🗑️</a>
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
    $('#employeesTable').DataTable({
        "pageLength": 10,
        "lengthMenu": [5, 10, 25, 50],
        "language": {
            "search": "Поиск:",
            "paginate": {
                "first": "Первая",
                "last": "Последняя",
                "next": "Следующая",
                "previous": "Предыдущая"
            }
        }
    });
});
</script>


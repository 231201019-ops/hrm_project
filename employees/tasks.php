<?php
session_start();
include('../config/db.php');

// Check employee role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'employee') {
    header("Location: employee_login.php");
    exit();
}

$user_id = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? null;
$fullname = $_SESSION['fullname'] ?? $_SESSION['user']['fullname'] ?? 'Employee';

// Fetch tasks assigned to this employee
// Safely check if tasks table exists to avoid fatal errors
$tasks = null; $tasksNotice = null;
$hasTasksTable = false;
$chk = $conn->query("SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tasks'");
if($chk){
    $row = $chk->fetch_assoc();
    $hasTasksTable = intval($row['cnt'] ?? 0) > 0;
}

if($hasTasksTable){
    try {
        $stmt = $conn->prepare("SELECT * FROM tasks WHERE assigned_to=? ORDER BY due_date ASC");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $tasks = $stmt->get_result();
    } catch (mysqli_sql_exception $ex) {
        $tasks = null;
        $tasksNotice = "Ката: Задачи таблицасын окууда көйгөй бар (".htmlspecialchars($ex->getMessage()).").";
    }
} else {
    $tasksNotice = "📭 Таблица задач ('tasks') табылган жок. Администратордон орнотууну сураныңыз.";
}

include("header.php");
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">✅ Мои задачи</h3>
        <a href="dashboard.php" class="btn btn-back">← Артка</a>
    </div>

    <div class="card employee-card">
        <div class="card-header">
            <h5 class="mb-0">📝 Список задач</h5>
        </div>
        <div class="card-body">
            <?php if($tasks && $tasks->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Задача</th>
                                <th>Приоритет</th>
                                <th>Срок</th>
                                <th>Статус</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while($task = $tasks->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($task['title'] ?? '') ?></td>
                                <td>
                                    <?php 
                                    $priority = $task['priority'] ?? 'normal';
                                    $badges = [
                                        'high' => '<span class="badge bg-danger">Высокий</span>',
                                        'medium' => '<span class="badge bg-warning">Средний</span>',
                                        'low' => '<span class="badge bg-info">Низкий</span>',
                                        'normal' => '<span class="badge bg-secondary">Обычный</span>'
                                    ];
                                    echo $badges[$priority] ?? '<span class="badge bg-secondary">Не указан</span>';
                                    ?>
                                </td>
                                <td><?= htmlspecialchars($task['due_date'] ?? '–') ?></td>
                                <td>
                                    <?php 
                                    $status = $task['status'] ?? 'pending';
                                    $statuses = [
                                        'completed' => '<span class="badge bg-success">✓ Завершено</span>',
                                        'in_progress' => '<span class="badge bg-primary">⏳ В процессе</span>',
                                        'pending' => '<span class="badge bg-secondary">⊘ Ожидает</span>'
                                    ];
                                    echo $statuses[$status] ?? '<span class="badge bg-secondary">Неизвестно</span>';
                                    ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <?= $tasksNotice ? htmlspecialchars($tasksNotice) : "📭 У вас нет назначенных задач." ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include("footer.php"); ?>

<?php
session_start();
include(__DIR__ . "/../config/db.php");

if(!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['employee_manager','admin'])){
    header("Location: ../index.php");
    exit;
}

function ensureTasksTable($conn){
    $chk = $conn->query("SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tasks'");
    $exists = 0;
    if($chk){ $row = $chk->fetch_assoc(); $exists = intval($row['cnt'] ?? 0); }
    if($exists === 0){
        $sql = "CREATE TABLE tasks (\n            id INT AUTO_INCREMENT PRIMARY KEY,\n            title VARCHAR(255) NOT NULL,\n            description TEXT NULL,\n            priority ENUM('low','normal','medium','high') DEFAULT 'normal',\n            status ENUM('pending','in_progress','completed') DEFAULT 'pending',\n            assigned_to INT NOT NULL,\n            due_date DATE NULL,\n            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,\n            CONSTRAINT fk_tasks_user FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE CASCADE\n        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $conn->query($sql);
    }
}
ensureTasksTable($conn);

// Fetch tasks with assignee names
$sql = "SELECT t.*, COALESCE(u.fullname, u.username) AS assignee\n        FROM tasks t LEFT JOIN users u ON u.id = t.assigned_to\n        ORDER BY t.created_at DESC";
$res = $conn->query($sql);
$tasks = [];
if($res){ while($r = $res->fetch_assoc()) $tasks[] = $r; }

include(__DIR__ . "/header.php");
?>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">🗂️ Задачи</h3>
        <div>
            <a href="tasks_create.php" class="btn btn-success me-2">➕ Создать задачу</a>
        </div>
    </div>

    <div class="card manager-card">
        <div class="card-header">
            <h5 class="mb-0">Список задач</h5>
        </div>
        <div class="card-body">
            <?php if(count($tasks) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Название</th>
                                <th>Сотрудник</th>
                                <th>Приоритет</th>
                                <th>Срок</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($tasks as $t): ?>
                            <tr>
                                <td><?= intval($t['id']) ?></td>
                                <td><?= htmlspecialchars($t['title']) ?></td>
                                <td><?= htmlspecialchars($t['assignee'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($t['priority']) ?></td>
                                <td><?= htmlspecialchars($t['due_date'] ?? '—') ?></td>
                                <td>
                                    <?php
                                    $status = $t['status'] ?? 'pending';
                                    $map = [
                                        'completed' => '<span class="badge bg-success">Завершено</span>',
                                        'in_progress' => '<span class="badge bg-primary">В процессе</span>',
                                        'pending' => '<span class="badge bg-secondary">Ожидает</span>'
                                    ];
                                    echo $map[$status] ?? '<span class="badge bg-secondary">Неизвестно</span>';
                                    ?>
                                </td>
                                <td>
                                    <?php if(($t['status'] ?? 'pending') !== 'completed'): ?>
                                        <a href="tasks_edit.php?id=<?= intval($t['id']) ?>" class="btn btn-sm btn-outline-primary">✏️ Редактировать</a>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-outline-secondary" disabled>✔️ Завершено</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">Пока задач нет. Создайте первую задачу.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include(__DIR__ . "/footer.php"); ?>

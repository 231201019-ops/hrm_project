<?php
session_start();
include(__DIR__ . "/../config/db.php");

// Only Employee Manager or Admin
if(!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['employee_manager','admin'])){
    header("Location: ../index.php");
    exit;
}

// Ensure tasks table exists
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

$msg = ""; $err = "";

// Handle create task
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $assigned_to = intval($_POST['assigned_to'] ?? 0);
    $due_date = trim($_POST['due_date'] ?? '');
    $priority = trim($_POST['priority'] ?? 'normal');

    if($title === '' || $assigned_to <= 0){
        $err = "Заполните обязательные поля: название и сотрудник.";
    } else {
        // Normalize date to YYYY-MM-DD if provided like dd.mm.yyyy
        if($due_date !== ''){
            if(preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $due_date, $m)){
                $due_date = $m[3].'-'.$m[2].'-'.$m[1];
            }
        } else {
            $due_date = null;
        }
        $stmt = $conn->prepare("INSERT INTO tasks (title, description, priority, status, assigned_to, due_date) VALUES (?, ?, ?, 'pending', ?, ?)");
        if($due_date){
            $stmt->bind_param("sssis", $title, $description, $priority, $assigned_to, $due_date);
        } else {
            // pass NULL for date
            $null = null;
            $stmt->bind_param("sssis", $title, $description, $priority, $assigned_to, $null);
        }
        if($stmt->execute()){
            $msg = "Задача успешно создана.";
        } else {
            $err = "Ошибка при создании задачи: ".$conn->error;
        }
        $stmt->close();
    }
}

// Fetch employees for dropdown
$employees = [];
$res = $conn->query("SELECT id, fullname, username FROM users WHERE role='employee' ORDER BY fullname, username");
if($res){
    while($row = $res->fetch_assoc()) $employees[] = $row;
}

include(__DIR__ . "/header.php");
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">✅ Создать новую задачу</h3>
        <a href="dashboard.php" class="btn btn-back">← Назад</a>
    </div>

    <?php if($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

    <div class="card manager-card">
        <div class="card-header"><h5 class="mb-0">📋 Форма задачи</h5></div>
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Название задачи *</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Описание</label>
                    <textarea name="description" class="form-control" rows="4"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Назначить *</label>
                    <select name="assigned_to" class="form-select" required>
                        <option value="">— Выберите сотрудника —</option>
                        <?php foreach($employees as $e): ?>
                            <option value="<?= intval($e['id']) ?>"><?= htmlspecialchars($e['fullname'] ?: $e['username']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Срок выполнения</label>
                    <input type="text" name="due_date" class="form-control" placeholder="дд.мм.гггг">
                </div>
                <div class="mb-3">
                    <label class="form-label">Приоритет</label>
                    <select name="priority" class="form-select">
                        <option value="normal">Обычный</option>
                        <option value="low">Низкий</option>
                        <option value="medium">Средний</option>
                        <option value="high">Высокий</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">💾 Создать задачу</button>
            </form>
        </div>
    </div>
</div>

<?php include(__DIR__ . "/footer.php"); ?>

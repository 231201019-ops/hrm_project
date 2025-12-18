<?php
session_start();
include(__DIR__ . "/../config/db.php");

if(!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['employee_manager','admin'])){
    header("Location: ../index.php");
    exit;
}

$id = intval($_GET['id'] ?? 0);
if($id <= 0){ header("Location: tasks_list.php"); exit; }

// Ensure table exists to avoid crashes
function tasksTableExists($conn){
    $chk = $conn->query("SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tasks'");
    if(!$chk) return false; $row = $chk->fetch_assoc(); return intval($row['cnt'] ?? 0) > 0;
}
if(!tasksTableExists($conn)){ header("Location: tasks_list.php"); exit; }

// Load task
$stmt = $conn->prepare("SELECT * FROM tasks WHERE id=? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$task = $stmt->get_result()->fetch_assoc();
$stmt->close();
if(!$task){ header("Location: tasks_list.php"); exit; }

// Block editing if already completed
$blocked = ($task['status'] ?? 'pending') === 'completed';
$msg = ""; $err = "";

// Fetch employees for dropdown
$employees = [];
$res = $conn->query("SELECT id, fullname, username FROM users WHERE role='employee' ORDER BY fullname, username");
if($res){ while($r = $res->fetch_assoc()) $employees[] = $r; }

if($_SERVER['REQUEST_METHOD'] === 'POST' && !$blocked){
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $assigned_to = intval($_POST['assigned_to'] ?? 0);
    $due_date = trim($_POST['due_date'] ?? '');
    $priority = trim($_POST['priority'] ?? 'normal');
    $status = trim($_POST['status'] ?? 'pending');

    if($title === '' || $assigned_to <= 0){
        $err = "Заполните обязательные поля: название и сотрудник.";
    } else {
        // Normalize date dd.mm.yyyy -> yyyy-mm-dd
        if($due_date !== '' && preg_match('/^(\\d{2})\\.(\\d{2})\\.(\\d{4})$/', $due_date, $m)){
            $due_date = $m[3].'-'.$m[2].'-'.$m[1];
        }
        if($due_date === '') $due_date = null;

        $stmt = $conn->prepare("UPDATE tasks SET title=?, description=?, priority=?, status=?, assigned_to=?, due_date=? WHERE id=?");
        if($due_date){
            $stmt->bind_param("ssssisi", $title, $description, $priority, $status, $assigned_to, $due_date, $id);
        } else {
            $null = null;
            $stmt->bind_param("ssssisi", $title, $description, $priority, $status, $assigned_to, $null, $id);
        }
        if($stmt->execute()){
            $msg = "Задача обновлена.";
            // Reload task
            $stmt->close();
            $stmt = $conn->prepare("SELECT * FROM tasks WHERE id=? LIMIT 1");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $task = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $blocked = ($task['status'] ?? 'pending') === 'completed';
        } else {
            $err = "Ошибка обновления: ".$conn->error;
        }
    }
}

include(__DIR__ . "/header.php");
?>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">✏️ Редактировать задачу</h3>
        <a href="tasks_list.php" class="btn btn-back">← Назад к списку</a>
    </div>

    <?php if($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>
    <?php if($blocked): ?><div class="alert alert-secondary">Эта задача завершена и недоступна для редактирования.</div><?php endif; ?>

    <div class="card manager-card">
        <div class="card-header"><h5 class="mb-0">Форма</h5></div>
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Название *</label>
                    <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($task['title'] ?? '') ?>" required <?= $blocked ? 'disabled' : '' ?>>
                </div>
                <div class="mb-3">
                    <label class="form-label">Описание</label>
                    <textarea name="description" class="form-control" rows="4" <?= $blocked ? 'disabled' : '' ?>><?= htmlspecialchars($task['description'] ?? '') ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Назначить *</label>
                    <select name="assigned_to" class="form-select" required <?= $blocked ? 'disabled' : '' ?>>
                        <?php foreach($employees as $e): $name = $e['fullname'] ?: $e['username']; ?>
                            <option value="<?= intval($e['id']) ?>" <?= (intval($task['assigned_to']) === intval($e['id'])) ? 'selected' : '' ?>><?= htmlspecialchars($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Срок</label>
                    <input type="text" name="due_date" class="form-control" placeholder="дд.мм.гггг" value="<?= htmlspecialchars($task['due_date'] ?? '') ?>" <?= $blocked ? 'disabled' : '' ?>>
                </div>
                <div class="mb-3">
                    <label class="form-label">Приоритет</label>
                    <select name="priority" class="form-select" <?= $blocked ? 'disabled' : '' ?>>
                        <?php foreach(['normal','low','medium','high'] as $p): ?>
                            <option value="<?= $p ?>" <?= (($task['priority'] ?? 'normal') === $p) ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Статус</label>
                    <select name="status" class="form-select" <?= $blocked ? 'disabled' : '' ?>>
                        <?php foreach(['pending','in_progress','completed'] as $s): ?>
                            <option value="<?= $s ?>" <?= (($task['status'] ?? 'pending') === $s) ? 'selected' : '' ?>><?= $s === 'pending' ? 'Ожидает' : ($s === 'in_progress' ? 'В процессе' : 'Завершено') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary" <?= $blocked ? 'disabled' : '' ?>>💾 Сохранить</button>
            </form>
        </div>
    </div>
</div>
<?php include(__DIR__ . "/footer.php"); ?>

<?php
session_start();
include(__DIR__ . "/../config/db.php");

// Employee Manager гана кире алат
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'employee_manager'){
    header("Location: ../index.php"); 
    exit;
}

$fullname = $_SESSION['full_name'] ?? $_SESSION['fullname'] ?? 'Employee Manager';

// Get employee count
$count_res = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role='employee'");
$emp_count = $count_res ? $count_res->fetch_assoc()['total'] : 0;

// Get recent employees
$recent = $conn->query("
    SELECT u.id, u.fullname, e.position 
    FROM users u 
    LEFT JOIN employees e ON u.id = e.user_id 
    WHERE u.role='employee' 
    ORDER BY u.id DESC LIMIT 5
");

// Get all employees for task assignment
$employees = [];
$res = $conn->query("SELECT id, fullname FROM users WHERE role='employee' ORDER BY fullname ASC");
while($row = $res->fetch_assoc()) $employees[] = $row;

include("header.php");
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">👨‍💼 Панель менеджера</h3>
        <a href="../index.php" class="btn btn-back">← Главная</a>
    </div>

    <!-- Welcome Card -->
    <div class="card manager-card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Добро пожаловать, <?= htmlspecialchars($fullname) ?></h5>
        </div>
        <div class="card-body">
            <p>Управляйте сотрудниками, назначайте задачи и отслеживайте их резюме из этой панели управления.</p>
        </div>
    </div>

    <!-- Quick Action Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card manager-card text-center">
                <div class="card-body">
                    <h4 class="text-manager-primary">⏱️</h4>
                    <h6 class="text-muted">Рабочее время</h6>
                    <a href="employees_hours.php" class="btn btn-primary btn-sm">Просмотр</a>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card manager-card text-center">
                <div class="card-body">
                    <h4 class="text-manager-primary">👥</h4>
                    <h6 class="text-muted">Сотрудники</h6>
                    <h3><?= $emp_count ?></h3>
                    <a href="employees.php" class="btn btn-primary btn-sm">Управление</a>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card manager-card text-center">
                <div class="card-body">
                    <h4 class="text-manager-primary">📄</h4>
                    <h6 class="text-muted">Резюме</h6>
                    <a href="resumes_list.php" class="btn btn-primary btn-sm">Просмотр</a>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card manager-card text-center">
                <div class="card-body">
                    <h4 class="text-manager-primary">✅</h4>
                    <h6 class="text-muted">Задачи</h6>
                    <a href="#tasks" class="btn btn-primary btn-sm">Создать</a>
                </div>
            </div>
        </div>
        

    <!-- Stat Cards -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="stat-card">
                <div class="stat-label">Всего сотрудников</div>
                <div class="stat-value"><?= $emp_count ?></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="stat-card">
                <div class="stat-label">Последнее обновление</div>
                <div class="stat-value"><?= date('d.m.Y') ?></div>
            </div>
        </div>
    </div>

    <!-- Create Task Section -->
    <div class="card manager-card mb-4" id="tasks">
        <div class="card-header">
            <h5 class="mb-0">✅ Создать новую задачу</h5>
        </div>
        <div class="card-body">
            <form action="create_task.php" method="POST">
                <div class="mb-3">
                    <label for="title" class="form-label">Название задачи</label>
                    <input type="text" id="title" name="title" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="description" class="form-label">Описание</label>
                    <textarea id="description" name="description" class="form-control" rows="3" required></textarea>
                </div>
                <div class="mb-3">
                    <label for="assigned_to" class="form-label">Назначить</label>
                    <select id="assigned_to" name="assigned_to" class="form-select" required>
                        <option value="">-- Выберите сотрудника --</option>
                        <?php foreach($employees as $e): ?>
                            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['fullname']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="due_date" class="form-label">Срок выполнения</label>
                    <input type="date" id="due_date" name="due_date" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary">💾 Создать задачу</button>
            </form>
        </div>
    </div>

    <!-- Recent Employees -->
    <div class="card manager-card">
        <div class="card-header">
            <h5 class="mb-0">📋 Последние добавленные сотрудники</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Имя</th>
                            <th>Позиция</th>
                            <th>Действие</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if($recent && $recent->num_rows > 0):
                        while($row = $recent->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['fullname']) ?></td>
                                <td><?= htmlspecialchars($row['position'] ?? '–') ?></td>
                                <td>
                                    <a href="view_employee.php?id=<?= $row['id'] ?>" class="btn btn-primary btn-sm">📖 Просмотр</a>
                                </td>
                            </tr>
                        <?php endwhile;
                    else: ?>
                        <tr><td colspan="4" class="text-center text-muted">Нет сотрудников</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include("footer.php"); ?>

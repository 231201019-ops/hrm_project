<?php
session_start();
if(!isset($_SESSION['username']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit;
}

include("../config/db.php");
include("../includes/header.php");
include("../includes/sidebar.php");

// Search функциясы
$search = trim($_GET['search'] ?? '');

// Туура roles тизмеси
$roles = ['employee_manager','sales_manager','project_manager','salary_manager','vip_manager'];

$sql = "SELECT * FROM users WHERE role IN ('".implode("','",$roles)."') ";
if($search){
    $sql .= "AND (fullname LIKE ? OR username LIKE ?)";
}
$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);
if($search){
    $like = "%$search%";
    $stmt->bind_param("ss", $like, $like);
}
$stmt->execute();
$res = $stmt->get_result();
?>

<div class="main">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Менеджерлер</h3>
        <a href="add_manager.php" class="btn btn-success">Менеджер кошуу</a>
    </div>

    <form method="GET" class="mb-3">
        <div class="input-group">
            <input type="text" name="search" class="form-control" placeholder="Издөө..." value="<?php echo htmlspecialchars($search); ?>">
            <button class="btn btn-primary">Издөө</button>
        </div>
    </form>

    <?php if($res->num_rows == 0): ?>
        <div class="alert alert-info">Менеджерлер табылган жок.</div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Толук аты</th>
                    <th>Логин</th>
                    <th>Роль</th>
                    <th>Өзгөртүү / Өчүрүү</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $res->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['fullname']); ?></td>
                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                        <td><?php 
                            switch($row['role']){
                                case 'employee_manager': echo 'Кызматкерлердин менеджери'; break;
                                case 'sales_manager': echo 'Сатуу менеджери'; break;
                                case 'project_manager': echo 'Проект менеджери'; break;
                                case 'salary_manager': echo 'Айлык акы берүүчү менеджер'; break;
                                case 'vip_manager': echo 'VIP кызматкерлер менен байланыш курган менеджер'; break;
                                default: echo $row['role'];
                            }
                        ?></td>
                        <td>
                            <a href="edit_manager.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary">Өзгөртүү</a>
                            <a href="delete_manager.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Бул менеджерди өчүрүү керекпи?');">Өчүрүү</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <footer class="mt-4">
        <small>© 2025 HRMS. Бардык укуктар корголгон.</small>
    </footer>
</div>

<style>
.main {
    margin-left: 250px; /* sidebar туурасы */
    padding: 20px;
}

.table-responsive {
    overflow-x: auto;
}

body.dark-mode { 
    background:#1e1e2f; 
    color:#fff; 
}
body.dark-mode table { 
    color:#fff; 
}

.table th, .table td {
    white-space: nowrap; /* текстти орабай кылуу */
}
</style>

<?php include("../includes/footer.php"); ?>

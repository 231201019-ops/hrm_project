<?php
session_start();
include(__DIR__ . "/../config/db.php");

// Employee гана
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'employee'){
    header("Location: ../login.php");
    exit;
}

// Ensure resumes table exists
function ensureResumesTable($conn){
    $chk = $conn->query("SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='resumes'");
    $exists = 0;
    if($chk){ $row = $chk->fetch_assoc(); $exists = intval($row['cnt'] ?? 0); }
    if($exists === 0){
        $sql = "CREATE TABLE resumes (\n            id INT AUTO_INCREMENT PRIMARY KEY,\n            employee_id INT NOT NULL,\n            file_path VARCHAR(255) NOT NULL,\n            uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,\n            CONSTRAINT fk_resumes_employee FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE\n        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $conn->query($sql);
    }
}
ensureResumesTable($conn);

// User → Employee ID алуу
$user_id = $_SESSION['user_id'];
$emp_res = $conn->query("SELECT id FROM employees WHERE user_id = $user_id LIMIT 1");
$emp = $emp_res->fetch_assoc();
$employee_id = $emp['id'] ?? 0;

if ($employee_id == 0) die("Employee табылган жок!");

// === Файл жүктөө ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!isset($_FILES['resume_file']) || $_FILES['resume_file']['error'] !== 0) {
        die("Файл тандалган жок!");
    }

    $file = $_FILES['resume_file'];

    // Файлдын коопсуз атын түзүү
    $new_name = time() . "_" . preg_replace("/[^A-Za-z0-9._-]/", "_", basename($file['name']));

    $upload_dir = __DIR__ . "/../uploads/resumes/";
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    $target_path = $upload_dir . $new_name;

    // Файлды серверге көчүрүү
    if (move_uploaded_file($file['tmp_name'], $target_path)) {

        // SQLге сактоо
        $stmt = $conn->prepare("INSERT INTO resumes (employee_id, file_path, uploaded_at) VALUES (?, ?, NOW())");
        $stmt->bind_param("is", $employee_id, $new_name);
        $stmt->execute();

        header("Location: dashboard.php?page=resumes");
        exit;

    } else {
        echo "Файл жүктөөдө ката кетти.";
    }
}

// Stats for UI
$stats = ['cnt'=>0, 'last_at'=>null];
$statsRes = $conn->query("SELECT COUNT(*) AS cnt, MAX(uploaded_at) AS last_at FROM resumes WHERE employee_id = $employee_id");
if($statsRes){ $stats = $statsRes->fetch_assoc(); }

include("header.php");
?>

<style>
.resume-hero {
    background: linear-gradient(135deg, #0056b3 0%, #004085 100%);
    color: white;
    padding: 2rem;
    border-radius: 16px;
    box-shadow: 0 4px 12px rgba(0,86,179,0.2);
}
.hero-header {
    font-weight: 600;
    margin-bottom: 0.5rem;
}
.resume-info-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    border-left: 4px solid var(--employee-primary);
}
.resume-info-card .label {
    color: #6c757d;
    font-size: 0.875rem;
    margin-bottom: 0.25rem;
}
.resume-info-card .value {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--employee-primary);
}
.resume-upload-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.1);
    overflow: hidden;
}
.resume-upload-card .card-header {
    background: linear-gradient(135deg, var(--employee-primary), var(--employee-accent));
    color: #fff;
    padding: 1.25rem;
    font-weight: 600;
}
.resume-upload-card .card-body {
    padding: 1.5rem;
}
.resume-list-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.1);
    overflow: hidden;
}
.resume-list-card .card-header {
    background: linear-gradient(135deg, var(--employee-primary), var(--employee-accent));
    color: white;
    font-weight: 600;
    padding: 1.25rem;
}
.resume-item {
    padding: 1rem;
    border-bottom: 1px solid #e9ecef;
    transition: background 0.2s;
}
.resume-item:hover {
    background: #f8f9fa;
}
.resume-item:last-child {
    border-bottom: none;
}
.btn-employee {
    background: var(--employee-primary);
    color: white;
    border: none;
    padding: 0.625rem 1.5rem;
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.2s;
}
.btn-employee:hover {
    background: var(--employee-accent);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,86,179,0.3);
}
</style>

<div class="container py-4">
    <div class="resume-hero mb-4">
        <div class="hero-header d-flex align-items-center gap-2">
            <span class="fs-4">📄</span>
            <span class="fs-5">Ваши резюме</span>
            <div class="ms-auto">
                <a href="dashboard.php" class="btn btn-light btn-sm">← Назад</a>
            </div>
        </div>
        <div class="hero-body">
            <div class="text-muted">Загрузите актуальное резюме и управляйте своими файлами.</div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-6">
            <div class="resume-info-card p-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="label">Всего резюме</div>
                    <div class="value"><?= intval($stats['cnt'] ?? 0) ?></div>
                </div>
                <span class="badge bg-light text-primary px-3 py-2">📁</span>
            </div>
        </div>
        <div class="col-12 col-md-6">
            <div class="resume-info-card p-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="label">Последнее обновление</div>
                    <div class="value" style="font-size:1.05rem;">
                        <?= ($stats['last_at'] ?? null) ? htmlspecialchars($stats['last_at']) : '—' ?>
                    </div>
                </div>
                <span class="badge bg-light text-success px-3 py-2">⏱️</span>
            </div>
        </div>
    </div>

    <div class="resume-upload-card mb-4">
        <div class="card-header">
            <h5 class="mb-0">⬆️ Загрузить резюме</h5>
        </div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data" class="row g-3 align-items-end">
                <div class="col-12 col-md-8">
                    <label for="resume_file" class="form-label fw-semibold">Файл резюме</label>
                    <input type="file" name="resume_file" id="resume_file" class="form-control" accept=".pdf,.doc,.docx" required>
                    <div class="form-text">Поддерживаемые форматы: PDF, DOC, DOCX</div>
                </div>
                <div class="col-12 col-md-4 d-grid">
                    <button type="submit" class="btn btn-employee">
                        <span>📤 Загрузить</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="resume-list-card">
        <div class="card-header">
            <h5 class="mb-0">📁 Загруженные резюме</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Файл</th>
                            <th>Дата</th>
                            <th>Размер</th>
                            <th class="text-center">Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $resumes_res = $conn->query("SELECT * FROM resumes WHERE employee_id = $employee_id ORDER BY uploaded_at DESC");
                    $i = 1;
                    while($row = $resumes_res->fetch_assoc()):
                        $file_real = realpath(__DIR__ . "/../uploads/resumes/" . $row['file_path']);
                        $file_web  = "../uploads/resumes/" . $row['file_path'];
                        $file_name = htmlspecialchars(basename($row['file_path']));
                        $size_label = '—';
                        if($file_real && file_exists($file_real)){
                            $size_bytes = filesize($file_real);
                            if($size_bytes >= 1024*1024){
                                $size_label = round($size_bytes / (1024*1024), 2) . ' MB';
                            } elseif($size_bytes >= 1024){
                                $size_label = round($size_bytes / 1024, 1) . ' KB';
                            } else {
                                $size_label = $size_bytes . ' B';
                            }
                        }
                    ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td class="resume-file-name"><?= $file_name ?></td>
                            <td class="resume-meta"><?= htmlspecialchars($row['uploaded_at']) ?></td>
                            <td class="resume-meta"><?= $size_label ?></td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm" role="group">
                                    <?php if($file_real && file_exists($file_real)): ?>
                                        <a href="<?= $file_web ?>" target="_blank" class="btn btn-primary" title="Открыть">
                                            📄 Открыть
                                        </a>
                                    <?php endif; ?>
                                    <a href="resume_upload.php?delete=<?= $row['id'] ?>"
                                       onclick="return confirm('Вы уверены, что хотите удалить это резюме?')"
                                       class="btn btn-danger" title="Удалить">
                                       🗑️ Удалить
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
// Файлды өчүрүү
if(isset($_GET['delete'])){
    $del_id = (int)$_GET['delete'];
    $res = $conn->query("SELECT file_path FROM resumes WHERE id=$del_id AND employee_id=$employee_id");
    if($row = $res->fetch_assoc()){
        $file = realpath(__DIR__ . "/../uploads/resumes/" . $row['file_path']);
        if($file && file_exists($file)) unlink($file);
        $conn->query("DELETE FROM resumes WHERE id=$del_id");
        header("Location: resume_upload.php");
        exit;
    }
}

include("footer.php");
?>
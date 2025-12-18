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

// Ensure required columns exist (address, photo_path)
$existingCols = [];
$colRes = $conn->query("SHOW COLUMNS FROM employees");
if($colRes){
    while($row = $colRes->fetch_assoc()) $existingCols[] = $row['Field'];
}
// Add any missing columns we rely on
$neededCols = [
    'phone' => 'ALTER TABLE employees ADD COLUMN phone VARCHAR(50) NULL',
    'email' => 'ALTER TABLE employees ADD COLUMN email VARCHAR(150) NULL',
    'address' => 'ALTER TABLE employees ADD COLUMN address TEXT NULL',
    'photo_path' => 'ALTER TABLE employees ADD COLUMN photo_path VARCHAR(255) NULL'
];
foreach($neededCols as $col => $ddl){
    if(!in_array($col, $existingCols)){
        $conn->query($ddl);
        $existingCols[] = $col;
    }
}

// Fetch employee details
$stmt = $conn->prepare("SELECT * FROM employees WHERE user_id=? LIMIT 1");
if($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $emp = $result->fetch_assoc();
} else {
    $emp = null;
}
$avatarPath = $emp['photo_path'] ?? '';

// Update profile if POST
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $address = $_POST['address'] ?? '';
    $photoPath = $emp['photo_path'] ?? null;

    // Handle photo upload if provided
    if(isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK){
        $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        $type = mime_content_type($_FILES['photo']['tmp_name']);
        $sizeOk = $_FILES['photo']['size'] <= 2 * 1024 * 1024; // 2 MB
        if(isset($allowed[$type]) && $sizeOk){
            $ext = $allowed[$type];
            $dir = __DIR__ . '/../uploads/profile_photos';
            if(!is_dir($dir)) mkdir($dir, 0775, true);
            $filename = 'user_' . $user_id . '_profile.' . $ext;
            $dest = $dir . '/' . $filename;
            if(move_uploaded_file($_FILES['photo']['tmp_name'], $dest)){
                $photoPath = 'uploads/profile_photos/' . $filename;
            }
        } else {
            $_SESSION['error'] = "Разрешены JPG/PNG/WebP до 2 МБ.";
        }
    }
    
    $sql = "UPDATE employees SET phone=?, email=?, address=?, photo_path=? WHERE user_id=?";
    $stmt = $conn->prepare($sql);
    if($stmt) {
        $stmt->bind_param("ssssi", $phone, $email, $address, $photoPath, $user_id);
        if($stmt->execute()) {
            $_SESSION['success'] = "Профиль успешно обновлен!";
            header("Location: profile.php");
            exit();
        } else {
            $_SESSION['error'] = "Ошибка при обновлении профиля.";
        }
    }
}

include("header.php");
?>

<style>
.avatar-wrap{position:relative;width:128px;height:128px;border-radius:50%;overflow:hidden;background:#e9f2ff;box-shadow:0 4px 12px rgba(0,0,0,0.08);} 
.avatar-wrap img{width:100%;height:100%;object-fit:cover;}
.avatar-wrap .avatar-placeholder{display:flex;align-items:center;justify-content:center;width:100%;height:100%;color:#5f708f;font-size:32px;font-weight:600;}
.avatar-upload-btn{position:absolute;bottom:6px;right:6px;background:#0d6efd;color:#fff;border:none;border-radius:50%;width:40px;height:40px;display:flex;align-items:center;justify-content:center;cursor:pointer;box-shadow:0 3px 8px rgba(13,110,253,0.35);} 
.avatar-upload-btn:hover{background:#0b5ed7;}
.avatar-file{display:none;}
</style>

<div class="container py-4">
    <div class="card employee-card mb-4">
        <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="avatar-wrap" id="avatarWrap" style="width:96px;height:96px;">
                    <?php if(!empty($avatarPath)): ?>
                        <img id="avatarImg" src="../<?= htmlspecialchars($avatarPath) ?>" alt="Аватар">
                    <?php else: ?>
                        <div class="avatar-placeholder" id="avatarPlaceholder" style="font-size:28px;">
                            <?= mb_substr($fullname,0,1) ?>
                        </div>
                    <?php endif; ?>
                    <label for="photoInput" class="avatar-upload-btn" title="Загрузить фото">📷</label>
                </div>
                <div>
                    <div class="text-muted small">Мой профиль</div>
                    <h3 class="mb-0"><?= htmlspecialchars($fullname) ?></h3>
                    <div class="text-muted small">JPG/PNG/WebP, до 2 МБ</div>
                </div>
            </div>
            <a href="dashboard.php" class="btn btn-back">← Артка</a>
        </div>
    </div>

    <?php if(!empty($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    
    <?php if(!empty($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <div class="card employee-card">
        <div class="card-header">
            <h5 class="mb-0">📋 Личная информация</h5>
        </div>
        <div class="card-body">
            <form id="profileForm" method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label class="form-label">Полное имя</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($fullname) ?>" disabled>
                </div>

                <input id="photoInput" type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="avatar-file" form="profileForm">

                <div class="mb-3">
                    <label for="phone" class="form-label">Телефон</label>
                    <input type="tel" id="phone" name="phone" class="form-control" value="<?= htmlspecialchars($emp['phone'] ?? '') ?>">
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($emp['email'] ?? '') ?>">
                </div>

                <div class="mb-3">
                    <label for="address" class="form-label">Адрес</label>
                    <textarea id="address" name="address" class="form-control" rows="2"><?= htmlspecialchars($emp['address'] ?? '') ?></textarea>
                </div>

                <button type="submit" name="update_profile" class="btn btn-primary">💾 Сохранить</button>
            </form>
        </div>
    </div>
</div>

<?php include("footer.php"); ?>

<script>
const photoInput = document.getElementById('photoInput');
const avatarImg = document.getElementById('avatarImg');
const avatarPlaceholder = document.getElementById('avatarPlaceholder');

photoInput?.addEventListener('change', (e) => {
    const file = e.target.files?.[0];
    if(!file) return;
    if(!['image/jpeg','image/png','image/webp'].includes(file.type)){
        alert('Разрешены JPG/PNG/WebP.');
        photoInput.value = '';
        return;
    }
    if(file.size > 2*1024*1024){
        alert('Размер до 2 МБ.');
        photoInput.value = '';
        return;
    }
    const reader = new FileReader();
    reader.onload = () => {
        if(avatarImg){
            avatarImg.src = reader.result;
        } else {
            const img = document.createElement('img');
            img.id = 'avatarImg';
            img.src = reader.result;
            const wrap = document.getElementById('avatarWrap');
            if(wrap){
                wrap.insertBefore(img, wrap.firstChild);
                if(avatarPlaceholder) avatarPlaceholder.remove();
            }
        }
    };
    reader.readAsDataURL(file);
});
</script>

<?php
session_start();
include("../config/db.php");

// Текшерүү: VIP менеджер гана кире алат
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'vip_manager'){
    header("Location: ../index.php");
    exit;
}

// Архивдеги VIP жазууларын алуу
$archive_res = $conn->query("
    SELECT a.id, a.name, a.company, a.phone, a.email, a.address, a.notes,
           a.deleted_at, e.full_name AS deleted_by_name
    FROM vip_clients_archive a
    LEFT JOIN employees e ON a.deleted_by = e.user_id
    ORDER BY a.deleted_at DESC
");

if(!$archive_res){
    die("SQL ката: " . $conn->error);
}

include("header.php");
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">📦 VIP Архивге сакталган жазуулар</h3>
        <a href="vip_list.php" class="btn btn-back">← Артка</a>
    </div>

    <div class="card vip-card">
        <div class="card-body">
            <table id="archiveTable" class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Аты</th>
                        <th>Компания</th>
                        <th>Телефон</th>
                        <th>Email</th>
                        <th>Адрес</th>
                        <th>Белгеме</th>
                        <th>Өчүрүлгөн убакыт</th>
                        <th>Өчүргөн</th>
                    </tr>
                </thead>
                <tbody>
                <?php if($archive_res && $archive_res->num_rows > 0): ?>
                        <?php $i=1; while($row = $archive_res->fetch_assoc()): ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td><?= htmlspecialchars($row['name']) ?></td>
                                <td><?= htmlspecialchars($row['company'] ?? '–') ?></td>
                                <td><?= htmlspecialchars($row['phone'] ?? '–') ?></td>
                                <td><?= htmlspecialchars($row['email'] ?? '–') ?></td>
                                <td><?= htmlspecialchars($row['address'] ?? '–') ?></td>
                                <td><?= htmlspecialchars($row['notes'] ?? '–') ?></td>
                                <td><?= htmlspecialchars($row['deleted_at']) ?></td>
                                <td><?= htmlspecialchars($row['deleted_by_name'] ?? '–') ?></td>
                            </tr>
                        <?php endwhile; ?>
                <?php else: ?>
                        <tr><td colspan="9" class="text-center">Маалымат жок</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include("footer.php"); ?>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function(){
        $('#archiveTable').DataTable({
                pageLength: 10,
                lengthMenu: [5,10,25,50],
                order: [[7, 'desc']]
        });
});
</script>

<?php
$page = $_GET['page'] ?? 'dashboard';

if($page=='requests'):

$msg = '';
if(isset($_POST['send_request'])){
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    $manager_id = (int)$_POST['manager_id'];

    if($subject && $message && $manager_id){
        $stmt = $conn->prepare("INSERT INTO employee_requests (employee_id, manager_id, subject, message, status, created_at) VALUES (?,?,?,?,?,NOW())");
        $status = 'Pending';
        $stmt->bind_param("iisss",$user_id,$manager_id,$subject,$message,$status);
        $stmt->execute();
        $msg = "<div class='alert alert-success'>Билдирүү ийгиликтүү жөнөтүлдү!</div>";
    } else $msg = "<div class='alert alert-warning'>Бардык талаалар толтурулсун!</div>";
}

// Менеджерлерди алуу
$managers = $conn->query("SELECT id, username FROM users WHERE role='manager'");
?>

<h4>Менеджерге билдирүү жөнөтүү</h4>
<?= $msg ?>
<form method="POST" class="mb-4">
<select name="manager_id" class="form-control mb-2" required>
<option value="">Менеджер танда</option>
<?php while($m = $managers->fetch_assoc()): ?>
<option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['username']) ?></option>
<?php endwhile; ?>
</select>

<input type="text" name="subject" class="form-control mb-2" placeholder="Тема" required>
<textarea name="message" class="form-control mb-2" placeholder="Билдирүү текст" rows="4" required></textarea>
<button class="btn btn-success" name="send_request" type="submit">Жөнөтүү</button>
</form>

<h5>Акыркы билдирүүлөр</h5>
<table id="requestsTable" class="table table-bordered table-striped">
<thead>
<tr><th>Менеджер</th><th>Тема</th><th>Статус</th><th>Дата</th></tr>
</thead>
<tbody>
<?php
$reqs = $conn->query("SELECT r.*, u.username as manager_name FROM employee_requests r LEFT JOIN users u ON r.manager_id=u.id WHERE r.employee_id=$user_id ORDER BY r.created_at DESC");
while($r = $reqs->fetch_assoc()):
?>
<tr>
<td><?= htmlspecialchars($r['manager_name']) ?></td>
<td><?= htmlspecialchars($r['subject']) ?></td>
<td><?= htmlspecialchars($r['status']) ?></td>
<td><?= htmlspecialchars($r['created_at']) ?></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function() {
    $('#requestsTable').DataTable();
});
</script>

<?php endif; ?>

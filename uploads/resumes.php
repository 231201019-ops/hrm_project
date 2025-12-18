<?php if($page=='resumes'):
$resumes = $conn->query("SELECT * FROM resumes WHERE employee_id=$user_id ORDER BY uploaded_at DESC"); ?>
<h4>Резюмелер</h4>
<table class="table table-bordered table-striped">
<tr><th>Файл</th><th>Дата</th><th>Жүктөө</th></tr>
<?php while($res=$resumes->fetch_assoc()): ?>
<tr>
<td><?= htmlspecialchars(basename($res['file_path'])) ?></td>
<td><?= htmlspecialchars($res['uploaded_at']) ?></td>
<td><a href="<?= htmlspecialchars($res['file_path']) ?>" class="btn btn-sm btn-primary" target="_blank">Жүктөө</a></td>
</tr>
<?php endwhile; ?>
</table>
<?php endif; ?>

<?php
session_start();
include(__DIR__ . "/../config/db.php");
if(!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['employee_manager','manager','admin'])){
    header('Location: ../index.php'); exit;
}
$fullname = $_SESSION['full_name'] ?? $_SESSION['fullname'] ?? $_SESSION['username'] ?? 'Manager';
// list employees for selection
$employees = [];
$re = $conn->query("SELECT id, COALESCE(fullname, username) AS name FROM users WHERE role='employee' ORDER BY name");
if($re) while($r = $re->fetch_assoc()) $employees[] = $r;

include(__DIR__ . '/header.php');
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">💬 Командный чат</h3>
        <div class="text-muted small">Вошли как: <?= htmlspecialchars($fullname) ?></div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-4">
            <div class="card manager-card h-100">
                <div class="card-header">
                    <h5 class="mb-0">Получатель</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Отправить</label>
                        <select id="receiver_id" class="form-select">
                            <option value="">Всем (общий канал)</option>
                            <?php foreach($employees as $e): ?>
                                <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="alert alert-info small mb-0">
                        Если не выбран получатель — сообщение увидят все.
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-8">
            <div class="card manager-card mb-3" style="height: 480px;">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Сообщения</h5>
                    <button id="refreshBtn" class="btn btn-sm btn-outline-light">Обновить</button>
                </div>
                <div class="card-body p-0 d-flex flex-column" style="height: calc(480px - 56px);">
                    <div id="chatbox" class="flex-grow-1 p-3" style="overflow-y:auto; background:#f8fbff;"></div>
                </div>
            </div>
            <div class="card manager-card">
                <div class="card-body">
                    <form id="chatfrm" class="row g-2 align-items-end">
                        <div class="col-12 col-md-9">
                            <label class="form-label">Сообщение</label>
                            <textarea id="msg" class="form-control" rows="2" placeholder="Напишите сообщение" required></textarea>
                        </div>
                        <div class="col-12 col-md-3 d-grid">
                            <label class="form-label d-none d-md-block">&nbsp;</label>
                            <button class="btn btn-primary" type="submit">➤ Отправить</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include(__DIR__ . '/footer.php'); ?>

<script>
const apiUrls = ['chat.php','chat_api.php','chat/chat.api.php'];
const chatBox = document.getElementById('chatbox');
const msgInput = document.getElementById('msg');
const receiverSelect = document.getElementById('receiver_id');
const refreshBtn = document.getElementById('refreshBtn');

function ownMessageClass(sender){
    const me = <?= json_encode($fullname) ?>;
    return sender && sender.toLowerCase() === me.toLowerCase() ? 'bg-light border-primary' : '';
}

function renderMessages(list){
    const atBottom = (chatBox.scrollTop + chatBox.clientHeight) >= (chatBox.scrollHeight - 20);
    chatBox.innerHTML = list.map(m => {
        const sender = m.sender_name || m.user || '—';
        const receiver = m.receiver_name || '';
        return `<div class="p-2 mb-2 rounded border ${ownMessageClass(sender)}">
            <div class="d-flex justify-content-between align-items-center">
                <div><strong>${sender}</strong>${receiver ? ' → <em>'+receiver+'</em>' : ''}</div>
                <small class="text-muted">${m.created_at}</small>
            </div>
            <div class="mt-1">${m.message}</div>
        </div>`;
    }).join('');
    if(atBottom) chatBox.scrollTop = chatBox.scrollHeight;
}

async function fetchJson(url, options){
    try{
        const res = await fetch(url, options);
        const txt = await res.text();
        return JSON.parse(txt);
    }catch(e){ return null; }
}

async function loadChat(){
    const rid = receiverSelect.value;
    for(const url of apiUrls){
        const fullUrl = rid ? `${url}?user=${rid}` : url;
        const data = await fetchJson(fullUrl, {method:'GET'});
        if(Array.isArray(data)){
            renderMessages(data);
            return;
        }
    }
}

async function sendMessage(e){
    e.preventDefault();
    const msg = msgInput.value.trim();
    if(!msg) return;
    const payload = {message: msg};
    const rid = receiverSelect.value;
    if(rid) payload.receiver_id = rid;

    for(const url of apiUrls){
        const res = await fetchJson(url, {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload)});
        if(res && res.status !== 'error'){
            msgInput.value = '';
            loadChat();
            return;
        }
    }
    alert('Не удалось отправить сообщение.');
}

document.getElementById('chatfrm').addEventListener('submit', sendMessage);
refreshBtn.addEventListener('click', loadChat);
receiverSelect.addEventListener('change', loadChat);
setInterval(loadChat, 3000);
loadChat();
</script>

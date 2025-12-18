<?php
session_start();
include(__DIR__ . "/../config/db.php"); // users таблицасын окуйт

if (!isset($_SESSION['user_id'])) {
    echo "Кирүү талап кылынат";
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'employee';

// ---- Кызматкерлердин тизмеси (users таблицасы) ----
$users = [];
$res = $conn->query("SELECT id, fullname FROM users WHERE id != $user_id ORDER BY fullname ASC");
while ($row = $res->fetch_assoc()) {
    $users[] = $row;
}
?>
<?php include("header.php"); ?>

<style>
.chat-container { display:flex; gap:0; height: calc(100vh - 180px); min-height: 520px; }
.chat-sidebar { flex: 0 0 260px; border-right: 2px solid #e7f1ff; overflow-y: auto; background: #f8f9fa; }
.chat-main { flex:1; display:flex; flex-direction:column; background:#fff; border-radius: 0 12px 12px 0; box-shadow: 0 4px 14px rgba(0,86,179,0.08); }
.user-item { padding: 0.85rem 1rem; border-bottom: 1px solid #e7f1ff; cursor:pointer; transition: all 0.15s; display:flex; align-items:center; gap:0.5rem; }
.user-item:hover { background: var(--employee-light); }
.user-item.selected { background: var(--employee-primary); color:#fff; }
.chat-messages { flex:1; overflow-y:auto; padding: 1rem; background: #f8fbff; }
.message { margin-bottom: 0.9rem; display:flex; gap:0.5rem; }
.message.sent { justify-content: flex-end; }
.message-bubble { max-width: 72%; padding: 0.75rem 1rem; border-radius: 12px; word-wrap: break-word; box-shadow: 0 2px 8px rgba(0,0,0,0.04); }
.message.received .message-bubble { background: #e7f1ff; color:#1b2430; }
.message.sent .message-bubble { background: var(--employee-primary); color:#fff; }
.message-time { font-size: 0.75rem; color:#95a2b3; margin-top: 0.3rem; }
.chat-input-area { padding: 1rem; border-top: 2px solid #e7f1ff; display:flex; gap:0.75rem; background:#fff; }
.chat-input-area textarea { resize: none; }
</style>

<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">💬 Чат</h3>
        <a href="dashboard.php" class="btn btn-back">← Артка</a>
    </div>

    <div class="chat-container">
        <div class="chat-sidebar">
            <div class="p-3 fw-bold text-employee-primary border-bottom">🌐 Паблик чат</div>
            <div class="user-item selected" data-id="">
                📢 Компания (всем)
            </div>
            <div class="p-3 fw-bold text-employee-primary border-bottom">👥 Прямые сообщения</div>
            <?php foreach($users as $u): ?>
                <div class="user-item" data-id="<?= $u['id'] ?>">👤 <?= htmlspecialchars($u['fullname']) ?></div>
            <?php endforeach; ?>
        </div>

        <div class="chat-main">
            <div class="d-flex align-items-center justify-content-between px-3 py-2" style="border-bottom:2px solid #e7f1ff;">
                <strong id="chatTitle">📢 Компания (паблик чат)</strong>
                <button id="refreshBtn" class="btn btn-sm btn-outline-primary">Обновить</button>
            </div>
            <div class="chat-messages" id="messages"></div>
            <div class="chat-input-area">
                <textarea id="messageInput" class="form-control" rows="2" placeholder="Введите сообщение..."></textarea>
                <button id="sendBtn" class="btn btn-primary" type="button">📤 Отправить</button>
            </div>
        </div>
    </div>
</div>

<?php include("footer.php"); ?>

<script>
let currentChatUser = "";
const currentUserId = <?= $user_id ?>;

const msgBox = document.getElementById('messages');
const inputEl = document.getElementById('messageInput');
const sendBtn = document.getElementById('sendBtn');
const chatTitle = document.getElementById('chatTitle');
const refreshBtn = document.getElementById('refreshBtn');

function renderMessages(list){
    if(!Array.isArray(list)) return;
    const atBottom = (msgBox.scrollTop + msgBox.clientHeight) >= (msgBox.scrollHeight - 20);
    msgBox.innerHTML = list.map(m => {
        const isMe = parseInt(m.sender_id) === currentUserId;
        const who = m.fullname || m.user || 'User';
        return `<div class="message ${isMe ? 'sent' : 'received'}">
            <div>
                <div class="message-bubble">${m.message}</div>
                <div class="message-time">${who} • ${m.created_at}</div>
            </div>
        </div>`;
    }).join('');
    if(atBottom) msgBox.scrollTop = msgBox.scrollHeight;
    else if(list.length) msgBox.scrollTop = msgBox.scrollHeight;
}

async function loadMessages(){
    const url = "chat_api.php" + (currentChatUser ? `?user=${currentChatUser}` : "");
    try{
        const r = await fetch(url);
        const data = await r.json();
        renderMessages(data);
    }catch(err){ console.error('Load error', err); }
}

async function sendMessage(){
    const text = inputEl.value.trim();
    if(!text) return;
    sendBtn.disabled = true;
    const body = { message: text, receiver_id: currentChatUser || null };
    try{
        const r = await fetch('chat_api.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(body) });
        const data = await r.json();
        if(data.status === 'ok'){ inputEl.value=''; loadMessages(); }
    }catch(err){ console.error('Send error', err); }
    sendBtn.disabled = false;
}

document.querySelectorAll('.user-item').forEach(el => {
    el.addEventListener('click', () => {
        document.querySelectorAll('.user-item').forEach(i=>i.classList.remove('selected'));
        el.classList.add('selected');
        currentChatUser = el.dataset.id || "";
        chatTitle.textContent = currentChatUser ? `👤 Личное: ${el.textContent.trim()}` : '📢 Компания (паблик чат)';
        loadMessages();
    });
});

sendBtn.addEventListener('click', sendMessage);
inputEl.addEventListener('keydown', e => {
    if(e.key === 'Enter' && !e.shiftKey){ e.preventDefault(); sendMessage(); }
});
refreshBtn.addEventListener('click', loadMessages);

loadMessages();
setInterval(loadMessages, 3000);
</script>

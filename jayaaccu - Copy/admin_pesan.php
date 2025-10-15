<?php
require_once 'config.php';
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    redirect('login.php');
}

// Mengambil data untuk badge notifikasi pesan
$unread_stmt = $conn->prepare("SELECT COUNT(*) as total_unread FROM chat_messages WHERE receiver_id = ? AND is_read = 0");
$total_unread_messages = 0;
if ($unread_stmt) {
    $admin_id = $_SESSION['id'];
    $unread_stmt->bind_param("i", $admin_id);
    $unread_stmt->execute();
    $unread_result = $unread_stmt->get_result()->fetch_assoc();
    $total_unread_messages = $unread_result['total_unread'] ?? 0;
    $unread_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pesan - Admin Panel</title>
    <link rel="icon" type="image/x-icon" href="assets/logo.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body, html { height: 100%; overflow: hidden; }
        .main-container { display: flex; flex-direction: column; height: 100%; }
        .chat-container { display: flex; flex-grow: 1; overflow: hidden; }
        .user-list { width: 30%; border-right: 1px solid #dee2e6; overflow-y: auto; background-color: #fff; }
        .chat-window { width: 70%; display: flex; flex-direction: column; }
        .chat-box { flex-grow: 1; padding: 1rem; overflow-y: auto; background-color: #f8f9fa; }
        .chat-form-wrapper { padding: 1rem; border-top: 1px solid #dee2e6; background-color: white;}
        .message { margin-bottom: 1rem; display: flex; align-items: flex-end; max-width: 80%; }
        .message .content { padding: 0.5rem 1rem; border-radius: 1rem; word-wrap: break-word;}
        .message.sent { margin-left: auto; flex-direction: row-reverse; }
        .message.sent .content { background-color: #0d6efd; color: white; border-top-right-radius: 0; text-align: left; }
        .message.received { margin-right: auto; flex-direction: row; }
        .message.received .content { background-color: #e9ecef; color: black; border-top-left-radius: 0; }
        .user-list .list-group-item { cursor: pointer; }
        .user-list .list-group-item.active { background-color: #0d6efd; border-color: #0d6efd; color: white; }
        .chat-image { max-width: 200px; border-radius: 10px; cursor: pointer; }
        .file-link { font-weight: bold; }
        .message-time { font-size: 0.75rem; color: #6c757d; margin: 0 5px; }
    </style>
</head>
<body class="bg-light">
    <div class="main-container">
        <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand ms-5" href="admin_pesanan.php">Admin Panel</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="adminNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link ms-3" href="admin_pesanan.php">Pesanan</a></li>
                    <li class="nav-item"><a class="nav-link ms-3" href="admin_produk.php">Produk</a></li>
                    <li class="nav-item">
                        <a class="nav-link active ms-3" href="admin_pesan.php ">
                            Pesan <?php if ($total_unread_messages > 0): ?><span class="badge bg-danger rounded-pill"><?= $total_unread_messages ?></span><?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item ms-3"><a class="nav-link" href="admin_laporan.php">Laporan</a></li>
                    <li class="nav-item ms-3"><a class="nav-link" href="admin_garansi.php">Garansi</a></li>
                    <li class="nav-item ms-3"><a class="nav-link" href="admin_datamaster.php">Data Master</a></li>
                </ul>
                <ul class="navbar-nav "><li class="nav-item "><a class="nav-link me-4 fw-bold text-danger" href="logout.php">Logout</a></li></ul>
            </div>
        </div>
    </nav>
        <div class="chat-container">
            <div class="user-list" id="user-list">
                <div class="list-group list-group-flush">
                    <p class="text-center text-muted p-3">Memuat daftar chat...</p>
                </div>
            </div>
            <div class="chat-window">
                <div class="chat-box" id="chat-box">
                    <div class="d-flex h-100 justify-content-center align-items-center">
                        <p class="text-muted">Pilih percakapan dari daftar di sebelah kiri.</p>
                    </div>
                </div>
                <div class="chat-form-wrapper" id="chat-form-container" style="display: none;">
                    <div id="file-preview-container" class="mb-2" style="display: none;">
                        <span id="file-preview-name"></span>
                        <button id="cancel-file-btn" class="btn btn-sm btn-danger">&times;</button>
                    </div>
                    <form id="chat-form">
                        <div class="input-group">
                            <input type="hidden" id="receiver-id-input" name="receiver_id">
                            <input type="file" id="chat-file-input" name="chat_file" style="display: none;">
                            <button class="btn btn-secondary" type="button" id="attach-file-btn"><i class="bi bi-paperclip"></i></button>
                            <input type="text" id="message-input" name="message" class="form-control" placeholder="Ketik balasan..." autocomplete="off">
                            <button class="btn btn-primary" type="submit"><i class="bi bi-send"></i></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const userListContainer = document.getElementById('user-list');
        const chatBox = document.getElementById('chat-box');
        const chatFormContainer = document.getElementById('chat-form-container');
        const chatForm = document.getElementById('chat-form');
        const messageInput = document.getElementById('message-input');
        const receiverIdInput = document.getElementById('receiver-id-input');
        const attachFileBtn = document.getElementById('attach-file-btn');
        const chatFileInput = document.getElementById('chat-file-input');
        const filePreviewContainer = document.getElementById('file-preview-container');
        const filePreviewName = document.getElementById('file-preview-name');
        const cancelFileBtn = document.getElementById('cancel-file-btn');
        const currentAdminId = <?php echo $_SESSION['id']; ?>;
        let activeChatUserId = null;
        let chatInterval;

        function scrollToBottom() { chatBox.scrollTop = chatBox.scrollHeight; }
        function escapeHTML(str) { return str ? str.replace(/[&<>'"]/g, tag => ({'&': '&amp;','<': '&lt;','>': '&gt;',"'": '&#39;','"': '&quot;'}[tag] || tag)) : ''; }

        function renderMessage(msg) {
            const messageDiv = document.createElement('div');
            const isSentByAdmin = parseInt(msg.sender_id) === currentAdminId;
            messageDiv.className = isSentByAdmin ? 'message sent' : 'message received';
            
            let contentHTML = '';
            if (msg.message_type === 'image') {
                contentHTML = `<a href="${escapeHTML(msg.message)}" target="_blank"><img src="${escapeHTML(msg.message)}" class="chat-image"></a>`;
            } else if (msg.message_type === 'file') {
                contentHTML = `<a href="${escapeHTML(msg.message)}" target="_blank" class="file-link"><i class="bi bi-file-earmark-text"></i> ${escapeHTML(msg.original_filename || 'Unduh File')}</a>`;
            } else {
                contentHTML = escapeHTML(msg.message);
            }

            const time = new Date(msg.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            messageDiv.innerHTML = `<div class="content">${contentHTML}</div><span class="message-time">${time}</span>`;
            return messageDiv;
        }
        
        async function fetchChatList() {
            try {
                const response = await fetch('api.php?action=get_chat_list');
                const users = await response.json();
                const listGroup = userListContainer.querySelector('.list-group');
                listGroup.innerHTML = '';
                if (users.length === 0) { listGroup.innerHTML = '<p class="text-center text-muted p-3">Belum ada percakapan.</p>'; return; }
                users.forEach(user => {
                    const item = document.createElement('a');
                    item.href = '#';
                    item.className = 'list-group-item list-group-item-action';
                    item.dataset.userId = user.id;
                    if (parseInt(user.id) === activeChatUserId) item.classList.add('active');
                    item.innerHTML = `<div class="d-flex w-100 justify-content-between"><h6 class="mb-1">${escapeHTML(user.username)}</h6>${user.unread_count > 0 ? `<span class="badge bg-danger rounded-pill">${user.unread_count}</span>` : ''}</div><small class="text-muted text-truncate d-block">${escapeHTML(user.last_message) || '...'}</small>`;
                    item.addEventListener('click', (e) => { e.preventDefault(); if (activeChatUserId === parseInt(user.id)) return; document.querySelectorAll('#user-list .list-group-item').forEach(el => el.classList.remove('active')); item.classList.add('active'); activeChatUserId = parseInt(user.id); loadMessages(user.id, user.username); });
                    listGroup.appendChild(item);
                });
            } catch (error) { console.error('Gagal mengambil daftar chat:', error); }
        }

        async function loadMessages(userId, username) {
            clearInterval(chatInterval);
            chatBox.innerHTML = `<p class="text-center text-muted">Memuat pesan dari ${escapeHTML(username)}...</p>`;
            chatFormContainer.style.display = 'block';
            receiverIdInput.value = userId;

            const fetchAndDisplay = async () => {
                try {
                    const response = await fetch(`api.php?action=get_messages&user_id=${userId}`);
                    if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                    
                    const messages = await response.json();
                    if (userId !== activeChatUserId) return;

                    const shouldScroll = (chatBox.scrollTop + chatBox.clientHeight) >= chatBox.scrollHeight - 30;
                    chatBox.innerHTML = '';
                    if (messages.length === 0) { chatBox.innerHTML = '<p class="text-center text-muted">Belum ada pesan.</p>'; return; }
                    
                    messages.forEach(msg => {
                        chatBox.appendChild(renderMessage(msg));
                    });
                    
                    if(shouldScroll) scrollToBottom();

                } catch (error) {
                    console.error('Gagal mengambil pesan:', error);
                    chatBox.innerHTML = '<p class="text-center text-danger">Gagal memuat pesan. Periksa konsol untuk detail.</p>';
                    clearInterval(chatInterval);
                }
            };
            await fetchAndDisplay();
            chatInterval = setInterval(fetchAndDisplay, 3000);
            await fetchChatList();
        }
        
        attachFileBtn.addEventListener('click', () => chatFileInput.click());
        chatFileInput.addEventListener('change', function() { if (this.files.length > 0) { filePreviewName.textContent = this.files[0].name; filePreviewContainer.style.display = 'flex'; } });
        cancelFileBtn.addEventListener('click', function() { chatFileInput.value = ''; filePreviewContainer.style.display = 'none'; });

        chatForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const message = messageInput.value.trim();
            const file = chatFileInput.files[0];
            if (!message && !file) return;
            const formData = new FormData(this);
            formData.append('action', 'send_message');
            
            const tempMessage = messageInput.value;
            messageInput.value = ''; chatFileInput.value = ''; filePreviewContainer.style.display = 'none'; 
            
            if(tempMessage) {
                 const pseudoMsg = { sender_id: currentAdminId, message: tempMessage, message_type: 'text', created_at: new Date().toISOString() };
                 chatBox.appendChild(renderMessage(pseudoMsg));
                 scrollToBottom();
            }

            try {
                const response = await fetch('api.php', { method: 'POST', body: formData });
                const result = await response.json();
                if (!result.success) { 
                    alert('Gagal mengirim pesan: ' + result.error); 
                    messageInput.value = tempMessage;
                }
                await loadMessages(activeChatUserId, ''); 
                await fetchChatList();
            } catch (error) { 
                console.error('Gagal mengirim pesan:', error); 
                messageInput.value = tempMessage;
            }
        });

        fetchChatList(); 
        setInterval(fetchChatList, 5000);
    });
    </script>
</body>
</html>
<?php
require_once 'config.php';
if (!isset($_SESSION['loggedin'])) {
    redirect('login.php');
}
$user_id = $_SESSION['id'];

// --- Logika untuk Navbar ---
$total_cart_items = 0;
$is_member = false;
$user_membership_details_nav = get_user_membership_details($user_id, $conn);
if ($user_membership_details_nav && $user_membership_details_nav['membership_status'] == 'approved') {
    $is_member = true;
}
$cart_stmt_nav = $conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
if ($cart_stmt_nav) {
    $cart_stmt_nav->bind_param("i", $user_id);
    $cart_stmt_nav->execute();
    $cart_result_nav = $cart_stmt_nav->get_result()->fetch_assoc();
    $total_cart_items = $cart_result_nav['total'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hubungi Admin - Jaya Accu</title>
    <link rel="icon" type="image/x-icon" href="assets/logo.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body, html { height: 100%; }
        .main-container { display: flex; flex-direction: column; height: 100%; }
        .chat-window { display: flex; flex-direction: column; flex-grow: 1; overflow: hidden; }
        .chat-box { flex-grow: 1; padding: 1rem; overflow-y: auto; background-color: #f8f9fa; }
        .chat-form-wrapper { padding: 1rem; border-top: 1px solid #dee2e6; background-color: white;}
        .message { margin-bottom: 1rem; display: flex; align-items: flex-end; max-width: 80%; }
        .message .content { padding: 0.5rem 1rem; border-radius: 1rem; word-wrap: break-word;}
        .message.sent { margin-left: auto; flex-direction: row-reverse; }
        .message.sent .content { background-color: #0d6efd; color: white; border-top-right-radius: 0; text-align: left; }
        .message.received { margin-right: auto; flex-direction: row; }
        .message.received .content { background-color: #e9ecef; color: black; border-top-left-radius: 0; }
        .chat-image { max-width: 200px; border-radius: 10px; cursor: pointer; }
        .file-link { font-weight: bold; }
        .message-time { font-size: 0.75rem; color: #6c757d; margin: 0 5px; }
    </style>
</head>
<body class="bg-light">
    <div class="main-container">
        <nav class="navbar navbar-expand-lg navbar-dark bg-black sticky-top">
            <div class="container">
                <img src="assets/logo.ico"><a class="navbar-brand ms-2 fw-bold fst-italic text-primary" href="index.php"><span class="text-danger">Jaya</span> Accu</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><span class="navbar-toggler-icon"></span></button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item me-2"><a class="nav-link" href="index.php">Beranda</a></li>
                        
                        <li class="nav-item me-2"><a class="nav-link" href="keranjang.php">Keranjang <span class="badge bg-danger rounded-pill"><?= $total_cart_items ?></span></a></li>
                        <li class="nav-item me-2"><a class="nav-link" href="pesanan_saya.php">Pesanan Saya</a></li>
                        <li class="nav-item me-2"><a class="nav-link" href="garansi.php">Klaim Garansi</a></li>
                        <li class="nav-item me-4"><a class="nav-link active" href="hubungi_kami.php">Hubungi Admin</a></li>
                        <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                    </ul>
                </div>
            </div>
        </nav>

        <div class="chat-window">
            <div class="chat-box" id="chat-box">
                <div class="d-flex h-100 justify-content-center align-items-center">
                    <p class="text-muted">Memuat percakapan...</p>
                </div>
            </div>
            <div class="chat-form-wrapper" id="chat-form-container">
                <div id="file-preview-container" class="mb-2" style="display: none;">
                    <span id="file-preview-name"></span>
                    <button id="cancel-file-btn" class="btn btn-sm btn-danger">&times;</button>
                </div>
                <form id="chat-form">
                    <div class="input-group">
                        <input type="file" id="chat-file-input" name="chat_file" style="display: none;">
                        <button class="btn btn-secondary" type="button" id="attach-file-btn"><i class="bi bi-paperclip"></i></button>
                        <input type="text" id="message-input" name="message" class="form-control" placeholder="Ketik pesan..." autocomplete="off">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-send"></i></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const chatBox = document.getElementById('chat-box');
        const chatForm = document.getElementById('chat-form');
        const messageInput = document.getElementById('message-input');
        const attachFileBtn = document.getElementById('attach-file-btn');
        const chatFileInput = document.getElementById('chat-file-input');
        const filePreviewContainer = document.getElementById('file-preview-container');
        const filePreviewName = document.getElementById('file-preview-name');
        const cancelFileBtn = document.getElementById('cancel-file-btn');
        const currentUserId = <?php echo $_SESSION['id']; ?>;
        let chatInterval;

        function scrollToBottom() { chatBox.scrollTop = chatBox.scrollHeight; }
        function escapeHTML(str) { return str ? str.replace(/[&<>'"]/g, tag => ({'&': '&amp;','<': '&lt;','>': '&gt;',"'": '&#39;','"': '&quot;'}[tag] || tag)) : ''; }

        function renderMessage(msg) {
            const messageDiv = document.createElement('div');
            const isSentByUser = parseInt(msg.sender_id) === currentUserId;
            messageDiv.className = isSentByUser ? 'message sent' : 'message received';
            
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

        async function fetchMessages() {
            try {
                const response = await fetch('api.php?action=get_messages');
                if (!response.ok) throw new Error('Network response was not ok');
                const messages = await response.json();
                const shouldScroll = (chatBox.scrollTop + chatBox.clientHeight) >= chatBox.scrollHeight - 30;
                chatBox.innerHTML = '';
                if (messages.length === 0) {
                    chatBox.innerHTML = '<p class="text-center text-muted">Mulai percakapan dengan admin.</p>';
                    return;
                }
                messages.forEach(msg => {
                    chatBox.appendChild(renderMessage(msg));
                });
                if (shouldScroll) {
                    scrollToBottom();
                }
            } catch (error) {
                console.error('Gagal mengambil pesan:', error);
                chatBox.innerHTML = '<p class="text-center text-danger">Gagal memuat pesan.</p>';
                clearInterval(chatInterval);
            }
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
                 const pseudoMsg = { sender_id: currentUserId, message: tempMessage, message_type: 'text', created_at: new Date().toISOString() };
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
                await fetchMessages(); // Muat ulang pesan setelah berhasil mengirim
            } catch (error) {
                console.error('Gagal mengirim pesan:', error);
                messageInput.value = tempMessage;
            }
        });

        fetchMessages().then(scrollToBottom);
        chatInterval = setInterval(fetchMessages, 3000);
    });
    </script>
</body>
</html>
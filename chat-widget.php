<?php
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    return;
}

$widget_uid  = (int) $_SESSION['user_id'];
$widget_role = $_SESSION['role'];
$chat_target = "chat.php";
$notif_count = 0;

// Hitung hanya pesan masuk yang BELUM dibaca (is_read = 0)
$q_unread = mysqli_query($koneksi, "
    SELECT COUNT(*) as total_unread, MAX(project_id) as unread_proj_id, MAX(sender_id) as unread_sender_id
    FROM messages
    WHERE receiver_id = $widget_uid AND is_read = 0 AND is_deleted = 0
");
if ($q_unread && $u_row = mysqli_fetch_assoc($q_unread)) {
    $notif_count = (int) ($u_row['total_unread'] ?? 0);
    if ($notif_count > 0 && !empty($u_row['unread_proj_id'])) {
        $chat_target = "chat.php?project_id=" . (int) $u_row['unread_proj_id'] . "&partner_id=" . (int) ($u_row['unread_sender_id'] ?? 0);
    }
}

// Jika tidak ada pesan belum dibaca, arahkan ke proyek terbaru yang relevan
if ($chat_target === "chat.php") {
    if ($widget_role === 'client') {
        $q_chat_proj = mysqli_query($koneksi, "
            SELECT id 
            FROM projects 
            WHERE client_id = $widget_uid 
            ORDER BY id DESC 
            LIMIT 1
        ");
        if ($q_chat_proj && $row_proj = mysqli_fetch_assoc($q_chat_proj)) {
            $chat_target = "chat.php?project_id=" . (int) $row_proj['id'];
        }
    } elseif ($widget_role === 'talent') {
        $q_chat_proj = mysqli_query($koneksi, "
            SELECT projects.id, projects.client_id
            FROM proposals
            JOIN teams ON proposals.team_id = teams.id
            JOIN projects ON proposals.project_id = projects.id
            WHERE teams.leader_id = $widget_uid
            ORDER BY projects.id DESC
            LIMIT 1
        ");
        if ($q_chat_proj && mysqli_num_rows($q_chat_proj) > 0) {
            $row_proj = mysqli_fetch_assoc($q_chat_proj);
            $chat_target = "chat.php?project_id=" . (int) $row_proj['id'] . "&partner_id=" . (int) $row_proj['client_id'];
        } else {
            $q_open_proj = mysqli_query($koneksi, "
                SELECT id, client_id 
                FROM projects 
                WHERE status = 'open' 
                ORDER BY id DESC 
                LIMIT 1
            ");
            if ($q_open_proj && $row_open = mysqli_fetch_assoc($q_open_proj)) {
                $chat_target = "chat.php?project_id=" . (int) $row_open['id'] . "&partner_id=" . (int) $row_open['client_id'];
            }
        }
    } else {
        return;
    }
}
?>

<style>
    .floating-chat-btn {
        position: fixed;
        bottom: 24px;
        right: 24px;
        z-index: 1050;
        width: 58px;
        height: 58px;
        border-radius: 50%;
        background-color: #0d6efd;
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        box-shadow: 0 6px 18px rgba(13, 110, 253, 0.35);
        transition: transform 0.2s ease, background-color 0.2s ease;
    }
    .floating-chat-btn:hover {
        background-color: #0b5ed7;
        color: #ffffff;
        transform: translateY(-3px);
    }
    .floating-chat-badge {
        position: absolute;
        top: -4px;
        right: -4px;
        background-color: #dc3545;
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
        min-width: 22px;
        height: 22px;
        padding: 0 6px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #ffffff;
    }
</style>

<a href="<?php echo htmlspecialchars($chat_target); ?>" class="floating-chat-btn" title="Buka Fitur Chat" aria-label="Buka Fitur Chat">
    <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" fill="currentColor" viewBox="0 0 16 16">
        <path d="M2.678 11.894a1 1 0 0 1 .287.801 11 11 0 0 1-.398 2c1.395-.323 2.247-.697 2.634-.893a1 1 0 0 1 .71-.074A8 8 0 0 0 8 14c3.996 0 7-2.807 7-6s-3.004-6-7-6-7 2.808-7 6c0 1.468.617 2.83 1.678 3.894m-.493 3.905a22 22 0 0 1-.713.129c-.2.032-.352-.176-.273-.362a10 10 0 0 0 .244-.637l.003-.01c.248-.72.45-1.548.524-2.319C.743 11.37 0 9.76 0 8c0-3.866 3.582-7 8-7s8 3.134 8 7-3.582 7-8 7a9 9 0 0 1-2.347-.306c-.52.263-1.639.742-3.468 1.105"/>
    </svg>
    <?php if ($notif_count > 0): ?>
        <span class="floating-chat-badge"><?php echo $notif_count > 99 ? '99+' : $notif_count; ?></span>
    <?php endif; ?>
</a>
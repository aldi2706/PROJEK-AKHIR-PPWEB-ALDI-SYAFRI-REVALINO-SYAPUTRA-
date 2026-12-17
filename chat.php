<?php
session_start();
include 'koneksi.php';
include 'chat-actions.php';

if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Silakan login terlebih dahulu.'); window.location='login.php';</script>";
    exit;
}

$user_id   = (int) $_SESSION['user_id'];
$user_name = isset($_SESSION['name']) ? $_SESSION['name'] : 'Pengguna';
$role      = isset($_SESSION['role']) ? $_SESSION['role'] : '';
$dash_url  = "dashboard-" . $role . ".php";

if ($role !== 'client' && $role !== 'talent') {
    echo "<script>alert('Fitur chat khusus untuk Client dan Talent.'); window.location='" . htmlspecialchars($dash_url) . "';</script>";
    exit;
}

// Kumpulkan daftar percakapan / kontak lawan bicara untuk user ini
$contacts = [];

if ($role === 'client') {
    // Ambil semua proyek milik client ini beserta tim pelamar/penerima dan lawan bicara dari riwayat pesan
    $q_proj_list = mysqli_query($koneksi, "
        SELECT id, title, status 
        FROM projects 
        WHERE client_id = $user_id 
        ORDER BY id DESC
    ");
    while ($proj = mysqli_fetch_assoc($q_proj_list)) {
        $pid = (int) $proj['id'];
        $added_partners = [];

        // Tim dari proposals
        $q_teams = mysqli_query($koneksi, "
            SELECT DISTINCT users.id as partner_id, users.name as partner_name, teams.team_name, proposals.status as prop_status
            FROM proposals
            JOIN teams ON proposals.team_id = teams.id
            JOIN users ON teams.leader_id = users.id
            WHERE proposals.project_id = $pid
        ");
        while ($t = mysqli_fetch_assoc($q_teams)) {
            $ptid = (int) $t['partner_id'];
            $added_partners[$ptid] = true;
            $contacts[] = [
                'project_id'   => $pid,
                'project_title'=> $proj['title'],
                'partner_id'   => $ptid,
                'partner_name' => $t['team_name'] . " (" . $t['partner_name'] . ")",
                'badge_text'   => strtoupper($t['prop_status'])
            ];
        }

        // Pengirim pesan yang belum masuk daftar proposal
        $q_senders = mysqli_query($koneksi, "
            SELECT DISTINCT users.id as partner_id, users.name as partner_name, users.role as partner_role
            FROM messages
            JOIN users ON messages.sender_id = users.id
            WHERE messages.project_id = $pid AND messages.sender_id != $user_id
        ");
        while ($s = mysqli_fetch_assoc($q_senders)) {
            $stid = (int) $s['partner_id'];
            if (!isset($added_partners[$stid])) {
                $added_partners[$stid] = true;
                $contacts[] = [
                    'project_id'   => $pid,
                    'project_title'=> $proj['title'],
                    'partner_id'   => $stid,
                    'partner_name' => $s['partner_name'] . " (" . strtoupper($s['partner_role']) . ")",
                    'badge_text'   => 'CHAT'
                ];
            }
        }

        // Jika proyek belum punya tim maupun pesan, tetap tampilkan sebagai ruang proyek
        if (empty($added_partners)) {
            $contacts[] = [
                'project_id'   => $pid,
                'project_title'=> $proj['title'],
                'partner_id'   => 0,
                'partner_name' => 'Menunggu Tim / Proposal',
                'badge_text'   => strtoupper($proj['status'])
            ];
        }
    }
} else {
    // Role talent: ambil semua proyek yang sedang 'open' atau pernah dilamar/dikirimi pesan oleh talent ini
    $q_tal_proj = mysqli_query($koneksi, "
        SELECT DISTINCT projects.id, projects.title, users.id as client_id, users.name as client_name
        FROM projects
        JOIN users ON projects.client_id = users.id
        LEFT JOIN proposals ON proposals.project_id = projects.id
        LEFT JOIN teams ON proposals.team_id = teams.id
        LEFT JOIN messages ON messages.project_id = projects.id
        WHERE projects.status = 'open'
           OR teams.leader_id = $user_id
           OR messages.sender_id = $user_id
           OR messages.receiver_id = $user_id
        ORDER BY projects.id DESC
    ");
    while ($tp = mysqli_fetch_assoc($q_tal_proj)) {
        $contacts[] = [
            'project_id'   => (int) $tp['id'],
            'project_title'=> $tp['title'],
            'partner_id'   => (int) $tp['client_id'],
            'partner_name' => $tp['client_name'] . " (Client)",
            'badge_text'   => 'CLIENT'
        ];
    }
}

// Tentukan proyek & lawan bicara aktif dari URL atau kontak pertama
$active_project_id = isset($_GET['project_id']) ? (int) $_GET['project_id'] : 0;
$active_partner_id = isset($_GET['partner_id']) ? (int) $_GET['partner_id'] : 0;

if ($active_project_id <= 0 && !empty($contacts)) {
    $active_project_id = (int) $contacts[0]['project_id'];
    $active_partner_id = (int) $contacts[0]['partner_id'];
}

if ($active_project_id > 0 && $active_partner_id <= 0) {
    foreach ($contacts as $c) {
        if ((int) $c['project_id'] === $active_project_id && (int) $c['partner_id'] > 0) {
            $active_partner_id = (int) $c['partner_id'];
            break;
        }
    }
}

// Jalankan aksi kirim / edit / hapus pesan
handle_chat_actions($koneksi, $user_id, $active_project_id, $active_partner_id);

// Tandai pesan masuk sebagai sudah dibaca (is_read = 1) saat percakapan dibuka
if ($active_project_id > 0) {
    if ($active_partner_id > 0) {
        mysqli_query($koneksi, "
            UPDATE messages 
            SET is_read = 1 
            WHERE project_id = $active_project_id 
              AND sender_id = $active_partner_id 
              AND receiver_id = $user_id 
              AND is_read = 0
        ");
    } else {
        mysqli_query($koneksi, "
            UPDATE messages 
            SET is_read = 1 
            WHERE project_id = $active_project_id 
              AND receiver_id = $user_id 
              AND is_read = 0
        ");
    }
}

// Ambil info proyek aktif dan lawan bicara aktif
$active_project_title = "Pilih Percakapan";
$active_partner_name  = "Belum ada lawan bicara";

if ($active_project_id > 0) {
    $q_ap = mysqli_query($koneksi, "SELECT title, client_id FROM projects WHERE id = $active_project_id LIMIT 1");
    if ($q_ap && $ap_row = mysqli_fetch_assoc($q_ap)) {
        $active_project_title = $ap_row['title'];
    }
}

if ($active_partner_id > 0) {
    $q_pt = mysqli_query($koneksi, "SELECT name, role FROM users WHERE id = $active_partner_id LIMIT 1");
    if ($q_pt && $pt_row = mysqli_fetch_assoc($q_pt)) {
        $active_partner_name = $pt_row['name'] . " (" . strtoupper($pt_row['role']) . ")";
    }
}

// Ambil pesan pada proyek aktif
$q_messages = null;
if ($active_project_id > 0) {
    if ($active_partner_id > 0) {
        $q_messages = mysqli_query($koneksi, "
            SELECT messages.*, users.name as sender_name, users.role as sender_role
            FROM messages
            JOIN users ON messages.sender_id = users.id
            WHERE messages.project_id = $active_project_id
              AND (
                  (messages.sender_id = $user_id AND messages.receiver_id = $active_partner_id)
                  OR (messages.sender_id = $active_partner_id AND messages.receiver_id = $user_id)
              )
            ORDER BY messages.created_at ASC, messages.id ASC
        ");
    } else {
        $q_messages = mysqli_query($koneksi, "
            SELECT messages.*, users.name as sender_name, users.role as sender_role
            FROM messages
            JOIN users ON messages.sender_id = users.id
            WHERE messages.project_id = $active_project_id
            ORDER BY messages.created_at ASC, messages.id ASC
        ");
    }
}
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat Proyek - CollabRiset</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/base.css" rel="stylesheet">
    <link href="assets/css/layout.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
    <link href="assets/css/chat.css" rel="stylesheet">
    <script src="assets/js/theme.js"></script>
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg cr-navbar">
        <div class="container">
            <a class="navbar-brand" href="index.php"><img src="assets/img/logo.svg" alt="">CollabRiset</a>
            <div class="d-flex align-items-center gap-2">
                <span class="navbar-text me-2 d-none d-md-inline">
                    Halo, <strong><?php echo htmlspecialchars($user_name); ?></strong>
                </span>
                <a href="<?php echo htmlspecialchars($dash_url); ?>" class="btn btn-nav-solid btn-sm"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a>
                <button type="button" class="cr-theme-toggle" data-theme-toggle aria-label="Ganti mode terang/gelap" title="Ganti mode terang/gelap"><i class="bi bi-sun-fill icon-sun"></i><i class="bi bi-moon-stars-fill icon-moon"></i></button>
                <a href="index.php" class="btn btn-nav-outline btn-sm"><i class="bi bi-house-door me-1"></i>Ke Beranda</a>
                <a href="logout.php" class="btn btn-nav-outline btn-sm"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-3 mb-4">
        <div class="row wa-container g-0">
            <!-- Panel Kiri: Daftar Akun / Proyek -->
            <div class="col-md-4 wa-sidebar">
                <div class="p-3 bg-white border-bottom d-flex justify-content-between align-items-center">
                    <strong>Daftar Kontak & Proyek</strong>
                    <a href="<?php echo htmlspecialchars($dash_url); ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
                </div>

                <?php if (!empty($contacts)): ?>
                    <?php foreach ($contacts as $c): ?>
                        <?php
                        $c_proj = (int) $c['project_id'];
                        $c_part = (int) $c['partner_id'];
                        $is_active = ($c_proj === $active_project_id && $c_part === $active_partner_id);

                        // Hitung pesan belum dibaca untuk kontak/proyek ini
                        $q_c_unread = mysqli_query($koneksi, "
                            SELECT COUNT(*) as cnt 
                            FROM messages 
                            WHERE project_id = $c_proj 
                              AND receiver_id = $user_id 
                              AND is_read = 0
                              " . ($c_part > 0 ? "AND sender_id = $c_part" : "") . "
                        ");
                        $c_unread = 0;
                        if ($q_c_unread && $ur = mysqli_fetch_assoc($q_c_unread)) {
                            $c_unread = (int) ($ur['cnt'] ?? 0);
                        }
                        ?>
                        <a href="chat.php?project_id=<?php echo $c_proj; ?>&partner_id=<?php echo $c_part; ?>" 
                           class="wa-contact-item <?php echo $is_active ? 'active' : ''; ?>">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-bold small"><?php echo htmlspecialchars($c['partner_name']); ?></div>
                                    <div class="text-muted small">Proyek: <?php echo htmlspecialchars($c['project_title']); ?></div>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($c['badge_text']); ?></span>
                                    <?php if ($c_unread > 0): ?>
                                        <span class="badge bg-danger rounded-pill ms-1"><?php echo $c_unread; ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="p-4 text-center text-muted small">
                        Belum ada daftar kontak percakapan tersedia.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Panel Kanan: Ruang Obrolan -->
            <div class="col-md-8 wa-main">
                <div class="wa-header d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($active_partner_name); ?></h6>
                        <small class="text-muted">Proyek: <?php echo htmlspecialchars($active_project_title); ?></small>
                    </div>
                </div>

                <div class="wa-messages" id="chatBox">
                    <?php if ($q_messages && mysqli_num_rows($q_messages) > 0): ?>
                        <?php while ($m = mysqli_fetch_assoc($q_messages)): ?>
                            <?php
                            $is_me      = ((int) $m['sender_id'] === $user_id);
                            $is_deleted = ((int) ($m['is_deleted'] ?? 0) === 1);
                            $is_edited  = ((int) ($m['is_edited'] ?? 0) === 1);
                            $msg_id     = (int) $m['id'];
                            ?>
                            <div class="d-flex flex-column <?php echo $is_me ? 'align-items-end' : 'align-items-start'; ?>">
                                <small class="text-muted mb-1" style="font-size: 11px;">
                                    <?php echo htmlspecialchars($m['sender_name']); ?> &bull; <?php echo htmlspecialchars($m['created_at']); ?>
                                </small>

                                <div class="<?php echo $is_me ? 'bubble-me' : 'bubble-other'; ?>">
                                    <?php if ($is_deleted): ?>
                                        <em class="text-muted small">Pesan ini telah dihapus</em>
                                    <?php else: ?>
                                        <?php if (!empty($m['image_path'])): ?>
                                            <a href="<?php echo htmlspecialchars($m['image_path']); ?>" target="_blank">
                                                <img src="<?php echo htmlspecialchars($m['image_path']); ?>" alt="Foto Chat" class="chat-img-preview">
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($m['message'] !== ''): ?>
                                            <div id="msgText<?php echo $msg_id; ?>"><?php echo nl2br(htmlspecialchars($m['message'])); ?></div>
                                        <?php endif; ?>

                                        <?php if ($is_edited): ?>
                                            <small class="text-muted fst-italic" style="font-size: 10px;">(diedit)</small>
                                        <?php endif; ?>

                                        <?php if ($is_me): ?>
                                            <div class="mt-1 d-flex justify-content-end gap-2" style="font-size: 11px;">
                                                <?php if ($m['message'] !== ''): ?>
                                                    <button type="button" class="btn btn-link p-0 text-dark text-decoration-none" 
                                                            onclick="openEditModal(<?php echo $msg_id; ?>, <?php echo htmlspecialchars(json_encode($m['message']), ENT_QUOTES, 'UTF-8'); ?>)">
                                                        Edit
                                                    </button>
                                                <?php endif; ?>
                                                <form action="" method="POST" class="d-inline" onsubmit="return confirm('Hapus pesan ini?');">
                                                    <input type="hidden" name="message_id" value="<?php echo $msg_id; ?>">
                                                    <input type="hidden" name="project_id" value="<?php echo $active_project_id; ?>">
                                                    <input type="hidden" name="receiver_id" value="<?php echo $active_partner_id; ?>">
                                                    <button type="submit" name="hapus_pesan" class="btn btn-link p-0 text-danger text-decoration-none">Hapus</button>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="text-center text-muted my-auto">
                            Belum ada pesan pada percakapan ini. Kirim pesan teks atau foto di bawah.
                        </div>
                    <?php endif; ?>
                </div>

                <form action="" method="POST" enctype="multipart/form-data" class="wa-footer d-flex align-items-center gap-2">
                    <input type="hidden" name="project_id" value="<?php echo $active_project_id; ?>">
                    <input type="hidden" name="receiver_id" value="<?php echo $active_partner_id; ?>">

                    <label class="btn btn-outline-secondary btn-sm mb-0 <?php echo ($active_partner_id <= 0) ? 'disabled' : ''; ?>" title="Kirim Foto">
                        <i class="bi bi-image me-1"></i>Foto
                        <input type="file" name="photo" accept="image/*" class="d-none" <?php echo ($active_partner_id <= 0) ? 'disabled' : ''; ?>>
                    </label>

                    <input type="text" name="message" class="form-control form-control-sm" 
                           placeholder="Ketik pesan..." <?php echo ($active_partner_id <= 0) ? 'disabled' : ''; ?>>

                    <button type="submit" name="kirim_pesan" class="btn btn-success btn-sm px-3" <?php echo ($active_partner_id <= 0) ? 'disabled' : ''; ?>>
                        <i class="bi bi-send-fill me-1"></i>Kirim
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Pesan -->
    <div class="modal fade" id="modalEditMsg" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Pesan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="message_id" id="editMsgId">
                        <input type="hidden" name="project_id" value="<?php echo $active_project_id; ?>">
                        <input type="hidden" name="receiver_id" value="<?php echo $active_partner_id; ?>">
                        <label class="form-label">Isi Pesan</label>
                        <textarea name="edited_message" id="editMsgText" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="edit_pesan" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const chatBox = document.getElementById('chatBox');
        if (chatBox) {
            chatBox.scrollTop = chatBox.scrollHeight;
        }

        function openEditModal(msgId, currentText) {
            document.getElementById('editMsgId').value = msgId;
            document.getElementById('editMsgText').value = currentText;
            const modal = new bootstrap.Modal(document.getElementById('modalEditMsg'));
            modal.show();
        }
    </script>
</body>
</html>
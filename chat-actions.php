<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once 'koneksi.php';

function handle_chat_actions($koneksi, $user_id, $active_project_id, $active_partner_id) {
    $user_id           = (int) $user_id;
    $active_project_id = (int) $active_project_id;
    $active_partner_id = (int) $active_partner_id;

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    // 1. Kirim pesan teks / foto
    if (isset($_POST['kirim_pesan'])) {
        $target_project_id = isset($_POST['project_id']) ? (int) $_POST['project_id'] : $active_project_id;
        $target_partner_id = isset($_POST['receiver_id']) ? (int) $_POST['receiver_id'] : $active_partner_id;
        $pesan             = isset($_POST['message']) ? trim($_POST['message']) : '';
        $image_db_path     = null;

        if ($target_project_id <= 0 || $target_partner_id <= 0) {
            echo "<script>alert('Pilih kontak lawan bicara terlebih dahulu.'); window.location='chat.php?project_id=$target_project_id&partner_id=$target_partner_id';</script>";
            exit;
        }

        // Proses unggah foto jika dipilih
        if (isset($_FILES['photo']) && isset($_FILES['photo']['error']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $orig_name   = $_FILES['photo']['name'];
            $tmp_name    = $_FILES['photo']['tmp_name'];
            $file_size   = (int) $_FILES['photo']['size'];
            $ext         = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed_ext, true)) {
                echo "<script>alert('Format foto harus JPG, JPEG, PNG, GIF, atau WEBP.'); window.location='chat.php?project_id=$target_project_id&partner_id=$target_partner_id';</script>";
                exit;
            }
            if ($file_size > 5 * 1024 * 1024) {
                echo "<script>alert('Ukuran foto maksimal 5MB.'); window.location='chat.php?project_id=$target_project_id&partner_id=$target_partner_id';</script>";
                exit;
            }

            $upload_dir = __DIR__ . '/uploads/chat/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $new_file_name = 'chat_' . $user_id . '_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
            $dest_path     = $upload_dir . $new_file_name;

            if (move_uploaded_file($tmp_name, $dest_path)) {
                $image_db_path = 'uploads/chat/' . $new_file_name;
            } else {
                echo "<script>alert('Gagal mengunggah foto.'); window.location='chat.php?project_id=$target_project_id&partner_id=$target_partner_id';</script>";
                exit;
            }
        }

        if ($pesan !== '' || $image_db_path !== null) {
            $pesan_aman = mysqli_real_escape_string($koneksi, $pesan);
            $img_sql    = $image_db_path !== null ? "'" . mysqli_real_escape_string($koneksi, $image_db_path) . "'" : "NULL";

            $sql = "
                INSERT INTO messages (project_id, sender_id, receiver_id, message, image_path, is_read, is_edited, is_deleted)
                VALUES ($target_project_id, $user_id, $target_partner_id, '$pesan_aman', $img_sql, 0, 0, 0)
            ";
            mysqli_query($koneksi, $sql);
            header("Location: chat.php?project_id=$target_project_id&partner_id=$target_partner_id");
            exit;
        }
    }

    // 2. Edit pesan milik sendiri
    if (isset($_POST['edit_pesan'])) {
        $msg_id     = isset($_POST['message_id']) ? (int) $_POST['message_id'] : 0;
        $new_text   = isset($_POST['edited_message']) ? trim($_POST['edited_message']) : '';
        $redir_proj = isset($_POST['project_id']) ? (int) $_POST['project_id'] : $active_project_id;
        $redir_part = isset($_POST['receiver_id']) ? (int) $_POST['receiver_id'] : $active_partner_id;

        if ($msg_id > 0 && $new_text !== '') {
            $new_text_aman = mysqli_real_escape_string($koneksi, $new_text);
            mysqli_query($koneksi, "
                UPDATE messages 
                SET message = '$new_text_aman', is_edited = 1 
                WHERE id = $msg_id AND sender_id = $user_id AND is_deleted = 0
            ");
        }
        header("Location: chat.php?project_id=$redir_proj&partner_id=$redir_part");
        exit;
    }

    // 3. Hapus pesan milik sendiri
    if (isset($_POST['hapus_pesan'])) {
        $msg_id     = isset($_POST['message_id']) ? (int) $_POST['message_id'] : 0;
        $redir_proj = isset($_POST['project_id']) ? (int) $_POST['project_id'] : $active_project_id;
        $redir_part = isset($_POST['receiver_id']) ? (int) $_POST['receiver_id'] : $active_partner_id;

        if ($msg_id > 0) {
            $q_img = mysqli_query($koneksi, "SELECT image_path FROM messages WHERE id = $msg_id AND sender_id = $user_id LIMIT 1");
            if ($q_img && $row_img = mysqli_fetch_assoc($q_img)) {
                if (!empty($row_img['image_path'])) {
                    $full_img = __DIR__ . '/' . $row_img['image_path'];
                    if (is_file($full_img)) {
                        @unlink($full_img);
                    }
                }
            }
            mysqli_query($koneksi, "
                UPDATE messages 
                SET message = '', image_path = NULL, is_deleted = 1 
                WHERE id = $msg_id AND sender_id = $user_id
            ");
        }
        header("Location: chat.php?project_id=$redir_proj&partner_id=$redir_part");
        exit;
    }
}
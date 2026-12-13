<?php
session_start();
include 'koneksi.php';

// Validasi: Pastikan user sudah login dan rolenya adalah 'talent'
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'talent') {
    echo "<script>alert('Akses ditolak! Silakan login sebagai Tim Riset/Developer.'); window.location='login.php';</script>";
    exit;
}

$user_id   = (int) $_SESSION['user_id'];
$user_name = $_SESSION['name'] ?? 'Talent';

// Cek apakah talent ini sudah memiliki tim di tabel 'teams'
$query_team = mysqli_query($koneksi, "SELECT * FROM teams WHERE leader_id = '$user_id' LIMIT 1");
$my_team    = mysqli_fetch_assoc($query_team);

// Proses jika membuat tim baru
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['buat_tim'])) {
    if ($my_team) {
        echo "<script>alert('Anda sudah memiliki tim.'); window.location='dashboard-talent.php';</script>";
        exit;
    }

    $team_name   = mysqli_real_escape_string($koneksi, trim($_POST['team_name']));
    $description = mysqli_real_escape_string($koneksi, trim($_POST['description']));

    $insert_team = "INSERT INTO teams (leader_id, team_name, description) VALUES ('$user_id', '$team_name', '$description')";
    if (mysqli_query($koneksi, $insert_team)) {
        echo "<script>alert('Tim berhasil dibentuk!'); window.location='dashboard-talent.php';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal membuat tim.');</script>";
    }
}

// Proses jika mengirim proposal (bidding) ke proyek
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['kirim_proposal'])) {
    if (!$my_team) {
        echo "<script>alert('Anda harus membuat tim terlebih dahulu sebelum mengajukan proposal!'); window.location='dashboard-talent.php';</script>";
        exit;
    }

    $project_id    = (int) $_POST['project_id'];
    $team_id       = (int) $my_team['id'];
    $bid_amount    = (float) $_POST['bid_amount'];
    $proposal_text = mysqli_real_escape_string($koneksi, trim($_POST['proposal_text']));

    // Pastikan proyek masih berstatus 'open'
    $cek_proj = mysqli_query($koneksi, "SELECT id FROM projects WHERE id = '$project_id' AND status = 'open' LIMIT 1");
    if (mysqli_num_rows($cek_proj) === 0) {
        echo "<script>alert('Proyek tidak tersedia atau sudah ditutup.'); window.location='dashboard-talent.php';</script>";
        exit;
    }

    $query_proposal = "INSERT INTO proposals (project_id, team_id, bid_amount, proposal_text, status) 
                       VALUES ('$project_id', '$team_id', '$bid_amount', '$proposal_text', 'pending')";
    
    if (mysqli_query($koneksi, $query_proposal)) {
        echo "<script>alert('Proposal berhasil dikirim ke perusahaan!'); window.location='dashboard-talent.php';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal mengirim proposal.');</script>";
    }
}

// Ambil daftar proyek yang statusnya masih 'open'
$open_projects = mysqli_query($koneksi, "
    SELECT projects.*, users.name as client_name 
    FROM projects 
    JOIN users ON projects.client_id = users.id 
    WHERE projects.status = 'open' 
    ORDER BY projects.id DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Talent - CollabRiset</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/base.css" rel="stylesheet">
    <link href="assets/css/layout.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
    <link href="assets/css/chat.css" rel="stylesheet">
</head>
<body class="bg-light">

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg cr-navbar">
        <div class="container">
            <a class="navbar-brand" href="index.php"><img src="assets/img/logo.svg" alt="">CollabRiset</a>
            <div class="d-flex align-items-center gap-2">
                <span class="cr-role-chip d-none d-md-inline">Talent</span>
            <span class="navbar-text me-2 d-none d-md-inline">
                    Halo, <strong><?php echo htmlspecialchars($user_name); ?></strong>
                </span>
                <a href="index.php" class="btn btn-nav-outline btn-sm">Ke Beranda</a>
                <a href="logout.php" class="btn btn-nav-solid btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container cr-dash">
        
        <!-- Informasi Status Tim -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="cr-welcome">
                    <h4>Status Tim Anda</h4>
                    <?php if ($my_team): ?>
                        <div class="alert alert-success mb-0">
                            Anda adalah Ketua Tim dari: <strong><?php echo htmlspecialchars($my_team['team_name']); ?></strong> 
                            <p class="mb-0 mt-1 text-muted small"><?php echo htmlspecialchars($my_team['description']); ?></p>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning mb-3">
                            Anda belum memiliki tim. Silakan buat tim terlebih dahulu untuk bisa mengajukan proposal ke proyek perusahaan.
                        </div>
                        <!-- Form Buat Tim -->
                        <form action="" method="POST" class="row g-3">
                            <div class="col-md-4">
                                <input type="text" name="team_name" class="form-control" required placeholder="Nama Tim (Contoh: Team Alpha)">
                            </div>
                            <div class="col-md-6">
                                <input type="text" name="description" class="form-control" required placeholder="Deskripsi keahlian tim (Contoh: Spesialis Laravel & UI/UX)">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" name="buat_tim" class="btn btn-primary w-100">Buat Tim</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Daftar Proyek Terbuka untuk Dilamar (Bidding) -->
        <div class="row">
            <div class="col-md-12">
                <div class="card shadow-sm">
                    <div class="card-header cr-card-head">
                        <h5 class="mb-0">Daftar Proyek Riset & Pembuatan Web Tersedia</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped align-middle cr-table">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Perusahaan</th>
                                        <th>Judul Proyek</th>
                                        <th>Deskripsi</th>
                                        <th>Budget</th>
                                        <th>Deadline</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (mysqli_num_rows($open_projects) > 0): ?>
                                        <?php while ($row = mysqli_fetch_assoc($open_projects)): ?>
                                            <?php
                                            $proj_id    = (int) $row['id'];
                                            $desc_plain = htmlspecialchars($row['description'] ?? '');
                                            $desc_short = mb_strlen($desc_plain) > 80 ? mb_substr($desc_plain, 0, 80) . '...' : $desc_plain;
                                            ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($row['client_name']); ?></td>
                                                <td><strong><?php echo htmlspecialchars($row['title']); ?></strong></td>
                                                <td><?php echo $desc_short; ?></td>
                                                <td>Rp <?php echo number_format((float) $row['budget'], 0, ',', '.'); ?></td>
                                                <td><?php echo htmlspecialchars($row['deadline']); ?></td>
                                                <td>
                                                    <!-- Tombol Ajukan Proposal -->
                                                    <?php if ($my_team): ?>
                                                        <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#modalBidding<?php echo $proj_id; ?>">Ajukan Proposal</button>
                                                    <?php else: ?>
                                                        <span class="text-muted small">Buat tim dulu</span>
                                                    <?php endif; ?>
                                                    <a href="chat.php?project_id=<?php echo $proj_id; ?>" class="btn btn-sm btn-outline-primary ms-1">Chat Client</a>
                                                </td>
                                            </tr>

                                            <!-- Modal Form Bidding / Kirim Proposal -->
                                            <div class="modal fade" id="modalBidding<?php echo $proj_id; ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <form action="" method="POST">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Kirim Proposal ke: <?php echo htmlspecialchars($row['title']); ?></h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <input type="hidden" name="project_id" value="<?php echo $proj_id; ?>">
                                                                
                                                                <div class="mb-3">
                                                                    <label class="form-label">Tawaran Harga/Anggaran (Rp)</label>
                                                                    <input type="number" name="bid_amount" class="form-control" min="1" step="any" required value="<?php echo (float) $row['budget']; ?>">
                                                                </div>

                                                                <div class="mb-3">
                                                                    <label class="form-label">Pesan Proposal / Metodologi Kerja</label>
                                                                    <textarea name="proposal_text" class="form-control" rows="4" required placeholder="Jelaskan mengapa tim Anda layak mengerjakan proyek ini..."></textarea>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" name="kirim_proposal" class="btn btn-primary">Kirim Penawaran</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">Belum ada proyek yang tersedia saat ini.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Script Bootstrap JS (untuk Modal) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php include 'chat-widget.php'; ?>
</body>
</html>
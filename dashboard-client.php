<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'client') {
    echo "<script>alert('Akses ditolak! Silakan login sebagai Perusahaan.'); window.location='login.php';</script>";
    exit;
}

$client_id   = (int) $_SESSION['user_id'];
$client_name = isset($_SESSION['name']) ? $_SESSION['name'] : 'Perusahaan';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_proyek'])) {
    $title       = mysqli_real_escape_string($koneksi, trim($_POST['title']));
    $description = mysqli_real_escape_string($koneksi, trim($_POST['description']));
    $budget      = (float) $_POST['budget'];
    $deadline    = mysqli_real_escape_string($koneksi, $_POST['deadline']);

    $query = "INSERT INTO projects (client_id, title, description, budget, deadline, status) 
              VALUES ('$client_id', '$title', '$description', '$budget', '$deadline', 'open')";
    
    if (mysqli_query($koneksi, $query)) {
        echo "<script>alert('Proyek riset/pembuatan web berhasil diposting!'); window.location='dashboard-client.php';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal memposting proyek.');</script>";
    }
}

if (isset($_GET['action']) && $_GET['action'] == 'accept_proposal' && isset($_GET['proposal_id'])) {
    $proposal_id = (int) $_GET['proposal_id'];

    $q_prop = mysqli_query($koneksi, "
        SELECT proposals.*, projects.budget, projects.id as proj_id 
        FROM proposals 
        JOIN projects ON proposals.project_id = projects.id 
        WHERE proposals.id = '$proposal_id' AND projects.client_id = '$client_id'
    ");
    $prop_data = mysqli_fetch_assoc($q_prop);

    if ($prop_data) {
        $proj_id      = (int) $prop_data['proj_id'];
        $gross_amount = (float) $prop_data['bid_amount'];

        $platform_fee = $gross_amount * 0.10;
        $net_amount   = $gross_amount - $platform_fee;

        mysqli_query($koneksi, "UPDATE proposals SET status = 'accepted' WHERE id = '$proposal_id'");
        mysqli_query($koneksi, "UPDATE proposals SET status = 'rejected' WHERE project_id = '$proj_id' AND id != '$proposal_id'");
        mysqli_query($koneksi, "UPDATE projects SET status = 'in_progress' WHERE id = '$proj_id'");

        $insert_trx = "INSERT INTO transactions (project_id, gross_amount, platform_fee, net_amount, status) 
                       VALUES ('$proj_id', '$gross_amount', '$platform_fee', '$net_amount', 'holding')";
        mysqli_query($koneksi, $insert_trx);

        echo "<script>alert('Proposal berhasil diterima! Dana telah masuk ke sistem simulasi Escrow (Rekber).'); window.location='dashboard-client.php';</script>";
        exit;
    }
}

$projects = mysqli_query($koneksi, "SELECT * FROM projects WHERE client_id = '$client_id' ORDER BY id DESC");

$q_proposals = mysqli_query($koneksi, "
    SELECT proposals.*, projects.title as project_title, teams.team_name 
    FROM proposals 
    JOIN projects ON proposals.project_id = projects.id 
    JOIN teams ON proposals.team_id = teams.id 
    WHERE projects.client_id = '$client_id' 
    ORDER BY proposals.id DESC
");
?>
<?php
// --- Statistik ringkas untuk kartu dasbor (hanya membaca data, tidak mengubah apa pun) ---
if (!function_exists('cr_count')) {
    function cr_count($k, $sql) {
        $r = mysqli_query($k, $sql);
        $row = $r ? mysqli_fetch_row($r) : null;
        return (int) ($row[0] ?? 0);
    }
}
$st_total = cr_count($koneksi, "SELECT COUNT(*) FROM projects WHERE client_id = '$client_id'");
$st_open  = cr_count($koneksi, "SELECT COUNT(*) FROM projects WHERE client_id = '$client_id' AND status = 'open'");
$st_prog  = cr_count($koneksi, "SELECT COUNT(*) FROM projects WHERE client_id = '$client_id' AND status = 'in_progress'");
$st_wait  = cr_count($koneksi, "SELECT COUNT(*) FROM proposals JOIN projects ON proposals.project_id = projects.id WHERE projects.client_id = '$client_id' AND proposals.status = 'pending'");
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Perusahaan - CollabRiset</title>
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
                <span class="cr-role-chip d-none d-md-inline">Client</span>
            <span class="navbar-text me-2 d-none d-md-inline">
                    Halo, <strong><?php echo htmlspecialchars($client_name); ?></strong>
                </span>
                <button type="button" class="cr-theme-toggle" data-theme-toggle aria-label="Ganti mode terang/gelap" title="Ganti mode terang/gelap"><i class="bi bi-sun-fill icon-sun"></i><i class="bi bi-moon-stars-fill icon-moon"></i></button>
                <a href="index.php" class="btn btn-nav-outline btn-sm"><i class="bi bi-house-door me-1"></i>Ke Beranda</a>
                <a href="logout.php" class="btn btn-nav-solid btn-sm"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
            </div>
        </div>
    </nav>

    <div class="container cr-dash">
        
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="cr-welcome">
                    <h4><i class="bi bi-building"></i>Dasbor Perusahaan</h4>
                    <p class="text-muted mb-0">Posting kebutuhan proyek Anda, pantau proposal dari tim talent, lalu pilih penawaran terbaik. Dana aman lewat sistem Escrow.</p>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="cr-stat-card">
                    <span class="cr-stat-icon "><i class="bi bi-folder2-open"></i></span>
                    <div><div class="cr-stat-label">Total Proyek</div><div class="cr-stat-value"><?php echo $st_total; ?></div></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="cr-stat-card">
                    <span class="cr-stat-icon info"><i class="bi bi-broadcast"></i></span>
                    <div><div class="cr-stat-label">Menunggu Proposal</div><div class="cr-stat-value"><?php echo $st_open; ?></div></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="cr-stat-card">
                    <span class="cr-stat-icon warn"><i class="bi bi-gear-wide-connected"></i></span>
                    <div><div class="cr-stat-label">Sedang Dikerjakan</div><div class="cr-stat-value"><?php echo $st_prog; ?></div></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="cr-stat-card">
                    <span class="cr-stat-icon "><i class="bi bi-inbox"></i></span>
                    <div><div class="cr-stat-label">Proposal Perlu Ditinjau</div><div class="cr-stat-value"><?php echo $st_wait; ?></div></div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-4">
                <div class="card shadow-sm mb-4">
                    <div class="card-header cr-card-head-solid">
                        <h5 class="mb-0"><i class="bi bi-plus-circle"></i>Posting Proyek Baru</h5>
                    </div>
                    <div class="card-body">
                        <form action="" method="POST">
                            <div class="mb-3">
                                <label class="form-label">Judul Proyek / Riset</label>
                                <input type="text" name="title" class="form-control" required placeholder="Contoh: Pembuatan Web E-Commerce">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Deskripsi & Spesifikasi Kebutuhan</label>
                                <textarea name="description" class="form-control" rows="4" required placeholder="Jelaskan detail teknologi atau ruang lingkup riset..."></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Total Anggaran (Rp)</label>
                                <input type="number" name="budget" class="form-control" min="1" step="any" required placeholder="Contoh: 10000000">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Tenggat Waktu (Deadline)</label>
                                <input type="date" name="deadline" class="form-control" required>
                            </div>

                            <button type="submit" name="tambah_proyek" class="btn btn-success w-100"><i class="bi bi-send me-1"></i>Posting Proyek</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card shadow-sm mb-4">
                    <div class="card-header cr-card-head">
                        <h5 class="mb-0"><i class="bi bi-folder2-open"></i>Daftar Proyek Anda</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped align-middle cr-table" data-searchable>
                                <thead class="table-dark">
                                    <tr>
                                        <th>No</th>
                                        <th>Judul Proyek</th>
                                        <th>Budget</th>
                                        <th>Deadline</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (mysqli_num_rows($projects) > 0): ?>
                                        <?php
                                        $no = 1;
                                        while ($row = mysqli_fetch_assoc($projects)):
                                            $status = isset($row['status']) ? $row['status'] : 'open';
                                            switch ($status) {
                                                case 'open':
                                                    $badge_class = 'info';
                                                    break;
                                                case 'in_progress':
                                                    $badge_class = 'warning';
                                                    break;
                                                case 'completed':
                                                    $badge_class = 'success';
                                                    break;
                                                case 'cancelled':
                                                    $badge_class = 'danger';
                                                    break;
                                                default:
                                                    $badge_class = 'secondary';
                                                    break;
                                            }
                                        ?>
                                            <tr>
                                                <td><?php echo $no++; ?></td>
                                                <td><strong><?php echo htmlspecialchars($row['title']); ?></strong></td>
                                                <td>Rp <?php echo number_format((float) $row['budget'], 0, ',', '.'); ?></td>
                                                <td><?php echo htmlspecialchars($row['deadline']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $badge_class; ?>">
                                                        <?php echo strtoupper(htmlspecialchars($status)); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="chat.php?project_id=<?php echo (int) $row['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-chat-dots"></i>Chat Tim</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted"><i class="bi bi-inbox d-block fs-1 mb-2"></i>Belum ada proyek yang diposting.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-3">
            <div class="col-md-12">
                <div class="card shadow-sm">
                    <div class="card-header cr-card-head">
                        <h5 class="mb-0"><i class="bi bi-inbox"></i>Proposal Masuk dari Tim Talent</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped align-middle cr-table" data-searchable>
                                <thead class="table-dark">
                                    <tr>
                                        <th>Judul Proyek</th>
                                        <th>Nama Tim</th>
                                        <th>Tawaran Harga (Bid)</th>
                                        <th>Pesan Proposal / Metodologi</th>
                                        <th>Status Proposal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (mysqli_num_rows($q_proposals) > 0): ?>
                                        <?php while ($p = mysqli_fetch_assoc($q_proposals)): ?>
                                            <?php $p_status = isset($p['status']) ? $p['status'] : 'pending'; ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($p['project_title']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($p['team_name']); ?></td>
                                                <td>Rp <?php echo number_format((float) $p['bid_amount'], 0, ',', '.'); ?></td>
                                                <td><?php echo nl2br(htmlspecialchars($p['proposal_text'])); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo ($p_status == 'accepted') ? 'success' : (($p_status == 'rejected') ? 'danger' : 'warning'); ?>">
                                                        <?php echo strtoupper(htmlspecialchars($p_status)); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($p_status == 'pending'): ?>
                                                        <a href="dashboard-client.php?action=accept_proposal&proposal_id=<?php echo (int) $p['id']; ?>" 
                                                           class="btn btn-sm btn-success" 
                                                           onclick="return confirm('Yakin ingin menerima proposal ini dan mengunci dana di escrow?')">
                                                           <i class="bi bi-check2-circle me-1"></i>Terima Proposal
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted small">Selesai / Ditinjau</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted"><i class="bi bi-inbox d-block fs-1 mb-2"></i>Belum ada proposal yang masuk dari tim talent.</td>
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

    <?php include 'chat-widget.php'; ?>
</body>
</html>
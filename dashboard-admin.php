<?php
session_start();
include 'koneksi.php';

// Validasi: Pastikan user sudah login dan rolenya adalah 'admin'
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo "<script>alert('Akses ditolak! Silakan login sebagai Admin.'); window.location='login.php';</script>";
    exit;
}

$admin_name = $_SESSION['name'];

// Proses jika Admin mengklik tombol "Cairkan Dana (Release Funds)"
if (isset($_GET['action']) && $_GET['action'] == 'release_funds' && isset($_GET['trx_id'])) {
    $trx_id = mysqli_real_escape_string($koneksi, $_GET['trx_id']);

    // Ambil data transaksi berdasarkan ID
    $q_trx = mysqli_query($koneksi, "SELECT * FROM transactions WHERE id = '$trx_id'");
    $trx_data = mysqli_fetch_assoc($q_trx);

    if ($trx_data) {
        $project_id = $trx_data['project_id'];

        // 1. Ubah status transaksi menjadi 'released' (Dana diteruskan ke tim)
        mysqli_query($koneksi, "UPDATE transactions SET status = 'released' WHERE id = '$trx_id'");

        // 2. Ubah status proyek menjadi 'completed' (Proyek selesai)
        mysqli_query($koneksi, "UPDATE projects SET status = 'completed' WHERE id = '$project_id'");

        echo "<script>alert('Dana berhasil dicairkan ke tim, dan komisi platform (platform fee) berhasil diamankan!'); window.location='dashboard-admin.php';</script>";
    }
}

// Ambil semua data transaksi, gabungkan dengan data proyek, perusahaan (client), dan tim talent
$q_transactions = mysqli_query($koneksi, "
    SELECT transactions.*, projects.title as project_title, clients.name as client_name, teams.team_name 
    FROM transactions 
    JOIN projects ON transactions.project_id = projects.id 
    JOIN users as clients ON projects.client_id = clients.id 
    JOIN proposals ON proposals.project_id = projects.id AND proposals.status = 'accepted'
    JOIN teams ON proposals.team_id = teams.id
    ORDER BY transactions.id DESC
");

// Hitung total pendapatan platform fee yang sudah dicairkan / masuk
$q_revenue = mysqli_query($koneksi, "SELECT SUM(platform_fee) as total_revenue FROM transactions WHERE status = 'released'");
$revenue_data = mysqli_fetch_assoc($q_revenue);
$total_revenue = $revenue_data['total_revenue'] ?? 0;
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
$st_trx      = cr_count($koneksi, "SELECT COUNT(*) FROM transactions");
$st_holding  = cr_count($koneksi, "SELECT COUNT(*) FROM transactions WHERE status = 'holding'");
$st_released = cr_count($koneksi, "SELECT COUNT(*) FROM transactions WHERE status = 'released'");
$st_hold_amt = cr_count($koneksi, "SELECT COALESCE(SUM(gross_amount),0) FROM transactions WHERE status = 'holding'");
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - CollabRiset</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/base.css" rel="stylesheet">
    <link href="assets/css/layout.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
    <script src="assets/js/theme.js"></script>
</head>
<body class="bg-light">

    <!-- Navbar Admin -->
    <nav class="navbar navbar-expand-lg cr-navbar">
    <div class="container">
        <a class="navbar-brand" href="index.php"><img src="assets/img/logo.svg" alt="">CollabRiset</a>
        <div class="d-flex align-items-center gap-2">
            <span class="cr-role-chip d-none d-md-inline">Admin</span>
            <span class="navbar-text me-2 d-none d-md-inline">
                Halo, <strong><?php echo htmlspecialchars($client_name ?? $user_name ?? $admin_name); ?></strong>
            </span>
            <button type="button" class="cr-theme-toggle" data-theme-toggle aria-label="Ganti mode terang/gelap" title="Ganti mode terang/gelap"><i class="bi bi-sun-fill icon-sun"></i><i class="bi bi-moon-stars-fill icon-moon"></i></button>
                <a href="index.php" class="btn btn-nav-outline btn-sm"><i class="bi bi-house-door me-1"></i>Ke Beranda</a>
            <a href="logout.php" class="btn btn-nav-solid btn-sm"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
        </div>
    </div>
    </nav>
    <div class="container cr-dash">
        
        <!-- Kartu Ringkasan Pendapatan Platform -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="cr-welcome d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <h4 class="mb-1"><i class="bi bi-shield-check me-2"></i>Panel Kontrol Transaksi &amp; Escrow</h4>
                        <p class="text-muted mb-0">Pantau dana escrow, cairkan pembayaran ke tim, dan lihat komisi platform dari setiap proyek riset.</p>
                    </div>
                    <div class="cr-stat-box">
                        <span class="text-muted small d-block">Total Pendapatan Komisi (Fee)</span>
                        <h4>Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kartu Statistik -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="cr-stat-card">
                    <span class="cr-stat-icon "><i class="bi bi-receipt"></i></span>
                    <div><div class="cr-stat-label">Total Transaksi</div><div class="cr-stat-value"><?php echo $st_trx; ?></div></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="cr-stat-card">
                    <span class="cr-stat-icon warn"><i class="bi bi-hourglass-split"></i></span>
                    <div><div class="cr-stat-label">Dana Ditahan (Holding)</div><div class="cr-stat-value"><?php echo $st_holding; ?></div></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="cr-stat-card">
                    <span class="cr-stat-icon "><i class="bi bi-check2-circle"></i></span>
                    <div><div class="cr-stat-label">Sudah Dicairkan</div><div class="cr-stat-value"><?php echo $st_released; ?></div></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="cr-stat-card">
                    <span class="cr-stat-icon info"><i class="bi bi-safe"></i></span>
                    <div><div class="cr-stat-label">Nilai Dana Ditahan</div><div class="cr-stat-value sm">Rp <?php echo number_format($st_hold_amt, 0, ',', '.'); ?></div></div>
                </div>
            </div>
        </div>

        <!-- Tabel Daftar Transaksi Escrow -->
        <div class="row">
            <div class="col-md-12">
                <div class="card shadow-sm">
                    <div class="card-header cr-card-head">
                        <h5 class="mb-0"><i class="bi bi-shield-check"></i>Daftar Transaksi Escrow (Rekening Bersama)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped align-middle cr-table" data-searchable>
                                <thead class="table-dark">
                                    <tr>
                                        <th>No</th>
                                        <th>Proyek</th>
                                        <th>Perusahaan (Client)</th>
                                        <th>Tim Pengembang (Talent)</th>
                                        <th>Total Dana (Gross)</th>
                                        <th>Komisi Platform (10%)</th>
                                        <th>Hak Tim (Net)</th>
                                        <th>Status Escrow</th>
                                        <th>Aksi Admin</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (mysqli_num_rows($q_transactions) > 0): ?>
                                        <?php $no = 1; while ($t = mysqli_fetch_assoc($q_transactions)): ?>
                                            <tr>
                                                <td><?php echo $no++; ?></td>
                                                <td><strong><?php echo htmlspecialchars($t['project_title']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($t['client_name']); ?></td>
                                                <td><?php echo htmlspecialchars($t['team_name']); ?></td>
                                                <td>Rp <?php echo number_format($t['gross_amount'], 0, ',', '.'); ?></td>
                                                <td class="money-primary">Rp <?php echo number_format($t['platform_fee'], 0, ',', '.'); ?></td>
                                                <td class="money-success">Rp <?php echo number_format($t['net_amount'], 0, ',', '.'); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo ($t['status'] == 'released') ? 'success' : 'warning'; ?>">
                                                        <?php echo strtoupper($t['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($t['status'] == 'holding'): ?>
                                                        <a href="dashboard-admin.php?action=release_funds&trx_id=<?php echo $t['id']; ?>" 
                                                           class="btn btn-sm btn-primary"
                                                           onclick="return confirm('Cairkan dana ke tim dan potong komisi platform secara resmi?')">
                                                           <i class="bi bi-cash-coin me-1"></i>Cairkan Dana
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted small">Dana Dicairkan</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="9" class="text-center text-muted"><i class="bi bi-inbox d-block fs-1 mb-2"></i>Belum ada transaksi escrow yang tercatat.</td>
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

</body>
</html>
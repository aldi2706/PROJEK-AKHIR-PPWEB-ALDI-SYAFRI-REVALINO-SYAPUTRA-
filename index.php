<?php
session_start();
include 'koneksi.php';

// Ambil maksimal 6 proyek terbaru yang statusnya masih 'open' untuk dipamerkan di halaman depan
$q_projects = mysqli_query($koneksi, "
    SELECT projects.*, users.name as client_name 
    FROM projects 
    JOIN users ON projects.client_id = users.id 
    WHERE projects.status = 'open' 
    ORDER BY projects.id DESC LIMIT 6
");

// Hitung statistik singkat untuk daya tarik halaman depan
$total_proyek = mysqli_num_rows(mysqli_query($koneksi, "SELECT id FROM projects"));
$total_tim    = mysqli_num_rows(mysqli_query($koneksi, "SELECT id FROM teams"));
$total_selesai = mysqli_num_rows(mysqli_query($koneksi, "SELECT id FROM projects WHERE status = 'completed'"));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CollabRiset - Platform Kolaborasi Riset & Pembentukan Tim</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/base.css" rel="stylesheet">
    <link href="assets/css/layout.css" rel="stylesheet">
    <link href="assets/css/home.css" rel="stylesheet">
</head>
<body class="bg-light">

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg sticky-top cr-navbar">
        <div class="container">
            <a class="navbar-brand" href="index.php"><img src="assets/img/logo.svg" alt="">CollabRiset</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link active" href="index.php">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link" href="#proyek-terbaru">Proyek Terbuka</a></li>
                    <li class="nav-item"><a class="nav-link" href="#cara-kerja">Cara Kerja</a></li>
                </ul>
                <div class="d-flex gap-2">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php
                        $dash_link = "dashboard-" . $_SESSION['role'] . ".php";
                        ?>
                        <a href="<?php echo $dash_link; ?>" class="btn btn-nav-solid btn-sm">Ke Dashboard Saya</a>
                        <a href="logout.php" class="btn btn-nav-outline btn-sm">Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-nav-outline btn-sm">Masuk</a>
                        <a href="register.php" class="btn btn-nav-solid btn-sm">Daftar Sekarang</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <header class="cr-hero">
        <div class="container">
            <h1>Wujudkan Ide Riset & Inovasi Teknologi Bersama Tim Terbaik</h1>
            <p>
                Platform marketplace B2B yang menghubungkan perusahaan dengan tim peneliti dan pengembang web berbakat. Dilengkapi sistem pembayaran <em>Escrow</em> (Rekening Bersama) yang aman dan transparan.
            </p>
            <div class="d-flex justify-content-center gap-3">
                <a href="register.php" class="btn btn-primary btn-lg">Mulai Kolaborasi</a>
                <a href="#proyek-terbaru" class="btn btn-hero-outline btn-lg">Lihat Proyek</a>
            </div>
        </div>
    </header>

    <!-- Statistik Singkat -->
    <section class="cr-stats">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-4 mb-2 mb-md-0">
                    <h3 class="mb-0"><?php echo $total_proyek; ?>+</h3>
                    <small class="text-muted">Total Proyek Diposting</small>
                </div>
                <div class="col-md-4 mb-2 mb-md-0">
                    <h3 class="mb-0"><?php echo $total_tim; ?>+</h3>
                    <small class="text-muted">Tim Riset & Developer Terdaftar</small>
                </div>
                <div class="col-md-4">
                    <h3 class="stat-success mb-0"><?php echo $total_selesai; ?>+</h3>
                    <small class="text-muted">Proyek Selesai & Dana Cair</small>
                </div>
            </div>
        </div>
    </section>

    <!-- Daftar Proyek Terbaru (Publik) -->
    <section id="proyek-terbaru" class="cr-section">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="cr-section-title mb-1">Proyek Riset & Pengembangan Terbaru</h3>
                    <p class="cr-section-sub mb-0">Daftar kebutuhan industri yang sedang membuka penawaran (bidding).</p>
                </div>
                <a href="login.php" class="btn btn-outline-primary btn-sm">Login untuk Melamar &rarr;</a>
            </div>

            <div class="row g-4">
                <?php if (mysqli_num_rows($q_projects) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($q_projects)): ?>
                        <div class="col-md-4">
                            <div class="card h-100 shadow-sm border-0 card-project">
                                <div class="card-body d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="badge bg-info text-dark">OPEN BIDDING</span>
                                        <small class="text-muted">Deadline: <?php echo $row['deadline']; ?></small>
                                    </div>
                                    <h5 class="card-title fw-bold"><?php echo htmlspecialchars($row['title']); ?></h5>
                                    <p class="text-muted small mb-2">Oleh: <strong><?php echo htmlspecialchars($row['client_name']); ?></strong></p>
                                    <p class="card-text text-secondary small flex-grow-1">
                                        <?php echo substr(htmlspecialchars($row['description']), 0, 110); ?>...
                                    </p>
                                    <hr>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <small class="text-muted d-block">Anggaran Proyek</small>
                                            <span class="budget">Rp <?php echo number_format($row['budget'], 0, ',', '.'); ?></span>
                                        </div>
                                        <a href="login.php" class="btn btn-primary btn-sm">Ajukan Proposal</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-secondary text-center">
                            Belum ada proyek terbuka saat ini. Silakan login sebagai Perusahaan untuk memposting proyek pertama!
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Cara Kerja Sistem -->
    <section id="cara-kerja" class="cr-section cr-steps">
        <div class="container">
            <h3 class="text-center cr-section-title mb-5">Alur Kerja Platform CollabRiset</h3>
            <div class="row g-4 text-center">
                <div class="col-md-3">
                    <div class="cr-step">
                        <div class="cr-step-icon">1</div>
                        <div class="small fw-bold text-uppercase mb-2" style="color:var(--cr-muted)">Posting Proyek</div>
                        <h6>Perusahaan Membuat Kebutuhan</h6>
                        <p class="text-muted small mb-0">Client mengunggah spesifikasi proyek riset beserta anggaran yang disediakan.</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="cr-step">
                        <div class="cr-step-icon">2</div>
                        <div class="small fw-bold text-uppercase mb-2" style="color:var(--cr-muted)">Bidding Proposal</div>
                        <h6>Tim Mengajukan Penawaran</h6>
                        <p class="text-muted small mb-0">Talent membentuk tim dan mengirimkan metodologi kerja serta penawaran harga.</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="cr-step">
                        <div class="cr-step-icon">3</div>
                        <div class="small fw-bold text-uppercase mb-2" style="color:var(--cr-muted)">Escrow Holding</div>
                        <h6>Dana Diamankan Sistem</h6>
                        <p class="text-muted small mb-0">Saat proposal diterima, dana ditahan sementara oleh platform sebagai pihak ketiga.</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="cr-step">
                        <div class="cr-step-icon">4</div>
                        <div class="small fw-bold text-uppercase mb-2" style="color:var(--cr-muted)">Release Funds</div>
                        <h6>Pencairan Dana ke Tim</h6>
                        <p class="text-muted small mb-0">Setelah proyek selesai, Admin mencairkan hak bersih ke tim (dipotong fee platform 10%).</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="cr-footer">
        <div class="container">
            <small>&copy; 2026 CollabRiset Platform. Proyek Sistem Informasi Kolaborasi Riset & Marketplace.</small>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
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
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CollabRiset - Platform Kolaborasi Riset & Pembentukan Tim</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/base.css" rel="stylesheet">
    <link href="assets/css/layout.css" rel="stylesheet">
    <link href="assets/css/home.css" rel="stylesheet">
    <script src="assets/js/theme.js"></script>
</head>
<body class="bg-light">

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg sticky-top cr-navbar">
        <div class="container">
            <a class="navbar-brand" href="index.php"><img src="assets/img/logo.svg" alt="">CollabRiset</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link active" href="index.php"><i class="bi bi-house-door"></i>Beranda</a></li>
                    <li class="nav-item"><a class="nav-link" href="#proyek-terbaru"><i class="bi bi-folder2-open"></i>Proyek Terbuka</a></li>
                    <li class="nav-item"><a class="nav-link" href="#keunggulan"><i class="bi bi-stars"></i>Keunggulan</a></li>
                    <li class="nav-item"><a class="nav-link" href="#cara-kerja"><i class="bi bi-diagram-3"></i>Cara Kerja</a></li>
                    <li class="nav-item"><a class="nav-link" href="#faq"><i class="bi bi-question-circle"></i>FAQ</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="cr-theme-toggle" data-theme-toggle aria-label="Ganti mode terang/gelap" title="Ganti mode terang/gelap"><i class="bi bi-sun-fill icon-sun"></i><i class="bi bi-moon-stars-fill icon-moon"></i></button>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php
                        $dash_link = "dashboard-" . $_SESSION['role'] . ".php";
                        ?>
                        <a href="<?php echo $dash_link; ?>" class="btn btn-nav-solid btn-sm"><i class="bi bi-speedometer2"></i>Ke Dashboard Saya</a>
                        <a href="logout.php" class="btn btn-nav-outline btn-sm"><i class="bi bi-box-arrow-right"></i>Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-nav-outline btn-sm"><i class="bi bi-box-arrow-in-right"></i>Masuk</a>
                        <a href="register.php" class="btn btn-nav-solid btn-sm"><i class="bi bi-person-plus"></i>Daftar Sekarang</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero -->
    <header class="cr-hero">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div class="cr-hero-tag"><i class="bi bi-lightning-charge-fill"></i>Modern &middot; Profesional &middot; Dinamis</div>
                    <h1>Wujudkan Ide Riset &amp; Inovasi Digital <span class="accent">Bersama Tim Terbaik</span></h1>
                    <p class="lead-text">CollabRiset mempertemukan perusahaan dengan tim peneliti dan pengembang web berbakat. Dana proyek diamankan lewat sistem <em>Escrow</em> (rekening bersama), sehingga kedua pihak bisa bekerja dengan tenang.</p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="register.php" class="btn btn-primary btn-lg"><i class="bi bi-rocket-takeoff me-2"></i>Mulai Kolaborasi</a>
                        <a href="#proyek-terbaru" class="btn btn-hero-outline btn-lg"><i class="bi bi-search me-2"></i>Jelajahi Proyek</a>
                    </div>
                    <div class="cr-hero-points">
                        <span><i class="bi bi-shield-check"></i>Dana aman di Escrow</span>
                        <span><i class="bi bi-people"></i>Bentuk tim sendiri</span>
                        <span><i class="bi bi-chat-dots"></i>Chat langsung</span>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="cr-hero-visual">
                        <div class="cr-photo">
                            <img src="https://images.unsplash.com/photo-1758873268745-dd2cf0d677b5?auto=format&fit=crop&w=1200&q=75" alt="Tim muda berdiskusi bersama di depan laptop" loading="eager" onerror="this.style.display='none'">
                        </div>
                        <div class="cr-float-chip chip-a"><span class="ic"><i class="bi bi-shield-lock-fill"></i></span><div><strong>Escrow Aman</strong>Dana ditahan hingga proyek selesai</div></div>
                        <div class="cr-float-chip chip-b d-none d-md-flex"><span class="ic"><i class="bi bi-people-fill"></i></span><div><strong>Kolaborasi Tim</strong>Client &amp; talent terhubung</div></div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Statistik Singkat -->
    <section class="cr-stats">
        <div class="container">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="cr-stat">
                        <span class="ic"><i class="bi bi-folder2-open"></i></span>
                        <div><h3><?php echo $total_proyek; ?>+</h3><small>Total Proyek Diposting</small></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="cr-stat">
                        <span class="ic"><i class="bi bi-people"></i></span>
                        <div><h3><?php echo $total_tim; ?>+</h3><small>Tim Riset &amp; Developer Terdaftar</small></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="cr-stat">
                        <span class="ic"><i class="bi bi-patch-check"></i></span>
                        <div><h3><?php echo $total_selesai; ?>+</h3><small>Proyek Selesai &amp; Dana Cair</small></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Daftar Proyek Terbaru (Publik) -->
    <section id="proyek-terbaru" class="cr-section">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                <div>
                    <span class="cr-eyebrow">Peluang Terbuka</span>
                    <h3 class="cr-section-title mb-1">Proyek Riset &amp; Pengembangan Terbaru</h3>
                    <p class="cr-section-sub mb-0">Kebutuhan industri yang sedang membuka penawaran (bidding). Temukan yang cocok dengan keahlian tim Anda.</p>
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <div class="cr-search">
                        <i class="bi bi-search"></i>
                        <input type="search" class="form-control" placeholder="Cari judul atau perusahaan..." aria-label="Cari proyek" data-filter-cards="#projectGrid">
                    </div>
                    <a href="login.php" class="btn btn-outline-primary btn-sm">Login untuk Melamar <i class="bi bi-arrow-right ms-1"></i></a>
                </div>
            </div>

            <div class="row g-4" id="projectGrid">
                <?php if (mysqli_num_rows($q_projects) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($q_projects)): ?>
                        <div class="col-md-4" data-card>
                            <div class="card h-100 shadow-sm border-0 card-project">
                                <div class="card-body d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="badge bg-info text-dark"><i class="bi bi-broadcast me-1"></i>OPEN BIDDING</span>
                                        <small class="text-muted" data-deadline="<?php echo $row['deadline']; ?>">Deadline: <?php echo $row['deadline']; ?></small>
                                    </div>
                                    <h5 class="card-title fw-bold"><?php echo htmlspecialchars($row['title']); ?></h5>
                                    <p class="by mb-2"><i class="bi bi-building me-1"></i>Oleh: <strong><?php echo htmlspecialchars($row['client_name']); ?></strong></p>
                                    <p class="card-text text-secondary small flex-grow-1">
                                        <?php echo substr(htmlspecialchars($row['description']), 0, 110); ?>...
                                    </p>
                                    <hr>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <small class="text-muted d-block">Anggaran Proyek</small>
                                            <span class="budget">Rp <?php echo number_format($row['budget'], 0, ',', '.'); ?></span>
                                        </div>
                                        <a href="login.php" class="btn btn-primary btn-sm"><i class="bi bi-send me-1"></i>Ajukan Proposal</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-secondary text-center">
                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                            Belum ada proyek terbuka saat ini. Silakan login sebagai Perusahaan untuk memposting proyek pertama!
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="alert alert-secondary text-center mt-4 d-none" data-filter-empty>
                <i class="bi bi-search me-1"></i>Tidak ada proyek yang cocok dengan pencarian Anda.
            </div>
        </div>
    </section>

    <!-- Keunggulan -->
    <section id="keunggulan" class="cr-section pt-0">
        <div class="container">
            <div class="text-center mb-5">
                <span class="cr-eyebrow">Kenapa CollabRiset</span>
                <h3 class="cr-section-title">Semua yang Dibutuhkan untuk Berkolaborasi dengan Aman</h3>
                <p class="cr-section-sub mx-auto" style="max-width:620px;">Dari mencari tim, menyepakati harga, hingga pencairan dana, semuanya ada dalam satu platform.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-6 col-lg-4"><div class="cr-feature"><span class="cr-feature-icon"><i class="bi bi-shield-lock"></i></span><h5>Pembayaran Escrow Aman</h5><p>Dana ditahan platform sebagai pihak ketiga dan baru dicairkan ke tim setelah proyek selesai.</p></div></div>
                <div class="col-md-6 col-lg-4"><div class="cr-feature"><span class="cr-feature-icon"><i class="bi bi-clipboard-check"></i></span><h5>Bidding yang Transparan</h5><p>Tim mengirim proposal beserta metodologi dan penawaran harga. Client memilih yang paling sesuai.</p></div></div>
                <div class="col-md-6 col-lg-4"><div class="cr-feature"><span class="cr-feature-icon"><i class="bi bi-people"></i></span><h5>Bentuk Tim Sendiri</h5><p>Talent dapat membangun tim, menuliskan keahliannya, lalu melamar ke banyak proyek sekaligus.</p></div></div>
                <div class="col-md-6 col-lg-4"><div class="cr-feature"><span class="cr-feature-icon"><i class="bi bi-chat-dots"></i></span><h5>Chat Langsung</h5><p>Diskusikan kebutuhan proyek langsung dengan client atau tim, lengkap dengan kirim foto.</p></div></div>
                <div class="col-md-6 col-lg-4"><div class="cr-feature"><span class="cr-feature-icon"><i class="bi bi-speedometer2"></i></span><h5>Dasbor Sesuai Peran</h5><p>Admin, client, dan talent masing-masing punya dasbor sendiri agar semua tetap rapi dan terpantau.</p></div></div>
                <div class="col-md-6 col-lg-4"><div class="cr-feature"><span class="cr-feature-icon"><i class="bi bi-receipt"></i></span><h5>Biaya yang Jelas</h5><p>Komisi platform 10% dari nilai proyek. Rinciannya tampil jelas di setiap transaksi.</p></div></div>
            </div>
        </div>
    </section>

    <!-- Cara Kerja Sistem -->
    <section id="cara-kerja" class="cr-section cr-steps">
        <div class="container">
            <div class="text-center mb-5">
                <span class="cr-eyebrow">Alur Kerja</span>
                <h3 class="cr-section-title">Empat Langkah Mudah Bersama CollabRiset</h3>
            </div>
            <div class="row g-4 text-center">
                <div class="col-md-6 col-lg-3">
                    <div class="cr-step">
                        <span class="cr-step-num">1</span>
                        <div class="cr-step-icon"><i class="bi bi-pencil-square"></i></div>
                        <div class="kicker">Posting Proyek</div>
                        <h6>Perusahaan Membuat Kebutuhan</h6>
                        <p class="text-muted small mb-0">Client mengunggah spesifikasi proyek riset beserta anggaran yang disediakan.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="cr-step">
                        <span class="cr-step-num">2</span>
                        <div class="cr-step-icon"><i class="bi bi-send-check"></i></div>
                        <div class="kicker">Bidding Proposal</div>
                        <h6>Tim Mengajukan Penawaran</h6>
                        <p class="text-muted small mb-0">Talent membentuk tim dan mengirimkan metodologi kerja serta penawaran harga.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="cr-step">
                        <span class="cr-step-num">3</span>
                        <div class="cr-step-icon"><i class="bi bi-safe"></i></div>
                        <div class="kicker">Escrow Holding</div>
                        <h6>Dana Diamankan Sistem</h6>
                        <p class="text-muted small mb-0">Saat proposal diterima, dana ditahan sementara oleh platform sebagai pihak ketiga.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="cr-step">
                        <span class="cr-step-num">4</span>
                        <div class="cr-step-icon"><i class="bi bi-cash-coin"></i></div>
                        <div class="kicker">Release Funds</div>
                        <h6>Pencairan Dana ke Tim</h6>
                        <p class="text-muted small mb-0">Setelah proyek selesai, Admin mencairkan hak bersih ke tim (dipotong fee platform 10%).</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Untuk Siapa -->
    <section class="cr-section">
        <div class="container">
            <div class="text-center mb-5">
                <span class="cr-eyebrow">Bergabung Sebagai</span>
                <h3 class="cr-section-title">Pilih Peran yang Sesuai dengan Anda</h3>
            </div>
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="card cr-audience shadow-sm">
                        <div class="cr-photo"><img src="https://images.unsplash.com/photo-1774901128215-3549cc686921?auto=format&fit=crop&w=900&q=75" alt="Layar komputer berisi kode program" loading="lazy" onerror="this.style.display='none'"></div>
                        <div class="body">
                            <h4><i class="bi bi-building me-2 text-primary"></i>Untuk Perusahaan</h4>
                            <ul class="cr-checklist">
                                <li><i class="bi bi-check-circle-fill"></i>Posting proyek riset atau pembuatan website dengan anggaran yang jelas</li>
                                <li><i class="bi bi-check-circle-fill"></i>Terima banyak proposal dan bandingkan penawarannya</li>
                                <li><i class="bi bi-check-circle-fill"></i>Dana aman di Escrow sampai pekerjaan selesai</li>
                            </ul>
                            <a href="register.php" class="btn btn-primary align-self-start"><i class="bi bi-plus-circle me-1"></i>Daftar sebagai Perusahaan</a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card cr-audience shadow-sm">
                        <div class="cr-photo"><img src="https://images.unsplash.com/photo-1766297246931-7b861269dab0?auto=format&fit=crop&w=900&q=75" alt="Peneliti bekerja menggunakan mikroskop di laboratorium" loading="lazy" onerror="this.style.display='none'"></div>
                        <div class="body">
                            <h4><i class="bi bi-mortarboard me-2 text-primary"></i>Untuk Tim Riset &amp; Developer</h4>
                            <ul class="cr-checklist">
                                <li><i class="bi bi-check-circle-fill"></i>Bentuk tim dan tampilkan keahlian Anda</li>
                                <li><i class="bi bi-check-circle-fill"></i>Temukan proyek terbuka dan kirim proposal dengan harga Anda sendiri</li>
                                <li><i class="bi bi-check-circle-fill"></i>Terima pembayaran setelah proyek selesai, tanpa khawatir soal ingkar bayar</li>
                            </ul>
                            <a href="register.php" class="btn btn-outline-primary align-self-start"><i class="bi bi-person-plus me-1"></i>Daftar sebagai Talent</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section id="faq" class="cr-section cr-steps">
        <div class="container" style="max-width:820px;">
            <div class="text-center mb-4">
                <span class="cr-eyebrow">Pertanyaan Umum</span>
                <h3 class="cr-section-title">Masih Ragu? Cek Jawabannya di Sini</h3>
            </div>
            <div class="accordion" id="faqAcc">
                <div class="accordion-item">
                    <h2 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#f1">Apa itu sistem Escrow?</button></h2>
                    <div id="f1" class="accordion-collapse collapse show" data-bs-parent="#faqAcc"><div class="accordion-body">Escrow adalah rekening bersama. Setelah client menerima proposal, dana ditahan oleh platform. Dana baru dicairkan ke tim ketika proyek dinyatakan selesai, sehingga kedua pihak sama-sama terlindungi.</div></div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#f2">Berapa biaya yang dikenakan platform?</button></h2>
                    <div id="f2" class="accordion-collapse collapse" data-bs-parent="#faqAcc"><div class="accordion-body">Platform mengambil komisi 10% dari nilai proposal yang diterima. Sisa 90% menjadi hak bersih tim. Angkanya terlihat jelas di setiap transaksi.</div></div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#f3">Bagaimana cara melamar ke sebuah proyek?</button></h2>
                    <div id="f3" class="accordion-collapse collapse" data-bs-parent="#faqAcc"><div class="accordion-body">Daftar sebagai Talent, buat tim Anda di dasbor, lalu pilih proyek terbuka dan kirim proposal berisi metodologi kerja dan penawaran harga.</div></div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#f4">Apakah saya bisa berdiskusi dulu sebelum menerima proposal?</button></h2>
                    <div id="f4" class="accordion-collapse collapse" data-bs-parent="#faqAcc"><div class="accordion-body">Bisa. Client dan talent dapat mengobrol langsung lewat fitur chat pada setiap proyek, termasuk mengirim foto pendukung.</div></div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#f5">Siapa yang mencairkan dana ke tim?</button></h2>
                    <div id="f5" class="accordion-collapse collapse" data-bs-parent="#faqAcc"><div class="accordion-body">Admin platform. Setelah proyek selesai, admin menekan tombol pencairan sehingga status proyek menjadi selesai dan dana diteruskan ke tim.</div></div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="cr-section">
        <div class="container">
            <div class="cr-cta">
                <img src="https://images.unsplash.com/photo-1781246212288-7fa538344718?auto=format&fit=crop&w=1600&q=75" alt="Enam rekan kerja berdiskusi di meja rapat dengan laptop" loading="lazy" onerror="this.style.display='none'">
                <div class="inner">
                    <span class="cr-eyebrow" style="color:#3fd68a;">Siap Memulai?</span>
                    <h2 class="mb-3">Bangun Proyek Impian Anda Bersama Tim yang Tepat</h2>
                    <p class="mb-4">Posting proyek pertama Anda atau bentuk tim dan mulai melamar hari ini.</p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="register.php" class="btn btn-primary btn-lg"><i class="bi bi-rocket-takeoff me-2"></i>Daftar Sekarang</a>
                        <a href="login.php" class="btn btn-light-outline btn-lg"><i class="bi bi-box-arrow-in-right me-2"></i>Saya Sudah Punya Akun</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="cr-footer">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-5">
                    <span class="brand"><img src="assets/img/logo.svg" alt="">CollabRiset</span>
                    <p class="mb-0" style="max-width:380px;">Platform marketplace kolaborasi riset dan pengembangan web yang menghubungkan perusahaan dengan tim terbaik, dilengkapi pembayaran Escrow.</p>
                </div>
                <div class="col-6 col-lg-3">
                    <h6>Platform</h6>
                    <a href="#proyek-terbaru">Proyek Terbuka</a>
                    <a href="#keunggulan">Keunggulan</a>
                    <a href="#cara-kerja">Cara Kerja</a>
                    <a href="#faq">FAQ</a>
                </div>
                <div class="col-6 col-lg-4">
                    <h6>Akun</h6>
                    <a href="login.php">Masuk</a>
                    <a href="register.php">Daftar Sekarang</a>
                </div>
            </div>
            <div class="copy">
                <div>&copy; 2026 CollabRiset Platform. Proyek Sistem Informasi Kolaborasi Riset &amp; Marketplace.</div>
                <div class="cr-credit mt-1">Foto oleh
                    <a href="https://unsplash.com/@silverkblack" target="_blank" rel="noopener">Vitaly Gariev</a>,
                    <a href="https://unsplash.com/@ngital" target="_blank" rel="noopener">Ngital</a>,
                    <a href="https://unsplash.com/@hdbernd" target="_blank" rel="noopener">Bernd Dittrich</a> &amp;
                    <a href="https://unsplash.com/@thefourthwxll" target="_blank" rel="noopener">Chidera Faustina Okeke</a> di
                    <a href="https://unsplash.com" target="_blank" rel="noopener">Unsplash</a>.</div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
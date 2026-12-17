<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - CollabRiset</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/base.css" rel="stylesheet">
    <link href="assets/css/layout.css" rel="stylesheet">
    <link href="assets/css/auth.css" rel="stylesheet">
    <script src="assets/js/theme.js"></script>
</head>
<body class="cr-auth-body">
    <button type="button" class="cr-theme-toggle cr-theme-toggle-float" data-theme-toggle aria-label="Ganti mode terang/gelap" title="Ganti mode terang/gelap"><i class="bi bi-sun-fill icon-sun"></i><i class="bi bi-moon-stars-fill icon-moon"></i></button>

    <div class="cr-auth-shell">
        <div class="container">
        <div class="cr-auth-grid">
            <aside class="cr-auth-aside">
                <img src="https://images.unsplash.com/photo-1779896411954-9129882c996d?auto=format&fit=crop&w=1000&q=75" alt="Dua rekan kerja berkolaborasi di depan laptop" onerror="this.style.display='none'">
                <div>
                    <h2>Mulai kolaborasi, dari ide hingga hasil nyata.</h2>
                    <ul><li><i class="bi bi-clipboard-check"></i>Posting atau lamar proyek dengan mudah</li><li><i class="bi bi-safe"></i>Pembayaran terlindungi sistem Escrow</li><li><i class="bi bi-speedometer2"></i>Dasbor khusus sesuai peran Anda</li></ul>
                </div>
            </aside>
            <main class="cr-auth-main">
                <a href="index.php" class="cr-auth-brand"><img src="assets/img/logo.svg" alt="">CollabRiset</a>
                <h3 class="cr-auth-title">Buat Akun Baru</h3>
                <p class="cr-auth-sub">Daftar sebagai perusahaan atau tim riset, lalu mulai berkolaborasi.</p>

                <!-- Form mengarah ke file proses-register.php -->
                <form action="proses-register.php" method="POST">

                    <div class="mb-3">
                        <label class="form-label" for="name">Nama Lengkap / Nama Perusahaan</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" id="name" name="name" class="form-control" required placeholder="Contoh: PT Teknologi Maju atau Budi Santoso" autocomplete="name">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="email">Alamat Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" id="email" name="email" class="form-control" required placeholder="nama@email.com" autocomplete="email">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="password">Kata Sandi</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" id="password" name="password" class="form-control" required placeholder="Minimal 6 karakter" autocomplete="new-password">
                            <button type="button" class="btn btn-pw" data-toggle-password="#password" aria-label="Tampilkan kata sandi"><i class="bi bi-eye"></i></button>
                        </div>
                        <div class="cr-auth-hint">Gunakan kombinasi huruf dan angka agar lebih aman.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="role">Saya Mendaftar Sebagai</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-briefcase"></i></span>
                            <select id="role" name="role" class="form-select" required>
                                <option value="">-- Pilih peran Anda --</option>
                                <option value="client">Perusahaan / Client (punya proyek)</option>
                                <option value="talent">Tim Riset / Developer (mencari proyek)</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="phone">Nomor WhatsApp <span class="text-muted fw-normal">(opsional)</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-whatsapp"></i></span>
                            <input type="text" id="phone" name="phone" class="form-control" placeholder="08xxxxxxxxxx" autocomplete="tel">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-person-check me-2"></i>Daftar Sekarang</button>
                </form>

                <div class="cr-auth-links">
                    <div>Sudah punya akun? <a href="login.php">Masuk di sini</a></div>
                    <a href="index.php" class="d-inline-block mt-2"><i class="bi bi-arrow-left me-1"></i>Kembali ke Beranda</a>
                </div>
            </main>
        </div>
        </div>
    </div>

</body>
</html>
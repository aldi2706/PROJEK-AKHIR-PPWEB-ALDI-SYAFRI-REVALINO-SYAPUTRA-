<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Platform Kolaborasi Riset</title>
    <!-- Menggunakan Bootstrap 5 untuk Desain Cepat & Rapi -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/base.css" rel="stylesheet">
    <link href="assets/css/layout.css" rel="stylesheet">
    <link href="assets/css/auth.css" rel="stylesheet">
</head>
<body class="cr-auth-body">

    <div class="container cr-auth-wrap">
        <div class="row justify-content-center w-100 mx-0">
            <div class="col-md-6">
                <div class="card cr-auth-card">
                    <div class="card-body p-4">
                        <a href="index.php" class="cr-auth-brand"><img src="assets/img/logo.svg" alt="">CollabRiset</a>
                        <h3 class="cr-auth-title">Buat Akun Baru</h3>
                        <p class="cr-auth-sub">Bergabung sebagai Perusahaan (Client) atau Tim Riset (Talent).</p>
                        
                        <!-- Form mengarah ke file proses-register.php -->
                        <form action="proses-register.php" method="POST">
                            
                            <div class="mb-3">
                                <label class="form-label">Nama Lengkap / Nama Instansi</label>
                                <input type="text" name="name" class="form-control" required placeholder="Contoh: PT Teknologi Maju / Budi (Developer)">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Alamat Email</label>
                                <input type="email" name="email" class="form-control" required placeholder="email@domain.com">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" name="password" class="form-control" required placeholder="Minimal 6 karakter">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Daftar Sebagai (Peran Anda)</label>
                                <select name="role" class="form-select" required>
                                    <option value="">-- Pilih Peran --</option>
                                    <option value="client">Perusahaan / Client (Pemberi Proyek)</option>
                                    <option value="talent">Tim Riset / Developer (Pencari Proyek)</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Nomor Telepon / WhatsApp</label>
                                <input type="text" name="phone" class="form-control" placeholder="08xxxxxxxxxx">
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2">Daftar Sekarang</button>
                        </form>

                        <div class="cr-auth-links">
                            <small>Sudah punya akun? <a href="login.php">Login di sini</a></small>
                            <div class="text-center mt-2">
                                <a href="index.php" class="btn btn-link btn-sm text-decoration-none">&larr; Kembali ke Beranda</a>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
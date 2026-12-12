<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Platform Kolaborasi Riset</title>
    <!-- Menggunakan Bootstrap 5 untuk Desain Cepat & Rapi -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h3 class="text-center mb-4">Buat Akun CollabRiset</h3>
                        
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
                                <select name="role" class="form-control" required>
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

                        <div class="text-center mt-3">
                            <small>Sudah punya akun? <a href="login.php">Login di sini</a></small>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
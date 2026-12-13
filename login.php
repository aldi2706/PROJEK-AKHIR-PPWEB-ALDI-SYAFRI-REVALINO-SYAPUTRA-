<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CollabRiset</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/base.css" rel="stylesheet">
    <link href="assets/css/layout.css" rel="stylesheet">
    <link href="assets/css/auth.css" rel="stylesheet">
</head>
<body class="cr-auth-body">

    <div class="container cr-auth-wrap">
        <div class="row justify-content-center w-100 mx-0">
            <div class="col-md-5">
                <div class="card cr-auth-card">
                    <div class="card-body p-4">
                        <a href="index.php" class="cr-auth-brand"><img src="assets/img/logo.svg" alt="">CollabRiset</a>
                        <h3 class="cr-auth-title">Masuk ke Akun Anda</h3>
                        <p class="cr-auth-sub">Lanjutkan ke dasbor Admin, Client, atau Talent.</p>
                        
                        <form action="proses-login.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label">Alamat Email</label>
                                <input type="email" name="email" class="form-control" required placeholder="email@domain.com">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" name="password" class="form-control" required placeholder="Masukkan password">
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2">Masuk</button>
                        </form>

                        <div class="cr-auth-links">
                            <small>Belum punya akun? <a href="register.php">Daftar di sini</a></small>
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
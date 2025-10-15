<?php
require_once 'config.php';

// Jika pengguna sudah login, alihkan ke halaman yang sesuai
if (isset($_SESSION['loggedin'])) {
    if ($_SESSION['role'] === 'admin') {
        redirect('admin_pesanan.php');
    } else {
        redirect('index.php');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login / Register - Aki Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .login-container { max-width: 500px; margin: 5rem auto; }
        .card { border-radius: 1rem; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        
        /* CSS untuk transisi panel form yang lebih halus */
        .tab-content {
            position: relative;
            min-height: 290px; /* Beri ruang agar tidak 'melompat' saat transisi */
        }

        .tab-content .tab-pane {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            transition: opacity 0.3s linear; /* Efek cross-fade */
        }

        /* CSS untuk transisi highlight tab yang lebih halus */
        .nav-pills .nav-link {
            transition: background-color 0.3s ease-in-out, color 0.3s ease-in-out;
        }
    </style>
</head>
<body>
    <div class="container login-container">
        <div class="card p-4">
            <div class="text-center">
                <h5 class="text-center" style="font-size : 13px">username admin : admin@gmail.com</h5>
                <h5 class="text-center" style="font-size : 13px">password admin : admin123</h5>
                <h5 class="text-center" style="font-size : 13px">username user : user@gmail.com</h5>
                <h5 class="text-center" style="font-size : 13px">password user : user123</h5>
            </div>
            <div class="text-center">
                <img src="assets/logo.png" class="w-25">
            </div>
            <h2 class="text-center mb-4 fw-bold fst-italic text-primary"><span class="text-danger">Jaya</span> Accu</h2>
            
            <!-- Tampilkan pesan error/sukses -->
            <?php display_flash_message(); ?>

            <ul class="nav nav-pills nav-fill mb-3" id="pills-tab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="pills-login-tab" data-bs-toggle="pill" data-bs-target="#pills-login" type="button" role="tab">Login</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="pills-register-tab" data-bs-toggle="pill" data-bs-target="#pills-register" type="button" role="tab">Register</button>
                </li>
            </ul>

            <div class="tab-content" id="pills-tabContent">
                <!-- Form Login -->
                <div class="tab-pane fade show active" id="pills-login" role="tabpanel">
                    <form action="api.php" method="POST">
                        <input type="hidden" name="action" value="login">
                        <div class="mb-3">
                            <label for="loginEmail" class="form-label">Alamat Email</label>
                            <input type="email" class="form-control" id="loginEmail" name="email" placeholder="masukkan email" required>
                        </div>
                        <div class="mb-3">
                            <label for="loginPassword" class="form-label">Password</label>
                            <input type="password" class="form-control" id="loginPassword" name="password" placeholder="masukkan password" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Login</button>
                    </form>
                    <div class="text-center mt-2">
                        <a href="index.php" style="text-decoration : none">Beranda</a>
                    </div>
                </div>

                <!-- Form Register -->
                <div class="tab-pane fade" id="pills-register" role="tabpanel">
                    <form action="api.php" method="POST">
                        <input type="hidden" name="action" value="register">
                        <div class="mb-3">
                            <label for="registerUsername" class="form-label">Username</label>
                            <input type="text" class="form-control" id="registerUsername" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label for="registerEmail" class="form-label">Alamat Email</label>
                            <input type="email" class="form-control" id="registerEmail" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="registerPassword" class="form-label">Password</label>
                            <input type="password" class="form-control" id="registerPassword" name="password" required>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Register</button>
                    </form>
                </div>
            </div>

            <hr>
            <div class="text-center">
                <p class="text-muted">Atau masuk dengan:</p>
                <!-- Tombol Google Login ini adalah placeholder. -->
                <button class="btn btn-danger w-100" disabled>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-google" viewBox="0 0 16 16"><path d="M15.545 6.558a9.42 9.42 0 0 1 .139 1.626c0 2.434-.87 4.492-2.384 5.885h.002C11.978 15.292 10.158 16 8 16A8 8 0 1 1 8 0a7.689 7.689 0 0 1 5.352 2.082l-2.284 2.284A4.347 4.347 0 0 0 8 3.166c-2.087 0-3.86 1.408-4.492 3.304a4.792 4.792 0 0 0 0 3.063h.003c.635 1.893 2.405 3.301 4.492 3.301 1.078 0 2.004-.276 2.722-.764h-.003a3.702 3.702 0 0 0 1.599-2.431H8v-3.08h7.545z"/></svg>
                    Login dengan Google
                </button>
                 <p class="mt-2 text-muted small">Fitur Google Login segera hadir!</p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
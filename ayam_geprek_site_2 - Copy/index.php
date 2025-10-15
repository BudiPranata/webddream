<?php // Nama File: index.php
require 'config.php';

$error = '';
$username = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role = $_POST['role'];
    $id_cabang = $_POST['id_cabang'] ?? null;
    $shift = $_POST['shift'] ?? null;

    if ($role === 'karyawan' && (empty($id_cabang) || empty($shift))) {
        $error = "Silakan pilih cabang dan shift tempat Anda bertugas.";
    } else {
        // Cari user berdasarkan username dan pastikan statusnya 'aktif'
        $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ? AND status = 'aktif'");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($user = mysqli_fetch_assoc($result)) {
            // Verifikasi password
            if (password_verify($password, $user['password'])) {
                // Verifikasi role
                if ($user['role'] === $role) {
                    $_SESSION['user_id'] = $user['id_user'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                    $_SESSION['role'] = $user['role'];

                    if ($role === 'karyawan') {
                        $_SESSION['id_cabang'] = $id_cabang; // Cabang tempat bertugas saat ini
                        $_SESSION['shift'] = $shift; // Menyimpan shift yang dipilih
                    }

                    header("Location: dashboard.php");
                    exit();
                } else {
                    $error = "Anda tidak memiliki akses sebagai " . ucfirst($role) . ".";
                }
            } else {
                $error = "Password yang Anda masukkan salah!";
            }
        } else {
            $error = "Username tidak ditemukan atau akun tidak aktif.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - POS Ayam Geprek</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center align-items-center vh-100">
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-lg">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <h3 class="fw-bold">Catatan Penjualan</h3>
                            <h4 class="fw-bold">Ayam Geprek</h4>
                            <p class="text-muted" style="font-size: 13px;">Username owner : owner</p>
                            <p class="text-muted" style="font-size: 13px;">Password owner : owner123</p>
                            <p class="text-muted" style="font-size: 13px;">Username karyawan : karyawan</p>
                            <p class="text-muted" style="font-size: 13px;">Password karyawan : karyawan123</p>
                        </div>
                        <?php if ($error): ?>
                            <div class="alert alert-danger" role="alert">
                                <?= $error ?>
                            </div>
                        <?php endif; ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" placeholder="masukkan username" value="<?= htmlspecialchars($username) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" placeholder="masukkan password" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Login Sebagai</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="role" id="roleKaryawan" value="karyawan" checked onchange="toggleKaryawanFields(true)">
                                    <label class="form-check-label" for="roleKaryawan">Karyawan</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="role" id="roleAdmin" value="admin" onchange="toggleKaryawanFields(false)">
                                    <label class="form-check-label" for="roleAdmin">Owner (Admin)</label>
                                </div>
                            </div>
                            <div class="mb-3" id="cabang-section">
                                <label for="id_cabang" class="form-label">Bertugas di Cabang</label>
                                <select class="form-select" id="id_cabang" name="id_cabang">
                                    <option value="" disabled selected>-- Pilih Cabang --</option>
                                    <?php
                                    $cabang_result = mysqli_query($conn, "SELECT * FROM cabang ORDER BY nama_cabang");
                                    while ($cabang = mysqli_fetch_assoc($cabang_result)) {
                                        echo "<option value='{$cabang['id_cabang']}'>" . htmlspecialchars($cabang['nama_cabang']) . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                             <div class="mb-4" id="shift-section">
                                <label for="shift" class="form-label">Shift Jaga</label>
                                <select class="form-select" id="shift" name="shift">
                                    <option value="" disabled selected>-- Pilih Shift --</option>
                                    <option value="Pagi">Pagi</option>
                                    <option value="Siang">Siang</option>
                                    <option value="Malam">Malam</option>
                                </select>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-warning btn-lg fw-bold">Login</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleKaryawanFields(show) {
            const cabangSection = document.getElementById('cabang-section');
            const shiftSection = document.getElementById('shift-section');
            const cabangSelect = document.getElementById('id_cabang');
            const shiftSelect = document.getElementById('shift');

            cabangSection.style.display = show ? 'block' : 'none';
            shiftSection.style.display = show ? 'block' : 'none';
            cabangSelect.required = show;
            shiftSelect.required = show;
        }
        // Panggil saat halaman dimuat untuk memastikan kondisi awal benar
        document.addEventListener('DOMContentLoaded', () => {
            toggleKaryawanFields(document.getElementById('roleKaryawan').checked);
        });
    </script>
</body>
</html>
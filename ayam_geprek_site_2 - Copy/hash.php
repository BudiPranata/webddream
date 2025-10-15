<?php
// Variabel untuk menampung hasil
$plain_password = '';
$hashed_password = '';

// Cek jika form telah disubmit
if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($_POST['password_to_hash'])) {
    $plain_password = $_POST['password_to_hash'];
    // Membuat hash dari password menggunakan algoritma default yang aman
    $hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Hash Generator</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-7">
                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white">
                        <h4><i class="fas fa-key me-2"></i>Password Hash Generator</h4>
                    </div>
                    <div class="card-body">
                        <p>Gunakan alat ini untuk mengenkripsi password. Salin hasil 'Password Hash' untuk digunakan di dalam database.</p>
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="password" class="form-label"><strong>Masukkan Password Teks Biasa:</strong></label>
                                <input type="text" class="form-control" id="password" name="password_to_hash" value="<?php echo htmlspecialchars($plain_password); ?>" required autofocus>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Generate Hash</button>
                        </form>

                        <?php if ($hashed_password): ?>
                            <hr class="my-4">
                            <div class="mt-3">
                                <h5 class="text-success">Hasil Enkripsi:</h5>
                                
                                <div class="mb-3">
                                    <label class="form-label">Password Asli:</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($plain_password); ?>" readonly>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Password Hash (Siap Pakai):</label>
                                    <textarea class="form-control" rows="4" readonly><?php echo htmlspecialchars($hashed_password); ?></textarea>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                 <div class="text-center mt-3">
                    <a href="admin_dashboard.php">Kembali ke Dashboard</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Jasa Pembuatan Website Profesional</title>

    <!-- Bootstrap CSS -->
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
      rel="stylesheet"
    />
    <!-- Bootstrap Icons -->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    />
    <!-- Google Fonts: Inter & Noto Sans Linear B -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700&family=Noto+Sans+Linear+B&display=swap"
      rel="stylesheet"
    />

    <style>
      @import url('https://fonts.googleapis.com/css2?family=Cinzel:wght@400..900&display=swap');
      @import url('https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&display=swap');
      @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+Linear+B&display=swap');
      @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&display=swap');
      @import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300..700;1,300..700&display=swap');
      @import url('https://fonts.googleapis.com/css2?family=Merriweather:ital,opsz,wght@0,18..144,300..900;1,18..144,300..900&display=swap');
      @import url('https://fonts.googleapis.com/css2?family=Fanwood+Text:ital@0;1&display=swap');
      /* Custom styling untuk tema hitam elegan */
      :root {
        --primary-color: #0d6efd; /* Biru khas Bootstrap */
        --dark-bg: #121212;
        --dark-card: #1e1e1e;
        --light-text: #e0e0e0;
        --secondary-text: #adb5bd;
        --border-color: #343a40;
      }

      /* Perbaikan untuk scrollspy agar tidak terhalang navbar */

      body {
        font-family: "Inter", sans-serif;
        background-color: var(--dark-bg);
        color: var(--light-text);
        overflow-x: hidden; /* Mencegah scrollbar horizontal */
      }

      .navbar {
        background-color: rgba(30, 30, 30, 0.85);
        backdrop-filter: blur(10px);
      }

      /* Efek garis bawah pada menu navbar */
      #navbarNav .nav-link {
        position: relative;
        padding-bottom: 8px; /* Memberi ruang untuk garis di bawah */
        transition: color 0.3s;
      }

      #navbarNav .nav-link::after {
        content: "";
        position: absolute;
        width: 50%; /* Lebar garis 50% dari menu */
        transform: scaleX(0);
        height: 2px;
        bottom: 0;
        left: 25%; /* Posisi 25% dari kiri agar center */
        background-color: var(--primary-color);
        box-shadow: 0 0 10px var(--primary-color); /* Efek bersinar */
        transform-origin: center; /* Animasi dari tengah */
        transition: transform 0.3s ease-out;
      }

      #navbarNav .nav-link:hover {
        color: #fff; /* Membuat teks lebih terang saat disentuh mouse */
      }

      #navbarNav .nav-link:hover::after {
        transform: scaleX(1);
      }

      /* Menampilkan garis untuk menu yang sedang aktif (dari scrollspy) */
      #navbarNav .nav-link.active::after {
        transform: scaleX(1);
        transition: none; /* Hilangkan transisi agar tidak berkedip saat scroll */
      }

      .hero-section {
        background: linear-gradient(
            rgba(18, 18, 18, 0.8),
            rgba(18, 18, 18, 0.9)
          ),
          url("gambar1.jpg") no-repeat center center;
        background-size: cover;
        padding: 12rem 0;
        text-align: center;
      }

      .hero-section h1 {
        font-weight: 700;
        font-size: 2.5rem; /* Ukuran font default untuk mobile */
        word-wrap: break-word; /* Memastikan teks tidak meluap */
      }

      .hero-section p {
        font-size: 1.1rem; /* Ukuran font default untuk mobile */
        color: var(--secondary-text);
      }
      
      /* Ukuran font lebih besar untuk layar tablet ke atas */
      @media (min-width: 768px) {
        .hero-section h1 {
            font-size: 3.5rem;
        }
        .hero-section p {
            font-size: 1.25rem;
        }
      }


      .section-title {
        text-align: center;
        margin-bottom: 4rem;
        font-weight: 700;
      }

      .section-title::after {
        content: "";
        display: block;
        width: 60px;
        height: 4px;
        background-color: var(--primary-color);
        margin: 10px auto 0;
        border-radius: 2px;
      }

      section {
        padding: 6rem 0;
      }

      .card-service {
        border: 1px solid var(--border-color);
        border-radius: 12px;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        position: relative; /* Diperlukan untuk stretched-link */
        z-index: 1; /* Agar konten di atas stretched-link */
      }
      
      .card-service::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(
            rgba(18, 18, 18, 0.8),
            rgba(18, 18, 18, 0.9)
        );
        border-radius: 12px;
        z-index: 2;
      }
      
      .card-service .card-content {
          position: relative;
          z-index: 3;
      }


      .card-service:hover {
        transform: translateY(-10px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.4);
      }

      .card-service .service-icon {
        font-size: 3rem;
        color: var(--primary-color);
      }

      .nav-pills .nav-link {
        color: var(--light-text);
        background-color: var(--dark-card);
        border: 1px solid var(--border-color);
        margin: 0; /* Dihapus karena gap akan menangani jarak */
        border-radius: 8px;
      }

      .nav-pills .nav-link.active {
        color: #fff;
        background-color: var(--primary-color);
        border-color: var(--primary-color);
      }

      .tab-content {
        background-color: var(--dark-card);
        padding: 1rem;
        border-radius: 12px;
        border: 1px solid var(--border-color);
      }

      .owner-section img {
        width: 250px;
        height: 250px;
        object-fit: cover;
        border-radius: 50%;
        border: 5px solid var(--border-color);
      }

      footer {
        background-color: var(--dark-card);
        padding: 3rem 0;
      }

      .footer-socials a {
        color: var(--light-text);
        font-size: 1.5rem;
        margin: 0 10px;
        transition: color 0.3s ease;
      }

      .footer-socials a:hover {
        color: var(--primary-color);
      }

      /* Tombol Back to Top */
      .back-to-top {
        position: fixed;
        visibility: hidden;
        opacity: 0;
        right: 15px;
        bottom: 15px;
        z-index: 996;
        background: var(--primary-color);
        width: 40px;
        height: 40px;
        border-radius: 50px;
        transition: all 0.4s;
      }
      .back-to-top i {
        font-size: 28px;
        color: #fff;
        line-height: 0;
      }
      .back-to-top:hover {
        background: #2e89ff;
        color: #fff;
      }
      .back-to-top.active {
        visibility: visible;
        opacity: 1;
      }

      /* CSS Kustom untuk Animasi Fade In */
      .fade-in { 
        opacity: 0; 
        transform: translateY(30px); 
        transition: opacity 0.8s cubic-bezier(0.5, 0, 0, 1), transform 0.8s cubic-bezier(0.5, 0, 0, 1); 
      }
      .fade-in.visible { 
        opacity: 1; 
        transform: translateY(0); 
      }
      .skeleton { 
        animation: pulse 1.5s cubic-bezier(0.4, 0, 0.6, 1) infinite; 
      }
      @keyframes pulse { 
        0%, 100% { opacity: 1; } 
        50% { opacity: .5; } 
      }
      .skeleton-text { 
        height: 1em; 
        margin-bottom: .5em; 
        background-color: #e0e0e0; 
        border-radius: 4px; 
      }
      .skeleton-img { 
        width: 100%; 
        height: 300px; 
        background-color: #e0e0e0; 
        border-radius: 5px; 
      }

      /* Custom styling untuk tema hitam elegan */
      :root {
        --primary-color: #0d6efd; /* Biru khas Bootstrap */
        --dark-bg: #121212;
        --dark-card: #1e1e1e;
        --light-text: #e0e0e0;
        --secondary-text: #adb5bd;
        --border-color: #343a40;
      }

      /* Perbaikan untuk scrollspy agar tidak terhalang navbar */

      body {
        font-family: "Inter", sans-serif;
        background-color: var(--dark-bg);
        color: var(--light-text);
        overflow-x: hidden; /* Mencegah scrollbar horizontal saat animasi */
      }

      .navbar {
        background-color: rgba(30, 30, 30, 0.85);
        backdrop-filter: blur(10px);
      }

      /* Efek garis bawah pada menu navbar */
      #navbarNav .nav-link {
        position: relative;
        padding-bottom: 8px; /* Memberi ruang untuk garis di bawah */
        transition: color 0.3s;
      }

      #navbarNav .nav-link::after {
        content: "";
        position: absolute;
        width: 50%; /* Lebar garis 50% dari menu */
        transform: scaleX(0);
        height: 2px;
        bottom: 0;
        left: 25%; /* Posisi 25% dari kiri agar center */
        background-color: var(--primary-color);
        box-shadow: 0 0 10px var(--primary-color); /* Efek bersinar */
        transform-origin: center; /* Animasi dari tengah */
        transition: transform 0.3s ease-out;
      }

      #navbarNav .nav-link:hover {
        color: #fff; /* Membuat teks lebih terang saat disentuh mouse */
      }

      #navbarNav .nav-link:hover::after {
        transform: scaleX(1);
      }

      /* Menampilkan garis untuk menu yang sedang aktif (dari scrollspy) */
      #navbarNav .nav-link.active::after {
        transform: scaleX(1);
        transition: none; /* Hilangkan transisi agar tidak berkedip saat scroll */
      }

      .hero-section {
        background: linear-gradient(
            rgba(18, 18, 18, 0.8),
            rgba(18, 18, 18, 0.9)
          ),
          url("gambar1.jpg") no-repeat center center;
        background-size: cover;
        padding: 12rem 0;
        text-align: center;
      }

      .hero-section h1 {
        font-weight: 700;
        font-size: 3.5rem;
      }

      .hero-section p {
        font-size: 1.25rem;
        color: var(--secondary-text);
      }

      .section-title {
        text-align: center;
        margin-bottom: 4rem;
        font-weight: 700;
      }

      .section-title::after {
        content: "";
        display: block;
        width: 60px;
        height: 4px;
        background-color: var(--primary-color);
        margin: 10px auto 0;
        border-radius: 2px;
      }

      section {
        padding: 6rem 0;
      }

      .card-service {
        border: 1px solid var(--border-color);
        border-radius: 12px;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
      }

      .card-service:hover {
        transform: translateY(-10px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.4);
      }

      .card-service .service-icon {
        font-size: 3rem;
        color: var(--primary-color);
      }

      .nav-pills .nav-link {
        color: var(--light-text);
        background-color: var(--dark-card);
        border: 1px solid var(--border-color);
        margin: 0; /* Dihapus karena gap akan menangani jarak */
        border-radius: 8px;
      }

      .nav-pills .nav-link.active {
        color: #fff;
        background-color: var(--primary-color);
        border-color: var(--primary-color);
      }

      .tab-content {
        background-color: var(--dark-card);
        padding: 1rem;
        border-radius: 12px;
        border: 1px solid var(--border-color);
      }

      /* Styling for the embedded iframe */
      .iframe-demo {
        width: 100%;
        height: 600px;
        border: none;
        border-radius: 8px;
        background-color: #fff; /* Memberi background putih saat loading */
      }

      .owner-section img {
        width: 250px;
        height: 250px;
        object-fit: cover;
        border-radius: 50%;
        border: 5px solid var(--border-color);
      }

      footer {
        background-color: var(--dark-card);
        padding: 3rem 0;
      }

      .footer-socials a {
        color: var(--light-text);
        font-size: 1.5rem;
        margin: 0 10px;
        transition: color 0.3s ease;
      }

      .footer-socials a:hover {
        color: var(--primary-color);
      }
      @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+Linear+B&display=swap');
    </style>
</head>
<body data-bs-offset="100">
    <!-- Navbar -->
    <nav id="mainNavbar" class="navbar navbar-expand-lg navbar-dark fixed-top">
      <div class="container">
        <a class="navbar-brand d-flex align-items-center fw-bold" href="#">
          <img
            width="50px"
            src="logo.png"
            alt="Logo Digital Dream"
            class="me-4"
          />
          <span class="fst-italic text-white-50 text-nowrap" style="font-family: Cinzel"><span class="text-light">D</span>IGITAL <span class="text-light">D</span>REAM</span>
        </a>
        <button
          class="navbar-toggler"
          type="button"
          data-bs-toggle="collapse"
          data-bs-target="#navbarNav"
          aria-controls="navbarNav"
          aria-expanded="false"
          aria-label="Toggle navigation"
        >
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
          <ul
            class="navbar-nav ms-auto align-items-start align-items-lg-center"
          >
            <li class="nav-item me-lg-3" style="font-family: 'Noto Sans Linear B', sans-serif;">
              <a class="nav-link" style="font-family: Fanwood Text;" href="#beranda">Beranda</a>
            </li>
            <li class="nav-item me-lg-3" style="font-family: 'Noto Sans Linear B', sans-serif;">
              <a class="nav-link" style="font-family: Fanwood Text;" href="#layanan">Layanan</a>
            </li>
            <li class="nav-item me-lg-3" style="font-family: 'Noto Sans Linear B', sans-serif;">
              <a class="nav-link" style="font-family: Fanwood Text;" href="#portofolio">Portofolio</a>
            </li>
            <li class="nav-item me-lg-3" style="font-family: 'Noto Sans Linear B', sans-serif;">
              <a class="nav-link" style="font-family: Fanwood Text;" href="#tentang">Tentang Saya</a>
            </li>
            <li class="nav-item" style="font-family: 'Noto Sans Linear B', sans-serif;">
              <a class="nav-link" style="font-family: Fanwood Text;" href="#kontak">Kontak</a>
            </li>
          </ul>
        </div>
      </div>
    </nav>

    <!-- Hero Section -->
    <header id="beranda" class="hero-section">
      <div class="container">
        <h1 class="text-white" style="font-family:Merriweather ;">
          Jadikan <span class="fst-italic">Ide</span> Anda Nyata di Dunia <span class="fst-italic">Digital</span>
        </h1>
        <p class="my-4">
          Kami membantu bisnis dan perorangan untuk digitalisasi
          yang kuat dan fungsional.
        </p>
        <a
          href="#kontak"
          class="btn btn-primary btn-lg rounded-pill px-4"
          >Hubungi Saya</a
        >
      </div>
    </header>

    <!-- Main Content -->
    <main class="container">
      <!-- Layanan Section -->
      <section
        id="layanan"
      >
        <h2 class="section-title fade-in" style="font-family: sans;">
          Layanan yang Kami Tawarkan
        </h2>
        <div class="row g-4 justify-content-center">
          <!-- Service 1: Company Profile -->
          <div
            class="col-lg-4 col-md-6 fade-in"
          >
            <div class="card-service h-100" style="background: url(company.jpg) no-repeat center center; background-size: cover;">
                <div class="card-content p-4 text-center d-flex flex-column h-100">
                    <div class="service-icon mb-3">
                        <i class="bi bi-briefcase-fill"></i>
                    </div>
                    <h4 class="mb-3">Website Company Profile</h4>
                    <p class="text-secondary mt-auto">
                        Tampilkan citra profesional perusahaan Anda dengan desain yang
                        elegan dan informatif.
                    </p>
                    <a href="#teks" class="stretched-link"></a>
                </div>
            </div>
          </div>
          <!-- Service 2: E-commerce -->
          <div
            class="col-lg-4 col-md-6 fade-in"
          >
            <div class="card-service h-100" style="background: url(ecommerce.jpg) no-repeat center center; background-size: cover;">
                <div class="card-content p-4 text-center d-flex flex-column h-100">
                    <div class="service-icon mb-3">
                        <i class="bi bi-cart-check-fill"></i>
                    </div>
                    <h4 class="mb-3">E-Commerce Sederhana</h4>
                    <p class="text-secondary mt-auto">
                        Mulai bisnis online Anda dengan toko yang mudah dikelola dan
                        ramah pengguna.
                    </p>
                    <a href="#teks" class="stretched-link"></a>
                </div>
            </div>
          </div>
          <!-- Service 3: Catatan Penjualan -->
          <div
            class="col-lg-4 col-md-6 fade-in"
          >
            <div class="card-service h-100" style="background: url(catatan.jpg) no-repeat center center; background-size: cover;">
                <div class="card-content p-4 text-center d-flex flex-column h-100">
                    <div class="service-icon mb-3">
                        <i class="bi bi-pencil-square"></i>
                    </div>
                    <h4 class="mb-3">Catatan Penjualan</h4>
                    <p class="text-secondary mt-auto">
                        Butuh sistem untuk mengelola data? Saya bisa membuatkan aplikasi
                        manajemen data yang efisien.
                    </p>
                    <a href="#teks" class="stretched-link"></a>
                </div>
            </div>
          </div>
        </div>

        <!-- tawaran lainnya -->
        <div class="mt-4">
          <div
            class="fade-in"
          >
            <div class="card-service" style="background: url(catatan.jpg) no-repeat center center; background-size: cover;">
              <div class="card-content p-2 text-center h-100">
                <h4 class="mb-3 text-secondary p-3">Masih Banyak Penawaran Lainnya</h4>
                <a href="#kontak" class="stretched-link"></a>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Portofolio Section -->
      <section id="portofolio">
        <h2 class="section-title fade-in" style="font-family: sans;">Contoh Aplikasi Live</h2>
        <p
          class="text-center text-secondary mb-5 fade-in"
          id="teks"
        >
          Anda bisa langsung mencoba fungsionalitas dasar dari beberapa aplikasi yang
          pernah saya buat di bawah ini.
        </p>

        <!-- Navigasi Tab -->
        <ul
          class="nav nav-pills justify-content-center mb-4 flex-column flex-sm-row gap-2 fade-in"
          id="pills-tab"
          role="tablist"
        >
          <li class="nav-item mx-auto" role="presentation">
            <button
              class="nav-link active"
              id="pills-penjualan-tab"
              data-bs-toggle="pill"
              data-bs-target="#pills-penjualan"
              type="button"
              role="tab"
              aria-controls="pills-penjualan"
              aria-selected="true"
            >
              Catatan Penjualan
            </button>
          </li>
          <li class="nav-item mx-auto" role="presentation">
            <button
              class="nav-link"
              id="pills-profile-tab"
              data-bs-toggle="pill"
              data-bs-target="#pills-profile"
              type="button"
              role="tab"
              aria-controls="pills-profile"
              aria-selected="false"
            >
              Company Profile
            </button>
          </li>
          <li class="nav-item mx-auto" role="presentation">
            <button
              class="nav-link"
              id="pills-ecommerce-tab"
              data-bs-toggle="pill"
              data-bs-target="#pills-ecommerce"
              type="button"
              role="tab"
              aria-controls="pills-ecommerce"
              aria-selected="false"
            >
              E-Commerce Sederhana
            </button>
          </li>
        </ul>

        <!-- Konten Tab (with frame) -->
        <div
          class="tab-content fade-in"
          id="pills-tabContent"
        >
          <!-- Demo 1: Catatan Penjualan -->
          <div
            class="tab-pane fade show active"
            id="pills-penjualan"
            role="tabpanel"
            aria-labelledby="pills-penjualan-tab"
          >
             <iframe
              class="iframe-demo"
              src="ayam_geprek_site_2 - Copy/index.php"
              title="Contoh Website - Ayam Geprek"
            ></iframe>
          </div>

          <!-- Demo 2: Aplikasi Company Profile -->
          <div
            class="tab-pane fade"
            id="pills-profile"
            role="tabpanel"
            aria-labelledby="pills-profile-tab"
          >
             <iframe
              class="iframe-demo"
              src="buket - Copy/index.php"
              title="Contoh Website - Company Profile Buket"
            ></iframe>
          </div>

          <!-- Demo 3: Aplikasi E-Commerce Sederhana -->
          <div
            class="tab-pane fade"
            id="pills-ecommerce"
            role="tabpanel"
            aria-labelledby="pills-ecommerce-tab"
          >
             <iframe
              class="iframe-demo"
              src="jayaaccu - Copy/index.php"
              title="Contoh Website - E-Commerce Jaya Accu"
            ></iframe>
          </div>
        </div>
      </section>

      <!-- Tentang Saya Section -->
      <section id="tentang" class="owner-section">
        <h2 class="section-title fade-in" style="font-family: sans;">Tentang Saya</h2>
        <div class="row align-items-center">
          <div class="col-md-4 text-center mb-4 mb-md-0 fade-in">
            <img src="gambar-owner.jpg" alt="Foto Owner" />
          </div>
          <div class="col-md-8 text-center text-md-start fade-in">
            <h3>Halo, saya Budi Pranata</h3>
            <p class="text-secondary lead">
              Seorang web developer lulusan Sistem Informasi dengan ambisi untuk menciptakan solusi
              digital yang fungsional dan menarik. Saya percaya bahwa sebuah
              website bukan hanya sekedar formalitas, tetapi juga merupakan
              representasi digital dari sebuah ide atau bisnis.
            </p>
            <p>
              Dengan pengalaman dalam teknologi modern seperti HTML, CSS,
              JavaScript, dan framework pendukungnya, kami siap membantu Anda
              mewujudkan website impian Anda. Fokus utama kami adalah pada
              website yang responsive, menarik, dan mudah digunakan (user-friendly).
            </p>
          </div>
        </div>
      </section>
    </main>

    <!-- Footer -->
    <footer id="kontak" class="text-center">
      <div class="container">
        <h3 class="mb-3 fade-in" style="font-family: sans;">KONTAK</h3>
        <p class="text-secondary fade-in">
          Tertarik untuk bekerja sama? Hubungi kami.
        </p>
        <div class="my-4 fade-in">
          <a
            href="mailto:bdpranata78@gmail.com?subject=%20Informasi%20pembuatan%20Web&body=Saya%20tertarik%20menggunakan%20jasa%20Digital%20Dream%20untuk%20membuat%20website%20usaha%20saya" target="_blank"
            class="btn btn-primary rounded-pill px-4"
          >
            <i class="bi bi-envelope-fill me-2"></i> bdpranata78@gmail.com
          </a>
        </div>
        <div
          class="footer-socials my-4 fade-in"
        >
          <a href="https://www.instagram.com/bd_pranata/" target="_blank"><i class="bi bi-instagram"></i></a>
          <a href="https://wa.me/+6282141155240" target="_blank"><i class="bi bi-whatsapp px-5"></i></a>
          <a href="mailto:bdpranata78@gmail.com?subject=%20Informasi%20pembuatan%20Web&body=Saya%20tertarik%20menggunakan%20jasa%20Digital%20Dream%20untuk%20membuat%20website%20usaha%20saya" target="_blank"><i class="bi bi-envelope-at-fill"></i></a>
        </div>
        <p class="text-secondary mt-5">
          &copy; 2025 Dibuat oleh Digital Dream.
        </p>
      </div>
    </footer>
    
    <!-- Tombol Back to Top -->
    <a href="#" class="back-to-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>


    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Custom JS for animations, auto-close navbar, and manual scrollspy -->
    <script>
      // --- LOGIKA YANG TIDAK BERGANTUNG PADA POSISI HALAMAN ---
      document.addEventListener("DOMContentLoaded", function () {

        // PERBAIKAN: Logika animasi fade-in dengan IntersectionObserver
        const fadeInElements = document.querySelectorAll('.fade-in');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.1
        });

        fadeInElements.forEach(el => {
            observer.observe(el);
        });


        const navLinks = document.querySelectorAll("#navbarNav .nav-link");
        const navbarCollapse = document.getElementById("navbarNav");
        const bsCollapse = new bootstrap.Collapse(navbarCollapse, {
          toggle: false,
        });

        navLinks.forEach(function (link) {
          link.addEventListener("click", function (event) {
            if (navbarCollapse.classList.contains("show")) {
              bsCollapse.hide();
            }
          });
        });

        document.addEventListener("click", function (event) {
          const mainNavbar = document.getElementById("mainNavbar");
          const isClickInside = mainNavbar.contains(event.target);

          if (!isClickInside && navbarCollapse.classList.contains("show")) {
            bsCollapse.hide();
          }
        });

        const backToTopButton = document.querySelector('.back-to-top');
        if (backToTopButton) {
            const toggleBackToTop = () => {
                if (window.scrollY > 100) {
                    backToTopButton.classList.add('active');
                } else {
                    backToTopButton.classList.remove('active');
                }
            }
            window.addEventListener('load', toggleBackToTop);
            document.addEventListener('scroll', toggleBackToTop);
        }
      });

      // --- LOGIKA YANG BERGANTUNG PADA POSISI HALAMAN ---
      window.addEventListener('load', function() {
        setTimeout(function() {
            const sections = document.querySelectorAll("header[id], section[id]");
            const navLi = document.querySelectorAll("#navbarNav .nav-link");

            function updateActiveNav() {
              let current = "beranda"; 
              sections.forEach((section) => {
                const sectionTop = section.offsetTop;
                if (window.pageYOffset >= sectionTop - 150) {
                  current = section.getAttribute("id");
                }
              });
              
              if (window.pageYOffset < sections[0].offsetTop - 150) {
                  current = "beranda";
              }

              navLi.forEach((li) => {
                li.classList.remove("active");
                if (li.getAttribute("href") == "#" + current) {
                  li.classList.add("active");
                }
              });
            }

            updateActiveNav();
            window.addEventListener("scroll", updateActiveNav);
            window.addEventListener('resize', updateActiveNav);
        }, 100);
      });
    </script>
</body>
</html>
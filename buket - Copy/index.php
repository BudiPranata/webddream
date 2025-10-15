<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Amelia Collection - Buket</title>
    <meta name="description" content="Toko Buket Bunga, Snack, dan Uang Amelia Collection. Hadiah terbaik untuk momen spesial Anda.">

    <!-- Stylesheets -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"/>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Bitter:ital,wght@0,100..900;1,100..900&family=Libertinus+Serif+Display&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kaushan+Script&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Style+Script&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Jacques+Francois+Shadow&display=swap" rel="stylesheet">

    <style>
        :root { --matcha-dark: #556b2f; --matcha-medium: #8a9a5b; --matcha-light: #f0fff0; --cream: #f5f5dc; --text-dark: #333; }
        html { scroll-behavior: smooth; }
        body { font-family: "Poppins", sans-serif; background-color: var(--matcha-light); color: var(--text-dark); overflow-x: hidden; }
        .navbar { background-color: rgba(255, 255, 255, 0.8); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); }
        .navbar-brand { color: var(--matcha-dark); font-weight: 700; }
        .nav-link { color: var(--matcha-medium); font-weight: 500; transition: color 0.3s; }
        .nav-link.active, .nav-link:hover { color: var(--matcha-dark); }
        section[id] { scroll-margin-top: 70px; }
        .hero { background: linear-gradient( rgba(240, 255, 240, 0.7), rgba(240, 255, 240, 0.7) ), url("bg.jpg") no-repeat center center; background-size: cover; padding: 120px 0; text-align: center; }
        .hero h1 { font-size: 3.5rem; font-weight: 700; color: var(--matcha-dark); text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1); }
        .hero p { font-size: 1.2rem; color: var(--matcha-dark); max-width: 600px; margin: 1rem auto; }
        .btn-matcha { background-color: var(--matcha-dark); color: white; border-radius: 50px; padding: 12px 30px; font-weight: 600; transition: all 0.3s ease; }
        .btn-matcha:hover { background-color: var(--matcha-medium); color: white; transform: translateY(-3px); box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15); }
        .section-title { color: var(--matcha-dark); font-weight: 700; margin-bottom: 2rem; text-align: center; }
        #category-filters .btn { border-radius: 50px; margin: 0 5px 10px; font-weight: 500; border-width: 2px; border-color: var(--matcha-medium); color: var(--matcha-medium); }
        #category-filters .btn.active, #category-filters .btn:hover { background-color: var(--matcha-medium); color: white; }
        .product-card { background-color: white; border: none; border-radius: 15px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08); transition: all 0.3s ease; overflow: hidden; display: flex; flex-direction: column; }
        .product-card:hover { transform: translateY(-10px); box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12); }
        .kontak { transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out; }
        .kontak:hover { transform: translateY(-5px); box-shadow: 0px 8px 20px rgba(0,0,0,0.1); }
        .product-card .product-image-wrapper {
            height: 300px;
            overflow: hidden;
            padding: 0.5rem;
        }
        .product-card .product-image-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 10px;
        }
        .product-card .card-body { padding: 1rem; display: flex; flex-direction: column; flex-grow: 1; }
        .product-card .card-title { color: var(--matcha-dark); font-weight: 600; }
        .product-price { color: var(--matcha-medium); font-size: 1.25rem; font-weight: 700; }
        #about, #contact { background-color: #ffffff; }
        .about-img { width: 100%; border-radius: 15px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08); }
        .contact-info i { color: var(--matcha-dark); font-size: 1.5rem; }
        footer { background-color: var(--matcha-dark); color: var(--matcha-light); }
        #modalProductDetails ul { padding-left: 1.5em; list-style-type: "🌸"; }
        #modalProductDetails ul li { padding-left: 0.5em; margin-bottom: 0.5em; }
        .fade-in { opacity: 0; transform: translateY(30px); transition: opacity 0.8s cubic-bezier(0.5, 0, 0, 1), transform 0.8s cubic-bezier(0.5, 0, 0, 1); }
        .fade-in.visible { opacity: 1; transform: translateY(0); }
        .skeleton { animation: pulse 1.5s cubic-bezier(0.4, 0, 0.6, 1) infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: .5; } }
        .skeleton-text { height: 1em; margin-bottom: .5em; background-color: #e0e0e0; border-radius: 4px; }
        .skeleton-img { width: 100%; height: 300px; background-color: #e0e0e0; border-radius: 5px; }
    </style>
</head>
<body>
    <!-- Navbar, Hero, etc. (HTML tidak berubah) -->
    <nav class="navbar navbar-expand-lg sticky-top">
        <div class="container">
            <a class="navbar-brand fst-italic" style="font-family: Libertinus Serif Display" href="#"><img width="30px" src="logo.png" alt="Amelia Collection Logo" /> Amelia Collection</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto" style="font-family: Style Script; font-size: 20px">
                    <li class="nav-item me-3"><a class="nav-link" href="#home">Home</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="#products">Produk</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="#about">Tentang Kami</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="#contact">Kontak</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="admin.php">Login Admin</a></li>
                </ul>
            </div>
        </div>
    </nav>
    <section id="home" class="hero"><div class="container fade-in"><h1 style="font-family: Kaushan Script">Keindahan dalam Setiap Genggaman</h1><p>Temukan buket bunga, snack, dan uang yang dirangkai dengan penuh cinta untuk momen spesial Anda.</p><a href="#products" class="btn btn-matcha">Lihat Koleksi</a></div></section>
    <section id="products" class="py-5">
        <div class="container">
            <h2 class="section-title fade-in" style="font-family: Jacques Francois Shadow">Koleksi Buket Kami</h2>
            <div class="row mb-4 justify-content-center fade-in"><div class="col-lg-8"><div class="input-group"><input type="text" id="searchInput" class="form-control" placeholder="Cari buket bunga, snack, cokelat..."/><span class="input-group-text" style="background-color: var(--matcha-dark); color: white"><i class="bi bi-search"></i></span></div></div></div>
            <div class="text-center mb-5 fade-in" id="category-filters"></div>
            <div id="product-list" class="row gy-4"></div>
            <div id="loading-placeholder" class="row gy-4"></div>
            <div id="no-products-found" class="text-center d-none py-5 fade-in"><i class="bi bi-emoji-frown fs-1" style="color: var(--matcha-medium)"></i><p class="lead mt-3">Oops! Produk yang Anda cari tidak ditemukan.</p></div>
        </div>
    </section>
    <section id="about" class="py-5">
        <div class="container">
            <h2 class="section-title fade-in" style="font-family: Jacques Francois Shadow">Tentang Kami</h2>
            <div class="row align-items-center gy-4">
                <div class="col-lg-6 fade-in"><img id="aboutImage" src="https://placehold.co/600x400/8A9A5B/FFFFFF?text=Owner+Florist" alt="Tentang Amelia Collection" class="about-img" /></div>
                <div class="col-lg-6 fade-in text-center text-sm-start" style="transition-delay: 0.2s">
                    <h3 id="aboutTitle" style="color: var(--matcha-dark)"></h3>
                    <div id="aboutText"></div>
                    <p class="mt-3"><strong id="aboutOwnerName"></strong>,<br /><em>Owner & Florist</em></p>
                </div>
            </div>
        </div>
    </section>
    <section id="contact" class="py-5" style="background-color: var(--matcha-light)">
        <div class="container">
            <h2 class="section-title fade-in" style="font-family: Jacques Francois Shadow">Hubungi Kami</h2>
            <div class="row text-center gy-4">
                <div class="col-md-4 fade-in"><a id="contactAddressLink" href="#" target="_blank" style="text-decoration: none; color: black"><div class="contact-info p-4 bg-white rounded-3 shadow-sm h-100 kontak"><i class="bi bi-geo-alt-fill d-block mb-2"></i><h4>Alamat</h4><p class="mb-0" id="contactAddress"></p></div></a></div>
                <div class="col-md-4 fade-in" style="transition-delay: 0.2s"><a id="contactPhoneLink" href="#" target="_blank" style="text-decoration: none; color: black"><div class="contact-info p-4 bg-white rounded-3 shadow-sm h-100 kontak"><i class="bi bi-telephone-fill d-block mb-2"></i><h4>Telepon / WhatsApp</h4><p class="mb-0" id="contactPhone"></p></div></a></div>
                <div class="col-md-4 fade-in" style="transition-delay: 0.4s"><a id="contactSocialLink" href="#" target="_blank" style="text-decoration: none; color: black;"><div class="contact-info p-4 bg-white rounded-3 shadow-sm h-100 kontak"><i class="bi bi-instagram d-block mb-2"></i><h4>Media Sosial</h4><p class="mb-0" id="contactSocial"></p></div></a></div>
            </div>
        </div>
    </section>
    <footer class="py-4 text-center"><div class="container"><p class="mb-0">&copy; Digital Dream 2025.</p></div></footer>
    <div class="modal fade" id="productDetailModal" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content rounded-4"><div class="modal-header border-0"><h5 class="modal-title">Detail Produk</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-4"><div class="col-md-6"><img id="modalProductImage" src="" class="img-fluid rounded-3" alt="Detail Produk"/></div><div class="col-md-6 d-flex flex-column"><h2 id="modalProductName" class="mb-2" style="color: var(--matcha-dark)"></h2><p id="modalProductDescription" class="text-muted"></p><h5 class="mt-3">Spesifikasi Buket:</h5><div id="modalProductDetails"></div><div class="mt-auto"><h3 id="modalProductPrice" class="mt-3" style="color: var(--matcha-medium)"></h3></div></div></div></div><div class="modal-footer border-0"><a id="modalWhatsappButton" href="#" class="btn btn-success w-100 py-2" target="_blank"><i class="bi bi-whatsapp me-2"></i> Pesan Sekarang</a></div></div></div></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            let allProducts = [];
            let contactInfo = {};

            const fetchData = async () => {
                showLoadingSkeleton();
                const productListElement = document.getElementById("product-list");
                try {
                    const response = await fetch(`api.php?action=get_public_data&t=${new Date().getTime()}`);
                    if (!response.ok) {
                        throw new Error(`Server merespons dengan status: ${response.status}`);
                    }
                    const result = await response.json();
                    if (result.status !== 'success') {
                        throw new Error(result.message || 'Permintaan API gagal');
                    }
                    
                    const data = result.data || {};
                    allProducts = data.products || [];
                    contactInfo = data.contact_info || {};
                    
                    populateStaticContent(data.about_us || {}, contactInfo);
                    populateCategories(data.categories || []);
                    displayProducts();
                } catch (error) {
                    console.error("Terjadi kesalahan:", error);
                    productListElement.innerHTML = `
                        <div class="col-12">
                            <div class="alert alert-warning text-center" role="alert">
                                <h4 class="alert-heading">Oops! Terjadi Kesalahan</h4>
                                <p>Kami tidak dapat memuat produk saat ini. Silakan coba segarkan halaman.</p>
                                <hr>
                                <p class="mb-0">Jika masalah berlanjut, hubungi pemilik situs.</p>
                            </div>
                        </div>`;
                } finally {
                    hideLoadingSkeleton();
                }
            };

            const displayProducts = (searchTerm = "", category = "all") => {
                const productList = document.getElementById("product-list");
                const filteredProducts = allProducts.filter(p => {
                    const name = p.name || '';
                    const description = p.description || '';
                    const categoryName = p.category_name || '';
                    const matchesSearch = name.toLowerCase().includes(searchTerm.toLowerCase()) || description.toLowerCase().includes(searchTerm.toLowerCase());
                    const matchesCategory = category === "all" || categoryName === category;
                    return matchesSearch && matchesCategory;
                });
                
                productList.innerHTML = "";
                document.getElementById("no-products-found").classList.toggle("d-none", filteredProducts.length > 0);

                filteredProducts.forEach(product => {
                    const productCol = document.createElement("div");
                    productCol.className = "col-lg-4 col-md-6 fade-in";
                    
                    const whatsappMessage = encodeURIComponent(`Halo, saya tertarik dengan buket "${product.name}".`);
                    const waNumber = (contactInfo.phone || '').replace(/\D/g, '');
                    const price = parseInt(product.price);
                    const formattedPrice = isNaN(price) ? 'Hubungi kami' : `Rp ${price.toLocaleString("id-ID")}`;

                    productCol.innerHTML = `
                        <div class="product-card h-100">
                            <div class="product-image-wrapper">
                                <img src="${product.imageUrl || 'https://placehold.co/400x300/eee/ccc?text=Gambar+Rusak'}" alt="${product.name || 'Gambar Produk'}" onerror="this.onerror=null;this.src='https://placehold.co/400x300/eee/ccc?text=Gambar+Rusak';">
                            </div>
                            <div class="card-body pt-2">
                                <div><h5 class="card-title">${product.name || 'Nama Produk'}</h5><p class="card-text small text-muted">${product.description || ''}</p></div>
                                <div class="mt-auto">
                                    <div class="d-flex justify-content-between align-items-center mt-3">
                                        <p class="product-price mb-0">${formattedPrice}</p>
                                        <span class="badge rounded-pill" style="background-color: var(--matcha-medium); color: white;">Stok: ${product.stock || 0}</span>
                                    </div>
                                    <div class="mt-3 d-flex gap-2">
                                        <button type="button" class="btn btn-outline-dark w-50" data-bs-toggle="modal" data-bs-target="#productDetailModal" data-id="${product.id}">Detail</button>
                                        <a href="https://wa.me/${waNumber}?text=${whatsappMessage}" class="btn btn-success w-50 ${waNumber ? '' : 'disabled'}" target="_blank"><i class="bi bi-whatsapp"></i> Pesan</a>
                                    </div>
                                </div>
                            </div>
                        </div>`;
                    productList.appendChild(productCol);
                });
                handleScrollAnimation();
            };

            const populateCategories = (categories) => {
                const container = document.getElementById("category-filters");
                container.innerHTML = '<button class="btn btn-outline-dark active" data-category="all">Semua</button>' +
                    (categories || []).map(c => `<button class="btn btn-outline-dark" data-category="${c.name}">${c.name}</button>`).join('');
            };

            const populateStaticContent = (about, contact) => {
                if (about) {
                    document.getElementById("aboutImage").src = about.imageUrl || 'https://placehold.co/600x400/eee/ccc?text=Gambar+Rusak';
                    document.getElementById("aboutTitle").textContent = about.title || 'Judul Tentang Kami';
                    document.getElementById("aboutText").innerHTML = (about.text || '').replace(/\n/g, '<br>');
                    document.getElementById("aboutOwnerName").textContent = about.ownerName || 'Nama Pemilik';
                }
                if (contact) {
                    const waNumber = (contact.phone || '').replace(/\D/g, '');
                    document.getElementById("contactAddress").textContent = contact.address || '-';
                    document.getElementById("contactPhone").textContent = contact.phone || '-';
                    document.getElementById("contactSocial").textContent = contact.social || '-';
                    document.getElementById("contactAddressLink").href = contact.addressLink || '#';
                    document.getElementById("contactPhoneLink").href = waNumber ? `https://wa.me/${waNumber}` : '#';
                    document.getElementById("contactSocialLink").href = contact.socialLink || '#';
                }
            };
            
            const showLoadingSkeleton = () => {
                const placeholder = document.getElementById('loading-placeholder');
                placeholder.innerHTML = Array(6).fill('').map(() => `
                    <div class="col-lg-4 col-md-6"><div class="product-card h-100 skeleton">
                        <div class="skeleton-img m-2"></div>
                        <div class="card-body pt-2"><div class="skeleton-text w-75"></div><div class="skeleton-text w-50"></div></div>
                    </div></div>`).join('');
                document.getElementById('product-list').classList.remove('d-none');
                placeholder.classList.remove('d-none');
            };
            const hideLoadingSkeleton = () => {
                 document.getElementById('loading-placeholder').classList.add('d-none');
                 document.getElementById('product-list').classList.remove('d-none');
            };

            // Event Listeners
            document.getElementById("searchInput").addEventListener("input", (e) => {
                const activeCategory = document.querySelector("#category-filters .btn.active").dataset.category;
                displayProducts(e.target.value, activeCategory);
            });
            document.getElementById("category-filters").addEventListener("click", (e) => {
                if (e.target.tagName === "BUTTON") {
                    document.querySelector("#category-filters .btn.active").classList.remove("active");
                    e.target.classList.add("active");
                    displayProducts(document.getElementById("searchInput").value, e.target.dataset.category);
                }
            });
            document.getElementById("productDetailModal").addEventListener("show.bs.modal", function(e) {
                const product = allProducts.find(p => p.id == e.relatedTarget.dataset.id);
                if (!product) return;
                const whatsappMessage = encodeURIComponent(`Halo, saya tertarik dengan buket "${product.name}".`);
                const waNumber = (contactInfo.phone || '').replace(/\D/g, '');
                const price = parseInt(product.price);
                const formattedPrice = isNaN(price) ? 'Hubungi kami' : `Rp ${price.toLocaleString("id-ID")}`;
                this.querySelector("#modalProductImage").src = product.imageUrl;
                this.querySelector("#modalProductName").textContent = product.name;
                this.querySelector("#modalProductDescription").textContent = product.description;
                this.querySelector("#modalProductPrice").textContent = formattedPrice;
                this.querySelector("#modalWhatsappButton").href = `https://wa.me/${waNumber}?text=${whatsappMessage}`;
                let detailsHtml = "<ul>";
                if (product.details) {
                    if (product.details.color) detailsHtml += `<li><strong>Warna:</strong> ${product.details.color}</li>`;
                    if (product.details.stems) detailsHtml += `<li><strong>Isi:</strong> ${product.details.stems}</li>`;
                    if (product.details.wrapper) detailsHtml += `<li><strong>Wrap:</strong> ${product.details.wrapper}</li>`;
                    if (product.details.extras) detailsHtml += `<li><strong>Pelengkap:</strong> ${product.details.extras}</li>`;
                }
                detailsHtml += "</ul>";
                this.querySelector("#modalProductDetails").innerHTML = detailsHtml;
            });
            const handleScrollAnimation = () => {
                const observer = new IntersectionObserver(entries => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add("visible");
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.1 });
                document.querySelectorAll(".fade-in:not(.visible)").forEach(el => observer.observe(el));
            };
            
            fetchData();
        });
    </script>
</body>
</html>
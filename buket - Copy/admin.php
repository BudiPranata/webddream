<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin Amelia Collection - Buket</title>
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
    />
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    />
    <link
      href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
      rel="stylesheet"
    />
    <style>
      :root {
        --matcha-dark: #556b2f;
        --matcha-medium: #8a9a5b;
        --matcha-light: #f0fff0;
      }
      body {
        font-family: "Poppins", sans-serif;
        background-color: #f8f9fa;
      }
      .login-container {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: var(--matcha-light);
      }
      .login-card {
        max-width: 400px;
        width: 100%;
      }
      .dashboard-header {
        background-color: var(--matcha-dark);
        color: white;
      }
      .btn-matcha {
        background-color: var(--matcha-dark);
        color: white;
      }
      .btn-matcha:hover {
        background-color: var(--matcha-medium);
        color: white;
      }
      .product-img-preview {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 5px;
      }
      .img-preview {
        max-width: 100%;
        max-height: 200px;
        object-fit: contain;
        border-radius: 5px;
        border: 1px solid #ddd;
      }
      .spinner-container {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(255, 255, 255, 0.7);
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
      }
    </style>
  </head>
  <body>
    <div id="loadingSpinner" class="spinner-container d-none">
      <div class="spinner-border text-success" role="status">
        <span class="visually-hidden">Loading...</span>
      </div>
    </div>

    <!-- Login Page -->
    <div id="login-page" class="login-container">
      <div class="card shadow-lg border-0">
        <div class="card-body p-5">
          <div class="text-center">
          <h5>username : admin    password : admin123</h5>
          </div>
          <h2 class="text-center mb-4" style="color: var(--matcha-dark)">
            <i class="bi bi-flower1"></i> Admin Login
          </h2>
          <form id="login-form">
            <div class="mb-3">
              <label for="username" class="form-label">Username</label
              ><input
                type="text"
                class="form-control"
                id="username"
                placeholder="masukkan username"
                required
              />
            </div>
            <div class="mb-3">
              <label for="password" class="form-label">Password</label
              ><input
                type="password"
                class="form-control"
                id="password"
                placeholder="masukkan password"
                required
              />
            </div>
            <div id="login-error" class="text-danger mb-3 d-none"></div>
            <div class="d-grid">
              <button type="submit" class="btn btn-matcha">Login</button>
            </div>
            <div class="text-center mt-2">
              <a href="index.php" style="text-decoration: none;"> Kembali Ke Beranda</a>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Admin Dashboard -->
    <div id="admin-dashboard" class="d-none">
      <header
        class="shadow-sm sticky-top p-3 mb-4 d-flex justify-content-between align-items-center bg-white"
      >
        <h1 class="h5 mb-0 fst-italic" style="color: #556b2f">
          <img width="40px" src="logo.png" alt="Logo" /> Dashboard Admin (<span
            id="adminUsername"
          ></span
          >)
        </h1>
        <button id="logout-btn" class="btn btn-light btn-sm">
          Logout <i class="bi bi-box-arrow-right"></i>
        </button>
      </header>

      <main class="container">
        <!-- Nav Tabs -->
        <ul class="nav nav-tabs mb-4" id="adminTab" role="tablist">
          <li class="nav-item" role="presentation">
            <button
              class="nav-link active"
              id="products-tab"
              data-bs-toggle="tab"
              data-bs-target="#products-panel"
              type="button"
              role="tab"
            >
              Produk & Kategori
            </button>
          </li>
          <li class="nav-item" role="presentation">
            <button
              class="nav-link"
              id="about-tab"
              data-bs-toggle="tab"
              data-bs-target="#about-panel"
              type="button"
              role="tab"
            >
              Tentang Kami
            </button>
          </li>
          <li class="nav-item" role="presentation">
            <button
              class="nav-link"
              id="contact-tab"
              data-bs-toggle="tab"
              data-bs-target="#contact-panel"
              type="button"
              role="tab"
            >
              Hubungi Kami
            </button>
          </li>
          <li class="nav-item" role="presentation">
            <button
              class="nav-link"
              id="account-tab"
              data-bs-toggle="tab"
              data-bs-target="#account-panel"
              type="button"
              role="tab"
            >
              Akun
            </button>
          </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content" id="adminTabContent">
          <!-- Products Panel -->
          <div
            class="tab-pane fade show active"
            id="products-panel"
            role="tabpanel"
          >
            <div class="card border-0 shadow-sm mb-4">
              <div
                class="card-header bg-white py-3 d-flex justify-content-between align-items-center"
              >
                <h5 class="mb-0">Daftar Produk</h5>
                <button class="btn btn-matcha" onclick="openProductModal()">
                  <i class="bi bi-plus-circle-fill me-2"></i>Tambah Produk
                </button>
              </div>
              <div class="card-body">
                <div class="table-responsive">
                  <table class="table table-hover align-middle">
                    <thead id="product-table-head"></thead>
                    <tbody id="product-table-body"></tbody>
                  </table>
                </div>
              </div>
            </div>
            <div class="card border-0 shadow-sm mb-4">
              <div class="card-header bg-white py-3">
                <h5 class="mb-0">Daftar Kategori</h5>
              </div>
              <div class="card-body">
                <form id="add-category-form" class="input-group mb-3">
                  <input
                    type="text"
                    id="newCategoryInput"
                    class="form-control"
                    placeholder="Nama kategori baru"
                    required
                  /><button class="btn btn-outline-success" type="submit">
                    Tambah
                  </button>
                </form>
                <ul id="category-list" class="list-group"></ul>
              </div>
            </div>
          </div>
          <!-- About Panel -->
          <div class="tab-pane fade" id="about-panel" role="tabpanel">
            <div class="card border-0 shadow-sm mb-4">
              <div class="card-header bg-white py-3">
                <h5 class="mb-0">Pengaturan Halaman "Tentang Kami"</h5>
              </div>
              <div class="card-body">
                <form id="about-form">
                  <div class="mb-3">
                    <label for="aboutTitle" class="form-label">Judul</label
                    ><input
                      type="text"
                      class="form-control"
                      id="aboutTitle"
                      required
                    />
                  </div>
                  <div class="mb-3">
                    <label for="aboutText" class="form-label"
                      >Teks Deskripsi</label
                    ><textarea
                      class="form-control"
                      id="aboutText"
                      rows="4"
                    ></textarea>
                  </div>
                  <div class="mb-3">
                    <label for="aboutOwnerName" class="form-label"
                      >Nama Pemilik</label
                    ><input
                      type="text"
                      class="form-control"
                      id="aboutOwnerName"
                      required
                    />
                  </div>
                  <div class="mb-3">
                    <label for="aboutImageFile" class="form-label"
                      >Upload Gambar</label
                    ><input
                      class="form-control"
                      type="file"
                      id="aboutImageFile"
                      accept="image/*"
                    /><img
                      id="aboutImagePreview"
                      src=""
                      alt="Preview"
                      class="mt-3 img-preview d-none"
                    />
                  </div>
                  <div class="text-end">
                    <button type="submit" class="btn btn-matcha">
                      Simpan Perubahan
                    </button>
                  </div>
                </form>
              </div>
            </div>
          </div>
          <!-- Contact Panel -->
          <div class="tab-pane fade" id="contact-panel" role="tabpanel">
            <div class="card border-0 shadow-sm mb-4">
              <div class="card-header bg-white py-3">
                <h5 class="mb-0">Pengaturan Halaman "Hubungi Kami"</h5>
              </div>
              <div class="card-body">
                <form id="contact-form">
                  <div class="mb-3">
                    <label for="contactAddress" class="form-label">Alamat</label
                    ><input
                      type="text"
                      class="form-control"
                      id="contactAddress"
                      required
                    />
                  </div>
                  <div class="mb-3">
                    <label for="contactAddressLink" class="form-label"
                      >Link Alamat (Google Maps)</label
                    ><input
                      type="url"
                      class="form-control"
                      id="contactAddressLink"
                    />
                  </div>
                  <div class="mb-3">
                    <label for="contactPhone" class="form-label"
                      >Telepon / WhatsApp</label
                    ><input
                      type="text"
                      class="form-control"
                      id="contactPhone"
                      required
                    />
                  </div>
                  <div class="mb-3">
                    <label for="contactSocial" class="form-label"
                      >Nama Media Sosial</label
                    ><input
                      type="text"
                      class="form-control"
                      id="contactSocial"
                    />
                  </div>
                  <div class="mb-3">
                    <label for="contactSocialLink" class="form-label"
                      >Link Media Sosial</label
                    ><input
                      type="url"
                      class="form-control"
                      id="contactSocialLink"
                    />
                  </div>
                  <div class="text-end">
                    <button type="submit" class="btn btn-matcha">
                      Simpan Perubahan
                    </button>
                  </div>
                </form>
              </div>
            </div>
          </div>
          <!-- Account Panel -->
          <div class="tab-pane fade" id="account-panel" role="tabpanel">
            <div class="card border-0 shadow-sm mb-4">
              <div class="card-header bg-white py-3">
                <h5 class="mb-0">Pengaturan Akun</h5>
              </div>
              <div class="card-body">
                <form id="account-form">
                  <div class="mb-3">
                    <label for="accountUsername" class="form-label"
                      >Username</label
                    ><input
                      type="text"
                      class="form-control"
                      id="accountUsername"
                      required
                    />
                  </div>
                  <div class="mb-3">
                    <label for="accountPassword" class="form-label"
                      >Password Baru</label
                    ><input
                      type="password"
                      class="form-control"
                      id="accountPassword"
                      placeholder="Kosongkan jika tidak ingin mengubah"
                    /><small class="form-text text-muted"
                      >Minimal 8 karakter.</small
                    >
                  </div>
                  <div class="text-end">
                    <button type="submit" class="btn btn-matcha">
                      Update Akun
                    </button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
      </main>
    </div>

    <!-- Product Modal -->
    <div class="modal fade" id="productModal" tabindex="-1">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="modalTitle"></h5>
            <button
              type="button"
              class="btn-close"
              data-bs-dismiss="modal"
            ></button>
          </div>
          <div class="modal-body">
            <form id="product-form">
              <input type="hidden" id="productId" />
              <div class="row">
                <div class="col-md-8 mb-3">
                  <label for="productName" class="form-label">Nama Produk</label
                  ><input
                    type="text"
                    class="form-control"
                    id="productName"
                    required
                  />
                </div>
                <div class="col-md-4 mb-3">
                  <label for="productCategory" class="form-label"
                    >Kategori</label
                  ><select
                    class="form-select"
                    id="productCategory"
                    required
                  ></select>
                </div>
              </div>
              <div class="mb-3">
                <label for="productDescription" class="form-label"
                  >Deskripsi</label
                ><textarea
                  class="form-control"
                  id="productDescription"
                  rows="3"
                  required
                ></textarea>
              </div>
              <hr />
              <p class="text-muted small">Detail Spesifik</p>
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label for="productDetailColor" class="form-label"
                    >Warna Dominan</label
                  ><input
                    type="text"
                    class="form-control"
                    id="productDetailColor"
                  />
                </div>
                <div class="col-md-6 mb-3">
                  <label for="productDetailStems" class="form-label"
                    >Jumlah/Isi Utama</label
                  ><input
                    type="text"
                    class="form-control"
                    id="productDetailStems"
                  />
                </div>
              </div>
              <div class="mb-3">
                <label for="productDetailWrapper" class="form-label"
                  >Jenis Kertas Wrap</label
                ><input
                  type="text"
                  class="form-control"
                  id="productDetailWrapper"
                />
              </div>
              <div class="mb-3">
                <label for="productDetailExtras" class="form-label"
                  >Bunga/Hiasan Pelengkap</label
                ><textarea
                  class="form-control"
                  id="productDetailExtras"
                  rows="2"
                ></textarea>
              </div>
              <hr />
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label for="productPrice" class="form-label">Harga (Rp)</label
                  ><input
                    type="number"
                    class="form-control"
                    id="productPrice"
                    required
                  />
                </div>
                <div class="col-md-6 mb-3">
                  <label for="productStock" class="form-label">Stok</label
                  ><input
                    type="number"
                    class="form-control"
                    id="productStock"
                    required
                  />
                </div>
              </div>
              <div class="mb-3">
                <label for="productImageFile" class="form-label"
                  >Upload Gambar</label
                ><input
                  class="form-control"
                  type="file"
                  id="productImageFile"
                  accept="image/*"
                /><img
                  id="productImagePreview"
                  src=""
                  alt="Preview"
                  class="mt-3 img-preview d-none"
                />
              </div>
            </form>
          </div>
          <div class="modal-footer">
            <button
              type="button"
              class="btn btn-secondary"
              data-bs-dismiss="modal"
            >
              Batal</button
            ><button
              type="button"
              class="btn btn-matcha"
              onclick="saveProduct()"
            >
              Simpan
            </button>
          </div>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
      // Global State
      let AppState = { products: [], categories: [] };
      const productModal = new bootstrap.Modal(
        document.getElementById("productModal")
      );

      // API Wrapper
      const api = async (action, data = {}, method = "POST") => {
        document.getElementById("loadingSpinner").classList.remove("d-none");
        try {
          const options = {
            method: method,
            headers: { "Content-Type": "application/json" },
          };
          if (method !== "GET") options.body = JSON.stringify(data);
          const response = await fetch(`api.php?action=${action}`, options);
          if (!response.ok) throw new Error(`HTTP Error: ${response.status}`);
          const result = await response.json();
          if (result.status === "error") throw new Error(result.message);
          return result;
        } catch (error) {
          alert(`Error: ${error.message}`);
          if (error.message.includes("Akses ditolak")) {
            performLogout();
          }
          throw error; // Re-throw to stop execution
        } finally {
          document.getElementById("loadingSpinner").classList.add("d-none");
        }
      };

      // Image to Base64 Converter
      const toBase64 = (file) =>
        new Promise((resolve, reject) => {
          const reader = new FileReader();
          reader.readAsDataURL(file);
          reader.onload = () => resolve(reader.result);
          reader.onerror = (error) => reject(error);
        });

      // Render Functions
      const renderProducts = () => {
        const tbody = document.getElementById("product-table-body");
        document.getElementById(
          "product-table-head"
        ).innerHTML = `<tr><th>Gambar</th><th>Nama</th><th>Kategori</th><th>Harga</th><th>Stok</th><th class="text-end">Aksi</th></tr>`;
        tbody.innerHTML = AppState.products
          .map(
            (p) => `
            <tr>
                <td><img src="${p.imageUrl}" alt="${
              p.name
            }" class="product-img-preview"></td>
                <td>${p.name}</td>
                <td><span class="badge" style="background-color: var(--matcha-medium);">${
                  p.category_name
                }</span></td>
                <td>Rp ${parseInt(p.price).toLocaleString("id-ID")}</td>
                <td>${p.stock}</td>
                <td class="text-end">
                    <button class="btn btn-sm btn-outline-secondary me-2" onclick="openProductModal(${
                      p.id
                    })"><i class="bi bi-pencil-fill"></i></button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteProduct(${
                      p.id
                    })"><i class="bi bi-trash-fill"></i></button>
                </td>
            </tr>`
          )
          .join("");
      };

      const renderCategories = () => {
        const ul = document.getElementById("category-list");
        ul.innerHTML = AppState.categories
          .map(
            (c) => `
            <li class="list-group-item d-flex justify-content-between align-items-center">
                ${c.name}
                <button class="btn btn-sm btn-outline-danger" onclick="deleteCategory(${c.id}, '${c.name}')"><i class="bi bi-trash-fill"></i></button>
            </li>`
          )
          .join("");
      };

      const populateCategoryDropdown = (selectedId = "") => {
        const select = document.getElementById("productCategory");
        select.innerHTML =
          '<option value="" disabled>Pilih Kategori</option>' +
          AppState.categories
            .map(
              (c) =>
                `<option value="${c.id}" ${
                  c.id == selectedId ? "selected" : ""
                }>${c.name}</option>`
            )
            .join("");
      };

      // Product Modal Logic
      const openProductModal = (id = null) => {
        document.getElementById("product-form").reset();
        document.getElementById("productImagePreview").classList.add("d-none");
        populateCategoryDropdown();
        if (id) {
          const p = AppState.products.find((prod) => prod.id == id);
          document.getElementById("modalTitle").innerText = "Edit Produk";
          document.getElementById("productId").value = p.id;
          document.getElementById("productName").value = p.name;
          document.getElementById("productCategory").value = p.category_id;
          document.getElementById("productDescription").value = p.description;
          document.getElementById("productPrice").value = p.price;
          document.getElementById("productStock").value = p.stock;
          if (p.details) {
            document.getElementById("productDetailColor").value =
              p.details.color || "";
            document.getElementById("productDetailStems").value =
              p.details.stems || "";
            document.getElementById("productDetailWrapper").value =
              p.details.wrapper || "";
            document.getElementById("productDetailExtras").value =
              p.details.extras || "";
          }
          const preview = document.getElementById("productImagePreview");
          preview.src = p.imageUrl;
          preview.classList.remove("d-none");
        } else {
          document.getElementById("modalTitle").innerText =
            "Tambah Produk Baru";
          document.getElementById("productId").value = "";
        }
        productModal.show();
      };

      const saveProduct = async () => {
        const form = document.getElementById("product-form");
        if (!form.checkValidity()) {
          return alert("Harap isi semua kolom yang wajib diisi.");
        }

        let imageUrl = document.getElementById("productImagePreview").src;
        const file = document.getElementById("productImageFile").files[0];
        if (file) imageUrl = await toBase64(file);

        if (!imageUrl) return alert("Gambar produk wajib diunggah.");

        const data = {
          id: document.getElementById("productId").value || null,
          name: document.getElementById("productName").value,
          category_id: document.getElementById("productCategory").value,
          description: document.getElementById("productDescription").value,
          price: parseInt(document.getElementById("productPrice").value),
          stock: parseInt(document.getElementById("productStock").value),
          imageUrl: imageUrl,
          details: {
            color: document.getElementById("productDetailColor").value,
            stems: document.getElementById("productDetailStems").value,
            wrapper: document.getElementById("productDetailWrapper").value,
            extras: document.getElementById("productDetailExtras").value,
          },
        };
        await api("save_product", data);
        productModal.hide();
        loadAdminData();
      };

      const deleteProduct = async (id) => {
        if (confirm("Apakah Anda yakin ingin menghapus produk ini?")) {
          await api("delete_product", { id });
          loadAdminData();
        }
      };

      // Category Logic
      document
        .getElementById("add-category-form")
        .addEventListener("submit", async (e) => {
          e.preventDefault();
          const input = document.getElementById("newCategoryInput");
          await api("add_category", { name: input.value });
          input.value = "";
          loadAdminData();
        });

      const deleteCategory = async (id, name) => {
        if (confirm(`Yakin ingin menghapus kategori "${name}"?`)) {
          await api("delete_category", { id });
          loadAdminData();
        }
      };

      // Settings Forms Logic
      document
        .getElementById("about-form")
        .addEventListener("submit", async (e) => {
          e.preventDefault();
          let imageUrl = document.getElementById("aboutImagePreview").src;
          const file = document.getElementById("aboutImageFile").files[0];
          if (file) imageUrl = await toBase64(file);

          const data = {
            title: document.getElementById("aboutTitle").value,
            text: document.getElementById("aboutText").value,
            ownerName: document.getElementById("aboutOwnerName").value,
            imageUrl: imageUrl,
          };
          await api("save_about", data);
          alert('Pengaturan "Tentang Kami" berhasil disimpan.');
        });

      document
        .getElementById("contact-form")
        .addEventListener("submit", async (e) => {
          e.preventDefault();
          const data = {
            address: document.getElementById("contactAddress").value,
            addressLink: document.getElementById("contactAddressLink").value,
            phone: document.getElementById("contactPhone").value,
            social: document.getElementById("contactSocial").value,
            socialLink: document.getElementById("contactSocialLink").value,
          };
          await api("save_contact", data);
          alert('Pengaturan "Hubungi Kami" berhasil disimpan.');
        });

      document
        .getElementById("account-form")
        .addEventListener("submit", async (e) => {
          e.preventDefault();
          const password = document.getElementById("accountPassword").value;
          if (password && password.length < 8)
            return alert("Password minimal 8 karakter.");
          const data = {
            username: document.getElementById("accountUsername").value,
            password: password || null,
          };
          await api("update_credentials", data);
          alert("Akun berhasil diperbarui.");
          document.getElementById("accountPassword").value = "";
          loadAdminData();
        });

      // Image Preview Handlers
      document
        .getElementById("productImageFile")
        .addEventListener("change", (e) => {
          if (e.target.files[0]) {
            const preview = document.getElementById("productImagePreview");
            preview.src = URL.createObjectURL(e.target.files[0]);
            preview.classList.remove("d-none");
          }
        });
      document
        .getElementById("aboutImageFile")
        .addEventListener("change", (e) => {
          if (e.target.files[0]) {
            const preview = document.getElementById("aboutImagePreview");
            preview.src = URL.createObjectURL(e.target.files[0]);
            preview.classList.remove("d-none");
          }
        });

      // Main App Logic
      const loadAdminData = async () => {
        const { data } = await api("get_all_data_admin", {}, "GET");
        AppState.products = data.products;
        AppState.categories = data.categories;

        renderProducts();
        renderCategories();

        document.getElementById("aboutTitle").value = data.about_us.title;
        document.getElementById("aboutText").value = data.about_us.text;
        document.getElementById("aboutOwnerName").value =
          data.about_us.ownerName;
        document.getElementById("aboutImagePreview").src =
          data.about_us.imageUrl;
        document.getElementById("aboutImagePreview").classList.remove("d-none");

        document.getElementById("contactAddress").value =
          data.contact_info.address;
        document.getElementById("contactAddressLink").value =
          data.contact_info.addressLink;
        document.getElementById("contactPhone").value = data.contact_info.phone;
        document.getElementById("contactSocial").value =
          data.contact_info.social;
        document.getElementById("contactSocialLink").value =
          data.contact_info.socialLink;

        document.getElementById("adminUsername").innerText =
          sessionStorage.getItem("username");
        document.getElementById("accountUsername").value =
          sessionStorage.getItem("username");
      };

      const performLogout = () => {
        api("logout");
        sessionStorage.clear();
        document.getElementById("admin-dashboard").classList.add("d-none");
        document.getElementById("login-page").classList.remove("d-none");
      };

      document
        .getElementById("logout-btn")
        .addEventListener("click", performLogout);

      document
        .getElementById("login-form")
        .addEventListener("submit", async (e) => {
          e.preventDefault();
          try {
            const data = {
              username: document.getElementById("username").value,
              password: document.getElementById("password").value,
            };
            const result = await api("login", data);
            sessionStorage.setItem("isLoggedIn", "true");
            sessionStorage.setItem("username", result.username);
            initAdminPanel();
          } catch (error) {
            document.getElementById("login-error").innerText = error.message;
            document.getElementById("login-error").classList.remove("d-none");
          }
        });

      const initAdminPanel = () => {
        document.getElementById("login-page").classList.add("d-none");
        document.getElementById("admin-dashboard").classList.remove("d-none");
        loadAdminData();
      };

      // Check session on page load
      if (sessionStorage.getItem("isLoggedIn")) {
        initAdminPanel();
      }
    </script>
  </body>
</html>

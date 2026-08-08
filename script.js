/* =====================================================================
   WARPER OFFICIAL - script.js
   Struktur file:
   1. KONFIGURASI (WhatsApp, fee, dsb)
   2. DATA PRODUK (edit di sini untuk tambah/ubah produk)
   3. STATE & UTILITAS
   4. RENDER PRODUK (grid, filter, search, sort)
   5. KERANJANG (cart)
   6. CHECKOUT & PEMBAYARAN (Duitku)
   7. HEADER / MENU / EVENT LAIN
   ===================================================================== */

/* ---------------------------------------------------------------------
   1. KONFIGURASI
   Ubah nilai di bawah ini sesuai kebutuhan toko Anda.
--------------------------------------------------------------------- */
const CONFIG = {
  WHATSAPP_NUMBER: "6283173705726", // GANTI dengan nomor WhatsApp toko (format 62xxxx, tanpa tanda +)
  FEE_PERCENT: 10,                  // Fee/Pajak dalam persen
  MAX_QTY_PER_PRODUCT: 1            // Maksimal pembelian per produk dalam satu transaksi
};

/* ---------------------------------------------------------------------
   2. DATA PRODUK
   // TAMBAHKAN PRODUK BARU DI SINI
   Salin salah satu baris objek produk di bawah, lalu ubah isinya.
   PENTING: id produk di sini harus SAMA dengan id di tabel `products`
   pada database.sql, agar harga di server (payment.php) tetap sinkron.
--------------------------------------------------------------------- */
const PRODUCTS = [
  { id: "P001", name: "Gundam RX-78-2 Model Kit", category: "hobi", price: 350000, icon: "🤖", stock: 15, status: "tersedia", description: "Model kit Gundam RX-78-2 skala 1/144, mudah dirakit tanpa lem." },
  { id: "P002", name: "Diecast Hot Wheels Premium", category: "hobi", price: 150000, icon: "🚗", stock: 20, status: "tersedia", description: "Diecast premium skala 1:64 dengan detail cat original." },
  { id: "P003", name: "Cat Airbrush Set Hobi", category: "hobi", price: 220000, icon: "🎨", stock: 10, status: "tersedia", description: "Set cat airbrush 6 warna untuk finishing model kit." },
  { id: "P004", name: "Action Figure Naruto Uzumaki", category: "mainan", price: 275000, icon: "🧍", stock: 8, status: "tersedia", description: "Action figure Naruto Uzumaki tinggi 15cm, full articulation." },
  { id: "P005", name: "Mini Figure Chibi Anime", category: "mainan", price: 85000, icon: "🧸", stock: 25, status: "tersedia", description: "Mini figure chibi karakter anime populer." },
  { id: "P006", name: "Puzzle 1000 Pcs Pemandangan", category: "mainan", price: 120000, icon: "🧩", stock: 12, status: "tersedia", description: "Puzzle 1000 keping dengan gambar pemandangan alam." },
  { id: "P007", name: "Figure Koleksi One Piece Luffy", category: "koleksi", price: 450000, icon: "🏴‍☠️", stock: 5, status: "tersedia", description: "Figure koleksi Luffy edisi terbatas, box mulus." },
  { id: "P008", name: "Diecast Koleksi Mobil Klasik", category: "koleksi", price: 320000, icon: "🚙", stock: 6, status: "tersedia", description: "Diecast mobil klasik untuk koleksi, skala 1:18." },
  { id: "P009", name: "Merchandise Poster Anime Set", category: "koleksi", price: 60000, icon: "🖼️", stock: 30, status: "tersedia", description: "Set poster anime resmi isi 5 lembar." },
  { id: "P010", name: "Keychain Aksesoris Gaming", category: "aksesoris", price: 35000, icon: "🔑", stock: 40, status: "tersedia", description: "Gantungan kunci akrilik tema gaming." },
  { id: "P011", name: "Voucher Mobile Legends 500 Diamond", category: "voucher", price: 125000, icon: "🎮", stock: 999, status: "tersedia", description: "Top up 500 Diamond Mobile Legends, proses otomatis." },
  { id: "P012", name: "Voucher Free Fire 720 Diamond", category: "voucher", price: 110000, icon: "🎮", stock: 999, status: "tersedia", description: "Top up 720 Diamond Free Fire, proses otomatis." },
  { id: "P013", name: "Voucher PUBG Mobile 660 UC", category: "voucher", price: 150000, icon: "🎮", stock: 999, status: "tersedia", description: "Top up 660 UC PUBG Mobile, proses otomatis." },
  { id: "P014", name: "Voucher Valorant Points 1000 VP", category: "voucher", price: 145000, icon: "🎮", stock: 999, status: "tersedia", description: "Top up 1000 Valorant Points, proses otomatis." },
  { id: "P015", name: "Voucher Roblox 800 Robux", category: "voucher", price: 135000, icon: "🎮", stock: 999, status: "tersedia", description: "Top up 800 Robux, proses otomatis." },
  { id: "P016", name: "Steam Wallet Code Rp100.000", category: "digital", price: 100000, icon: "💳", stock: 999, status: "tersedia", description: "Kode Steam Wallet senilai Rp100.000." }
];

/* ---------------------------------------------------------------------
   3. STATE & UTILITAS
--------------------------------------------------------------------- */
let currentFilter = "semua";
let currentSort = "terbaru";
let currentSearch = "";

// Ambil keranjang dari localStorage (agar tersimpan sementara)
function getCart() {
  try {
    return JSON.parse(localStorage.getItem("warper_cart")) || [];
  } catch (e) {
    return [];
  }
}

function saveCart(cart) {
  localStorage.setItem("warper_cart", JSON.stringify(cart));
}

// Format angka menjadi Rupiah, contoh: 100000 -> "Rp100.000"
function formatRupiah(angka) {
  return "Rp" + Math.round(angka).toLocaleString("id-ID");
}

function findProduct(id) {
  return PRODUCTS.find(function (p) { return p.id === id; });
}

/* ---------------------------------------------------------------------
   4. RENDER PRODUK (grid, filter, search, sort)
--------------------------------------------------------------------- */
function getFilteredProducts() {
  let list = PRODUCTS.slice();

  // Filter kategori
  if (currentFilter !== "semua") {
    list = list.filter(function (p) { return p.category === currentFilter; });
  }

  // Search realtime (nama + kategori)
  if (currentSearch.trim() !== "") {
    const q = currentSearch.trim().toLowerCase();
    list = list.filter(function (p) {
      return p.name.toLowerCase().includes(q) || p.category.toLowerCase().includes(q);
    });
  }

  // Sorting
  if (currentSort === "termurah") {
    list.sort(function (a, b) { return a.price - b.price; });
  } else if (currentSort === "termahal") {
    list.sort(function (a, b) { return b.price - a.price; });
  } else if (currentSort === "az") {
    list.sort(function (a, b) { return a.name.localeCompare(b.name); });
  }
  // "terbaru" = urutan asli array (produk baru ditambahkan di akhir array)

  return list;
}

function createProductCard(product) {
  const cart = getCart();
  const itemInCart = cart.find(function (i) { return i.id === product.id; });
  const isOutOfStock = product.status !== "tersedia" || product.stock <= 0;
  const isMaxInCart = itemInCart && itemInCart.qty >= CONFIG.MAX_QTY_PER_PRODUCT;

  const card = document.createElement("div");
  card.className = "product-card";
  card.innerHTML =
    '<div class="product-img">' + product.icon + '</div>' +
    '<div class="product-info">' +
      '<span class="product-category">' + product.category + '</span>' +
      '<span class="product-name">' + product.name + '</span>' +
      '<span class="product-price">' + formatRupiah(product.price) + '</span>' +
      '<span class="product-stock ' + (isOutOfStock ? 'out' : '') + '">' +
        (isOutOfStock ? 'Stok Habis' : 'Stok: ' + product.stock) +
      '</span>' +
      '<button class="add-cart-btn" ' + ((isOutOfStock || isMaxInCart) ? 'disabled' : '') + '>' +
        (isMaxInCart ? 'Sudah di Keranjang' : (isOutOfStock ? 'Stok Habis' : 'Tambah ke Keranjang')) +
      '</button>' +
    '</div>';

  const btn = card.querySelector(".add-cart-btn");
  btn.addEventListener("click", function () {
    addToCart(product.id);
  });

  return card;
}

function renderProducts() {
  const grid = document.getElementById("productGrid");
  const voucherGrid = document.getElementById("voucherGrid");
  const emptyState = document.getElementById("emptyState");

  const filtered = getFilteredProducts();

  grid.innerHTML = "";
  if (filtered.length === 0) {
    emptyState.style.display = "block";
  } else {
    emptyState.style.display = "none";
    filtered.forEach(function (p) {
      grid.appendChild(createProductCard(p));
    });
  }

  // Bagian "Voucher Game Populer" selalu menampilkan produk kategori voucher
  voucherGrid.innerHTML = "";
  PRODUCTS.filter(function (p) { return p.category === "voucher"; })
    .forEach(function (p) { voucherGrid.appendChild(createProductCard(p)); });
}

/* ---------------------------------------------------------------------
   5. KERANJANG (CART)
--------------------------------------------------------------------- */
function addToCart(productId) {
  const product = findProduct(productId);
  if (!product) return;

  let cart = getCart();
  const existing = cart.find(function (i) { return i.id === productId; });

  // ATURAN: maksimal 1 unit per produk per transaksi
  if (existing) {
    alert("Produk ini maksimal dibeli 1 unit per transaksi.");
    return;
  }

  cart.push({ id: product.id, name: product.name, price: product.price, qty: 1 });
  saveCart(cart);
  renderCart();
  renderProducts();
  openCart();
}

function removeFromCart(productId) {
  let cart = getCart();
  cart = cart.filter(function (i) { return i.id !== productId; });
  saveCart(cart);
  renderCart();
  renderProducts();
}

function calculateCartTotals(cart) {
  const subtotal = cart.reduce(function (sum, item) { return sum + (item.price * item.qty); }, 0);
  const fee = subtotal * (CONFIG.FEE_PERCENT / 100);
  const total = subtotal + fee;
  return { subtotal: subtotal, fee: fee, total: total };
}

function renderCart() {
  const cart = getCart();
  const cartItemsEl = document.getElementById("cartItems");
  const cartEmptyMsg = document.getElementById("cartEmptyMsg");
  const cartCount = document.getElementById("cartCount");

  cartItemsEl.innerHTML = "";

  if (cart.length === 0) {
    cartItemsEl.appendChild(cartEmptyMsg);
    cartEmptyMsg.style.display = "block";
  } else {
    cart.forEach(function (item) {
      const row = document.createElement("div");
      row.className = "cart-item";
      row.innerHTML =
        '<div class="cart-item-info">' +
          '<div class="cart-item-name">' + item.name + '</div>' +
          '<div class="cart-item-price">' + formatRupiah(item.price) + ' x ' + item.qty + '</div>' +
        '</div>' +
        '<button class="cart-item-remove">Hapus</button>';
      row.querySelector(".cart-item-remove").addEventListener("click", function () {
        removeFromCart(item.id);
      });
      cartItemsEl.appendChild(row);
    });
  }

  const totals = calculateCartTotals(cart);
  document.getElementById("cartSubtotal").textContent = formatRupiah(totals.subtotal);
  document.getElementById("cartFee").textContent = formatRupiah(totals.fee);
  document.getElementById("cartTotal").textContent = formatRupiah(totals.total);
  cartCount.textContent = cart.length;
}

function openCart() {
  document.getElementById("cartSidebar").classList.add("open");
  document.getElementById("cartOverlay").classList.add("open");
}
function closeCart() {
  document.getElementById("cartSidebar").classList.remove("open");
  document.getElementById("cartOverlay").classList.remove("open");
}

/* ---------------------------------------------------------------------
   6. CHECKOUT & PEMBAYARAN (Duitku)
--------------------------------------------------------------------- */
function openCheckout() {
  const cart = getCart();
  if (cart.length === 0) {
    alert("Keranjang masih kosong.");
    return;
  }

  const tbody = document.getElementById("checkoutItemsBody");
  tbody.innerHTML = "";
  cart.forEach(function (item) {
    const tr = document.createElement("tr");
    tr.innerHTML = "<td>" + item.name + " x" + item.qty + "</td><td>" + formatRupiah(item.price * item.qty) + "</td>";
    tbody.appendChild(tr);
  });

  const totals = calculateCartTotals(cart);
  document.getElementById("checkoutSubtotal").textContent = formatRupiah(totals.subtotal);
  document.getElementById("checkoutFee").textContent = formatRupiah(totals.fee);
  document.getElementById("checkoutTotal").textContent = formatRupiah(totals.total);

  document.getElementById("checkoutStatusMsg").textContent = "";
  document.getElementById("checkoutStatusMsg").className = "checkout-note";

  closeCart();
  document.getElementById("checkoutOverlay").classList.add("open");
}

function closeCheckout() {
  document.getElementById("checkoutOverlay").classList.remove("open");
}

// Validasi sederhana nomor WhatsApp Indonesia (08xx atau 62xx, 9-15 digit)
function isValidWhatsApp(value) {
  const cleaned = value.replace(/[\s-]/g, "");
  return /^(0|62)8[0-9]{8,13}$/.test(cleaned);
}

function isValidEmail(value) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
}

function handleCheckoutSubmit(e) {
  e.preventDefault();

  const name = document.getElementById("custName").value.trim();
  const wa = document.getElementById("custWa").value.trim();
  const email = document.getElementById("custEmail").value.trim();
  const notes = document.getElementById("custNotes").value.trim();

  let valid = true;
  document.getElementById("errName").textContent = "";
  document.getElementById("errWa").textContent = "";
  document.getElementById("errEmail").textContent = "";

  if (name.length < 3) {
    document.getElementById("errName").textContent = "Nama lengkap minimal 3 karakter.";
    valid = false;
  }
  if (!isValidWhatsApp(wa)) {
    document.getElementById("errWa").textContent = "Nomor WhatsApp tidak valid.";
    valid = false;
  }
  if (!isValidEmail(email)) {
    document.getElementById("errEmail").textContent = "Format email tidak valid.";
    valid = false;
  }
  if (!valid) return;

  const cart = getCart();
  if (cart.length === 0) {
    alert("Keranjang masih kosong.");
    return;
  }

  const payBtn = document.getElementById("payBtn");
  const statusMsg = document.getElementById("checkoutStatusMsg");
  payBtn.disabled = true;
  payBtn.textContent = "Memproses...";
  statusMsg.className = "checkout-note";
  statusMsg.textContent = "Sedang membuat transaksi pembayaran...";

  // Kirim data ke backend PHP (payment.php).
  // Harga TIDAK dipercaya dari sini secara final; payment.php akan
  // menghitung ulang subtotal, fee, dan total dari data produk di server.
  fetch("payment.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      customer: { name: name, whatsapp: wa, email: email, notes: notes },
      items: cart.map(function (i) { return { id: i.id, qty: i.qty }; })
    })
  })
    .then(function (res) { return res.json(); })
    .then(function (data) {
      if (data.success && data.paymentUrl) {
        statusMsg.className = "checkout-note success";
        statusMsg.textContent = "Berhasil! Mengarahkan ke halaman pembayaran Duitku...";
        localStorage.removeItem("warper_cart");
        window.location.href = data.paymentUrl;
      } else {
        statusMsg.className = "checkout-note error";
        statusMsg.textContent = data.message || "Gagal membuat transaksi. Silakan coba lagi.";
        payBtn.disabled = false;
        payBtn.textContent = "Bayar Sekarang";
      }
    })
    .catch(function () {
      statusMsg.className = "checkout-note error";
      statusMsg.textContent = "Terjadi kesalahan koneksi ke server. Silakan coba lagi.";
      payBtn.disabled = false;
      payBtn.textContent = "Bayar Sekarang";
    });
}

/* ---------------------------------------------------------------------
   7. HEADER / MENU / EVENT LAIN
--------------------------------------------------------------------- */
function setupWhatsAppButton() {
  const wa = document.getElementById("whatsappFloat");
  const footerLink = document.getElementById("footerContactLink");
  const message = encodeURIComponent("Halo WARPER OFFICIAL, saya ingin bertanya mengenai produk.");
  const link = "https://wa.me/" + CONFIG.WHATSAPP_NUMBER + "?text=" + message;
  wa.href = link;
  footerLink.addEventListener("click", function (e) {
    e.preventDefault();
    window.open(link, "_blank");
  });
}

function setupEventListeners() {
  // Filter kategori
  document.querySelectorAll(".filter-btn").forEach(function (btn) {
    btn.addEventListener("click", function () {
      document.querySelectorAll(".filter-btn").forEach(function (b) { b.classList.remove("active"); });
      btn.classList.add("active");
      currentFilter = btn.dataset.filter;
      renderProducts();
    });
  });

  // Sorting
  document.getElementById("sortSelect").addEventListener("change", function (e) {
    currentSort = e.target.value;
    renderProducts();
  });

  // Search realtime
  document.getElementById("searchInput").addEventListener("input", function (e) {
    currentSearch = e.target.value;
    renderProducts();
  });
  document.getElementById("searchBtn").addEventListener("click", function () {
    document.getElementById("produk").scrollIntoView({ behavior: "smooth" });
  });

  // Keranjang
  document.getElementById("cartBtn").addEventListener("click", openCart);
  document.getElementById("closeCartBtn").addEventListener("click", closeCart);
  document.getElementById("cartOverlay").addEventListener("click", closeCart);
  document.getElementById("checkoutBtn").addEventListener("click", openCheckout);

  // Checkout modal
  document.getElementById("closeCheckoutBtn").addEventListener("click", closeCheckout);
  document.getElementById("checkoutForm").addEventListener("submit", handleCheckoutSubmit);

  // Menu hamburger (mobile)
  document.getElementById("hamburgerBtn").addEventListener("click", function () {
    document.getElementById("mobileMenu").classList.toggle("open");
  });
  document.querySelectorAll("#mobileMenu a").forEach(function (a) {
    a.addEventListener("click", function () {
      document.getElementById("mobileMenu").classList.remove("open");
    });
  });
}

/* ---------------------------------------------------------------------
   INISIALISASI
--------------------------------------------------------------------- */
document.addEventListener("DOMContentLoaded", function () {
  renderProducts();
  renderCart();
  setupWhatsAppButton();
  setupEventListeners();
});

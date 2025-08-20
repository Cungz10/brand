// ComeTooSee - Versi DB (tanpa localStorage)
let products = [];

// Load products (list all)
function loadProducts() {
  return fetch('get_products.php')
    .then(response => {
      if (!response.ok) throw new Error('Failed to fetch products');
      return response.json();
    })
    .then(data => {
      products = data;
      return data;
    })
    .catch(err => {
      console.error("Gagal load products:", err);
      return [];
    });
}

// Get single product (from array cache)
function getProductById(id) {
  return products.find(p => p.id == id);
}

// === CART FUNCTIONS (DB) ===

// Tambah ke cart simple (default qty=1)
function addToCartSimple(productId) {
  const user = JSON.parse(localStorage.getItem('ComeTooSee_user') || 'null');
  if (!user) {
    alert('Login dulu bro biar bisa tambah ke keranjang!');
    window.location.href = 'login.html';
    return;
  }
  fetch('create_order.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `product_id=${productId}&quantity=1&user_id=${user.id}`
  })
  .then(r => r.json())
  .then(res => {
    if (res.success) {
      alert("Produk berhasil ditambahkan ke keranjang!");
      updateCartCount();
    } else {
      alert("Gagal tambah produk: " + res.message);
    }
  })
  .catch(err => {
    console.error("Error:", err);
    alert("Terjadi error saat menambahkan ke keranjang.");
  });
}

// Tambah dengan detail (size, color, qty)
function addToCart(productId, size, color, quantity = 1) {
  const user = JSON.parse(localStorage.getItem('ComeTooSee_user') || 'null');
  if (!user) {
    alert('Login dulu bro biar bisa tambah ke keranjang!');
    window.location.href = 'login.html';
    return;
  }
  fetch('create_order.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `product_id=${productId}&size=${encodeURIComponent(size)}&color=${encodeURIComponent(color)}&quantity=${quantity}&user_id=${user.id}`
  })
  .then(r => r.json())
  .then(res => {
    if (res.success) {
      alert("Produk berhasil ditambahkan ke keranjang!");
      updateCartCount();
    } else {
      alert("Gagal tambah produk: " + res.message);
    }
  })
  .catch(err => {
    console.error("Error:", err);
    alert("Terjadi error saat menambahkan ke keranjang.");
  });
}

// Hapus item dari cart
function removeFromCart(orderId) {
  const user = JSON.parse(localStorage.getItem('ComeTooSee_user') || 'null');
  if (!user) {
    alert('Login dulu bro biar bisa hapus item!');
    window.location.href = 'login.html';
    return;
  }
  fetch('remove_order.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `order_id=${orderId}&user_id=${user.id}`
  })
  .then(r => r.json())
  .then(res => {
    if (res.success) {
      updateCartPage();
      updateCartCount();
    } else {
      alert("Gagal hapus item: " + res.message);
    }
  });
}

// Update quantity di cart
function updateCartQuantity(orderId, quantity) {
  const user = JSON.parse(localStorage.getItem('ComeTooSee_user') || 'null');
  if (!user) {
    alert('Login dulu bro biar bisa update qty!');
    window.location.href = 'login.html';
    return;
  }
  fetch('update_order.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `order_id=${orderId}&quantity=${quantity}&user_id=${user.id}`
  })
  .then(r => r.json())
  .then(res => {
    if (res.success) {
      updateCartPage();
      updateCartCount();
    } else {
      alert("Gagal update qty: " + res.message);
    }
  });
}

// Hitung jumlah item di cart
function updateCartCount() {
  const user = JSON.parse(localStorage.getItem('ComeTooSee_user') || 'null');
  if (!user) {
    document.querySelectorAll('#cart-count').forEach(el => {
      el.textContent = 0;
    });
    return;
  }
  fetch('get_orders.php?user_id=' + user.id)
    .then(r => r.json())
    .then(data => {
      let totalItems = 0;
      if (Array.isArray(data)) {
        data.forEach(item => {
          // support different property names returned by API
          const qty = parseInt(item.quantity ?? item.qty ?? item.qty_order ?? 0);
          totalItems += isNaN(qty) ? 0 : qty;
        });
      }
      document.querySelectorAll('#cart-count').forEach(el => {
        el.textContent = totalItems;
      });
    })
    .catch(err => console.error("Gagal ambil cart count:", err));
}

// === RENDER FUNCTIONS ===

// Render halaman cart
function updateCartPage() {
  const cartList = document.getElementById('cart-list');
  const cartSummary = document.getElementById('cart-summary');
  if (!cartList || !cartSummary) return;

  const user = JSON.parse(localStorage.getItem('ComeTooSee_user') || 'null');
  if (!user) {
    cartList.innerHTML = '<p style="text-align:center; margin:2rem 0;">Login dulu bro biar bisa lihat keranjang!</p>';
    cartSummary.innerHTML = '';
    return;
  }
  fetch('get_orders.php?user_id=' + user.id)
    .then(r => r.json())
    .then(cart => {
      if (cart.length === 0) {
        cartList.innerHTML = '<p style="text-align:center; margin:2rem 0;">Keranjang kosong! <a href="shop.html">Belanja dulu</a></p>';
        cartSummary.innerHTML = '';
        return;
      }

      // render list item
      cartList.innerHTML = cart.map(item => `
        <div class="cart-item">
          <img src="${item.img}" alt="${item.title}" style="width:80px;height:80px;object-fit:cover;border-radius:8px;margin-right:1rem;">
          <div style="flex:1">
            <h4>${item.title}</h4>
            <p>Size: ${item.size || '-'} | Color: ${item.color || '-'}</p>
            <p><strong>Rp ${Number(item.price).toLocaleString()}</strong></p>
          </div>
          <div style="display:flex;align-items:center;gap:.5rem;">
            <button onclick="updateCartQuantity(${item.id}, ${item.quantity - 1})">-</button>
            <span>${item.quantity}</span>
            <button onclick="updateCartQuantity(${item.id}, ${item.quantity + 1})">+</button>
            <button onclick="removeFromCart(${item.id})" style="color:red;">Hapus</button>
          </div>
        </div>
      `).join('');

      // hitung total
      const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
      const shipping = subtotal > 200000 ? 0 : 15000;
      const total = subtotal + shipping;

      cartSummary.innerHTML = `
        <h3>Ringkasan Pesanan</h3>
        <p>Subtotal: Rp ${subtotal.toLocaleString()}</p>
        <p>Ongkir: ${shipping === 0 ? 'GRATIS' : 'Rp ' + shipping.toLocaleString()}</p>
        <hr>
        <p><strong>Total: Rp ${total.toLocaleString()}</strong></p>
      `;
    });
}

// Render halaman product detail
function renderProductDetail() {
  const urlParams = new URLSearchParams(window.location.search);
  const productId = parseInt(urlParams.get('id'));
  const detailDiv = document.getElementById('product-detail');
  if (!productId || !detailDiv) return;

  fetch('get_product.php?id=' + productId)
    .then(r => r.json())
    .then(product => {
      if (!product) {
        detailDiv.innerHTML = '<p>Produk tidak ditemukan!</p>';
        return;
      }
      detailDiv.innerHTML = `
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:2rem;">
          <div>
            <img src="${product.img}" alt="${product.title}" style="width:100%;border-radius:8px;">
          </div>
          <div>
            <h1>${product.title}</h1>
            <p style="font-size:1.5rem;font-weight:700;color:var(--accent);">Rp ${product.price.toLocaleString()}</p>
            <p>${product.description}</p>
            <div>
              <label>Size:</label>
              <select id="size-select">${product.sizes.map(s => `<option value="${s}">${s}</option>`).join('')}</select>
            </div>
            <div>
              <label>Color:</label>
              <select id="color-select">${product.colors.map(c => `<option value="${c}">${c}</option>`).join('')}</select>
            </div>
            <div>
              <label>Qty:</label>
              <input type="number" id="quantity-input" value="1" min="1" max="10">
            </div>
            <button onclick="addToCartFromDetail()">Tambah ke Keranjang</button>
          </div>
        </div>
      `;
    });
}

// handle add to cart dari product detail
function addToCartFromDetail() {
  const urlParams = new URLSearchParams(window.location.search);
  const productId = parseInt(urlParams.get('id'));
  const size = document.getElementById('size-select').value;
  const color = document.getElementById('color-select').value;
  const quantity = parseInt(document.getElementById('quantity-input').value);
  addToCart(productId, size, color, quantity);
}

// === INIT PAGE ===
function initializePage() {
  updateCartCount();

  const path = window.location.pathname;
  const page = path.substring(path.lastIndexOf('/') + 1);

  if (page === 'product.html') {
    renderProductDetail();
  }
  if (page === 'cart.html') {
    updateCartPage();
  }
}

// Jalankan pas DOM ready
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initializePage);
} else {
  initializePage();
}

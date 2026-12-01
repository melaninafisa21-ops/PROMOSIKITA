const APP_KEY = 'promosikita_state_v1';

const baseState = {
  users: [
    { id: 1, name: 'Admin PromosiKita', email: 'admin@promosikita.id', password: 'admin123', role: 'admin' },
    { id: 2, name: 'Toko Rasa Nusantara', email: 'seller@demo.com', password: 'seller123', role: 'seller', storeName: 'Rasa Nusantara' }
  ],
  products: [
    { id: 1, title: 'Dress Muslim Casual', category: 'Pakaian', price: 179000, store: 'Rasa Nusantara', status: 'approved', link: 'https://wa.me/6281234567890?text=Halo%20saya%20mau%20pesan%20Dress%20Muslim%20Casual', clicks: 128, emoji: '👗' },
    { id: 2, title: 'Snack Lokal Lezat', category: 'Makanan', price: 35000, store: 'Kue Nusantara', status: 'approved', link: 'https://tokopedia.com', clicks: 96, emoji: '🍜' },
    { id: 3, title: 'Skincare Glow', category: 'Kosmetik', price: 120000, store: 'Glow Beauty', status: 'approved', link: 'https://shopee.co.id', clicks: 141, emoji: '💄' },
    { id: 4, title: 'Elegant Everyday Bag', category: 'Tas', price: 210000, store: 'Diva Accesories', status: 'approved', link: 'https://wa.me/6281234567890?text=Halo%20saya%20mau%20pesan%20tas', clicks: 74, emoji: '👜' },
    { id: 5, title: 'Anyaman Tradisional', category: 'Kerajinan', price: 140000, store: 'Karya Banjar', status: 'pending', link: 'https://tokopedia.com', clicks: 18, emoji: '🎨' },
    { id: 6, title: 'Outerwear Casual', category: 'Pakaian', price: 260000, store: 'Street Mode', status: 'rejected', link: 'https://shopee.co.id', clicks: 9, emoji: '🧥' }
  ],
  currentUser: null
};

function getState() {
  const raw = localStorage.getItem(APP_KEY);

  if (!raw) {
    localStorage.setItem(APP_KEY, JSON.stringify(baseState));
    return structuredClone(baseState);
  }

  try {
    return JSON.parse(raw);
  } catch (error) {
    localStorage.setItem(APP_KEY, JSON.stringify(baseState));
    return structuredClone(baseState);
  }
}

function saveState(state) {
  localStorage.setItem(APP_KEY, JSON.stringify(state));
}

function setCurrentUser(user) {
  const state = getState();
  state.currentUser = user;
  saveState(state);
}

function getCurrentUser() {
  const state = getState();
  return state.currentUser;
}

function logoutUser() {
  const state = getState();
  state.currentUser = null;
  saveState(state);
  window.location.href = 'index.html';
}

function formatPrice(value) {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0
  }).format(value);
}

function escapeHTML(value) {
  return String(value).replace(/[&<>"']/g, character => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;'
  })[character]);
}

function validateSalesURL(value) {
  try {
    const url = new URL(value.trim());
    return ['http:', 'https:'].includes(url.protocol) ? url.href : null;
  } catch (error) {
    return null;
  }
}

function getProductLinks(product) {
  const links = Array.isArray(product.links) ? product.links : product.link ? [{ platform: '', url: product.link }] : [];

  return links.map((link) => {
    const url = validateSalesURL(link.url || '');
    if (!url) return null;

    let platform = link.platform || 'Lihat & Beli';
    if (!link.platform) {
      const hostname = new URL(url).hostname.toLowerCase();
      if (hostname.includes('shopee')) platform = 'Shopee';
      else if (hostname.includes('tokopedia')) platform = 'Tokopedia';
      else if (hostname.includes('lazada')) platform = 'Lazada';
      else if (hostname.includes('wa.me') || hostname.includes('whatsapp')) platform = 'WhatsApp';
    }

    return { platform, url };
  }).filter(Boolean);
}

function setUserNav() {
  const userNameEl = document.getElementById('userName');
  const userMetaEl = document.getElementById('userMeta');
  const user = getCurrentUser();

  if (!userNameEl || !userMetaEl) return;

  if (!user) {
    userNameEl.textContent = 'Pengunjung';
    userMetaEl.textContent = 'Belum login';
    return;
  }

  userNameEl.textContent = user.name;
  userMetaEl.textContent = user.role === 'admin' ? 'Admin' : 'Seller';
}

function renderHomeProducts() {
  const container = document.getElementById('productGrid');
  if (!container) return;

  const state = getState();
  const activeFilter = document.querySelector('.filter-btn.active')?.dataset.filter || 'all';

  const visible = state.products.filter((product) => {
    return product.status === 'approved' && (activeFilter === 'all' || product.category.toLowerCase() === activeFilter.toLowerCase());
  });

  container.innerHTML = visible.map(product => `
    <article class="product" data-category="${escapeHTML(product.category)}">
      <div class="product-image">${escapeHTML(product.emoji)}</div>
      <div class="product-body">
        <span class="tag">${escapeHTML(product.category)}</span>
        <h3>${escapeHTML(product.title)}</h3>
        <p>${escapeHTML(product.store)}</p>
        <div class="product-info">
          <span class="price">${formatPrice(product.price)}</span>
        </div>
        <div class="purchase-links">
          ${getProductLinks(product).map(link => `<a class="btn btn-primary product-action" data-track-id="${product.id}" href="${escapeHTML(link.url)}" target="_blank" rel="noopener noreferrer">${escapeHTML(link.platform)}</a>`).join('')}
        </div>
      </div>
    </article>
  `).join('');

  bindProductClickTracking();
}

function bindProductClickTracking() {
  document.querySelectorAll('.product-action').forEach((link) => {
    link.addEventListener('click', () => {
      const productId = Number(link.dataset.trackId);
      const state = getState();
      const product = state.products.find(item => item.id === productId);

      if (!product) return;

      product.clicks = (product.clicks || 0) + 1;
      saveState(state);
    });
  });
}

function bindFilterButtons() {
  document.querySelectorAll('.filter-btn').forEach((button) => {
    button.addEventListener('click', () => {
      document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
      button.classList.add('active');
      renderHomeProducts();
    });
  });
}

function handleLogin() {
  const form = document.getElementById('loginForm');
  if (!form) return;

  form.addEventListener('submit', (event) => {
    event.preventDefault();

    const email = form.email.value.trim();
    const password = form.password.value;
    const state = getState();
    const user = state.users.find(item => item.email.toLowerCase() === email.toLowerCase() && item.password === password);

    if (!user) {
      alert('Email atau password salah. Coba lagi.');
      return;
    }

    setCurrentUser(user);
    if (user.role === 'admin') {
      window.location.href = 'admin.html';
      return;
    }

    window.location.href = 'dashboard.html';
  });
}

function handleRegister() {
  const form = document.getElementById('registerForm');
  if (!form) return;

  form.addEventListener('submit', (event) => {
    event.preventDefault();

    const name = form.querySelector('[name="name"]').value.trim();
    const storeName = form.querySelector('[name="storeName"]').value.trim();
    const email = form.querySelector('[name="email"]').value.trim();
    const password = form.querySelector('[name="password"]').value;
    const state = getState();

    if (state.users.some(user => user.email.toLowerCase() === email.toLowerCase())) {
      alert('Email sudah terdaftar. Silakan gunakan email lain.');
      return;
    }

    const newUser = {
      id: Date.now(),
      name,
      storeName,
      email,
      password,
      role: 'seller'
    };

    state.users.push(newUser);
    state.currentUser = newUser;
    saveState(state);

    alert('Registrasi berhasil. Anda akan masuk ke dashboard seller.');
    window.location.href = 'dashboard.html';
  });
}

function renderDashboard() {
  const user = getCurrentUser();
  const page = document.getElementById('dashboardPage');
  if (!page) return;

  if (!user || !['admin', 'seller'].includes(user.role)) {
    page.innerHTML = '<div class="page-panel"><h1>Akses ditolak</h1><p>Silakan login sebagai admin atau seller untuk mengakses dashboard.</p><a class="btn btn-primary" href="login.html">Masuk</a></div>';
    return;
  }

  const isAdmin = user.role === 'admin';
  const state = getState();
  const sellerProducts = state.products.filter(product => isAdmin || product.store === (user.storeName || user.name));
  const profileTitle = document.querySelector('#dashboardPage aside h3');
  const listingTitle = document.querySelector('#dashboardPage .main-card > h3');
  const historyTitle = document.querySelector('#dashboardPage .main-card h3[style]');
  if (profileTitle) profileTitle.textContent = isAdmin ? 'Profil admin' : 'Profil seller';
  if (listingTitle) listingTitle.textContent = isAdmin ? 'Tambah listing atas nama admin' : 'Tambah listing baru';
  if (historyTitle) historyTitle.textContent = isAdmin ? 'Seluruh listing' : 'Riwayat listing';

  const approved = sellerProducts.filter(product => product.status === 'approved').length;
  const pending = sellerProducts.filter(product => product.status === 'pending').length;
  const clicks = sellerProducts.reduce((total, product) => total + (product.clicks || 0), 0);

  const statItems = document.querySelectorAll('[data-stat]');
  statItems.forEach((item) => {
    const key = item.dataset.stat;
    if (key === 'total') item.textContent = sellerProducts.length;
    if (key === 'approved') item.textContent = approved;
    if (key === 'pending') item.textContent = pending;
    if (key === 'clicks') item.textContent = clicks;
  });

  const tableBody = document.getElementById('sellerTableBody');
  if (tableBody) {
    if (!sellerProducts.length) {
      tableBody.innerHTML = '<tr><td colspan="6" class="empty-state">Belum ada produk yang diposting.</td></tr>';
    } else {
      tableBody.innerHTML = sellerProducts.map(product => `
      <tr>
        <td>${escapeHTML(product.title)}</td>
        <td>${escapeHTML(product.store)}</td>
        <td>${escapeHTML(product.category)}</td>
        <td>${formatPrice(product.price)}</td>
        <td><span class="badge ${escapeHTML(product.status)}">${escapeHTML(product.status)}</span></td>
        <td>${escapeHTML(product.clicks || 0)}</td>
      </tr>
      `).join('');
    }
  }

  const listingForm = document.getElementById('listingForm');
  if (listingForm && !listingForm.dataset.bound) {
    listingForm.dataset.bound = 'true';
    listingForm.addEventListener('submit', (event) => {
      event.preventDefault();
      const productLinks = [...listingForm.querySelectorAll('.sales-link-row')].map((row) => ({
        platform: row.querySelector('[name="platform"]').value,
        url: validateSalesURL(row.querySelector('[name="url"]').value)
      }));

      if (!productLinks.length || productLinks.some(link => !link.url)) {
        alert('Tambahkan minimal satu link penjualan yang valid dengan awalan http:// atau https://.');
        return;
      }

      const payload = {
        id: Date.now(),
        title: listingForm.title.value.trim(),
        category: listingForm.category.value,
        price: Number(listingForm.price.value),
        store: user.storeName || user.name,
        status: 'pending',
        links: productLinks,
        clicks: 0,
        emoji: listingForm.emoji.value || '📦'
      };

      const currentState = getState();
      currentState.products.unshift(payload);
      saveState(currentState);
      alert('Produk berhasil ditambahkan. Status: menunggu moderasi.');
      listingForm.reset();
      salesLinksEditor.innerHTML = `
        <div class="sales-link-row">
          <select name="platform" aria-label="Platform penjualan">
            <option value="Shopee">Shopee</option>
            <option value="Tokopedia">Tokopedia</option>
            <option value="Lazada">Lazada</option>
            <option value="WhatsApp">WhatsApp</option>
            <option value="Lainnya">Lainnya</option>
          </select>
          <input name="url" type="url" placeholder="https://tautan-toko-anda" required />
        </div>
      `;
      renderDashboard();
    });
  }

  const addSalesLinkButton = document.getElementById('addSalesLink');
  const salesLinksEditor = document.getElementById('salesLinks');
  if (addSalesLinkButton && salesLinksEditor && !addSalesLinkButton.dataset.bound) {
    addSalesLinkButton.dataset.bound = 'true';
    addSalesLinkButton.addEventListener('click', () => {
      if (salesLinksEditor.children.length >= 5) {
        alert('Maksimal 5 link penjualan untuk satu produk.');
        return;
      }

      const row = document.createElement('div');
      row.className = 'sales-link-row';
      row.innerHTML = `
        <select name="platform" aria-label="Platform penjualan">
          <option value="Shopee">Shopee</option>
          <option value="Tokopedia">Tokopedia</option>
          <option value="Lazada">Lazada</option>
          <option value="WhatsApp">WhatsApp</option>
          <option value="Lainnya">Lainnya</option>
        </select>
        <input name="url" type="url" placeholder="https://tautan-toko-anda" required />
        <button class="btn btn-danger remove-sales-link" type="button" aria-label="Hapus link">Hapus</button>
      `;
      salesLinksEditor.append(row);
    });

    salesLinksEditor.addEventListener('click', (event) => {
      const removeButton = event.target.closest('.remove-sales-link');
      if (removeButton) removeButton.closest('.sales-link-row').remove();
    });
  }
}

function renderAdminPanel() {
  const page = document.getElementById('adminPage');
  if (!page) return;

  const user = getCurrentUser();
  if (!user || user.role !== 'admin') {
    page.innerHTML = '<div class="page-panel"><h1>Akses admin ditolak</h1><p>Anda harus login sebagai admin.</p><a class="btn btn-primary" href="login.html">Login Admin</a></div>';
    return;
  }

  const state = getState();
  const tableBody = document.getElementById('adminTableBody');
  if (!tableBody) return;

  if (!state.products.length) {
    tableBody.innerHTML = '<tr><td colspan="6" class="empty-state">Belum ada listing.</td></tr>';
    return;
  }

  tableBody.innerHTML = state.products.map((product) => `
    <tr>
      <td>${escapeHTML(product.title)}</td>
      <td>${escapeHTML(product.store)}</td>
      <td>${escapeHTML(product.category)}</td>
      <td>${formatPrice(product.price)}</td>
      <td><span class="badge ${escapeHTML(product.status)}">${escapeHTML(product.status)}</span></td>
      <td>
        <div class="action-group">
          <button class="btn btn-success admin-action" data-id="${escapeHTML(product.id)}" data-action="approved">Approve</button>
          <button class="btn btn-danger admin-action" data-id="${escapeHTML(product.id)}" data-action="rejected">Reject</button>
        </div>
      </td>
    </tr>
  `).join('');

  document.querySelectorAll('.admin-action').forEach((button) => {
    button.addEventListener('click', () => {
      const productId = Number(button.dataset.id);
      const action = button.dataset.action;
      const state = getState();
      const product = state.products.find(item => item.id === productId);

      if (!product) return;

      product.status = action;
      saveState(state);
      renderAdminPanel();
    });
  });
}

function attachAuthLinks() {
  const navUser = document.getElementById('navUser');
  if (!navUser) return;

  const currentUser = getCurrentUser();
  if (currentUser) {
    navUser.innerHTML = `
      <a href="index.html">Beranda</a>
      ${currentUser.role === 'admin'
        ? '<a href="dashboard.html">Dashboard</a><a href="admin.html">Panel Admin</a>'
        : '<a href="dashboard.html">Dashboard Seller</a>'}
      <span>${escapeHTML(currentUser.name)}</span>
      <button class="btn btn-secondary logout-btn">Keluar</button>
    `;

    const logoutBtn = navUser.querySelector('.logout-btn');
    if (logoutBtn) logoutBtn.addEventListener('click', logoutUser);
  } else {
    navUser.innerHTML = `
      <a href="login.html">Login</a>
      <a href="register.html" class="btn btn-secondary">Daftar</a>
    `;
  }
}

function init() {
  attachAuthLinks();
  setUserNav();
  bindFilterButtons();
  renderHomeProducts();
  handleLogin();
  handleRegister();
  renderDashboard();
  renderAdminPanel();

  const yearEl = document.getElementById('year');
  if (yearEl) yearEl.textContent = new Date().getFullYear();

  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register('./sw.js').catch((error) => {
        console.warn('PromosiKita: service worker registration failed.', error);
      });
    });
  }
}

window.addEventListener('DOMContentLoaded', init);

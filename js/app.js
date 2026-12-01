const APP_KEY = 'promosikita_state_v1';

// Keep the demo admin credentials aligned with the PHP/MySQL seed.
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

function clearFormErrors(form) {
  form.querySelectorAll('[data-error-for]').forEach((message) => {
    message.textContent = '';
  });
  form.querySelectorAll('[aria-invalid="true"]').forEach((field) => {
    field.removeAttribute('aria-invalid');
  });
}

function setFieldError(form, fieldName, message) {
  const error = form.querySelector(`[data-error-for="${fieldName}"]`);
  const field = form.querySelector(`[name="${fieldName}"]`);
  if (error) error.textContent = message;
  if (field && message) field.setAttribute('aria-invalid', 'true');
}

function setFormMessage(form, message, type) {
  const element = form.querySelector('.form-message');
  if (!element) return;
  element.textContent = message;
  element.className = `form-message ${type || ''}`;
  element.hidden = !message;
}

function isValidEmail(value) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
}

function validateSalesURL(value) {
  try {
    const trimmed = value.trim();
    const normalized = /^wa\.me\//i.test(trimmed) ? `https://${trimmed}` : trimmed;
    const url = new URL(normalized);
    if (!['http:', 'https:'].includes(url.protocol)) return null;
    if (/^wa\.me\//i.test(trimmed) && url.hostname.toLowerCase() !== 'wa.me') return null;
    return url.href;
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
  const searchTerm = document.getElementById('productSearch')?.value.trim().toLowerCase() || '';

  const visible = state.products.filter((product) => {
    const matchesCategory = activeFilter === 'all' || product.category.toLowerCase() === activeFilter.toLowerCase();
    const matchesSearch = !searchTerm || `${product.title} ${product.category}`.toLowerCase().includes(searchTerm);
    return product.status === 'approved' && matchesCategory && matchesSearch;
  });

  if (!visible.length) {
    container.innerHTML = '<div class="empty-state" role="status" aria-live="polite"><strong>Belum ada produk</strong><br>Belum ditemukan produk yang sesuai pencarian atau kategori.</div>';
    return;
  }

  container.innerHTML = visible.map(product => `
    <article class="product" data-category="${escapeHTML(product.category)}">
      <div class="product-image">
        ${product.imageUrl ? `<img src="${escapeHTML(product.imageUrl)}" alt="Gambar ${escapeHTML(product.title)}" onerror="this.hidden=true;this.nextElementSibling.hidden=false">` : ''}
        <span class="product-image-fallback" ${product.imageUrl ? 'hidden' : ''} role="img" aria-label="Gambar ${escapeHTML(product.title)}">${escapeHTML(product.emoji || '📦')}</span>
      </div>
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

  const searchInput = document.getElementById('productSearch');
  if (searchInput) searchInput.addEventListener('input', renderHomeProducts);
}

function handleLogin() {
  const form = document.getElementById('loginForm');
  if (!form) return;

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    clearFormErrors(form);
    setFormMessage(form, '', '');

    const email = form.email.value.trim();
    const password = form.password.value;
    let valid = true;
    if (!email || !isValidEmail(email)) {
      setFieldError(form, 'email', 'Masukkan alamat email yang valid.');
      valid = false;
    }
    if (!password) {
      setFieldError(form, 'password', 'Password wajib diisi.');
      valid = false;
    } else if (password.length < 6) {
      setFieldError(form, 'password', 'Password minimal 6 karakter.');
      valid = false;
    }
    if (!valid) return;

    const state = getState();
    const user = state.users.find(item => item.email.toLowerCase() === email.toLowerCase() && item.password === password);

    if (!user) {
      setFieldError(form, 'password', 'Email atau password salah.');
      return;
    }

    setCurrentUser(user);
    sessionStorage.setItem('promosikita_notice', 'Login berhasil.');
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
    clearFormErrors(form);
    setFormMessage(form, '', '');

    const name = form.querySelector('[name="name"]').value.trim();
    const storeName = form.querySelector('[name="storeName"]').value.trim();
    const email = form.querySelector('[name="email"]').value.trim();
    const password = form.querySelector('[name="password"]').value;
    const confirmPassword = form.querySelector('[name="confirmPassword"]').value;
    let valid = true;
    if (!name) {
      setFieldError(form, 'name', 'Nama pemilik wajib diisi.');
      valid = false;
    }
    if (!storeName) {
      setFieldError(form, 'storeName', 'Nama toko wajib diisi.');
      valid = false;
    }
    if (!email || !isValidEmail(email)) {
      setFieldError(form, 'email', 'Masukkan alamat email yang valid.');
      valid = false;
    }
    if (password.length < 6) {
      setFieldError(form, 'password', 'Password minimal 6 karakter.');
      valid = false;
    }
    if (password !== confirmPassword) {
      setFieldError(form, 'confirmPassword', 'Konfirmasi password tidak cocok.');
      valid = false;
    }
    if (!valid) return;

    const state = getState();

    if (state.users.some(user => user.email.toLowerCase() === email.toLowerCase())) {
      setFieldError(form, 'email', 'Email sudah terdaftar. Gunakan email lain.');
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

    sessionStorage.setItem('promosikita_notice', 'Registrasi berhasil. Selamat datang!');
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
      tableBody.innerHTML = '<tr><td colspan="7" class="empty-state" role="status" aria-live="polite">Belum ada produk.</td></tr>';
    } else {
      tableBody.innerHTML = sellerProducts.map(product => `
      <tr>
        <td>${escapeHTML(product.title)}</td>
        <td>${escapeHTML(product.store)}</td>
        <td>${escapeHTML(product.category)}</td>
        <td>${formatPrice(product.price)}</td>
        <td><span class="badge ${escapeHTML(product.status)}">${escapeHTML(product.status)}</span></td>
        <td>${escapeHTML(product.clicks || 0)}</td>
        <td class="action-group">
          <button class="btn btn-outline listing-edit" type="button" data-id="${escapeHTML(product.id)}">Edit</button>
          <button class="btn btn-danger listing-delete" type="button" data-id="${escapeHTML(product.id)}">Hapus</button>
        </td>
      </tr>
      `).join('');
    }
  }

  const listingForm = document.getElementById('listingForm');
  const salesLinksEditor = document.getElementById('salesLinks');
  const listingMessage = document.getElementById('listingMessage');
  const submitButton = document.getElementById('listingSubmitButton');
  const cancelEditButton = document.getElementById('cancelListingEdit');
  const notice = sessionStorage.getItem('promosikita_notice');
  if (notice && listingMessage) {
    setFormMessage(listingForm, notice, 'success');
    sessionStorage.removeItem('promosikita_notice');
  }

  if (listingForm && !listingForm.dataset.bound) {
    listingForm.dataset.bound = 'true';
    listingForm.addEventListener('submit', (event) => {
      event.preventDefault();
      clearFormErrors(listingForm);
      setFormMessage(listingForm, '', '');

      const title = listingForm.querySelector('[name="title"]').value.trim();
      const category = listingForm.querySelector('[name="category"]').value;
      const priceValue = listingForm.querySelector('[name="price"]').value.trim();
      const price = Number(priceValue);
      const emoji = listingForm.querySelector('[name="emoji"]').value.trim() || '📦';
      let valid = true;

      if (!title) {
        setFieldError(listingForm, 'title', 'Judul produk wajib diisi.');
        valid = false;
      }
      if (!category) {
        setFieldError(listingForm, 'category', 'Pilih kategori produk.');
        valid = false;
      }
      if (!/^\d+$/.test(priceValue) || !Number.isSafeInteger(price) || price < 1000) {
        setFieldError(listingForm, 'price', 'Harga harus berupa angka bulat minimal Rp1.000.');
        valid = false;
      }

      const linkRows = [...salesLinksEditor.querySelectorAll('.sales-link-row')];
      const productLinks = [];
      linkRows.forEach((row) => {
        const urlInput = row.querySelector('[name="url"]');
        const url = validateSalesURL(urlInput.value);
        const error = row.querySelector('[data-error-for="url"]');
        if (!url) {
          if (error) error.textContent = 'Masukkan URL http://, https://, atau wa.me yang valid.';
          urlInput.setAttribute('aria-invalid', 'true');
          valid = false;
        } else {
          if (error) error.textContent = '';
          urlInput.removeAttribute('aria-invalid');
          productLinks.push({
            platform: row.querySelector('[name="platform"]').value,
            url
          });
        }
      });
      if (linkRows.length === 0 || linkRows.length > 5 || productLinks.length !== linkRows.length) {
        setFieldError(listingForm, 'links', 'Tambahkan 1 sampai 5 link penjualan yang valid.');
        valid = false;
      }
      if (!valid) return;

      const currentState = getState();
      const editingId = Number(listingForm.dataset.editingId || 0);
      if (editingId) {
        const product = currentState.products.find(item => item.id === editingId);
        if (!product || !(user.role === 'admin' || product.store === (user.storeName || user.name))) {
          setFormMessage(listingForm, 'Anda tidak memiliki izin untuk mengubah listing ini.', 'error');
          return;
        }
        product.title = title;
        product.category = category;
        product.price = price;
        product.emoji = emoji;
        product.links = productLinks;
        if (user.role !== 'admin') product.status = 'pending';
        setFormMessage(listingForm, 'Listing berhasil diperbarui.', 'success');
      } else {
        currentState.products.unshift({
          id: Date.now(),
          title,
          category,
          price,
          store: user.storeName || user.name,
          status: 'pending',
          links: productLinks,
          clicks: 0,
          emoji
        });
        setFormMessage(listingForm, 'Listing berhasil ditambahkan dan menunggu moderasi.', 'success');
      }
      saveState(currentState);
      delete listingForm.dataset.editingId;
      listingForm.reset();
      submitButton.textContent = 'Posting listing';
      cancelEditButton.hidden = true;
      salesLinksEditor.innerHTML = `
        <div class="sales-link-row">
          <label class="sr-only" for="platform-0">Platform penjualan 1</label>
          <select id="platform-0" name="platform">
            <option value="Shopee">Shopee</option>
            <option value="Tokopedia">Tokopedia</option>
            <option value="Lazada">Lazada</option>
            <option value="WhatsApp">WhatsApp</option>
            <option value="Lainnya">Lainnya</option>
          </select>
          <label class="sr-only" for="url-0">Link penjualan 1</label>
          <input id="url-0" name="url" type="text" inputmode="url" placeholder="https://tautan-toko-anda atau wa.me/..." required aria-describedby="urlError0 salesLinksError" />
          <span class="field-error" id="urlError0" data-error-for="url" aria-live="polite"></span>
        </div>
      `;
      renderDashboard();
    });
  }

  const addSalesLinkButton = document.getElementById('addSalesLink');
  if (addSalesLinkButton && salesLinksEditor && !addSalesLinkButton.dataset.bound) {
    addSalesLinkButton.dataset.bound = 'true';
    addSalesLinkButton.addEventListener('click', () => {
      if (salesLinksEditor.children.length >= 5) {
        setFieldError(listingForm, 'links', 'Maksimal 5 link penjualan untuk satu produk.');
        return;
      }

      const row = document.createElement('div');
      row.className = 'sales-link-row';
      const fieldId = `sales-link-${Date.now()}-${salesLinksEditor.children.length}`;
      const platformLabel = document.createElement('label');
      platformLabel.className = 'sr-only';
      platformLabel.htmlFor = `${fieldId}-platform`;
      platformLabel.textContent = `Platform penjualan ${salesLinksEditor.children.length + 1}`;
      const platformSelect = document.createElement('select');
      platformSelect.name = 'platform';
      platformSelect.id = `${fieldId}-platform`;
      platformSelect.innerHTML = `
        <option value="Shopee">Shopee</option>
        <option value="Tokopedia">Tokopedia</option>
        <option value="Lazada">Lazada</option>
        <option value="WhatsApp">WhatsApp</option>
        <option value="Lainnya">Lainnya</option>
      `;
      const urlInput = document.createElement('input');
      urlInput.name = 'url';
      urlInput.type = 'text';
      urlInput.inputMode = 'url';
      urlInput.id = `${fieldId}-url`;
      urlInput.placeholder = 'https://tautan-toko-anda atau wa.me/...';
      urlInput.required = true;
      const urlLabel = document.createElement('label');
      urlLabel.className = 'sr-only';
      urlLabel.htmlFor = urlInput.id;
      urlLabel.textContent = `Link penjualan ${salesLinksEditor.children.length + 1}`;
      urlInput.setAttribute('aria-describedby', `${fieldId}-error salesLinksError`);
      const urlError = document.createElement('span');
      urlError.className = 'field-error';
      urlError.dataset.errorFor = 'url';
      urlError.id = `${fieldId}-error`;
      urlError.setAttribute('aria-live', 'polite');
      const removeButton = document.createElement('button');
      removeButton.className = 'btn btn-danger remove-sales-link';
      removeButton.type = 'button';
      removeButton.setAttribute('aria-label', 'Hapus link');
      removeButton.textContent = 'Hapus';
      row.append(platformLabel, platformSelect, urlLabel, urlInput, urlError, removeButton);
      salesLinksEditor.append(row);
      setFieldError(listingForm, 'links', '');
    });

    salesLinksEditor.addEventListener('click', (event) => {
      const removeButton = event.target.closest('.remove-sales-link');
      if (removeButton) {
        removeButton.closest('.sales-link-row').remove();
        if (salesLinksEditor.querySelectorAll('.sales-link-row').length < 5) setFieldError(listingForm, 'links', '');
      }
    });
  }

  if (cancelEditButton && !cancelEditButton.dataset.bound) {
    cancelEditButton.dataset.bound = 'true';
    cancelEditButton.addEventListener('click', () => {
      delete listingForm.dataset.editingId;
      listingForm.reset();
      clearFormErrors(listingForm);
      setFormMessage(listingForm, '', '');
      salesLinksEditor.innerHTML = `
        <div class="sales-link-row">
          <label class="sr-only" for="platform-0">Platform penjualan 1</label>
          <select id="platform-0" name="platform">
            <option value="Shopee">Shopee</option>
            <option value="Tokopedia">Tokopedia</option>
            <option value="Lazada">Lazada</option>
            <option value="WhatsApp">WhatsApp</option>
            <option value="Lainnya">Lainnya</option>
          </select>
          <label class="sr-only" for="url-0">Link penjualan 1</label>
          <input id="url-0" name="url" type="text" inputmode="url" placeholder="https://tautan-toko-anda atau wa.me/..." required aria-describedby="urlError0 salesLinksError" />
          <span class="field-error" id="urlError0" data-error-for="url" aria-live="polite"></span>
        </div>
      `;
      submitButton.textContent = 'Posting listing';
      cancelEditButton.hidden = true;
    });
  }

  if (tableBody && !tableBody.dataset.actionsBound) {
    tableBody.dataset.actionsBound = 'true';
    tableBody.addEventListener('click', (event) => {
      const editButton = event.target.closest('.listing-edit');
      const deleteButton = event.target.closest('.listing-delete');
      const productId = Number((editButton || deleteButton)?.dataset.id);
      const currentState = getState();
      const product = currentState.products.find(item => item.id === productId);
      if (!product || !(user.role === 'admin' || product.store === (user.storeName || user.name))) return;

      if (deleteButton) {
        if (!window.confirm('Hapus listing ini?')) return;
        currentState.products = currentState.products.filter(item => item.id !== productId);
        saveState(currentState);
        sessionStorage.setItem('promosikita_notice', 'Listing berhasil dihapus.');
        renderDashboard();
        return;
      }

      listingForm.dataset.editingId = String(product.id);
      listingForm.querySelector('[name="title"]').value = product.title;
      listingForm.querySelector('[name="category"]').value = product.category;
      listingForm.querySelector('[name="price"]').value = String(product.price);
      listingForm.querySelector('[name="emoji"]').value = product.emoji || '📦';
      const productLinks = getProductLinks(product);
      salesLinksEditor.innerHTML = productLinks.map((link, index) => `
        <div class="sales-link-row">
          <label class="sr-only" for="platform-${index}">Platform penjualan ${index + 1}</label>
          <select id="platform-${index}" name="platform">
            <option value="Shopee" ${link.platform === 'Shopee' ? 'selected' : ''}>Shopee</option>
            <option value="Tokopedia" ${link.platform === 'Tokopedia' ? 'selected' : ''}>Tokopedia</option>
            <option value="Lazada" ${link.platform === 'Lazada' ? 'selected' : ''}>Lazada</option>
            <option value="WhatsApp" ${link.platform === 'WhatsApp' ? 'selected' : ''}>WhatsApp</option>
            <option value="Lainnya" ${link.platform === 'Lainnya' ? 'selected' : ''}>Lainnya</option>
          </select>
          <label class="sr-only" for="url-${index}">Link penjualan ${index + 1}</label>
          <input id="url-${index}" name="url" type="text" inputmode="url" value="${escapeHTML(link.url)}" required aria-describedby="urlError${index} salesLinksError" />
          <span class="field-error" id="urlError${index}" data-error-for="url" aria-live="polite"></span>
          ${index ? '<button class="btn btn-danger remove-sales-link" type="button">Hapus</button>' : ''}
        </div>
      `).join('');
      submitButton.textContent = 'Simpan perubahan';
      cancelEditButton.hidden = false;
      setFormMessage(listingForm, `Mengedit listing: ${product.title}`, 'success');
      listingForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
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
  const adminMessage = document.getElementById('adminMessage');
  const notice = sessionStorage.getItem('promosikita_admin_notice');
  if (notice && adminMessage) {
    adminMessage.textContent = notice;
    adminMessage.classList.add('success');
    adminMessage.hidden = false;
    sessionStorage.removeItem('promosikita_admin_notice');
  }
  if (!tableBody) return;

  if (!state.products.length) {
    tableBody.innerHTML = '<tr><td colspan="6" class="empty-state" role="status" aria-live="polite">Belum ada produk.</td></tr>';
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
          <button class="btn btn-danger admin-action" data-id="${escapeHTML(product.id)}" data-action="delete">Hapus</button>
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

      if (action === 'delete') {
        if (!window.confirm('Hapus listing ini?')) return;
        state.products = state.products.filter(item => item.id !== productId);
        saveState(state);
        sessionStorage.setItem('promosikita_admin_notice', 'Listing berhasil dihapus.');
        renderAdminPanel();
        return;
      }

      product.status = action;
      saveState(state);
      if (adminMessage) {
        adminMessage.textContent = `Listing berhasil ${action === 'approved' ? 'disetujui' : 'ditolak'}.`;
        adminMessage.classList.remove('error');
        adminMessage.classList.add('success');
        adminMessage.hidden = false;
      }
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

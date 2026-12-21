'use strict';

// Uses apiFetch() and escapeHtml() from /app.js (loaded first).

const LOW_STOCK = 5;
let categoriesById = {};

function money(n) {
  return '$' + Number(n).toFixed(2);
}

function stockLabel(stock) {
  if (stock <= 0) return '<span class="stock out">Out of stock</span>';
  if (stock <= LOW_STOCK) return `<span class="stock low">Only ${stock} left</span>`;
  return '<span class="stock in">In stock</span>';
}

// Returns parsed JSON, or null if the service is down or the body is not JSON.
async function getJson(path) {
  const res = await apiFetch(path);
  if (!res) return { ok: false, status: 0, body: null };
  let body = null;
  try { body = await res.json(); } catch (e) { /* leave null */ }
  return { ok: res.ok, status: res.status, body };
}

async function loadCategories(select) {
  const r = await getJson('/api/catalog/categories');
  if (!r.ok || !r.body || !Array.isArray(r.body.data)) return;
  r.body.data.forEach((c) => {
    categoriesById[c.id] = c.name;
    const opt = document.createElement('option');
    opt.value = String(c.id);
    opt.textContent = c.name;
    select.appendChild(opt);
  });
}

function renderProducts(items) {
  const grid = document.getElementById('products-grid');
  const count = document.getElementById('result-count');

  if (!items.length) {
    grid.innerHTML = '';
    count.textContent = '';
    grid.innerHTML = '<div class="state">No products match your filters. Try a different search or clear the filters.</div>';
    return;
  }

  count.textContent = items.length === 1 ? '1 product' : `${items.length} products`;
  grid.innerHTML = items.map((p) => `
    <a class="product" href="/catalog/product.html?id=${encodeURIComponent(p.id)}">
      <h2>${escapeHtml(p.name)}</h2>
      <span class="cat">${escapeHtml(categoriesById[p.category_id] || '')}</span>
      ${stockLabel(p.stock)}
      <span class="price">${money(p.price)}</span>
    </a>`).join('');
}

async function loadList() {
  const grid = document.getElementById('products-grid');
  const q = document.getElementById('q').value.trim();
  const category = document.getElementById('category').value;

  const params = new URLSearchParams();
  if (category) params.set('category_id', category);
  if (q) params.set('q', q);
  const qs = params.toString();

  const r = await getJson('/api/catalog/products' + (qs ? '?' + qs : ''));
  if (!r.ok || !r.body || !Array.isArray(r.body.data)) {
    document.getElementById('result-count').textContent = '';
    grid.innerHTML = '<div class="state">Products could not be loaded right now. Please try again in a moment.</div>';
    return;
  }
  hideBanner();
  renderProducts(r.body.data);
}

async function initListPage() {
  const select = document.getElementById('category');
  const input = document.getElementById('q');

  await loadCategories(select);

  // Restore filters from the URL so links and refreshes keep working.
  const url = new URLSearchParams(location.search);
  input.value = url.get('q') || '';
  select.value = url.get('category_id') || '';

  let timer = null;
  function sync() {
    const p = new URLSearchParams();
    if (select.value) p.set('category_id', select.value);
    if (input.value.trim()) p.set('q', input.value.trim());
    history.replaceState(null, '', p.toString() ? '?' + p : location.pathname);
    loadList();
  }

  input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(sync, 250); });
  select.addEventListener('change', sync);
  document.getElementById('filters').addEventListener('submit', (e) => e.preventDefault());
  document.getElementById('reset').addEventListener('click', () => {
    input.value = '';
    select.value = '';
    sync();
  });

  loadList();
}


async function initDetailPage() {
  const box = document.getElementById('product-detail');
  const raw = new URLSearchParams(location.search).get('id');
  const id = /^\d+$/.test(raw || '') ? raw : null;

  if (!id) {
    box.innerHTML = '<div class="state">No product selected. Go back and pick one from the list.</div>';
    return;
  }

  const r = await getJson('/api/catalog/products/' + id);

  if (r.status === 404) {
    document.title = 'Product not found – Campus Marketplace';
    box.innerHTML = '<div class="state">This product does not exist or was removed.</div>';
    return;
  }

  if (!r.ok || !r.body) {
    box.innerHTML = '<div class="state">This product could not be loaded right now. Please try again in a moment.</div>';
    return;
  }

  const p = r.body;
  document.title = p.name + ' – Campus Marketplace';

  const cats = await getJson('/api/catalog/categories');
  let catName = '';

  if (cats.ok && cats.body && Array.isArray(cats.body.data)) {
    const c = cats.body.data.find((x) => x.id === p.category_id);
    if (c) catName = c.name;
  }

  box.innerHTML = `
    <article class="detail">
      <h1>${escapeHtml(p.name)}</h1>
      ${stockLabel(p.stock)}
      <div class="price">${money(p.price)}</div>
      <dl>
        <dt>Category</dt><dd>${catName ? escapeHtml(catName) : 'Unknown'}</dd>
        <dt>Available</dt><dd>${Number(p.stock)}</dd>
        <dt>Product ID</dt><dd>${Number(p.id)}</dd>
      </dl>

      <button type="button" id="add-to-cart" ${p.stock <= 0 ? 'disabled' : ''}>
        Add to Cart
      </button>
      <p id="cart-message" role="status"></p>
    </article>`;

  document.getElementById('add-to-cart').addEventListener('click', async () => {
    const button = document.getElementById('add-to-cart');
    const message = document.getElementById('cart-message');

    button.disabled = true;
    message.textContent = 'Adding product...';

    const response = await apiFetch('/api/cart', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({
        product_id: Number(p.id),
        qty: 1
      })
    });

    if (!response) {
      button.disabled = false;
      message.textContent = 'Cart service is unavailable. Please try again.';
      return;
    }

    if (response.status === 401) {
      window.location.href = '/auth/login.html';
      return;
    }

    if (response.ok) {
      message.textContent = 'Product added successfully! ';
      const link = document.createElement('a');
      link.href = '/cart/index.html';
      link.textContent = 'View Cart';
      message.appendChild(link);
    } else {
      const result = await response.json().catch(() => ({}));
      message.textContent = result.error || 'Could not add product to cart.';
      button.disabled = false;
    }
  });
}


document.addEventListener('DOMContentLoaded', () => {
  if (document.getElementById('products-grid')) initListPage();
  else if (document.getElementById('product-detail')) initDetailPage();
});
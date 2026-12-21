
// Shared frontend shell with graceful-degradation helper.

'use strict';

function showBanner(message) {
  const banner = document.getElementById('error-banner');
  if (!banner) return;
  banner.textContent = message;
  banner.style.display = 'block';
}

function hideBanner() {
  const banner = document.getElementById('error-banner');
  if (banner) banner.style.display = 'none';
}

async function apiFetch(path, options = {}) {
  try {
    const res = await fetch(path, {
      credentials: 'same-origin',
      ...options,
    });

    if (res.status === 503) {
      showBanner('A service is temporarily unavailable (503). Some features may not work.');
      return null;
    }

    return res;
  } catch (e) {
    showBanner('A service is unreachable. Some features may not work.');
    return null;
  }
}

async function loadProducts() {
  const res = await apiFetch('/api/catalog/products');
  if (!res || !res.ok) return;

  const body = await res.json();
  const list = document.getElementById('product-list');

  if (!list || !body.data) return;

  list.innerHTML = body.data.map((p) =>
    `<div class="card"><h3>${escapeHtml(p.name)}</h3><p>$${Number(p.price).toFixed(2)}</p></div>`
  ).join('');
}

function escapeHtml(s) {
  return String(s).replace(/[&<>"']/g, (c) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;'
  }[c]));
}

async function logoutUser() {
  hideBanner();

  const res = await apiFetch('/api/auth/logout', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
  });

  if (!res) return;

  if (res.ok) {
    window.location.href = '/auth/login.html';
  }
}

async function renderAuthNav() {
  const nav = document.getElementById('nav');
  if (!nav) return;

  const res = await apiFetch('/api/auth/me');

  if (res && res.ok) {
    const body = await res.json().catch(() => ({}));
    const me = body.data || body;

    nav.innerHTML = `
      <a href="/index.html">Home</a>
      <a href="/catalog/index.html">Catalog</a>
      <a href="/cart/index.html">Cart</a>
      <a href="/orders/index.html">Orders</a>
      <span id="current-user">${escapeHtml(me.username || 'Account')}</span>
      <button type="button" id="logout-btn">Log out</button>
    `;

    document.getElementById('logout-btn')
      ?.addEventListener('click', logoutUser);

    return;
  }

  nav.innerHTML = `
    <a href="/index.html">Home</a>
    <a href="/catalog/index.html">Catalog</a>
    <a href="/cart/index.html">Cart</a>
    <a href="/orders/index.html">Orders</a>
    <a href="/auth/login.html">Log in</a>
    <a href="/auth/register.html">Register</a>
  `;
}

document.addEventListener('DOMContentLoaded', () => {
  if (document.getElementById('product-list')) {
    loadProducts();
  }

  renderAuthNav();
});

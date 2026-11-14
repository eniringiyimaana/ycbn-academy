/* YCBN Academy — shared Vanilla JS (mobile menus, fetch helper, toasts, modals) */
(function () {
  'use strict';

  // --- Mobile public menu ---
  const menuBtn = document.getElementById('mobileMenuBtn');
  const mobileMenu = document.getElementById('mobileMenu');
  if (menuBtn && mobileMenu) {
    menuBtn.addEventListener('click', () => {
      const open = mobileMenu.classList.toggle('hidden');
      menuBtn.setAttribute('aria-expanded', String(!open));
    });
  }

  // --- App sidebar ---
  const sidebar = document.getElementById('appSidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  const toggle = document.getElementById('sidebarToggle');
  function setSidebar(open) {
    if (!sidebar) return;
    sidebar.classList.toggle('-translate-x-full', !open);
    if (backdrop) backdrop.classList.toggle('hidden', !open);
  }
  if (toggle) toggle.addEventListener('click', () => setSidebar(true));
  if (backdrop) backdrop.addEventListener('click', () => setSidebar(false));

  // --- Toasts ---
  window.toast = function (message, type) {
    const container = document.getElementById('toastContainer');
    if (!container) { alert(message); return; }
    const el = document.createElement('div');
    el.className = 'px-4 py-3 rounded-xl shadow-lg text-sm font-medium text-white ' +
      (type === 'error' ? 'bg-red-600' : 'bg-gray-900');
    el.textContent = message;
    container.appendChild(el);
    setTimeout(() => el.remove(), 4000);
  };

  // --- Fetch helper hitting JSON API endpoints ---
  window.api = async function (path, payload) {
    const res = await fetch((window.BASE_URL || '') + '/' + path.replace(/^\//, ''), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF_TOKEN || '' },
      body: JSON.stringify(payload || {}),
      credentials: 'same-origin',
    });
    const data = await res.json().catch(() => ({ success: false, message: 'Unexpected server response' }));
    return data;
  };

  // --- data-confirm buttons/links ---
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (ev) => {
      if (!confirm(el.getAttribute('data-confirm') || 'Are you sure?')) ev.preventDefault();
    });
  });

  // --- Modals: <button data-modal-open="id"> ... <div class="modal hidden" id="id"> ---
  document.querySelectorAll('[data-modal-open]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const m = document.getElementById(btn.getAttribute('data-modal-open'));
      if (m) m.classList.remove('hidden');
    });
  });
  document.querySelectorAll('.modal [data-modal-close]').forEach((btn) => {
    btn.addEventListener('click', () => btn.closest('.modal').classList.add('hidden'));
  });

  // --- Registration form: show/hide guardian block for minors ---
  const dobInput = document.getElementById('date_of_birth');
  const guardianBlock = document.getElementById('guardianSection');
  function checkMinor() {
    if (!dobInput || !guardianBlock) return;
    if (!dobInput.value) { guardianBlock.classList.add('hidden'); return; }
    const dob = new Date(dobInput.value);
    const age = (Date.now() - dob.getTime()) / (365.25 * 24 * 3600 * 1000);
    guardianBlock.classList.toggle('hidden', !(age < 18));
  }
  if (dobInput) { dobInput.addEventListener('change', checkMinor); checkMinor(); }

  // --- Print buttons ---
  document.querySelectorAll('[data-print]').forEach((btn) => {
    btn.addEventListener('click', () => window.print());
  });
})();

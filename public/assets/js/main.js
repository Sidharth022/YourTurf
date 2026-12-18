/**
 * TurfSaaS – Main JavaScript (ES6)
 * Sidebar toggle, tooltips, DOM-template toast alerts, confirm modals, filters.
 * Note: All HTML markup lives in the HTML templates; JS only toggles state/text or clones <template> nodes.
 */

document.addEventListener('DOMContentLoaded', function () {

  /* ============================================================
     SECTION: Sidebar Toggle (Mobile Offcanvas < 992px)
     ============================================================ */
  const sidebar = document.getElementById('tsSidebar');
  const sidebarToggle = document.getElementById('sidebarToggle');
  const sidebarClose = document.getElementById('sidebarClose');
  const sidebarBackdrop = document.getElementById('sidebarBackdrop');

  function openSidebar() {
    if (!sidebar) return;
    sidebar.classList.add('show');
    if (sidebarBackdrop) sidebarBackdrop.classList.add('show');
    document.body.style.overflow = 'hidden';
  }

  function closeSidebar() {
    if (!sidebar) return;
    sidebar.classList.remove('show');
    if (sidebarBackdrop) sidebarBackdrop.classList.remove('show');
    document.body.style.overflow = '';
  }

  if (sidebarToggle) sidebarToggle.addEventListener('click', openSidebar);
  if (sidebarClose) sidebarClose.addEventListener('click', closeSidebar);
  if (sidebarBackdrop) sidebarBackdrop.addEventListener('click', closeSidebar);

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeSidebar();
  });

  if (sidebar) {
    sidebar.querySelectorAll('.nav-link').forEach(function (link) {
      link.addEventListener('click', function () {
        if (window.innerWidth < 992) closeSidebar();
      });
    });
  }

  /* ============================================================
     SECTION: Bootstrap Tooltips Init
     ============================================================ */
  document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
    new bootstrap.Tooltip(el);
  });

  /* ============================================================
     SECTION: Toast Notifications (Toastify Library + Universal DOM Fallback)
     ============================================================ */
  window.showToast = function (message, type) {
    if (!message) return;
    type = type || 'success';

    const palette = {
      success: 'linear-gradient(135deg, #059669 0%, #10B981 100%)',
      danger: 'linear-gradient(135deg, #DC2626 0%, #EF4444 100%)',
      error: 'linear-gradient(135deg, #DC2626 0%, #EF4444 100%)',
      warning: 'linear-gradient(135deg, #D97706 0%, #F59E0B 100%)',
      info: 'linear-gradient(135deg, #0284C7 0%, #0EA5E9 100%)'
    };

    const prefixMap = {
      success: '✓  ',
      danger: '✕  ',
      error: '✕  ',
      warning: '⚠  ',
      info: 'ℹ  '
    };

    const formattedText = (prefixMap[type] || '') + message;

    if (typeof window.Toastify === 'function') {
      window.Toastify({
        text: formattedText,
        duration: 4200,
        gravity: 'top',
        position: 'right',
        close: true,
        stopOnFocus: true,
        // Keep toasts clear of the fixed workspace topbar (user menu sits top-right)
        offset: { x: 0, y: document.querySelector('.ts-topbar') ? 56 : 0 },
        style: {
          background: palette[type] || palette.success,
          color: '#FFFFFF',
          borderRadius: '10px',
          boxShadow: '0 12px 28px rgba(15, 23, 42, 0.16)',
          fontFamily: 'inherit',
          fontSize: '0.875rem',
          fontWeight: '500',
          padding: '12px 18px',
          zIndex: '99999'
        }
      }).showToast();
      return;
    }

    // Fallback floating toast container if Toastify CDN is unreachable
    let stack = document.getElementById('ytFallbackToastStack');
    if (!stack) {
      stack = document.createElement('div');
      stack.id = 'ytFallbackToastStack';
      stack.style.cssText = 'position:fixed;top:18px;right:18px;z-index:99999;display:flex;flex-direction:column;gap:8px;max-width:360px;';
      document.body.appendChild(stack);
    }

    const card = document.createElement('div');
    card.style.cssText = 'padding:12px 16px;border-radius:10px;color:#fff;font-size:0.88rem;font-weight:600;box-shadow:0 12px 28px rgba(15,23,42,0.18);display:flex;align-items:center;justify-content:space-between;gap:10px;';
    card.style.background = type === 'danger' || type === 'error' ? '#DC2626' : (type === 'warning' ? '#D97706' : (type === 'info' ? '#0284C7' : '#059669'));

    const textSpan = document.createElement('span');
    textSpan.textContent = formattedText;
    card.appendChild(textSpan);

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.textContent = '×';
    closeBtn.style.cssText = 'background:transparent;border:0;color:#fff;font-size:1.1rem;line-height:1;cursor:pointer;padding:0 2px;';
    closeBtn.addEventListener('click', function () { card.remove(); });
    card.appendChild(closeBtn);

    stack.appendChild(card);
    setTimeout(function () { card.remove(); }, 4200);
  };

  // Flush server-side Laravel flash notifications cleanly once DOM & Toastify are loaded
  const flashQueueEl = document.getElementById('ytFlashQueue');
  if (flashQueueEl && flashQueueEl.dataset.toasts) {
    try {
      const toasts = JSON.parse(flashQueueEl.dataset.toasts);
      if (Array.isArray(toasts)) {
        toasts.forEach(function (item, idx) {
          setTimeout(function () {
            window.showToast(item.message, item.type);
          }, idx * 180);
        });
      }
    } catch (err) {
      // Ignore malformed flash payload
    }
  }

  /* ============================================================
     SECTION: Confirm Action Popups (SweetAlert2 + Bootstrap Fallback)
     ============================================================ */
  window.confirmAction = function (title, message, callback, options) {
    options = options || {};
    if (typeof window.Swal !== 'undefined') {
      window.Swal.fire({
        title: title || 'Confirm Action',
        text: message || 'Are you sure you want to proceed?',
        icon: options.icon || 'warning',
        showCancelButton: true,
        confirmButtonColor: options.confirmButtonColor || '#DC2626',
        cancelButtonColor: '#64748B',
        confirmButtonText: options.confirmText || 'Yes, Proceed',
        cancelButtonText: options.cancelText || 'Cancel',
        reverseButtons: true
      }).then(function (result) {
        if (result.isConfirmed && typeof callback === 'function') {
          callback();
        }
      });
      return;
    }

    const modal = document.getElementById('confirmModal');
    if (!modal) {
      if (window.confirm(message || title) && typeof callback === 'function') callback();
      return;
    }
    const titleEl = modal.querySelector('.modal-title');
    const msgEl = modal.querySelector('.confirm-message');
    if (titleEl) titleEl.textContent = title;
    if (msgEl) msgEl.textContent = message;

    const confirmBtn = modal.querySelector('.btn-confirm-yes');
    const newBtn = confirmBtn.cloneNode(true);
    confirmBtn.parentNode.replaceChild(newBtn, confirmBtn);

    newBtn.addEventListener('click', function () {
      const instance = bootstrap.Modal.getInstance(modal);
      if (instance) instance.hide();
      if (typeof callback === 'function') callback();
    });
    new bootstrap.Modal(modal).show();
  };

  // Upgrade legacy onsubmit="return confirm(...)" forms & explicit data-swal-confirm forms to SweetAlert2
  document.querySelectorAll('form[onsubmit]').forEach(function (form) {
    const raw = form.getAttribute('onsubmit') || '';
    const match = raw.match(/confirm\((['"])([\s\S]*?)\1\)/);
    if (match && !form.hasAttribute('data-swal-confirm')) {
      form.setAttribute('data-swal-confirm', match[2].replace(/\\'/g, "'"));
      form.removeAttribute('onsubmit');
    }
  });

  document.addEventListener('submit', function (e) {
    const form = e.target.closest('form[data-swal-confirm]');
    if (!form || form.dataset.swalConfirmed === '1') return;
    e.preventDefault();
    const message = form.getAttribute('data-swal-confirm') || 'Are you sure you want to proceed?';
    const title = form.getAttribute('data-swal-title') || 'Confirm Action';
    const btnText = form.getAttribute('data-swal-confirm-text') || 'Yes, Continue';
    const icon = form.getAttribute('data-swal-icon') || 'warning';
    const color = form.getAttribute('data-swal-color') || '#DC2626';
    window.confirmAction(title, message, function () {
      form.dataset.swalConfirmed = '1';
      form.submit();
    }, {
      icon: icon,
      confirmText: btnText,
      confirmButtonColor: color
    });
  });

  document.addEventListener('click', function (e) {
    const trigger = e.target.closest('[data-confirm-title]');
    if (!trigger) return;
    e.preventDefault();
    const title = trigger.getAttribute('data-confirm-title') || 'Confirm Action';
    const message = trigger.getAttribute('data-confirm-message') || 'Are you sure you want to proceed?';
    const toastMsg = trigger.getAttribute('data-confirm-toast') || 'Action completed successfully.';
    const toastType = trigger.getAttribute('data-confirm-type') || 'success';
    confirmAction(title, message, function () {
      showToast(toastMsg, toastType);
    });
  });

  document.addEventListener('click', function (e) {
    const trigger = e.target.closest('[data-demo-toast]');
    if (!trigger) return;
    const msg = trigger.getAttribute('data-demo-toast');
    const type = trigger.getAttribute('data-toast-type') || 'success';
    if (msg) showToast(msg, type);
  });

  /* ============================================================
     SECTION: Generic Table Text & Status Filters
     ============================================================ */
  function applyTableFilters() {
    const tableBody = document.querySelector('.table-turfsaas tbody');
    if (!tableBody) return;

    const textInput = document.getElementById('tableFilterInput');
    const roleFilter = document.getElementById('roleFilterSelect');
    const statusFilter = document.getElementById('statusFilterSelect');

    const query = textInput ? textInput.value.trim().toLowerCase() : '';
    const roleVal = roleFilter ? roleFilter.value.trim().toLowerCase() : 'all';
    const statusVal = statusFilter ? statusFilter.value.trim().toLowerCase() : 'all';

    tableBody.querySelectorAll('tr').forEach(function (row) {
      const text = row.textContent.toLowerCase();
      const rowRole = (row.getAttribute('data-role') || '').toLowerCase();
      const rowStatus = (row.getAttribute('data-status') || '').toLowerCase();

      const matchesText = !query || text.includes(query);
      const matchesRole = roleVal === 'all' || !rowRole || rowRole === roleVal || text.includes(roleVal);
      const matchesStatus = statusVal === 'all' || !rowStatus || rowStatus === statusVal || text.includes(statusVal);

      row.style.display = (matchesText && matchesRole && matchesStatus) ? '' : 'none';
    });
  }

  const tableFilter = document.getElementById('tableFilterInput');
  if (tableFilter) tableFilter.addEventListener('input', applyTableFilters);

  const roleFilterSelect = document.getElementById('roleFilterSelect');
  if (roleFilterSelect) roleFilterSelect.addEventListener('change', applyTableFilters);

  const statusFilterSelect = document.getElementById('statusFilterSelect');
  if (statusFilterSelect) statusFilterSelect.addEventListener('change', applyTableFilters);

  document.querySelectorAll('[data-status-filter]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      e.preventDefault();
      const status = this.getAttribute('data-status-filter').toLowerCase();
      const tableBody = document.querySelector('.table-turfsaas tbody');
      if (!tableBody) return;
      tableBody.querySelectorAll('tr').forEach(function (row) {
        if (status === 'all') {
          row.style.display = '';
        } else {
          const rowStatus = (row.getAttribute('data-status') || '').toLowerCase();
          const badge = row.querySelector('.badge');
          const badgeText = badge ? badge.textContent.trim().toLowerCase() : '';
          row.style.display = (rowStatus === status || badgeText === status) ? '' : 'none';
        }
      });
    });
  });

  /* ============================================================
     SECTION: Tab Persistence (URL hash)
     ============================================================ */
  if (window.location.hash) {
    const tab = document.querySelector('button[data-bs-target="' + window.location.hash + '"]');
    if (tab) new bootstrap.Tab(tab).show();
  }
  document.querySelectorAll('button[data-bs-toggle="tab"]').forEach(function (tab) {
    tab.addEventListener('shown.bs.tab', function (e) {
      history.replaceState(null, null, e.target.getAttribute('data-bs-target'));
    });
  });

  /* ============================================================
     SECTION: "Select All" Checkbox Toggle
     ============================================================ */
  const selectAll = document.getElementById('selectAll');
  if (selectAll) {
    selectAll.addEventListener('change', function () {
      const checked = this.checked;
      document.querySelectorAll('.row-checkbox').forEach(function (cb) {
        cb.checked = checked;
      });
    });
  }

  /* ============================================================
     SECTION: Password Visibility Toggle
     ============================================================ */
  document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const targetId = this.getAttribute('data-toggle-password');
      const input = document.getElementById(targetId);
      if (!input) return;
      const isPassword = input.type === 'password';
      input.type = isPassword ? 'text' : 'password';
      const icon = this.querySelector('i');
      if (icon) {
        icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
      }
    });
  });

  /* ============================================================
     SECTION: Print Button
     ============================================================ */
  document.querySelectorAll('[data-action="print"]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      window.print();
    });
  });

  /* ============================================================
     SECTION: Notification Bell Counter Reset
     ============================================================ */
  const notifBell = document.querySelector('.notif-bell');
  if (notifBell) {
    notifBell.addEventListener('click', function () {
      const badge = this.querySelector('.badge');
      if (badge) badge.textContent = '0';
    });
  }

  /* ============================================================
     SECTION: Demo Form Submissions (No Page Reload)
     ============================================================ */
  document.querySelectorAll('form[data-demo-submit]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      const msg = form.getAttribute('data-demo-submit') || 'Saved successfully!';
      showToast(msg, 'success');
      const modalEl = form.closest('.modal');
      if (modalEl) {
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) modalInstance.hide();
      }
    });
  });

});

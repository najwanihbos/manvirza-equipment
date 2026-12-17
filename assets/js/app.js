/**
 * MANVIRZA Equipment — Interaksi Client-Side (Vanilla JS)
 */
(function () {
  'use strict';

  // 0. Global Page Loading Screen (MANVIRZA Logo)
  var pageLoader = document.getElementById('mvz-page-loader');
  var loaderTimer = null;

  function showPageLoader() {
    if (!pageLoader) return;
    clearTimeout(loaderTimer);
    pageLoader.classList.add('is-visible');
    // Failsafe agar tidak pernah macet bila navigasi dibatalkan/file diunduh
    loaderTimer = setTimeout(hidePageLoader, 8000);
  }

  function hidePageLoader() {
    if (!pageLoader) return;
    clearTimeout(loaderTimer);
    pageLoader.classList.remove('is-visible');
  }

  if (pageLoader) {
    // Pastikan segera tertutup setelah DOM siap atau halaman kembali dari BFCache
    if (document.readyState === 'complete') {
      setTimeout(hidePageLoader, 160);
    } else {
      window.addEventListener('load', function () {
        setTimeout(hidePageLoader, 160);
      });
      document.addEventListener('DOMContentLoaded', function () {
        setTimeout(hidePageLoader, 450);
      });
      // Failsafe untuk halaman dengan aset eksternal lambat
      setTimeout(hidePageLoader, 2500);
    }

    window.addEventListener('pageshow', function () {
      hidePageLoader();
    });

    // Tampilkan loading screen saat mengklik menu atau tautan navigasi internal
    document.addEventListener('click', function (e) {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      var link = e.target && e.target.closest ? e.target.closest('a[href]') : null;
      if (!link) return;

      var href = link.getAttribute('href') || '';
      if (
        !href ||
        href.charAt(0) === '#' ||
        href.indexOf('javascript:') === 0 ||
        href.indexOf('mailto:') === 0 ||
        href.indexOf('tel:') === 0 ||
        link.hasAttribute('download') ||
        link.hasAttribute('data-no-loader') ||
        (link.getAttribute('target') && link.getAttribute('target') !== '_self') ||
        href.indexOf('export=csv') !== -1
      ) {
        return;
      }

      try {
        var dest = new URL(link.href, window.location.href);
        if (dest.origin !== window.location.origin) return;
        if (dest.pathname === window.location.pathname && dest.search === window.location.search && dest.hash) return;
      } catch (err) {
        return;
      }

      showPageLoader();
    });

    // Tampilkan loading screen saat submit form (pencarian, login, checkout, konsol admin)
    document.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;
      var form = e.target;
      if (!form || form.tagName !== 'FORM') return;
      if (form.hasAttribute('data-no-loader') || (form.target && form.target !== '_self')) return;
      if (typeof form.checkValidity === 'function' && !form.checkValidity()) return;
      showPageLoader();
    });
  }

  // 1. Mobile Navigation Drawer
  var openMenuBtn = document.getElementById('mobile-menu-open');
  var closeMenuBtn = document.getElementById('mobile-menu-close');
  var menuBackdrop = document.getElementById('mobile-drawer-backdrop');
  var menuPanel = document.getElementById('mobile-drawer-panel');

  function setDrawer(open) {
    if (!menuBackdrop || !menuPanel) return;
    menuBackdrop.classList.toggle('open', open);
    menuPanel.classList.toggle('open', open);
    document.body.style.overflow = open ? 'hidden' : '';
  }

  if (openMenuBtn) openMenuBtn.addEventListener('click', function () { setDrawer(true); });
  if (closeMenuBtn) closeMenuBtn.addEventListener('click', function () { setDrawer(false); });
  if (menuBackdrop) menuBackdrop.addEventListener('click', function () { setDrawer(false); });

  // Admin Mobile Sidebar Toggle
  var adminToggle = document.getElementById('admin-sidebar-toggle');
  var adminNav = document.getElementById('admin-sidebar-nav');
  if (adminToggle && adminNav) {
    adminToggle.addEventListener('click', function () {
      adminNav.classList.toggle('open');
    });
  }

  // Esc key closes drawers/modals
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      setDrawer(false);
    }
  });

  // 2. Auto-dismiss toast notifications
  document.querySelectorAll('.toast-item[data-auto-dismiss="true"]').forEach(function (el) {
    setTimeout(function () {
      el.style.opacity = '0';
      setTimeout(function () { el.remove(); }, 250);
    }, 4500);
  });

  // 3. Copy to clipboard (Nomor Rekening / Kode Booking)
  document.querySelectorAll('[data-copy-text]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var text = btn.getAttribute('data-copy-text') || '';
      if (!text) return;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function () {
          showCopyFeedback(btn);
        });
      } else {
        var tmp = document.createElement('input');
        tmp.value = text;
        document.body.appendChild(tmp);
        tmp.select();
        document.execCommand('copy');
        tmp.remove();
        showCopyFeedback(btn);
      }
    });
  });

  function showCopyFeedback(btn) {
    var span = btn.querySelector('.copy-label');
    if (!span) return;
    var orig = span.textContent;
    span.textContent = 'Tersalin!';
    setTimeout(function () { span.textContent = orig; }, 1800);
  }

  // 4. Date range validation (Edge Case #8: tanggal selesai < tanggal mulai)
  document.querySelectorAll('form[data-date-validate]').forEach(function (form) {
    var startEl = form.querySelector('input[name="start_date"]');
    var endEl = form.querySelector('input[name="end_date"]');
    var errEl = form.querySelector('.date-range-error');

    function validateDates() {
      if (!startEl || !endEl || !startEl.value || !endEl.value) return true;
      if (endEl.value < startEl.value) {
        if (errEl) {
          errEl.textContent = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
          errEl.style.display = 'block';
        }
        endEl.setCustomValidity('Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
        return false;
      } else {
        if (errEl) errEl.style.display = 'none';
        endEl.setCustomValidity('');
        return true;
      }
    }

    if (startEl && endEl) {
      startEl.addEventListener('change', validateDates);
      endEl.addEventListener('change', validateDates);
      form.addEventListener('submit', function (e) {
        if (!validateDates()) {
          e.preventDefault();
        }
      });
    }
  });

  // 5. Qty Stepper & Dynamic Price Estimator (Equipment Detail)
  document.querySelectorAll('[data-stepper]').forEach(function (wrap) {
    var input = wrap.querySelector('input[type="number"]');
    var minus = wrap.querySelector('[data-step="-1"]');
    var plus = wrap.querySelector('[data-step="1"]');
    if (!input) return;

    function updateEstimate() {
      var unitPrice = parseFloat(input.getAttribute('data-unit-price') || '0');
      var days = parseInt(input.getAttribute('data-days') || '1', 10);
      var qty = parseInt(input.value || '1', 10);
      var max = parseInt(input.getAttribute('max') || '99', 10);
      if (qty < 1) qty = 1;
      if (qty > max) qty = max;
      input.value = String(qty);

      document.querySelectorAll('[data-estimate-total]').forEach(function (target) {
        var total = unitPrice * days * qty;
        target.textContent = 'Rp ' + total.toLocaleString('id-ID');
      });
      document.querySelectorAll('[data-estimate-meta]').forEach(function (target) {
        target.textContent = days + ' hari × ' + qty + ' unit';
      });
    }

    if (minus) minus.addEventListener('click', function () {
      input.value = Math.max(1, parseInt(input.value || '1', 10) - 1);
      updateEstimate();
    });
    if (plus) plus.addEventListener('click', function () {
      var max = parseInt(input.getAttribute('max') || '99', 10);
      input.value = Math.min(max, parseInt(input.value || '1', 10) + 1);
      updateEstimate();
    });
    input.addEventListener('change', updateEstimate);
  });

  // 6. Drag & Drop File Preview + Client Validation (Edge Case #20)
  document.querySelectorAll('[data-dropzone]').forEach(function (zone) {
    var input = zone.querySelector('input[type="file"]');
    var previewEl = zone.parentElement.querySelector('[data-file-preview]');
    var errorEl = zone.parentElement.querySelector('[data-file-error]');
    var allowed = (zone.getAttribute('data-allowed') || 'jpg,jpeg,png,pdf').split(',');

    function handleFile(file) {
      if (!file) return;
      if (errorEl) { errorEl.style.display = 'none'; errorEl.textContent = ''; }
      var ext = (file.name.split('.').pop() || '').toLowerCase();
      if (allowed.indexOf(ext) === -1) {
        if (errorEl) {
          errorEl.textContent = 'Format file .' + ext + ' tidak diizinkan. Gunakan: ' + allowed.join(', ').toUpperCase();
          errorEl.style.display = 'block';
        }
        input.value = '';
        if (previewEl) previewEl.style.display = 'none';
        return;
      }
      if (file.size > 2 * 1024 * 1024) {
        if (errorEl) {
          errorEl.textContent = 'Ukuran file melebihi batas maksimal 2 MB.';
          errorEl.style.display = 'block';
        }
        input.value = '';
        if (previewEl) previewEl.style.display = 'none';
        return;
      }
      if (previewEl) {
        var sizeKb = Math.round(file.size / 1024);
        previewEl.textContent = 'File dipilih: ' + file.name + ' (' + sizeKb + ' KB)';
        previewEl.style.display = 'block';
      }
    }

    if (input) {
      input.addEventListener('change', function () {
        if (input.files && input.files[0]) handleFile(input.files[0]);
      });
    }

    zone.addEventListener('dragover', function (e) {
      e.preventDefault();
      zone.classList.add('dragover');
    });
    zone.addEventListener('dragleave', function () {
      zone.classList.remove('dragover');
    });
    zone.addEventListener('drop', function (e) {
      e.preventDefault();
      zone.classList.remove('dragover');
      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0] && input) {
        input.files = e.dataTransfer.files;
        handleFile(e.dataTransfer.files[0]);
      }
    });
  });

  // 7. Prevent Double-Submit on critical forms (Edge Case #19)
  document.querySelectorAll('form[data-prevent-double-submit]').forEach(function (form) {
    form.addEventListener('submit', function () {
      var btn = form.querySelector('button[type="submit"]');
      if (btn && !btn.disabled) {
        btn.disabled = true;
        var label = btn.getAttribute('data-loading-text') || 'Memproses...';
        btn.setAttribute('data-orig-html', btn.innerHTML);
        btn.textContent = label;
      }
    });
  });

  // 8. Equipment Detail Thumbnail Switcher
  var mainImg = document.getElementById('detail-main-image');
  document.querySelectorAll('[data-thumb-src]').forEach(function (thumbBtn) {
    thumbBtn.addEventListener('click', function () {
      if (!mainImg) return;
      mainImg.src = thumbBtn.getAttribute('data-thumb-src');
      document.querySelectorAll('[data-thumb-src]').forEach(function (b) {
        b.style.borderColor = 'var(--outline-variant)';
        b.style.borderWidth = '1px';
        b.style.opacity = '0.75';
      });
      thumbBtn.style.borderColor = 'var(--tungsten-amber)';
      thumbBtn.style.borderWidth = '2px';
      thumbBtn.style.opacity = '1';
    });
  });

  // 9. AI Quick Prompt Chips
  document.querySelectorAll('[data-ai-prompt]').forEach(function (chip) {
    chip.addEventListener('click', function () {
      var input = document.getElementById('ai-question-input');
      var form = document.getElementById('ai-ask-form');
      if (input && form) {
        input.value = chip.getAttribute('data-ai-prompt') || '';
        form.submit();
      }
    });
  });
})();


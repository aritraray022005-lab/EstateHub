/* EstateHub front-end behaviour. Plain JavaScript, no dependencies.
   Everything here is progressive enhancement: the site still works with JS off. */
(function () {
  'use strict';

  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  /* ---------- Theme toggle ---------- */
  $$('[data-theme-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var root = document.documentElement;
      var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      try { localStorage.setItem('eh-theme', next); } catch (e) {}
    });
  });

  /* ---------- Mobile navigation ---------- */
  var navToggle = $('[data-nav-toggle]');
  var navPanel = $('#nav-panel');
  function setNav(open) {
    if (!navToggle || !navPanel) return;
    navPanel.classList.toggle('is-open', open);
    navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    navToggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
  }
  if (navToggle && navPanel) {
    navToggle.addEventListener('click', function () {
      setNav(navToggle.getAttribute('aria-expanded') !== 'true');
    });
    navPanel.addEventListener('click', function (e) {
      if (e.target.closest('.nav-links a')) setNav(false);
    });
  }

  /* ---------- Close menus on outside click / Escape ---------- */
  document.addEventListener('click', function (e) {
    $$('.user-menu[open]').forEach(function (m) { if (!m.contains(e.target)) m.removeAttribute('open'); });
    if (navPanel && navPanel.classList.contains('is-open') && !navPanel.contains(e.target) && !navToggle.contains(e.target)) setNav(false);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    $$('.user-menu[open]').forEach(function (m) { m.removeAttribute('open'); });
    setNav(false);
  });
  window.addEventListener('resize', function () { if (window.innerWidth > 900) setNav(false); });

  /* ---------- Dismissible alerts (success ones fade out by themselves) ---------- */
  function dismiss(alertEl) {
    alertEl.classList.add('is-leaving');
    setTimeout(function () { if (alertEl.parentNode) alertEl.parentNode.removeChild(alertEl); }, 260);
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-dismiss]');
    if (b) dismiss(b.closest('.alert'));
  });
  $$('.alert-success').forEach(function (a) { setTimeout(function () { dismiss(a); }, 7000); });

  /* ---------- Prevent double submits + show "loading" text ---------- */
  $$('form[data-once]').forEach(function (form) {
    form.addEventListener('submit', function () {
      var btn = form.querySelector('button[type="submit"][data-loading], button[type="submit"]');
      if (!btn || btn.getAttribute('aria-busy') === 'true') return;
      var label = btn.getAttribute('data-loading');
      setTimeout(function () {
        btn.setAttribute('aria-busy', 'true');
        btn.disabled = true;
        btn.setAttribute('data-original', btn.innerHTML);
        btn.innerHTML = '<span class="spinner" aria-hidden="true"></span> ' + (label || 'Please wait…');
      }, 0);
    });
  });
  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) return;
    $$('button[aria-busy="true"]').forEach(function (btn) {
      btn.disabled = false;
      btn.removeAttribute('aria-busy');
      if (btn.getAttribute('data-original')) btn.innerHTML = btn.getAttribute('data-original');
    });
  });

  /* ---------- Auto-submit selects ---------- */
  $$('select[data-autosubmit]').forEach(function (sel) {
    sel.addEventListener('change', function () {
      var f = sel.form;
      if (!f) return;
      if (f.requestSubmit) f.requestSubmit(); else f.submit();
    });
  });

  /* ---------- Password: show/hide + strength meter ---------- */
  $$('[data-password-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = btn.parentNode.querySelector('input');
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      btn.style.color = show ? 'var(--brand)' : '';
    });
  });
  $$('[data-strength]').forEach(function (meter) {
    var input = meter.parentNode.querySelector('input[type="password"], input[type="text"]');
    if (!input) return;
    input.addEventListener('input', function () {
      var v = input.value, score = 0;
      if (v.length >= 8) score++;
      if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
      if (/\d/.test(v)) score++;
      if (/[^A-Za-z0-9]/.test(v) || v.length >= 14) score++;
      meter.setAttribute('data-level', v ? String(Math.max(1, score)) : '0');
    });
  });

  /* ---------- Confirm dialog for destructive forms ---------- */
  var dialog = null, pendingForm = null;
  function buildDialog() {
    dialog = document.createElement('dialog');
    dialog.className = 'modal';
    dialog.innerHTML =
      '<div class="modal-body"><h3 data-modal-title>Are you sure?</h3><p data-modal-text></p></div>' +
      '<div class="modal-actions"><button type="button" class="btn btn-secondary" data-modal-cancel>Cancel</button>' +
      '<button type="button" class="btn btn-primary" data-modal-ok>Confirm</button></div>';
    document.body.appendChild(dialog);
    dialog.querySelector('[data-modal-cancel]').addEventListener('click', function () { dialog.close(); });
    dialog.querySelector('[data-modal-ok]').addEventListener('click', function () {
      var f = pendingForm; dialog.close();
      if (f) { f.setAttribute('data-confirmed', '1'); if (f.requestSubmit) f.requestSubmit(); else f.submit(); }
    });
    dialog.addEventListener('click', function (e) { if (e.target === dialog) dialog.close(); });
  }
  document.addEventListener('submit', function (e) {
    var form = e.target;
    var msg = form.getAttribute && form.getAttribute('data-confirm');
    if (!msg || form.getAttribute('data-confirmed') === '1') return;
    e.preventDefault();
    e.stopPropagation();
    if (typeof HTMLDialogElement === 'undefined') {
      if (window.confirm(msg)) { form.setAttribute('data-confirmed', '1'); form.submit(); }
      return;
    }
    if (!dialog) buildDialog();
    pendingForm = form;
    var danger = form.hasAttribute('data-confirm-danger');
    dialog.querySelector('[data-modal-title]').textContent = danger ? 'Please confirm' : 'Are you sure?';
    dialog.querySelector('[data-modal-text]').textContent = msg;
    var ok = dialog.querySelector('[data-modal-ok]');
    ok.className = 'btn ' + (danger ? 'btn-danger' : 'btn-primary');
    ok.textContent = danger ? 'Yes, continue' : 'Confirm';
    dialog.showModal();
  }, true);

  /* ---------- Filters: collapsed by default on small screens ---------- */
  var filters = $('#filters');
  if (filters && window.innerWidth <= 900) filters.removeAttribute('open');

  /* ---------- Property gallery + lightbox ---------- */
  var gallery = $('[data-gallery]');
  if (gallery) {
    var images = [];
    try { images = JSON.parse(gallery.getAttribute('data-images') || '[]'); } catch (e) {}
    var mainImg = $('[data-gallery-main]', gallery);
    var current = 0;

    var setCurrent = function (i) {
      if (!images.length) return;
      current = (i + images.length) % images.length;
      if (mainImg) mainImg.src = images[current];
      $$('.thumb', gallery).forEach(function (t, idx) { t.classList.toggle('is-active', idx === current); });
    };
    $$('[data-thumb]', gallery).forEach(function (t) {
      t.addEventListener('click', function () { setCurrent(parseInt(t.getAttribute('data-thumb'), 10) || 0); });
    });

    var box = null, boxImg, boxCount;
    var render = function () {
      boxImg.src = images[current];
      boxCount.textContent = (current + 1) + ' / ' + images.length;
    };
    var closeBox = function () { if (box) box.classList.remove('is-open'); document.body.style.overflow = ''; };
    var openBox = function () {
      if (!images.length) return;
      if (!box) {
        box = document.createElement('div');
        box.className = 'lightbox';
        box.setAttribute('role', 'dialog');
        box.setAttribute('aria-label', 'Photo viewer');
        box.innerHTML =
          '<button class="lb-btn lb-close" aria-label="Close">&#10005;</button>' +
          '<button class="lb-btn lb-prev" aria-label="Previous photo">&#8249;</button>' +
          '<img alt="">' +
          '<button class="lb-btn lb-next" aria-label="Next photo">&#8250;</button>' +
          '<div class="lb-count"></div>';
        document.body.appendChild(box);
        boxImg = box.querySelector('img');
        boxCount = box.querySelector('.lb-count');
        box.querySelector('.lb-close').addEventListener('click', closeBox);
        box.querySelector('.lb-prev').addEventListener('click', function () { setCurrent(current - 1); render(); });
        box.querySelector('.lb-next').addEventListener('click', function () { setCurrent(current + 1); render(); });
        box.addEventListener('click', function (e) { if (e.target === box) closeBox(); });
        document.addEventListener('keydown', function (e) {
          if (!box.classList.contains('is-open')) return;
          if (e.key === 'Escape') closeBox();
          if (e.key === 'ArrowLeft') { setCurrent(current - 1); render(); }
          if (e.key === 'ArrowRight') { setCurrent(current + 1); render(); }
        });
      }
      render();
      box.classList.add('is-open');
      document.body.style.overflow = 'hidden';
    };
    var opener = $('[data-lightbox-open]', gallery);
    if (opener) opener.addEventListener('click', openBox);
  }

  /* ---------- Listing form helpers ---------- */
  // Hide bedrooms/bathrooms for plots
  var typeSelect = $('[data-rooms-toggle]');
  if (typeSelect) {
    var syncRooms = function () {
      var hide = typeSelect.value === 'Plot';
      $$('[data-rooms]').forEach(function (el) { el.style.display = hide ? 'none' : ''; });
    };
    typeSelect.addEventListener('change', syncRooms);
    syncRooms();
  }

  // Price preview in lakhs / crores
  var priceInput = $('[data-price-input]');
  var pricePreview = $('[data-price-preview]');
  if (priceInput && pricePreview) {
    var showPrice = function () {
      var n = parseFloat(priceInput.value);
      if (!n || n <= 0) { pricePreview.textContent = ''; return; }
      var t;
      if (n >= 10000000) t = '₹' + (n / 10000000).toFixed(2).replace(/\.?0+$/, '') + ' Cr';
      else if (n >= 100000) t = '₹' + (n / 100000).toFixed(2).replace(/\.?0+$/, '') + ' L';
      else t = '₹' + n.toLocaleString('en-IN');
      pricePreview.textContent = '= ' + t;
    };
    priceInput.addEventListener('input', showPrice);
    showPrice();
  }

  // Character counter
  $$('[data-counter]').forEach(function (ta) {
    var out = ta.parentNode.querySelector('[data-counter-out]');
    if (!out) return;
    var upd = function () { out.textContent = ta.value.length; };
    ta.addEventListener('input', upd);
    upd();
  });

  /* ---------- Photo picker: drag & drop, previews, remove before upload ---------- */
  var input = $('#property-images');
  var preview = $('#image-preview');
  var note = $('#image-note');
  var zone = $('[data-dropzone]');
  if (input && preview) {
    var maxFiles = parseInt(input.getAttribute('data-max'), 10) || 8;
    var maxMb = parseInt(input.getAttribute('data-max-mb'), 10) || 5;
    var okTypes = ['image/jpeg', 'image/png', 'image/webp'];
    var picked = [];
    var canSync = typeof DataTransfer !== 'undefined';

    var key = function (f) { return f.name + '|' + f.size + '|' + f.lastModified; };
    var sync = function () {
      if (!canSync) return;
      try {
        var dt = new DataTransfer();
        picked.forEach(function (f) { dt.items.add(f); });
        input.files = dt.files;
      } catch (e) { canSync = false; }
    };
    var redraw = function (messages) {
      preview.innerHTML = '';
      picked.forEach(function (f, i) {
        var item = document.createElement('div');
        item.className = 'preview-item';
        var img = document.createElement('img');
        img.alt = f.name;
        img.src = URL.createObjectURL(f);
        img.onload = function () { URL.revokeObjectURL(img.src); };
        var rm = document.createElement('button');
        rm.type = 'button';
        rm.setAttribute('aria-label', 'Remove ' + f.name);
        rm.innerHTML = '&#10005;';
        rm.addEventListener('click', function () { picked.splice(i, 1); sync(); redraw([]); });
        item.appendChild(img);
        item.appendChild(rm);
        preview.appendChild(item);
      });
      if (note) {
        var base = picked.length ? picked.length + ' of ' + maxFiles + ' photos selected.' : '';
        note.textContent = (messages && messages.length ? messages.join(' ') + ' ' : '') + base;
      }
    };
    var add = function (fileList) {
      var msgs = [];
      Array.prototype.slice.call(fileList).forEach(function (f) {
        if (okTypes.indexOf(f.type) === -1) { msgs.push(f.name + ' is not a JPG, PNG or WEBP image.'); return; }
        if (f.size > maxMb * 1024 * 1024) { msgs.push(f.name + ' is larger than ' + maxMb + ' MB.'); return; }
        if (picked.some(function (p) { return key(p) === key(f); })) return;
        if (picked.length >= maxFiles) { msgs.push('You can add up to ' + maxFiles + ' photos.'); return; }
        picked.push(f);
      });
      sync();
      redraw(msgs.filter(function (m, i) { return msgs.indexOf(m) === i; }));
    };

    input.addEventListener('change', function () {
      if (!canSync) { redraw([]); return; }
      add(input.files);
    });
    if (zone) {
      ['dragenter', 'dragover'].forEach(function (ev) {
        zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('is-over'); });
      });
      ['dragleave', 'drop'].forEach(function (ev) {
        zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.remove('is-over'); });
      });
      zone.addEventListener('drop', function (e) {
        if (canSync && e.dataTransfer && e.dataTransfer.files) add(e.dataTransfer.files);
      });
    }
  }
})();

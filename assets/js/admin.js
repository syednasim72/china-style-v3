/* CHINA STYLE admin panel helpers — confirmations, loading states, previews, option rows. */
(function () {
  'use strict';
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  // Placeholder for product photos that fail to load
  var base = (document.querySelector('link[rel=icon]') || {}).getAttribute ? document.querySelector('link[rel=icon]').getAttribute('href').replace(/assets\/img\/favicon\.svg.*$/, '') : '/';
  document.addEventListener('error', function (e) {
    var img = e.target;
    if (img && img.tagName === 'IMG' && !img.getAttribute('data-fallback')) { img.setAttribute('data-fallback', '1'); img.src = base + 'assets/img/placeholder.svg'; }
  }, true);

  // Sidebar on mobile
  var sb = document.getElementById('admin-sidebar'), ov = document.getElementById('admin-overlay');
  function toggleSidebar(open) {
    if (!sb) return;
    sb.classList.toggle('-translate-x-full', !open);
    ov.classList.toggle('hidden', !open);
  }
  $$('[data-sidebar-toggle]').forEach(function (b) { b.addEventListener('click', function () { toggleSidebar(true); }); });
  if (ov) ov.addEventListener('click', function () { toggleSidebar(false); });

  // Confirmation dialogs + loading indicator on submit
  var dirty = false;
  document.addEventListener('submit', function (e) {
    var f = e.target;
    var msg = f.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) { e.preventDefault(); return; }
    if (f.hasAttribute('data-confirm-bulk')) {
      var checked = $$('input[name="ids[]"]:checked', f).length;
      if (!checked) { e.preventDefault(); alert('Select at least one product first.'); return; }
      var op = f.querySelector('select[name=bulk_op]');
      if (op && op.value === 'delete' && !window.confirm('Delete ' + checked + ' selected products? This cannot be undone.')) { e.preventDefault(); return; }
    }
    dirty = false;
    if (f.hasAttribute('data-loading-form')) {
      var btn = e.submitter || f.querySelector('button[type=submit],button:not([type])');
      if (btn) {
        setTimeout(function () { btn.disabled = true; }, 0);
        btn.setAttribute('data-label', btn.innerHTML);
        btn.innerHTML = '<span class="inline-block w-3.5 h-3.5 border-2 border-current border-t-transparent rounded-full animate-spin"></span> Saving…';
      }
    }
  });

  // Warn before leaving a form with unsaved changes
  $$('form[data-unsaved-warning]').forEach(function (f) {
    f.addEventListener('input', function () { dirty = true; });
    f.addEventListener('change', function () { dirty = true; });
  });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

  // Auto-submit selects
  $$('[data-autosubmit]').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });

  // Select all checkbox
  $$('[data-check-all]').forEach(function (c) {
    c.addEventListener('change', function () {
      $$('input[name="ids[]"]', c.closest('form')).forEach(function (x) { x.checked = c.checked; });
    });
  });

  // Auto slug from product name (only while the slug field is empty / untouched)
  var src = document.querySelector('[data-slug-source]'), tgt = document.querySelector('[data-slug-target]');
  if (src && tgt) {
    var touched = tgt.value !== '';
    tgt.addEventListener('input', function () { touched = true; });
    src.addEventListener('input', function () {
      if (!touched) tgt.placeholder = src.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'auto from name';
    });
  }

  // Image previews
  $$('[data-preview-input]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var key = inp.getAttribute('data-preview-input');
      var target = document.querySelector('[data-preview="' + key + '"]');
      if (!target || !inp.files) return;
      var tooBig = Array.prototype.some.call(inp.files, function (f) { return f.size > 5 * 1024 * 1024; });
      if (tooBig) alert('One or more images are larger than 5 MB. Please choose smaller images.');
      if (target.tagName === 'IMG') {
        if (inp.files[0]) { target.src = URL.createObjectURL(inp.files[0]); target.classList.remove('opacity-40'); }
      } else {
        target.innerHTML = '';
        Array.prototype.forEach.call(inp.files, function (f) {
          var img = document.createElement('img');
          img.src = URL.createObjectURL(f);
          img.className = 'aspect-square w-full rounded-lg object-cover border border-taupe/20';
          target.appendChild(img);
        });
      }
    });
  });

  // Product option rows
  var addBtn = document.querySelector('[data-add-variant]');
  if (addBtn) {
    var tbody = document.querySelector('[data-variant-rows]');
    var tpl = document.querySelector('[data-variant-template]');
    var idx = tbody.children.length + 100;
    addBtn.addEventListener('click', function () {
      var html = tpl.innerHTML.replace(/__i__/g, String(idx++));
      var tmp = document.createElement('tbody');
      tmp.innerHTML = html.trim();
      var row = tmp.firstElementChild;
      tbody.appendChild(row);
      var first = row.querySelector('input[type=text], input:not([type])');
      if (first) first.focus();
      dirty = true;
    });
    if (!tbody.children.length) { /* start empty: product without options */ }
  }
  // "You May Also Like" picker: search filter + 12 limit
  var recBox = document.querySelector('[data-rec-box]');
  if (recBox) {
    var recSearch = recBox.querySelector('[data-rec-search]');
    var recCount = recBox.querySelector('[data-rec-count]');
    var recUpd = function () {
      var n = recBox.querySelectorAll('input[name="recommended[]"]:checked').length;
      recCount.textContent = n + ' / 12 selected';
      recCount.classList.toggle('text-rose-700', n > 12);
    };
    recBox.addEventListener('change', function (e) {
      if (e.target.name === 'recommended[]' && e.target.checked && recBox.querySelectorAll('input[name="recommended[]"]:checked').length > 12) {
        e.target.checked = false;
        alert('You can choose up to 12 products.');
      }
      recUpd();
    });
    recSearch.addEventListener('input', function () {
      var q = recSearch.value.trim().toLowerCase();
      Array.prototype.forEach.call(recBox.querySelectorAll('[data-rec-item]'), function (row) {
        row.classList.toggle('hidden', q !== '' && row.getAttribute('data-rec-item').indexOf(q) === -1);
      });
    });
    recSearch.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
  }
})();

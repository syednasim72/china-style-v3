/* CHINA STYLE storefront script — cart, product page, checkout, search. No build step needed. */
(function () {
  'use strict';
  var CS = window.CS || { base: '', csrf: '' };
  var CART_KEY = 'cs_cart_v2';
  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
  var api = function (p) { return CS.base + '/api/' + p; };
  var money = function (n) { return '৳' + Math.round(Number(n) || 0).toLocaleString('en-US'); };
  var esc = function (s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };

  /* ---------- analytics (only if Meta Pixel / GA4 configured in admin) ---------- */
  function track(event, data) {
    try {
      if (window.fbq) window.fbq('track', event, data || {});
      if (window.gtag) {
        var map = { ViewContent: 'view_item', AddToCart: 'add_to_cart', InitiateCheckout: 'begin_checkout', Purchase: 'purchase', Search: 'search' };
        if (map[event]) window.gtag('event', map[event], data || {});
      }
    } catch (e) { /* ignore */ }
  }

  /* ---------- orange top bar: rotate messages every 4s ---------- */
  (function () {
    var msgs = $$('[data-topbar-msg]');
    if (msgs.length < 2) return;
    var i = 0;
    setInterval(function () {
      var cur = msgs[i]; i = (i + 1) % msgs.length; var nxt = msgs[i];
      cur.classList.add('opacity-0', '-translate-y-3', 'pointer-events-none'); cur.classList.remove('opacity-100', 'translate-y-0');
      nxt.classList.remove('opacity-0', 'translate-y-3', '-translate-y-3', 'pointer-events-none'); nxt.classList.add('opacity-100', 'translate-y-0');
      setTimeout(function () { cur.classList.remove('-translate-y-3'); cur.classList.add('translate-y-3'); }, 520);
    }, 4000);
  })();

  /* ---------- toast ---------- */
  var toastTimer;
  function toast(msg) {
    var t = $('#toast-notification');
    if (!t) return;
    $('#toast-message').textContent = msg;
    t.classList.remove('translate-x-[calc(100%+2rem)]');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { t.classList.add('translate-x-[calc(100%+2rem)]'); }, 3200);
  }

  /* ---------- JSON fetch helper ---------- */
  function postJSON(url, body) {
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CS.csrf },
      body: JSON.stringify(body)
    }).then(function (r) {
      return r.json().catch(function () { return { ok: false, error: 'Unexpected server response.' }; })
        .then(function (j) { j._status = r.status; return j; });
    });
  }

  /* ---------- cart storage ---------- */
  function getCart() {
    try {
      var c = JSON.parse(localStorage.getItem(CART_KEY) || '[]');
      return Array.isArray(c) ? c.filter(function (i) { return i && i.product_id && i.qty > 0; }) : [];
    } catch (e) { return []; }
  }
  function setCart(c) {
    try { localStorage.setItem(CART_KEY, JSON.stringify(c)); } catch (e) { /* private mode */ }
    updateCount();
  }
  function updateCount() {
    var n = getCart().reduce(function (s, i) { return s + i.qty; }, 0);
    $$('[data-cart-count]').forEach(function (el) { el.textContent = n; });
  }
  function addToCart(pid, vid, qty) {
    var c = getCart();
    var found = c.find(function (i) { return i.product_id === pid && (i.variant_id || 0) === (vid || 0); });
    if (found) found.qty = Math.min(20, found.qty + qty); else c.push({ product_id: pid, variant_id: vid || 0, qty: qty });
    setCart(c);
  }
  /* Apply server corrections (removed products, reduced stock) to the stored cart. */
  function syncFromQuote(q) {
    var c = q.lines.filter(function (l) { return l.qty > 0; }).map(function (l) {
      return { product_id: l.product_id, variant_id: l.variant_id || 0, qty: l.qty };
    });
    setCart(c);
    q.lines.forEach(function (l) { if (l.message) toast(l.message); });
  }
  function quote(zone) {
    return postJSON(api('cart.php'), { items: getCart(), zone: zone || '' });
  }

  /* Hot Deals minimum-order box (bag + checkout). o = q.offer from the server. */
  function offerBox(o) {
    if (!o || !o.applies) return '';
    if (o.met) {
      return '<div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-[13px]">' +
        '<p class="flex items-center gap-1.5 font-medium"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>' + esc(o.msg_unlocked) + '</p>' +
        '<div class="mt-2 h-2 rounded-full bg-emerald-100 overflow-hidden"><div class="h-full bg-emerald-600" style="width:100%"></div></div></div>';
    }
    var sug = (o.suggestions || []).map(function (p) {
      return '<div class="flex-shrink-0 w-[46%] border border-taupe/25 rounded-lg p-2 bg-softwhite">' +
        '<a href="' + esc(p.url) + '"><img src="' + esc(p.image) + '" alt="" class="w-full aspect-square object-cover rounded-md bg-beige"></a>' +
        '<p class="text-[12px] mt-1.5 leading-tight line-clamp-1">' + esc(p.name) + '</p>' +
        '<div class="flex items-center justify-between mt-1"><span class="price text-[13px]">' + money(p.price) + '</span>' +
        '<button type="button" data-sug-add="' + p.id + '" class="px-2.5 py-1 rounded-md border border-charcoal text-[11px] font-semibold">+ Add</button></div></div>';
    }).join('');
    return '<div class="p-3 rounded-xl bg-cream border border-brand/40">' +
      '<p class="text-[13px] text-charcoal flex items-start gap-1.5"><svg class="w-4 h-4 mt-px flex-shrink-0 text-brandDark" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/></svg><span>' + esc(o.msg_need) + '</span></p>' +
      '<div class="mt-2 h-2 rounded-full bg-[#f1e4d0] overflow-hidden"><div class="h-full bg-brand transition-all duration-500" style="width:' + o.percent + '%"></div></div>' +
      '<div class="flex justify-between text-[11px] text-charcoal/70 mt-1"><span>' + esc(o.progress_from) + '</span><span>' + esc(o.progress_to) + '</span></div>' +
      (sug ? '<div class="flex gap-2 overflow-x-auto no-scrollbar mt-2.5">' + sug + '</div>' : '') + '</div>';
  }

  /* ---------- drawers ---------- */
  function openDrawer(drawer, backdrop, cls) {
    drawer.classList.remove(cls); backdrop.classList.remove('hidden'); document.body.style.overflow = 'hidden';
  }
  function closeDrawer(drawer, backdrop, cls) {
    drawer.classList.add(cls); backdrop.classList.add('hidden'); document.body.style.overflow = '';
  }
  var cartDrawer = $('#cart-drawer'), cartBackdrop = $('#cart-backdrop');
  var menuDrawer = $('#mobile-menu-drawer'), menuBackdrop = $('#mobile-menu-backdrop');

  function renderCartDrawer() {
    var box = $('#cart-items-container'), foot = $('#cart-drawer-footer');
    if (!box) return;
    if (!getCart().length) {
      box.innerHTML = '<div class="py-20 text-center space-y-4"><p class="font-editorial text-xl text-charcoal">Your Shopping Bag is Empty</p>' +
        '<p class="text-xs text-charcoal/70 max-w-xs mx-auto">Explore our signature sunglasses and minimalist watches.</p>' +
        '<a href="' + esc(CS.base + '/shop') + '" class="inline-block px-6 py-3 rounded-lg bg-charcoal text-ivory text-xs uppercase tracking-widest">Explore Collection</a></div>';
      foot.classList.add('hidden');
      return;
    }
    box.innerHTML = '<p class="py-8 text-center text-xs text-taupe">Loading your bag…</p>';
    quote('').then(function (q) {
      lastCartQuote = q;
      if (!q.ok) { box.innerHTML = '<p class="py-8 text-center text-xs text-rose-700">' + esc(q.error || 'Could not load your bag.') + '</p>'; return; }
      syncFromQuote(q);
      var lines = q.lines.filter(function (l) { return l.qty > 0; });
      if (!lines.length) { renderCartDrawer(); return; }
      box.innerHTML = lines.map(function (l, idx) {
        return '<div class="py-4 flex gap-3.5">' +
          '<a href="' + esc(l.url) + '"><img src="' + esc(l.image) + '" alt="' + esc(l.name) + '" class="w-20 h-20 rounded-lg object-cover bg-beige flex-shrink-0 border border-taupe/20"></a>' +
          '<div class="flex-grow"><div class="flex items-start justify-between gap-2">' +
          '<a href="' + esc(l.url) + '" class="font-editorial text-sm text-charcoal font-medium leading-snug">' + esc(l.name) + '</a>' +
          '<button type="button" data-line-remove="' + idx + '" class="p-2 -m-2 text-sm text-taupe hover:text-rose-700" aria-label="Remove">✕</button></div>' +
          '<p class="text-[11px] text-taupe mt-0.5">' + (l.is_offer ? '<span class="inline-block mr-1 px-1.5 rounded bg-brand text-white text-[10px] font-semibold">DEAL</span>' : '') + (l.variant_name ? esc(l.variant_name) + ' • ' : '') + money(l.unit_price) + '</p>' +
          '<div class="mt-3 flex items-center justify-between"><div class="inline-flex items-center rounded border border-taupe/40 bg-softwhite text-xs">' +
          '<button type="button" data-line-qty="' + idx + '" data-d="-1" class="w-9 h-9 flex items-center justify-center hover:bg-beige" aria-label="Decrease">−</button>' +
          '<span class="px-2.5 font-semibold">' + l.qty + '</span>' +
          '<button type="button" data-line-qty="' + idx + '" data-d="1" class="w-9 h-9 flex items-center justify-center hover:bg-beige disabled:opacity-30" aria-label="Increase"' + (l.qty >= l.max_qty ? ' disabled' : '') + '>+</button></div>' +
          '<span class="text-sm font-bold text-charcoal">' + money(l.line_total) + '</span></div></div></div>';
      }).join('');
      $('#cart-subtotal-display').textContent = money(q.subtotal);
      var ob = $('[data-cart-offer]'), co = $('[data-cart-checkout]'), lk = $('[data-cart-locked]');
      var html = offerBox(q.offer);
      ob.innerHTML = html; ob.classList.toggle('hidden', !html);
      var locked = q.offer && q.offer.applies && !q.offer.met;
      co.classList.toggle('hidden', locked);
      lk.classList.toggle('hidden', !locked);
      if (locked) lk.textContent = q.offer.msg_button + ' →';
      foot.classList.remove('hidden');
    }).catch(function () { box.innerHTML = '<p class="py-8 text-center text-xs text-rose-700">Network problem. Please try again.</p>'; });
  }
  var lastCartQuote = null;
  function openCart(added) {
    var a = $('[data-cart-added]');
    if (a) a.classList.toggle('hidden', !added);
    renderCartDrawer();
    openDrawer(cartDrawer, cartBackdrop, 'translate-x-full');
  }
  function bumpBag() {
    $$('[data-cart-open]').forEach(function (b) { b.classList.remove('bag-bump'); void b.offsetWidth; b.classList.add('bag-bump'); });
  }

  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-cart-open],[data-cart-close],[data-menu-open],[data-menu-close],[data-search-toggle],[data-quick-add],[data-quick-buy],[data-sug-add],[data-line-remove],[data-line-qty]');
    if (!t) return;
    if (t.hasAttribute('data-cart-open')) { e.preventDefault(); openCart(); }
    else if (t.hasAttribute('data-cart-close')) { closeDrawer(cartDrawer, cartBackdrop, 'translate-x-full'); }
    else if (t.hasAttribute('data-menu-open')) { openDrawer(menuDrawer, menuBackdrop, '-translate-x-full'); }
    else if (t.hasAttribute('data-menu-close')) { closeDrawer(menuDrawer, menuBackdrop, '-translate-x-full'); }
    else if (t.hasAttribute('data-search-toggle')) {
      var bar = $('#header-search-bar'); bar.classList.toggle('hidden');
      if (!bar.classList.contains('hidden')) $('#global-search-input').focus();
    } else if (t.hasAttribute('data-quick-add') || t.hasAttribute('data-quick-buy')) {
      var buyNow = t.hasAttribute('data-quick-buy');
      var pid = parseInt(t.getAttribute(buyNow ? 'data-quick-buy' : 'data-quick-add'), 10);
      addToCart(pid, 0, 1);
      track('AddToCart', { content_ids: [t.getAttribute('data-sku')], content_type: 'product', value: Number(t.getAttribute('data-price')), currency: 'BDT' });
      if (buyNow) { window.location.href = CS.base + '/checkout'; return; }
      bumpBag();
      openCart(true);
    } else if (t.hasAttribute('data-sug-add')) {
      addToCart(parseInt(t.getAttribute('data-sug-add'), 10), 0, 1);
      bumpBag();
      openCart(true);
      if ($('[data-checkout-page]')) refreshCheckout();
    } else if (t.hasAttribute('data-line-remove') || t.hasAttribute('data-line-qty')) {
      var c = getCart();
      var i = parseInt(t.getAttribute('data-line-remove') || t.getAttribute('data-line-qty'), 10);
      if (!c[i]) return;
      if (t.hasAttribute('data-line-remove')) c.splice(i, 1);
      else { c[i].qty += parseInt(t.getAttribute('data-d'), 10); if (c[i].qty <= 0) c.splice(i, 1); }
      setCart(c);
      renderCartDrawer();
      if ($('[data-checkout-page]')) refreshCheckout();
    }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      if (cartDrawer && !cartDrawer.classList.contains('translate-x-full')) closeDrawer(cartDrawer, cartBackdrop, 'translate-x-full');
      if (menuDrawer && !menuDrawer.classList.contains('-translate-x-full')) closeDrawer(menuDrawer, menuBackdrop, '-translate-x-full');
    }
  });

  /* ---------- live search ---------- */
  var sInput = $('#global-search-input'), sBox = $('#live-search-results'), sTimer;
  if (sInput && sBox) {
    sInput.addEventListener('input', function () {
      clearTimeout(sTimer);
      var q = sInput.value.trim();
      if (q.length < 2) { sBox.classList.add('hidden'); sBox.innerHTML = ''; return; }
      sTimer = setTimeout(function () {
        fetch(api('search.php?q=' + encodeURIComponent(q)), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
          sBox.classList.remove('hidden');
          if (!j.results || !j.results.length) { sBox.innerHTML = '<div class="p-3 text-xs text-taupe">No products matching "' + esc(q) + '".</div>'; return; }
          sBox.innerHTML = j.results.map(function (p) {
            return '<a href="' + esc(p.url) + '" class="w-full p-2.5 flex items-center justify-between hover:bg-ivory transition text-left">' +
              '<div class="flex items-center gap-3"><img src="' + esc(p.image) + '" alt="" class="w-10 h-10 rounded object-cover">' +
              '<div><p class="text-xs font-semibold text-charcoal">' + esc(p.name) + '</p><p class="text-[11px] text-taupe">' + esc(p.category) + '</p></div></div>' +
              '<span class="text-xs font-bold text-charcoal">' + money(p.price) + '</span></a>';
          }).join('') + (j.total > j.results.length ? '<a href="' + esc(CS.base + '/shop?q=' + encodeURIComponent(q)) + '" class="block p-2.5 text-xs text-center text-bronzeDark font-semibold">See all ' + j.total + ' results →</a>' : '');
        }).catch(function () { /* ignore */ });
      }, 220);
    });
  }

  /* ---------- shop filters ---------- */
  var ff = $('[data-filter-form]');
  if (ff) {
    var range = $('input[type=range]', ff), lbl = $('[data-price-label]', ff);
    if (range) {
      range.addEventListener('input', function () { lbl.textContent = money(range.value); });
      range.addEventListener('change', function () { submitFilters(); });
    }
    $$('select, input[type=checkbox]', ff).forEach(function (el) { el.addEventListener('change', submitFilters); });
    ff.addEventListener('submit', function (e) { e.preventDefault(); submitFilters(); });
  }
  var ft = $('[data-filter-toggle]');
  if (ft && ff) {
    ft.addEventListener('click', function () {
      var open = ff.classList.contains('hidden');
      ff.classList.toggle('hidden', !open);
      ff.classList.toggle('grid', open);
      ft.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }
  function submitFilters() {
    var range = $('input[type=range]', ff);
    if (range && Number(range.value) >= Number(range.getAttribute('data-max-ceil'))) range.disabled = true;
    $$('input,select', ff).forEach(function (el) { if (!el.disabled && el.value === '' ) el.disabled = true; });
    var sort = $('select[name=sort]', ff); if (sort && sort.value === 'featured') sort.disabled = true;
    ff.submit();
  }

  /* ---------- carousels with arrows (categories, recommendations) ---------- */
  $$('[data-rail]').forEach(function (rail) {
    var track = $('[data-rail-track]', rail), prev = $('[data-rail-prev]', rail), next = $('[data-rail-next]', rail);
    if (!track) return;
    function upd() {
      var max = track.scrollWidth - track.clientWidth - 2;
      if (prev) prev.disabled = track.scrollLeft <= 2;
      if (next) next.disabled = track.scrollLeft >= max;
      if (max <= 0) { if (prev) prev.classList.add('md:invisible'); if (next) next.classList.add('md:invisible'); }
      else { if (prev) prev.classList.remove('md:invisible'); if (next) next.classList.remove('md:invisible'); }
    }
    function go(dir) { track.scrollBy({ left: dir * Math.max(200, track.clientWidth * 0.8), behavior: 'smooth' }); }
    if (prev) prev.addEventListener('click', function () { go(-1); });
    if (next) next.addEventListener('click', function () { go(1); });
    track.addEventListener('scroll', function () { window.requestAnimationFrame(upd); }, { passive: true });
    window.addEventListener('resize', upd);
    upd();
  });

  /* ---------- product page ---------- */
  var pp = $('[data-product-page]');
  if (pp) {
    var P = JSON.parse(pp.getAttribute('data-product'));
    var vSel = null;
    if (P.variants.length) {
      vSel = P.variants.find(function (v) { return v.id === P.selected; }) ||
             P.variants.find(function (v) { return v.available > 0; }) || P.variants[0];
    }
    var qtyInput = $('[data-qty-input]', pp);
    var mainImg = $('#pdp-main-image');
    var thumbsBox = $('[data-thumbs]', pp);
    var imgCount = $('[data-img-count]', pp);
    var shownGalleryFor = vSel ? vSel.id : null;
    var available = function () { return vSel ? vSel.available : P.available; };

    function showImage(idx) {
      var thumbs = $$('[data-thumb]', pp);
      if (!thumbs.length) return;
      idx = (idx + thumbs.length) % thumbs.length;
      mainImg.src = thumbs[idx].getAttribute('data-thumb');
      thumbs.forEach(function (b, i) { b.classList.toggle('border-charcoal', i === idx); b.classList.toggle('border-transparent', i !== idx); });
      if (imgCount) imgCount.textContent = (idx + 1) + '/' + thumbs.length;
    }
    // Rebuild the photo gallery with the selected colour's own photos
    function renderGallery(imgs) {
      if (!imgs || !imgs.length) return;
      // preload the first photo so the switch is instant
      var pre = new Image(); pre.src = imgs[0].src;
      mainImg.style.opacity = '0.35';
      pre.onload = pre.onerror = function () { mainImg.src = imgs[0].src; mainImg.style.opacity = '1'; };
      if (thumbsBox) {
        thumbsBox.innerHTML = imgs.map(function (im, i) {
          return '<button type="button" data-thumb="' + esc(im.src) + '" class="aspect-square rounded-lg overflow-hidden border-2 ' + (i === 0 ? 'border-charcoal' : 'border-transparent') +
            ' hover:border-charcoal/60 bg-softwhite" aria-label="View image ' + (i + 1) + '"><img src="' + esc(im.sm) + '" alt="" class="w-full h-full object-cover"></button>';
        }).join('');
        thumbsBox.classList.toggle('hidden', imgs.length < 2);
      }
      if (imgCount) { imgCount.textContent = '1/' + imgs.length; imgCount.classList.toggle('hidden', imgs.length < 2); }
    }

    function refreshPdp() {
      var avail = available();
      var price = vSel ? vSel.price : P.price;
      var regular = vSel ? vSel.regular : P.regular;
      $$('[data-price]', pp).forEach(function (el) { el.textContent = money(price); });
      var reg = $('[data-regular]', pp); if (reg) reg.textContent = money(regular);
      var save = $('[data-save]', pp); if (save) { save.textContent = 'Save ' + money(Math.max(0, regular - price)); save.classList.toggle('hidden', regular <= price); }
      var sku = $('[data-sku]', pp); if (sku) sku.textContent = vSel ? vSel.sku : P.sku;
      var lbl = $('[data-variant-label]', pp); if (lbl && vSel) lbl.textContent = vSel.name;
      $$('[data-variant]', pp).forEach(function (b) {
        var on = vSel && Number(b.getAttribute('data-variant')) === vSel.id;
        b.setAttribute('aria-checked', on ? 'true' : 'false');
        if (b.getAttribute('data-style') === 'swatch') {
          var ring = $('[data-ring]', b);
          ring.classList.toggle('border-charcoal', on); ring.classList.toggle('border-taupe/25', !on);
        } else {
          b.classList.toggle('bg-charcoal', on); b.classList.toggle('text-ivory', on); b.classList.toggle('border-charcoal', on);
          b.classList.toggle('bg-softwhite', !on); b.classList.toggle('text-charcoal', !on); b.classList.toggle('border-taupe/40', !on);
        }
      });
      if (vSel && vSel.id !== shownGalleryFor) { shownGalleryFor = vSel.id; renderGallery(vSel.images); }
      if (vSel) mainImg.alt = P.name + ' — ' + vSel.name;
      var st = $('[data-stock]', pp);
      if (avail > 0) {
        st.className = 'text-sm font-semibold text-emerald-800 flex items-center gap-1.5 mt-0.5';
        st.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-600"></span> In Stock' + (avail <= 5 ? ' — only ' + avail + ' left' : '');
      } else {
        st.className = 'text-sm font-semibold text-rose-700 flex items-center gap-1.5 mt-0.5';
        st.innerHTML = '<span class="w-2 h-2 rounded-full bg-rose-600"></span> Out of Stock' + (vSel ? ' in ' + esc(vSel.name) : '');
      }
      var q = parseInt(qtyInput.value, 10) || 1;
      qtyInput.value = Math.max(1, Math.min(q, Math.max(1, Math.min(20, avail))));
      $$('[data-add-to-cart],[data-buy-now]', pp).forEach(function (b) { b.disabled = avail <= 0; });
    }
    refreshPdp();

    // Hot Deals: "Order Now" shows on an offer item only when the bag would reach the minimum
    var gated = $$('[data-offer-gated]', pp);
    if (gated.length && P.offer_min > 0) {
      var cartSubtotal = 0;
      var gate = function () {
        var qty = parseInt(qtyInput.value, 10) || 1;
        var price = vSel ? vSel.price : P.price;
        var ok = cartSubtotal + price * qty >= P.offer_min;
        gated.forEach(function (b) { b.classList.toggle('hidden', !ok); });
        $$('[data-offer-solo]', pp).forEach(function (b) { b.classList.toggle('flex-1', true); });
      };
      if (getCart().length) quote('').then(function (q) { if (q.ok) { cartSubtotal = q.subtotal; gate(); } });
      pp.addEventListener('click', function () { setTimeout(gate, 0); });
      qtyInput.addEventListener('change', gate);
    }

    // Swipe left/right on the main photo to change images (phones). Reads the current thumbnails each time,
    // so it keeps working after a colour change rebuilds the gallery.
    var swipe = $('[data-swipe]', pp), sx = null, sy = null;
    if (swipe) {
      swipe.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; sy = e.touches[0].clientY; }, { passive: true });
      swipe.addEventListener('touchend', function (e) {
        if (sx === null) return;
        var dx = e.changedTouches[0].clientX - sx, dy = e.changedTouches[0].clientY - sy;
        sx = null;
        if (Math.abs(dx) < 40 || Math.abs(dx) < Math.abs(dy)) return;
        var thumbs = $$('[data-thumb]', pp);
        if (thumbs.length < 2) return;
        var cur = thumbs.findIndex(function (b) { return b.classList.contains('border-charcoal'); });
        showImage(cur + (dx < 0 ? 1 : -1));
      }, { passive: true });
    }
    track('ViewContent', { content_ids: [P.sku], content_name: P.name, content_type: 'product', content_category: P.category, value: P.price, currency: 'BDT' });

    pp.addEventListener('click', function (e) {
      var v = e.target.closest('[data-variant]');
      var th = e.target.closest('[data-thumb]');
      var qb = e.target.closest('[data-qty]');
      var add = e.target.closest('[data-add-to-cart]');
      var buy = e.target.closest('[data-buy-now]');
      if (v) {
        var id = Number(v.getAttribute('data-variant'));
        vSel = P.variants.find(function (x) { return x.id === id; }) || vSel;
        refreshPdp();
      } else if (th) {
        showImage($$('[data-thumb]', pp).indexOf(th));
      } else if (qb) {
        var max = Math.max(1, Math.min(20, available()));
        qtyInput.value = Math.max(1, Math.min(max, (parseInt(qtyInput.value, 10) || 1) + Number(qb.getAttribute('data-qty'))));
      } else if (add || buy) {
        if (available() <= 0) return;
        var qty = parseInt(qtyInput.value, 10) || 1;
        addToCart(P.id, vSel ? vSel.id : 0, qty);
        var sku = vSel ? vSel.sku : P.sku;
        track('AddToCart', { content_ids: [sku], content_name: P.name + (vSel ? ' - ' + vSel.name : ''), content_type: 'product', value: (vSel ? vSel.price : P.price) * qty, currency: 'BDT' });
        if (buy) window.location.href = CS.base + '/checkout';
        else { bumpBag(); openCart(true); }
      }
    });
  }

  /* ---------- checkout ---------- */
  var cf = $('#checkout-form');
  var lastQuote = null;
  var submitting = false;
  function refreshCheckout() {
    if (!cf) return;
    var zoneEl = $('input[name=zone]:checked', cf);
    var zone = zoneEl ? zoneEl.value : '';
    if (!getCart().length) {
      cf.classList.add('hidden'); $('[data-checkout-empty]').classList.remove('hidden'); return;
    }
    return quote(zone).then(function (q) {
      if (!q.ok) return;
      syncFromQuote(q);
      lastQuote = q;
      var lines = q.lines.filter(function (l) { return l.qty > 0; });
      if (!lines.length) { cf.classList.add('hidden'); $('[data-checkout-empty]').classList.remove('hidden'); return; }
      $('[data-checkout-items]').innerHTML = lines.map(function (l) {
        return '<div class="py-3 flex items-center justify-between gap-3 text-xs"><div class="flex items-center gap-3">' +
          '<img src="' + esc(l.image) + '" alt="" class="w-12 h-12 rounded object-cover border border-taupe/20">' +
          '<div><p class="font-semibold text-charcoal">' + esc(l.name) + (l.is_offer ? ' <span class="px-1.5 rounded bg-brand text-white text-[10px]">DEAL</span>' : '') + '</p><p class="text-taupe">' + (l.variant_name ? esc(l.variant_name) + ' × ' : '× ') + l.qty + '</p></div></div>' +
          '<span class="font-semibold text-charcoal">' + money(l.line_total) + '</span></div>';
      }).join('');
      $('[data-sum-subtotal]').textContent = money(q.subtotal);
      $$('[data-sum-count]').forEach(function (el) { el.textContent = q.item_count + (q.item_count === 1 ? ' item' : ' items'); });
      var setTotal = function (v) { $$('[data-sum-total]').forEach(function (el) { el.textContent = money(v); }); };
      var fi = $('[data-fee-inside]', cf), fo = $('[data-fee-outside]', cf);
      if (fi) fi.textContent = q.fee_inside > 0 ? 'Delivery ' + money(q.fee_inside) : 'FREE delivery';
      if (fo) fo.textContent = q.fee_outside > 0 ? 'Delivery ' + money(q.fee_outside) : 'FREE delivery';
      if (q.delivery_fee === null) {
        $('[data-sum-delivery]').textContent = 'Choose area';
        setTotal(q.subtotal);
      } else {
        $('[data-sum-delivery]').textContent = q.delivery_fee > 0 ? money(q.delivery_fee) : 'FREE';
        setTotal(q.subtotal + q.delivery_fee);
      }
      var blk = $('[data-offer-block]'), pbtn = $('[data-place-order]', cf);
      var locked = q.offer && q.offer.applies && !q.offer.met;
      blk.innerHTML = locked ? offerBox(q.offer) + '<a href="' + esc(CS.base + '/shop') + '" class="block mt-2.5 text-center py-3 rounded-lg bg-brand text-charcoal font-semibold">' + esc(q.offer.msg_button) + ' →</a>' : '';
      blk.classList.toggle('hidden', !locked);
      blk.classList.toggle('p-3.5', false);
      if (!submitting) pbtn.disabled = locked;
    });
  }
  function idemKey() {
    var k = sessionStorage.getItem('cs_idem');
    if (!k) {
      k = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : (Date.now().toString(36) + '-' + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2));
      sessionStorage.setItem('cs_idem', k);
    }
    return k;
  }
  function showErrors(errors) {
    $$('[data-error-for]', cf).forEach(function (p) { p.classList.add('hidden'); p.textContent = ''; });
    Object.keys(errors || {}).forEach(function (k) {
      var p = $('[data-error-for="' + k + '"]', cf);
      if (p) { p.textContent = errors[k]; p.classList.remove('hidden'); }
    });
  }
  if (cf) {
    var saved = {};
    try { saved = JSON.parse(localStorage.getItem('cs_customer') || '{}'); } catch (e) { saved = {}; }
    ['name', 'phone', 'address'].forEach(function (k) { if (saved[k] && cf[k]) cf[k].value = saved[k]; });
    if (saved.zone) { var zr = $('input[name=zone][value="' + saved.zone + '"]', cf); if (zr) zr.checked = true; }
    refreshCheckout();
    if (getCart().length) track('InitiateCheckout', { num_items: getCart().reduce(function (s, i) { return s + i.qty; }, 0), currency: 'BDT' });
    $$('input[name=zone]', cf).forEach(function (r) { r.addEventListener('change', refreshCheckout); });

    var payNums = {};
    try { payNums = JSON.parse(($('#pay-numbers') || {}).textContent || '{}'); } catch (e) { payNums = {}; }
    $$('input[name=payment_method]', cf).forEach(function (r) {
      r.addEventListener('change', function () {
        var box = $('[data-manual-pay]', cf); if (!box) return;
        if (r.value === 'COD') { box.classList.add('hidden'); return; }
        $('[data-pay-name]', box).textContent = r.value;
        $('[data-pay-number]', box).textContent = payNums[r.value] || '';
        box.classList.remove('hidden');
      });
    });

    cf.addEventListener('submit', function (e) {
      e.preventDefault();
      if (submitting) return;
      var errBox = $('[data-form-error]', cf);
      errBox.classList.add('hidden');
      var phone = cf.phone.value.replace(/[^0-9]/g, '').replace(/^880/, '0').replace(/^88(?=01)/, '');
      var errs = {};
      if (cf.name.value.trim().length < 2) errs.name = 'Please enter your full name.';
      if (!/^01[3-9][0-9]{8}$/.test(phone)) errs.phone = 'Enter a valid 11-digit mobile number (01XXXXXXXXX).';
      var zSel = $('input[name=zone]:checked', cf);
      if (!zSel) errs.zone = 'Please choose Inside Dhaka or Outside Dhaka.';
      if (cf.address.value.trim().length < 5) errs.address = 'Please enter your full delivery address.';
      showErrors(errs);
      if (Object.keys(errs).length) { var first = $('[data-error-for]:not(.hidden)', cf); if (first) first.parentNode.scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }

      submitting = true;
      var btn = $('[data-place-order]', cf);
      btn.disabled = true; $('[data-btn-label]', btn).textContent = 'PLACING ORDER…';
      var pm = ($('input[name=payment_method]:checked', cf) || {}).value || 'COD';
      var payload = {
        name: cf.name.value, phone: phone, zone: zSel.value, address: cf.address.value,
        instructions: cf.instructions.value, payment_method: pm,
        payment_sender: cf.payment_sender ? cf.payment_sender.value : '', payment_trx_id: cf.payment_trx_id ? cf.payment_trx_id.value : '',
        items: getCart(), idempotency_key: idemKey()
      };
      try { localStorage.setItem('cs_customer', JSON.stringify({ name: payload.name, phone: phone, zone: payload.zone, address: payload.address })); } catch (x) { /* ignore */ }
      postJSON(api('order.php'), payload).then(function (r) {
        if (r.ok) {
          setCart([]);
          sessionStorage.removeItem('cs_idem');
          window.location.href = r.redirect;
          return;
        }
        submitting = false; btn.disabled = false; $('[data-btn-label]', btn).textContent = 'CONFIRM ORDER';
        showErrors(r.errors);
        errBox.textContent = r.error || 'Please check your details.';
        errBox.classList.remove('hidden');
        errBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (r.refresh_cart || r.offer_min) refreshCheckout();
      }).catch(function () {
        submitting = false; btn.disabled = false; $('[data-btn-label]', btn).textContent = 'CONFIRM ORDER';
        errBox.textContent = 'Network problem — your order was not placed. Please check your connection and try again.';
        errBox.classList.remove('hidden');
      });
    });
  }

  /* ---------- confirmation page purchase event ---------- */
  var pe = $('#purchase-event');
  if (pe) {
    try {
      var d = JSON.parse(pe.textContent);
      setCart([]);
      track('Purchase', { value: d.value, currency: 'BDT', transaction_id: d.order_number, shipping: d.shipping, content_ids: d.items.map(function (i) { return i.id; }), content_type: 'product', num_items: d.items.length });
    } catch (e) { /* ignore */ }
  }

  /* ---------- newsletter ---------- */
  $$('[data-newsletter]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = $('button', f); btn.disabled = true;
      postJSON(api('newsletter.php'), { email: f.email.value, website: f.website ? f.website.value : '' }).then(function (r) {
        btn.disabled = false;
        toast(r.ok ? r.message : (r.error || 'Could not subscribe.'));
        if (r.ok) f.reset();
      }).catch(function () { btn.disabled = false; toast('Network problem. Please try again.'); });
    });
  });

  /* ---------- image fallback for photos that fail to load ---------- */
  document.addEventListener('error', function (e) {
    var img = e.target;
    if (img && img.tagName === 'IMG' && !img.getAttribute('data-fallback')) {
      img.setAttribute('data-fallback', '1');
      img.src = CS.base + '/assets/img/placeholder.svg';
    }
  }, true);

  updateCount();
})();

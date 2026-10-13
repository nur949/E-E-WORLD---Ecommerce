/*
 * E&E World storefront: Alpine.js (CSP build) components plus AJAX helpers.
 * Templates only reference plain properties and methods (no inline expressions),
 * which keeps the strict Content-Security-Policy intact.
 */
(function () {
  'use strict';

  var EE = window.EE || {};
  var LS_WISH = 'ee_wishlist';
  var LS_RECENT = 'ee_recent';

  /* ---------- helpers ---------- */
  function qs(s, r) { return (r || document).querySelector(s); }
  function qsa(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }

  function readList(key) {
    try { var v = JSON.parse(localStorage.getItem(key) || '[]'); return Array.isArray(v) ? v.map(Number).filter(Boolean) : []; }
    catch (e) { return []; }
  }
  function writeList(key, list) { try { localStorage.setItem(key, JSON.stringify(list)); } catch (e) { /* private mode */ } }

  function send(url, opts) {
    opts = opts || {};
    var headers = Object.assign({ 'X-CSRF-TOKEN': EE.csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, opts.headers || {});
    var body = opts.body;
    if (body && !(body instanceof FormData)) { headers['Content-Type'] = 'application/json'; body = JSON.stringify(body); }
    return fetch(url, { method: opts.method || (body ? 'POST' : 'GET'), headers: headers, body: body, credentials: 'same-origin' })
      .then(function (r) {
        return r.json().catch(function () { return {}; }).then(function (data) {
          if (!r.ok) {
            var err = new Error(data.message || 'Something went wrong. Please try again.');
            err.errors = data.errors || {};
            if (data.errors) { var first = Object.values(data.errors)[0]; if (first && first[0]) err.message = first[0]; }
            throw err;
          }
          return data;
        });
      });
  }

  function lockScroll(on) { document.documentElement.classList.toggle('is-locked', !!on); }

  function toast(msg, isError) { window.dispatchEvent(new CustomEvent('ee:toast', { detail: { msg: msg, error: !!isError } })); }

  /* Wishlist hearts anywhere on the page (including cards loaded later). */
  function paintHearts() {
    var list = readList(LS_WISH);
    qsa('[data-wish]').forEach(function (b) {
      var on = list.indexOf(Number(b.dataset.wish)) !== -1;
      b.classList.toggle('is-on', on);
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    window.dispatchEvent(new CustomEvent('ee:wish', { detail: { count: list.length } }));
  }

  /* Shared add-to-cart for any form with [data-add-to-cart]. */
  function submitCartForm(form, submitter) {
    var fd = new FormData(form);
    var data = {};
    fd.forEach(function (v, k) { data[k] = v; });
    if (submitter && submitter.name === 'buy_now') data.buy_now = 1;
    if (submitter) submitter.classList.add('is-loading');
    return send(EE.routes.add, { body: data })
      .then(function (d) {
        if (d.redirect) { window.location.href = d.redirect; return; }
        window.dispatchEvent(new CustomEvent('ee:cart', { detail: { count: d.count, open: true } }));
      })
      .catch(function (e) { toast(e.message, true); })
      .then(function () { if (submitter) submitter.classList.remove('is-loading'); });
  }

  document.addEventListener('alpine:init', function () {
    var Alpine = window.Alpine;

    /* ---------- page shell: header, drawers, search, cart, quick view, toast ---------- */
    Alpine.data('shell', function () {
      return {
        scrolled: false,
        navOpen: false,
        cartOpen: false,
        searchOpen: false,
        quickOpen: false,
        guideOpen: false,
        cartCount: Number(EE.cartCount || 0),
        wishCount: readList(LS_WISH).length,
        toastMsg: '',
        toastOn: false,
        toastErr: false,
        searchTerm: '',
        searching: false,
        quickCache: {},
        _toastTimer: null,
        _searchTimer: null,

        get headerClass() { return this.scrolled ? 'is-scrolled' : ''; },
        get overlayOn() { return this.navOpen || this.cartOpen; },
        get navClass() { return this.navOpen ? 'open' : ''; },
        get cartClass() { return this.cartOpen ? 'open' : ''; },
        get toastClass() { return (this.toastOn ? 'show' : '') + (this.toastErr ? ' err' : ''); },
        get cartBadgeClass() { return this.cartCount > 0 ? '' : 'is-empty'; },
        get wishBadgeClass() { return this.wishCount > 0 ? '' : 'is-empty'; },
        get hasTerm() { return this.searchTerm.length >= 2; },
        get idle() { return this.searchTerm.length < 2; },

        init: function () {
          var self = this;
          var onScroll = function () { self.scrolled = window.scrollY > 10; };
          window.addEventListener('scroll', onScroll, { passive: true });
          onScroll();

          window.addEventListener('ee:toast', function (e) { self.showToast(e.detail.msg, e.detail.error); });
          window.addEventListener('ee:wish', function (e) { self.wishCount = e.detail.count; });
          window.addEventListener('ee:cart', function (e) {
            if (typeof e.detail.count === 'number') self.cartCount = e.detail.count;
            if (e.detail.open) self.openCart();
            else if (self.cartOpen) self.loadCart();
          });
          if (EE.flash) this.showToast(EE.flash, false);
          if (EE.flashError) this.showToast(EE.flashError, true);

          // Delegated handlers so cards injected by AJAX work without re-binding.
          document.addEventListener('submit', function (e) {
            var form = e.target.closest('form[data-add-to-cart]');
            if (!form) return;
            e.preventDefault();
            submitCartForm(form, e.submitter || qs('button[type=submit]', form));
          });
          document.addEventListener('click', function (e) {
            var q = e.target.closest('[data-quick]');
            if (q) { e.preventDefault(); self.openQuick(q.dataset.quick); return; }
            var w = e.target.closest('[data-wish]');
            if (w) {
              e.preventDefault();
              var id = Number(w.dataset.wish), list = readList(LS_WISH), i = list.indexOf(id);
              if (i === -1) { list.unshift(id); toast('Saved to your wishlist.'); } else { list.splice(i, 1); toast('Removed from your wishlist.'); }
              writeList(LS_WISH, list.slice(0, 60));
              paintHearts();
              return;
            }
            var g = e.target.closest('[data-size-guide]');
            if (g) { e.preventDefault(); self.guideOpen = true; lockScroll(true); }
          });
          paintHearts();
          this.initSearch();
        },

        showToast: function (msg, err) {
          var self = this;
          if (!msg) return;
          this.toastMsg = msg; this.toastErr = !!err; this.toastOn = true;
          clearTimeout(this._toastTimer);
          this._toastTimer = setTimeout(function () { self.toastOn = false; }, 3400);
        },

        openNav: function () { this.navOpen = true; lockScroll(true); },
        openSearch: function () {
          this.navOpen = false; this.cartOpen = false; this.quickOpen = false;
          this.searchOpen = true; lockScroll(true);
          this.paintRecent();
          setTimeout(function () { var i = qs('[data-search-input]'); if (i) { i.focus(); i.select(); } }, 60);
        },
        openCart: function (e) {
          if (e && e.preventDefault) {
            if (document.body.classList.contains('page-checkout')) return;
            e.preventDefault();
          }
          this.quickOpen = false; this.searchOpen = false; this.navOpen = false;
          this.cartOpen = true; lockScroll(true);
          this.loadCart();
        },
        loadCart: function () {
          var self = this;
          return send(EE.routes.drawer).then(function (d) {
            var body = qs('[data-cart-body]');
            if (body) body.innerHTML = d.html;
            self.cartCount = d.count;
          });
        },
        cartAction: function (e) {
          var self = this;
          var rm = e.target.closest('[data-remove]');
          var step = e.target.closest('[data-step]');
          if (rm) { send(EE.routes.remove, { body: { key: rm.dataset.remove } }).then(function () { self.loadCart(); }); }
          if (step) {
            var line = step.closest('[data-line]');
            var qty = Math.max(0, Number(line.dataset.qty) + Number(step.dataset.step));
            line.classList.add('is-busy');
            send(EE.routes.update, { body: { key: line.dataset.line, qty: qty } })
              .then(function () { self.loadCart(); })
              .catch(function (err) { line.classList.remove('is-busy'); toast(err.message, true); });
          }
        },
        closeAll: function () {
          this.navOpen = false; this.cartOpen = false; this.searchOpen = false; this.quickOpen = false; this.guideOpen = false;
          lockScroll(false);
        },

        /* ---------- predictive search ---------- */
        initSearch: function () {
          var self = this;
          this._sCache = {};
          // "/" or Ctrl/Cmd+K opens search from anywhere (not while typing in a field).
          document.addEventListener('keydown', function (e) {
            var a = document.activeElement;
            var typing = a && (/^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName) || a.isContentEditable);
            if ((e.key === '/' && !typing) || ((e.ctrlKey || e.metaKey) && (e.key || '').toLowerCase() === 'k')) { e.preventDefault(); self.openSearch(); }
          });
          var panel = qs('.search-panel');
          if (!panel) return;
          panel.addEventListener('click', function (e) {
            var rm = e.target.closest('[data-recent-remove]');
            if (rm) { e.preventDefault(); self.saveRecent(rm.dataset.recentRemove, true); return; }
            var t = e.target.closest('[data-term]');
            if (t) { e.preventDefault(); self.runTerm(t.dataset.term); return; }
            if (e.target.closest('[data-recent-clear]')) { try { localStorage.removeItem('ee_recent_search'); } catch (x) { /* ignore */ } self.paintRecent(); return; }
            if (e.target.closest('.search-results a') && self.searchTerm) self.saveRecent(self.searchTerm);
          });
        },
        recentList: function () {
          try { var v = JSON.parse(localStorage.getItem('ee_recent_search') || '[]'); return Array.isArray(v) ? v.filter(function (x) { return typeof x === 'string'; }) : []; } catch (e) { return []; }
        },
        saveRecent: function (term, remove) {
          term = (term || '').trim();
          if (term.length < 2) return;
          var list = this.recentList().filter(function (t) { return t.toLowerCase() !== term.toLowerCase(); });
          if (!remove) list.unshift(term);
          try { localStorage.setItem('ee_recent_search', JSON.stringify(list.slice(0, 6))); } catch (e) { /* ignore */ }
          this.paintRecent();
        },
        paintRecent: function () {
          var wrap = qs('[data-recent-wrap]'), box = qs('[data-recent]');
          if (!wrap || !box) return;
          var list = this.recentList();
          wrap.style.display = list.length ? '' : 'none';
          box.innerHTML = '';
          list.forEach(function (t) {
            var chip = document.createElement('span'); chip.className = 'chip chip-recent';
            var b = document.createElement('button'); b.type = 'button'; b.dataset.term = t; b.textContent = t;
            var x = document.createElement('button'); x.type = 'button'; x.className = 'chip-x'; x.dataset.recentRemove = t; x.setAttribute('aria-label', 'Remove ' + t); x.textContent = '×';
            chip.appendChild(b); chip.appendChild(x); box.appendChild(chip);
          });
        },
        runTerm: function (term) {
          var input = qs('[data-search-input]');
          input.value = term; input.focus();
          this.searchInput({ target: input });
        },
        clearSearch: function () {
          var input = qs('[data-search-input]');
          input.value = ''; this.searchTerm = ''; this.searching = false;
          qs('[data-search-results]').innerHTML = '';
          input.focus();
        },
        searchSubmit: function (e) {
          var v = qs('[data-search-input]').value.trim();
          if (v.length < 2) { e.preventDefault(); return; }
          this.saveRecent(v);
          var active = qs('.search-results .is-active');
          if (active) { e.preventDefault(); window.location.href = active.href; }
        },
        searchKey: function (e) {
          var items = qsa('.search-results [data-nav]');
          if (!items.length || (e.key !== 'ArrowDown' && e.key !== 'ArrowUp')) return;
          e.preventDefault();
          var i = -1;
          items.forEach(function (el, n) { if (el.classList.contains('is-active')) i = n; });
          i = e.key === 'ArrowDown' ? (i + 1) % items.length : (i <= 0 ? items.length - 1 : i - 1);
          items.forEach(function (el, n) { el.classList.toggle('is-active', n === i); el.setAttribute('aria-selected', n === i ? 'true' : 'false'); });
          items[i].scrollIntoView({ block: 'nearest' });
        },
        searchInput: function (e) {
          var self = this, q = e.target.value.trim();
          this.searchTerm = q;
          clearTimeout(this._searchTimer);
          if (q.length < 2) { qs('[data-search-results]').innerHTML = ''; this.searching = false; return; }
          var key = q.toLowerCase();
          if (this._sCache[key]) { this.searching = false; this.renderResults(this._sCache[key], q); return; }
          this._searchTimer = setTimeout(function () {
            if (self._sAbort) self._sAbort.abort();
            var ctrl = 'AbortController' in window ? new AbortController() : null;
            self._sAbort = ctrl;
            self.searching = true;
            fetch(EE.routes.suggest + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' }, signal: ctrl ? ctrl.signal : undefined })
              .then(function (r) { return r.json(); })
              .then(function (d) {
                self._sCache[key] = d;
                if (self.searchTerm === q) { self.searching = false; self.renderResults(d, q); }
              })
              .catch(function (err) { if (!err || err.name !== 'AbortError') self.searching = false; });
          }, 180);
        },
        renderResults: function (d, q) {
          var box = qs('[data-search-results]');
          box.innerHTML = '';
          var el = function (tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; };
          // Highlight matched words with text nodes only (user text never goes through innerHTML).
          var words = q.toLowerCase().split(/\s+/).filter(function (w) { return w.length > 1; })
            .map(function (w) { return w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); });
          var mark = function (text) {
            var frag = document.createDocumentFragment();
            if (!words.length) { frag.appendChild(document.createTextNode(text)); return frag; }
            text.split(new RegExp('(' + words.join('|') + ')', 'ig')).forEach(function (part, i) {
              if (!part) return;
              frag.appendChild(i % 2 ? el('mark', null, part) : document.createTextNode(part));
            });
            return frag;
          };

          if (!d.products.length && !d.collections.length) {
            var empty = el('div', 'sr-empty');
            empty.appendChild(el('strong', null, 'No results for "' + q + '"'));
            empty.appendChild(el('p', 'muted', 'Check the spelling, or try a broader word like a colour or a collection.'));
            var tryRow = el('div', 'si-chips');
            qsa('.search-idle .chip[data-term]').slice(0, 5).forEach(function (c) { var b = el('button', 'chip', c.dataset.term); b.type = 'button'; b.dataset.term = c.dataset.term; tryRow.appendChild(b); });
            empty.appendChild(tryRow);
            box.appendChild(empty);
            return;
          }

          var grid = el('div', 'sr-layout');
          if (d.collections.length) {
            var colBox = el('div', 'sr-group');
            colBox.appendChild(el('div', 'si-head', 'Collections'));
            d.collections.forEach(function (c) {
              var a = el('a', 'sr-col'); a.href = c.url; a.dataset.nav = '1'; a.setAttribute('role', 'option');
              var name = el('span', 'n'); name.appendChild(mark(c.name)); a.appendChild(name);
              a.appendChild(el('span', 'c', c.count + (c.count === 1 ? ' style' : ' styles')));
              colBox.appendChild(a);
            });
            grid.appendChild(colBox);
          }
          if (d.products.length) {
            var prodBox = el('div', 'sr-group sr-prods');
            prodBox.appendChild(el('div', 'si-head', 'Products'));
            var list = el('div', 'sr-grid');
            d.products.forEach(function (it) {
              var a = el('a', 'sr-item'); a.href = it.url; a.dataset.nav = '1'; a.setAttribute('role', 'option');
              var img = el('img'); img.alt = ''; img.loading = 'lazy'; if (it.image) img.src = it.image; a.appendChild(img);
              var t = el('div');
              if (it.category) t.appendChild(el('div', 'sr-cat', it.category));
              var n = el('div', 'n'); n.appendChild(mark(it.name)); t.appendChild(n);
              var p = el('div', 'p');
              p.appendChild(el('span', it.old_price ? 'now sale' : 'now', it.price));
              if (it.old_price) p.appendChild(el('del', null, it.old_price));
              if (!it.in_stock) p.appendChild(el('span', 'sr-out', 'Sold out'));
              t.appendChild(p); a.appendChild(t); list.appendChild(a);
            });
            prodBox.appendChild(list);
            grid.appendChild(prodBox);
          }
          box.appendChild(grid);
          if (d.total > 0) {
            var all = el('a', 'sr-all'); all.href = d.all; all.dataset.nav = '1';
            all.appendChild(el('span', null, 'View all ' + d.total + (d.total === 1 ? ' result' : ' results') + ' for "' + q + '"'));
            all.appendChild(el('span', 'sr-arrow', '→'));
            box.appendChild(all);
          }
        },

        /* quick view modal */
        openQuick: function (url) {
          var self = this, body = qs('[data-quick-body]');
          this.quickOpen = true; lockScroll(true);
          if (this.quickCache[url]) { body.innerHTML = this.quickCache[url]; return; }
          body.innerHTML = '<div class="qv-loading"><span class="spinner"></span></div>';
          fetch(url, { headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { if (!r.ok) throw new Error(); return r.text(); })
            .then(function (html) { self.quickCache[url] = html; body.innerHTML = html; paintHearts(); })
            .catch(function () { self.closeAll(); toast('Could not load this product.', true); });
        }
      };
    });

    /* ---------- dismissible announcement ---------- */
    Alpine.data('announce', function () {
      return {
        visible: true,
        init: function () {
          var key = 'ee_ann_' + (this.$root.dataset.hash || '');
          try { this.visible = localStorage.getItem(key) !== '1'; } catch (e) { /* ignore */ }
          this._key = key;
        },
        dismiss: function () { this.visible = false; try { localStorage.setItem(this._key, '1'); } catch (e) { /* ignore */ } }
      };
    });

    /* ---------- hero slider with play/pause and arrows ---------- */
    Alpine.data('heroSlider', function () {
      return {
        index: 0,
        count: 0,
        paused: false,
        timer: null,
        get pauseLabel() { return this.paused ? 'Play slideshow' : 'Pause slideshow'; },
        get pauseClass() { return this.paused ? 'is-paused' : ''; },
        init: function () {
          var self = this;
          this.count = qsa('.hero-slide', this.$root).length;
          qsa('[data-dot]', this.$root).forEach(function (d) { d.addEventListener('click', function () { self.show(Number(d.dataset.dot)); self.restart(); }); });
          this.paused = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
          // Swipe left/right on touch screens.
          var x0 = null, y0 = null;
          this.$root.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; y0 = e.touches[0].clientY; }, { passive: true });
          this.$root.addEventListener('touchend', function (e) {
            if (x0 === null) return;
            var dx = e.changedTouches[0].clientX - x0, dy = e.changedTouches[0].clientY - y0;
            if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy)) { if (dx < 0) self.next(); else self.prev(); }
            x0 = null;
          }, { passive: true });
          this.restart();
        },
        show: function (i) {
          if (!this.count) return;
          this.index = (i + this.count) % this.count;
          var idx = this.index;
          qsa('.hero-slide', this.$root).forEach(function (s, n) { s.classList.toggle('is-active', n === idx); s.setAttribute('aria-hidden', n === idx ? 'false' : 'true'); });
          qsa('[data-dot]', this.$root).forEach(function (d, n) { d.classList.toggle('is-active', n === idx); });
        },
        next: function () { this.show(this.index + 1); this.restart(); },
        prev: function () { this.show(this.index - 1); this.restart(); },
        toggle: function () { this.paused = !this.paused; this.restart(); },
        restart: function () {
          var self = this;
          clearInterval(this.timer);
          if (!this.paused && this.count > 1) this.timer = setInterval(function () { self.show(self.index + 1); }, 6500);
        }
      };
    });

    /* ---------- flash sale countdown ---------- */
    Alpine.data('countdown', function () {
      return {
        days: '00', hours: '00', minutes: '00', seconds: '00',
        running: true,
        init: function () {
          var self = this;
          this.end = new Date(this.$root.dataset.end).getTime();
          if (!this.end) { this.running = false; return; }
          this.tick();
          this.timer = setInterval(function () { self.tick(); }, 1000);
        },
        tick: function () {
          var left = Math.max(0, Math.floor((this.end - Date.now()) / 1000));
          if (left <= 0) { this.running = false; clearInterval(this.timer); return; }
          var pad = function (n) { return (n < 10 ? '0' : '') + n; };
          this.days = pad(Math.floor(left / 86400));
          this.hours = pad(Math.floor(left % 86400 / 3600));
          this.minutes = pad(Math.floor(left % 3600 / 60));
          this.seconds = pad(left % 60);
        }
      };
    });

    /* ---------- horizontal carousel with arrows ---------- */
    Alpine.data('carousel', function () {
      return {
        atStart: true,
        atEnd: false,
        get prevDisabled() { return this.atStart; },
        get nextDisabled() { return this.atEnd; },
        init: function () {
          var self = this;
          var track = qs('[data-track]', this.$root);
          if (!track) return;
          track.addEventListener('scroll', function () { self.update(); }, { passive: true });
          window.addEventListener('resize', function () { self.update(); });
          this.update();
        },
        track: function () { return qs('[data-track]', this.$root); },
        update: function () {
          var t = this.track(); if (!t) return;
          this.atStart = t.scrollLeft <= 4;
          this.atEnd = t.scrollLeft + t.clientWidth >= t.scrollWidth - 4;
        },
        step: function () { var c = this.track().firstElementChild; return c ? c.getBoundingClientRect().width + 16 : 300; },
        next: function () { this.track().scrollBy({ left: this.step() * 2, behavior: 'smooth' }); },
        prev: function () { this.track().scrollBy({ left: -this.step() * 2, behavior: 'smooth' }); }
      };
    });

    /* ---------- home page product tabs (AJAX) ---------- */
    Alpine.data('productTabs', function () {
      return {
        loading: false,
        viewAll: '',
        cache: {},
        get gridClass() { return this.loading ? 'is-loading' : ''; },
        grid: function () { return qs('[data-tab-grid]', this.$root); },
        init: function () {
          var first = qs('[data-tab].active', this.$root);
          if (first) { this.cache[first.dataset.tab] = this.grid().innerHTML; this.viewAll = first.dataset.url; }
        },
        pick: function (e) {
          var self = this, btn = e.currentTarget, key = btn.dataset.tab;
          qsa('[data-tab]', this.$root).forEach(function (b) { b.classList.toggle('active', b === btn); b.setAttribute('aria-selected', b === btn ? 'true' : 'false'); });
          this.viewAll = btn.dataset.url;
          btn.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
          if (this.cache[key]) { this.grid().innerHTML = this.cache[key]; this.grid().scrollLeft = 0; this.grid().dispatchEvent(new Event('scroll')); paintHearts(); return; }
          this.loading = true;
          send(btn.dataset.src).then(function (d) {
            self.cache[key] = d.html;
            self.grid().innerHTML = d.html;
            self.grid().scrollLeft = 0;
            self.grid().dispatchEvent(new Event('scroll'));
            self.loading = false;
            paintHearts();
          }).catch(function () { self.loading = false; toast('Could not load products.', true); });
        }
      };
    });

    /* ---------- product form: options, quantity, sticky bar ---------- */
    Alpine.data('productForm', function () {
      return {
        qty: 1,
        max: 20,
        color: '',
        size: '',
        stickyOn: false,
        get stickyClass() { return this.stickyOn ? 'show' : ''; },
        init: function () {
          var self = this, el = this.$root;
          this.max = Number(el.dataset.max || 20);
          var c = qs('input[name=color]:checked', el), s = qs('input[name=size]:checked', el);
          this.color = c ? c.value : ''; this.size = s ? s.value : '';
          el.addEventListener('change', function (e) {
            if (e.target.name === 'color') self.color = e.target.value;
            if (e.target.name === 'size') self.size = e.target.value;
          });
          var anchor = qs('[data-buy-anchor]', el);
          if (anchor && 'IntersectionObserver' in window && el.dataset.sticky) {
            new IntersectionObserver(function (en) { self.stickyOn = !en[0].isIntersecting && en[0].boundingClientRect.top < 0; }).observe(anchor);
          }
        },
        inc: function () { this.qty = Math.min(this.max, this.qty + 1); },
        dec: function () { this.qty = Math.max(1, this.qty - 1); },
        setQty: function (e) { var v = parseInt(e.target.value, 10); this.qty = isNaN(v) ? 1 : Math.min(this.max, Math.max(1, v)); e.target.value = this.qty; },
        stickyAdd: function () { var f = qs('form[data-add-to-cart]', this.$root); if (f) submitCartForm(f, qs('[data-sticky-btn]', this.$root)); }
      };
    });

    /* ---------- product gallery ---------- */
    Alpine.data('gallery', function () {
      return {
        zoom: false,
        get mainClass() { return this.zoom ? 'zoom' : ''; },
        img: function () { return qs('[data-main-img]', this.$root); },
        pick: function (e) {
          var b = e.currentTarget;
          this.img().src = b.dataset.src;
          this.zoom = false;
          qsa('[data-thumb]', this.$root).forEach(function (t) { t.classList.toggle('active', t === b); });
        },
        toggleZoom: function () { this.zoom = !this.zoom; },
        move: function (e) {
          if (!this.zoom) return;
          var r = e.currentTarget.getBoundingClientRect();
          this.img().style.transformOrigin = ((e.clientX - r.left) / r.width * 100) + '% ' + ((e.clientY - r.top) / r.height * 100) + '%';
        }
      };
    });

    /* ---------- generic AJAX form (contact, newsletter, reviews, restock, returns) ---------- */
    Alpine.data('ajaxForm', function () {
      return {
        busy: false,
        done: false,
        message: '',
        error: '',
        get hasMessage() { return this.message !== ''; },
        get hasError() { return this.error !== ''; },
        get btnClass() { return this.busy ? 'is-loading' : ''; },
        get formClass() { return this.done ? 'is-done' : ''; },
        submit: function (e) {
          var self = this, form = e.target;
          this.busy = true; this.message = ''; this.error = '';
          qsa('[data-error-for]', form).forEach(function (el) { el.textContent = ''; });
          qsa('.is-invalid', form).forEach(function (el) { el.classList.remove('is-invalid'); });
          send(form.action, { body: new FormData(form) })
            .then(function (d) {
              self.busy = false; self.message = d.message || 'Thank you.';
              if (form.dataset.keep !== '1') { form.reset(); self.done = true; }
              if (form.dataset.toast === '1') toast(self.message);
            })
            .catch(function (err) {
              self.busy = false; self.error = err.message;
              Object.keys(err.errors || {}).forEach(function (k) {
                var slot = qs('[data-error-for="' + k + '"]', form); if (slot) slot.textContent = err.errors[k][0];
                var input = form.elements[k]; if (input && input.classList) input.classList.add('is-invalid');
              });
            });
        },
        again: function () { this.done = false; this.message = ''; }
      };
    });

    /* ---------- star picker for the review form ---------- */
    Alpine.data('starPicker', function () {
      return {
        value: 5,
        init: function () { this.paint(); },
        pick: function (e) { this.value = Number(e.currentTarget.dataset.star); qs('input[name=rating]', this.$root).value = this.value; this.paint(); },
        paint: function () { var v = this.value; qsa('[data-star]', this.$root).forEach(function (b) { b.classList.toggle('on', Number(b.dataset.star) <= v); }); }
      };
    });

    /* ---------- slider: scroll-snap carousel with arrows, progress, loop and autoplay ---------- */
    Alpine.data('slider', function () {
      return {
        progress: 0,
        thumb: 100,
        get barStyle() { return 'width:' + this.thumb + '%;transform:translateX(' + (this.progress * (100 / this.thumb - 1) * 100) + '%)'; },
        track: function () { return qs('[data-track]', this.$root); },
        init: function () {
          var self = this, root = this.$root, track = this.track();
          if (!track) return;
          var onScroll = function () { self.measure(); };
          track.addEventListener('scroll', onScroll, { passive: true });
          window.addEventListener('resize', onScroll);
          setTimeout(onScroll, 50);

          // Autoplay: pauses on hover, focus, touch, hidden tab and reduced motion.
          var every = Number(root.dataset.autoplay || 0);
          this._hold = false;
          if (every && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            ['mouseenter', 'focusin', 'touchstart'].forEach(function (ev) { root.addEventListener(ev, function () { self._hold = true; }, { passive: true }); });
            ['mouseleave', 'focusout'].forEach(function (ev) { root.addEventListener(ev, function () { self._hold = false; }); });
            setInterval(function () { if (!self._hold && !document.hidden && self.inView()) self.next(); }, every);
          }

          // Mouse drag to scroll on desktop.
          var down = false, startX = 0, startLeft = 0, moved = false;
          track.addEventListener('pointerdown', function (e) {
            if (e.pointerType !== 'mouse') return;
            down = true; moved = false; startX = e.clientX; startLeft = track.scrollLeft;
          });
          window.addEventListener('pointermove', function (e) {
            if (!down) return;
            var dx = e.clientX - startX;
            if (!moved && Math.abs(dx) > 5) { moved = true; track.classList.add('is-dragging'); }
            if (moved) track.scrollLeft = startLeft - dx;
          });
          window.addEventListener('pointerup', function () {
            if (!down) return;
            down = false; track.classList.remove('is-dragging');
            if (moved) self.snap();
          });
          track.addEventListener('click', function (e) { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
        },
        inView: function () { var r = this.$root.getBoundingClientRect(); return r.bottom > 0 && r.top < window.innerHeight; },
        measure: function () {
          var t = this.track(), max = t.scrollWidth - t.clientWidth;
          this.thumb = t.scrollWidth ? Math.max(8, Math.min(100, t.clientWidth / t.scrollWidth * 100)) : 100;
          this.progress = max > 0 ? Math.min(1, t.scrollLeft / max) : 0;
        },
        step: function () {
          var t = this.track(), first = t.firstElementChild;
          if (!first) return t.clientWidth;
          var gap = parseFloat(getComputedStyle(t).columnGap || getComputedStyle(t).gap) || 0;
          var w = first.getBoundingClientRect().width + gap;
          return Math.max(w, Math.floor(t.clientWidth / w) * w);
        },
        snap: function () {
          var t = this.track(), first = t.firstElementChild;
          if (!first) return;
          var gap = parseFloat(getComputedStyle(t).columnGap) || 0, w = first.getBoundingClientRect().width + gap;
          t.scrollTo({ left: Math.round(t.scrollLeft / w) * w, behavior: 'smooth' });
        },
        next: function () {
          var t = this.track(), max = t.scrollWidth - t.clientWidth;
          if (max <= 2) return;
          if (t.scrollLeft >= max - 4) t.scrollTo({ left: 0, behavior: 'smooth' });
          else t.scrollBy({ left: this.step(), behavior: 'smooth' });
        },
        prev: function () {
          var t = this.track(), max = t.scrollWidth - t.clientWidth;
          if (max <= 2) return;
          if (t.scrollLeft <= 4) t.scrollTo({ left: max, behavior: 'smooth' });
          else t.scrollBy({ left: -this.step(), behavior: 'smooth' });
        }
      };
    });

    /* ---------- shop: AJAX filters, sorting and load more ----------
       The URL is the single source of truth: every control edits the current
       query string, so one filter never wipes out another. */
    Alpine.data('shopFilters', function () {
      return {
        loading: false,
        loadingMore: false,
        label: '',
        next: '',
        filtersOpen: false,
        get gridClass() { return this.loading ? 'is-loading' : ''; },
        get moreClass() { return this.loadingMore ? 'is-loading' : ''; },
        get hasNext() { return !!this.next; },
        get filtersClass() { return this.filtersOpen ? 'open' : ''; },
        init: function () {
          var self = this, root = this.$root;
          this.label = (qs('.shop-toolbar .count', root) || {}).textContent || '';
          this.next = root.dataset.next || '';
          this._seq = 0;
          this._timer = null;
          root.addEventListener('click', function (e) {
            var link = e.target.closest('[data-filter-link]');
            if (link) { e.preventDefault(); self.setParam(link.dataset.filterLink, link.dataset.value || ''); return; }
            var chip = e.target.closest('[data-collection]');
            if (chip) { e.preventDefault(); self.goCollection(chip); return; }
            var unset = e.target.closest('[data-unset]');
            if (unset) { e.preventDefault(); self.unset(unset.dataset.unset); }
          });
          window.addEventListener('popstate', function () { self.load(location.href, { push: false }); });
        },
        url: function () { var u = new URL(location.href); u.searchParams.delete('page'); u.searchParams.delete('ajax'); return u; },
        setParam: function (key, value) {
          var u = this.url();
          if (value) u.searchParams.set(key, value); else u.searchParams.delete(key);
          this.load(u.toString(), { push: true });
        },
        unset: function (keys) {
          var u = this.url();
          if (keys === 'all') {
            ['q', 'color', 'min', 'max', 'in_stock', 'sale', 'limited'].forEach(function (k) { u.searchParams.delete(k); });
          } else {
            keys.split(',').forEach(function (k) { u.searchParams.delete(k); });
          }
          this.load(u.toString(), { push: true });
          this.closeFilters();
        },
        goCollection: function (chip) {
          var target = new URL(chip.href), current = this.url();
          current.searchParams.forEach(function (v, k) { if (k !== 'color') target.searchParams.set(k, v); });
          qsa('[data-collection]', this.$root).forEach(function (c) { c.classList.toggle('active', c === chip); });
          chip.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
          this.load(target.toString(), { push: true, hero: true });
        },
        apply: function (e) {
          if (e && e.target && e.target.type === 'number') return; // prices apply on pause, see priceInput
          this.readForm();
        },
        priceInput: function (e) {
          if (e.target.type !== 'number') return;
          var self = this;
          clearTimeout(this._timer);
          this._timer = setTimeout(function () { self.readForm(); }, 650);
        },
        readForm: function () {
          var form = qs('form[data-filter-form]', this.$root), u = this.url();
          ['min', 'max'].forEach(function (k) { var v = (form.elements[k].value || '').trim(); if (v) u.searchParams.set(k, v); else u.searchParams.delete(k); });
          ['in_stock', 'sale', 'limited'].forEach(function (k) { if (form.elements[k].checked) u.searchParams.set(k, '1'); else u.searchParams.delete(k); });
          if (u.toString() !== this.url().toString()) this.load(u.toString(), { push: true });
        },
        sort: function (e) { this.setParam('sort', e.target.value === 'featured' ? '' : e.target.value); },
        openFilters: function () { this.filtersOpen = true; lockScroll(true); },
        closeFilters: function () { this.filtersOpen = false; lockScroll(false); },
        more: function () {
          if (!this.next || this.loadingMore) return;
          this.load(this.next, { append: true });
        },
        load: function (href, opts) {
          opts = opts || {};
          var self = this, seq = ++this._seq;
          var u = new URL(href, location.href);
          u.searchParams.set('ajax', '1');
          if (opts.append) this.loadingMore = true; else this.loading = true;
          send(u.toString()).then(function (d) {
            if (seq !== self._seq) return; // a newer request has started; ignore this one
            var grid = qs('[data-shop-grid]', self.$root);
            if (opts.append) {
              grid.insertAdjacentHTML('beforeend', d.html);
            } else {
              // Keep the height while swapping so the page does not jump.
              grid.style.minHeight = grid.offsetHeight + 'px';
              grid.innerHTML = d.html;
              requestAnimationFrame(function () { grid.style.minHeight = ''; });
              var active = qs('[data-active-filters]', self.$root);
              if (active) active.innerHTML = d.active;
            }
            if (opts.hero || (!opts.append && opts.push === false)) {
              var hero = qs('[data-shop-hero]');
              if (hero && d.hero) hero.outerHTML = d.hero;
              if (d.title) document.title = d.title;
            }
            self.label = d.label;
            self.next = d.next || '';
            self.loading = false; self.loadingMore = false;
            u.searchParams.delete('ajax');
            if (opts.push) history.pushState({}, '', u.toString());
            if (!opts.append) {
              self.syncControls(new URL(location.href));
              var top = self.$root.getBoundingClientRect().top;
              if (top < 0) window.scrollTo({ top: top + window.scrollY - 100, behavior: 'smooth' });
            }
            paintHearts();
          }).catch(function () {
            if (seq !== self._seq) return;
            self.loading = false; self.loadingMore = false;
            toast('Could not load products. Please try again.', true);
          });
        },
        // Mirror the URL in every control after an AJAX update or back/forward.
        syncControls: function (u) {
          var p = u.searchParams, root = this.$root;
          qsa('[data-filter-link]', root).forEach(function (a) {
            a.classList.toggle('active', (p.get(a.dataset.filterLink) || '') === (a.dataset.value || ''));
          });
          var form = qs('form[data-filter-form]', root);
          if (form) {
            ['min', 'max'].forEach(function (k) { if (document.activeElement !== form.elements[k]) form.elements[k].value = p.get(k) || ''; });
            ['in_stock', 'sale', 'limited'].forEach(function (k) { form.elements[k].checked = p.get(k) === '1'; });
          }
          var sel = qs('select[name=sort]', root); if (sel) sel.value = p.get('sort') || 'featured';
          var path = u.pathname.replace(/\/$/, '');
          qsa('[data-collection]', root).forEach(function (c) {
            c.classList.toggle('active', new URL(c.href).pathname.replace(/\/$/, '') === path);
          });
        }
      };
    });

    /* ---------- wishlist page and recently viewed strip ---------- */
    Alpine.data('productList', function () {
      return {
        loading: true,
        empty: false,
        init: function () {
          var self = this, el = this.$root, key = el.dataset.source === 'recent' ? LS_RECENT : LS_WISH;
          var ids = readList(key);
          if (el.dataset.exclude) ids = ids.filter(function (i) { return i !== Number(el.dataset.exclude); });
          ids = ids.slice(0, Number(el.dataset.limit || 40));
          if (!ids.length) { this.loading = false; this.empty = true; return; }
          send(EE.routes.ids + '?ids=' + ids.join(',')).then(function (d) {
            self.loading = false; self.empty = d.count === 0;
            qs('[data-list-grid]', el).innerHTML = d.html;
            paintHearts();
          }).catch(function () { self.loading = false; self.empty = true; });
          if (key === LS_WISH) window.addEventListener('ee:wish', function () {
            var keep = readList(LS_WISH);
            qsa('[data-list-grid] .product-card', el).forEach(function (c) { if (keep.indexOf(Number(c.dataset.id)) === -1) c.remove(); });
            self.empty = keep.length === 0;
          });
        },
        get showEmpty() { return !this.loading && this.empty; },
        get showList() { return !this.empty; }
      };
    });

    /* Remember product views for the "recently viewed" strip. */
    Alpine.data('trackView', function () {
      return {
        init: function () {
          var id = Number(this.$root.dataset.id);
          if (!id) return;
          var list = readList(LS_RECENT).filter(function (i) { return i !== id; });
          list.unshift(id);
          writeList(LS_RECENT, list.slice(0, 16));
        }
      };
    });

    /* ---------- normal (full page) form: spinner and no double submit ---------- */
    Alpine.data('ajaxSubmitGuard', function () {
      return {
        busy: false,
        get btnClass() { return this.busy ? 'is-loading' : ''; },
        lock: function (e) { if (this.busy) { e.preventDefault(); return; } this.busy = true; }
      };
    });

    /* ---------- sign in / sign up card ---------- */
    Alpine.data('authPortal', function () {
      return {
        mode: 'login',
        get isLogin() { return this.mode === 'login'; },
        get isRegister() { return this.mode === 'register'; },
        get tabsClass() { return 'on-' + this.mode; },
        init: function () { this.mode = this.$root.dataset.mode === 'register' ? 'register' : 'login'; },
        pick: function (e) {
          var m = e.currentTarget.dataset.mode;
          if (m === this.mode) return;
          this.mode = m;
          var url = m === 'register' ? this.$root.dataset.registerUrl : this.$root.dataset.loginUrl;
          history.replaceState(null, '', url);
          document.title = document.title.replace(/^(Sign in|Create account)/, m === 'register' ? 'Create account' : 'Sign in');
          var self = this;
          setTimeout(function () {
            var pane = qsa('.auth-pane', self.$root)[m === 'register' ? 1 : 0];
            var first = pane && qs('input:not([type=hidden])', pane);
            if (first) first.focus({ preventScroll: true });
          }, 60);
        }
      };
    });

    /* ---------- password field: show/hide and strength ---------- */
    Alpine.data('pwField', function () {
      return {
        show: false,
        score: -1,
        get inputType() { return this.show ? 'text' : 'password'; },
        get eyeLabel() { return this.show ? 'Hide password' : 'Show password'; },
        get eyeClass() { return this.show ? 'is-on' : ''; },
        get strengthClass() { return this.score < 0 ? '' : 's-' + this.score; },
        get strengthLabel() {
          return ['8+ characters, letters and numbers', 'Weak', 'Fair', 'Good', 'Strong'][this.score < 0 ? 0 : this.score];
        },
        toggle: function () { this.show = !this.show; },
        measure: function (e) {
          var v = e.target.value, s = 0;
          if (!v) { this.score = -1; return; }
          if (v.length >= 8) s++;
          if (/[a-z]/i.test(v) && /\d/.test(v)) s++;
          if (/[A-Z]/.test(v) && /[a-z]/.test(v)) s++;
          if (v.length >= 12 || /[^A-Za-z0-9]/.test(v)) s++;
          this.score = Math.max(1, s);
        }
      };
    });

    /* ---------- account page tabs ---------- */
    Alpine.data('accountTabs', function () {
      return {
        init: function () {
          var hash = (location.hash || '').replace('#', '');
          if (hash && qs('[data-pane="' + hash + '"]', this.$root)) this.show(hash);
        },
        pick: function (e) { var key = e.currentTarget.dataset.pane; this.show(key); history.replaceState(null, '', '#' + key); },
        show: function (key) {
          qsa('[data-pane]', this.$root).forEach(function (b) { b.classList.toggle('active', b.dataset.pane === key); });
          qsa('[data-pane-body]', this.$root).forEach(function (p) { p.classList.toggle('is-active', p.dataset.paneBody === key); });
        }
      };
    });

    /* ---------- checkout: live delivery fee and payment panels ---------- */
    Alpine.data('checkout', function () {
      return {
        ship: '',
        total: '',
        method: 'cod',
        busy: false,
        get bkashOn() { return this.method === 'bkash'; },
        get btnClass() { return this.busy ? 'is-loading' : ''; },
        init: function () {
          var self = this, el = this.$root;
          this.sub = Number(el.dataset.subtotal); this.disc = Number(el.dataset.discount); this.cur = el.dataset.currency;
          var pm = qs('input[name=payment_method]:checked', el); this.method = pm ? pm.value : 'cod';
          el.addEventListener('change', function (e) {
            if (e.target.name === 'area') self.refresh();
            if (e.target.name === 'payment_method') self.method = e.target.value;
          });
          this.refresh();
        },
        fmt: function (n) { return this.cur + ' ' + Math.round(n).toLocaleString('en-US'); },
        refresh: function () {
          var a = qs('input[name=area]:checked', this.$root), fee = a ? Number(a.dataset.fee) : 0;
          this.ship = fee > 0 ? this.fmt(fee) : 'Free';
          this.total = this.fmt(Math.max(this.sub - this.disc + fee, 0));
        },
        submitting: function () { this.busy = true; }
      };
    });

    /* ---------- footer column toggle (phones only; always open on desktop via CSS) ---------- */
    Alpine.data('footCol', function () {
      return {
        open: false,
        get colClass() { return this.open ? 'is-open' : ''; },
        get expanded() { return this.open ? 'true' : 'false'; },
        toggle: function () { this.open = !this.open; }
      };
    });
    /* ---------- "show more" list toggle ---------- */
    Alpine.data('moreList', function () {
      return {
        open: false,
        get listClass() { return this.open ? 'is-open' : ''; },
        get label() { return this.open ? 'Fewer colours' : 'More colours'; },
        toggle: function () { this.open = !this.open; }
      };
    });

    /* ---------- simple accordion toggle for mobile footer and filters ---------- */
    Alpine.data('reveal', function () {
      return {
        init: function () {
          var el = this.$root;
          if (!('IntersectionObserver' in window)) { el.classList.add('in'); return; }
          var io = new IntersectionObserver(function (en) { if (en[0].isIntersecting) { el.classList.add('in'); io.disconnect(); } }, { rootMargin: '0px 0px -40px 0px' });
          io.observe(el);
        }
      };
    });
  });

  /* Reveal on scroll for plain .reveal elements (transform only; content stays visible). */
  document.addEventListener('DOMContentLoaded', function () {
    document.documentElement.classList.remove('no-js');
    if (!('IntersectionObserver' in window)) { qsa('.reveal').forEach(function (el) { el.classList.add('in'); }); return; }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -40px 0px' });
    var watch = function (root) { qsa('.reveal:not(.in)', root).forEach(function (el) { io.observe(el); }); };
    watch(document);
    new MutationObserver(function () { watch(document); }).observe(document.body, { childList: true, subtree: true });
  });
})();

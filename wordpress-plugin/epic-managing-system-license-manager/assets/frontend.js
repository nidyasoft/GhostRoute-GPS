/**
 * EMSLM v4.1.0 Front-End Interactive Engine
 * Zero external dependencies — handles:
 *  1) Sticky Buy Bar reveal via IntersectionObserver
 *  2) Gallery thumbnail swap & Lightbox zoom modal
 *  3) Companion Add-ons live price calculator + AJAX multi-item cart
 *  4) Per-Product FAQ Accordion + Category Filter Pills + Live Search
 *  5) Executive CEO Smart Seat-Based Tier Recommender
 *  6) AJAX Executive Demo & Consultation Lead Form
 */
(function () {
  'use strict';

  var cfg = window.EMSLM_FE || { ajaxUrl: '/wp-admin/admin-ajax.php', nonce: '', cartUrl: '/cart/' };

  function toFaDigits(str) {
    var map = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    return String(str).replace(/[0-9]/g, function (d) { return map[Number(d)]; });
  }

  function formatToman(num) {
    if (!num || num <= 0) {
      return 'بر اساس استعلام';
    }
    var formatted = Math.round(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    return toFaDigits(formatted) + ' تومان';
  }

  /* 1. Sticky Purchase Bar (shows after Hero scrolls out of view) */
  function initStickyBar() {
    var bar = document.querySelector('.emslm-js-sticky-bar');
    var hero = document.getElementById('emslmHeroSection');
    if (!bar || !hero) {
      return;
    }
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            bar.classList.remove('is-visible');
          } else {
            bar.classList.add('is-visible');
          }
        });
      }, { threshold: 0.08 });
      io.observe(hero);
    } else {
      window.addEventListener('scroll', function () {
        var rect = hero.getBoundingClientRect();
        if (rect.bottom < 0) {
          bar.classList.add('is-visible');
        } else {
          bar.classList.remove('is-visible');
        }
      }, { passive: true });
    }
  }

  /* 2. Gallery Thumbnail Swap & Lightbox Zoom Modal */
  function initGalleryAndLightbox() {
    document.querySelectorAll('.emslm-js-swap-img').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var full = btn.getAttribute('data-full');
        if (!full) { return; }
        var container = btn.closest('.emslm-r-hero-visual');
        var mainImg = container ? container.querySelector('.emslm-r-main-img') : null;
        if (mainImg) {
          mainImg.setAttribute('src', full);
          mainImg.setAttribute('data-full', full);
        }
        if (container) {
          container.querySelectorAll('.emslm-js-swap-img').forEach(function (b) {
            b.classList.remove('is-active');
          });
        }
        btn.classList.add('is-active');
      });
    });

    document.addEventListener('click', function (ev) {
      var img = ev.target && ev.target.closest ? ev.target.closest('.emslm-js-lightbox') : null;
      if (!img) { return; }
      var src = img.getAttribute('data-full') || img.getAttribute('src');
      if (!src) { return; }
      var overlay = document.createElement('div');
      overlay.className = 'emslm-lightbox-overlay';
      overlay.setAttribute('role', 'dialog');
      overlay.setAttribute('aria-modal', 'true');
      var big = document.createElement('img');
      big.src = src;
      big.alt = img.alt || 'Preview';
      overlay.appendChild(big);
      function closeOverlay() {
        if (overlay.parentNode) { overlay.parentNode.removeChild(overlay); }
      }
      overlay.addEventListener('click', closeOverlay);
      document.addEventListener('keydown', function escHandler(e) {
        if (e.key === 'Escape') {
          closeOverlay();
          document.removeEventListener('keydown', escHandler);
        }
      });
      document.body.appendChild(overlay);
    });
  }

  /* 3. Companion Add-ons Bundle Calculator & AJAX Cart */
  function initAddonBundle() {
    document.querySelectorAll('.emslm-r-bundle-box').forEach(function (box) {
      var baseId = parseInt(box.getAttribute('data-base-id') || '0', 10);
      var basePrice = parseFloat(box.getAttribute('data-base-price') || '0');
      var totalEl = box.querySelector('.emslm-js-bundle-total');
      var statusEl = box.querySelector('.emslm-js-bundle-status');
      var buyBtn = box.querySelector('.emslm-js-bundle-buy');
      var checks = box.querySelectorAll('.emslm-js-addon-chk');

      function recalc() {
        var sum = basePrice > 0 ? basePrice : 0;
        checks.forEach(function (chk) {
          var parent = chk.closest('.emslm-r-bundle-item');
          if (chk.checked) {
            if (parent) { parent.classList.add('is-selected'); }
            var p = parseFloat(chk.getAttribute('data-price') || '0');
            if (p > 0) { sum += p; }
          } else {
            if (parent) { parent.classList.remove('is-selected'); }
          }
        });
        if (totalEl) {
          totalEl.textContent = formatToman(sum);
        }
      }

      checks.forEach(function (chk) {
        chk.addEventListener('change', recalc);
      });

      if (buyBtn) {
        buyBtn.addEventListener('click', function () {
          var ids = [];
          if (baseId > 0) { ids.push(baseId); }
          checks.forEach(function (chk) {
            if (chk.checked) {
              var id = parseInt(chk.value, 10);
              if (id > 0) { ids.push(id); }
            }
          });
          if (!ids.length) {
            return;
          }
          buyBtn.disabled = true;
          if (statusEl) { statusEl.textContent = 'در حال افزودن به سبد خرید...'; }

          var fd = new FormData();
          fd.append('action', 'emslm_add_bundle_to_cart');
          fd.append('nonce', cfg.nonce || '');
          ids.forEach(function (id) { fd.append('product_ids[]', String(id)); });

          fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (res) {
              if (res && res.success && res.data) {
                if (statusEl) { statusEl.textContent = res.data.message || 'به سبد خرید اضافه شد.'; }
                window.location.href = res.data.cart_url || cfg.cartUrl;
              } else {
                buyBtn.disabled = false;
                if (statusEl) {
                  statusEl.textContent = (res && res.data && res.data.message) ? res.data.message : 'خطا در افزودن به سبد خرید.';
                }
              }
            })
            .catch(function () {
              buyBtn.disabled = false;
              if (statusEl) { statusEl.textContent = 'خطا در ارتباط با سرور.'; }
            });
        });
      }
    });
  }

  /* 4. Per-Product FAQ Accordion + Category Filter + Live Search */
  function initFaq() {
    document.querySelectorAll('.emslm-r-faq-sec').forEach(function (sec) {
      var items = Array.prototype.slice.call(sec.querySelectorAll('.emslm-r-faq-item'));
      var search = sec.querySelector('.emslm-js-faq-search');
      var catBtns = Array.prototype.slice.call(sec.querySelectorAll('.emslm-js-faq-cat'));
      var activeCat = 'همه';

      items.forEach(function (item) {
        var btn = item.querySelector('.emslm-js-faq-toggle');
        if (!btn) { return; }
        btn.addEventListener('click', function () {
          var isOpen = item.classList.contains('is-open');
          item.classList.toggle('is-open', !isOpen);
          btn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
        });
      });

      function applyFilter() {
        var q = search ? search.value.trim().toLowerCase() : '';
        items.forEach(function (item) {
          var cat = item.getAttribute('data-cat') || '';
          var txt = (item.textContent || '').toLowerCase();
          var okCat = (activeCat === 'همه' || cat === activeCat);
          var okQ = (!q || txt.indexOf(q) !== -1);
          item.classList.toggle('is-hidden', !(okCat && okQ));
        });
      }

      catBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
          activeCat = btn.getAttribute('data-cat') || 'همه';
          catBtns.forEach(function (b) { b.classList.remove('is-active'); });
          btn.classList.add('is-active');
          applyFilter();
        });
      });

      if (search) {
        search.addEventListener('input', applyFilter);
      }
    });
  }

  /* 5. Executive CEO Smart Seat-Based Recommender */
  function initRecommender() {
    document.querySelectorAll('.emslm-js-recommender').forEach(function (card) {
      var tiersRaw = card.getAttribute('data-tiers') || '{}';
      var tiers = {};
      try { tiers = JSON.parse(tiersRaw); } catch (e) { tiers = {}; }

      var slider = card.querySelector('.emslm-js-rec-slider');
      var seatsLbl = card.querySelector('.emslm-js-rec-seats-lbl');
      var needs = Array.prototype.slice.call(card.querySelectorAll('.emslm-js-rec-need'));
      var titleEl = card.querySelector('.emslm-js-rec-title');
      var subEl = card.querySelector('.emslm-js-rec-sub');
      var priceEl = card.querySelector('.emslm-js-rec-price');
      var hwEl = card.querySelector('.emslm-js-rec-hw');
      var urlEl = card.querySelector('.emslm-js-rec-url');
      var cartEl = card.querySelector('.emslm-js-rec-cart');

      var seatLabels = { 1: 'تا ۱۰۰ نفر', 2: '۱۰۰ تا ۳۰۰ نفر', 3: '۳۰۰ تا ۱٬۰۰۰ نفر', 4: '۱٬۰۰۰ تا ۵٬۰۰۰ نفر', 5: 'بالای ۵٬۰۰۰ نفر' };
      var order = ['basic', 'economic', 'engineering', 'enterprise', 'premium_plus'];

      function compute() {
        var step = slider ? parseInt(slider.value, 10) : 2;
        if (seatsLbl) { seatsLbl.textContent = seatLabels[step] || 'تا ۳۰۰ نفر'; }

        var minIdx = Math.max(0, Math.min(4, step - 1));
        var selectedNeeds = needs.filter(function (n) { return n.checked; }).map(function (n) { return n.value; });

        // Upgrade recommendation intelligently when advanced needs are checked
        if (selectedNeeds.indexOf('iam_dlp') !== -1) {
          minIdx = Math.max(minIdx, 4);
        } else if (selectedNeeds.indexOf('livekit_ptt') !== -1) {
          minIdx = Math.max(minIdx, 3);
        } else if (selectedNeeds.indexOf('tracking_antispoof') !== -1 || selectedNeeds.indexOf('ai_gateway') !== -1) {
          minIdx = Math.max(minIdx, 2);
        } else if (selectedNeeds.indexOf('office_full') !== -1) {
          minIdx = Math.max(minIdx, 2);
        } else if (selectedNeeds.indexOf('office_basic') !== -1) {
          minIdx = Math.max(minIdx, 1);
        }

        var slug = order[minIdx];
        var t = tiers[slug] || tiers[Object.keys(tiers)[0]];
        if (!t) { return; }

        if (titleEl) { titleEl.textContent = t.title || slug; }
        if (subEl) { subEl.textContent = t.subtitle || ''; }
        if (priceEl) { priceEl.textContent = t.price || '—'; }
        if (hwEl) { hwEl.textContent = t.hardware || '—'; }
        if (urlEl) { urlEl.setAttribute('href', t.url || '#'); }
        if (cartEl) { cartEl.setAttribute('href', t.cartUrl || '#'); }
      }

      if (slider) { slider.addEventListener('input', compute); }
      needs.forEach(function (n) { n.addEventListener('change', compute); });
      compute();
    });
  }

  /* 6. AJAX Demo & Consultation Lead Form */
  function initLeadForms() {
    document.querySelectorAll('.emslm-js-lead-form').forEach(function (form) {
      form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        var msgEl = form.querySelector('.emslm-js-lead-msg');
        var btn = form.querySelector('button[type="submit"]');
        if (btn) { btn.disabled = true; }
        if (msgEl) {
          msgEl.className = 'emslm-js-lead-msg';
          msgEl.textContent = 'در حال ثبت درخواست...';
        }

        var fd = new FormData(form);
        fd.append('action', 'emslm_submit_demo_lead');
        fd.append('nonce', cfg.nonce || '');

        fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (btn) { btn.disabled = false; }
            if (res && res.success && res.data) {
              if (msgEl) {
                msgEl.className = 'emslm-js-lead-msg is-ok';
                msgEl.textContent = res.data.message || 'درخواست شما با موفقیت ثبت شد.';
              }
              form.reset();
            } else {
              if (msgEl) {
                msgEl.className = 'emslm-js-lead-msg is-err';
                msgEl.textContent = (res && res.data && res.data.message) ? res.data.message : 'ثبت درخواست با خطا مواجه شد.';
              }
            }
          })
          .catch(function () {
            if (btn) { btn.disabled = false; }
            if (msgEl) {
              msgEl.className = 'emslm-js-lead-msg is-err';
              msgEl.textContent = 'خطا در ارتباط با سرور. لطفاً دوباره تلاش کنید.';
            }
          });
      });
    });
  }

  function boot() {
    initStickyBar();
    initGalleryAndLightbox();
    initAddonBundle();
    initFaq();
    initRecommender();
    initLeadForms();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();

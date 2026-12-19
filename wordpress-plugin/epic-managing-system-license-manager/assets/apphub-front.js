(function () {
  'use strict';

  var roots = document.querySelectorAll('#apphub-showcase-root, .apphub-s-widget-root');
  if (!roots || !roots.length) return;

  var cfg = window.APPHUB_FE || {};

  roots.forEach(function (root) {
    var productId = root.getAttribute('data-product-id') || '0';
    var state = {
      channel: 'DIRECT_WEBSITE',
      variationId: '0',
      planTitle: '',
      priceText: ''
    };

    // 1. Variation Plan Cards
    var planCards = root.querySelectorAll('.apphub-s-plan-card');
    var hiddenVid = root.querySelector('#apphub-selected-vid');
    var summaryTitle = root.querySelector('#apphub-selected-plan-title');
    var summaryPrice = root.querySelector('#apphub-selected-plan-price');
    var stickyTitle = root.querySelector('#apphub-sticky-plan') || document.getElementById('apphub-sticky-plan');
    var stickyPrice = root.querySelector('#apphub-sticky-price') || document.getElementById('apphub-sticky-price');

    function selectPlanCard(card) {
      if (!card) return;
      planCards.forEach(function (c) { c.classList.remove('is-selected'); });
      card.classList.add('is-selected');
      state.variationId = card.getAttribute('data-vid') || '0';
      state.planTitle = card.getAttribute('data-title') || '';
      state.priceText = card.getAttribute('data-price') || '';
      if (hiddenVid) hiddenVid.value = state.variationId;
      if (summaryTitle) summaryTitle.textContent = state.planTitle;
      if (summaryPrice) summaryPrice.textContent = state.priceText;
      if (stickyTitle) stickyTitle.textContent = state.planTitle;
      if (stickyPrice) stickyPrice.textContent = state.priceText;
    }

    planCards.forEach(function (card) {
      card.addEventListener('click', function () {
        selectPlanCard(card);
      });
    });

    // Select recommended or first plan initially
    var initialCard = root.querySelector('.apphub-s-plan-card.is-selected') || planCards[0];
    if (initialCard) selectPlanCard(initialCard);

    // Quick-select plan buttons inside Comparison Table
    root.querySelectorAll('.apphub-s-matrix-pick').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var targetVid = btn.getAttribute('data-vid');
        var targetCard = root.querySelector('.apphub-s-plan-card[data-vid="' + targetVid + '"]');
        if (targetCard) {
          selectPlanCard(targetCard);
          var buyBox = root.querySelector('.apphub-s-commerce');
          if (buyBox && buyBox.scrollIntoView) {
            buyBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }
        }
      });
    });

    // 2. Distribution Channel Switcher (DIRECT_WEBSITE vs CAFE_BAZAAR)
    var chBtns = root.querySelectorAll('.apphub-s-ch-btn');
    var chPanels = root.querySelectorAll('.apphub-s-ch-panel');
    chBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var ch = btn.getAttribute('data-channel');
        state.channel = ch;
        chBtns.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
        chPanels.forEach(function (p) {
          p.classList.toggle('is-active', p.getAttribute('data-channel-panel') === ch);
        });
      });
    });

    // 3. Direct Add-to-Cart AJAX (`emslm_apphub_add_to_cart`)
    function triggerPurchase(btn) {
      if (!state.variationId || state.variationId === '0') {
        alert('لطفاً یکی از پلن‌های لایسنس را انتخاب کنید.');
        return;
      }
      var orig = btn.textContent;
      btn.disabled = true;
      btn.textContent = 'در حال افزودن به سبد خرید...';

      var fd = new FormData();
      fd.append('action', 'emslm_apphub_add_to_cart');
      fd.append('nonce', cfg.nonce || '');
      fd.append('product_id', productId);
      fd.append('variation_id', state.variationId);
      fd.append('quantity', '1');

      fetch(cfg.ajaxUrl || '/wp-admin/admin-ajax.php', {
        method: 'POST',
        body: fd
      })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res && res.success && res.data && res.data.cart_url) {
            window.location.href = res.data.cart_url;
          } else {
            alert((res && res.data && res.data.message) || 'خطا در افزودن محصول به سبد خرید');
            btn.disabled = false;
            btn.textContent = orig;
          }
        })
        .catch(function () {
          btn.disabled = false;
          btn.textContent = orig;
        });
    }

    root.querySelectorAll('.apphub-s-buy-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        triggerPurchase(btn);
      });
    });

    // 4. Interactive Architecture Layers Explorer
    var layerTabs = root.querySelectorAll('.apphub-s-layer-tab');
    var layerStages = root.querySelectorAll('.apphub-s-layer-stage');
    layerTabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        var idx = tab.getAttribute('data-layer');
        layerTabs.forEach(function (t) { t.classList.toggle('is-active', t === tab); });
        layerStages.forEach(function (s) {
          s.classList.toggle('is-active', s.getAttribute('data-layer-stage') === idx);
        });
      });
    });

    // 5. Screenshot Carousel & Lightbox
    var slides = root.querySelectorAll('.apphub-s-slide');
    var dots = root.querySelectorAll('.apphub-s-slide-dot');
    function showSlide(i) {
      if (!slides.length) return;
      var safe = (i + slides.length) % slides.length;
      slides.forEach(function (s, idx) { s.classList.toggle('is-active', idx === safe); });
      dots.forEach(function (d, idx) { d.classList.toggle('is-active', idx === safe); });
      root.setAttribute('data-cur-slide', String(safe));
    }
    dots.forEach(function (d, idx) {
      d.addEventListener('click', function () { showSlide(idx); });
    });
    var prevBtn = root.querySelector('.apphub-s-slide-prev');
    var nextBtn = root.querySelector('.apphub-s-slide-next');
    if (prevBtn) prevBtn.addEventListener('click', function () { showSlide((parseInt(root.getAttribute('data-cur-slide') || '0', 10)) - 1); });
    if (nextBtn) nextBtn.addEventListener('click', function () { showSlide((parseInt(root.getAttribute('data-cur-slide') || '0', 10)) + 1); });

    var lightbox = document.getElementById('apphub-s-lightbox');
    var lbImg = document.getElementById('apphub-s-lb-img');
    var lbCaption = document.getElementById('apphub-s-lb-caption');
    root.querySelectorAll('.apphub-s-open-lb').forEach(function (el) {
      el.addEventListener('click', function () {
        if (!lightbox || !lbImg) return;
        var src = el.getAttribute('data-img') || '';
        if (!src) return;
        lbImg.src = src;
        if (lbCaption) lbCaption.textContent = el.getAttribute('data-caption') || '';
        lightbox.classList.add('is-open');
      });
    });
    if (lightbox && !lightbox.dataset.bound) {
      lightbox.dataset.bound = '1';
      lightbox.addEventListener('click', function (e) {
        if (e.target === lightbox || e.target.classList.contains('apphub-s-lb-close')) {
          lightbox.classList.remove('is-open');
        }
      });
    }

    // 6. Searchable FAQ Accordion
    var faqSearch = root.querySelector('#apphub-faq-search');
    var faqItems = root.querySelectorAll('.apphub-s-faq-item');
    faqItems.forEach(function (item) {
      var qBtn = item.querySelector('.apphub-s-faq-q');
      if (qBtn) {
        qBtn.addEventListener('click', function () {
          var open = item.classList.toggle('is-open');
          qBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
      }
    });
    if (faqSearch) {
      faqSearch.addEventListener('input', function () {
        var q = faqSearch.value.trim().toLowerCase();
        faqItems.forEach(function (item) {
          var txt = (item.textContent || '').toLowerCase();
          item.style.display = (!q || txt.indexOf(q) !== -1) ? '' : 'none';
        });
      });
    }

    // 7. Sticky Purchase Bar on scroll past Hero
    var stickyBar = root.querySelector('#apphub-s-sticky-bar');
    var hero = root.querySelector('.apphub-s-hero');
    if (stickyBar && hero && window.IntersectionObserver) {
      var obs = new IntersectionObserver(function (entries) {
        stickyBar.classList.toggle('is-visible', !entries[0].isIntersecting);
      }, { threshold: 0.08 });
      obs.observe(hero);
    }
  });
})();

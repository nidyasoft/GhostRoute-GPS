(function () {
  'use strict';

  function showToast(msg) {
    var t = document.getElementById('emslm-toast');
    if (!t) {
      t = document.createElement('div');
      t.id = 'emslm-toast';
      t.className = 'emslm-toast';
      document.body.appendChild(t);
    }
    t.textContent = msg;
    t.classList.add('is-show');
    clearTimeout(window._emslmToastTimer);
    window._emslmToastTimer = setTimeout(function () {
      t.classList.remove('is-show');
    }, 2400);
  }

  document.addEventListener('click', function (e) {
    var copyBtn = e.target.closest('[data-emslm-copy]');
    if (copyBtn) {
      e.preventDefault();
      var text = copyBtn.getAttribute('data-emslm-copy') || '';
      if (!text && copyBtn.getAttribute('data-emslm-copy-target')) {
        var el = document.getElementById(copyBtn.getAttribute('data-emslm-copy-target'));
        if (el) text = el.value || el.innerText || '';
      }
      if (navigator.clipboard && text) {
        navigator.clipboard.writeText(text).then(function () {
          showToast('در کلیپ‌بورد کپی شد!');
        });
      }
    }

    var confirmBtn = e.target.closest('[data-emslm-confirm]');
    if (confirmBtn) {
      var msg = confirmBtn.getAttribute('data-emslm-confirm');
      if (msg && !window.confirm(msg)) {
        e.preventDefault();
      }
    }
  });

  // Auto-populate max_users and default module checkboxes when switching Tier dropdown
  document.addEventListener('change', function (e) {
    var sel = e.target.closest('[data-emslm-tier-select]');
    if (!sel || !window.EMSLM_TIERS) return;
    var tier = window.EMSLM_TIERS[sel.value];
    if (!tier) return;
    var form = sel.closest('form');
    if (!form) return;
    var usersInput = form.querySelector('input[name="max_users"]');
    if (usersInput && tier.maxUsers) {
      usersInput.value = tier.maxUsers;
    }
    var defaults = tier.defaultEntitlements || [];
    form.querySelectorAll('input[name="modules[]"]').forEach(function (cb) {
      cb.checked = defaults.indexOf(cb.value) !== -1;
    });
  });

  // Auto-check office_basic whenever office_full is checked
  document.addEventListener('change', function (e) {
    var cb = e.target;
    if (cb && cb.name === 'modules[]' && cb.value === 'office_full' && cb.checked) {
      var form = cb.closest('form');
      if (form) {
        var basicCb = form.querySelector('input[name="modules[]"][value="office_basic"]');
        if (basicCb) basicCb.checked = true;
      }
    }
  });

  // Toggle AES-256-GCM password box on Backup form
  document.addEventListener('change', function (e) {
    var cb = e.target.closest('#emslm-backup-encrypt-toggle');
    if (!cb) return;
    var wrap = document.getElementById('emslm-backup-pass-wrap');
    if (wrap) wrap.style.display = cb.checked ? 'block' : 'none';
  });
})();

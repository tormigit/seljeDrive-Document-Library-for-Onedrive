(function () {
  function onReady(fn) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', fn);
    } else {
      fn();
    }
  }

  function copyText(text) {
    if (navigator && navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
      return navigator.clipboard.writeText(text);
    }

    return new Promise(function (resolve, reject) {
      try {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', 'readonly');
        ta.style.position = 'fixed';
        ta.style.top = '-1000px';
        ta.style.left = '-1000px';
        document.body.appendChild(ta);
        ta.select();
        ta.setSelectionRange(0, ta.value.length);
        var ok = document.execCommand('copy');
        document.body.removeChild(ta);
        ok ? resolve() : reject(new Error('copy_failed'));
      } catch (e) {
        reject(e);
      }
    });
  }

  function flashCopied(el) {
    if (!el) return;

    var copiedText = (window.sodlAdmin && window.sodlAdmin.copied) ? window.sodlAdmin.copied : 'Copied';
    var originalTitle = el.getAttribute('title');
    el.setAttribute('title', copiedText);

    if (el.tagName === 'BUTTON' && el.classList.contains('button-link')) {
      var codeEl = el.querySelector('code');
      var originalText = codeEl ? codeEl.textContent : el.textContent;
      if (codeEl) {
        codeEl.textContent = copiedText;
      } else {
        el.textContent = copiedText;
      }
      window.setTimeout(function () {
        if (codeEl) {
          codeEl.textContent = originalText;
        } else {
          el.textContent = originalText;
        }
        if (originalTitle !== null) {
          el.setAttribute('title', originalTitle);
        } else {
          el.removeAttribute('title');
        }
      }, 1200);
      return;
    }

    if (el.tagName === 'BUTTON' && el.classList.contains('button') && !el.classList.contains('button-link')) {
      var originalText = el.textContent;
      el.textContent = copiedText;
      window.setTimeout(function () {
        el.textContent = originalText;
        if (originalTitle !== null) {
          el.setAttribute('title', originalTitle);
        } else {
          el.removeAttribute('title');
        }
      }, 1200);
      return;
    }

    window.setTimeout(function () {
      if (originalTitle !== null) {
        el.setAttribute('title', originalTitle);
      } else {
        el.removeAttribute('title');
      }
    }, 1200);
  }

  function updateRolesVisibility() {
    var sel = document.getElementById('sodl_access_mode');
    var row = document.querySelector('.sodl-roles-row');
    if (!sel || !row) return;
    row.style.display = sel.value === 'roles' ? '' : 'none';
  }

  onReady(function () {
    var sel = document.getElementById('sodl_access_mode');
    if (sel) {
      sel.addEventListener('change', updateRolesVisibility);
      updateRolesVisibility();
    }

    document.addEventListener('click', function (e) {
      var el = e.target && e.target.closest ? e.target.closest('.sodl-copy-shortcode') : null;
      if (!el) return;

      e.preventDefault();

      var shortcode = el.getAttribute('data-shortcode') || '';
      if (!shortcode) return;

      copyText(shortcode)
        .then(function () {
          flashCopied(el);
        })
        .catch(function () {
        });
    });

    // Documentation overlay
    var overlay = document.getElementById('sodl-readme-overlay');
    var openBtn = document.getElementById('sodl-docs-open');
    var closeBtn = document.getElementById('sodl-readme-close');
    var backdrop = document.getElementById('sodl-readme-backdrop');

    if (overlay && openBtn) {
      function openOverlay() {
        overlay.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        if (closeBtn) { closeBtn.focus(); }
      }

      function closeOverlay() {
        overlay.classList.remove('is-open');
        document.body.style.overflow = '';
        openBtn.focus();
      }

      openBtn.addEventListener('click', function (e) {
        e.preventDefault();
        openOverlay();
      });

      if (closeBtn) {
        closeBtn.addEventListener('click', closeOverlay);
      }

      if (backdrop) {
        backdrop.addEventListener('click', closeOverlay);
      }

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && overlay.classList.contains('is-open')) {
          closeOverlay();
        }
      });
    }
  });
})();

/**
 * Dakhl Theme - Live Sales Floating Popups & Morphing Dock Engine
 * Dynamic Island / Apple Morphing Dock with cascading waterfall animations.
 * 100% Persian, enhanced typography, hover pause, seamless mobile & desktop support.
 */

(function () {
  'use strict';

  var faDigits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

  function toPersianDigits(str) {
    if (!str) return '';
    return String(str).replace(/[0-9]/g, function (d) {
      return faDigits[+d];
    });
  }

  var relativeTimes = [
    'همین الان',
    '۱ دقیقه پیش',
    '۲ دقیقه پیش',
    '۳ دقیقه پیش',
    '۵ دقیقه پیش',
    '۷ دقیقه پیش',
    '۹ دقیقه پیش',
    '۱۲ دقیقه پیش'
  ];

  function getRandomTime() {
    var idx = Math.floor(Math.random() * relativeTimes.length);
    return relativeTimes[idx];
  }

  function initLiveSales() {
    // Check if user dismissed it recently (3-minute cooldown, clear old permanent flag)
    try {
      if (sessionStorage.getItem('dakhl_live_sales_dismissed') === '1') {
        sessionStorage.removeItem('dakhl_live_sales_dismissed');
      }
      var dismissedAt = parseInt(sessionStorage.getItem('dakhl_live_sales_dismissed_at') || '0', 10);
      if (dismissedAt && (Date.now() - dismissedAt < 180000)) {
        return;
      }
    } catch (e) {}

    var dataEl = document.getElementById('dakhl-live-sales-data');
    if (!dataEl) return;

    var config = {};
    try {
      config = JSON.parse(dataEl.textContent || '{}');
    } catch (e) {
      config = {};
    }

    var items = config.items || [];
    if (!items || items.length === 0) return;

    var intervalSec = parseFloat(config.interval) || 12;
    var durationSec = parseFloat(config.duration) || 5;
    var intervalMs = Math.max(5000, Math.round(intervalSec * 1000));
    var durationMs = Math.max(3500, Math.round(durationSec * 1000));

    // Elements
    var mobileDock = document.getElementById('dakhl-bottom-navbar') || document.querySelector('.dakhl-bottom-navbar');
    var dockNavLayer = mobileDock ? mobileDock.querySelector('.dakhl-dock-nav-layer') : null;
    var dockSaleLayer = mobileDock ? mobileDock.querySelector('.dakhl-dock-live-sales-layer') : null;
    var desktopToast = document.getElementById('dakhl-live-sales-toast');

    var currentIndex = 0;
    var isHovered = false;
    var isMorphed = false;
    var cycleTimer = null;
    var hideTimeout = null;

    function isMobileMode() {
      var isMobileWidth = window.innerWidth <= 768 || window.matchMedia('(max-width: 768px)').matches;
      return isMobileWidth && mobileDock && dockNavLayer && dockSaleLayer;
    }

    // Populate Mobile Dock Sale Layer
    function populateDockLayer(item) {
      if (!dockSaleLayer || !item) return;

      var thumbEl = dockSaleLayer.querySelector('.dakhl-dock-sale-thumb');
      var userEl = dockSaleLayer.querySelector('.dakhl-dock-sale-user');
      var timeEl = dockSaleLayer.querySelector('.dakhl-dock-sale-time');
      var titleEl = dockSaleLayer.querySelector('.dakhl-dock-sale-title');

      if (userEl) userEl.textContent = toPersianDigits(item.user || 'خریدار خوش‌سلیقه 😍');
      if (timeEl) timeEl.textContent = getRandomTime();
      if (titleEl) {
        titleEl.textContent = toPersianDigits(item.title || '');
        if (item.link) {
          titleEl.href = item.link;
        } else {
          titleEl.removeAttribute('href');
        }
      }

      if (thumbEl) {
        if (item.image) {
          var existingImg = thumbEl.querySelector('img');
          if (existingImg) {
            existingImg.src = item.image;
            existingImg.alt = item.title || '';
          } else {
            thumbEl.innerHTML = '<img src="' + encodeURI(item.image) + '" alt="' + (item.title ? item.title.replace(/"/g, '&quot;') : '') + '" loading="lazy" />';
          }
        } else {
          thumbEl.innerHTML = '<div class="dakhl-dock-sale-thumb-fallback">🛍️</div>';
        }
      }
    }

    // Populate Desktop Toast
    function populateDesktopToast(item) {
      if (!desktopToast || !item) return;

      var thumbEl = desktopToast.querySelector('.dakhl-live-sale-thumb');
      var nameEl = desktopToast.querySelector('.dakhl-live-sale-name');
      var timeEl = desktopToast.querySelector('.dakhl-live-sale-time');
      var titleEl = desktopToast.querySelector('.dakhl-live-sale-title');

      if (nameEl) nameEl.textContent = toPersianDigits(item.user || 'خریدار خوش‌سلیقه 😍');
      if (timeEl) timeEl.textContent = getRandomTime();
      if (titleEl) {
        titleEl.textContent = toPersianDigits(item.title || '');
        if (item.link) {
          titleEl.href = item.link;
        } else {
          titleEl.removeAttribute('href');
        }
      }

      if (thumbEl) {
        if (item.image) {
          var existingImgDesk = thumbEl.querySelector('img');
          if (existingImgDesk) {
            existingImgDesk.src = item.image;
            existingImgDesk.alt = item.title || '';
          } else {
            thumbEl.innerHTML = '<img src="' + encodeURI(item.image) + '" alt="' + (item.title ? item.title.replace(/"/g, '&quot;') : '') + '" loading="lazy" />';
          }
        } else {
          thumbEl.innerHTML = '<div class="dakhl-live-sale-thumb-fallback">🛍️</div>';
        }
      }
    }

    var chatWrap = document.getElementById('dakhl-live-chat-wrapper');

    // --- MOBILE DOCK MORPHING FLOW ---
    function showMobileDockMorph(item) {
      populateDockLayer(item);

      // Step 1: Nav layer exits smoothly
      dockNavLayer.classList.remove('is-waterfall-in');
      dockNavLayer.classList.add('is-exiting');

      setTimeout(function () {
        dockNavLayer.style.display = 'none';

        // Step 2: Dock expands upwards into dynamic island
        var bnavTheme = mobileDock.getAttribute('data-bnav-theme');
        if (bnavTheme && bnavTheme !== 'default' && bnavTheme !== 'custom') {
          mobileDock.classList.remove('theme-' + bnavTheme);
        }
        if (config.theme) {
          mobileDock.classList.remove('theme-sunset', 'theme-glass', 'theme-rose', 'theme-emerald', 'theme-lavender', 'theme-dark', 'theme-custom');
          mobileDock.classList.add('theme-' + config.theme);
          if (config.theme === 'custom') {
            if (config.bg_custom) mobileDock.style.setProperty('background', config.bg_custom, 'important');
            if (config.border_custom) mobileDock.style.setProperty('border-color', config.border_custom, 'important');
          }
        }
        mobileDock.classList.add('is-morphed');
        document.body.classList.add('dakhl-dock-is-morphed');
        if (!chatWrap) chatWrap = document.getElementById('dakhl-live-chat-wrapper');
        if (chatWrap) chatWrap.classList.add('dakhl-dock-is-morphed');
        var standaloneSupport = document.querySelector('.dakhl-bnav-standalone-support');
        if (standaloneSupport) standaloneSupport.classList.add('dakhl-dock-is-morphed');

        // Step 3: Live sales layer cascades in with waterfall animation
        dockSaleLayer.style.display = 'flex';
        dockSaleLayer.classList.remove('is-leaving');
        dockSaleLayer.classList.add('is-waterfall-in');
        isMorphed = true;

        // Schedule hide
        clearTimeout(hideTimeout);
        hideTimeout = setTimeout(function () {
          checkAndHideDock();
        }, durationMs);
      }, 180);
    }

    function checkAndHideDock() {
      if (isHovered) {
        clearTimeout(hideTimeout);
        hideTimeout = setTimeout(checkAndHideDock, 1000);
        return;
      }
      hideMobileDockMorph();
    }

    function hideMobileDockMorph() {
      if (!isMorphed) return;
      isMorphed = false;

      // Step 1: Live sale elements waterfall exit
      dockSaleLayer.classList.remove('is-waterfall-in');
      dockSaleLayer.classList.add('is-leaving');

      setTimeout(function () {
        dockSaleLayer.style.display = 'none';
        dockSaleLayer.classList.remove('is-leaving');

        // Step 2: Dock container smoothly contracts back down
        mobileDock.classList.remove('is-morphed');
        document.body.classList.remove('dakhl-dock-is-morphed');
        if (!chatWrap) chatWrap = document.getElementById('dakhl-live-chat-wrapper');
        if (chatWrap) chatWrap.classList.remove('dakhl-dock-is-morphed');
        var standaloneSupport = document.querySelector('.dakhl-bnav-standalone-support');
        if (standaloneSupport) standaloneSupport.classList.remove('dakhl-dock-is-morphed');
        if (config.theme) {
          mobileDock.classList.remove('theme-' + config.theme);
        }
        if (config.theme === 'custom') {
          mobileDock.style.removeProperty('background');
          mobileDock.style.removeProperty('border-color');
        }
        // Restore bottom nav theme if set
        var bnavTheme = mobileDock.getAttribute('data-bnav-theme');
        if (bnavTheme && bnavTheme !== 'default' && bnavTheme !== 'custom') {
          mobileDock.classList.add('theme-' + bnavTheme);
        }

        // Step 3: Nav layer reappears and its icons waterfall in
        dockNavLayer.style.display = 'flex';
        dockNavLayer.classList.remove('is-exiting');
        dockNavLayer.classList.add('is-waterfall-in');

        setTimeout(function () {
          dockNavLayer.classList.remove('is-waterfall-in');
          // Schedule next cycle
          scheduleNext(intervalMs);
        }, 350);
      }, 220);
    }

    // --- DESKTOP TOAST FLOW ---
    function showDesktopToast(item) {
      if (!desktopToast) return;
      populateDesktopToast(item);

      if (config.theme) {
        desktopToast.classList.remove('theme-sunset', 'theme-glass', 'theme-rose', 'theme-emerald', 'theme-lavender', 'theme-dark', 'theme-custom');
        desktopToast.classList.add('theme-' + config.theme);
        if (config.theme === 'custom') {
          if (config.bg_custom) desktopToast.style.setProperty('background', config.bg_custom, 'important');
          if (config.border_custom) desktopToast.style.setProperty('border-color', config.border_custom, 'important');
        }
      }

      desktopToast.classList.remove('is-leaving');
      desktopToast.classList.add('is-visible');

      clearTimeout(hideTimeout);
      hideTimeout = setTimeout(function () {
        checkAndHideDesktop();
      }, durationMs);
    }

    function checkAndHideDesktop() {
      if (isHovered) {
        clearTimeout(hideTimeout);
        hideTimeout = setTimeout(checkAndHideDesktop, 1000);
        return;
      }
      hideDesktopToast();
    }

    function hideDesktopToast() {
      if (!desktopToast) return;
      desktopToast.classList.remove('is-visible');
      desktopToast.classList.add('is-leaving');

      setTimeout(function () {
        desktopToast.classList.remove('is-leaving');
        scheduleNext(intervalMs);
      }, 600);
    }

    // --- PASSIVE SCROLL DETECTION (PAUSE ON USER SCROLL) ---
    var isUserScrolling = false;
    var scrollEndTimer = null;

    window.addEventListener('scroll', function () {
      isUserScrolling = true;
      clearTimeout(scrollEndTimer);
      scrollEndTimer = setTimeout(function () {
        isUserScrolling = false;
      }, 450);
    }, { passive: true });

    // --- MAIN CYCLE DISPATCHER ---
    function triggerCycle() {
      if (document.hidden) {
        scheduleNext(3000);
        return;
      }

      // If user is actively scrolling or swiping a carousel, do not interrupt
      if (isUserScrolling) {
        scheduleNext(1800);
        return;
      }

      var item = items[currentIndex];
      currentIndex = (currentIndex + 1) % items.length;

      if (isMobileMode()) {
        if (desktopToast) {
          desktopToast.style.display = 'none';
          desktopToast.classList.remove('is-visible');
        }
        showMobileDockMorph(item);
      } else {
        if (desktopToast) {
          desktopToast.style.display = '';
        }
        showDesktopToast(item);
      }
    }

    function scheduleNext(delay) {
      clearTimeout(cycleTimer);
      cycleTimer = setTimeout(triggerCycle, delay);
    }

    // --- EVENT LISTENERS ---
    // Mobile dock interactions
    if (mobileDock) {
      mobileDock.addEventListener('mouseenter', function () {
        isHovered = true;
      });
      mobileDock.addEventListener('mouseleave', function () {
        isHovered = false;
      });

      // Tapping on the morphed dock navigates to product
      mobileDock.addEventListener('click', function (e) {
        if (!mobileDock.classList.contains('is-morphed')) return;
        var closeTarget = e.target.closest('.dakhl-dock-sale-close');
        if (closeTarget) {
          e.preventDefault();
          e.stopPropagation();
          hideMobileDockMorph();
          try {
            sessionStorage.setItem('dakhl_live_sales_dismissed_at', String(Date.now()));
          } catch (err) {}
          return;
        }

        var linkEl = dockSaleLayer.querySelector('.dakhl-dock-sale-title');
        if (linkEl && linkEl.href && !e.target.closest('a')) {
          window.location.href = linkEl.href;
        }
      });
    }

    // Desktop toast interactions
    if (desktopToast) {
      desktopToast.addEventListener('mouseenter', function () {
        isHovered = true;
      });
      desktopToast.addEventListener('mouseleave', function () {
        isHovered = false;
      });

      var deskClose = desktopToast.querySelector('.dakhl-live-sale-close');
      if (deskClose) {
        deskClose.addEventListener('click', function (e) {
          e.preventDefault();
          e.stopPropagation();
          hideDesktopToast();
          try {
            sessionStorage.setItem('dakhl_live_sales_dismissed_at', String(Date.now()));
          } catch (err) {}
        });
      }
    }

    // Visibility change handling
    document.addEventListener('visibilitychange', function () {
      if (document.hidden) {
        clearTimeout(cycleTimer);
        clearTimeout(hideTimeout);
      } else {
        if (!isMorphed && (!desktopToast || !desktopToast.classList.contains('is-visible'))) {
          scheduleNext(2500);
        }
      }
    });

    // Initial entrance delay of 2.2s so page content loads comfortably
    scheduleNext(2200);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLiveSales);
  } else {
    initLiveSales();
  }
})();

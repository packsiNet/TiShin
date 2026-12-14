/**
 * Dakhl Theme - Size Guide (راهنمای جامع سایز بندی)
 * Modern Interactive Scroll-Collapsing Widget & Centimeter Calculator
 */

(function ($) {
  'use strict';

  // Helper: Convert Persian/Arabic digits and localized separators to English decimal number
  function toEnglishDigits(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/[۰-۹]/g, function (d) { return d.charCodeAt(0) - 1776; })
      .replace(/[٠-٩]/g, function (d) { return d.charCodeAt(0) - 1632; })
      .replace(/[،,٫/]/g, '.');
  }

  // Helper: Convert English digits to Persian digits
  function toPersianDigits(num) {
    if (num === null || num === undefined) return '';
    var s = String(num);
    var persianDigits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    return s.replace(/[0-9]/g, function (w) {
      return persianDigits[+w];
    });
  }

  $(document).ready(function () {
    var $floatingBtn  = $('#dakhl-size-guide-floating-btn');
    var $modalOverlay = $('#dakhl-size-guide-modal');
    var $closeBtn     = $modalOverlay.find('.dakhl-sg-modal-close-btn');

    /* ====================================================
       1. SCROLL-COLLAPSE & AUTO-COLLAPSE ANIMATION (انیمیشن باز و بسته شدن بج شناور)
    ==================================================== */
    var isTicking = false;
    var isCollapsed = false;
    var autoCollapseTimer = null;

    if ($('.dakhl-mobile-sticky-cart').length) {
      $('body').addClass('has-mobile-sticky-cart');
    }

    if ($('.dakhl-bottom-navbar, #dakhl-bottom-navbar').length) {
      $('body').addClass('has-bottom-dock');
    }

    function updateFloatingBtnState() {
      if (!$floatingBtn.length) return;
      if ($modalOverlay.hasClass('is-active')) return;

      var currentScrollY = window.pageYOffset || document.documentElement.scrollTop || 0;

      // When scrolled down > 60px: smoothly collapse into compact icon badge
      if (currentScrollY > 60) {
        if (!isCollapsed) {
          isCollapsed = true;
          $floatingBtn.addClass('is-collapsed');
        }
      } else if (currentScrollY < 30) {
        // When scrolled back to top < 30px: expand back to full pill
        if (isCollapsed) {
          isCollapsed = false;
          $floatingBtn.removeClass('is-collapsed');
        }
      }
    }

    // High performance rAF scroll listener
    window.addEventListener('scroll', function () {
      if (autoCollapseTimer) {
        clearTimeout(autoCollapseTimer);
        autoCollapseTimer = null;
      }
      if (!isTicking) {
        window.requestAnimationFrame(function () {
          updateFloatingBtnState();
          isTicking = false;
        });
        isTicking = true;
      }
    }, { passive: true });

    // Initial check on load
    updateFloatingBtnState();

    // Auto-collapse after 3.5 seconds if user stays at top so it doesn't stay wide indefinitely
    autoCollapseTimer = setTimeout(function () {
      var currentScrollY = window.pageYOffset || document.documentElement.scrollTop || 0;
      if (currentScrollY <= 60 && !$floatingBtn.is(':hover') && !isCollapsed) {
        isCollapsed = true;
        $floatingBtn.addClass('is-collapsed');
      }
    }, 3500);

    /* ====================================================
       2. GALLERY MODAL & LIGHTBOX SYNC (مخفی‌سازی بج هنگام باز شدن عکس محصول)
    ==================================================== */
    var galleryEl = document.getElementById('dakhlGalleryModal');
    if (galleryEl && window.MutationObserver) {
      var galleryObserver = new MutationObserver(function () {
        if (galleryEl.classList.contains('active')) {
          $floatingBtn.addClass('is-hidden-by-modal');
        } else {
          $floatingBtn.removeClass('is-hidden-by-modal');
        }
      });
      galleryObserver.observe(galleryEl, { attributes: true, attributeFilter: ['class'] });
    }

    /* ====================================================
       3. MODAL OPEN & CLOSE LOGIC
    ==================================================== */
    var isModalClosing = false;

    function openModal() {
      if (!$modalOverlay.length || isModalClosing) return;
      $modalOverlay.addClass('is-active');
      $('body').css('overflow', 'hidden').addClass('dakhl-sg-modal-open');
      $('.dakhl-mobile-sticky-cart').css('display', 'none');
      if ($floatingBtn.length) {
        $floatingBtn.hide();
      }
      if ($slider.length) {
        updateSlider($slider.val() || 26.5);
      }
    }

    function closeModal() {
      if (!$modalOverlay.length || isModalClosing) return;
      isModalClosing = true;

      $modalOverlay.removeClass('is-active');

      setTimeout(function () {
        $('body').css('overflow', '').removeClass('dakhl-sg-modal-open');
        $('.dakhl-mobile-sticky-cart').css('display', '');
        if ($floatingBtn.length && !$('body').hasClass('dakhl-modal-open') && !$('#dakhlGalleryModal').hasClass('active')) {
          $floatingBtn.css('display', '').fadeIn(200);
          updateFloatingBtnState();
        }
        isModalClosing = false;
      }, 350);
    }

    // Trigger button clicks
    $(document).on('click', '#dakhl-size-guide-floating-btn, .dakhl-single-product-size-guide-btn, [data-open-size-guide]', function (e) {
      e.preventDefault();
      openModal();
    });

    // Close button click
    $closeBtn.on('click', function (e) {
      e.preventDefault();
      closeModal();
    });

    // Backdrop click
    $modalOverlay.on('click', function (e) {
      if ($(e.target).is($modalOverlay)) {
        closeModal();
      }
    });

    // Keyboard ESC key
    $(document).on('keydown', function (e) {
      if (e.key === 'Escape' || e.keyCode === 27) {
        if ($modalOverlay.hasClass('is-active')) {
          closeModal();
        }
      }
    });

    /* ====================================================
       3. TABS SWITCHER
    ==================================================== */
    $modalOverlay.on('click', '.dakhl-sg-tab-btn', function (e) {
      e.preventDefault();
      var $btn = $(this);
      var targetTabId = $btn.data('tab-target');

      $btn.siblings('.dakhl-sg-tab-btn').removeClass('is-active').attr('aria-selected', 'false');
      $btn.addClass('is-active').attr('aria-selected', 'true');

      $modalOverlay.find('.dakhl-sg-tab-pane').removeClass('is-active');
      $modalOverlay.find('#' + targetTabId).addClass('is-active');
    });

    /* ====================================================
       4. INTERACTIVE SHOE CENTIMETER CALCULATOR (غربیلک دقیق و روان)
    ==================================================== */
    var $slider      = $('#dakhl-sg-calc-slider');
    var $cmValText   = $('#dakhl-sg-calc-cm-val');
    var $minusBtn    = $('#dakhl-sg-calc-minus');
    var $plusBtn     = $('#dakhl-sg-calc-plus');
    var $sizeValText = $('#dakhl-sg-calc-size-val');
    var $detailText  = $('#dakhl-sg-calc-detail-val');
    var $shoesTable  = $('#dakhl-sg-shoes-table');

    // Standard Shoe Size Mapping Data Table
    var shoeSizeMap = [
      { cm: 22.5, size: '۳۶',   intl: '۴',    gender: 'زنانه' },
      { cm: 23.0, size: '۳۶.۵', intl: '۴.۵',  gender: 'زنانه' },
      { cm: 23.5, size: '۳۷',   intl: '۵',    gender: 'زنانه' },
      { cm: 24.0, size: '۳۸',   intl: '۵.۵',  gender: 'زنانه / مردانه' },
      { cm: 24.5, size: '۳۸.۵', intl: '۶',    gender: 'زنانه / مردانه' },
      { cm: 25.0, size: '۳۹',   intl: '۶.۵',  gender: 'زنانه / مردانه' },
      { cm: 25.5, size: '۴۰',   intl: '۷.۵',  gender: 'مردانه / زنانه' },
      { cm: 26.0, size: '۴۱',   intl: '۸',    gender: 'مردانه' },
      { cm: 26.5, size: '۴۲',   intl: '۸.۵',  gender: 'مردانه' },
      { cm: 27.0, size: '۴۲.۵', intl: '۹',    gender: 'مردانه' },
      { cm: 27.5, size: '۴۳',   intl: '۹.۵',  gender: 'مردانه' },
      { cm: 28.0, size: '۴۴',   intl: '۱۰',   gender: 'مردانه' },
      { cm: 28.5, size: '۴۴.۵', intl: '۱۰.۵', gender: 'مردانه' },
      { cm: 29.0, size: '۴۵',   intl: '۱۱',   gender: 'مردانه' },
      { cm: 29.5, size: '۴۵.۵', intl: '۱۱.۵', gender: 'مردانه' },
      { cm: 30.0, size: '۴۶',   intl: '۱۲',   gender: 'مردانه' }
    ];

    function updateSlider(rawVal) {
      if (!$slider.length) return;

      var enStr = toEnglishDigits(rawVal).trim();
      var numVal = parseFloat(enStr);

      if (isNaN(numVal)) {
        numVal = 26.5;
      }

      // Clamp to min and max of slider
      numVal = Math.max(22.5, Math.min(30.0, numVal));
      // Round to nearest 0.5 step
      numVal = Math.round(numVal * 2) / 2;

      // Update slider element value
      $slider.val(numVal);

      // Update progress fill percentage on range track
      var percent = ((numVal - 22.5) / (30.0 - 22.5)) * 100;
      percent = Math.max(0, Math.min(100, percent));
      $slider[0].style.setProperty('--sg-slider-fill', percent + '%');

      // Update Digital Display Pill
      if ($cmValText.length) {
        $cmValText.text(toPersianDigits(numVal.toFixed(1)));
      }

      // Sync active tick on ruler scale
      var targetCmStr = numVal.toFixed(1);
      $('.dakhl-sg-scale-tick').removeClass('is-selected');
      $('.dakhl-sg-scale-tick[data-val="' + targetCmStr + '"]').addClass('is-selected');

      // Find closest standard size in shoe map
      var closest = shoeSizeMap[0];
      var minDiff = Math.abs(numVal - closest.cm);

      for (var i = 1; i < shoeSizeMap.length; i++) {
        var diff = Math.abs(numVal - shoeSizeMap[i].cm);
        if (diff < minDiff) {
          minDiff = diff;
          closest = shoeSizeMap[i];
        }
      }

      // Update Result Elements
      if ($sizeValText.length) {
        $sizeValText.text('سایز ' + closest.size + ' (ایران)');
      }
      if ($detailText.length) {
        var cmFa   = toPersianDigits(closest.cm.toFixed(1));
        var intlFa = toPersianDigits(closest.intl);
        var gender = closest.gender || 'مردانه';
        $detailText.text('طول پا: ' + cmFa + ' سانتی‌متر | سایز بین‌المللی: ' + intlFa + ' | رده: ' + gender);
      }

      // Highlight Corresponding Row in Shoes Table
      if ($shoesTable.length) {
        $shoesTable.find('tbody tr').removeClass('is-highlighted');
        var $matchingRow = $shoesTable.find('tbody tr[data-cm="' + closest.cm.toFixed(1) + '"]');
        if (!$matchingRow.length) {
          $shoesTable.find('tbody tr').each(function () {
            var rowCm = parseFloat(toEnglishDigits($(this).data('cm')));
            if (Math.abs(rowCm - closest.cm) <= 0.25) {
              $matchingRow = $(this);
              return false;
            }
          });
        }
        if ($matchingRow.length) {
          $matchingRow.addClass('is-highlighted');
        }
      }
    }

    if ($slider.length) {
      // Range input drag and change events
      $slider.on('input change', function () {
        updateSlider($(this).val());
      });

      // Minus Button (Step down 0.5 cm)
      if ($minusBtn.length) {
        $minusBtn.on('click', function (e) {
          e.preventDefault();
          var cur = parseFloat(toEnglishDigits($slider.val())) || 26.5;
          updateSlider(Math.max(22.5, (Math.round(cur * 2) - 1) / 2));
        });
      }

      // Plus Button (Step up 0.5 cm)
      if ($plusBtn.length) {
        $plusBtn.on('click', function (e) {
          e.preventDefault();
          var cur = parseFloat(toEnglishDigits($slider.val())) || 26.5;
          updateSlider(Math.min(30.0, (Math.round(cur * 2) + 1) / 2));
        });
      }

      // Click on ruler scale ticks to jump directly to that size
      $(document).on('click', '.dakhl-sg-scale-tick', function (e) {
        e.preventDefault();
        var val = $(this).data('val');
        if (val !== undefined) {
          updateSlider(val);
        }
      });

      // Initialize with default 26.5 cm
      updateSlider($slider.val() || 26.5);
    }
  });
})(jQuery);

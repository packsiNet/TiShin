/**
 * Dakhl Theme - Social Proof & Persuasive Nudge Ticker Engine
 * Smooth whole-box slide cycle: slides down out of view, waits a few seconds,
 * updates text, then slides smoothly back up from the bottom.
 * 100% Persian digits, zero layout shift.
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

  function getRandomInt(min, max) {
    return Math.floor(Math.random() * (max - min + 1)) + min;
  }

  function randomizeNumbers(text) {
    if (!text) return text;
    // If text contains "در حال مشاهده" -> randomize viewers 4-11
    if (text.indexOf('در حال مشاهده') !== -1) {
      return text.replace(/[0-9۰-۹]+/g, toPersianDigits(getRandomInt(4, 11)));
    }
    // If text contains "سبد خرید" -> randomize 3-7
    if (text.indexOf('سبد خرید') !== -1) {
      return text.replace(/[0-9۰-۹]+/g, toPersianDigits(getRandomInt(3, 7)));
    }
    // If text contains "خرید موفق" -> randomize 3-8
    if (text.indexOf('خرید موفق') !== -1) {
      var orders = toPersianDigits(getRandomInt(3, 8));
      var hours = toPersianDigits(getRandomInt(2, 4));
      var count = 0;
      return text.replace(/[0-9۰-۹]+/g, function () {
        count++;
        return count === 1 ? orders : hours;
      });
    }
    // If text contains "در انبار باقی" -> randomize 2-4
    if (text.indexOf('در انبار باقی') !== -1) {
      return text.replace(/[0-9۰-۹]+/g, toPersianDigits(getRandomInt(2, 4)));
    }
    return toPersianDigits(text);
  }

  var activeTickers = [];

  function isProductOutOfStock() {
    if (document.body.classList.contains('dakhl-product-out-of-stock')) return true;
    var buyBox = document.querySelector('.dakhl-buy-box');
    if (buyBox && (buyBox.getAttribute('data-initial-in-stock') === '0' || buyBox.classList.contains('out-of-stock'))) return true;
    var prodLayout = document.querySelector('.dakhl-product-layout');
    if (prodLayout && prodLayout.classList.contains('outofstock')) return true;
    return false;
  }

  function initSingleTicker(wrapper) {
    if (!wrapper || wrapper.dataset.nudgeInitialized === 'true') return;

    var slot = wrapper.closest('.dakhl-nudge-ticker-slot');
    if (isProductOutOfStock()) {
      if (slot) slot.style.display = 'none';
      wrapper.style.display = 'none';
      return;
    }
    wrapper.dataset.nudgeInitialized = 'true';
    var isMobileSticky = slot && slot.classList.contains('dakhl-mobile-sticky-nudge-slot');
    var mobileCart = isMobileSticky ? slot.closest('.dakhl-mobile-sticky-cart') : null;
    var sizeGuideBtn = document.getElementById('dakhl-size-guide-floating-btn');

    var textEl = wrapper.querySelector('.dakhl-nudge-text');
    var rawDataEl = wrapper.querySelector('.dakhl-nudge-data');
    if (!textEl || !rawDataEl) return;

    var messages = [];
    try {
      messages = JSON.parse(rawDataEl.textContent || '[]');
    } catch (e) {
      messages = [];
    }

    if (!messages || messages.length === 0) {
      if (slot) slot.style.display = 'none';
      wrapper.style.display = 'none';
      return;
    }

    var durationSec = parseFloat(wrapper.getAttribute('data-duration')) || 4;
    var durationMs = Math.max(3000, Math.round(durationSec * 1000));
    var pauseOnHover = wrapper.getAttribute('data-pause-hover') === '1';
    var dynamicNumbers = wrapper.getAttribute('data-dynamic-numbers') === '1';

    // Prepare processed messages
    var processedList = messages.map(function (msg) {
      return msg.trim();
    }).filter(function (m) {
      return m.length > 0;
    });

    if (processedList.length === 0) {
      if (slot) slot.style.display = 'none';
      wrapper.style.display = 'none';
      return;
    }

    var currentIndex = 0;
    var isPaused = false;
    var isTransitioning = false;
    var cycleTimer = null;
    var hiddenWaitMs = 2600; // Time the box stays completely hidden before sliding back up

    // Set initial text
    textEl.textContent = dynamicNumbers ? randomizeNumbers(processedList[0]) : toPersianDigits(processedList[0]);

    function getNextIndex() {
      var next = Math.floor(Math.random() * processedList.length);
      if (next === currentIndex && processedList.length > 1) {
        next = (currentIndex + 1) % processedList.length;
      }
      return next;
    }

    function showMobileTicker() {
      if (document.hidden) return;
      var currentMsg = processedList[currentIndex];
      textEl.textContent = dynamicNumbers ? randomizeNumbers(currentMsg) : toPersianDigits(currentMsg);

      if (slot) {
        slot.classList.remove('is-hidden');
        slot.classList.add('is-visible');
      }
      var mc = mobileCart || (slot ? slot.closest('.dakhl-mobile-sticky-cart') : null);
      if (mc) {
        mc.classList.add('dakhl-cart-expanded');
      }
      document.body.classList.add('dakhl-mobile-nudge-active');
      var sg = sizeGuideBtn || document.getElementById('dakhl-size-guide-floating-btn');
      if (sg) {
        sg.classList.add('dakhl-nudge-up');
      }
    }

    function hideMobileTicker() {
      if (slot) {
        slot.classList.remove('is-visible');
        slot.classList.add('is-hidden');
      }
      var mc = mobileCart || (slot ? slot.closest('.dakhl-mobile-sticky-cart') : null);
      if (mc) {
        mc.classList.remove('dakhl-cart-expanded');
      }
      document.body.classList.remove('dakhl-mobile-nudge-active');
      var sg = sizeGuideBtn || document.getElementById('dakhl-size-guide-floating-btn');
      if (sg) {
        sg.classList.remove('dakhl-nudge-up');
      }
    }

    function doCycle() {
      if (isPaused || isTransitioning || document.hidden) {
        scheduleNextCycle(durationMs);
        return;
      }

      isTransitioning = true;

      if (isMobileSticky) {
        // Mobile sticky cart morphing: collapse box, wait hiddenWaitMs, expand box with new message
        hideMobileTicker();

        setTimeout(function () {
          if (document.hidden) {
            isTransitioning = false;
            scheduleNextCycle(1000);
            return;
          }

          currentIndex = getNextIndex();
          showMobileTicker();

          setTimeout(function () {
            isTransitioning = false;
            scheduleNextCycle(durationMs);
          }, 600);
        }, hiddenWaitMs);

      } else {
        // Desktop buy box: slides down out of the buy box slot, updates, and slides back up
        wrapper.classList.add('is-hidden');

        setTimeout(function () {
          if (document.hidden) {
            isTransitioning = false;
            scheduleNextCycle(1000);
            return;
          }

          currentIndex = getNextIndex();
          var nextRaw = processedList[currentIndex];
          var finalText = dynamicNumbers ? randomizeNumbers(nextRaw) : toPersianDigits(nextRaw);
          textEl.textContent = finalText;

          requestAnimationFrame(function () {
            wrapper.classList.remove('is-hidden');

            setTimeout(function () {
              isTransitioning = false;
              scheduleNextCycle(durationMs);
            }, 700);
          });
        }, hiddenWaitMs);
      }
    }

    function scheduleNextCycle(delay) {
      clearTimeout(cycleTimer);
      cycleTimer = setTimeout(doCycle, delay);
    }

    if (pauseOnHover) {
      var hoverTarget = isMobileSticky ? mobileCart : wrapper;
      if (hoverTarget) {
        hoverTarget.addEventListener('mouseenter', function () {
          isPaused = true;
        });
        hoverTarget.addEventListener('mouseleave', function () {
          isPaused = false;
        });
      }
    }

    document.addEventListener('visibilitychange', function () {
      if (document.hidden) {
        clearTimeout(cycleTimer);
      } else {
        scheduleNextCycle(1500);
      }
    });

    var instance = {
      wrapper: wrapper,
      slot: slot,
      isMobileSticky: isMobileSticky,
      pause: function () {
        isPaused = true;
        clearTimeout(cycleTimer);
        if (isMobileSticky) {
          hideMobileTicker();
        } else {
          wrapper.classList.add('is-hidden');
        }
      },
      resume: function () {
        if (!isPaused) return; // Do not interrupt or re-roll numbers if ticker is already active
        isPaused = false;
        clearTimeout(cycleTimer);
        if (isMobileSticky) {
          if (slot) {
            slot.classList.remove('is-hidden');
            slot.classList.add('is-visible');
          }
          var mc = mobileCart || (slot ? slot.closest('.dakhl-mobile-sticky-cart') : null);
          if (mc) {
            mc.classList.add('dakhl-cart-expanded');
          }
          document.body.classList.add('dakhl-mobile-nudge-active');
        } else {
          wrapper.classList.remove('is-hidden');
        }
        scheduleNextCycle(durationMs);
      },
      hide: function () {
        isPaused = true;
        clearTimeout(cycleTimer);
        if (isMobileSticky) {
          hideMobileTicker();
        }
        if (slot) slot.style.display = 'none';
        wrapper.style.display = 'none';
      },
      show: function () {
        isPaused = false;
        clearTimeout(cycleTimer);
        if (slot) slot.style.display = '';
        wrapper.style.display = '';
        if (isMobileSticky) {
          showMobileTicker();
        } else {
          wrapper.classList.remove('is-hidden');
        }
        scheduleNextCycle(durationMs);
      }
    };
    activeTickers.push(instance);

    // Initial trigger
    if (isMobileSticky) {
      window.dakhlStickyNudge = {
        show: showMobileTicker,
        hide: hideMobileTicker
      };

      // Start in collapsed state, then morph open after initial short delay (1.2s)
      hideMobileTicker();
      setTimeout(function () {
        if (!isPaused && (!slot || slot.style.display !== 'none')) {
          showMobileTicker();
          scheduleNextCycle(durationMs);
        }
      }, 1200);
    } else {
      scheduleNextCycle(durationMs);
    }
  }

  window.dakhlNudgeTicker = {
    pause: function () {
      activeTickers.forEach(function (t) { t.pause(); });
    },
    resume: function () {
      activeTickers.forEach(function (t) { t.resume(); });
    },
    hideAll: function () {
      activeTickers.forEach(function (t) { t.hide(); });
      document.querySelectorAll('.dakhl-nudge-ticker-slot').forEach(function (el) {
        el.style.display = 'none';
      });
    },
    showAll: function () {
      activeTickers.forEach(function (t) { t.show(); });
      document.querySelectorAll('.dakhl-nudge-ticker-slot').forEach(function (el) {
        el.style.display = '';
      });
    }
  };

  function initNudgeTicker() {
    var wrappers = document.querySelectorAll('.dakhl-nudge-ticker-wrapper');
    if (!wrappers || wrappers.length === 0) return;
    wrappers.forEach(function (wrapper) {
      try {
        initSingleTicker(wrapper);
      } catch (e) {
        console.error('Dakhl Nudge Ticker error:', e);
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initNudgeTicker);
  } else {
    initNudgeTicker();
  }
})();

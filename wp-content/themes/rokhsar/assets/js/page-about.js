/**
 * Dakhl About Us Page Interactive Scripts
 * Counter Animations & Micro-Interactions
 * @package Dakhl
 */

(function($) {
  'use strict';

  function initStatsCounter() {
    var $counters = $('.dakhl-stat-number');
    if (!$counters.length) return;

    if ('IntersectionObserver' in window) {
      var observer = new IntersectionObserver(function(entries, obs) {
        entries.forEach(function(entry) {
          if (entry.isIntersecting) {
            animateNumber($(entry.target));
            obs.unobserve(entry.target);
          }
        });
      }, { threshold: 0.2 });

      $counters.each(function() {
        observer.observe(this);
      });
    }
  }

  function animateNumber($el) {
    var raw = $el.attr('data-target');
    if (!raw) return;

    // Convert Persian numbers to English if any
    var enRaw = raw.replace(/[۰-۹]/g, function(d) {
      return d.charCodeAt(0) - 1776;
    });

    var targetNum = parseFloat(enRaw);
    if (isNaN(targetNum)) return;

    var isFloat = enRaw.indexOf('.') !== -1;
    var duration = 1600;
    var startTime = null;

    function step(timestamp) {
      if (!startTime) startTime = timestamp;
      var progress = Math.min((timestamp - startTime) / duration, 1);
      // Ease out cubic
      var ease = 1 - Math.pow(1 - progress, 3);
      var current = ease * targetNum;

      var formatted = isFloat ? current.toFixed(1) : Math.floor(current).toLocaleString('fa-IR');
      // Convert to Persian digits
      formatted = formatted.toString().replace(/[0-9]/g, function(d) {
        return String.fromCharCode(d.charCodeAt(0) + 1728);
      });

      $el.text(formatted);

      if (progress < 1) {
        window.requestAnimationFrame(step);
      } else {
        $el.text($el.data('original') || raw);
      }
    }

    $el.data('original', $el.text());
    window.requestAnimationFrame(step);
  }

  $(document).ready(function() {
    initStatsCounter();
  });

})(jQuery);

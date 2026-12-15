/**
 * Dakhl Iran Post & Order Tracking Frontend Controller
 * 
 * @package Dakhl
 */

(function ($) {
  'use strict';

  var $app = $('#dakhl-post-tracking-app');
  if (!$app.length) {
    return;
  }

  // Common configuration
  var strings = (window.dakhlPostTracking && window.dakhlPostTracking.strings) || {};
  var ajaxUrl = (window.dakhlPostTracking && window.dakhlPostTracking.ajax_url) || '/wp-admin/admin-ajax.php';
  var nonce = (window.dakhlPostTracking && window.dakhlPostTracking.nonce) || '';

  // Tab elements
  var $tabButtons = $('.dakhl-tab-btn');
  var $tabPanels = $('.dakhl-tab-panel');

  // Order tracking elements
  var $orderForm = $('#dakhl-order-form');
  var $orderIdInput = $('#dakhl-order-id');
  var $orderPhoneInput = $('#dakhl-order-phone');
  var $orderSubmitBtn = $('#dakhl-order-submit');
  var $orderAlertBox = $('#dakhl-order-alert');
  var $orderResultBox = $('#dakhl-order-result-container');

  // Post tracking elements
  var $postForm = $('#dakhl-trk-form');
  var $tokenInput = $('#dakhl-trk-token');
  var $barcodeInput = $('#dakhl-trk-barcode');
  var $captchaInput = $('#dakhl-trk-captcha');
  var $captchaImg = $('#dakhl-trk-captcha-img');
  var $captchaLoading = $('#dakhl-trk-captcha-loading');
  var $refreshBtn = $('#dakhl-trk-captcha-refresh');
  var $postSubmitBtn = $('#dakhl-trk-submit');
  var $postAlertBox = $('#dakhl-trk-alert');
  var $postResultBox = $('#dakhl-trk-result-container');

  var isSessionInitialized = false;

  /**
   * Helper: Convert Persian/Arabic digits to English
   */
  function normalizeDigits(str) {
    if (!str) return '';
    var persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    var arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    for (var i = 0; i < 10; i++) {
      str = str.replace(new RegExp(persian[i], 'g'), i);
      str = str.replace(new RegExp(arabic[i], 'g'), i);
    }
    return str;
  }

  /**
   * Helper: Show alert message
   */
  function showAlert($box, msg, type) {
    type = type || 'error';
    var icon = '';
    if (type === 'success') {
      icon = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>';
    } else if (type === 'info') {
      icon = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>';
    } else {
      icon = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>';
    }

    $box
      .removeClass('dakhl-trk-alert-error dakhl-trk-alert-success dakhl-trk-alert-info')
      .addClass(type === 'success' ? 'dakhl-trk-alert-success' : (type === 'info' ? 'dakhl-trk-alert-info' : 'dakhl-trk-alert-error'))
      .html(icon + '<span>' + msg + '</span>')
      .stop(true, true)
      .fadeIn(200);
  }

  /**
   * Helper: Hide alert
   */
  function hideAlert($box) {
    $box.hide().empty();
  }

  /**
   * Tab Indicator Animation
   */
  function updateTabIndicator(activeBtn, animate) {
    var $btn = $(activeBtn);
    if (!$btn.length) return;
    var $control = $btn.closest('.dakhl-trk-segmented-control');
    var $indicator = $control.find('.dakhl-tab-indicator');
    if (!$indicator.length) return;

    var btnPos = $btn.position();
    var width = $btn.outerWidth();
    var left = btnPos.left;

    if (animate) {
      $indicator.css({
        'left': left + 'px',
        'width': width + 'px'
      });
    } else {
      $indicator.css({
        'left': left + 'px',
        'width': width + 'px',
        'transition': 'none'
      });
      setTimeout(function () {
        $indicator.css('transition', '');
      }, 50);
    }
  }

  /**
   * Switch Active Tab
   */
  function switchTab(target, animateIndicator) {
    $tabButtons.removeClass('is-active');
    var $activeBtn = $tabButtons.filter('[data-target="' + target + '"]');
    $activeBtn.addClass('is-active');

    $tabPanels.removeClass('is-active').hide();
    var $activePanel = $('#dakhl-tab-' + target);
    $activePanel.addClass('is-active').fadeIn(200);

    $app.attr('data-active-tab', target);
    updateTabIndicator($activeBtn, animateIndicator !== false);

    // If switching to post tab, make sure session is ready
    if (target === 'post' && !isSessionInitialized) {
      initSession();
    }
  }

  /**
   * Fetch initial session & captcha for Post tracking
   */
  function initSession(callback) {
    $captchaLoading.show();
    $captchaImg.hide();
    $postSubmitBtn.prop('disabled', true);

    $.ajax({
      url: ajaxUrl,
      type: 'POST',
      dataType: 'json',
      data: {
        action: 'dakhl_post_tracking_init',
        nonce: nonce
      },
      success: function (res) {
        $captchaLoading.hide();
        if (res && res.success && res.data) {
          isSessionInitialized = true;
          $tokenInput.val(res.data.token || '');
          $captchaImg.attr('src', res.data.captcha_image || '').fadeIn(150);
          $postSubmitBtn.prop('disabled', false);

          if (typeof callback === 'function') {
            callback(true);
          }
        } else {
          var errMsg = (res && res.data && res.data.message) ? res.data.message : strings.error_network;
          showAlert($postAlertBox, errMsg, 'error');
          if (typeof callback === 'function') {
            callback(false);
          }
        }
      },
      error: function () {
        $captchaLoading.hide();
        showAlert($postAlertBox, strings.error_network, 'error');
        if (typeof callback === 'function') {
          callback(false);
        }
      }
    });
  }

  /**
   * Refresh captcha
   */
  function refreshCaptcha(callback) {
    var token = $tokenInput.val();
    if (!token) {
      initSession(callback);
      return;
    }

    $refreshBtn.addClass('is-spinning');
    $captchaLoading.show();
    $captchaImg.css('opacity', '0.3');

    $.ajax({
      url: ajaxUrl,
      type: 'POST',
      dataType: 'json',
      data: {
        action: 'dakhl_post_tracking_refresh',
        nonce: nonce,
        token: token
      },
      success: function (res) {
        $refreshBtn.removeClass('is-spinning');
        $captchaLoading.hide();
        $captchaImg.css('opacity', '1');

        if (res && res.success && res.data) {
          if (res.data.token) {
            $tokenInput.val(res.data.token);
          }
          $captchaImg.attr('src', res.data.captcha_image || '').show();
          $captchaInput.val('').focus();
          if (typeof callback === 'function') {
            callback(true);
          }
        } else {
          var errMsg = (res && res.data && res.data.message) ? res.data.message : strings.error_network;
          showAlert($postAlertBox, errMsg, 'error');
          if (typeof callback === 'function') {
            callback(false);
          }
        }
      },
      error: function () {
        $refreshBtn.removeClass('is-spinning');
        $captchaLoading.hide();
        $captchaImg.css('opacity', '1');
        showAlert($postAlertBox, strings.error_network, 'error');
        if (typeof callback === 'function') {
          callback(false);
        }
      }
    });
  }

  /**
   * =========================================================================
   * ORDER TRACKING FORM SUBMIT
   * =========================================================================
   */
  $orderForm.on('submit', function (e) {
    e.preventDefault();
    hideAlert($orderAlertBox);

    var rawOrderId = $orderIdInput.val();
    var orderId = normalizeDigits(rawOrderId).replace(/[^0-9]/g, '');
    $orderIdInput.val(orderId);

    var phone = '';
    if ($orderPhoneInput.length) {
      var rawPhone = $orderPhoneInput.val();
      phone = normalizeDigits(rawPhone).replace(/[^0-9]/g, '');
      $orderPhoneInput.val(phone);
    }

    if (!orderId) {
      showAlert($orderAlertBox, strings.error_empty_order || 'لطفاً شماره سفارش یا فاکتور را وارد فرمایید.', 'error');
      $orderIdInput.focus();
      return;
    }

    if ($orderPhoneInput.prop('required') && !phone) {
      showAlert($orderAlertBox, strings.error_empty_phone || 'لطفاً شماره موبایل ثبت‌شده در سفارش را وارد نمایید.', 'error');
      $orderPhoneInput.focus();
      return;
    }

    // Set Loading State
    $orderSubmitBtn.prop('disabled', true);
    $orderSubmitBtn.find('.btn-spinner').show();
    $orderSubmitBtn.find('.btn-text').css('opacity', '0.7');

    $.ajax({
      url: ajaxUrl,
      type: 'POST',
      dataType: 'json',
      data: {
        action: 'dakhl_order_tracking_query',
        nonce: nonce,
        order_id: orderId,
        phone: phone
      },
      success: function (res) {
        $orderSubmitBtn.prop('disabled', false);
        $orderSubmitBtn.find('.btn-spinner').hide();
        $orderSubmitBtn.find('.btn-text').css('opacity', '1');

        if (res && res.success && res.data) {
          hideAlert($orderAlertBox);
          $orderResultBox.html(res.data.html).slideDown(350);

          $('html, body').animate({
            scrollTop: $orderResultBox.offset().top - 70
          }, 450);
        } else {
          var msg = (res && res.data && res.data.message) ? res.data.message : strings.error_network;
          showAlert($orderAlertBox, msg, 'error');
        }
      },
      error: function () {
        $orderSubmitBtn.prop('disabled', false);
        $orderSubmitBtn.find('.btn-spinner').hide();
        $orderSubmitBtn.find('.btn-text').css('opacity', '1');
        showAlert($orderAlertBox, strings.error_network, 'error');
      }
    });
  });

  /**
   * =========================================================================
   * POST TRACKING FORM SUBMIT
   * =========================================================================
   */
  $postForm.on('submit', function (e) {
    e.preventDefault();
    hideAlert($postAlertBox);

    var rawBarcode = $barcodeInput.val();
    var barcode = normalizeDigits(rawBarcode).replace(/[^0-9]/g, '');
    $barcodeInput.val(barcode);

    var captcha = normalizeDigits($captchaInput.val()).trim();
    var token = $tokenInput.val();

    if (!barcode) {
      showAlert($postAlertBox, strings.error_empty_code || 'لطفاً شماره مرسوله پستی را وارد نمایید.', 'error');
      $barcodeInput.focus();
      return;
    }

    if (!captcha) {
      showAlert($postAlertBox, strings.error_empty_cap || 'لطفاً کد امنیتی را وارد نمایید.', 'error');
      $captchaInput.focus();
      return;
    }

    // Set Loading State
    $postSubmitBtn.prop('disabled', true);
    $postSubmitBtn.find('.btn-spinner').show();
    $postSubmitBtn.find('.btn-text').css('opacity', '0.7');

    $.ajax({
      url: ajaxUrl,
      type: 'POST',
      dataType: 'json',
      data: {
        action: 'dakhl_post_tracking_query',
        nonce: nonce,
        token: token,
        tracking_code: barcode,
        captcha: captcha
      },
      success: function (res) {
        $postSubmitBtn.prop('disabled', false);
        $postSubmitBtn.find('.btn-spinner').hide();
        $postSubmitBtn.find('.btn-text').css('opacity', '1');

        if (res && res.success && res.data) {
          hideAlert($postAlertBox);
          $postResultBox.html(res.data.html).slideDown(350);

          $('html, body').animate({
            scrollTop: $postResultBox.offset().top - 70
          }, 450);
        } else {
          var data = (res && res.data) || {};
          var msg = data.message || strings.error_network;
          showAlert($postAlertBox, msg, 'error');

          // If new captcha provided, update it automatically
          if (data.new_captcha) {
            $captchaImg.attr('src', data.new_captcha).show();
            if (data.new_token) {
              $tokenInput.val(data.new_token);
            }
            $captchaInput.val('').focus();
          }
        }
      },
      error: function () {
        $postSubmitBtn.prop('disabled', false);
        $postSubmitBtn.find('.btn-spinner').hide();
        $postSubmitBtn.find('.btn-text').css('opacity', '1');
        showAlert($postAlertBox, strings.error_network, 'error');
      }
    });
  });

  /**
   * =========================================================================
   * SWITCH TO POST TRACKING FROM ORDER SPOTLIGHT BUTTON
   * =========================================================================
   */
  $(document).on('click', '.dakhl-btn-switch-to-post', function (e) {
    e.preventDefault();
    var barcode = $(this).data('barcode');
    if (!barcode) return;

    // 1. Switch tab to post
    switchTab('post', true);

    // 2. Pre-fill barcode
    $barcodeInput.val(barcode);

    // 3. Ensure fresh captcha is ready and focus it
    refreshCaptcha(function () {
      $captchaInput.val('').focus();
    });

    // 4. Show friendly prompt
    var promptMsg = strings.switch_prompt || 'کد مرسوله از سفارش شما منتقل شد. کد تصویر امنیتی را وارد فرمایید.';
    showAlert($postAlertBox, promptMsg, 'info');

    // 5. Scroll to post form
    $('html, body').animate({
      scrollTop: $postForm.offset().top - 80
    }, 350);
  });

  /**
   * =========================================================================
   * EVENT LISTENERS & SHORTCUTS
   * =========================================================================
   */
  $tabButtons.on('click', function () {
    var target = $(this).data('target');
    if (target) {
      switchTab(target, true);
    }
  });

  $refreshBtn.on('click', function () {
    refreshCaptcha();
  });

  // Normalize order input
  $orderIdInput.on('input', function () {
    var clean = normalizeDigits($(this).val()).replace(/[^0-9]/g, '');
    $(this).val(clean);
  });

  // Normalize phone input
  if ($orderPhoneInput.length) {
    $orderPhoneInput.on('input', function () {
      var clean = normalizeDigits($(this).val()).replace(/[^0-9]/g, '');
      $(this).val(clean);
    });
  }

  // Normalize barcode input
  $barcodeInput.on('input', function () {
    var clean = normalizeDigits($(this).val()).replace(/[^0-9]/g, '');
    $(this).val(clean);
  });

  // Copy code button
  $(document).on('click', '.dakhl-trk-copy-btn', function (e) {
    e.preventDefault();
    var code = $(this).data('code');
    if (!code) return;

    var $btn = $(this);
    var originalHtml = $btn.html();

    function onCopied() {
      $btn.html('<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>');
      setTimeout(function () {
        $btn.html(originalHtml);
      }, 2000);
    }

    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(String(code)).then(onCopied);
    } else {
      var $temp = $('<input>');
      $('body').append($temp);
      $temp.val(code).select();
      document.execCommand('copy');
      $temp.remove();
      onCopied();
    }
  });

  // Quick test demo fill handlers
  $(document).on('click', '.dakhl-btn-demo-order', function (e) {
    e.preventDefault();
    var order = $(this).data('order') || '3031';
    var phone = $(this).data('phone') || '';
    $orderIdInput.val(order);
    if ($orderPhoneInput.length && phone) {
      $orderPhoneInput.val(phone);
    }
    hideAlert($orderAlertBox);
    $orderForm.trigger('submit');
  });

  $(document).on('click', '.dakhl-btn-demo-barcode', function (e) {
    e.preventDefault();
    var barcode = $(this).data('barcode') || '';
    $barcodeInput.val(barcode);
    hideAlert($postAlertBox);
    $captchaInput.val('').focus();
  });

  /**
   * Global Reset: Order Tracking
   */
  window.dakhlResetOrderTracking = function () {
    $orderResultBox.slideUp(250, function () {
      $(this).empty();
    });
    $orderIdInput.val('').focus();
    if ($orderPhoneInput.length) {
      $orderPhoneInput.val('');
    }
    hideAlert($orderAlertBox);
    $('html, body').animate({
      scrollTop: $orderForm.offset().top - 80
    }, 300);
  };

  /**
   * Global Reset: Post Tracking
   */
  window.dakhlResetPostTracking = function () {
    $postResultBox.slideUp(250, function () {
      $(this).empty();
    });
    $barcodeInput.val('').focus();
    $captchaInput.val('');
    hideAlert($postAlertBox);
    refreshCaptcha();
    $('html, body').animate({
      scrollTop: $postForm.offset().top - 80
    }, 300);
  };

  // Window resize to update indicator position
  $(window).on('resize', function () {
    var $activeBtn = $tabButtons.filter('.is-active');
    if ($activeBtn.length) {
      updateTabIndicator($activeBtn, false);
    }
  });

  /**
   * Page Ready Initialization
   */
  $(document).ready(function () {
    var initialTab = $app.attr('data-active-tab') || 'order';
    var $initialBtn = $tabButtons.filter('[data-target="' + initialTab + '"]');

    if ($initialBtn.length) {
      updateTabIndicator($initialBtn, false);
    }

    // If initial tab is post, or if barcode is already filled, init session right away
    if (initialTab === 'post' || ($barcodeInput.length && $barcodeInput.val().trim().length >= 10)) {
      initSession();
    }
  });

})(jQuery);

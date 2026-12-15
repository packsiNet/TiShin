(function ($) {
  'use strict';

  // ---- Iran Cities Data (keyed by WooCommerce IR state codes) ----
  // Note: dakhlIranCities is loaded separately via iran-cities.js on cart/checkout pages
  var dakhlIranCities = window.dakhlIranCities || {};
  // ---- Persian Convertor & Validator ----
  function toPersianDigits(str) {
    if (!str) return '';
    var en = ['0','1','2','3','4','5','6','7','8','9'];
    var fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
    return str.toString().replace(/\d/g, function(d) {
      return fa[d];
    });
  }

  function isPersianAlphabet(str) {
    var pReg = /^[\u0600-\u06FF\s]+$/;
    return pReg.test(str);
  }

  // Bind Persian digit conversion to general text inputs and textareas
  // Exclude telephone/phone inputs, emails, passwords, code/tracking inputs, and plugin forms (like Bookly, intl-tel-input)
  $(document).on('input', 'input[type="text"], textarea', function() {
    var $this = $(this);

    // Skip inputs where Persian digits break functionality or third-party plugins
    if (
      $this.is('[type="tel"], [type="email"], [type="password"], [type="number"], [type="url"]') ||
      $this.hasClass('iti__tel-input') ||
      $this.hasClass('bookly-user-phone') ||
      $this.hasClass('no-persian') ||
      $this.hasClass('no-persian-digits') ||
      $this.is('[data-intl-tel-input-id]') ||
      $this.is('[data-no-persian]') ||
      $this.closest('.iti, .bookly-form, [class*="bookly"], #bookly-tbs, .bookly-box').length ||
      /phone|mobile|tel|coupon|track|card|cvv/i.test($this.attr('name') || '') ||
      /phone|mobile|tel|coupon|track|card|cvv/i.test($this.attr('id') || '') ||
      /tel|phone|cc-/i.test($this.attr('autocomplete') || '')
    ) {
      return;
    }

    var val = $this.val();
    var pVal = toPersianDigits(val);
    if (val !== pVal) {
      var start = this.selectionStart;
      var end = this.selectionEnd;
      $this.val(pVal);
      if (this.setSelectionRange && start !== null) {
        this.setSelectionRange(start, end);
      }
    }
  });

  // Reusable Clear Cart Confirmation Modal
  window.dakhlShowClearCartModal = function(onConfirm) {
    var modalId = 'dakhl-clear-cart-modal';
    var $modal = $('#' + modalId);

    if (!$modal.length) {
      var modalHtml = '' +
        '<div class="dakhl-confirm-modal" id="' + modalId + '" role="dialog" aria-modal="true" aria-labelledby="dakhl-ccm-title">' +
          '<div class="dakhl-confirm-overlay"></div>' +
          '<div class="dakhl-confirm-box">' +
            '<button type="button" class="dakhl-confirm-close" aria-label="بستن">' +
              '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="18" x2="18" y2="6"></line></svg>' +
            '</button>' +
            '<div class="dakhl-confirm-icon">' +
              '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                '<polyline points="3 6 5 6 21 6"></polyline>' +
                '<path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>' +
                '<line x1="10" y1="11" x2="10" y2="17"></line>' +
                '<line x1="14" y1="11" x2="14" y2="17"></line>' +
              '</svg>' +
            '</div>' +
            '<h3 class="dakhl-confirm-title" id="dakhl-ccm-title">خالی کردن سبد خرید</h3>' +
            '<p class="dakhl-confirm-desc">آیا از حذف تمام محصولات از سبد خرید اطمینان دارید؟ این عملیات قابل بازگشت نیست.</p>' +
            '<div class="dakhl-confirm-actions">' +
              '<button type="button" class="dakhl-confirm-btn dakhl-confirm-btn-danger" id="dakhl-ccm-confirm-btn">' +
                '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
                '<span>بله، خالی کن</span>' +
              '</button>' +
              '<button type="button" class="dakhl-confirm-btn dakhl-confirm-btn-cancel" id="dakhl-ccm-cancel-btn">' +
                '<span>انصراف</span>' +
              '</button>' +
            '</div>' +
          '</div>' +
        '</div>';

      $('body').append(modalHtml);
      $modal = $('#' + modalId);

      $modal.on('click', '.dakhl-confirm-overlay, .dakhl-confirm-close, #dakhl-ccm-cancel-btn', function(e) {
        e.preventDefault();
        dakhlCloseModal();
      });

      $(document).on('keydown.dakhlClearCart', function(e) {
        if (e.key === 'Escape' && $('#' + modalId).hasClass('is-active')) {
          dakhlCloseModal();
        }
      });
    }

    function dakhlCloseModal() {
      $modal.removeClass('is-active');
      $('body').removeClass('dakhl-modal-open');
    }

    $modal.find('#dakhl-ccm-confirm-btn').off('click').on('click', function(e) {
      e.preventDefault();
      dakhlCloseModal();
      if (typeof onConfirm === 'function') {
        onConfirm();
      }
    });

    $('body').addClass('dakhl-modal-open');
    setTimeout(function() {
      $modal.addClass('is-active');
    }, 10);
  };

  $(document).ready(function () {
    /* -------------------------------------------------------------------------- */
    /* 1. Address Multi-Step Modal Flow
    /* -------------------------------------------------------------------------- */
    var $modal = $('#dkca-modal');
    var $addressListModal = $('#dkca-address-list-modal');
    var $overlay = $('#dkca-overlay');
    var $step1 = $('#dkca-step-1');
    var $step2 = $('#dkca-step-2');
    var $btnBack = $('#dkca-back');
    var $modalTitle = $('#dkca-modal-title');
    var $btnStep1Next = $('#dkca-step1-next');
    var $btnStep2Submit = $('#dkca-step2-submit');

    // Fields
    var $prov = $('#dkca-province');
    var $city = $('#dkca-city');
    var $fName = $('#dkca-first-name');
    var $lName = $('#dkca-last-name');
    var $fAddress = $('#dkca-full-address');
    var $plaque = $('#dkca-plaque');
    var $postcode = $('#dkca-postcode');
    var $nationalCode = $('#dkca-national-code');
    var $natCounter = $('#dkca-nat-counter');
    
    // Checkboxes
    var $chkForeign = $('#dkca-foreign');
    var $chkOtherRec = $('#dkca-other-recipient');
    var $recFields = $('#dkca-recipient-fields');
    var $fidaField = $('#dkca-fida-field');
    var $natContainer = $('#dkca-nat-container');

    // ---- Open / Close Main Modal ----
    function openModal() {
      $('#dkca-modal').attr('aria-hidden', 'false').addClass('dkca-show');
      $('body').addClass('dkca-modal-open');
      resetModal();
    }
    function closeModal() {
      $('#dkca-modal').attr('aria-hidden', 'true').removeClass('dkca-show');
      $('body').removeClass('dkca-modal-open');
    }

    // ---- Open / Close Address List Modal ----
    function openAddressListModal() {
      $addressListModal.attr('aria-hidden', 'false').addClass('dkca-show');
      $('body').addClass('dkca-modal-open');
    }
    function closeAddressListModal() {
      $addressListModal.attr('aria-hidden', 'true').removeClass('dkca-show');
      $('body').removeClass('dkca-modal-open');
    }

    // Toggle Add/Change Address
    $(document).on('click', '#dkca-open-modal, #dkca-open-modal-center, #dkc-open-modal-from-totals', function () {
      openModal();
    });
    $('#dkca-change-addr').on('click', function () {
      if (dakhlCartData.addressesList && dakhlCartData.addressesList.length > 0) {
        openAddressListModal();
      } else {
        openModal();
      }
    });

    $('#dkca-close, #dkca-overlay').on('click', closeModal);
    $('.dkca-close-list').on('click', closeAddressListModal);

    // Switch from Address List to Add New Address
    $(document).on('click', '#dkcal-add-new-btn', function() {
      // Clear all fields
      $prov.val('').trigger('change').trigger('dkca:update');
      $city.val('').trigger('change').trigger('dkca:update');
      $fName.val('');
      $lName.val('');
      $fAddress.val('');
      $postcode.val('');
      if ($nationalCode.length) $nationalCode.val('');
      if ($('#dkca-fida-code').length) $('#dkca-fida-code').val('');
      if ($plaque.length) $plaque.val('');
      if ($('#dkca-unit').length) $('#dkca-unit').val('');
      if ($chkForeign.length) $chkForeign.prop('checked', false).trigger('change');
      if ($chkOtherRec.length) $chkOtherRec.prop('checked', false).trigger('change');
      $('#dkca-recipient-name, #dkca-recipient-mobile').val('');
      
      $btnStep2Submit.removeAttr('data-edit-index');
      
      closeAddressListModal();
      openModal();
    });

    // Edit an address
    $(document).on('click', '.dkcal-addr-edit-btn', function(e) {
      e.stopPropagation(); // prevent triggering the label/radio button
      
      var editIndex = $(this).attr('data-index');
      var addrDataRaw = $(this).attr('data-address');
      
      if (addrDataRaw) {
          try {
              var addrData = JSON.parse(addrDataRaw);
              
              // Populate form fields
              if ($prov.find('option[value="' + addrData.state + '"]').length) {
                  $prov.val(addrData.state).trigger('change');
              } else {
                  var $stOpt = $prov.find('option').filter(function() {
                      return $(this).text().trim() === addrData.state;
                  });
                  if ($stOpt.length) {
                      $prov.val($stOpt.val()).trigger('change');
                  } else {
                      $prov.val(addrData.state).trigger('change');
                  }
              }

              var setCityValue = function() {
                  if ($city.find('option[value="' + addrData.city + '"]').length) {
                      $city.val(addrData.city).trigger('change');
                  } else {
                      var targetCity = addrData.city_name || addrData.city;
                      var $ctOpt = $city.find('option').filter(function() {
                          return $(this).text().trim() === targetCity || $(this).attr('data-name') === targetCity;
                      });
                      if ($ctOpt.length) {
                          $city.val($ctOpt.val()).trigger('change');
                      } else {
                          $city.val(addrData.city).trigger('change');
                      }
                  }
                  $prov.trigger('dkca:update');
                  $city.trigger('dkca:update');
              };

              if ($city.find('option').length > 1) {
                  setCityValue();
              } else {
                  $city.one('dkca:cities_loaded', setCityValue);
                  setTimeout(setCityValue, 250);
              }
              
              $fName.val(addrData.first_name || '');
              $lName.val(addrData.last_name || '');
              $fAddress.val(addrData.full_address || '');
              $postcode.val(addrData.postcode || '');
              if ($nationalCode.length) $nationalCode.val(addrData.national_code || '');
              if ($plaque.length) $plaque.val(addrData.plaque || '');
              if ($('#dkca-unit').length) $('#dkca-unit').val(addrData.unit || '');
              
              if (isNationalCodeEnabled() && (addrData.is_foreign === 'true' || addrData.is_foreign === true)) {
                  $chkForeign.prop('checked', true).trigger('change');
                  if ($('#dkca-fida-code').length) $('#dkca-fida-code').val(addrData.fida_code || '');
              } else if ($chkForeign.length) {
                  $chkForeign.prop('checked', false).trigger('change');
              }
              
              if (addrData.other_recipient === 'true' || addrData.other_recipient === true) {
                  $chkOtherRec.prop('checked', true).trigger('change');
                  $('#dkca-recipient-name').val(addrData.recipient_name || '');
                  $('#dkca-recipient-mobile').val(addrData.recipient_mobile || '');
              } else {
                  $chkOtherRec.prop('checked', false).trigger('change');
              }
              
              $btnStep2Submit.attr('data-edit-index', editIndex);
              
              closeAddressListModal();
              openModal();
          } catch (e) {
              console.error("Error parsing address data", e);
          }
      }
    });

    // Select an address from the list
    $(document).on('change', 'input[name="dkca_active_address"]', function() {
      var selectedIdx = $(this).val();
      $(this).closest('.dkcal-saved-list').find('.dkcal-addr-card').removeClass('active');
      $(this).closest('.dkcal-addr-card').addClass('active');

      // Ajax to set active address
      $.ajax({
        url: dakhlCartData.ajaxUrl,
        type: 'POST',
        data: {
          action: 'dakhl_set_active_address',
          index: selectedIdx
        },
        success: function(res) {
          if (res.success) {
            closeAddressListModal();
            
            // 1. Update Center Box Manually
            var addr = res.data.data;
            if (addr) {
                var fullAddr = addr.full_address || '';
                if (addr.plaque) fullAddr += '، پلاک ' + ('' + addr.plaque).replace(/[0-9]/g, c => String.fromCharCode(c.charCodeAt(0) + 1728));
                if (addr.unit) fullAddr += '، واحد ' + ('' + addr.unit).replace(/[0-9]/g, c => String.fromCharCode(c.charCodeAt(0) + 1728));
                $('#dkca-disp-address').text(fullAddr);
                
                var rec = (addr.first_name || '') + ' ' + (addr.last_name || '');
                if (addr.other_recipient === 'true' || addr.other_recipient === true) {
                  rec = addr.recipient_name || rec;
                }
                $('#dkca-disp-recipient').text('گیرنده: ' + rec);
            }
            
            $('#dkca-addr-empty').hide();
            $('#dkca-addr-filled').show();
            
            // 2. Update Shipping Methods
            if (res.data && res.data.shipping_html) {
                $('#dkca-ship-methods-list').html(res.data.shipping_html).show();
            }

            // 3. Trigger WC cart update
            $(document.body).trigger('wc_update_cart');
          } else {
            alert(res.data && res.data.message ? res.data.message : 'خطا');
          }
        }
      });
    });

    // Select shipping method
    var activeShippingXhr = null;
    $(document).on('change', '#dkca-ship-methods-list input[type="radio"]', function(e) {
        if (e && e.stopPropagation) {
            e.stopPropagation();
        }
        var $radio = $(this);
        var methodId = $radio.val();
        
        // Update visual active state
        $radio.closest('.dkca-ship-methods-list').find('.dkca-ship-method-card').removeClass('active');
        $radio.closest('.dkca-ship-method-card').addClass('active');
        var name = $radio.closest('.dkca-ship-method-card').find('.dkca-ship-method-title').text().trim() || $radio.closest('.dkca-ship-method-card').find('strong').text().trim();
        $('#dkcp-sum-ship-name').text(name);

        // Add subtle loading state on the button
        var $btn = $('#dkc-proceed-to-payment, #dkc-proceed, #dkc-pay-now');
        $btn.addClass('dkct-btn-loading');
        $('.dkct-card').addClass('dkct-totals-updating');

        if (activeShippingXhr && activeShippingXhr.readyState !== 4) {
            activeShippingXhr.abort();
        }

        // Ajax to set shipping method
        activeShippingXhr = $.ajax({
            url: dakhlCartData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'dakhl_set_shipping_method',
                shipping_method: methodId
            },
            success: function(res) {
                $btn.removeClass('dkct-btn-loading');
                $('.dkct-card').removeClass('dkct-totals-updating');
                if (res.success && res.data) {
                    if (res.data.shipping_html) {
                        $('#dkct-shipping-val').html(res.data.shipping_html);
                        $('#dkct-row-shipping').show();
                    }
                    if (res.data.total_html) {
                        $('.dkct-total-value').html(res.data.total_html);
                    }
                    if (res.data.subtotal_html) {
                        $('.dkct-row:first .dkct-value').html(res.data.subtotal_html);
                    }
                }
            },
            error: function(xhr, status) {
                if (status !== 'abort') {
                    $btn.removeClass('dkct-btn-loading');
                    $('.dkct-card').removeClass('dkct-totals-updating');
                }
            }
        });
    });

    $(document).on('click', '.dkca-ship-method-card', function(e) {
        if ($(e.target).is('input[type="radio"]')) return;
        var $radio = $(this).find('input[type="radio"]');
        if ($radio.length && !$radio.prop('checked')) {
            $radio.prop('checked', true).trigger('change');
        }
    });

    // Gateways Active State
    $(document).on('change', '.dkcp-gateways-list input[type="radio"]', function() {
        $('.dkcp-gateway-card').removeClass('active');
        $(this).closest('.dkcp-gateway-card').addClass('active');
    });

    // ---- Delivery Time update summary ----
    $('#dkc-delivery-select').on('change', function() {
        var txt = $(this).find('option:selected').text();
        if($(this).val() !== '') {
            $('#dkcp-sum-ship-time').text(txt);
        } else {
            $('#dkcp-sum-ship-time').text('');
        }
    });

    // Helper to normalize Persian characters for search & comparisons
    function normFa(str) {
      if (!str) return '';
      return str.toString()
        .replace(/ي/g, 'ی')
        .replace(/ك/g, 'ک')
        .replace(/ة/g, 'ه')
        .replace(/[\u200B-\u200D\uFEFF]/g, '')
        .trim()
        .toLowerCase();
    }

    // Modern Custom Searchable Dropdown Component
    function initCustomSelect($select, placeholderText, searchPlaceholder) {
      if (!$select || !$select.length) return;
      var $wrap = $select.closest('.dkca-select-wrap');
      if (!$wrap.length) return;

      if ($wrap.find('.dkca-cs-container').length) {
        $select.trigger('dkca:update');
        return;
      }

      $wrap.addClass('dkca-has-custom-select');

      var containerHtml = 
        '<div class="dkca-cs-container" dir="rtl">' +
          '<div class="dkca-cs-trigger" tabindex="0">' +
            '<div class="dkca-cs-trigger-right">' +
              '<svg class="dkca-cs-pin-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">' +
                '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>' +
                '<circle cx="12" cy="10" r="3"></circle>' +
              '</svg>' +
              '<span class="dkca-cs-trigger-text">' + placeholderText + '</span>' +
            '</div>' +
            '<svg class="dkca-cs-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">' +
              '<polyline points="6 9 12 15 18 9"></polyline>' +
            '</svg>' +
          '</div>' +
          '<div class="dkca-cs-dropdown">' +
            '<div class="dkca-cs-search-wrap">' +
              '<svg class="dkca-cs-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">' +
                '<circle cx="11" cy="11" r="8"></circle>' +
                '<line x1="21" y1="21" x2="16.65" y2="16.65"></line>' +
              '</svg>' +
              '<input type="text" class="dkca-cs-search-input" placeholder="' + searchPlaceholder + '" autocomplete="off" />' +
              '<button type="button" class="dkca-cs-search-clear" style="display:none;" aria-label="پاک کردن">&times;</button>' +
            '</div>' +
            '<div class="dkca-cs-options-list"></div>' +
            '<div class="dkca-cs-empty" style="display:none;">' +
              '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">' +
                '<circle cx="12" cy="12" r="10"></circle>' +
                '<line x1="12" y1="8" x2="12" y2="12"></line>' +
                '<line x1="12" y1="16" x2="12.01" y2="16"></line>' +
              '</svg>' +
              '<span>موردی یافت نشد</span>' +
            '</div>' +
          '</div>' +
        '</div>';

      $wrap.append(containerHtml);

      var $cs = $wrap.find('.dkca-cs-container');
      var $trigger = $cs.find('.dkca-cs-trigger');
      var $triggerText = $cs.find('.dkca-cs-trigger-text');
      var $dropdown = $cs.find('.dkca-cs-dropdown');
      var $searchInput = $cs.find('.dkca-cs-search-input');
      var $searchClear = $cs.find('.dkca-cs-search-clear');
      var $optionsList = $cs.find('.dkca-cs-options-list');
      var $emptyMsg = $cs.find('.dkca-cs-empty');

      function updateOptions() {
        var isDisabled = $select.prop('disabled');
        if (isDisabled) {
          $trigger.addClass('is-disabled');
          closeDropdown();
        } else {
          $trigger.removeClass('is-disabled');
        }

        var currentVal = $select.val();
        var selectedText = '';
        $optionsList.empty();

        $select.find('option').each(function () {
          var val = $(this).val();
          var txt = $(this).text().trim();
          if (val === '') {
            if (!currentVal) selectedText = txt || placeholderText;
            return;
          }

          var isSelected = (val === currentVal);
          if (isSelected) selectedText = txt;

          var itemHtml =
            '<div class="dkca-cs-option' + (isSelected ? ' is-selected' : '') + '" data-value="' + val + '">' +
              '<span class="dkca-cs-opt-text">' + txt + '</span>' +
              '<svg class="dkca-cs-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">' +
                '<polyline points="20 6 9 17 4 12"></polyline>' +
              '</svg>' +
            '</div>';
          $optionsList.append(itemHtml);
        });

        $triggerText.text(selectedText || placeholderText);
        if (currentVal) {
          $trigger.addClass('has-value');
        } else {
          $trigger.removeClass('has-value');
        }
      }

      function openDropdown() {
        if ($trigger.hasClass('is-disabled')) return;
        $('.dkca-cs-container').not($cs).removeClass('is-open is-dropup').find('.dkca-cs-dropdown').hide();

        $cs.removeClass('is-dropup').addClass('is-open');
        $dropdown.show();
        $searchInput.val('');
        $searchClear.hide();
        $optionsList.find('.dkca-cs-option').show().removeClass('is-highlighted');
        $emptyMsg.hide();
        setTimeout(function() {
          $searchInput.focus();
        }, 50);

        var $selectedOpt = $optionsList.find('.dkca-cs-option.is-selected');
        if ($selectedOpt.length) {
          var scrollPos = $selectedOpt.position().top + $optionsList.scrollTop() - ($optionsList.height() / 2);
          $optionsList.scrollTop(Math.max(0, scrollPos));
        }
      }

      function closeDropdown() {
        $cs.removeClass('is-open is-dropup');
        $dropdown.hide();
        $searchInput.val('');
        $searchClear.hide();
        $optionsList.find('.dkca-cs-option').show().removeClass('is-highlighted');
        $emptyMsg.hide();
      }

      $trigger.on('click', function (e) {
        e.stopPropagation();
        if ($cs.hasClass('is-open')) {
          closeDropdown();
        } else {
          openDropdown();
        }
      });

      $searchInput.on('input', function () {
        var query = normFa($(this).val());
        if (query.length > 0) {
          $searchClear.show();
        } else {
          $searchClear.hide();
        }

        var matchCount = 0;
        $optionsList.find('.dkca-cs-option').each(function () {
          var optText = normFa($(this).find('.dkca-cs-opt-text').text());
          if (optText.indexOf(query) !== -1) {
            $(this).show();
            matchCount++;
          } else {
            $(this).hide();
          }
        });

        if (matchCount === 0) {
          $emptyMsg.show();
        } else {
          $emptyMsg.hide();
        }
        $optionsList.find('.dkca-cs-option').removeClass('is-highlighted');
      });

      $searchInput.on('keydown', function (e) {
        var $visible = $optionsList.find('.dkca-cs-option:visible');
        if (!$visible.length) return;

        var $highlighted = $visible.filter('.is-highlighted');

        if (e.key === 'ArrowDown') {
          e.preventDefault();
          if (!$highlighted.length || $highlighted.is($visible.last())) {
            $visible.removeClass('is-highlighted');
            $visible.first().addClass('is-highlighted');
          } else {
            var nextIdx = $visible.index($highlighted) + 1;
            $visible.removeClass('is-highlighted');
            $visible.eq(nextIdx).addClass('is-highlighted');
          }
          var $cur = $visible.filter('.is-highlighted');
          if ($cur.length) {
            var scrollPos = $cur.position().top + $optionsList.scrollTop() - ($optionsList.height() / 2);
            $optionsList.scrollTop(Math.max(0, scrollPos));
          }
        } else if (e.key === 'ArrowUp') {
          e.preventDefault();
          if (!$highlighted.length || $highlighted.is($visible.first())) {
            $visible.removeClass('is-highlighted');
            $visible.last().addClass('is-highlighted');
          } else {
            var prevIdx = $visible.index($highlighted) - 1;
            $visible.removeClass('is-highlighted');
            $visible.eq(prevIdx).addClass('is-highlighted');
          }
          var $cur = $visible.filter('.is-highlighted');
          if ($cur.length) {
            var scrollPos = $cur.position().top + $optionsList.scrollTop() - ($optionsList.height() / 2);
            $optionsList.scrollTop(Math.max(0, scrollPos));
          }
        } else if (e.key === 'Enter') {
          e.preventDefault();
          var $target = $highlighted.length ? $highlighted : $visible.first();
          if ($target.length) {
            $target.trigger('click');
          }
        }
      });

      $searchClear.on('click', function (e) {
        e.stopPropagation();
        $searchInput.val('').trigger('input').focus();
      });

      $optionsList.on('click', '.dkca-cs-option', function (e) {
        e.stopPropagation();
        var val = $(this).attr('data-value');
        $select.val(val).trigger('change');
        updateOptions();
        closeDropdown();
      });

      $select.on('change dkca:update', function () {
        updateOptions();
      });

      $(document).on('click', function (e) {
        if (!$(e.target).closest($cs).length) {
          closeDropdown();
        }
      });

      $(document).on('keydown', function (e) {
        if (e.key === 'Escape' && $cs.hasClass('is-open')) {
          closeDropdown();
        }
      });

      updateOptions();
    }

    // Initialize custom dropdowns for province & city
    initCustomSelect($prov, 'انتخاب استان', 'جستجوی نام استان...');
    initCustomSelect($city, 'انتخاب شهر', 'جستجوی نام شهر...');

    function resetModal() {
      $step1.show();
      $step2.hide();
      $modal.find('.dkca-modal-box').removeClass('dkca-is-step-2').addClass('dkca-is-step-1');
      $btnBack.hide();
      $modalTitle.text('افزودن آدرس پستی');
      $prov.val('').trigger('dkca:update');
      $city.val('').prop('disabled', true).html('<option value="">انتخاب کنید</option>').trigger('dkca:update');
      $('#dkca-details-form')[0].reset();
      if ($chkForeign.length) $chkForeign.prop('checked', false);
      if ($chkOtherRec.length) $chkOtherRec.prop('checked', false);
      if ($recFields.length) $recFields.hide();
      if ($fidaField.length) $fidaField.hide();
      if ($natContainer.length) $natContainer.removeClass('dkca-nat-split').addClass('dkca-nat-single');
      if ($natCounter.length) $natCounter.text('۰/۱۰');
      checkStep1();
      checkStep2();
    }

    // Province Persian Name to code map for robust fallback
    var dakhlProvMap = {
      'تهران': 'THR', 'البرز': 'ABZ', 'آذربایجان شرقی': 'EAZ', 'آذربایجان غربی': 'WAZ',
      'اردبیل': 'ADL', 'اصفهان': 'ESF', 'ایلام': 'ILM', 'بوشهر': 'BHR',
      'چهارمحال و بختیاری': 'CHB', 'چهار محال بختیاری': 'CHB', 'خراسان جنوبی': 'SKH',
      'خراسان رضوی': 'RKH', 'خراسان شمالی': 'NKH', 'خوزستان': 'KHZ', 'زنجان': 'ZJN',
      'سمنان': 'SMN', 'سیستان و بلوچستان': 'SBN', 'سیستان بلوچستان': 'SBN', 'فارس': 'FRS',
      'قزوین': 'GZN', 'قم': 'QHM', 'کردستان': 'KRD', 'کرمان': 'KRN', 'کرمانشاه': 'KRH',
      'کهگیلویه و بویراحمد': 'KBH', 'کهگیلویه و بویر احمد': 'KBH', 'گلستان': 'GLS',
      'گیلان': 'GIL', 'لرستان': 'LRS', 'مازندران': 'MZND', 'مرکزی': 'MKZ',
      'هرمزگان': 'HRZ', 'همدان': 'HDN', 'یزد': 'YZD'
    };

    // Tapin state ID to province code map
    var tapinStateIdToCode = {
      '1': 'THR', '2': 'GIL', '3': 'EAZ', '4': 'KHZ', '5': 'FRS', '6': 'ESF',
      '7': 'RKH', '8': 'GZN', '9': 'SMN', '10': 'QHM', '11': 'MKZ', '12': 'ZJN',
      '13': 'MZND', '14': 'GLS', '15': 'ADL', '16': 'WAZ', '17': 'HDN', '18': 'KRD',
      '19': 'KRH', '20': 'LRS', '21': 'BHR', '22': 'KRN', '23': 'HRZ', '24': 'CHB',
      '25': 'YZD', '26': 'SBN', '27': 'ILM', '28': 'KBH', '29': 'NKH', '30': 'SKH',
      '31': 'ABZ'
    };

    // ---- Step 1 Logic (Province / City) ----
    $prov.on('change', function () {
      var scode = $(this).val();
      var provText = $(this).find('option:selected').text().trim();
      $city.empty().append('<option value="">انتخاب کنید</option>');

      if (!scode) {
        $city.prop('disabled', true).trigger('dkca:update');
        checkStep1();
        return;
      }

      var tapinMap = (typeof dakhlCartData !== 'undefined' && dakhlCartData.tapinCities) ? dakhlCartData.tapinCities : {};
      var foundCities = null;

      // 1. Check Tapin cities by state ID (e.g. "4" for Khuzestan)
      if (tapinMap && tapinMap[scode]) {
        foundCities = tapinMap[scode];
      }

      // 2. Check window.dakhlIranCities by scode
      var citiesData = window.dakhlIranCities || dakhlIranCities || {};
      if (!foundCities && citiesData[scode]) {
        foundCities = citiesData[scode];
      }

      // 3. Check by Tapin state ID to code mapping
      if (!foundCities && tapinStateIdToCode[scode] && citiesData[tapinStateIdToCode[scode]]) {
        foundCities = citiesData[tapinStateIdToCode[scode]];
      }

      // 4. Check by Persian province name
      if (!foundCities && provText) {
        var altCode = dakhlProvMap[provText];
        if (altCode && citiesData[altCode]) {
          foundCities = citiesData[altCode];
        }
      }

      function populateCityOptions(cities) {
        $city.empty().append('<option value="">انتخاب کنید</option>');
        if (Array.isArray(cities)) {
          for (var i = 0; i < cities.length; i++) {
            var cName = cities[i];
            $city.append('<option value="' + cName + '" data-name="' + cName + '">' + cName + '</option>');
          }
        } else if (typeof cities === 'object' && cities !== null) {
          $.each(cities, function (cId, cName) {
            $city.append('<option value="' + cId + '" data-name="' + cName + '">' + cName + '</option>');
          });
        }
        $city.prop('disabled', false).trigger('dkca:update').trigger('dkca:cities_loaded');
        checkStep1();
      }

      if (foundCities) {
        populateCityOptions(foundCities);
      } else {
        // Fallback to AJAX
        $city.empty().append('<option value="">در حال بارگذاری...</option>').prop('disabled', true).trigger('dkca:update');
        var ajaxUrl = (typeof dakhlCartData !== 'undefined' && dakhlCartData.ajaxUrl) ? dakhlCartData.ajaxUrl : '/wp-admin/admin-ajax.php';

        $.ajax({
          url: ajaxUrl,
          type: 'POST',
          data: {
            action: 'dakhl_get_cities',
            state_id: scode
          },
          success: function (res) {
            if (res.success && res.data && res.data.cities && res.data.cities.length > 0) {
              $city.empty().append('<option value="">انتخاب کنید</option>');
              for (var i = 0; i < res.data.cities.length; i++) {
                var c = res.data.cities[i];
                $city.append('<option value="' + c.id + '" data-name="' + c.name + '">' + c.name + '</option>');
              }
              $city.prop('disabled', false).trigger('dkca:update').trigger('dkca:cities_loaded');
              checkStep1();
            } else {
              // Fallback to mahdiy_load_cities
              $.post(ajaxUrl, { action: 'mahdiy_load_cities', state_id: scode }, function(htmlRes) {
                if (htmlRes && htmlRes.indexOf('<option') !== -1) {
                  $city.html(htmlRes);
                  $city.find('option:first').text('انتخاب کنید').val('');
                  $city.find('option').each(function() {
                    $(this).attr('data-name', $(this).text().trim());
                  });
                  $city.prop('disabled', false).trigger('dkca:update').trigger('dkca:cities_loaded');
                } else {
                  $city.empty().append('<option value="">انتخاب کنید</option>').prop('disabled', true).trigger('dkca:update');
                }
                checkStep1();
              }).fail(function() {
                $city.empty().append('<option value="">انتخاب کنید</option>').prop('disabled', true).trigger('dkca:update');
                checkStep1();
              });
            }
          },
          error: function () {
            $.post(ajaxUrl, { action: 'mahdiy_load_cities', state_id: scode }, function(htmlRes) {
              if (htmlRes && htmlRes.indexOf('<option') !== -1) {
                $city.html(htmlRes);
                $city.find('option:first').text('انتخاب کنید').val('');
                $city.find('option').each(function() {
                  $(this).attr('data-name', $(this).text().trim());
                });
                $city.prop('disabled', false).trigger('dkca:update').trigger('dkca:cities_loaded');
              } else {
                $city.empty().append('<option value="">انتخاب کنید</option>').prop('disabled', true).trigger('dkca:update');
              }
              checkStep1();
            }).fail(function() {
              $city.empty().append('<option value="">انتخاب کنید</option>').prop('disabled', true).trigger('dkca:update');
              checkStep1();
            });
          }
        });
      }
    });

    $city.on('change', checkStep1);

    function checkStep1() {
      if ($prov.val() && $city.val()) {
        $btnStep1Next.prop('disabled', false);
      } else {
        $btnStep1Next.prop('disabled', true);
      }
    }

    function toEnglishDigits(str) {
      if(!str) return str;
      var persianNumbers = [/۰/g, /۱/g, /۲/g, /۳/g, /۴/g, /۵/g, /۶/g, /۷/g, /۸/g, /۹/g];
      var arabicNumbers  = [/٠/g, /١/g, /٢/g, /٣/g, /٤/g, /٥/g, /٦/g, /٧/g, /٨/g, /٩/g];
      for(var i=0; i<10; i++) {
        str = str.replace(persianNumbers[i], i).replace(arabicNumbers[i], i);
      }
      return str;
    }

    $btnStep1Next.on('click', function () {
      $step1.hide();
      $step2.show();
      $modal.find('.dkca-modal-box').removeClass('dkca-is-step-1').addClass('dkca-is-step-2');
      $btnBack.show();
      $modalTitle.text('تکمیل جزئیات آدرس');
      // Set defaults for inputs if user is logged in
      if (dakhlCartData.savedAddr && dakhlCartData.savedAddr.first_name) {
         if(!$fName.val()) $fName.val(dakhlCartData.savedAddr.first_name);
         if(!$lName.val()) $lName.val(dakhlCartData.savedAddr.last_name);
      }
      
      // Force Address Prefix
      var provText = $prov.find('option:selected').text();
      var cityText = $city.find('option:selected').text() || $city.val();
      var prefix = provText + '، ' + cityText + '، ';
      var currentAddr = $fAddress.val() || '';
      
      if(currentAddr.indexOf(prefix) !== 0) {
          if (!$btnStep2Submit.attr('data-edit-index')) {
             $fAddress.val(prefix);
          } else {
             var parts = currentAddr.split('،');
             if(parts.length >= 3) {
                 parts.shift();
                 parts.shift();
                 var remaining = parts.join('،').trim();
                 if(remaining.startsWith(' ')) remaining = remaining.substring(1);
                 $fAddress.val(prefix + remaining);
             } else {
                 $fAddress.val(prefix);
             }
          }
      }
      $fAddress.data('prefix', prefix);
      $fAddress.data('lastValid', $fAddress.val());
    });

    $btnBack.on('click', function () {
      $step2.hide();
      $step1.show();
      $modal.find('.dkca-modal-box').removeClass('dkca-is-step-2').addClass('dkca-is-step-1');
      $btnBack.hide();
      $modalTitle.text('افزودن آدرس پستی');
    });

    // ---- Step 2 Logic & Validation ----
    function showError($el, msg) {
        $el.css('border-color', 'red');
        var $target = $el;
        if($el.parent().hasClass('dkca-input-counter-wrap')) {
            $target = $el.parent();
        }
        if($target.siblings('.dkca-error').length === 0) {
            $target.after('<span class="dkca-error" style="color:red; font-size:11px; display:block; margin-top:5px;">'+msg+'</span>');
        } else {
            $target.siblings('.dkca-error').text(msg);
        }
    }
    
    function clearError($el) {
        $el.css('border-color', '');
        var $target = $el;
        if($el.parent().hasClass('dkca-input-counter-wrap')) {
            $target = $el.parent();
        }
        $target.siblings('.dkca-error').remove();
    }
    
    function validateRequired($el) {
        if(!$el.val().trim()) {
            showError($el, 'این فیلد نمی‌تواند خالی باشد');
            return false;
        } else {
            clearError($el);
            return true;
        }
    }

    function validatePersianInput($el) {
      if(!validateRequired($el)) return false;
      var val = $el.val().trim();
      if (!isPersianAlphabet(val)) {
        showError($el, 'لطفا از حروف فارسی استفاده کنید');
        return false;
      } else {
        clearError($el);
        return true;
      }
    }

    function isValidIranianNationalCode(input) {
      var enInput = toEnglishDigits(input);
      if (!/^\d{10}$/.test(enInput)) return false;
      var check = +enInput[9];
      var sum = enInput.split('').slice(0, 9).reduce(function(acc, x, i) { return acc + x * (10 - i); }, 0) % 11;
      return sum < 2 ? check === sum : check + sum === 11;
    }

    function isFieldReq(camelCaseKey, snakeCaseKey, defaultVal) {
      if (typeof dakhlCartData !== 'undefined' && typeof dakhlCartData[camelCaseKey] !== 'undefined') {
        return dakhlCartData[camelCaseKey] === true || dakhlCartData[camelCaseKey] === '1';
      }
      if (typeof dakhl_params !== 'undefined' && typeof dakhl_params[snakeCaseKey] !== 'undefined') {
        return dakhl_params[snakeCaseKey] === '1' || dakhl_params[snakeCaseKey] === true;
      }
      return defaultVal;
    }

    function isFieldEnabled(camelCaseKey, snakeCaseKey, defaultVal) {
      if (typeof dakhlCartData !== 'undefined' && typeof dakhlCartData[camelCaseKey] !== 'undefined') {
        return dakhlCartData[camelCaseKey] === true || dakhlCartData[camelCaseKey] === '1';
      }
      if (typeof dakhl_params !== 'undefined' && typeof dakhl_params[snakeCaseKey] !== 'undefined') {
        return dakhl_params[snakeCaseKey] === '1' || dakhl_params[snakeCaseKey] === true;
      }
      return defaultVal;
    }

    function isNationalCodeEnabled() { return isFieldEnabled('nationalCodeEnable', 'national_code_enable', true); }
    function isPlaqueEnabled() { return isFieldEnabled('plaqueEnable', 'plaque_enable', true); }
    function isUnitEnabled() { return isFieldEnabled('unitEnable', 'unit_enable', true); }

    function isPostcodeRequired() { return isFieldReq('postcodeRequired', 'postcode_required', true); }
    function isNationalCodeRequired() { return isFieldReq('nationalCodeRequired', 'national_code_required', true); }
    function isPlaqueRequired() { return isFieldReq('plaqueRequired', 'plaque_required', true); }
    function isUnitRequired() { return isFieldReq('unitRequired', 'unit_required', false); }
    function isAddressRequired() { return isFieldReq('addressRequired', 'address_required', true); }
    function isNameRequired() { return isFieldReq('nameRequired', 'name_required', true); }

    $fName.on('input blur', function(){
      if (isNameRequired() || $(this).val().trim()) {
        validatePersianInput($(this));
      } else {
        clearError($(this));
      }
      checkStep2();
    });

    $lName.on('input blur', function(){
      if (isNameRequired() || $(this).val().trim()) {
        validatePersianInput($(this));
      } else {
        clearError($(this));
      }
      checkStep2();
    });

    $('#dkca-recipient-name').on('input blur', function(){ validatePersianInput($(this)); checkStep2(); });
    
    $plaque.on('input blur', function(){
      if (!isPlaqueEnabled()) {
        clearError($(this));
        checkStep2();
        return;
      }
      if (isPlaqueRequired() || $(this).val().trim()) {
        validateRequired($(this));
      } else {
        clearError($(this));
      }
      checkStep2();
    });

    $('#dkca-unit').on('input blur', function(){
      if (!isUnitEnabled()) {
        clearError($(this));
        checkStep2();
        return;
      }
      if (isUnitRequired() && !$(this).val().trim()) {
        showError($(this), 'شماره واحد الزامی است');
      } else {
        clearError($(this));
      }
      checkStep2();
    });

    // National Code Validation
    $nationalCode.on('input blur', function (e) {
      if (!isNationalCodeEnabled()) {
        clearError($(this));
        checkStep2();
        return;
      }
      var raw = $(this).val().trim();
      var len = raw.length;
      if ($natCounter.length) {
        $natCounter.text(toPersianDigits(len) + '/۱۰');
      }
      var req = isNationalCodeRequired();
      if(e.type === 'blur' || len === 10) {
        if(!raw) {
          if (req) {
            showError($(this), 'کد ملی خریدار الزامی است');
          } else {
            clearError($(this));
          }
        } else if(!$chkForeign.is(':checked')) {
          if(!isValidIranianNationalCode(raw)) {
            showError($(this), 'کد ملی وارد شده نامعتبر است');
          } else {
            clearError($(this));
          }
        } else {
          clearError($(this));
        }
      } else {
        clearError($(this));
      }
      checkStep2();
    });

    // Address prefix enforcement & validation
    $fAddress.on('input blur', function() {
        var prefix = $(this).data('prefix') || '';
        var val = $(this).val();
        
        if (val.indexOf(prefix) !== 0) {
            $(this).val($(this).data('lastValid') || prefix);
        } else {
            $(this).data('lastValid', val);
        }
        
        if (isAddressRequired()) {
            if($(this).val().trim() === prefix.trim() || !$(this).val().trim()) {
                showError($(this), 'ادامه آدرس دقیق را وارد کنید');
            } else {
                clearError($(this));
            }
        } else {
            clearError($(this));
        }
        checkStep2();
    });

    // Postcode Validation
    $postcode.on('input blur', function(e) {
      var val = $(this).val().trim();
      var enVal = toEnglishDigits(val);
      var err = '';
      var req = isPostcodeRequired();

      if(e.type === 'blur' || enVal.length === 10) {
          if(!enVal) {
            if (req) {
              err = 'کد پستی نمی‌تواند خالی باشد';
            }
          } else if(!/^\d{10}$/.test(enVal)) {
            err = 'کد پستی باید دقیقاً ۱۰ رقم عدد باشد';
          } else {
            var first5 = enVal.substring(0, 5);
            if(first5.includes('0') || first5.includes('2')) {
                err = 'پنج رقم اول کد پستی نمی‌تواند شامل ۰ یا ۲ باشد';
            }
          }
          if(err) {
            showError($(this), err);
          } else {
            clearError($(this));
          }
      } else {
          clearError($(this));
      }
      checkStep2();
    });

    // Checkboxes toggle
    $chkForeign.on('change', function () {
      if ($(this).is(':checked')) {
        $natContainer.removeClass('dkca-nat-single').addClass('dkca-nat-split');
        $fidaField.show();
        clearError($nationalCode); // Clear previous errors
      } else {
        $natContainer.removeClass('dkca-nat-split').addClass('dkca-nat-single');
        $fidaField.hide();
        $('#dkca-fida-code').val('');
        $nationalCode.trigger('blur');
      }
      checkStep2();
    });

    $chkOtherRec.on('change', function () {
      if ($(this).is(':checked')) {
        $recFields.show();
      } else {
        $recFields.hide();
        $('#dkca-recipient-name, #dkca-recipient-mobile').val('');
        clearError($('#dkca-recipient-name'));
        clearError($('#dkca-recipient-mobile'));
      }
      checkStep2();
    });

    $('#dkca-recipient-mobile').on('input blur', function(e) { 
        var val = $(this).val().trim();
        var enVal = toEnglishDigits(val);
        if(e.type === 'blur' || enVal.length >= 10) {
            if(!enVal) showError($(this), 'موبایل گیرنده الزامی است');
            else if(!/^\d{10,11}$/.test(enVal)) showError($(this), 'موبایل نامعتبر است');
            else clearError($(this));
        } else {
            clearError($(this));
        }
        checkStep2(); 
    });
    
    $('#dkca-fida-code').on('input blur', function(e) { 
        if(e.type === 'blur') validateRequired($(this));
        else clearError($(this));
        checkStep2(); 
    });

    function checkStep2() {
      var ok = true;
      
      // Name check
      if (isNameRequired()) {
        if (!$fName.val().trim() || !isPersianAlphabet($fName.val().trim())) ok = false;
        if (!$lName.val().trim() || !isPersianAlphabet($lName.val().trim())) ok = false;
      } else {
        if ($fName.val().trim() && !isPersianAlphabet($fName.val().trim())) ok = false;
        if ($lName.val().trim() && !isPersianAlphabet($lName.val().trim())) ok = false;
      }

      // Plaque check
      if (isPlaqueEnabled() && isPlaqueRequired()) {
        if (!$plaque.length || !$plaque.val().trim()) ok = false;
      }

      // Unit check
      if (isUnitEnabled() && isUnitRequired()) {
        if (!$('#dkca-unit').length || !$('#dkca-unit').val().trim()) ok = false;
      }
      
      // Address check
      var prefix = $fAddress.data('prefix') || '';
      if (isAddressRequired()) {
        if ($fAddress.val().trim() === prefix.trim() || !$fAddress.val().trim()) ok = false;
      }

      // National Code check
      if (isNationalCodeEnabled()) {
        var ncRaw = $nationalCode.length ? $nationalCode.val().trim() : '';
        var natReq = isNationalCodeRequired();
        if (natReq) {
          if (!$chkForeign.is(':checked')) {
              if (!isValidIranianNationalCode(ncRaw)) ok = false;
          } else {
              if (!ncRaw) ok = false;
              if (!$('#dkca-fida-code').val().trim()) ok = false;
          }
        } else {
          if (ncRaw) {
            if (!$chkForeign.is(':checked')) {
              if (!isValidIranianNationalCode(ncRaw)) ok = false;
            } else {
              if (!$('#dkca-fida-code').val().trim()) ok = false;
            }
          }
        }
      }

      // Postcode check
      var pcRaw = $postcode.val().trim();
      var enPcRaw = toEnglishDigits(pcRaw);
      var req = isPostcodeRequired();
      if (req) {
        if (!/^\d{10}$/.test(enPcRaw)) ok = false;
        else {
            var first5 = enPcRaw.substring(0, 5);
            if(first5.includes('0') || first5.includes('2')) ok = false;
        }
      } else {
        if (enPcRaw) {
          if (!/^\d{10}$/.test(enPcRaw)) ok = false;
          else {
              var first5 = enPcRaw.substring(0, 5);
              if(first5.includes('0') || first5.includes('2')) ok = false;
          }
        }
      }

      if ($chkOtherRec.is(':checked')) {
        var rn = $('#dkca-recipient-name').val().trim();
        if (!rn || !isPersianAlphabet(rn)) ok = false;
        var rm = $('#dkca-recipient-mobile').val().trim();
        if (toEnglishDigits(rm).length < 10) ok = false;
      }

      $btnStep2Submit.prop('disabled', !ok);
    }

    // Submit Address via AJAX
    $btnStep2Submit.on('click', function () {
      var data = {
        action: 'dakhl_save_cart_address',
        state: $prov.val(),
        city: $city.val(),
        city_name: $city.find('option:selected').text().trim() || $city.val(),
        first_name: $fName.val(),
        last_name: $lName.val(),
        full_address: $fAddress.val(),
        postcode: $postcode.val(),
        national_code: $nationalCode.length ? $nationalCode.val() : '',
        fida_code: $('#dkca-fida-code').length ? $('#dkca-fida-code').val() : '',
        plaque: $plaque.length ? $plaque.val() : '',
        unit: $('#dkca-unit').length ? $('#dkca-unit').val() : '',
        is_foreign: ($chkForeign.length && $chkForeign.is(':checked')) ? 'true' : 'false',
        other_recipient: ($chkOtherRec.length && $chkOtherRec.is(':checked')) ? 'true' : 'false',
        recipient_name: $('#dkca-recipient-name').length ? $('#dkca-recipient-name').val() : '',
        recipient_mobile: $('#dkca-recipient-mobile').length ? $('#dkca-recipient-mobile').val() : '',
      };

      var editIndex = $btnStep2Submit.attr('data-edit-index');
      if (editIndex !== undefined && editIndex !== false) {
          data.edit_index = editIndex;
      }

      var $btn = $(this);
      $btn.text('در حال ثبت...').prop('disabled', true);

      $.ajax({
        url: dakhlCartData.ajaxUrl,
        type: 'POST',
        data: data,
        success: function (res) {
          if (res.success) {
            closeModal();
            
            // 1. Update Center Box Manually
            var addr = res.data.data;
            if (addr) {
                var fullAddr = addr.full_address || '';
                if (addr.plaque) fullAddr += '، پلاک ' + ('' + addr.plaque).replace(/[0-9]/g, c => String.fromCharCode(c.charCodeAt(0) + 1728));
                if (addr.unit) fullAddr += '، واحد ' + ('' + addr.unit).replace(/[0-9]/g, c => String.fromCharCode(c.charCodeAt(0) + 1728));
                $('#dkca-disp-address').text(fullAddr);
                
                var rec = (addr.first_name || '') + ' ' + (addr.last_name || '');
                if (addr.other_recipient === 'true' || addr.other_recipient === true) {
                  rec = addr.recipient_name || rec;
                }
                $('#dkca-disp-recipient').text('گیرنده: ' + rec);
            }
            
            $('#dkca-addr-empty').hide();
            $('#dkca-addr-filled').show();
            
            // 2. Update Shipping Methods
            if (res.data && res.data.shipping_html) {
                $('#dkca-ship-methods-list').html(res.data.shipping_html).show();
            }

            // Update Address List Modal content
            if (res.data && res.data.address_list_html) {
                $('.dkcal-saved-list').html(res.data.address_list_html);
            }

            // 3. Trigger WC cart update for sidebar and session totals
            $(document.body).trigger('wc_update_cart');
            
            $btn.text('تایید و ادامه').prop('disabled', false);
          } else {
            alert(res.data.message || 'خطا در ثبت آدرس');
            $btn.text('تایید و ادامه').prop('disabled', false);
          }
        },
        error: function () {
          alert('ارتباط با سرور برقرار نشد.');
          $btn.text('تایید و ادامه').prop('disabled', false);
        }
      });
    });

    /* -------------------------------------------------------------------------- */
    /* 2. Three-Step Wizard Navigation
    /* -------------------------------------------------------------------------- */
    // Helper to change URL silently
    function updateUrl(stepStr) {
      if (window.history && window.history.pushState) {
        var newurl = dakhlCartData.cartUrl; // default
        var checkoutBase = dakhlCartData.checkoutUrl.replace(/\/?$/, '/');
        
        if (stepStr === 'shipping') {
            newurl = checkoutBase + 'shipping/';
        } else if (stepStr === 'payment') {
            newurl = checkoutBase + 'payment/';
        }
        window.history.pushState({path:newurl}, '', newurl);
      }
    }

    // Ensure all modals are direct children of body so their z-index isn't trapped
    $('.dakhl-modal, .dakhl-unified-modal-overlay').each(function() {
        if ($(this).parent()[0] !== document.body) {
            $(this).appendTo('body');
        }
    });

    // Helper to set Body Classes and Stepper State
    function setWizardStepClasses(step) {
        var isVirtual = (typeof dakhlCartData !== 'undefined' && dakhlCartData.needsShipping === false);
        if (isVirtual && step === 2) {
            step = 3;
        }

        $('body').removeClass('dkc-step-1 dkc-step-2 dkc-step-3 dkc-addr-empty dkc-addr-filled dkc-time-empty dkc-time-filled');
        $('body').addClass('dkc-step-' + step);
        
        if (step === 1) {
            $('#dkprog-step1').addClass('active').removeClass('completed');
            $('#dkprog-line1').removeClass('active');
            $('#dkprog-step2').removeClass('active completed');
            $('#dkprog-line2').removeClass('active');
            $('#dkprog-step3').removeClass('active completed');
        } else if (step === 2) {
            $('#dkprog-step1').removeClass('active').addClass('completed');
            $('#dkprog-line1').addClass('active');
            $('#dkprog-step2').addClass('active').removeClass('completed');
            $('#dkprog-line2').removeClass('active');
            $('#dkprog-step3').removeClass('active completed');

            var addrFilled = $('#dkca-addr-filled');
            var isAddrFilledVisible = addrFilled.length > 0 && addrFilled[0].style.display !== 'none';
            if ( !isAddrFilledVisible ) {
                $('body').addClass('dkc-addr-empty');
            } else {
                $('body').addClass('dkc-addr-filled');
            }
        } else if (step === 3) {
            $('#dkprog-step1').removeClass('active').addClass('completed');
            $('#dkprog-line1').addClass('active');
            $('#dkprog-step2').removeClass('active').addClass('completed');
            $('#dkprog-line2').addClass('active');
            $('#dkprog-step3').addClass('active').removeClass('completed');
        }
    }

    // Stepper Direct Navigation (Back)
    $(document).on('click', '#dkprog-step1', function() {
        if ($('body').hasClass('dkc-step-2') || $('body').hasClass('dkc-step-3')) {
            $('#dkc-state-address, #dkc-state-payment').hide();
            $('#dkc-state-cart').fadeIn(300);
            setWizardStepClasses(1);
            updateUrl('cart');
        }
    });

    function refreshShippingMethods() {
      var ajaxUrl = (typeof dakhlCartData !== 'undefined' && dakhlCartData.ajaxUrl) ? dakhlCartData.ajaxUrl : '/wp-admin/admin-ajax.php';
      $.ajax({
        url: ajaxUrl,
        type: 'POST',
        data: {
          action: 'dakhl_get_shipping_methods'
        },
        success: function(res) {
          if (res && res.success && res.data && res.data.shipping_html) {
            $('#dkca-ship-methods-list').html(res.data.shipping_html).show();
          }
        }
      });
    }

    $(document).on('click', '#dkprog-step2', function() {
        if ($('body').hasClass('dkc-step-3')) {
            $('#dkc-state-payment, #dkc-state-cart').hide();
            $('#dkc-state-address').fadeIn(300);
            setWizardStepClasses(2);
            updateUrl('shipping');
            refreshShippingMethods();
        }
    });

    // State 1 -> State 2 (or State 3 if no shipping needed)
    $(document).on('click', '#dkc-proceed', function() {
      if (typeof dakhlCartData !== 'undefined' && dakhlCartData.needsShipping === false) {
        $('#dkc-state-cart, #dkc-state-address').hide();
        $('#dkc-state-payment').fadeIn(300);
        setWizardStepClasses(3);
        updateUrl('payment');
        return;
      }
      $('#dkc-state-cart').hide();
      $('#dkc-state-address').fadeIn(300);
      setWizardStepClasses(2);
      updateUrl('shipping');
      refreshShippingMethods();
    });

    // Handle initialization based on URL query param (legacy support)
    function initWizardState() {
      if (!$('#dkc-proceed').length) return; // Only run on cart page
      var isVirtual = (typeof dakhlCartData !== 'undefined' && dakhlCartData.needsShipping === false);
      var urlParams = new URLSearchParams(window.location.search);
      var step = urlParams.get('step');
      var isShippingUrl = (step === 'shipping' || window.location.pathname.indexOf('/checkout/shipping') !== -1);
      var isPaymentUrl  = (step === 'payment' || window.location.pathname.indexOf('/checkout/payment') !== -1 || sessionStorage.getItem('dakhl_checkout_step') === 'payment');

      if (sessionStorage.getItem('dakhl_checkout_step') === 'payment') {
        sessionStorage.removeItem('dakhl_checkout_step');
      }

      if (isVirtual) {
        if (isShippingUrl || isPaymentUrl) {
          $('#dkc-state-cart, #dkc-state-address').hide();
          $('#dkc-state-payment').show();
          setWizardStepClasses(3);
          updateUrl('payment');
        } else {
          setWizardStepClasses(1);
        }
        return;
      }

      setWizardStepClasses(1); // default
      if (isShippingUrl) {
        setTimeout(function(){ $('#dkc-proceed').trigger('click'); }, 50);
      } else if (isPaymentUrl) {
        setTimeout(function(){ 
          $('#dkc-proceed').trigger('click'); 
          setTimeout(function() { $('#dkc-proceed-to-payment').trigger('click'); }, 50);
        }, 50);
      }
    }
    initWizardState();

    // Watch for cart updates to re-apply the state (WC refreshes HTML)
    $(document).on('updated_cart_totals', function() {
        var isVirtual = (typeof dakhlCartData !== 'undefined' && dakhlCartData.needsShipping === false);
        var step = 1;
        if (window.location.pathname.indexOf('/checkout/shipping') !== -1 || window.location.search.indexOf('step=shipping') !== -1) {
            step = isVirtual ? 3 : 2;
        }
        if (window.location.pathname.indexOf('/checkout/payment') !== -1 || window.location.search.indexOf('step=payment') !== -1) {
            step = 3;
        }
        setWizardStepClasses(step);
    });

    // Custom Elegant Checkout Alert Modal (replacing native browser alert)
    function showDakhlAlertModal(message, type) {
      $('#dkc-custom-alert-modal').remove();

      var isWallet = (type === 'wallet' || (message && (message.indexOf('کیف پول') !== -1 || message.indexOf('موجودی') !== -1)));
      var title = isWallet ? 'کسری موجودی کیف پول' : 'توجه';
      var iconSvg = isWallet 
        ? '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4z"/></svg>'
        : '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
      
      var iconBg = isWallet ? '#eff6ff' : '#fff1f2';
      var iconColor = isWallet ? '#021959' : '#ef394e';
      var walletUrl = (typeof dakhlCartData !== 'undefined' && dakhlCartData.walletUrl) ? dakhlCartData.walletUrl : '/my-account/wallet/';

      var actionsHtml = '';
      if (isWallet) {
        actionsHtml = 
          '<div style="display: flex; gap: 10px; justify-content: center; width: 100%; margin-top: 22px;">' +
            '<a href="' + walletUrl + '" target="_blank" style="flex: 1; padding: 12px 18px; background: #021959; color: #ffffff !important; border-radius: 12px; font-weight: 700; font-size: 13.5px; text-decoration: none; text-align: center; box-shadow: 0 4px 14px rgba(2, 25, 89, 0.25); display: inline-flex; align-items: center; justify-content: center; gap: 6px;">' +
              '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>' +
              '<span>شارژ آنلاین کیف پول</span>' +
            '</a>' +
            '<button type="button" class="dkc-alert-modal-close" style="flex: 1; padding: 12px 18px; background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0; border-radius: 12px; font-weight: 700; font-size: 13.5px; cursor: pointer;">تغییر روش پرداخت</button>' +
          '</div>';
      } else {
        actionsHtml = 
          '<div style="display: flex; justify-content: center; width: 100%; margin-top: 22px;">' +
            '<button type="button" class="dkc-alert-modal-close" style="width: 100%; padding: 12px 24px; background: #ef394e; color: #ffffff; border: none; border-radius: 12px; font-weight: 700; font-size: 14px; cursor: pointer; box-shadow: 0 4px 14px rgba(239, 57, 78, 0.25);">متوجه شدم</button>' +
          '</div>';
      }

      var modalHtml = 
        '<div class="dkca-modal dkca-show" id="dkc-custom-alert-modal" aria-hidden="false" style="display: flex; position: fixed; inset: 0; z-index: 9999999; align-items: center; justify-content: center;">' +
          '<div class="dkca-modal-overlay dkc-alert-modal-close" style="position: absolute; inset: 0; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px);"></div>' +
          '<div class="dkca-modal-box" role="dialog" aria-modal="true" dir="rtl" style="position: relative; background: #ffffff; border-radius: 24px; padding: 30px 24px 26px; width: 100%; max-width: 440px; margin: 0 16px; z-index: 1; text-align: center; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 1px solid rgba(226, 232, 240, 0.8);">' +
            '<div style="width: 62px; height: 62px; margin: 0 auto 16px; border-radius: 18px; display: flex; align-items: center; justify-content: center; background: ' + iconBg + '; color: ' + iconColor + '; border: 1px solid ' + (isWallet ? '#dbeafe' : '#ffe4e6') + ';">' +
              iconSvg +
            '</div>' +
            '<h3 style="font-size: 18px; font-weight: 800; color: #0f172a; margin: 0 0 10px 0;">' + title + '</h3>' +
            '<div style="font-size: 13.5px; color: #475569; line-height: 1.85; margin: 0 auto; max-width: 360px;">' + message + '</div>' +
            actionsHtml +
          '</div>' +
        '</div>';

      $('body').append(modalHtml);
    }

    $(document).on('click', '.dkc-alert-modal-close', function(e) {
      e.preventDefault();
      $('#dkc-custom-alert-modal').fadeOut(200, function() { $(this).remove(); });
    });

    $(document).on('keydown', function(e) {
      if (e.key === 'Escape' && $('#dkc-custom-alert-modal').length) {
        $('#dkc-custom-alert-modal').fadeOut(200, function() { $(this).remove(); });
      }
    });

    // State 2 -> State 3
    $(document).on('click', '#dkc-proceed-to-payment', function() {
      // Must have address & shipping & time if applicable
      var addrFilled = $('#dkca-addr-filled');
      if ( addrFilled.length === 0 || addrFilled[0].style.display === 'none' ) {
        showDakhlAlertModal('لطفاً ابتدا آدرس تحویل سفارش خود را ثبت یا انتخاب کنید.');
        return;
      }

      var hasRates = $('.dkca-ship-method-card').length > 0;
      if ( hasRates && !$('.dkca-ship-method-card.active').length ) {
          showDakhlAlertModal('لطفاً روش و شیوه ارسال سفارش را انتخاب کنید.');
          return;
      }
      
      $('#dkc-state-address').hide();
      $('#dkc-state-payment').fadeIn(300);

      // Setup Payment Sidebar Box
      setWizardStepClasses(3);
      updateUrl('payment');
    });

    // State 3 -> Submit WooCommerce Order
    $(document).on('click', '#dkc-pay-now, #dkc-submit-order', function(e) {
      e.preventDefault();
      var $btn = $(this);
      
      // Enforce Login at Payment Step
      var isSmsAuthEnabled = !window.dakhl_params || window.dakhl_params.auth_enable_sms === undefined || window.dakhl_params.auth_enable_sms === '1' || window.dakhl_params.auth_enable_sms === true || window.dakhl_params.auth_enable_sms === 1;
      var isLoggedIn = document.body.classList.contains('logged-in') || (window.dakhl_params && window.dakhl_params.is_user_logged_in);
      if (isSmsAuthEnabled && !isLoggedIn) {
          sessionStorage.setItem('dakhl_checkout_step', 'payment');
          if (typeof window.dakhlOpenAuthModal === 'function') {
              window.dakhlOpenAuthModal();
          } else {
              var modal = document.getElementById('dakhl-auth-modal');
              if (modal) {
                  modal.style.display = 'flex';
                  void modal.offsetWidth;
                  modal.classList.add('show');
                  document.body.style.overflow = 'hidden';
              }
          }
          return false;
      }

      var originalBtnText = $btn.text().trim() || 'پرداخت';
      var gw = $('input[name="payment_gateway"]:checked').val() || 'zarinpal';
      
      $btn.text('در حال انتقال به درگاه...').prop('disabled', true);
      
      $.ajax({
          url: dakhlCartData.ajaxUrl,
          type: 'POST',
          data: {
              action: 'dakhl_submit_order',
              payment_method: gw
          },
          success: function(res) {
              if (res.data && res.data.require_login) {
                  sessionStorage.setItem('dakhl_checkout_step', 'payment');
                  if (typeof window.dakhlOpenAuthModal === 'function') {
                      window.dakhlOpenAuthModal();
                  } else {
                      var modal = document.getElementById('dakhl-auth-modal');
                      if (modal) {
                          modal.style.display = 'flex';
                          void modal.offsetWidth;
                          modal.classList.add('show');
                          document.body.style.overflow = 'hidden';
                      }
                  }
                  $btn.text(originalBtnText).prop('disabled', false);
                  return;
              }
              if (res.result === 'success' && res.redirect) {
                  window.location.href = res.redirect;
              } else if (res.success && res.data && res.data.redirect) {
                  window.location.href = res.data.redirect;
              } else {
                  var rawMsg = res.messages || (res.data ? res.data.message : 'خطا در ثبت سفارش');
                  var tempDiv = document.createElement('div');
                  tempDiv.innerHTML = rawMsg;
                  var cleanMsg = (tempDiv.textContent || tempDiv.innerText || rawMsg).trim();
                  showDakhlAlertModal(cleanMsg || 'خطا در ثبت سفارش.');
                  $btn.text(originalBtnText).prop('disabled', false);
              }
          },
          error: function() {
              showDakhlAlertModal('خطا در برقراری ارتباط با سرور. لطفاً دوباره تلاش کنید.');
              $btn.text(originalBtnText).prop('disabled', false);
          }
      });
    });

    // Helper to convert English number to Persian
    function toPersianDigit(n) {
      var fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
      return ('' + n).replace(/[0-9]/g, function(w) { return fa[+w]; });
    }

    // Single In-Place AJAX Cart Item Stepper (Plus, Minus & Trash)
    var isCartUpdating = false;

    function updateCartItemAjax($capsule, newQty) {
      if (isCartUpdating) return;
      isCartUpdating = true;

      var cartItemKey = $capsule.data('cart-item-key') || $capsule.closest('.dkc-item').data('cart-item-key');
      var $item = $capsule.closest('.dkc-item');
      var $num = $capsule.find('.dkc-stepper-num');
      var $minusBtn = $capsule.find('.dkc-stepper-minus');
      var oldQtyText = $num.text();

      // Show micro-loader in capsule
      $capsule.addClass('loading');
      $num.html('<span class="dkc-stepper-spinner"></span>');

      var ajaxUrl = (typeof dakhlCartData !== 'undefined' && dakhlCartData.ajaxUrl) ? dakhlCartData.ajaxUrl : '/wp-admin/admin-ajax.php';

      $.ajax({
        url: ajaxUrl,
        type: 'POST',
        data: {
          action: 'dakhl_ajax_update_cart_item',
          cart_item_key: cartItemKey,
          quantity: newQty
        },
        success: function(res) {
          isCartUpdating = false;
          $capsule.removeClass('loading');

          if (res.success) {
            if (newQty <= 0) {
              // Smooth removal animation
              $item.css('overflow', 'hidden').slideUp(300, function() {
                $(this).remove();
                if (res.data && res.data.is_empty) {
                  window.location.reload();
                }
              });
            } else {
              // Update quantity display
              $num.text(toPersianDigit(newQty));
              $capsule.find('input.qty').val(newQty);

              // Update Minus / Trash button icon
              if (newQty <= 1) {
                $minusBtn.addClass('is-trash').attr('aria-label', 'حذف').html('<svg class="dkc-trash-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>');
              } else {
                $minusBtn.removeClass('is-trash').attr('aria-label', 'کاهش').html('<span class="dkc-minus-icon">−</span>');
              }
            }

            // Update individual item prices if tiered or quantity discounts changed
            if (res.data && res.data.item_prices) {
              $.each(res.data.item_prices, function(key, priceHtml) {
                $('.dkc-item[data-cart-item-key="' + key + '"] .dkc-price-area').html(priceHtml);
              });
            }

            // Update Cart Totals Box
            if (res.data && res.data.cart_totals_html) {
              $('.dakhl-cart-sidebar').html(res.data.cart_totals_html);
              if (typeof setWizardStepClasses === 'function') {
                setWizardStepClasses(1);
              }
            }

            // Update Shipping Methods List (Right Box)
            if (res.data && res.data.shipping_html) {
              $('#dkca-ship-methods-list').html(res.data.shipping_html).show();
            }

            // Update Free Shipping Progress Bar
            if (res.data && res.data.free_shipping_html !== undefined) {
              if ($('.dakhl-free-shipping-progress-wrap.context-cart').length) {
                $('.dakhl-free-shipping-progress-wrap.context-cart').replaceWith(res.data.free_shipping_html);
              }
            }

            // Apply cart fragments (header badge, etc.)
            if (res.data && res.data.fragments) {
              $.each(res.data.fragments, function(key, val) {
                $(key).replaceWith(val);
              });
            }

            if (res.data && res.data.cart_count_fa !== undefined) {
              $('.dakhl-cart-count-badge').text(res.data.cart_count_fa + ' کالا');
            }

            $(document.body).trigger('wc_fragment_refresh');

            // Explicitly remove any WC notice banners if any leaked
            $('.woocommerce-message, .woocommerce-error, .woocommerce-info').remove();
          } else {
            $num.text(oldQtyText);
            alert(res.data && res.data.message ? res.data.message : 'خطا در به‌روزرسانی سبد خرید.');
          }
        },
        error: function() {
          isCartUpdating = false;
          $capsule.removeClass('loading');
          $num.text(oldQtyText);
          alert('خطا در ارتباط با سرور.');
        }
      });
    }

    $(document).on('click', '.dkc-stepper-plus', function(e) {
      e.preventDefault();
      var $capsule = $(this).closest('.dkc-stepper-capsule');
      var $input = $capsule.find('input.qty');
      var currentQty = parseInt($input.val(), 10) || 1;
      var rawMax = parseInt($capsule.data('max'), 10);
      var max = (rawMax && rawMax > 0) ? rawMax : 9999;

      if (currentQty < max) {
        updateCartItemAjax($capsule, currentQty + 1);
      }
    });

    $(document).on('click', '.dkc-stepper-minus', function(e) {
      e.preventDefault();
      var $capsule = $(this).closest('.dkc-stepper-capsule');
      var $input = $capsule.find('input.qty');
      var currentQty = parseInt($input.val(), 10) || 1;

      if (currentQty > 1) {
        updateCartItemAjax($capsule, currentQty - 1);
      } else {
        // If qty is 1, minus button acts as delete!
        updateCartItemAjax($capsule, 0);
      }
    });

    // Clear Entire Cart from Main Cart Page
    $(document).on('click', '#dkc-clear-cart-btn', function(e) {
      e.preventDefault();
      var $btn = $(this);
      if ($btn.hasClass('is-clearing')) return;

      window.dakhlShowClearCartModal(function() {
        $btn.addClass('is-clearing').prop('disabled', true);
        var $cartList = $('.dakhl-cart-items-list');
        $cartList.css({ opacity: 0.35, pointerEvents: 'none', transition: 'all 0.25s ease' });

        var ajaxUrl = (typeof dakhlCartData !== 'undefined' && dakhlCartData.ajaxUrl) ? dakhlCartData.ajaxUrl : '/wp-admin/admin-ajax.php';

        $.ajax({
          url: ajaxUrl,
          type: 'POST',
          data: {
            action: 'dakhl_ajax_clear_cart'
          },
          success: function(res) {
            if (res && res.success) {
              window.location.reload();
            } else {
              $cartList.css({ opacity: 1, pointerEvents: 'auto' });
              $btn.removeClass('is-clearing').prop('disabled', false);
              alert(res.data && res.data.message ? res.data.message : 'خطا در خالی کردن سبد خرید.');
            }
          },
          error: function() {
            $cartList.css({ opacity: 1, pointerEvents: 'auto' });
            $btn.removeClass('is-clearing').prop('disabled', false);
            alert('خطا در ارتباط با سرور.');
          }
        });
      });
    });

    // Coupon Box Toggle (Accordion)
    $(document).on('click', '#dkct-coupon-toggle', function(e) {
      e.preventDefault();
      var $card = $(this).closest('.dkct-coupon-card');
      var $collapse = $card.find('.dkct-coupon-collapse');
      $card.toggleClass('is-open');
      if ($card.hasClass('is-open')) {
        $collapse.stop(true, true).slideDown(220);
        $(this).attr('aria-expanded', 'true');
      } else {
        $collapse.stop(true, true).slideUp(220);
        $(this).attr('aria-expanded', 'false');
      }
    });

    // AJAX Apply Coupon Form Submission
    $(document).on('submit', '.dkct-coupon-form', function(e) {
      e.preventDefault();
      var $form = $(this);
      var $input = $form.find('input[name="coupon_code"]');
      var $btn = $form.find('.dkct-coupon-btn');
      var $resp = $form.find('.dkct-coupon-response');
      var code = $.trim($input.val());

      if (!code) {
        $resp.removeClass('success').addClass('error').text('لطفاً کد تخفیف را وارد کنید.').slideDown(150);
        return;
      }

      var originalBtnHtml = $btn.html();
      $btn.prop('disabled', true).html('<span class="dkc-btn-spinner"></span>');
      $resp.hide();

      var ajaxUrl = (typeof dakhlCartData !== 'undefined' && dakhlCartData.ajaxUrl) ? dakhlCartData.ajaxUrl : '/wp-admin/admin-ajax.php';

      $.ajax({
        url: ajaxUrl,
        type: 'POST',
        data: {
          action: 'dakhl_apply_coupon',
          coupon_code: code
        },
        success: function(res) {
          $btn.prop('disabled', false).html(originalBtnHtml);

          if (res.success) {
            $input.val('');
            // Update Cart Totals Box
            if (res.data && res.data.cart_totals_html) {
              $('.dakhl-cart-sidebar').html(res.data.cart_totals_html);
              if (typeof setWizardStepClasses === 'function') {
                setWizardStepClasses(1);
              }
            }

            // Update Shipping Methods List
            if (res.data && res.data.shipping_html) {
              $('#dkca-ship-methods-list').html(res.data.shipping_html).show();
            }

            // Apply cart fragments
            if (res.data && res.data.fragments) {
              $.each(res.data.fragments, function(key, val) {
                $(key).replaceWith(val);
              });
            }

            // Open the coupon card and show success
            var $newCard = $('#dkct-coupon-card');
            $newCard.addClass('is-open');
            $newCard.find('.dkct-coupon-collapse').show();
            $newCard.find('.dkct-coupon-response').removeClass('error').addClass('success').text(res.data.message || 'کد تخفیف با موفقیت اعمال شد.').show();

            $(document.body).trigger('applied_coupon_in_checkout');
            $(document.body).trigger('wc_fragment_refresh');
            $('.woocommerce-message, .woocommerce-error, .woocommerce-info').remove();
          } else {
            $resp.removeClass('success').addClass('error').text(res.data && res.data.message ? res.data.message : 'کد تخفیف معتبر نیست.').slideDown(150);
          }
        },
        error: function() {
          $btn.prop('disabled', false).html(originalBtnHtml);
          $resp.removeClass('success').addClass('error').text('خطا در ارتباط با سرور.').slideDown(150);
        }
      });
    });

    // AJAX Remove Coupon
    $(document).on('click', '.woocommerce-remove-coupon', function(e) {
      e.preventDefault();
      var couponCode = $(this).attr('data-coupon') || $(this).data('coupon');
      if (!couponCode) return;

      var ajaxUrl = (typeof dakhlCartData !== 'undefined' && dakhlCartData.ajaxUrl) ? dakhlCartData.ajaxUrl : '/wp-admin/admin-ajax.php';

      $.ajax({
        url: ajaxUrl,
        type: 'POST',
        data: {
          action: 'dakhl_remove_coupon',
          coupon_code: couponCode
        },
        success: function(res) {
          if (res.success) {
            if (res.data && res.data.cart_totals_html) {
              $('.dakhl-cart-sidebar').html(res.data.cart_totals_html);
              if (typeof setWizardStepClasses === 'function') {
                setWizardStepClasses(1);
              }
            }

            if (res.data && res.data.shipping_html) {
              $('#dkca-ship-methods-list').html(res.data.shipping_html).show();
            }

            if (res.data && res.data.fragments) {
              $.each(res.data.fragments, function(key, val) {
                $(key).replaceWith(val);
              });
            }

            $(document.body).trigger('removed_coupon_in_checkout');
            $(document.body).trigger('wc_fragment_refresh');
            $('.woocommerce-message, .woocommerce-error, .woocommerce-info').remove();
          } else {
            alert(res.data && res.data.message ? res.data.message : 'خطا در حذف کد تخفیف.');
          }
        },
        error: function() {
          alert('خطا در ارتباط با سرور.');
        }
      });
    });

    // ---- Shop Archive Custom Logic ----
    
    // Sort Dropdown Toggle
    $('.dakhl-sort-toggle').on('click', function(e) {
        e.preventDefault();
        $(this).parent('.dakhl-custom-sort-dropdown').toggleClass('active');
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('.dakhl-custom-sort-dropdown').length) {
            $('.dakhl-custom-sort-dropdown').removeClass('active');
        }
    });

    // Sorting handled via AJAX in shop-ajax-filter.js

    // Active Filters Clear All Button
    function update_clear_all_button() {
        var $filtersList = $('.dakhl-active-filters-area .widget_layered_nav_filters ul');
        if ($filtersList.length > 0 && $filtersList.find('li:not(.dakhl-clear-all-li)').length > 0) {
            $('.dakhl-clear-all-li').remove(); // Remove if exists
            
            // Base URL (keeps category but clears query params like ?filter_x=...)
            var clearUrl = window.location.pathname; 
            
            var clearBtnHtml = '<li class="dakhl-clear-all-li"><a href="' + clearUrl + '" class="dakhl-clear-all-btn"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg> حذف همه فیلترها</a></li>';
            $filtersList.prepend(clearBtnHtml);
        }
    }
    
    // Init on load
    update_clear_all_button();

    // SEO Text Show More Toggle & Auto Detection
    var $seoBox = $('.dakhl-seo-text-container');
    if ($seoBox.length) {
        var $seoContent = $seoBox.find('.dakhl-seo-text-content');
        var $seoGrad = $seoBox.find('.dakhl-seo-gradient');
        var $seoBtn = $seoBox.find('.dakhl-seo-show-more');
        
        if ($seoContent.length && $seoContent[0].scrollHeight <= 100) {
            $seoBtn.hide();
            $seoGrad.hide();
            $seoContent.css('max-height', 'none');
        }

        $seoBtn.on('click', function(e) {
            e.preventDefault();
            if ($seoContent.hasClass('expanded')) {
                $seoContent.removeClass('expanded');
                $seoGrad.removeClass('hidden');
                $(this).html('مشاهده بیشتر <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>');
            } else {
                $seoContent.addClass('expanded');
                $seoGrad.addClass('hidden');
                $(this).html('بستن <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>');
            }
        });
    }

    });

  // --- Modern Rock-Solid Tabbed Mega Menu Logic ---
  (function($) {
      $(document).ready(function() {
          // 1. Initialize and restructure Desktop Mega Menu for independent 2-column scroll
          function setupDesktopMegaMenus() {
              $('.dakhl-main-menu-list > li.dakhl-mega-menu-item').each(function(menuIdx) {
                  var $menuItem = $(this);
                  var $container = $menuItem.children('.sub-menu.dakhl-mega-menu-container, .dakhl-mega-menu-container');
                  if (!$container.length || $container.hasClass('dakhl-mega-menu-structured')) return;

                  var $tabs = $container.children('li');
                  if (!$tabs.length) return;

                  var $sidebarWrap = $('<div class="dakhl-mega-menu-sidebar-wrap"><ul class="dakhl-mega-menu-tabs-list"></ul></div>');
                  var $panelsWrap = $('<div class="dakhl-mega-menu-panels-wrap"></div>');
                  var $globalBanner = $container.children('.dakhl-mega-menu-global-banner');

                  $tabs.each(function(tabIdx) {
                      var $tab = $(this);
                      var targetPanelId = 'dakhl-mega-panel-' + menuIdx + '-' + tabIdx;
                      var $panel = $tab.children('.dakhl-mega-menu-panel, .sub-menu');

                      $tab.attr('data-tab-target', targetPanelId);
                      $tab.addClass('dakhl-mega-menu-tab');

                      if ($panel.length) {
                          $panel.attr('id', targetPanelId);
                          $panel.addClass('dakhl-mega-menu-panel');
                          $panelsWrap.append($panel);
                      }

                      $sidebarWrap.find('.dakhl-mega-menu-tabs-list').append($tab);
                  });

                  $container.empty().append($sidebarWrap).append($panelsWrap);
                  if ($globalBanner.length) {
                      $container.append($globalBanner);
                  }

                  $container.addClass('dakhl-mega-menu-structured');

                  // Set first tab and its corresponding panel active by default
                  var $firstTab = $sidebarWrap.find('.dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab').first();
                  var $firstPanel = $panelsWrap.find('.dakhl-mega-menu-panel').first();
                  $firstTab.addClass('is-active');
                  $firstPanel.addClass('is-active');
              });
          }

          // Calculate and set optimal snug height for mega menu based on maximum content
          function updateMegaMenuOptimalHeights() {
              $('.dakhl-main-menu-list > li.dakhl-mega-menu-item').each(function() {
                  var $menuItem = $(this);
                  var $container = $menuItem.children('.sub-menu.dakhl-mega-menu-container, .dakhl-mega-menu-container');
                  if (!$container.length) return;

                  // 1. Tab count in sidebar
                  var tabCount = $container.find('li.dakhl-mega-menu-tab').length;
                  var sidebarHeight = (tabCount * 76) + 32;

                  // 2. Measure max panel content height (accounting for 3-column grid wrapping into rows)
                  var maxPanelHeight = 0;
                  $container.find('.dakhl-mega-menu-panel').each(function() {
                      var $panel = $(this);
                      var $cols = $panel.children('li');
                      var colCount = $cols.length;
                      if (!colCount) return;

                      var rowCount = Math.ceil(colCount / 3); // 3 columns per row in CSS grid
                      var maxColInPanel = 0;

                      $cols.each(function() {
                          var $col = $(this);
                          var itemsInCol = 1 + $col.find('ul > li').length;
                          var colHeight = (itemsInCol * 28) + 24;
                          if (colHeight > maxColInPanel) {
                              maxColInPanel = colHeight;
                          }
                      });

                      var panelTotalHeight = (rowCount * maxColInPanel) + ((rowCount - 1) * 20) + 48;
                      if (panelTotalHeight > maxPanelHeight) {
                          maxPanelHeight = panelTotalHeight;
                      }
                  });

                  // 3. Minimum base height for banner and aesthetics
                  var minHeight = Math.max(sidebarHeight, 400);
                  var maxViewportHeight = Math.max(280, $(window).height() - 130);

                  var optimalHeight = Math.max(sidebarHeight, maxPanelHeight, minHeight);
                  optimalHeight = Math.min(optimalHeight, maxViewportHeight);

                  // Set CSS variable on container and header box
                  if ($container[0]) {
                      $container[0].style.setProperty('--dakhl-mega-height', optimalHeight + 'px');
                  }
                  var $headerBox = $('.dakhl-header-box');
                  if ($headerBox.length && $headerBox[0]) {
                      $headerBox[0].style.setProperty('--dakhl-mega-box-height', (optimalHeight + 82) + 'px');
                  }
              });
          }

          setupDesktopMegaMenus();
          updateMegaMenuOptimalHeights();
          $(window).on('resize.dakhlMega', updateMegaMenuOptimalHeights);

          var $menuItems = $('.dakhl-main-menu-list > li.menu-item-has-children, .dakhl-main-menu-list > li.dakhl-mega-menu-item');
          var $headerBox = $('.dakhl-header-box');
          var megaCloseTimer = null;

          // 2. Open / Close Menu Trigger on Click (Standard Dropdowns & Mega Menu Support)
          $(document).on('click', '.dakhl-main-menu-list > li.menu-item-has-children > a, .dakhl-main-menu-list > li.dakhl-mega-menu-item > a', function(e) {
              var href = $(this).attr('href');
              var isHashLink = !href || href === '#' || href === 'javascript:void(0);' || href === 'javascript:;';
              var $parentLi = $(this).parent();

              // If it is a real URL on a standard dropdown, let it navigate directly!
              if (!isHashLink && !$parentLi.hasClass('dakhl-mega-menu-item')) {
                  return;
              }

              if (isHashLink) {
                  e.preventDefault();
              }
              
              var isAlreadyClicked = $parentLi.hasClass('is-clicked');
              $('.dakhl-main-menu-list > li').removeClass('is-clicked');
              
              if (isAlreadyClicked) {
                  $parentLi.removeClass('is-clicked');
                  if ($parentLi.hasClass('dakhl-mega-menu-item')) {
                      $headerBox.removeClass('is-mega-open');
                  }
              } else {
                  $parentLi.addClass('is-clicked');
                  if ($parentLi.hasClass('dakhl-mega-menu-item')) {
                      $headerBox.addClass('is-mega-open');

                      var $container = $parentLi.children('.dakhl-mega-menu-container');
                      var $tabs = $container.find('.dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab');
                      var $panels = $container.find('.dakhl-mega-menu-panels-wrap .dakhl-mega-menu-panel');

                      if (!$tabs.filter('.is-active').length) {
                          $tabs.first().addClass('is-active');
                          $panels.first().addClass('is-active');
                      }
                  } else {
                      // Standard dropdown clicked: keep mega box closed
                      if (!$('.dakhl-main-menu-list > li.dakhl-mega-menu-item:hover').length) {
                          $headerBox.removeClass('is-mega-open');
                      }
                  }

                  // Ensure header bottom is fully visible and not collapsed
                  var $headerWrapper = $('.dakhl-header-wrapper');
                  $headerWrapper.removeClass('is-scrolling-down').addClass('is-scrolling-up');
              }
          });

          // Hover on other menu items: close mega menu or cart to prevent collision
          $('.dakhl-main-menu-list').on('mouseenter', '> li:not(.dakhl-mega-menu-item)', function() {
              if ($headerBox.hasClass('is-mega-open') && !$('.dakhl-main-menu-list > li.dakhl-mega-menu-item').hasClass('is-clicked')) {
                  $headerBox.removeClass('is-mega-open');
              }
              if ($headerBox.hasClass('is-cart-open')) {
                  $headerBox.removeClass('is-cart-open');
              }
          });

          // 3. Smooth Expanding Header Card on Hover & Silky Smooth Tab Switch
          function openMegaMenu() {
              if (megaCloseTimer) {
                  clearTimeout(megaCloseTimer);
                  megaCloseTimer = null;
              }
              $headerBox.removeClass('is-cart-open is-search-open is-cart-dismissed is-search-dismissed');
              $('.dakhl-header-search-area').removeClass('is-expanded');
              $headerBox.addClass('is-mega-open');

              var $container = $('.dakhl-main-menu-list > li.dakhl-mega-menu-item').children('.dakhl-mega-menu-container');
              var $tabs = $container.find('.dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab');
              var $panels = $container.find('.dakhl-mega-menu-panels-wrap .dakhl-mega-menu-panel');

              if (!$tabs.filter('.is-active').length) {
                  $tabs.first().addClass('is-active');
              }
              var activeTabTarget = $tabs.filter('.is-active').first().attr('data-tab-target');
              var $panelsWrap = $container.find('.dakhl-mega-menu-panels-wrap');
              if (activeTabTarget && $panelsWrap.find('#' + activeTabTarget).length) {
                  $panelsWrap.find('.dakhl-mega-menu-panel').removeClass('is-active');
                  $panelsWrap.find('#' + activeTabTarget).addClass('is-active');
              } else if (!$panels.filter('.is-active').length) {
                  $panels.first().addClass('is-active');
              }
          }

          function scheduleCloseMegaMenu() {
              if (megaCloseTimer) clearTimeout(megaCloseTimer);
              megaCloseTimer = setTimeout(function() {
                  if (!$('.dakhl-main-menu-list > li.dakhl-mega-menu-item').hasClass('is-clicked')) {
                      $headerBox.removeClass('is-mega-open');
                  }
              }, 250);
          }

          // Strictly open mega menu ONLY when hovering the category button itself
          $('.dakhl-main-menu-list').on('mouseenter', '> li.dakhl-mega-menu-item > a', function() {
              openMegaMenu();
          });

          $headerBox.on('mouseleave', function() {
              scheduleCloseMegaMenu();
          }).on('mouseenter', function() {
              if ($headerBox.hasClass('is-mega-open') && megaCloseTimer) {
                  clearTimeout(megaCloseTimer);
                  megaCloseTimer = null;
              }
          });

          // Close mega menu if user moves mouse to logo or utilities
          $('.dakhl-header-brand, .dakhl-header-utilities').on('mouseenter', function() {
              if ($headerBox.hasClass('is-mega-open') && !$('.dakhl-main-menu-list > li.dakhl-mega-menu-item').hasClass('is-clicked')) {
                  $headerBox.removeClass('is-mega-open');
              }
          });

          $('.dakhl-main-menu-list').on('mouseenter', '.dakhl-mega-menu-tab', function() {
              var $tab = $(this);
              var targetId = $tab.attr('data-tab-target');
              var $container = $tab.closest('.dakhl-mega-menu-container');

              $tab.siblings('.dakhl-mega-menu-tab').removeClass('is-active');
              $tab.addClass('is-active');

              var $panelsWrap = $container.find('.dakhl-mega-menu-panels-wrap');
              $panelsWrap.find('.dakhl-mega-menu-panel').removeClass('is-active');
              if (targetId && $panelsWrap.find('#' + targetId).length) {
                  $panelsWrap.find('#' + targetId).addClass('is-active');
              } else {
                  $panelsWrap.find('.dakhl-mega-menu-panel').eq($tab.index()).addClass('is-active');
              }
          });

          // 4. Complete Scroll Isolation: Contain wheel events inside mega menu and prevent background window scroll
          $(document).on('wheel', '.dakhl-mega-menu-container', function(e) {
              var $scrollable = $(e.target).closest('.dakhl-mega-menu-sidebar-wrap, .dakhl-mega-menu-panel');
              if ($scrollable.length) {
                  var el = $scrollable[0];
                  var delta = e.originalEvent.deltaY;
                  var isAtTop = el.scrollTop <= 0 && delta < 0;
                  var isAtBottom = (el.scrollTop + el.clientHeight >= el.scrollHeight - 1) && delta > 0;

                  if (isAtTop || isAtBottom) {
                      e.preventDefault();
                      e.stopPropagation();
                  }
              } else {
                  e.preventDefault();
                  e.stopPropagation();
              }
          });

            // 5. Close menu when clicking outside
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.dakhl-main-menu-list, .dakhl-header-box').length) {
                    $menuItems.removeClass('is-clicked');
                    $headerBox.removeClass('is-mega-open');
                }
            });
      });
  })(jQuery);

  // --- Footer SEO Box Read More (Handled directly in footer.php) ---

  // --- Header Sticky and Scroll Behavior ---
  $(document).ready(function() {
      var lastScrollTop = 0;
      var $headerWrapper = $('.dakhl-header-wrapper');
      
      $(window).on('scroll', function() {
          var st = $(this).scrollTop();
          
          if (!$headerWrapper.hasClass('is-sticky')) {
              $headerWrapper.removeClass('scrolled is-scrolling-down is-scrolling-up');
              return;
          }
          
          if (st > 15) {
              $headerWrapper.addClass('scrolled');
          } else {
              $headerWrapper.removeClass('scrolled');
          }

          // If a dropdown or mega menu is currently opened, DO NOT collapse header!
          if ($('.dakhl-main-menu-list > li.is-clicked').length > 0) {
              return;
          }
          
          // Ignore tiny sub-pixel or layout-shift jitter (5px threshold)
          if (Math.abs(lastScrollTop - st) < 5) {
              return;
          }
          
          if (st > 10 && st > lastScrollTop) {
              $headerWrapper.addClass('is-scrolling-down').removeClass('is-scrolling-up');
          } else {
              $headerWrapper.addClass('is-scrolling-up').removeClass('is-scrolling-down');
          }
          
          lastScrollTop = st;
      });
  });

  // --- Search Box Expand & Mega-Style Full Header Expansion Logic ---
  $(document).ready(function() {
      var $searchArea = $('.dakhl-header-search-area');
      var $searchInput = $('.dakhl-search-input');
      var $panelInput = $('.dakhl-search-panel-field');
      var $searchPanel = $('.dakhl-header-search-expanded-panel');
      var $searchIcon = $('.dakhl-search-icon');
      var $clearInputBtn = $('.dakhl-search-clear-input-btn');
      var $clearPanelBtn = $('.dakhl-search-panel-clear-btn');
      var $headerBox = $('.dakhl-header-box');
      var $resultsContainer = $('.dakhl-ajax-search-results');
      var searchTimeout = null;

      function openHeaderSearch() {
          if ($headerBox.hasClass('is-search-dismissed')) {
              return;
          }
          $searchArea.addClass('is-expanded');
          $headerBox.addClass('is-search-open');
          
          // Close mega menu and dropdowns if open
          $headerBox.removeClass('is-mega-open is-cart-open is-cart-dismissed');
          $('.dakhl-main-menu-list > li').removeClass('is-clicked');

          renderRecentSearches();

          var currentVal = $searchInput.val() || $panelInput.val() || '';
          $searchInput.val(currentVal);
          $panelInput.val(currentVal);

          if (currentVal.trim().length >= 2) {
              $clearInputBtn.css('display', 'inline-flex');
              $clearPanelBtn.css('display', 'inline-flex');
              $searchPanel.addClass('has-live-query');
          } else {
              $clearInputBtn.hide();
              $clearPanelBtn.hide();
              $searchPanel.removeClass('has-live-query');
          }

          setTimeout(function() {
              $('.dakhl-search-panel-field').focus();
          }, 120);
      }

      function closeHeaderSearch() {
          $searchArea.removeClass('is-expanded');
          $headerBox.removeClass('is-search-open');
          $searchInput.blur();
          $('.dakhl-search-panel-field').blur();
      }

      // 1. Keyboard shortcut Ctrl + K / Cmd + K
      $(document).on('keydown', function(e) {
          if ((e.ctrlKey || e.metaKey) && e.key && e.key.toLowerCase() === 'k') {
              e.preventDefault();
              $headerBox.removeClass('is-search-dismissed');
              openHeaderSearch();
          } else if (e.key === 'Escape' || e.key === 'Esc') {
              if ($headerBox.hasClass('is-search-open')) {
                  closeHeaderSearch();
                  $headerBox.addClass('is-search-dismissed');
              }
          }
      });

      // 2. Open on hover, click search icon button to toggle
      $(document).on('mouseenter', '.dakhl-header-search-area', function(e) {
          $headerBox.removeClass('is-search-dismissed');
          if (!$headerBox.hasClass('is-search-open')) {
              openHeaderSearch();
          }
      });

      $(document).on('click', '.dakhl-header-search-area', function(e) {
          e.preventDefault();
          if ($headerBox.hasClass('is-search-open')) {
              closeHeaderSearch();
              $headerBox.addClass('is-search-dismissed');
          } else {
              $headerBox.removeClass('is-search-dismissed');
              openHeaderSearch();
          }
      });

      // 3. Open on top search input focus or click
      $searchInput.on('focus click', function() {
          $headerBox.removeClass('is-search-dismissed');
          openHeaderSearch();
      });

      // 4. Close triggers: close button, dismiss button, clicking outside, or mega menu hover
      $(document).on('click', '.dakhl-search-close-panel-btn, .dakhl-search-panel-close-btn', function(e) {
          e.preventDefault();
          e.stopPropagation();
          closeHeaderSearch();
          $headerBox.addClass('is-search-dismissed');
      });

      $(document).on('click', function(e) {
          if (!$(e.target).closest('.dakhl-header-search-area, .dakhl-header-search-expanded-panel').length) {
              if ($headerBox.hasClass('is-search-open')) {
                  closeHeaderSearch();
                  $headerBox.removeClass('is-search-dismissed');
              }
          }
      });

      // Close search when user hovers over mega menu button to prevent overlap
      $(document).on('mouseenter', '.dakhl-main-menu-list > li.dakhl-mega-menu-item > a', function() {
          if ($headerBox.hasClass('is-search-open')) {
              closeHeaderSearch();
          }
      });

      // 5. Clear Input Buttons [ ✕ ]
      $(document).on('click', '.dakhl-search-clear-input-btn, .dakhl-search-panel-clear-btn', function(e) {
          e.preventDefault();
          $searchInput.val('');
          $('.dakhl-search-panel-field').val('').focus();
          $clearInputBtn.hide();
          $('.dakhl-search-panel-clear-btn').hide();
          $searchPanel.removeClass('has-live-query');
          $resultsContainer.empty();
          $('.dakhl-live-term').text('');
      });

      // 6. Back to default view button
      $(document).on('click', '.dakhl-search-back-to-default-btn', function(e) {
          e.preventDefault();
          $searchInput.val('');
          $('.dakhl-search-panel-field').val('').focus();
          $clearInputBtn.hide();
          $('.dakhl-search-panel-clear-btn').hide();
          $searchPanel.removeClass('has-live-query');
          $resultsContainer.empty();
          $('.dakhl-live-term').text('');
      });

      // 7. Render Recent Searches
      function renderRecentSearches() {
          var recent = JSON.parse(localStorage.getItem('dakhl_recent_searches') || '[]');
          if (recent.length > 0) {
              var html = '';
              for (var i = 0; i < recent.length; i++) {
                  html += '<a href="javascript:void(0);" class="dakhl-recent-search-tag" data-tag="' + encodeURIComponent(recent[i]) + '">' + recent[i] + ' <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg></a>';
              }
              $('.dakhl-recent-searches-tags').html(html);
              $('.dakhl-recent-searches-section').show();
          } else {
              $('.dakhl-recent-searches-section').hide();
          }
      }

      // Clear recent searches button
      $(document).on('click', '.dakhl-search-clear-recent-btn', function(e) {
          e.preventDefault();
          localStorage.removeItem('dakhl_recent_searches');
          $('.dakhl-recent-searches-section').slideUp(200);
      });

      // 8. Live AJAX Search Execution
      function triggerLiveSearch(rawQuery) {
          var query = (rawQuery || '').trim();
          if (searchTimeout) {
              clearTimeout(searchTimeout);
          }

          var $pField = $('.dakhl-search-panel-field');
          var $pClear = $('.dakhl-search-panel-clear-btn');

          if (query.length > 0) {
              $clearInputBtn.css('display', 'inline-flex');
              $pClear.css('display', 'inline-flex');
          } else {
              $clearInputBtn.hide();
              $pClear.hide();
          }

          if (query.length < 2) {
              $searchPanel.removeClass('has-live-query');
              $resultsContainer.empty();
              $('.dakhl-live-term').text('');
              return;
          }

          // Switch view to live results via CSS class
          $searchPanel.addClass('has-live-query');
          $('.dakhl-live-term').text(query);

          searchTimeout = setTimeout(function() {
              $resultsContainer.html('<div style="text-align:center; padding: 40px; font-size:14px; color:#64748b; font-family:\'Vazirmatn\', Tahoma, sans-serif;">در حال جستجوی هوشمند برای «' + query + '»...</div>');

              var ajaxurl = (typeof dakhl_params !== 'undefined') ? dakhl_params.ajax_url : '/wp-admin/admin-ajax.php';

              $.ajax({
                  url: ajaxurl,
                  type: 'POST',
                  data: {
                      action: 'dakhl_ajax_search',
                      s: query
                  },
                  success: function(response) {
                      $resultsContainer.html(response);
                  },
                  error: function() {
                      $resultsContainer.html('<div style="text-align:center; padding: 20px; color:#ef4444; font-family:\'Vazirmatn\', Tahoma, sans-serif;">خطا در برقراری ارتباط با سرور.</div>');
                  }
              });
          }, 320);
      }

      // Clicking on trending tag or recent search tag sets query and executes AJAX search
      $(document).on('click', '.dakhl-search-trend-tag, .dakhl-recent-search-tag', function(e) {
          e.preventDefault();
          var term = $(this).attr('data-tag');
          if (!term) {
              term = $(this).text().replace('🔥', '').trim();
          } else {
              term = decodeURIComponent(term);
          }
          $searchInput.val(term);
          $('.dakhl-search-panel-field').val(term);
          openHeaderSearch();
          triggerLiveSearch(term);
      });

      // Save search on form submit
      $(document).on('submit', '.dakhl-search-form, .dakhl-search-panel-form', function() {
          var query = ($('.dakhl-search-panel-field').val() || $searchInput.val() || '').trim();
          if (query.length > 0) {
              var recent = JSON.parse(localStorage.getItem('dakhl_recent_searches') || '[]');
              recent = recent.filter(function(item) { return item !== query; });
              recent.unshift(query);
              if (recent.length > 5) recent.pop();
              localStorage.setItem('dakhl_recent_searches', JSON.stringify(recent));
          }
      });

      // Enter key in panel input submits search
      $(document).on('keydown', '.dakhl-search-panel-field', function(e) {
          if (e.key === 'Enter') {
              var q = ($(this).val() || '').trim();
              if (q) {
                  $(this).closest('form').submit();
              }
          }
      });

      // Synchronize both inputs on typing
      $searchInput.on('input', function() {
          var val = $(this).val();
          $('.dakhl-search-panel-field').val(val);
          triggerLiveSearch(val);
      });

        $(document).on('input', '.dakhl-search-panel-field', function() {
            var val = $(this).val();
            $searchInput.val(val);
            triggerLiveSearch(val);
        });

        // =========================================================================
        // Dynamic Typewriter Search Placeholder
        // =========================================================================
        (function() {
            var phrases = [
                'جستجوی بیش از ۱۰,۰۰۰ محصول...',
                'کالکشن جدید کیف و کفش چرم...',
                'تخفیف‌های شگفت‌انگیز امروز...',
                'ست هدیه چرم لوکس و خاص...',
                'کیف دوشی و کمری دست‌دوز...',
                'جستجوی برندها، کالاها و دسته‌ها...'
            ];
            var phraseIndex = 0;
            var charIndex = 0;
            var isDeleting = false;
            var isPaused = false;
            var typewriterTimer = null;
            var defaultPlaceholder = 'جستجو در محصولات و مقالات...';

            function updatePlaceholders(text) {
                $('.dakhl-search-input').attr('placeholder', text);
                $('.dakhl-search-panel-field').attr('placeholder', text);
            }

            function typeLoop() {
                if (isPaused) return;

                var currentPhrase = phrases[phraseIndex];
                
                if (isDeleting) {
                    charIndex--;
                    updatePlaceholders(currentPhrase.substring(0, charIndex));
                    if (charIndex <= 0) {
                        isDeleting = false;
                        phraseIndex = (phraseIndex + 1) % phrases.length;
                        typewriterTimer = setTimeout(typeLoop, 500);
                        return;
                    }
                    typewriterTimer = setTimeout(typeLoop, 35);
                } else {
                    charIndex++;
                    updatePlaceholders(currentPhrase.substring(0, charIndex));
                    if (charIndex >= currentPhrase.length) {
                        isDeleting = true;
                        typewriterTimer = setTimeout(typeLoop, 2600);
                        return;
                    }
                    typewriterTimer = setTimeout(typeLoop, 70);
                }
            }

            // Pause when focused or typed into
            $(document).on('focus', '.dakhl-search-input, .dakhl-search-panel-field', function() {
                isPaused = true;
                if (typewriterTimer) clearTimeout(typewriterTimer);
                updatePlaceholders(defaultPlaceholder);
            });

            $(document).on('blur', '.dakhl-search-input, .dakhl-search-panel-field', function() {
                var val1 = ($('.dakhl-search-input').val() || '').trim();
                var val2 = ($('.dakhl-search-panel-field').val() || '').trim();
                if (val1 === '' && val2 === '') {
                    isPaused = false;
                    if (typewriterTimer) clearTimeout(typewriterTimer);
                    typewriterTimer = setTimeout(typeLoop, 800);
                }
            });

            // Start typewriter after brief delay
            setTimeout(function() {
                typeLoop();
            }, 1200);
        })();
    });

    // =========================================================================
    // Dynamic Island Header Mini-Cart Pull-Down Controller
    // =========================================================================
    $(document).ready(function() {
        var $headerBox = $('.dakhl-header-box');
        var cartCloseTimer = null;

        function openHeaderCart() {
            if ($headerBox.hasClass('is-cart-dismissed')) {
                return;
            }
            if (cartCloseTimer) {
                clearTimeout(cartCloseTimer);
                cartCloseTimer = null;
            }
            // Close search and mega menu immediately
            $headerBox.removeClass('is-mega-open is-search-open is-search-dismissed');
            $('.dakhl-header-search-area').removeClass('is-expanded');
            $('.dakhl-main-menu-list > li').removeClass('is-clicked');

            $headerBox.addClass('is-cart-open');
        }

        function scheduleCloseHeaderCart() {
            if (cartCloseTimer) clearTimeout(cartCloseTimer);
            cartCloseTimer = setTimeout(function() {
                $headerBox.removeClass('is-cart-open');
            }, 250);
        }

        // 1. Mouse hover interactions on cart button or expanded panel
        $(document).on('mouseenter', '.dakhl-cart-wrapper', function() {
            $headerBox.removeClass('is-cart-dismissed');
            openHeaderCart();
        });

        $(document).on('mouseenter', '.dakhl-header-cart-expanded-panel', function() {
            if (!$headerBox.hasClass('is-cart-dismissed')) {
                openHeaderCart();
            }
        });

        // Click on cart wrapper toggles/opens
        $(document).on('click', '.dakhl-cart-wrapper, .dakhl-cart-btn-pill', function(e) {
            if ($(e.target).closest('.dakhl-header-cart-expanded-panel').length) {
                return;
            }
            if ($headerBox.hasClass('is-cart-open') && !$headerBox.hasClass('is-cart-dismissed')) {
                // let normal click work
            } else {
                $headerBox.removeClass('is-cart-dismissed');
                openHeaderCart();
            }
        });

        // Keep cart open while mouse is anywhere within the expanded header box
        $headerBox.on('mouseleave', function(e) {
            var toElement = e.toElement || e.relatedTarget;
            if (toElement && $(toElement).closest('.dakhl-header-box').length) {
                return;
            }
            // Reset dismiss states when mouse leaves entire header
            $headerBox.removeClass('is-cart-dismissed is-search-dismissed');

            if ($headerBox.hasClass('is-cart-open')) {
                scheduleCloseHeaderCart();
            }
            if ($headerBox.hasClass('is-search-open')) {
                var currentQuery = ($('.dakhl-search-panel-field').val() || '').trim();
                if (!currentQuery) {
                    $searchArea.removeClass('is-expanded');
                    $headerBox.removeClass('is-search-open');
                    $('.dakhl-search-panel-field').blur();
                }
            }
            if ($headerBox.hasClass('is-mega-open') && !$('.dakhl-main-menu-list > li.dakhl-mega-menu-item').hasClass('is-clicked')) {
                $headerBox.removeClass('is-mega-open');
            }
        }).on('mouseenter', function() {
            if (cartCloseTimer) {
                clearTimeout(cartCloseTimer);
                cartCloseTimer = null;
            }
        });

        // 2. Close on close button click
        $(document).on('click', '.dakhl-mini-cart-close-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();
            if (cartCloseTimer) clearTimeout(cartCloseTimer);
            $headerBox.removeClass('is-cart-open').addClass('is-cart-dismissed');
        });

        // 3. Close on outside click
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.dakhl-cart-wrapper, .dakhl-header-cart-expanded-panel').length) {
                if ($headerBox.hasClass('is-cart-open')) {
                    $headerBox.removeClass('is-cart-open is-cart-dismissed');
                }
            }
        });

        // 4. Close on ESC key
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' || e.key === 'Esc') {
                if ($headerBox.hasClass('is-cart-open')) {
                    $headerBox.removeClass('is-cart-open').addClass('is-cart-dismissed');
                }
            }
        });

        // 5. Close cart if user hovers over mega menu button or search area
        $(document).on('mouseenter', '.dakhl-main-menu-list > li.dakhl-mega-menu-item > a, .dakhl-header-search-area', function() {
            if ($headerBox.hasClass('is-cart-open')) {
                $headerBox.removeClass('is-cart-open');
            }
        });

        // 6. AJAX Remove Item from Mini Cart
        $(document).on('click', '.dakhl-mini-cart-remove-item-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();

            var $btn = $(this);
            var cartItemKey = $btn.attr('data-cart-item-key') || $btn.data('cart-item-key');
            var $card = $btn.closest('.dakhl-mini-cart-card');

            if (!cartItemKey || $btn.hasClass('is-removing')) return;
            $btn.addClass('is-removing');
            $card.css({ opacity: 0.35, pointerEvents: 'none', transition: 'all 0.25s ease' });

            var ajaxUrl = (typeof dakhl_params !== 'undefined' && dakhl_params.ajax_url)
                ? dakhl_params.ajax_url
                : (window.ajaxurl || '/wp-admin/admin-ajax.php');

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'dakhl_ajax_update_cart_item',
                    cart_item_key: cartItemKey,
                    quantity: 0
                },
                success: function(res) {
                    if (res && res.success) {
                        $card.slideUp(200, function() {
                            $(this).remove();
                        });

                        // Apply fragments if returned
                        if (res.data && res.data.fragments) {
                            $.each(res.data.fragments, function(key, value) {
                                $(key).replaceWith(value);
                            });
                        }

                        // Update Cart Totals Box if present
                        if (res.data && res.data.cart_totals_html) {
                            $('.dakhl-cart-sidebar').html(res.data.cart_totals_html);
                        }

                        // Update Shipping Methods List if present
                        if (res.data && res.data.shipping_html) {
                            $('#dkca-ship-methods-list').html(res.data.shipping_html).show();
                        }

                        // Trigger standard WooCommerce events
                        $(document.body).trigger('removed_from_cart', [res.data ? res.data.fragments : {}, cartItemKey, $btn]);
                        $(document.body).trigger('wc_fragment_refresh');
                    } else {
                        $card.css({ opacity: 1, pointerEvents: 'auto' });
                        $btn.removeClass('is-removing');
                    }
                },
                error: function() {
                    $card.css({ opacity: 1, pointerEvents: 'auto' });
                    $btn.removeClass('is-removing');
                }
            });
        });

        // 7. AJAX Clear All Items from Mini Cart
        $(document).on('click', '.dakhl-mini-cart-clear-all-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();

            var $btn = $(this);
            if ($btn.hasClass('is-clearing')) return;

            window.dakhlShowClearCartModal(function() {
                $btn.addClass('is-clearing').prop('disabled', true);
                var $itemsCol = $('.dakhl-mini-cart-items-col');
                $itemsCol.css({ opacity: 0.35, pointerEvents: 'none', transition: 'all 0.25s ease' });

                var ajaxUrl = (typeof dakhl_params !== 'undefined' && dakhl_params.ajax_url)
                    ? dakhl_params.ajax_url
                    : (window.ajaxurl || '/wp-admin/admin-ajax.php');

                $.ajax({
                    url: ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'dakhl_ajax_clear_cart'
                    },
                    success: function(res) {
                        if (res && res.success) {
                            // Apply fragments (instantly renders empty mini-cart & updates badges)
                            if (res.data && res.data.fragments) {
                                $.each(res.data.fragments, function(key, value) {
                                    $(key).replaceWith(value);
                                });
                            }

                            // If on cart page, reload to show empty cart template
                            if ($('#dkc-state-cart').length || $('body').hasClass('woocommerce-cart')) {
                                window.location.reload();
                                return;
                            }

                            $(document.body).trigger('wc_fragment_refresh');
                        } else {
                            $itemsCol.css({ opacity: 1, pointerEvents: 'auto' });
                            $btn.removeClass('is-clearing').prop('disabled', false);
                            alert(res.data && res.data.message ? res.data.message : 'خطا در خالی کردن سبد خرید.');
                        }
                    },
                    error: function() {
                        $itemsCol.css({ opacity: 1, pointerEvents: 'auto' });
                        $btn.removeClass('is-clearing').prop('disabled', false);
                        alert('خطا در ارتباط با سرور.');
                    }
                });
            });
        });
    });

  // --- Move Variations Form: Mobile (below video/mobile stats) vs Desktop (above specs/trust pills) ---
  $(document).ready(function() {
      var moveVariations = function() {
          var $allVariations = $('form.variations_form');
          if (!$allVariations.length) return;

          // Deduplicate: If multiple variation forms ever exist in DOM (e.g. from resize manipulation), remove clones
          if ($allVariations.length > 1) {
              $allVariations.slice(1).remove();
          }
          var $variations = $('form.variations_form').first();
          var $middleCol = $('.dakhl-middle-col-wrapper').first();
          if (!$middleCol.length) return;

          if (window.innerWidth <= 768) {
              // On mobile, insert exactly after the video box, or after the mobile stats row
              var $videoBox = $('.dakhl-vr-summary-banner:visible, .dakhl-vr-summary-banner').first();
              var $statsRowMobile = $('.dakhl-product-stats-scroll-row.dakhl-mobile-only:visible, .dakhl-product-stats-scroll-row.dakhl-mobile-only, .dakhl-product-stats-scroll-row').first();

              if ($videoBox.length) {
                  if (!$videoBox.next().is($variations)) {
                      $variations.insertAfter($videoBox);
                  }
              } else if ($statsRowMobile.length) {
                  if (!$statsRowMobile.next().is($variations)) {
                      $variations.insertAfter($statsRowMobile);
                  }
              } else {
                  if (!$middleCol.children().first().is($variations)) {
                      $middleCol.prepend($variations);
                  }
              }
          } else {
              // On desktop, insert variations into the middle column above specs or trust pills
              var $specsDesktop = $('#dakhl-specs-section-desktop').first();
              var $trustPills = $('.dakhl-leather-trust-pills:visible, .dakhl-leather-trust-pills').first();

              if ($specsDesktop.length) {
                  if (!$variations.next().is($specsDesktop)) {
                      $variations.insertBefore($specsDesktop);
                  }
              } else if ($trustPills.length) {
                  if (!$trustPills.next().is($variations)) {
                      $variations.insertAfter($trustPills);
                  }
              } else {
                  if (!$middleCol.children().last().is($variations)) {
                      $middleCol.append($variations);
                  }
              }
          }
      };

      moveVariations();
      var resizeMoveTimer = null;
      $(window).on('resize orientationchange', function() {
          clearTimeout(resizeMoveTimer);
          resizeMoveTimer = setTimeout(moveVariations, 50);
      });

      // Size guide removed per user request
      
      // Dynamic selected variation value displayed next to label (e.g. رنگ : بی‌رنگ مات)
      var updateSelectedVariationLabels = function() {
          $('table.variations tr').each(function() {
              var $row = $(this);
              var $label = $row.find('th.label label');
              if (!$label.length) {
                  $label = $row.find('th.label');
              }
              if (!$label.length) return;

              // Find selected item
              var val = '';
              var $selectedItem = $row.find('.variable-item.selected');
              if ($selectedItem.length) {
                  val = $selectedItem.find('.dakhl-swatch-label').text() ||
                        $selectedItem.find('span:not(.variable-item-span-color)').first().text() ||
                        $selectedItem.attr('data-title') ||
                        $selectedItem.attr('data-wvstooltip') ||
                        $selectedItem.attr('title') ||
                        $selectedItem.attr('data-value') || '';
              } else {
                  var $select = $row.find('select');
                  if ($select.length && $select.val()) {
                      val = $select.find('option:selected').text() || $select.val();
                  }
              }

              val = $.trim(val);
              val = val.replace(/^(?:size|pa_size|color|pa_color)-?/i, '');
              var persianDigits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
              var valFa = val.replace(/[0-9]/g, function(d) { return persianDigits[+d]; });

              var $valWrap = $label.find('.dakhl-selected-var-val-wrap');
              if (!$valWrap.length) {
                  $label.append(' <span class="dakhl-selected-var-val-wrap">: <span class="dakhl-selected-var-val"></span></span>');
                  $valWrap = $label.find('.dakhl-selected-var-val-wrap');
              }

              if (valFa) {
                  $valWrap.find('.dakhl-selected-var-val').text(valFa);
                  $valWrap.show();
              } else {
                  $valWrap.hide();
              }
          });
      };
      window.updateSelectedVariationLabels = updateSelectedVariationLabels;

      var applySwatchColors = function() {
          $('.color-variable-item').each(function() {
              var item = this;
              var $colorSpan = $(item).find('.variable-item-span-color');
              if ($colorSpan.length) {
                  var bg = $colorSpan[0].style.backgroundColor || $colorSpan.css('background-color');
                  if (bg && bg !== 'transparent' && bg !== 'rgba(0, 0, 0, 0)') {
                      item.style.setProperty('--swatch-color', bg);
                      var rgb = bg.match(/\d+/g);
                      if (rgb && rgb.length >= 3) {
                          var r = parseInt(rgb[0], 10);
                          var g = parseInt(rgb[1], 10);
                          var b = parseInt(rgb[2], 10);
                          var lum = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
                          if (lum > 0.72) {
                              item.classList.add('is-light-swatch');
                          } else {
                              item.classList.remove('is-light-swatch');
                          }
                      }
                  }
              }
          });
      };
      window.applySwatchColors = applySwatchColors;

      $(document).on('click', '.variations .variable-item', function() {
          setTimeout(updateSelectedVariationLabels, 50);
      });
      $(document).on('change', '.variations select', function() {
          setTimeout(updateSelectedVariationLabels, 50);
          setTimeout(applySwatchColors, 50);
      });
      $(document).on('found_variation reset_data', 'form.variations_form', function() {
          setTimeout(updateSelectedVariationLabels, 50);
          setTimeout(applySwatchColors, 50);
      });

      // Initialize swatch labels and colors without auto-selecting options on page load
      var initSwatchLabelsAndStyles = function() {
          // Inject text label for color swatches so they always show
          $('.variations .color-variable-item').each(function() {
              var name = $(this).attr('data-title') || $(this).attr('data-wvstooltip') || $(this).attr('aria-label') || $(this).attr('title');
              if (!name) {
                  var $wrap = $(this).closest('.variable-items-wrapper');
                  var idx = $wrap.find('.variable-item').index(this);
                  var $opt = $(this).closest('td').find('select option:not([value=""])').eq(idx);
                  if ($opt.length) {
                      name = $.trim($opt.text());
                  }
              }
              if (name && $(this).find('.dakhl-swatch-label').length === 0) {
                  $(this).append('<span class="dakhl-swatch-label">' + name + '</span>');
              }
          });

          applySwatchColors();
          updateSelectedVariationLabels();
      };

      initSwatchLabelsAndStyles();
      setTimeout(initSwatchLabelsAndStyles, 200);

      // ==========================================================================
      // Equalize 2 Side Product Cards (Gallery & Buy Box) on Desktop
      // Middle column flows naturally so side cards never stretch excessively.
      // Both side cards become sticky and scroll together.
      // ==========================================================================
      var equalizeProductCards = function() {
          var $gallery = $('.dakhl-product-gallery-container');
          var $buyBox = $('.dakhl-buy-box');
          var $middleCol = $('.dakhl-middle-col-wrapper');

          if (window.innerWidth <= 768) {
              $buyBox.css('min-height', '');
              $middleCol.css('min-height', '');
              return;
          }

          if ($gallery.length) {
              var galleryHeight = Math.round($gallery.outerHeight());
              if (galleryHeight > 0) {
                  if ($buyBox.length) {
                      $buyBox.css('min-height', galleryHeight + 'px');
                  }
                  if ($middleCol.length) {
                      $middleCol.css('min-height', galleryHeight + 'px');
                  }
              }
          }
      };

      equalizeProductCards();
      setTimeout(equalizeProductCards, 150);
      setTimeout(equalizeProductCards, 500);
      setTimeout(equalizeProductCards, 1200);

      if (window.ResizeObserver) {
          var galleryEl = document.querySelector('.dakhl-product-gallery-container');
          if (galleryEl) {
              var galleryRo = new ResizeObserver(function() {
                  equalizeProductCards();
              });
              galleryRo.observe(galleryEl);
          }
      }

      $(window).on('resize orientationchange', function() {
          equalizeProductCards();
          setTimeout(equalizeProductCards, 150);
      });
      $(document).on('found_variation reset_data', 'form.variations_form', function() {
          setTimeout(equalizeProductCards, 50);
          setTimeout(equalizeProductCards, 200);
      });
      $(document).on('click', '.dakhl-bento-more-btn, .dakhl-specs-more-btn, .variable-item', function() {
          setTimeout(equalizeProductCards, 100);
          setTimeout(equalizeProductCards, 350);
      });
      $('.dakhl-product-main img, .dakhl-product-thumbs img').on('load', function() {
          equalizeProductCards();
      });

      // ==========================================================================
      // Reviews & Rating Pill: Open full reviews bottom sheet (mobile) or scroll (desktop)
      // ==========================================================================
      $('body').on('click', '.dakhl-reviews-pill, .dakhl-rating-pill', function(e) {
          e.preventDefault();
          if (window.innerWidth <= 768 && $('#dakhlFullReviewsModal').length) {
              openFullReviewsModal();
              return;
          }
          var $target = $('#reviews');
          if ($target.length) {
              $('html, body').animate({
                  scrollTop: $target.offset().top - 100
              }, 500);
          }
      });

      // Zero-jump Scroll Lock Helper for Bottom Sheets
      function lockSheetScroll() {
          var scrollbarWidth = window.innerWidth - document.documentElement.clientWidth;
          if (scrollbarWidth > 0) {
              $('body').css('padding-right', scrollbarWidth + 'px');
          }
          $('body').addClass('dakhl-ph-modal-open dakhl-modal-open dakhl-sg-modal-open');
      }

      function unlockSheetScroll() {
          if (!$('#dakhlFullReviewsModal.active, #dakhlSingleReviewModal.active, #dakhl-review-form-modal.active, #dakhlUnifiedModal.active, #dakhl-product-unified-modal.active, #aiSummaryModal.active, #dakhl-price-history-modal.is-active, #dakhl-buyer-image-modal.active').length) {
              $('body').removeClass('dakhl-ph-modal-open dakhl-modal-open dakhl-sg-modal-open').css('padding-right', '');
          }
      }

      // Universal 1:1 Touch Drag Engine for Bottom Sheets (Half State <-> Expanded State)
      function attachBottomSheetDrag(modalEl, onDismiss) {
          if (!modalEl) return;
          var content = modalEl.querySelector('.dakhl-unified-modal-content, .dakhl-modal-content, .dakhl-review-form-content, .dakhl-ai-modal-content');
          if (!content || content.dataset.dragAttached) return;
          content.dataset.dragAttached = 'true';

          var touchStartY = 0;
          var touchStartX = 0;
          var touchCurrentY = 0;
          var touchStartTime = 0;
          var isDragging = false;
          var hasMoved = false;
          var dragTouchTarget = null;
          var baseTranslateY = 0;

          // Toggle expansion on handle bar or header click
          var handleBar = content.querySelector('.dakhl-unified-modal-handle-bar');
          var headerEl = content.querySelector('.dakhl-unified-modal-header, .dakhl-modal-header');

          function toggleExpand(e) {
              if (window.innerWidth > 768) return;
              if (hasMoved) {
                  hasMoved = false;
                  return;
              }
              if (e.target.closest('.dakhl-unified-modal-close, .dakhl-modal-close, button, a')) return;
              e.preventDefault();
              content.classList.toggle('is-expanded');
          }

          if (handleBar) handleBar.addEventListener('click', toggleExpand);
          if (headerEl) headerEl.addEventListener('click', toggleExpand);

          content.addEventListener('touchstart', function(e) {
              if (window.innerWidth > 768) return;
              if (e.target.closest('button, a, input, select, textarea')) return;
              var touch = e.touches ? e.touches[0] : e;
              touchStartY = touch.clientY;
              touchStartX = touch.clientX;
              touchCurrentY = touch.clientY;
              touchStartTime = Date.now();
              dragTouchTarget = e.target;
              isDragging = false;
              hasMoved = false;

              var isExpanded = content.classList.contains('is-expanded');
              var isAiModal = content.closest('#aiSummaryModal') || content.classList.contains('dakhl-ai-modal-content') || content.querySelector('.dakhl-modal-reviews-empty');
              var halfOffsetPx = isAiModal ? 0 : (window.innerHeight * 0.32);
              baseTranslateY = isExpanded ? 0 : halfOffsetPx;
          }, { passive: true });

          document.addEventListener('touchmove', function(e) {
              if (!touchStartY || window.innerWidth > 768) return;
              if (!modalEl.classList.contains('active')) return;

              var touch = e.touches ? e.touches[0] : e;
              touchCurrentY = touch.clientY;
              var deltaY = touchCurrentY - touchStartY;
              var deltaX = touch.clientX - touchStartX;

              if (!isDragging) {
                  if (Math.abs(deltaY) < 6) return;
                  if (Math.abs(deltaY) <= Math.abs(deltaX)) return;

                  var target = dragTouchTarget;
                  var isHandleOrHeader = target && target.closest('.dakhl-unified-modal-handle-bar, .dakhl-unified-modal-header, .dakhl-modal-header');
                  var scrollBody = target && target.closest('.dakhl-unified-modal-body, .dakhl-modal-body, .dakhl-review-form-body, .dakhl-ai-modal-body');
                  var isExpanded = content.classList.contains('is-expanded');
                  var isAiModal = content.closest('#aiSummaryModal') || content.classList.contains('dakhl-ai-modal-content') || content.querySelector('.dakhl-modal-reviews-empty');

                  if (isAiModal) {
                      if (isHandleOrHeader) {
                          isDragging = true;
                      } else if (scrollBody && scrollBody.scrollTop <= 2 && deltaY > 0) {
                          isDragging = true;
                      }
                  } else {
                      if (isHandleOrHeader) {
                          isDragging = true;
                      } else if (!isExpanded) {
                          // Half State: ANY vertical drag on sheet moves the entire card!
                          isDragging = true;
                      } else if (isExpanded && scrollBody) {
                          // Expanded State: pull down at top moves the card down
                          if (scrollBody.scrollTop <= 2 && deltaY > 0) {
                              isDragging = true;
                          }
                      }
                  }

                  if (isDragging) {
                      content.classList.add('is-dragging');
                  }
              }

              if (isDragging) {
                  hasMoved = true;
                  var currentTranslateY = baseTranslateY + deltaY;
                  if (currentTranslateY < 0) {
                      currentTranslateY = currentTranslateY * 0.25;
                  }
                  content.style.setProperty('transform', 'translateY(' + currentTranslateY + 'px)', 'important');
                  if (e.cancelable) e.preventDefault();
              }
          }, { passive: false });

          var handleTouchEnd = function(e) {
              if (!touchStartY) return;

              if (isDragging) {
                  isDragging = false;
                  content.classList.remove('is-dragging');
                  void content.offsetHeight;
                  content.style.removeProperty('transform');

                  var deltaY = touchCurrentY - touchStartY;
                  var elapsed = Math.max(1, Date.now() - touchStartTime);
                  var velocity = deltaY / elapsed;
                  var isExpanded = content.classList.contains('is-expanded');
                  var isAiModal = content.closest('#aiSummaryModal') || content.classList.contains('dakhl-ai-modal-content') || content.querySelector('.dakhl-modal-reviews-empty');

                  if (isAiModal) {
                      if (deltaY > 80 || velocity > 0.35) {
                          if (typeof onDismiss === 'function') onDismiss();
                      }
                  } else {
                      if (!isExpanded) {
                          // In Half State: Dragged UP -> expand
                          if (deltaY < -35 || velocity < -0.3) {
                              content.classList.add('is-expanded');
                          }
                          // Dragged DOWN -> dismiss
                          else if (deltaY > 50 || velocity > 0.35) {
                              if (typeof onDismiss === 'function') onDismiss();
                          }
                      } else {
                          // In Expanded State: Dragged DOWN strongly -> dismiss
                          if (deltaY > 160 || velocity > 0.65) {
                              if (typeof onDismiss === 'function') onDismiss();
                          }
                          // Dragged DOWN moderately -> collapse back to half
                          else if (deltaY > 40 || velocity > 0.3) {
                              content.classList.remove('is-expanded');
                          }
                      }
                  }
              }

              touchStartY = 0;
              touchStartX = 0;
              touchCurrentY = 0;
              dragTouchTarget = null;
          };

          document.addEventListener('touchend', handleTouchEnd, { passive: true });
          document.addEventListener('touchcancel', handleTouchEnd, { passive: true });
      }

      function closeFullReviewsModal() {
          var $modal = $('#dakhlFullReviewsModal');
          $modal.removeClass('active');
          unlockSheetScroll();
          var contentEl = $modal.find('.dakhl-unified-modal-content')[0];
          if (contentEl) {
              contentEl.classList.remove('is-dragging', 'is-expanded');
              contentEl.style.removeProperty('transform');
          }
      }

      function closeSingleReviewModal() {
          var $modal = $('#dakhlSingleReviewModal');
          $modal.removeClass('active');
          unlockSheetScroll();
          var contentEl = $modal.find('.dakhl-unified-modal-content')[0];
          if (contentEl) {
              contentEl.classList.remove('is-dragging', 'is-expanded');
              contentEl.style.removeProperty('transform');
          }
      }

      function closeReviewFormModal() {
          var $modal = $('#dakhl-review-form-modal');
          $modal.removeClass('active');
          unlockSheetScroll();
          var contentEl = $modal.find('.dakhl-review-form-content, .dakhl-unified-modal-content')[0];
          if (contentEl) {
              contentEl.classList.remove('is-dragging', 'is-expanded');
              contentEl.style.removeProperty('transform');
          }
      }

      // Open Full Reviews Modal Function
      function openFullReviewsModal() {
          var $fullReviewsModal = $('#dakhlFullReviewsModal');
          if (!$fullReviewsModal.length) return;
          if ($fullReviewsModal[0].parentNode !== document.body) {
              document.body.appendChild($fullReviewsModal[0]);
          }
          
          var $modalReviewsContainer = $('#dakhlModalReviewsContainer');
          var $comments = $('.dakhl-commentlist > li').not('.dakhl-ai-summary-card').not('.dakhl-view-all-card');

          if ($modalReviewsContainer.children().length === 0) {
              $modalReviewsContainer.empty();

              if ($comments.length === 0) {
                  var emptyHtml = '<div class="dakhl-modal-reviews-empty" style="padding: 48px 24px; text-align: center; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 14px;">' +
                      '<div style="width: 64px; height: 64px; border-radius: 50%; background: #f8fafc; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: center; color: #94a3b8;">' +
                          '<svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>' +
                      '</div>' +
                      '<h4 style="margin: 0; font-size: 15px; font-weight: 800; color: #0f172a;">هنوز دیدگاهی ثبت نشده است</h4>' +
                      '<p style="margin: 0; font-size: 13px; color: #64748b; line-height: 1.6;">اولین دیدگاه را درباره این کالا بنویسید و تجربه خود را با دیگران به اشتراک بگذارید.</p>' +
                      '<button type="button" class="dakhl-empty-write-btn" style="margin-top: 8px; background: linear-gradient(135deg, #0284c7, #0369a1); color: #fff; border: none; border-radius: 50px; padding: 10px 24px; font-size: 13px; font-weight: 700; cursor: pointer; font-family: inherit; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 4px 14px -3px rgba(2, 132, 199, 0.4);">' +
                          '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>' +
                          'ثبت اولین دیدگاه' +
                      '</button>' +
                  '</div>';
                  $modalReviewsContainer.html(emptyHtml);
              } else {
                  // Clone Buyer Images
                  var $buyerImages = $('.dakhl-buyer-images');
                  if ($buyerImages.length) {
                      var $clonedImages = $buyerImages.clone(true, true);
                      $clonedImages.css('margin-bottom', '24px');
                      $modalReviewsContainer.append($clonedImages);
                  }

                  // Clone the comment list items (excluding AI card and View All card)
                  var $clonedComments = $comments.clone(true, true);
                  $clonedComments.find('.dakhl-read-more-btn, .dakhl-review-read-more-btn').remove();
                  $clonedComments.css({
                      'flex': 'none',
                      'width': '100%',
                      'border': 'none',
                      'border-bottom': '1px solid #e2e8f0',
                      'border-radius': '0',
                      'padding': '0 0 24px 0',
                      'margin-bottom': '24px'
                  });
                  $clonedComments.last().css({
                      'border-bottom': 'none',
                      'padding-bottom': '0',
                      'margin-bottom': '0'
                  });

                  var $commentsWrapper = $('<div class="dakhl-modal-comments-list"></div>');
                  $commentsWrapper.append($clonedComments);
                  $modalReviewsContainer.append($commentsWrapper);

                  // Clone pagination if exists
                  var $pagination = $('#dakhl-comments-wrapper > .woocommerce-pagination');
                  if ($pagination.length) {
                      var $clonedPagination = $pagination.clone(true, true);
                      $clonedPagination.removeClass('dakhl-desktop-only').css({
                          'display': 'block',
                          'margin-top': '24px'
                      });
                      $modalReviewsContainer.append($clonedPagination);
                  }
              }
          }

          $fullReviewsModal.find('.dakhl-unified-modal-content').removeClass('is-dragging is-expanded').css('transform', '');
          $fullReviewsModal.find('.dakhl-unified-modal-body').scrollTop(0);
          $fullReviewsModal.addClass('active');
          lockSheetScroll();
          attachBottomSheetDrag($fullReviewsModal[0], closeFullReviewsModal);
      }

      // Open Full Reviews Modal Event
      $('body').on('click', '.dakhl-open-mobile-reviews, .dakhl-view-all-card', function(e) {
          e.preventDefault();
          openFullReviewsModal();
      });

      // AJAX Pagination for modal
      $(document).on('click', '#dakhlModalReviewsContainer .woocommerce-pagination a', function(e) {
          e.preventDefault();
          e.stopImmediatePropagation();
          var url = $(this).attr('href');
          
          var $listContainer = $('#dakhlModalReviewsContainer .dakhl-modal-comments-list');
          var $paginationContainer = $('#dakhlModalReviewsContainer .woocommerce-pagination');
          
          $listContainer.html('<div class="dakhl-modal-loading" style="position:static; height:200px; background:transparent; display:flex; justify-content:center; align-items:center;"><div class="dakhl-spinner"></div></div>');
          $paginationContainer.hide();
          
          $.get(url, function(data) {
              var $html = $(data);
              var $newComments = $html.find('.dakhl-commentlist > li').not('.dakhl-ai-summary-card').not('.dakhl-view-all-card');
              $newComments.find('.dakhl-read-more-btn, .dakhl-review-read-more-btn').remove();
              $newComments.css({
                  'flex': 'none',
                  'width': '100%',
                  'height': 'auto',
                  'scroll-snap-align': 'none',
                  'margin-bottom': '16px'
              });
              $newComments.find('.dakhl-review-text').css({
                  'display': 'block',
                  '-webkit-line-clamp': 'none',
                  'overflow': 'visible'
              });
              
              var $newPagination = $html.find('#dakhl-comments-wrapper > .woocommerce-pagination');
              $listContainer.empty().append($newComments);
              
              if ($newPagination.length) {
                  $newPagination.removeClass('dakhl-desktop-only').css({
                      'display': 'block',
                      'margin-top': '24px'
                  });
                  if ($paginationContainer.length) {
                      $paginationContainer.replaceWith($newPagination);
                  } else {
                      $('#dakhlModalReviewsContainer').append($newPagination);
                  }
              } else {
                  $paginationContainer.remove();
              }
              
              $('#dakhlFullReviewsModal .dakhl-unified-modal-body').scrollTop(0);
          }).fail(function() {
              window.location.href = url;
          });
      });

      $(document).on('click', '#dakhlCloseFullReviewsBtn', closeFullReviewsModal);
      $(document).on('click', '#dakhlFullReviewsModal', function(e) {
          if (e.target === this) closeFullReviewsModal();
      });

      // Write Review Trigger
      $(document).on('click', '#dakhlMobileWriteReviewBtn, .dakhl-add-review-btn, .dakhl-empty-write-btn, .dakhl-open-write-review-modal, .dakhl-empty-state-btn, .dakhl-empty-pill-write-btn', function(e) {
          e.preventDefault();
          closeFullReviewsModal();

          var $reviewFormModal = $('#dakhl-review-form-modal');
          if ($reviewFormModal.length && $reviewFormModal[0].parentNode !== document.body) {
              document.body.appendChild($reviewFormModal[0]);
          }
          $reviewFormModal.find('.dakhl-review-form-content, .dakhl-unified-modal-content').removeClass('is-dragging is-expanded').css('transform', '');
          $reviewFormModal.find('.dakhl-review-form-body').scrollTop(0);
          $reviewFormModal.addClass('active');
          lockSheetScroll();
          attachBottomSheetDrag($reviewFormModal[0], closeReviewFormModal);
      });


      $(document).on('click', '.dakhl-review-form-close', closeReviewFormModal);
      $(document).on('click', '#dakhl-review-form-modal', function(e) {
          if (e.target === this || $(e.target).hasClass('dakhl-modal-overlay') || $(e.target).hasClass('dakhl-unified-modal-overlay')) closeReviewFormModal();
      });

      $(document).on('click', '#dakhlAiSummaryCardBtn', function() {
          $('#openAiSummaryModal').trigger('click');
      });

      // Single Review Modal Logic
      $(document).on('click', '.dakhl-review-box .dakhl-read-more-btn, .dakhl-review-read-more-btn', function(e) {
          var $parentReviewBox = $(this).closest('.dakhl-review-box');
          if ($parentReviewBox.length) {
              e.preventDefault();
              var $singleReviewModal = $('#dakhlSingleReviewModal');
              if ($singleReviewModal.length && $singleReviewModal[0].parentNode !== document.body) {
                  document.body.appendChild($singleReviewModal[0]);
              }
              var $singleReviewContainer = $('#dakhlSingleReviewContainer');
              $singleReviewContainer.empty();
              
              var $clonedReview = $parentReviewBox.clone(true, true);
              $clonedReview.find('.dakhl-read-more-btn, .dakhl-review-read-more-btn').remove();
              $clonedReview.find('.dakhl-review-text').css({
                  'display': 'block',
                  '-webkit-line-clamp': 'none',
                  'overflow': 'visible'
              });
              $clonedReview.css({
                  'border': 'none',
                  'padding': '0',
                  'margin': '0'
              });
              
              $singleReviewContainer.append($clonedReview);
              $singleReviewModal.find('.dakhl-unified-modal-content').removeClass('is-dragging is-expanded').css('transform', '');
              $singleReviewModal.find('.dakhl-unified-modal-body').scrollTop(0);
              $singleReviewModal.addClass('active');
              lockSheetScroll();
              attachBottomSheetDrag($singleReviewModal[0], closeSingleReviewModal);
          }
      });

      $(document).on('click', '#dakhlCloseSingleReviewBtn', closeSingleReviewModal);
      $(document).on('click', '#dakhlSingleReviewModal', function(e) {
          if (e.target === this) closeSingleReviewModal();
      });

      // Mobile Sticky Nav Scrollspy
      var $stickyNav = $('.dakhl-mobile-sticky-nav');
      var $stickyNavLinks = $stickyNav.find('a');
      var $gallery = $('.woocommerce-product-gallery');
      
      if ($stickyNav.length) {
          $(window).on('scroll', function() {
              var scrollPos = $(window).scrollTop();
              var headerOffset = 110; // 56px top header + ~45px sticky nav
              
              // Show/hide sticky nav based on gallery height
              var showThreshold = $gallery.length ? $gallery.outerHeight() : 300;
              if (scrollPos > showThreshold) {
                  $stickyNav.addClass('is-visible');
              } else {
                  $stickyNav.removeClass('is-visible');
              }
              
              // Scrollspy logic
              $stickyNavLinks.each(function() {
                  var targetId = $(this).attr('href');
                  if (targetId && targetId !== '#' && $(targetId).length) {
                      var $target = $(targetId);
                      if ($target.offset().top <= (scrollPos + headerOffset + 10) && ($target.offset().top + $target.outerHeight()) > (scrollPos + headerOffset + 10)) {
                          $stickyNavLinks.removeClass('active');
                          $(this).addClass('active');
                      }
                  }
              });
          });
          
          // Smooth scroll on click for sticky nav links
          $stickyNavLinks.on('click', function(e) {
              e.preventDefault();
              var targetId = $(this).attr('href');
              if (targetId && targetId !== '#' && $(targetId).length) {
                  var targetOffset = $(targetId).offset().top - 105; // Exact offset so titles are not covered
                  $('html, body').animate({
                      scrollTop: targetOffset
                  }, 400);
              }
          });
      }

      // Ultra-Modern Creative Floating Product Toast with Free Shipping Progress
      function showDakhlCreativeToast(title, img, customFspHtml) {
          var cartUrl = (window.dakhl_params && window.dakhl_params.cart_url) ? window.dakhl_params.cart_url : '/cart/';
          var productTitle = title || $('.product_title').first().text().trim() || $('h1').first().text().trim() || 'محصول انتخابی';
          var productImg = img || $('.woocommerce-product-gallery__image img, .wp-post-image, .dakhl-main-product-image img').first().attr('src') || '';
          
          $('.woocommerce-message, .woocommerce-error, .woocommerce-info, .dakhl-creative-toast').remove();
          
          var thumbHtml = '';
          if (productImg) {
              thumbHtml = '<div class="dakhl-toast-thumb-wrap">' +
                              '<img src="' + productImg + '" class="dakhl-toast-thumb-img" alt="" />' +
                              '<span class="dakhl-toast-check-badge">' +
                                  '<svg viewBox="0 0 24 24" width="9" height="9" fill="none" stroke="#fff" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>' +
                              '</span>' +
                          '</div>';
          } else {
              thumbHtml = '<div class="dakhl-toast-icon-fallback">' +
                              '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="#10b981" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>' +
                          '</div>';
          }

          // Retrieve latest Free Shipping Threshold progress bar HTML
          var fspHtml = '';
          if (customFspHtml && typeof customFspHtml === 'string' && customFspHtml.trim().length > 0) {
              fspHtml = customFspHtml;
          } else if (window.dakhl_latest_fsp_toast && typeof window.dakhl_latest_fsp_toast === 'string' && window.dakhl_latest_fsp_toast.trim().length > 0) {
              fspHtml = window.dakhl_latest_fsp_toast;
          } else if ($('.dakhl-fsp-toast-fragment').length) {
              fspHtml = $('.dakhl-fsp-toast-fragment').first().html();
          }

          var fspSection = '';
          if (fspHtml && fspHtml.trim().length > 0) {
              fspSection = '<div class="dakhl-toast-fsp-container">' + fspHtml + '</div>';
          }
          
          var $toast = $(
              '<div class="woocommerce-message dakhl-creative-toast" role="alert">' +
                  '<div class="dakhl-toast-top-row">' +
                      '<div class="dakhl-toast-info-side">' +
                          thumbHtml +
                          '<div class="dakhl-toast-details">' +
                              '<div class="dakhl-toast-item-title">' + productTitle + '</div>' +
                              '<div class="dakhl-toast-item-status">' +
                                  '<span class="dakhl-toast-dot"></span>' +
                                  'به سبد خرید افزوده شد' +
                              '</div>' +
                          '</div>' +
                      '</div>' +
                      '<a href="' + cartUrl + '" class="button wc-forward dakhl-toast-cta-btn">' +
                          '<span>مشاهده سبد</span>' +
                          '<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>' +
                      '</a>' +
                  '</div>' +
                  fspSection +
                  '<div class="dakhl-toast-progress-line"></div>' +
              '</div>'
          );
          
          $('body').append($toast);
          
          var dismissTimer = setTimeout(function() {
              $toast.addClass('toast-exit');
              setTimeout(function() {
                  $toast.remove();
              }, 400);
          }, 4600);
          
          $toast.on('mouseenter', function() {
              clearTimeout(dismissTimer);
              $toast.find('.dakhl-toast-progress-line').css('animation-play-state', 'paused');
          }).on('mouseleave', function() {
              $toast.find('.dakhl-toast-progress-line').css('animation-play-state', 'running');
              dismissTimer = setTimeout(function() {
                  $toast.addClass('toast-exit');
                  setTimeout(function() { $toast.remove(); }, 400);
              }, 1800);
          });
      }
      window.showDakhlCreativeToast = showDakhlCreativeToast;

      // Global Added to Cart Listener for loop / archive cards
      $(document.body).on('added_to_cart', function(event, fragments, cart_hash, $button) {
          var fspHtml = '';
          if (fragments && fragments['.dakhl-fsp-toast-fragment']) {
              fspHtml = fragments['.dakhl-fsp-toast-fragment'];
              window.dakhl_latest_fsp_toast = fspHtml;
          }
          if ($button && $button.length) {
              var pId = $button.data('product_id') || $button.attr('data-product_id') || $button.val();
              var $card = $button.closest('.product, .dakhl-product-card, .dakhl-article-card');
              var title = $card.length ? $card.find('.woocommerce-loop-product__title, .dakhl-product-title, h2, h3').first().text().trim() : '';
              var img = $card.length ? $card.find('img').first().attr('src') : '';
              if (typeof window.dakhlOpenCrossSellModal === 'function' && pId) {
                  window.dakhlOpenCrossSellModal(pId, title, img);
              } else if ($card.length) {
                  showDakhlCreativeToast(title, img, fspHtml);
              }
          }
      });

      $(document.body).on('wc_fragments_refreshed wc_fragments_loaded', function(event, fragments) {
          if (fragments && fragments['.dakhl-fsp-toast-fragment']) {
              window.dakhl_latest_fsp_toast = fragments['.dakhl-fsp-toast-fragment'];
          }
      });

      // Global Interceptor for Comments/Reviews on Articles and Products
      $(document).on('click', '.comment-reply-link, .dakhl-comment-submit-btn, #commentform #submit', function(e) {
          var isLoggedIn = document.body.classList.contains('logged-in') || (window.dakhl_params && window.dakhl_params.is_user_logged_in);
          if (!isLoggedIn) {
              e.preventDefault();
              e.stopPropagation();
              e.stopImmediatePropagation();
              if (typeof window.dakhlOpenAuthModal === 'function') {
                  window.dakhlOpenAuthModal();
              } else {
                  var modal = document.getElementById('dakhl-auth-modal');
                  if (modal) {
                      modal.style.display = 'flex';
                      void modal.offsetWidth;
                      modal.classList.add('show');
                      document.body.style.overflow = 'hidden';
                  }
              }
              return false;
          }
      });

      $(document).on('submit', '#commentform', function(e) {
          var isLoggedIn = document.body.classList.contains('logged-in') || (window.dakhl_params && window.dakhl_params.is_user_logged_in);
          if (!isLoggedIn) {
              e.preventDefault();
              e.stopImmediatePropagation();
              if (typeof window.dakhlOpenAuthModal === 'function') {
                  window.dakhlOpenAuthModal();
              }
              return false;
          }
      });

      // Delegated Scroll-to-Options for Mobile Sticky Cart
      $(document).on('click', '.dakhl-sticky-add-btn.dakhl-scroll-to-top', function(e) {
          e.preventDefault();
          var $variations = $('form.variations_form, .variations');
          if ($variations.length) {
              $('html, body').animate({
                  scrollTop: $variations.offset().top - 120
              }, 400);
          } else {
              window.scrollTo({ top: 0, behavior: 'smooth' });
          }
      });

      // AJAX Add to Cart for Single Product Page
      $(document).on('submit dakhl_ajax_submit', 'form.cart', function(e) {
          var $form = $(this);
          var $btn = $form.find('.single_add_to_cart_button').first();
          if ($btn.length === 0) {
              $btn = $('.dakhl-custom-add-to-cart-btn, .dakhl-sticky-add-btn').first();
          }
          
          if ($form.hasClass('grouped_form') || $form.closest('.product-type-external').length) {
              return;
          }
          if ($btn.length === 0 || $btn.hasClass('out-of-stock') || $btn.is(':disabled') || $btn.hasClass('wc-variation-is-unavailable')) {
              e.preventDefault();
              return false;
          }

          if ($form.hasClass('variations_form')) {
              var missingAttrs = (typeof window.dakhlGetMissingAttributes === 'function') ? window.dakhlGetMissingAttributes($form) : [];
              var varId = $form.find('input[name="variation_id"]').val();
              if ((missingAttrs.length > 0 || !varId || varId === '0' || varId === '') && typeof window.ensureVariationIdSelected === 'function') {
                  varId = window.ensureVariationIdSelected($form);
              }
              if (missingAttrs.length > 0 || !varId || varId === '0' || varId === '') {
                  e.preventDefault();
                  e.stopImmediatePropagation();
                  $('.dakhl-custom-add-to-cart-btn, .dakhl-sticky-add-btn').removeClass('dakhl-ajax-loading').prop('disabled', false);
                  
                  if (typeof window.dakhlHighlightMissingAttributes === 'function') {
                      window.dakhlHighlightMissingAttributes($form, missingAttrs);
                  } else {
                      $form.removeClass('shake-anim variation-error-highlight');
                      void $form[0].offsetWidth;
                      $form.addClass('shake-anim variation-error-highlight');
                      var $innerVariations = $form.find('.variations');
                      if ($innerVariations.length) {
                          $innerVariations.removeClass('shake-anim variation-error-highlight');
                          void $innerVariations[0].offsetWidth;
                          $innerVariations.addClass('shake-anim variation-error-highlight');
                      }

                      // Clean up shake animation after 500ms
                      setTimeout(function() {
                          $form.removeClass('shake-anim');
                          if ($innerVariations.length) {
                              $innerVariations.removeClass('shake-anim');
                          }
                      }, 500);

                      clearTimeout(window.dakhlVariationAlertTimer);
                      window.dakhlVariationAlertTimer = setTimeout(function() {
                          $form.removeClass('variation-error-highlight');
                          if ($innerVariations.length) {
                              $innerVariations.removeClass('variation-error-highlight');
                          }
                      }, 2600);
                  }
                  return false;
              }
          }
          
          e.preventDefault();
          e.stopImmediatePropagation();
          
          var $customBtns = $('.dakhl-custom-add-to-cart-btn, .dakhl-sticky-add-btn');
          var $allBtns = $btn.add($customBtns);
          
          if ($allBtns.hasClass('dakhl-ajax-loading')) return false;
          
          // Prepare button structure for slide animation if not already done
          $allBtns.each(function() {
              var $thisBtn = $(this);
              $thisBtn.find('.dakhl-spinner').empty();
              if (!$thisBtn.find('.dakhl-btn-content').length) {
                  $thisBtn.wrapInner('<div class="dakhl-btn-content"></div>');
                  $thisBtn.append('<div class="dakhl-btn-spinner-wrap"><i class="dakhl-spinner" style="display:inline-block; width:22px; height:22px; border:2px solid rgba(255,255,255,0.3); border-radius:50%; border-top-color:#fff; animation:dakhl-spin 0.8s linear infinite; font-size:0; line-height:0; overflow:hidden;" aria-hidden="true"></i></div>');
              }
          });
          
          $allBtns.addClass('dakhl-ajax-loading').prop('disabled', true);

          var rawData = $form.serializeArray();
          var data = [];
          var productId = $form.find('input[name="product_id"]').val() || $btn.val() || $form.find('input[name="add-to-cart"]').val() || $form.data('product_id');
          var variationId = $form.find('input[name="variation_id"]').val();
          if ((!variationId || variationId === '0' || variationId === '') && typeof window.ensureVariationIdSelected === 'function') {
              variationId = window.ensureVariationIdSelected($form);
          }
          var hasQuantity = false;

          $.each(rawData, function(i, item) {
              // Exclude 'add-to-cart' key to prevent core wp_loaded from processing before our AJAX handler
              if (item.name === 'add-to-cart') {
                  if (!productId && item.value) {
                      productId = item.value;
                  }
                  return;
              }
              if (item.name === 'quantity') {
                  hasQuantity = true;
              }
              data.push(item);
          });

          if (!hasQuantity) {
              var stepperQty = parseInt($('.dakhl-product-qty-input').first().val(), 10);
              data.push({ name: 'quantity', value: (stepperQty && stepperQty > 0) ? stepperQty : 1 });
          }

          if (productId) {
              data.push({ name: 'product_id', value: productId });
          }

          if (variationId) {
              data.push({ name: 'variation_id', value: variationId });
          }

          var ajaxurl = (typeof dakhl_params !== 'undefined' && dakhl_params.ajax_url) ? dakhl_params.ajax_url : '/wp-admin/admin-ajax.php';
          data.push({ name: 'action', value: 'dakhl_ajax_add_to_cart' });

          $.ajax({
              type: 'POST',
              url: ajaxurl,
              data: $.param(data),
              success: function(response) {
                  if (response && response.success === false) {
                      var errorMsg = response.data && response.data.message ? response.data.message : 'خطا در افزودن به سبد خرید.';
                      alert(errorMsg);
                      $allBtns.removeClass('dakhl-ajax-loading').prop('disabled', false).find('.dakhl-spinner').empty();
                  } else {
                      // Apply refreshed fragments if provided
                      if (response && response.fragments) {
                          $.each(response.fragments, function(key, value) {
                              $(key).replaceWith(value);
                          });
                      }
                      
                      $(document.body).trigger('wc_fragment_refresh');
                      
                      // Show success notice or cross-sell modal
                      $('.sp-cart-badge-dot').show();
                      var singleTitle = $('.product_title').first().text().trim() || $('h1').first().text().trim();
                      var singleImg = $('.woocommerce-product-gallery__image img, .wp-post-image, .dakhl-main-product-image img').first().attr('src');
                      var singleFspHtml = (response && response.fragments && response.fragments['.dakhl-fsp-toast-fragment']) ? response.fragments['.dakhl-fsp-toast-fragment'] : '';
                      if (singleFspHtml) {
                          window.dakhl_latest_fsp_toast = singleFspHtml;
                      }
                      if (typeof window.dakhlOpenCrossSellModal === 'function' && productId) {
                          window.dakhlOpenCrossSellModal(productId, singleTitle, singleImg);
                      } else {
                          showDakhlCreativeToast(singleTitle, singleImg, singleFspHtml);
                      }
                      
                      setTimeout(function() {
                          $allBtns.removeClass('dakhl-ajax-loading').prop('disabled', false).find('.dakhl-spinner').empty();
                      }, 400);
                  }
              },
              error: function() {
                  alert('خطا در ارتباط با سرور.');
                  $allBtns.removeClass('dakhl-ajax-loading').prop('disabled', false).find('.dakhl-spinner').empty();
              }
          });
      });

      // ==========================================================================
      // Product Share Button (Web Share API with Clipboard Fallback)
      // ==========================================================================
      function showDakhlShareToast(msg) {
          var $toast = $('#dakhl-share-toast');
          if (!$toast.length) {
              $toast = $('<div id="dakhl-share-toast" class="dakhl-share-toast"></div>');
              $('body').append($toast);
          }
          $toast.text(msg).addClass('show');
          clearTimeout($toast.data('timeout'));
          var timeout = setTimeout(function() {
              $toast.removeClass('show');
          }, 2500);
          $toast.data('timeout', timeout);
      }

      function copyShareLink(url) {
          if (navigator.clipboard && window.isSecureContext) {
              navigator.clipboard.writeText(url).then(function() {
                  showDakhlShareToast('لینک محصول با موفقیت کپی شد');
              }).catch(function() {
                  fallbackCopyShareLink(url);
              });
          } else {
              fallbackCopyShareLink(url);
          }
      }

      function fallbackCopyShareLink(url) {
          var $temp = $('<input>');
          $('body').append($temp);
          $temp.val(url).select();
          try {
              document.execCommand('copy');
              showDakhlShareToast('لینک محصول با موفقیت کپی شد');
          } catch (e) {
              window.prompt('کپی کردن لینک محصول:', url);
          }
          $temp.remove();
      }

      $(document).on('click', '.dakhl-share-btn', function(e) {
          e.preventDefault();
          var productTitle = $('.product_title').first().text().trim() || document.title;
          var productUrl = window.location.href;

          if (navigator.share) {
              navigator.share({
                  title: productTitle,
                  text: productTitle,
                  url: productUrl
              }).catch(function(err) {
                  // Ignore AbortError when user dismisses the native share dialog
                  if (err.name !== 'AbortError') {
                      copyShareLink(productUrl);
                  }
              });
          } else {
              copyShareLink(productUrl);
          }
      });

      // ==========================================================================
      // Single Product Quantity Stepper & Cart Sync
      // ==========================================================================
      function parseDigitsToEnglish(str) {
          if (!str) return '';
          var fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
          var ar = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
          var s = String(str);
          for (var i = 0; i < 10; i++) {
              s = s.split(fa[i]).join(i).split(ar[i]).join(i);
          }
          return s.replace(/[^0-9]/g, '');
      }

      function updateStepperButtons($stepper, val) {
          var min = parseInt($stepper.attr('data-min'), 10) || 1;
          var maxAttr = $stepper.attr('data-max');
          var max = (maxAttr !== undefined && maxAttr !== '' && maxAttr !== null) ? parseInt(maxAttr, 10) : 0;
          
          var $plusBtn = $stepper.find('.dakhl-qty-plus');
          var $minusBtn = $stepper.find('.dakhl-qty-minus');

          if (val <= min) {
              $minusBtn.prop('disabled', true).addClass('is-disabled');
          } else {
              $minusBtn.prop('disabled', false).removeClass('is-disabled');
          }

          if (max > 0 && val >= max) {
              $plusBtn.prop('disabled', true).addClass('is-disabled');
          } else {
              $plusBtn.prop('disabled', false).removeClass('is-disabled');
          }
      }

      function syncQuantityToCart(val, sourceInput) {
          var $cartForm = $('form.cart');
          if (!$cartForm.length) return;

          var $qtyInput = $cartForm.find('input.qty, input[name="quantity"]').first();
          if (!$qtyInput.length) {
              $qtyInput = $('<input type="hidden" name="quantity" class="qty">').appendTo($cartForm);
          }

          if (parseInt($qtyInput.val(), 10) !== val) {
              $qtyInput.val(val);
              $qtyInput.trigger('change').trigger('input');
          }

          $('.dakhl-product-qty-input').not(sourceInput).each(function() {
              var $this = $(this);
              $this.val(val).data('value', val);
              updateStepperButtons($this.closest('.dakhl-product-qty-stepper'), val);
          });
      }

      function setStepperValue($stepper, rawVal, triggerSync) {
          var min = parseInt($stepper.attr('data-min'), 10) || 1;
          var maxAttr = $stepper.attr('data-max');
          var max = (maxAttr !== undefined && maxAttr !== '' && maxAttr !== null) ? parseInt(maxAttr, 10) : 0;

          var clean = parseDigitsToEnglish(rawVal);
          var val = parseInt(clean, 10);
          if (isNaN(val) || val < min) {
              val = min;
          }
          if (max > 0 && val > max) {
              val = max;
          }

          var $input = $stepper.find('.dakhl-product-qty-input');
          $input.val(val).data('value', val);
          updateStepperButtons($stepper, val);

          if (triggerSync !== false) {
              syncQuantityToCart(val, $input);
          }
          return val;
      }

      $(document).on('click', '.dakhl-qty-plus', function(e) {
          e.preventDefault();
          var $stepper = $(this).closest('.dakhl-product-qty-stepper');
          if ($stepper.hasClass('is-disabled') || $(this).is(':disabled')) return;
          var min = parseInt($stepper.attr('data-min'), 10) || 1;
          var maxAttr = $stepper.attr('data-max');
          var max = (maxAttr !== undefined && maxAttr !== '' && maxAttr !== null) ? parseInt(maxAttr, 10) : 0;
          var step = parseInt($stepper.attr('data-step'), 10) || 1;
          var currentVal = parseInt(parseDigitsToEnglish($stepper.find('.dakhl-product-qty-input').val()), 10) || min;

          var newVal = currentVal + step;
          if (max > 0 && newVal > max) {
              newVal = max;
          }
          setStepperValue($stepper, newVal, true);
      });

      $(document).on('click', '.dakhl-qty-minus', function(e) {
          e.preventDefault();
          var $stepper = $(this).closest('.dakhl-product-qty-stepper');
          if ($stepper.hasClass('is-disabled') || $(this).is(':disabled')) return;
          var min = parseInt($stepper.attr('data-min'), 10) || 1;
          var step = parseInt($stepper.attr('data-step'), 10) || 1;
          var currentVal = parseInt(parseDigitsToEnglish($stepper.find('.dakhl-product-qty-input').val()), 10) || min;

          var newVal = currentVal - step;
          if (newVal < min) {
              newVal = min;
          }
          setStepperValue($stepper, newVal, true);
      });

      $(document).on('input', '.dakhl-product-qty-input', function() {
          var raw = $(this).val();
          var clean = parseDigitsToEnglish(raw);
          if (clean !== raw) {
              $(this).val(clean);
          }
      });

      $(document).on('blur change', '.dakhl-product-qty-input', function() {
          var $stepper = $(this).closest('.dakhl-product-qty-stepper');
          setStepperValue($stepper, $(this).val(), true);
      });

      $(document).on('change input', 'form.cart input.qty, form.cart input[name="quantity"]', function() {
          var val = parseInt(parseDigitsToEnglish($(this).val()), 10);
          if (val && val > 0) {
              $('.dakhl-product-qty-stepper').each(function() {
                  var $stepper = $(this);
                  var currentVal = parseInt($stepper.find('.dakhl-product-qty-input').val(), 10);
                  if (currentVal !== val) {
                      setStepperValue($stepper, val, false);
                  }
              });
          }
      });

      window.dakhlUpdateQtyStepper = function(options) {
          $('.dakhl-product-qty-stepper').each(function() {
              var $stepper = $(this);
              if (options && options.min !== undefined) {
                  $stepper.attr('data-min', options.min);
              }
              if (options && options.max !== undefined) {
                  $stepper.attr('data-max', options.max);
              }
              if (options && options.step !== undefined) {
                  $stepper.attr('data-step', options.step);
              }
              if (options && options.disabled !== undefined) {
                  if (options.disabled) {
                      $stepper.addClass('is-disabled');
                      $stepper.find('input, button').prop('disabled', true);
                  } else {
                      $stepper.removeClass('is-disabled');
                      $stepper.find('input').prop('disabled', false);
                  }
              }
              var currentVal = parseInt($stepper.find('.dakhl-product-qty-input').val(), 10) || 1;
              setStepperValue($stepper, currentVal, true);
          });
      };

      if ($('.dakhl-product-qty-stepper').length) {
          var $initStepper = $('.dakhl-product-qty-stepper').first();
          var initVal = parseInt($initStepper.find('.dakhl-product-qty-input').val(), 10) || 1;
          setStepperValue($initStepper, initVal, true);
      }

      // ==========================================================================
      // Footer Newsletter Form AJAX Submission
      // ==========================================================================
      $(document).on('submit', '.dk-newsletter-form', function(e) {
          e.preventDefault();
          var $form = $(this);
          var $input = $form.find('input[type="email"]');
          var $btn = $form.find('button[type="submit"]');
          var $btnText = $btn.find('.btn-text');
          var $btnSpinner = $btn.find('.btn-spinner');
          var $msg = $form.find('.dk-newsletter-response-msg');
          var email = $input.val().trim();

          if (!email) return;

          $btn.prop('disabled', true);
          $btnText.hide();
          $btnSpinner.show();
          $msg.hide().removeClass('is-success is-error').css({ background: 'transparent', color: 'inherit' });

          var ajaxurl = (typeof dakhl_params !== 'undefined') ? dakhl_params.ajax_url : '/wp-admin/admin-ajax.php';
          var nonce = (typeof dakhl_params !== 'undefined') ? dakhl_params.nonce : '';

          $.ajax({
              type: 'POST',
              url: ajaxurl,
              data: {
                  action: 'dakhl_subscribe_newsletter',
                  email: email,
                  nonce: nonce
              },
              success: function(res) {
                  $btn.prop('disabled', false);
                  $btnText.show();
                  $btnSpinner.hide();
                  if (res.success) {
                      $msg.html(res.data.message).css({
                          background: 'rgba(16, 185, 129, 0.12)',
                          color: '#059669',
                          border: '1px solid rgba(16, 185, 129, 0.25)',
                          display: 'block'
                      });
                      $input.val('');
                  } else {
                      $msg.html(res.data.message || 'خطایی رخ داد.').css({
                          background: 'rgba(239, 68, 68, 0.12)',
                          color: '#dc2626',
                          border: '1px solid rgba(239, 68, 68, 0.25)',
                          display: 'block'
                      });
                  }
              },
              error: function() {
                  $btn.prop('disabled', false);
                  $btnText.show();
                  $btnSpinner.hide();
                  $msg.html('خطا در برقراری ارتباط با سرور.').css({
                      background: 'rgba(239, 68, 68, 0.12)',
                      color: '#dc2626',
                      border: '1px solid rgba(239, 68, 68, 0.25)',
                      display: 'block'
                  });
              }
          });
      });

      // ==========================================================================
      // Wonder Deal Countdown Timer
      // ==========================================================================
      var wonderTimerTimeout = null;

      function startWonderTimer(customEndTime) {
          var $banner = $('.dakhl-wonder-banner');
          if (!$banner.length) return;

          if (wonderTimerTimeout) {
              clearTimeout(wonderTimerTimeout);
              wonderTimerTimeout = null;
          }

          var rawEndTime = customEndTime || $banner.attr('data-end-time');
          var endTime = parseInt(rawEndTime, 10);
          if (!endTime || isNaN(endTime)) return;

          // If timestamp is in seconds, convert to ms
          if (endTime < 100000000000) {
              endTime = endTime * 1000;
          }

          var persianDigits = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];

          function toPersian(num) {
              return String(num).replace(/\d/g, function(d) { return persianDigits[d]; });
          }
          function pad(n) { return n < 10 ? '0' + n : '' + n; }

          function tick() {
              var now = Date.now();
              var diff = Math.max(0, Math.floor((endTime - now) / 1000));
              var h = Math.floor(diff / 3600);
              var m = Math.floor((diff % 3600) / 60);
              var s = diff % 60;

              $banner.find('.wt-h').text(toPersian(pad(h)));
              $banner.find('.wt-m').text(toPersian(pad(m)));
              $banner.find('.wt-s').text(toPersian(pad(s)));

              if (diff > 0) {
                  wonderTimerTimeout = setTimeout(tick, 1000);
              }
          }
          tick();
      }

      window.startWonderTimer = startWonderTimer;
      window.initWonderTimer = startWonderTimer;

      // Execute on DOM ready
      startWonderTimer();
      // ==========================================================================
      // Top Announcement / Promo Bar Dismissal
      // ==========================================================================
      var $topbar = $('#dakhl-top-announcement-bar');
      if ($topbar.length && $topbar.data('dismissible') == '1') {
          if (sessionStorage.getItem('dakhl_topbar_dismissed') === '1') {
              $topbar.addClass('is-dismissed').hide();
          } else {
              $topbar.find('.dakhl-topbar-close-btn').on('click', function(e) {
                  e.preventDefault();
                  e.stopPropagation();
                  $topbar.addClass('is-dismissed');
                  sessionStorage.setItem('dakhl_topbar_dismissed', '1');
                  setTimeout(function() {
                      $topbar.hide();
                  }, 400);
              });
          }
      }

      // ==========================================================================
      // Real-Time Online Visitors Heartbeat Tracking
      // ==========================================================================
      (function initOnlineTracker() {
          if (typeof dakhl_params === 'undefined' || !dakhl_params.ajax_url || !dakhl_params.nonce) {
              return;
          }

          var PING_INTERVAL = 180000; // 3 minutes safe heartbeat
          var lastPingTime = 0;
          var pingTimer = null;
          var tabTimer = null;
          var isNavigatingInternally = false;
          var cookiePath = dakhl_params.cookie_path || '/';

          // Tab-level instance tracking to prevent multi-tab conflicts
          var tabId = 'tab_' + Math.random().toString(36).substring(2, 10);

          function getCookie(name) {
              var match = document.cookie.match(new RegExp('(^|;\\s*)(' + name + ')=([^;]*)'));
              return match ? decodeURIComponent(match[3]) : '';
          }

          function getOrCreateGuestToken() {
              var token = '';
              try {
                  token = localStorage.getItem('dakhl_online_token') || '';
              } catch(e) {}

              if (!token) {
                  token = getCookie('dakhl_online_token');
              }

              if (!token || token.length < 16) {
                  token = 'g_' + Math.random().toString(36).substring(2, 12) + Math.random().toString(36).substring(2, 12);
              }

              try {
                  localStorage.setItem('dakhl_online_token', token);
              } catch(e) {}

              document.cookie = 'dakhl_online_token=' + encodeURIComponent(token) + '; path=' + cookiePath + '; max-age=2592000; SameSite=Lax';
              return token;
          }

          var currentToken = getOrCreateGuestToken();

          // Sync active tabs in localStorage
          function updateTabRegistry() {
              try {
                  var raw = localStorage.getItem('dakhl_active_tabs');
                  var tabs = raw ? JSON.parse(raw) : {};
                  var now = Date.now();
                  tabs[tabId] = now;
                  // Prune stale tabs older than 35s
                  for (var t in tabs) {
                      if (now - tabs[t] > 35000) {
                          delete tabs[t];
                      }
                  }
                  localStorage.setItem('dakhl_active_tabs', JSON.stringify(tabs));
              } catch(e) {}
          }

          function getOtherActiveTabsCount() {
              try {
                  var raw = localStorage.getItem('dakhl_active_tabs');
                  if (!raw) return 0;
                  var tabs = JSON.parse(raw);
                  var now = Date.now();
                  var count = 0;
                  for (var t in tabs) {
                      if (t !== tabId && (now - tabs[t] < 35000)) {
                          count++;
                      }
                  }
                  return count;
              } catch(e) {
                  return 0;
              }
          }

          function unregisterTab() {
              try {
                  var raw = localStorage.getItem('dakhl_active_tabs');
                  if (raw) {
                      var tabs = JSON.parse(raw);
                      delete tabs[tabId];
                      localStorage.setItem('dakhl_active_tabs', JSON.stringify(tabs));
                  }
              } catch(e) {}
          }

          updateTabRegistry();
          tabTimer = setInterval(updateTabRegistry, 60000);

          function sendHeartbeat() {
              var now = Date.now();
              // Prevent flooding: minimum 6 seconds between pings
              if (now - lastPingTime < 6000) {
                  return;
              }
              lastPingTime = now;
              updateTabRegistry();

              $.ajax({
                  url: dakhl_params.ajax_url,
                  type: 'POST',
                  data: {
                      action: 'dakhl_track_online',
                      nonce: dakhl_params.nonce,
                      current_url: window.location.pathname + window.location.search,
                      guest_token: currentToken
                  },
                  success: function(res) {
                      if (res && res.success && res.data && res.data.token) {
                          currentToken = res.data.token;
                          try {
                              localStorage.setItem('dakhl_online_token', currentToken);
                          } catch(e) {}
                          document.cookie = 'dakhl_online_token=' + encodeURIComponent(currentToken) + '; path=' + cookiePath + '; max-age=2592000; SameSite=Lax';
                      }
                  }
              });
          }

          // Distinguish internal link clicks from closing the tab
          $(document).on('click', 'a[href]', function() {
              var href = $(this).attr('href');
              if (href && !href.startsWith('#') && !href.startsWith('javascript:') && !href.startsWith('tel:') && !href.startsWith('mailto:')) {
                  var target = $(this).attr('target');
                  if (!target || target === '_self') {
                      isNavigatingInternally = true;
                  }
              }
          });

          $(document).on('submit', 'form', function() {
              isNavigatingInternally = true;
          });

          // Send instant offline beacon when visitor leaves or closes tab
          function sendOfflineBeacon() {
              var otherTabs = getOtherActiveTabsCount();
              unregisterTab();

              // If internal navigation or other tabs of this visitor are still open, do not mark offline
              if (isNavigatingInternally || otherTabs > 0) {
                  return;
              }

              if (navigator.sendBeacon) {
                  var fd = new FormData();
                  fd.append('action', 'dakhl_track_offline');
                  fd.append('nonce', dakhl_params.nonce);
                  fd.append('guest_token', currentToken);
                  navigator.sendBeacon(dakhl_params.ajax_url, fd);
              }
          }

          window.addEventListener('pagehide', sendOfflineBeacon);
          window.addEventListener('beforeunload', sendOfflineBeacon);

          // Periodic heartbeat while tab is active (3 minutes safe interval)
          function startTimer() {
              if (!pingTimer) {
                  pingTimer = setInterval(function() {
                      if (document.visibilityState === 'visible') {
                          sendHeartbeat();
                      }
                  }, PING_INTERVAL);
              }
          }

          function stopTimer() {
              if (pingTimer) {
                  clearInterval(pingTimer);
                  pingTimer = null;
              }
          }

          startTimer();

          // Tab visibility awareness: ping only if idle for more than 2 minutes
          document.addEventListener('visibilitychange', function() {
              if (document.visibilityState === 'visible') {
                  if (Date.now() - lastPingTime >= 120000) {
                      sendHeartbeat();
                  }
                  startTimer();
              } else {
                  stopTimer();
              }
          });
      })();

  });
})(jQuery);


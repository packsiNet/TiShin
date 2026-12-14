(function ($) {
  'use strict';

  $(document).ready(function () {
    
    var $adminForm = $('#dakhl-admin-form');
    var $confirmModal = $('#dakhl-confirm-modal');
    var $changedItemsList = $('#dakhl-changed-items-list');
    var pendingCloseModal = null; // Store which modal is trying to close

    $('.dakhl-vision-card').each(function() {
        var $iconWrap = $(this).find('.dakhl-vision-icon-wrap');
        var svgHTML = $iconWrap.html();
        var styleAttr = $iconWrap.attr('style');
        
        if(styleAttr) {
            // Find the first hex color in the inline style
            var hexMatch = styleAttr.match(/#([a-fA-F0-9]{6})/);
            if(hexMatch) {
                var hex = hexMatch[1];
                var r = parseInt(hex.substring(0,2), 16);
                var g = parseInt(hex.substring(2,4), 16);
                var b = parseInt(hex.substring(4,6), 16);
                $(this).css('--card-color', r + ', ' + g + ', ' + b);
            }
        }
        
        // Inject large tilted background icon
        if(svgHTML && !$(this).hasClass('no-bg-icon')) {
            $(this).append('<div class="dakhl-card-bg-icon">' + svgHTML + '</div>');
        }
    });

    // 1. STORE ORIGINAL VALUES ON LOAD & REFRESH
    function getNormalizedElementVal($el) {
      if ($el.is(':checkbox')) {
        return $el.is(':checked') ? '1' : '0';
      }
      if ($el.is(':radio')) {
        var rName = $el.attr('name');
        return ($('input[type="radio"][name="' + rName + '"]:checked').val() || '');
      }
      var val = $el.val();
      if (val === null || typeof val === 'undefined') {
        return '';
      }
      return String(val).replace(/\r\n/g, '\n').trim();
    }

    function getElementOriginalVal($el) {
      if (!$el || !$el.length) return undefined;
      var orig = $el.attr('data-original-val');
      if (typeof orig === 'undefined') {
        orig = $el.data('original-val');
      }
      if (typeof orig === 'object' && orig !== null) {
        orig = JSON.stringify(orig);
      }
      return typeof orig !== 'undefined' ? String(orig) : undefined;
    }

    function storeOriginalValues($scope) {
      var $targets = $scope && $scope.length ? $scope.find('input, select, textarea') : $adminForm.find('input, select, textarea');
      var processedRadios = {};

      $targets.each(function() {
        var $el = $(this);
        var name = $el.attr('name');
        var type = $el.attr('type');

        // Ignore nonces, confirm checkboxes, and internal temp inputs
        if (!name || name === 'dakhl_nonce_field' || $el.hasClass('dakhl-confirm-checkbox') || $el.hasClass('dakhl-temp-input')) {
          return;
        }

        // Ignore non-field hidden inputs (unless they represent a user-facing asset like logo/stamp with data-label)
        if (type === 'hidden' && !$el.data('label')) {
          return;
        }

        if ($el.is(':radio')) {
          if (processedRadios[name]) return;
          processedRadios[name] = true;
          var groupContainer = ($scope && $scope.length ? $scope : $adminForm);
          var checkedVal = groupContainer.find('input[type="radio"][name="' + name + '"]:checked').val() || '';
          groupContainer.find('input[type="radio"][name="' + name + '"]').each(function() {
            $(this).data('original-val', checkedVal);
            $(this).attr('data-original-val', checkedVal);
          });
          return;
        }

        var val = getNormalizedElementVal($el);
        $el.attr('data-original-val', val);
        $el.data('original-val', val);
      });
    }
    storeOriginalValues();

    // 2. CHECK FOR CHANGES FUNCTION
    function getChangedFields($context) {
      var changedFields = [];
      if (!$context || !$context.length) return changedFields;

      var seenRadios = {};

      $context.find('input, select, textarea').each(function() {
        var $el = $(this);
        var name = $el.attr('name');
        var type = $el.attr('type');

        // Ignore nonces, hidden inputs without data-label, temporary inputs, confirm modal checkboxes
        if (!name || name === 'dakhl_nonce_field' || $el.hasClass('dakhl-confirm-checkbox') || $el.hasClass('dakhl-temp-input')) {
          return;
        }

        if (type === 'hidden' && !$el.data('label')) {
          return;
        }

        // Handle radio groups once per group name
        if ($el.is(':radio')) {
          if (seenRadios[name]) return;
          seenRadios[name] = true;

          var originalRadio = getElementOriginalVal($el);
          var currentRadio = $context.find('input[type="radio"][name="' + name + '"]:checked').val() || '';

          // If never initialized with a baseline, initialize now to prevent false-positives
          if (typeof originalRadio === 'undefined') {
            $context.find('input[type="radio"][name="' + name + '"]').each(function() {
              $(this).data('original-val', currentRadio);
              $(this).attr('data-original-val', currentRadio);
            });
            return;
          }

          if (String(originalRadio) !== String(currentRadio)) {
            var radioLabel = $el.data('label') ||
              $context.find('input[type="radio"][name="' + name + '"][data-label]').first().data('label') ||
              $el.closest('.dakhl-field-row, .dakhl-toggle-row').find('label').first().text().replace(/[:：]/g, '').trim() ||
              $el.closest('div').find('label').first().text().replace(/[:：]/g, '').trim() ||
              name;
            changedFields.push({
              name: name,
              label: radioLabel,
              type: 'radio',
              element: $context.find('input[type="radio"][name="' + name + '"]')
            });
          }
          return;
        }

        var original = getElementOriginalVal($el);

        // If never initialized with a baseline, initialize now to prevent false-positives
        if (typeof original === 'undefined') {
          var initialVal = getNormalizedElementVal($el);
          $el.attr('data-original-val', initialVal);
          $el.data('original-val', initialVal);
          return;
        }

        var current = getNormalizedElementVal($el);
        
        if (String(original) !== String(current)) {
          var label = $el.data('label') ||
            $el.closest('.dakhl-field-row, .dakhl-toggle-row').find('label').first().text().replace(/[:：]/g, '').trim() ||
            $el.closest('div').find('label').first().text().replace(/[:：]/g, '').trim() ||
            name;
          changedFields.push({
            name: name,
            label: label,
            type: $el.attr('type') || 'text',
            element: $el
          });
        }
      });
      return changedFields;
    }

    var pendingBackTarget = null;

    // 3. DASHBOARD MODALS SYSTEM (Card-to-Modal & Multi-Level Navigation)
    $(document).on('click', '.dakhl-upcoming-card', function (e) {
      e.preventDefault();
      e.stopPropagation();
      var title = $(this).attr('data-upcoming-title') || $(this).find('h3').text().trim();
      var desc = $(this).attr('data-upcoming-desc') || $(this).find('p').text().trim();
      
      $('#dakhl-upcoming-modal-title').text(title);
      if (desc) {
        $('#dakhl-upcoming-modal-desc').text(desc);
      }
      
      var $target = $('#modal-upcoming-feature');
      if ($target.length) {
        $target.addClass('open');
        $('body').css('overflow', 'hidden');
      }
    });

    $(document).on('click', '[data-modal-target]:not(.dakhl-upcoming-card)', function () {
      var targetModal = $(this).data('modal-target');
      if (!targetModal) return;
      var $target = $('#' + targetModal);
      if ($target.length) {
        // If clicked from inside another modal, close the current modal cleanly
        var $parentModal = $(this).closest('.dakhl-modal-overlay');
        if ($parentModal.length && $parentModal.attr('id') !== targetModal) {
          $parentModal.removeClass('open');
        }

        // Snapshot fresh, clean baseline values for this modal right upon opening
        storeOriginalValues($target);

        $target.addClass('open');
        $('body').css('overflow', 'hidden');
      }
    });

    // Handle Modal Back Button Navigation (Sub-modal -> Parent Hub)
    $(document).on('click', '.dakhl-modal-back-btn', function (e) {
      e.preventDefault();
      syncAllActiveRepeaters();
      var $currentModal = $(this).closest('.dakhl-modal-overlay');
      var targetModalId = $(this).data('back-target');
      
      var changedFields = getChangedFields($currentModal);
      if (changedFields.length > 0) {
        pendingCloseModal = $currentModal;
        pendingBackTarget = targetModalId;
        
        $changedItemsList.empty();
        changedFields.forEach(function(field) {
          var html = '<label class="dakhl-confirm-item">' +
                     '<div class="dakhl-custom-checkbox-wrap">' +
                     '<input type="checkbox" class="dakhl-confirm-checkbox" value="' + field.name + '" checked>' +
                     '<div class="dakhl-custom-checkbox-mark"></div>' +
                     '</div>' +
                     '<span style="flex: 1; font-size: 14px; font-weight: 700; color: #334155; cursor: pointer;">' + field.label + '</span>' +
                     '</label>';
          $changedItemsList.append(html);
        });
        
        $confirmModal.addClass('open');
      } else {
        $currentModal.removeClass('open');
        if (targetModalId && $('#' + targetModalId).length) {
          var $backTargetEl = $('#' + targetModalId);
          storeOriginalValues($backTargetEl);
          $backTargetEl.addClass('open');
        } else {
          $('body').css('overflow', 'auto');
        }
      }
    });

    // Handle closing attempts (Smart Unsaved Changes Popup)
    function attemptCloseModal($modal) {
      if (!$modal || !$modal.length) return;
      syncAllActiveRepeaters();
      var changedFields = getChangedFields($modal);
      
      if (changedFields.length > 0) {
        // We have unsaved changes!
        pendingCloseModal = $modal;
        pendingBackTarget = null;
        
        // Populate the list
        $changedItemsList.empty();
        changedFields.forEach(function(field) {
          var html = '<label class="dakhl-confirm-item">' +
                     '<div class="dakhl-custom-checkbox-wrap">' +
                     '<input type="checkbox" class="dakhl-confirm-checkbox" value="' + field.name + '" checked>' +
                     '<div class="dakhl-custom-checkbox-mark"></div>' +
                     '</div>' +
                     '<span style="flex: 1; font-size: 14px; font-weight: 700; color: #334155; cursor: pointer;">' + field.label + '</span>' +
                     '</label>';
          $changedItemsList.append(html);
        });
        
        // Show confirm modal
        $confirmModal.addClass('open');
      } else {
        closeModal($modal);
      }
    }

    function closeModal($modal) {
      if ($modal && $modal.length) {
        $modal.removeClass('open');
      }
      $('body').css('overflow', 'auto');
      pendingCloseModal = null;
      pendingBackTarget = null;
    }

    $('.dakhl-modal-close').on('click', function (e) {
      e.preventDefault();
      var $modal = $(this).closest('.dakhl-modal-overlay');
      attemptCloseModal($modal);
    });

    $('.dakhl-modal-overlay').not('#dakhl-confirm-modal').on('click', function (e) {
      if ($(e.target).is(this)) {
        attemptCloseModal($(this));
      }
    });

    // Ensure all repeater hidden inputs are updated before form submission
    function syncAllActiveRepeaters() {
      if (typeof syncFooterBadgesJSON === 'function') syncFooterBadgesJSON();
      if (typeof syncAboutCertsJSON === 'function') syncAboutCertsJSON();
      if (typeof syncFooterFeaturesJSON === 'function') syncFooterFeaturesJSON();
      if (typeof syncFooterSocialsJSON === 'function') syncFooterSocialsJSON();
      if (typeof syncMobileServicesJSON === 'function') syncMobileServicesJSON();
      if (typeof syncMobileBottomNavJSON === 'function') syncMobileBottomNavJSON();
      if (typeof syncMobilePopularTagsJSON === 'function') syncMobilePopularTagsJSON();
      if (typeof syncContactFaqJSON === 'function') syncContactFaqJSON();
      if (typeof syncContactSocialsJSON === 'function') syncContactSocialsJSON();
      if (typeof syncReturnsRulesJSON === 'function') syncReturnsRulesJSON();
      if (typeof syncReturnsFaqJSON === 'function') syncReturnsFaqJSON();
      if (typeof syncReturnsBentoJSON === 'function') syncReturnsBentoJSON();
      if (typeof syncReturnsStepsJSON === 'function') syncReturnsStepsJSON();
      if (typeof syncAboutHighlightsJSON === 'function') syncAboutHighlightsJSON();
      if (typeof syncAboutStatsJSON === 'function') syncAboutStatsJSON();
      if (typeof syncAboutValuesJSON === 'function') syncAboutValuesJSON();
      if (typeof syncAboutTimelineJSON === 'function') syncAboutTimelineJSON();
      if (typeof syncAboutTeamJSON === 'function') syncAboutTeamJSON();
    }

    // 4. SAVE BUTTON INSIDE MODAL HEADER
    $('.dakhl-modal-save-btn').on('click', function(e) {
        e.preventDefault();
        syncAllActiveRepeaters();
        var $btn = $(this);
        var $btnText = $btn.find('.dakhl-btn-text');
        var originalText = $btnText.text();
        var $currentModal = $btn.closest('.dakhl-modal-overlay');

        $btnText.text('در حال ذخیره...');
        $btn.css('opacity', '0.7');

        var formData = $adminForm.serialize();
        $adminForm.find('input[type="checkbox"]:not(:checked)').each(function() {
            if (this.name && !$(this).hasClass('dakhl-confirm-checkbox')) {
                formData += '&' + encodeURIComponent(this.name) + '=0';
            }
        });
        if ($currentModal && $currentModal.length && !$adminForm.has($currentModal).length) {
            formData += '&' + $currentModal.find('input, select, textarea').serialize();
            $currentModal.find('input[type="checkbox"]:not(:checked)').each(function() {
                if (this.name && !$(this).hasClass('dakhl-confirm-checkbox')) {
                    formData += '&' + encodeURIComponent(this.name) + '=0';
                }
            });
        }

        $.ajax({
            url: dakhl_admin_obj.ajax_url,
            type: 'POST',
            data: {
                action: 'dakhl_save_options',
                nonce: dakhl_admin_obj.nonce,
                form_data: formData
            },
            success: function (response) {
                $btnText.text(originalText);
                $btn.css('opacity', '1');
                if (response.success) {
                    showToast(response.data.message || dakhl_admin_obj.saved_text, 'success');
                    // Important: Immediately update original baseline values for the current modal and form
                    if ($currentModal.length) {
                      storeOriginalValues($currentModal);
                    }
                    storeOriginalValues($adminForm);
                    if (response.data && response.data.cache_stats) {
                        $('#dakhl-stat-files').text(response.data.cache_stats.file_count + ' فایل');
                        $('#dakhl-stat-size').text(response.data.cache_stats.total_size_formatted);
                        $('#dakhl-stat-cleanup').text(response.data.cache_stats.last_cleanup);
                        $('#dakhl-card-cache-files').text(response.data.cache_stats.file_count);
                        $('#dakhl-card-cache-size').text(response.data.cache_stats.total_size_formatted);
                    }
                } else {
                    showToast(response.data.message || dakhl_admin_obj.error_text, 'error');
                }
            },
            error: function () {
                $btnText.text(originalText);
                $btn.css('opacity', '1');
                showToast(dakhl_admin_obj.error_text, 'error');
            }
        });
    });

    // 5. CONFIRM MODAL ACTIONS
    $('#btn-discard-changes').on('click', function() {
      // Revert all changes in the pending modal
      if (pendingCloseModal && pendingCloseModal.length) {
        var revertedRadios = {};
        pendingCloseModal.find('input, select, textarea').each(function() {
          var $el = $(this);
          var name = $el.attr('name');
          var original = getElementOriginalVal($el);
          if (typeof original !== 'undefined') {
            if ($el.is(':radio')) {
              if (name && !revertedRadios[name]) {
                revertedRadios[name] = true;
                pendingCloseModal.find('input[type="radio"][name="' + name + '"]').prop('checked', false);
                if (original) {
                  pendingCloseModal.find('input[type="radio"][name="' + name + '"][value="' + original + '"]').prop('checked', true);
                }
                pendingCloseModal.find('input[type="radio"][name="' + name + '"]').trigger('change');
              }
            } else if ($el.is(':checkbox')) {
              $el.prop('checked', original === '1');
              $el.trigger('change.internal').trigger('input');
            } else {
              $el.val(original);
              $el.trigger('change.internal').trigger('input');
            }
          }
        });
        syncCustomSelectsUI();
        syncFieldSegmentedUI();
      }
      
      $confirmModal.removeClass('open');
      var backTarget = pendingBackTarget;
      closeModal(pendingCloseModal);
      if (backTarget && $('#' + backTarget).length) {
        var $backTargetEl = $('#' + backTarget);
        storeOriginalValues($backTargetEl);
        $backTargetEl.addClass('open');
        $('body').css('overflow', 'hidden');
      }
    });

    $('#btn-save-selected').on('click', function() {
      var $btn = $(this);
      var $btnText = $btn.find('.dakhl-btn-text');
      var originalText = $btnText.text();

      // First, find unselected items and revert them
      var revertedRadios = {};
      $('.dakhl-confirm-checkbox').each(function() {
        if (!$(this).is(':checked')) {
          var fieldName = $(this).val();
          var $el = pendingCloseModal.find('[name="' + fieldName + '"]');
          if ($el.length) {
            var original = getElementOriginalVal($el);
            if (typeof original !== 'undefined') {
              if ($el.is(':radio')) {
                if (!revertedRadios[fieldName]) {
                  revertedRadios[fieldName] = true;
                  pendingCloseModal.find('input[type="radio"][name="' + fieldName + '"]').prop('checked', false);
                  if (original) {
                    pendingCloseModal.find('input[type="radio"][name="' + fieldName + '"][value="' + original + '"]').prop('checked', true);
                  }
                  pendingCloseModal.find('input[type="radio"][name="' + fieldName + '"]').trigger('change');
                }
              } else if ($el.is(':checkbox')) {
                $el.prop('checked', original === '1');
                $el.trigger('change.internal').trigger('input');
              } else {
                $el.val(original);
                $el.trigger('change.internal').trigger('input');
              }
            }
          }
        }
      });
      syncCustomSelectsUI();
      syncAllActiveRepeaters();

      // Now AJAX Save
      $btnText.text('در حال ذخیره...');
      $btn.css('opacity', '0.7');

      var formData = $adminForm.serialize();
      $adminForm.find('input[type="checkbox"]:not(:checked)').each(function() {
        if (this.name && !$(this).hasClass('dakhl-confirm-checkbox')) {
          formData += '&' + encodeURIComponent(this.name) + '=0';
        }
      });
      if (pendingCloseModal && pendingCloseModal.length && !$adminForm.has(pendingCloseModal).length) {
        formData += '&' + pendingCloseModal.find('input, select, textarea').serialize();
        pendingCloseModal.find('input[type="checkbox"]:not(:checked)').each(function() {
          if (this.name && !$(this).hasClass('dakhl-confirm-checkbox')) {
            formData += '&' + encodeURIComponent(this.name) + '=0';
          }
        });
      }
      var backTarget = pendingBackTarget;

      $.ajax({
        url: dakhl_admin_obj.ajax_url,
        type: 'POST',
        data: {
          action: 'dakhl_save_options',
          nonce: dakhl_admin_obj.nonce,
          form_data: formData
        },
        success: function (response) {
          $btnText.text(originalText);
          $btn.css('opacity', '1');
          if (response.success) {
            showToast(response.data.message || dakhl_admin_obj.saved_text, 'success');
            if (pendingCloseModal && pendingCloseModal.length) {
              storeOriginalValues(pendingCloseModal);
            }
            storeOriginalValues($adminForm);
            if (response.data && response.data.cache_stats) {
              $('#dakhl-stat-files').text(response.data.cache_stats.file_count + ' فایل');
              $('#dakhl-stat-size').text(response.data.cache_stats.total_size_formatted);
              $('#dakhl-stat-cleanup').text(response.data.cache_stats.last_cleanup);
              $('#dakhl-card-cache-files').text(response.data.cache_stats.file_count);
              $('#dakhl-card-cache-size').text(response.data.cache_stats.total_size_formatted);
            }
            $confirmModal.removeClass('open');
            closeModal(pendingCloseModal);
            if (backTarget && $('#' + backTarget).length) {
              var $backTargetEl = $('#' + backTarget);
              storeOriginalValues($backTargetEl);
              $backTargetEl.addClass('open');
              $('body').css('overflow', 'hidden');
            }
          } else {
            showToast(response.data.message || dakhl_admin_obj.error_text, 'error');
          }
        },
        error: function () {
          $btnText.text(originalText);
          $btn.css('opacity', '1');
          showToast(dakhl_admin_obj.error_text, 'error');
        }
      });
    });

    // 6. CHIC CUSTOM SELECT IMPLEMENTATION
    function initCustomSelects() {
      $('.dakhl-custom-select-init').each(function () {
        var $select = $(this);
        if ($select.next('.dakhl-chic-select').length) {
          $select.next('.dakhl-chic-select').remove();
        }

        var $options = $select.find('option');
        var selectedText = $options.filter(':selected').text();
        var chevronIcon = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M7.41 8.59L12 13.17l4.59-4.58L18 10l-6 6-6-6 1.41-1.41z"/></svg>';

        var $chicSelect = $('<div class="dakhl-chic-select"></div>');
        var $trigger = $('<div class="dakhl-chic-select-trigger"><span>' + selectedText + '</span>' + chevronIcon + '</div>');
        var $optionsContainer = $('<div class="dakhl-chic-select-options"></div>');

        $options.each(function () {
          var $opt = $(this);
          var isSelected = $opt.is(':selected') ? ' selected' : '';
          var $chicOption = $('<div class="dakhl-chic-option' + isSelected + '" data-value="' + $opt.val() + '">' + $opt.text() + '</div>');
          $optionsContainer.append($chicOption);
        });

        $chicSelect.append($trigger).append($optionsContainer);
        $select.after($chicSelect);

        $trigger.on('click', function (e) {
          e.stopPropagation();
          $('.dakhl-chic-select').not($chicSelect).removeClass('open');
          $chicSelect.toggleClass('open');
        });

        $optionsContainer.on('click', '.dakhl-chic-option', function (e) {
          e.stopPropagation();
          var val = $(this).data('value');
          var text = $(this).text();

          $chicSelect.find('.dakhl-chic-option').removeClass('selected');
          $(this).addClass('selected');
          
          $trigger.find('span').text(text);
          $select.val(val).trigger('change'); 
          $chicSelect.removeClass('open');
        });
      });
    }
    
    function syncCustomSelectsUI() {
      initCustomSelects();
    }
    
    initCustomSelects();

    $(document).on('click', function (e) {
      if (!$(e.target).closest('.dakhl-chic-select').length) {
        $('.dakhl-chic-select').removeClass('open');
      }
    });

    // 7. LOGO TYPE TOGGLE
    // 7. LOGO TYPE TOGGLE & PREVIEW SYNC
    function updateLogoPreview() {
      var type = $('#header_logo_type').val();
      var text = $('#header_logo_text_input').val() || 'رخسار';
      var badge = $('#header_logo_badge_input').val() || 'ر';
      var badgeColor = $('#header_logo_badge_color').val() || '#FFB800';
      var imgSrc = $('#header_logo_image').val();
      var logoHeight = $('#header_logo_height').val() || 48;

      if (type === 'image') {
        $('.logo-text-fields').slideUp(200);
        $('.logo-image-fields').slideDown(200);
        $('#dakhl-preview-text-logo').hide();
        $('#dakhl-preview-img-logo').show();
        if (imgSrc) {
          $('#dakhl-preview-img-el').attr('src', imgSrc);
        }
        $('#dakhl-preview-img-el').css({
          'height': logoHeight + 'px',
          'max-height': logoHeight + 'px'
        });
      } else {
        $('.logo-image-fields').slideUp(200);
        $('.logo-text-fields').slideDown(200);
        $('#dakhl-preview-img-logo').hide();
        $('#dakhl-preview-text-logo').css('display', 'flex');
        $('#dakhl-preview-text-el').text(text);
        $('#dakhl-preview-badge-el').text(badge).css('background', badgeColor);
      }

      // Update active state on preset color chips
      $('.dakhl-badge-color-preset').each(function() {
        if ($(this).data('color').toLowerCase() === badgeColor.toLowerCase()) {
          $(this).addClass('active');
        } else {
          $(this).removeClass('active');
        }
      });
    }

    $('#header_logo_type').on('change', updateLogoPreview);
    $('#header_logo_height').on('input change', function() {
      var h = $(this).val();
      $('#header-logo-height-val').text(h + 'px');
      $('#dakhl-preview-img-el').css({
        'height': h + 'px',
        'max-height': h + 'px'
      });
    });
    $('#header_logo_text_input').on('input', function() {
      $('#dakhl-preview-text-el').text($(this).val() || 'رخسار');
    });
    $('#header_logo_badge_input').on('input', function() {
      $('#dakhl-preview-badge-el').text($(this).val() || 'ر');
    });
    $('#header_logo_badge_color').on('input change', function() {
      var color = $(this).val();
      $('#dakhl-preview-badge-el').css('background', color);
      $('.dakhl-badge-color-preset').each(function() {
        $(this).toggleClass('active', $(this).data('color').toLowerCase() === color.toLowerCase());
      });
    });

    // 8. WP MEDIA UPLOADER & LOGO
    $('#upload-logo-btn').on('click', function (e) {
      e.preventDefault();
      var customUploader = wp.media({
        title: 'انتخاب تصویر لوگو',
        button: { text: 'استفاده از این تصویر' },
        multiple: false
      });
      customUploader.on('select', function () {
        var attachment = customUploader.state().get('selection').first().toJSON();
        $('#header_logo_image').val(attachment.url).trigger('change');
        $('#logo-thumb-wrap').html('<img src="' + attachment.url + '" class="dakhl-media-thumb-img" alt="لوگو">');
        $('#remove-logo-btn').show();
        updateLogoPreview();
      });
      customUploader.open();
    });

    $('#remove-logo-btn').on('click', function (e) {
      e.preventDefault();
      $('#header_logo_image').val('').trigger('change');
      $('#logo-thumb-wrap').html('<div class="dakhl-media-thumb-empty"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>');
      $(this).hide();
      updateLogoPreview();
    });

    // 8.01 PWA APP ICON UPLOADER
    $('#upload-pwa-icon-btn').on('click', function (e) {
      e.preventDefault();
      var customUploader = wp.media({
        title: 'انتخاب آیکون اپلیکیشن (PWA)',
        button: { text: 'استفاده از این آیکون' },
        library: { type: 'image' },
        multiple: false
      });
      customUploader.on('select', function () {
        var attachment = customUploader.state().get('selection').first().toJSON();
        var iconUrl = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
        $('#pwa_icon_id').val(attachment.id).trigger('change');
        $('#pwa-icon-thumb-wrap').html('<img src="' + iconUrl + '" class="dakhl-media-thumb-img" alt="آیکون">');
        $('#remove-pwa-icon-btn').show();
      });
      customUploader.open();
    });

    $('#remove-pwa-icon-btn').on('click', function (e) {
      e.preventDefault();
      $('#pwa_icon_id').val('0').trigger('change');
      $('#pwa-icon-thumb-wrap').html('<div class="dakhl-media-thumb-empty"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect><line x1="12" y1="18" x2="12.01" y2="18"></line></svg></div>');
      $(this).hide();
    });

    // 8.02 PWA NOTICE ICON UPLOADER
    $('#upload-pwa-notice-icon-btn').on('click', function (e) {
      e.preventDefault();
      var customUploader = wp.media({
        title: 'انتخاب آیکون اعلان ورودی اپلیکیشن',
        button: { text: 'استفاده از این آیکون' },
        library: { type: 'image' },
        multiple: false
      });
      customUploader.on('select', function () {
        var attachment = customUploader.state().get('selection').first().toJSON();
        var iconUrl = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
        $('#pwa_notice_icon_id').val(attachment.id).trigger('change');
        $('#pwa-notice-icon-thumb-wrap').html('<img src="' + iconUrl + '" class="dakhl-media-thumb-img" alt="آیکون اعلان">');
        $('#remove-pwa-notice-icon-btn').show();
      });
      customUploader.open();
    });

    $('#remove-pwa-notice-icon-btn').on('click', function (e) {
      e.preventDefault();
      $('#pwa_notice_icon_id').val('0').trigger('change');
      $('#pwa-notice-icon-thumb-wrap').html('<div class="dakhl-media-thumb-empty"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg></div>');
      $(this).hide();
    });

    // 8.1 COLOR PRESETS FOR BADGE
    $('.dakhl-badge-color-preset').on('click', function (e) {
      e.preventDefault();
      var targetInput = $(this).data('target');
      var color = $(this).data('color');
      $(targetInput).val(color).trigger('change');
      $('#dakhl-preview-badge-el').css('background', color);
      $('.dakhl-badge-color-preset').removeClass('active');
      $(this).addClass('active');
    });

    // 8.2 SEARCH BANNER UPLOADER & TOGGLES
    $('#upload-search-banner-btn').on('click', function (e) {
      e.preventDefault();
      var customUploader = wp.media({
        title: 'انتخاب تصویر بنر تبلیغاتی جستجو',
        button: { text: 'استفاده از این بنر' },
        multiple: false
      });
      customUploader.on('select', function () {
        var attachment = customUploader.state().get('selection').first().toJSON();
        $('#header_search_banner_image').val(attachment.url).trigger('change');
        $('#search-banner-preview-img').attr('src', attachment.url);
        $('#search-banner-preview-wrap').show();
        $('#remove-search-banner-btn').show();
      });
      customUploader.open();
    });

    $('#remove-search-banner-btn').on('click', function (e) {
      e.preventDefault();
      $('#header_search_banner_image').val('').trigger('change');
      $('#search-banner-preview-wrap').hide();
      $(this).hide();
    });

    $('#header_search_enable_banner').on('change', function () {
      if ($(this).is(':checked')) {
        $('.search-banner-fields').slideDown(200);
      } else {
        $('.search-banner-fields').slideUp(200);
      }
    });

    // ==========================================
    // 8.3 TOP PROMO BAR (GIF / ANIMATED TEXT)
    // ==========================================
    function updateTopbarLivePreview() {
      var type = $('#header_topbar_type').val();
      var isGif = (type === 'gif');
      
      if (isGif) {
        $('#dakhl-preview-topbar-gif').css('display', 'flex');
        $('#dakhl-preview-topbar-text-wrap').css('display', 'none');
        $('.topbar-gif-fields').show();
        $('.topbar-text-fields').hide();
        
        var imgUrl = $('#header_topbar_image').val();
        var hDesktop = $('#header_topbar_height_desktop').val() || 55;
        $('#dakhl-preview-topbar-gif').css('height', hDesktop + 'px');
        
        if (imgUrl) {
          $('#dakhl-preview-topbar-img-el').attr('src', imgUrl).show();
          $('#dakhl-preview-topbar-img-placeholder').hide();
        } else {
          $('#dakhl-preview-topbar-img-el').hide();
          $('#dakhl-preview-topbar-img-placeholder').show();
        }
      } else {
        $('#dakhl-preview-topbar-gif').css('display', 'none');
        $('#dakhl-preview-topbar-text-wrap').css('display', 'flex');
        $('.topbar-gif-fields').hide();
        $('.topbar-text-fields').show();
        
        var text = $('#header_topbar_text').val() || 'متن اعلان تستی';
        var badge = $('#header_topbar_badge_text').val();
        var btn = $('#header_topbar_btn_text').val();
        var anim = $('#header_topbar_animation').val();
        var bgColor = $('#header_topbar_bg_color').val();
        var textColor = $('#header_topbar_text_color').val();
        
        $('#dakhl-preview-topbar-msg').text(text).attr('class', 'dakhl-topbar-anim-' + anim);
        if (badge) {
          $('#dakhl-preview-topbar-badge').text(badge).show();
        } else {
          $('#dakhl-preview-topbar-badge').hide();
        }
        
        if (btn) {
          if (!$('#dakhl-preview-topbar-btn').length) {
            $('#dakhl-preview-topbar-text-wrap').append('<span id="dakhl-preview-topbar-btn" style="background: rgba(255,255,255,0.25); color: inherit; padding: 3px 10px; border-radius: 6px; font-size: 11.5px;"></span>');
          }
          $('#dakhl-preview-topbar-btn').text(btn).show();
        } else {
          $('#dakhl-preview-topbar-btn').hide();
        }
        
        $('#dakhl-preview-topbar-text-wrap').css({
          'background': bgColor,
          'color': textColor
        });
      }
    }

    $('#header_topbar_type, #header_topbar_animation, #header_topbar_height_desktop').on('change input', updateTopbarLivePreview);
    $('#header_topbar_text, #header_topbar_badge_text, #header_topbar_btn_text').on('input', updateTopbarLivePreview);
    
    $('#header_topbar_bg_color').on('input change', function() {
      $('#header_topbar_bg_color_hex').val($(this).val());
      updateTopbarLivePreview();
    });
    $('#header_topbar_bg_color_hex').on('input change', function() {
      $('#header_topbar_bg_color').val($(this).val());
      updateTopbarLivePreview();
    });
    $('#header_topbar_text_color').on('input change', function() {
      $('#header_topbar_text_color_hex').val($(this).val());
      updateTopbarLivePreview();
    });
    $('#header_topbar_text_color_hex').on('input change', function() {
      $('#header_topbar_text_color').val($(this).val());
      updateTopbarLivePreview();
    });

    $('.dakhl-topbar-bg-preset').on('click', function(e) {
      e.preventDefault();
      var c = $(this).data('color');
      $('#header_topbar_bg_color').val(c);
      $('#header_topbar_bg_color_hex').val(c);
      updateTopbarLivePreview();
    });

    // Uploader for Desktop Topbar Image/GIF
    $('#upload-topbar-img-btn').on('click', function(e) {
      e.preventDefault();
      var customUploader = wp.media({
        title: 'انتخاب تصویر یا گیف بنر بالای هدر',
        button: { text: 'استفاده از این تصویر / گیف' },
        multiple: false
      });
      customUploader.on('select', function() {
        var attachment = customUploader.state().get('selection').first().toJSON();
        $('#header_topbar_image').val(attachment.url).trigger('change');
        $('#topbar-img-thumb-wrap').html('<img src="' + attachment.url + '" class="dakhl-media-thumb-img" alt="بنر بالای هدر" style="width: 100%; height: 100%; object-fit: cover;">');
        $('#remove-topbar-img-btn').show();
        updateTopbarLivePreview();
      });
      customUploader.open();
    });

    $('#remove-topbar-img-btn').on('click', function(e) {
      e.preventDefault();
      $('#header_topbar_image').val('').trigger('change');
      $('#topbar-img-thumb-wrap').html('<div class="dakhl-media-thumb-empty" style="font-size: 12px; color: #94a3b8;">هیچ گیف یا تصویری انتخاب نشده است</div>');
      $(this).hide();
      updateTopbarLivePreview();
    });

    // Uploader for Mobile Topbar Image/GIF
    $('#upload-topbar-img-mobile-btn').on('click', function(e) {
      e.preventDefault();
      var customUploader = wp.media({
        title: 'انتخاب تصویر یا گیف موبایل بنر بالای هدر',
        button: { text: 'استفاده از این تصویر / گیف' },
        multiple: false
      });
      customUploader.on('select', function() {
        var attachment = customUploader.state().get('selection').first().toJSON();
        $('#header_topbar_image_mobile').val(attachment.url).trigger('change');
        $('#topbar-img-mobile-thumb-wrap').html('<img src="' + attachment.url + '" class="dakhl-media-thumb-img" alt="بنر موبایل" style="width: 100%; height: 100%; object-fit: cover;">');
        $('#remove-topbar-img-mobile-btn').show();
      });
      customUploader.open();
    });

    $('#remove-topbar-img-mobile-btn').on('click', function(e) {
      e.preventDefault();
      $('#header_topbar_image_mobile').val('').trigger('change');
      $('#topbar-img-mobile-thumb-wrap').html('<div class="dakhl-media-thumb-empty" style="font-size: 12px; color: #94a3b8;">در صورت خالی بودن، تصویر دسکتاپ ریسپانسیو خواهد شد</div>');
      $(this).hide();
    });

    // ==========================================
    // 8.4 CUSTOM LOGIN URL & ADMIN SECURITY
    // ==========================================
    function updateCustomLoginDisplay() {
      var isEnabled = $('#custom_login_enable').is(':checked');
      var base = $('#dakhl-login-url-base').text().trim();
      var slug = $('#custom_login_slug_input').val() ? $('#custom_login_slug_input').val().trim() : 'my-login';
      
      // Sanitize slug on typing: lowercase, alphanumeric and dashes
      slug = slug.toLowerCase().replace(/[^a-z0-9-_]/g, '-').replace(/-+/g, '-');
      
      if (isEnabled) {
        $('.custom-login-fields').slideDown(200);
        $('#dakhl-login-status-badge').css({
          'background': '#ecfdf5',
          'color': '#059669',
          'border-color': '#a7f3d0'
        });
        $('#dakhl-login-status-text').text('آدرس ورود اختصاصی فعال است');
        
        var fullUrl = base + slug;
        $('#dakhl-full-login-url-display').text(fullUrl);
        $('#dakhl-open-login-url-btn').attr('href', fullUrl);
      } else {
        $('.custom-login-fields').slideUp(200);
        $('#dakhl-login-status-badge').css({
          'background': '#fef3c7',
          'color': '#b45309',
          'border-color': '#fde68a'
        });
        $('#dakhl-login-status-text').text('غیرفعال (آدرس پیش‌فرض wp-login.php)');
        
        var defaultUrl = base + 'wp-login.php';
        $('#dakhl-full-login-url-display').text(defaultUrl);
        $('#dakhl-open-login-url-btn').attr('href', defaultUrl);
      }
    }

    $('#custom_login_enable').on('change', updateCustomLoginDisplay);
    $('#custom_login_slug_input').on('input', updateCustomLoginDisplay);

    $('#dakhl-copy-login-url-btn').on('click', function(e) {
      e.preventDefault();
      var url = $('#dakhl-full-login-url-display').text().trim();
      if (!url) return;

      var $btn = $(this);
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(url).then(function() {
          showCopySuccess($btn);
        });
      } else {
        var $temp = $('<input>');
        $('body').append($temp);
        $temp.val(url).select();
        document.execCommand('copy');
        $temp.remove();
        showCopySuccess($btn);
      }
    });

    function showCopySuccess($btn) {
      var originalHtml = $btn.html();
      $btn.html('<span class="copy-icon" style="color: #ffffff !important; font-weight: 900; margin-left: 4px;">✓</span> <span class="copy-text" style="color: #ffffff !important; font-weight: 800;">کپی شد!</span>');
      setTimeout(function() {
        $btn.html(originalHtml);
      }, 2000);
    }

    $(document).on('click', '.dakhl-copy-shortcode-btn', function(e) {
      e.preventDefault();
      var code = $(this).data('shortcode') || $(this).siblings('code').text().trim();
      if (!code) return;

      var $btn = $(this);
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(code).then(function() {
          showCopySuccess($btn);
        });
      } else {
        var $temp = $('<input>');
        $('body').append($temp);
        $temp.val(code).select();
        document.execCommand('copy');
        $temp.remove();
        showCopySuccess($btn);
      }
    });

    $('#header_search_enable_popular').on('change', function () {
      if ($(this).is(':checked')) {
        $('.search-popular-fields').slideDown(200);
      } else {
        $('.search-popular-fields').slideUp(200);
      }
    });

    // 8.3 POPULAR SEARCH TAGS MANAGER
    function initPopularTagsManager() {
      var $hiddenInput = $('#header_search_popular_keywords');
      var $tagsList = $('#dakhl-tags-list');
      var $newTagInput = $('#dakhl-new-tag-input');
      var $addTagBtn = $('#dakhl-add-tag-btn');

      if (!$hiddenInput.length || !$tagsList.length) return;

      function renderTags() {
        var rawVal = $hiddenInput.val() || '';
        var tags = rawVal.split(',').map(function (t) { return t.trim(); }).filter(function (t) { return t.length > 0; });
        $tagsList.empty();

        tags.forEach(function (tag, index) {
          var $tagEl = $('<div class="dakhl-tag-item" data-index="' + index + '">' +
            '<span class="dakhl-tag-text" contenteditable="true" spellcheck="false" title="برای ویرایش کلیک کنید">' + $('<div>').text(tag).html() + '</span>' +
            '<button type="button" class="dakhl-tag-delete" title="حذف">&times;</button>' +
          '</div>');
          $tagsList.append($tagEl);
        });
      }

      function updateHiddenFromDOM() {
        var tags = [];
        $tagsList.find('.dakhl-tag-text').each(function () {
          var t = $(this).text().trim();
          if (t.length > 0) tags.push(t);
        });
        $hiddenInput.val(tags.join(', ')).trigger('change');
      }

      renderTags();

      $tagsList.on('click', '.dakhl-tag-delete', function (e) {
        e.preventDefault();
        $(this).closest('.dakhl-tag-item').remove();
        updateHiddenFromDOM();
      });

      $tagsList.on('blur', '.dakhl-tag-text', function () {
        updateHiddenFromDOM();
      });

      $tagsList.on('keydown', '.dakhl-tag-text', function (e) {
        if (e.key === 'Enter') {
          e.preventDefault();
          $(this).blur();
        }
      });

      function addNewTag() {
        var val = $newTagInput.val().trim();
        if (!val) return;
        var rawVal = $hiddenInput.val() || '';
        var tags = rawVal.split(',').map(function (t) { return t.trim(); }).filter(function (t) { return t.length > 0; });
        tags.push(val);
        $hiddenInput.val(tags.join(', ')).trigger('change');
        $newTagInput.val('');
        renderTags();
      }

      $addTagBtn.on('click', function (e) {
        e.preventDefault();
        addNewTag();
      });

      $newTagInput.on('keydown', function (e) {
        if (e.key === 'Enter') {
          e.preventDefault();
          addNewTag();
        }
      });
    }

    initPopularTagsManager();

    // 8.4 NAVIGATION MENU HOVER & ACCENT COLOR PREVIEW
    $('#header_menu_hover_style').on('change', function() {
      var style = $(this).val();
      $('#dakhl-preview-menu-list').removeClass('style-line style-capsule style-glow').addClass('style-' + style);
    });

    $('#header_menu_accent_color').on('input change', function() {
      var color = $(this).val();
      $('#dakhl-preview-menu-list').css('--menu-preview-accent', color);
      $('.dakhl-badge-color-preset[data-target="#header_menu_accent_color"]').each(function() {
        $(this).toggleClass('active', $(this).data('color').toLowerCase() === color.toLowerCase());
      });
    });

    $('#mega_menu_tab_accent_color').on('input change', function() {
      var color = $(this).val();
      $('.dakhl-badge-color-preset[data-target="#mega_menu_tab_accent_color"]').each(function() {
        $(this).toggleClass('active', $(this).data('color').toLowerCase() === color.toLowerCase());
      });
    });

    function getCatBtnPalette(hex) {
      hex = (hex || '#008060').replace(/^#/, '');
      var r, g, b;
      if (hex.length === 3) {
        r = parseInt(hex.charAt(0) + hex.charAt(0), 16);
        g = parseInt(hex.charAt(1) + hex.charAt(1), 16);
        b = parseInt(hex.charAt(2) + hex.charAt(2), 16);
      } else if (hex.length === 6) {
        r = parseInt(hex.substring(0, 2), 16);
        g = parseInt(hex.substring(2, 4), 16);
        b = parseInt(hex.substring(4, 6), 16);
      } else {
        r = 0; g = 128; b = 96;
      }

      var brightness = (r * 299 + g * 587 + b * 114) / 1000;
      var isLight = brightness > 215;

      function rgbToHex(nr, ng, nb) {
        nr = Math.max(0, Math.min(255, Math.round(nr)));
        ng = Math.max(0, Math.min(255, Math.round(ng)));
        nb = Math.max(0, Math.min(255, Math.round(nb)));
        return '#' + ((1 << 24) + (nr << 16) + (ng << 8) + nb).toString(16).slice(1);
      }

      var accentBg = isLight ? 'rgba(15, 23, 42, 0.05)' : 'rgba(' + r + ', ' + g + ', ' + b + ', 0.08)';
      var accentBorder = isLight ? 'rgba(15, 23, 42, 0.15)' : 'rgba(' + r + ', ' + g + ', ' + b + ', 0.22)';
      var badgeEnd = isLight ? '#0f172a' : rgbToHex(r + (255 - r) * 0.35, g + (255 - g) * 0.35, b + (255 - b) * 0.35);

      if (isLight) {
        return {
          start: '#' + hex,
          end: rgbToHex(r * 0.92, g * 0.92, b * 0.92),
          shadow: 'rgba(15, 23, 42, 0.08)',
          accent: '#0f172a',
          accent_bg: accentBg,
          accent_border: accentBorder,
          badge_end: badgeEnd
        };
      } else {
        return {
          start: '#' + hex,
          end: rgbToHex(r * 0.80, g * 0.80, b * 0.80),
          shadow: 'rgba(' + r + ', ' + g + ', ' + b + ', 0.30)',
          accent: '#' + hex,
          accent_bg: accentBg,
          accent_border: accentBorder,
          badge_end: badgeEnd
        };
      }
    }

    function updateCatBtnLivePreview() {
      var bg = $('#header_category_btn_bg').val() || '#008060';
      var color = $('#header_category_btn_color').val() || '#ffffff';
      var pal = getCatBtnPalette(bg);

      $('#dakhl-cat-btn-preview, #dakhl-cart-btn-preview').css({
        'background': 'linear-gradient(135deg, ' + pal.start + ' 0%, ' + pal.end + ' 100%)',
        'color': color,
        'box-shadow': '0 4px 16px ' + pal.shadow
      });
      $('#dakhl-cat-btn-preview-icon, #dakhl-cat-btn-preview svg, #dakhl-cat-btn-preview svg path, #dakhl-cat-btn-preview svg g').css({
        'fill': color,
        'color': color
      });
      $('#dakhl-cart-btn-preview svg, #dakhl-cart-btn-preview svg path, #dakhl-cart-btn-preview svg line').css({
        'stroke': color,
        'color': color
      });
      $('#dakhl-cart-btn-preview span').css({
        'color': color
      });
    }

    $('#header_category_btn_bg').on('input change', function() {
      var color = $(this).val();
      $('.dakhl-badge-color-preset[data-target="#header_category_btn_bg"]').each(function() {
        $(this).toggleClass('active', $(this).data('color').toLowerCase() === color.toLowerCase());
      });
      if ($('#mega_menu_tab_accent_color').length) {
        $('#mega_menu_tab_accent_color').val(color).trigger('input');
      }
      updateCatBtnLivePreview();
    });

    $('#header_category_btn_color').on('input change', function() {
      var color = $(this).val();
      $('.dakhl-badge-color-preset[data-target="#header_category_btn_color"]').each(function() {
        $(this).toggleClass('active', $(this).data('color').toLowerCase() === color.toLowerCase());
      });
      updateCatBtnLivePreview();
    });

    if ($('#dakhl-cat-btn-preview').length) {
      updateCatBtnLivePreview();
    }

    var catIconTimer = null;
    $('#header_category_btn_icon').on('input keyup change paste', function() {
      var iconName = $(this).val().trim();
      if (!iconName) return;
      clearTimeout(catIconTimer);
      catIconTimer = setTimeout(function() {
        var ajaxUrl = (typeof dakhl_admin_obj !== 'undefined' && dakhl_admin_obj.ajax_url) ? dakhl_admin_obj.ajax_url : (typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php');
        var nonce = (typeof dakhl_admin_obj !== 'undefined' && dakhl_admin_obj.nonce) ? dakhl_admin_obj.nonce : '';

        $.ajax({
          url: ajaxUrl,
          type: 'POST',
          data: {
            action: 'dakhl_get_icon_svg',
            icon: iconName,
            nonce: nonce
          },
          success: function(res) {
            if (res.success && res.data) {
              $('#dakhl-cat-btn-preview-icon').html(res.data);
              updateCatBtnLivePreview();
            }
          }
        });
      }, 100);
    });

    var genericIconTimer = null;
    $(document).on('input keyup change paste', '.dakhl-icon-input', function() {
      var $input = $(this);
      var previewSelector = $input.data('preview');
      var iconName = $input.val().trim();
      if (!iconName || !previewSelector) return;
      
      clearTimeout(genericIconTimer);
      genericIconTimer = setTimeout(function() {
        var ajaxUrl = (typeof dakhl_admin_obj !== 'undefined' && dakhl_admin_obj.ajax_url) ? dakhl_admin_obj.ajax_url : (typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php');
        var nonce = (typeof dakhl_admin_obj !== 'undefined' && dakhl_admin_obj.nonce) ? dakhl_admin_obj.nonce : '';

        $.ajax({
          url: ajaxUrl,
          type: 'POST',
          data: {
            action: 'dakhl_get_icon_svg',
            icon: iconName,
            nonce: nonce
          },
          success: function(res) {
            if (res.success && res.data) {
              $(previewSelector).html(res.data);
            }
          }
        });
      }, 120);
    });

    // 8.5 MEGA MENU LIVE PREVIEW & BANNER CONTROLS
    var gradientsMap = {
      'theme': 'linear-gradient(135deg, var(--dakhl-primary, #0284c7) 0%, var(--dakhl-secondary, #0369a1) 100%)',
      'ruby': 'linear-gradient(135deg, #e11d48 0%, #be123c 100%)',
      'emerald': 'linear-gradient(135deg, #059669 0%, #10b981 100%)',
      'cyber': 'linear-gradient(135deg, #7c3aed 0%, #a855f7 100%)',
      'ocean': 'linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%)',
      'aurora': 'linear-gradient(135deg, #0284c7 0%, #38bdf8 100%)',
      'sunset': 'linear-gradient(135deg, #ea580c 0%, #f97316 100%)',
      'rose': 'linear-gradient(135deg, #db2777 0%, #f472b6 100%)',
      'coral': 'linear-gradient(135deg, #f43f5e 0%, #fb7185 100%)',
      'amber': 'linear-gradient(135deg, #d97706 0%, #f59e0b 100%)',
      'teal': 'linear-gradient(135deg, #0d9488 0%, #2dd4bf 100%)',
      'lime': 'linear-gradient(135deg, #65a30d 0%, #84cc16 100%)',
      'orchid': 'linear-gradient(135deg, #c026d3 0%, #e879f9 100%)',
      'charcoal': 'linear-gradient(135deg, #1e293b 0%, #475569 100%)',
      'bronze': 'linear-gradient(135deg, #b45309 0%, #f59e0b 100%)',
      'indigo': 'linear-gradient(135deg, #4338ca 0%, #6366f1 100%)',
      'violet': 'linear-gradient(135deg, #9333ea 0%, #c084fc 100%)',
      'tangerine': 'linear-gradient(135deg, #f97316 0%, #fb923c 100%)',
      'earth': 'linear-gradient(135deg, #78350f 0%, #a16207 100%)',
      'cyan': 'linear-gradient(135deg, #0891b2 0%, #38bdf8 100%)',
      'crimson': 'linear-gradient(135deg, #dc2626 0%, #f87171 100%)',
      'ochre': 'linear-gradient(135deg, #ca8a04 0%, #fde047 100%)',
      'galaxy': 'linear-gradient(135deg, #6366f1 0%, #a855f7 100%)',
      'honey': 'linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%)',
      'lavender': 'linear-gradient(135deg, #a855f7 0%, #e879f9 100%)',
      'oxford': 'linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%)',
      'forest': 'linear-gradient(135deg, #15803d 0%, #4ade80 100%)',
      'aqua': 'linear-gradient(135deg, #06b6d4 0%, #38bdf8 100%)',
      'carbon': 'linear-gradient(135deg, #0f172a 0%, #334155 100%)',
      'espresso': 'linear-gradient(135deg, #713f12 0%, #a16207 100%)',
      'olive': 'linear-gradient(135deg, #4d7c0f 0%, #84cc16 100%)',
      'gold': 'linear-gradient(135deg, #FFB800 0%, #F59E0B 100%)',
      'obsidian': 'linear-gradient(135deg, #0f172a 0%, #1e293b 100%)'
    };

    $('#mega_menu_banner_enable').on('change', function() {
      if ($(this).is(':checked')) {
        $('.mega-banner-options-wrapper').slideDown(200);
        $('#dakhl-mega-preview-wrapper').slideDown(200);
      } else {
        $('.mega-banner-options-wrapper').slideUp(200);
        $('#dakhl-mega-preview-wrapper').slideUp(200);
      }
    });

    $('#mega_menu_banner_type').on('change', function() {
      var type = $(this).val();
      if (type === 'image_banner') {
        $('.mega-gradient-fields').slideUp(200);
        $('.mega-image-fields').slideDown(200);
        $('#dakhl-mega-preview-card').hide();
        $('#dakhl-mega-preview-img-wrap').show();
      } else {
        $('.mega-image-fields').slideUp(200);
        $('.mega-gradient-fields').slideDown(200);
        $('#dakhl-mega-preview-img-wrap').hide();
        $('#dakhl-mega-preview-card').show();
      }
    });

    $('.dakhl-gradient-chip').on('click', function() {
      $('.dakhl-gradient-chip').removeClass('active');
      $(this).addClass('active');
      $(this).find('input[type="radio"]').prop('checked', true).trigger('change');
      var grad = $(this).data('gradient');
      if (gradientsMap[grad]) {
        $('#dakhl-mega-preview-card').css('background', gradientsMap[grad]);
      }
    });

    $('#mega_menu_banner_title_input').on('input', function() {
      $('#dakhl-mega-prev-title').text($(this).val() || 'فروش ویژه');
    });

    $('#mega_menu_banner_subtitle_input').on('input', function() {
      $('#dakhl-mega-prev-subtitle').text($(this).val() || '');
    });

    $('#mega_menu_banner_btn_input').on('input', function() {
      $('#dakhl-mega-prev-btn').text($(this).val() || 'مشاهده');
    });

    $('#upload-mega-banner-btn').on('click', function (e) {
      e.preventDefault();
      var customUploader = wp.media({
        title: 'انتخاب تصویر بنر مگامنو',
        button: { text: 'استفاده از این بنر' },
        multiple: false
      });
      customUploader.on('select', function () {
        var attachment = customUploader.state().get('selection').first().toJSON();
        $('#mega_menu_banner_image').val(attachment.url).trigger('change');
        $('#mega-banner-preview-img').attr('src', attachment.url);
        $('#dakhl-mega-prev-img').attr('src', attachment.url);
        $('#mega-banner-preview-wrap').show();
        $('#remove-mega-banner-btn').show();
      });
      customUploader.open();
    });

    $('#remove-mega-banner-btn').on('click', function (e) {
      e.preventDefault();
      $('#mega_menu_banner_image').val('').trigger('change');
      $('#mega-banner-preview-wrap').hide();
      $(this).hide();
    });

    // TOAST NOTIFICATION HELPER (DYNAMIC ISLAND STYLE)
    function showToast(message, type) {
      var $toast = $('#dakhl-toast');
      var iconHtml = type === 'success' 
        ? '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>'
        : '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>';
      
      $toast.removeClass('success error show').addClass(type);
      $toast.html('<div class="dakhl-toast-icon">' + iconHtml + '</div><div class="dakhl-toast-text">' + message + '</div>');
      
      // Stop previous timers
      if ($toast.data('timeout')) {
        clearTimeout($toast.data('timeout'));
      }
      
      // Show (with slight delay to trigger CSS transition)
      setTimeout(function() {
        $toast.addClass('show');
      }, 10);
      
      var timeout = setTimeout(function() {
        $toast.removeClass('show');
      }, 3500);
      
      $toast.data('timeout', timeout);
    }

    // 9. ACTION ROWS & GLOBAL EDIT MODAL
    var $globalEditModal = $('#dakhl-global-edit-modal');
    var $editInputContainer = $('#dakhl-edit-input-container');
    var $editTitle = $('#dakhl-edit-modal-title');
    var $editIcon = $('#dakhl-edit-modal-icon');
    var currentEditingRow = null;

    $('.dakhl-trigger-edit').on('click', function(e) {
      if($(e.target).closest('input, select, textarea, button, .dakhl-toggle, .dakhl-image-remove-btn').length) return;

      var $row = $(this);
      currentEditingRow = $row;
      
      var fieldName = $row.data('field');
      var type = $row.data('type') || 'text';
      var title = $row.data('title');
      
      // WP Media Uploader Integration
      if (type === 'image') {
          var customUploader = wp.media({
              title: 'انتخاب ' + title,
              button: { text: 'استفاده از این تصویر' },
              multiple: false
          });
          customUploader.on('select', function () {
              var attachment = customUploader.state().get('selection').first().toJSON();
              $row.find('input[type="hidden"]').val(attachment.url).trigger('change');
              
              var $preview = $row.find('.dakhl-action-image-preview');
              if ($preview.length) {
                  $preview.attr('src', attachment.url).show();
                  $row.find('.dakhl-image-remove-btn').css('display', 'flex');
                  $row.find('.dakhl-image-placeholder').hide();
              } else {
                  $row.find('.dakhl-action-value').text('تصویر انتخاب شد');
              }
          });
          customUploader.open();
          currentEditingRow = null;
          return;
      }
      
      $editTitle.text(title);
      
      // Copy the icon and its inline style for color
      var $sourceIcon = currentEditingRow.find('.dakhl-action-icon');
      $editIcon.html($sourceIcon.html());
      
      var bgColor = $sourceIcon.css('background-color');
      var textColor = $sourceIcon.css('color');
      $editIcon.css({
          'background': bgColor,
          'color': textColor
      });
      
      var currentValue = currentEditingRow.find('input[type="hidden"]').val();
      
      $editInputContainer.empty();
      if (type === 'select') {
         // Custom iOS style list
         var $list = $('<div>', { class: 'dakhl-modal-options-list' });
         currentEditingRow.find('.dakhl-hidden-options option').each(function() {
             var optVal = $(this).attr('value');
             var optText = $(this).text();
             var isSelected = (optVal === currentValue);
             
             var checkIcon = '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>';
             
             var $opt = $('<div>', { 
                 class: 'dakhl-modal-option ' + (isSelected ? 'selected' : ''),
                 'data-value': optVal
             });
             $opt.html(optText + '<div class="dakhl-modal-option-check">' + checkIcon + '</div>');
             
             $opt.on('click', function() {
                 $list.find('.dakhl-modal-option').removeClass('selected');
                 $(this).addClass('selected');
                 // Create a hidden temp input so the save logic works
                 $editInputContainer.find('input[name="'+fieldName+'_temp"]').val($(this).data('value'));
                 $editInputContainer.find('input[name="'+fieldName+'_temp"]').data('text', $(this).text());
             });
             
             $list.append($opt);
         });
         
         // Hidden input to store selected value
         var $hiddenInput = $('<input>', { type: 'hidden', name: fieldName + '_temp' });
         $hiddenInput.val(currentValue);
         $hiddenInput.data('text', currentEditingRow.find('.dakhl-hidden-options option[value="'+currentValue+'"]').text());
         
         $editInputContainer.append($list).append($hiddenInput);
         
      } else if (type === 'textarea') {
         var $textarea = $('<textarea>', { class: 'dakhl-textarea', name: fieldName + '_temp', rows: 4 });
         $textarea.val(currentValue);
         $editInputContainer.append($textarea);
      } else {
         var $input = $('<input>', { type: type, class: 'dakhl-input', name: fieldName + '_temp', placeholder: title });
         if (currentEditingRow.find('.dakhl-action-value').css('direction') === 'ltr') {
             $input.css('direction', 'ltr').css('text-align', 'left');
         }
         $input.val(currentValue);
         $editInputContainer.append($input);
      }
      
      $globalEditModal.addClass('active');
    });

    // Remove Image Action
    $(document).on('click', '.dakhl-image-remove-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var $container = $(this).closest('.dakhl-action-box');
        $container.find('input[type="hidden"]').val('').trigger('change');
        $container.find('.dakhl-action-image-preview').hide().attr('src', '');
        $(this).hide();
        $container.find('.dakhl-image-placeholder').show();
    });

    // Close Modal when clicking outside
    $globalEditModal.on('click', function(e) {
        if($(e.target).is('.dakhl-edit-modal-overlay')) {
            $globalEditModal.removeClass('active');
            currentEditingRow = null;
        }
    });

    $('#dakhl-edit-modal-save').on('click', function() {
      if(!currentEditingRow) return;
      
      var type = currentEditingRow.data('type') || 'text';
      var newValue = '';
      var displayValue = '';
      
      if (type === 'select') {
          var $tempInput = $editInputContainer.find('input[type="hidden"]');
          newValue = $tempInput.val();
          displayValue = $tempInput.data('text');
      } else {
          var $tempInput = $editInputContainer.find('input:not([type="hidden"]), textarea');
          newValue = $tempInput.val();
          displayValue = newValue;
      }
      
      currentEditingRow.find('input[type="hidden"]').val(newValue).trigger('change');
      
      if(!displayValue || displayValue.trim() === '') {
          displayValue = 'بدون مقدار';
      }
      currentEditingRow.find('.dakhl-action-value').text(displayValue);
      
      $globalEditModal.removeClass('active');
      currentEditingRow = null;
    });

    // ==========================================
    // MOBILE HEADER SERVICES REPEATER MANAGEMENT
    // ==========================================
    function syncMobileServicesJSON() {
      var items = [];
      $('#dakhl-mobile-services-repeater .dakhl-service-repeater-item').each(function(idx) {
        var $el = $(this);
        $el.attr('data-index', idx);
        $el.find('.dakhl-item-badge').text('#' + (idx + 1));
        
        var title = $el.find('.item-field-title').val() || '';
        var link = $el.find('.item-field-link').val() || '#';
        var iconType = $el.find('.item-field-icon-type').val() || 'icon';
        var icon = $el.find('.item-field-icon').val() || 'category';
        var image = $el.find('.item-field-image').val() || '';
        var isPrimary = $el.find('.item-field-primary').is(':checked') ? '1' : '0';

        // Update card title
        $el.find('.item-card-title').text(title.trim() ? title : 'آیتم #' + (idx + 1));
        if (isPrimary === '1') {
          if ($el.find('.dakhl-primary-tag').length === 0) {
            $el.find('.item-card-title').after('<span class="dakhl-primary-tag" style="font-size: 10.5px; background: #fee2e2; color: #ef4444; padding: 2px 7px; border-radius: 6px; font-weight: 700; margin-right: 6px;">شاخص / رنگی</span>');
          } else {
            $el.find('.dakhl-primary-tag').show();
          }
        } else {
          $el.find('.dakhl-primary-tag').hide();
        }

        items.push({
          title: title,
          link: link,
          icon_type: iconType,
          icon: icon,
          image: image,
          is_primary: isPrimary
        });
      });

      $('#mobile_header_services_items').val(JSON.stringify(items));
    }

    // Segmented Button Toggle for Mobile Service Icon Type
    $(document).on('click', '.dakhl-type-btn', function(e) {
      e.preventDefault();
      var $btn = $(this);
      var $parent = $btn.closest('.dakhl-service-repeater-item');
      var type = $btn.data('type');
      
      $btn.siblings('.dakhl-type-btn').removeClass('is-active').css({
        background: 'transparent',
        color: '#64748b',
        boxShadow: 'none'
      });
      $btn.addClass('is-active').css({
        background: '#ffffff',
        color: '#0f172a',
        boxShadow: '0 1px 3px rgba(0,0,0,0.05)'
      });
      
      $parent.find('.item-field-icon-type').val(type);
      
      if (type === 'image') {
        $parent.find('.icon-source-wrapper').hide();
        $parent.find('.image-source-wrapper').show();
      } else {
        $parent.find('.image-source-wrapper').hide();
        $parent.find('.icon-source-wrapper').show();
      }
      syncMobileServicesJSON();
    });

    // Add New Service Item
    $('#dakhl-add-mobile-service-item').on('click', function(e) {
      e.preventDefault();
      var newIndex = $('#dakhl-mobile-services-repeater .dakhl-service-repeater-item').length;
      var newHtml = '<div class="dakhl-service-repeater-item" data-index="' + newIndex + '" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; margin-bottom: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.03);">' +
            '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">' +
                '<div style="display: flex; align-items: center; gap: 8px;">' +
                    '<span class="dakhl-item-badge" style="font-size: 11px; background: #f1f5f9; padding: 2px 8px; border-radius: 6px; font-weight: 700; color: #475569;">#' + (newIndex + 1) + '</span>' +
                    '<strong class="item-card-title" style="font-size: 13px; color: #0f172a;">آیتم جدید</strong>' +
                '</div>' +
                '<button type="button" class="dakhl-btn-remove-item dakhl-remove-service-btn" style="background: transparent; border: none; color: #ef4444; cursor: pointer; padding: 2px;" title="حذف این آیتم">' +
                    '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
                '</button>' +
            '</div>' +
            '<div style="display: grid; grid-template-columns: repeat(12, 1fr); gap: 10px;">' +
                '<div style="grid-column: span 6;">' +
                    '<label style="display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 4px;">عنوان:</label>' +
                    '<input type="text" class="dakhl-input item-field-title" placeholder="مثلاً: سرویس جدید" style="font-size: 12px; padding: 7px 10px;">' +
                '</div>' +
                '<div style="grid-column: span 6;">' +
                    '<label style="display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 4px;">لینک مقصد (URL):</label>' +
                    '<input type="text" class="dakhl-input item-field-link" value="#" placeholder="مثلاً: /shop" style="direction: ltr; text-align: left; font-size: 12px; padding: 7px 10px;">' +
                '</div>' +
                '<div style="grid-column: span 12; margin-top: 4px;">' +
                    '<label style="display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 6px;">نوع نماد گرافیکی:</label>' +
                    '<div class="dakhl-service-type-toggle" style="display: flex; gap: 6px; background: #f8fafc; padding: 3px; border-radius: 8px; border: 1px solid #e2e8f0; width: fit-content;">' +
                        '<button type="button" class="dakhl-type-btn is-active" data-type="icon" style="border: none; background: #ffffff; color: #0f172a; font-weight: 700; font-size: 11px; padding: 5px 12px; border-radius: 6px; cursor: pointer; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">کتابخانه آیکون‌ها</button>' +
                        '<button type="button" class="dakhl-type-btn" data-type="image" style="border: none; background: transparent; color: #64748b; font-weight: 700; font-size: 11px; padding: 5px 12px; border-radius: 6px; cursor: pointer;">تصویر اختصاصی</button>' +
                    '</div>' +
                    '<input type="hidden" class="item-field-icon-type" value="icon">' +
                '</div>' +
                '<div class="icon-source-wrapper" style="grid-column: span 12;">' +
                    '<label style="display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 4px;">نام آیکون کتابخانه:</label>' +
                    '<div style="display: flex; gap: 6px; align-items: center;">' +
                        '<input type="text" class="dakhl-input item-field-icon dakhl-icon-input" data-preview="#service-icon-prev-' + newIndex + '" value="category" placeholder="category" style="direction: ltr; font-family: monospace; font-size: 12px; padding: 7px 10px; font-weight: 700; flex: 1;">' +
                        '<span id="service-icon-prev-' + newIndex + '" style="width: 34px; height: 34px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">' +
                            '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><rect x="3" y="3" width="7" height="7" rx="2"></rect><rect x="14" y="3" width="7" height="7" rx="2"></rect><rect x="14" y="14" width="7" height="7" rx="2"></rect><rect x="3" y="14" width="7" height="7" rx="2"></rect></svg>' +
                        '</span>' +
                        '<a href="/wp-admin/admin.php?page=dakhl-icons" target="_blank" class="dakhl-btn-secondary" style="white-space: nowrap; font-size: 11px; padding: 6px 10px; text-decoration: none;">کتابخانه</a>' +
                    '</div>' +
                '</div>' +
                '<div class="image-source-wrapper" style="grid-column: span 12; display: none;">' +
                    '<label style="display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 4px;">آدرس یا انتخاب تصویر:</label>' +
                    '<div style="display: flex; gap: 6px; align-items: center;">' +
                        '<input type="text" class="dakhl-input item-field-image" placeholder="آدرس تصویر یا انتخاب از رسانه" style="direction: ltr; text-align: left; font-size: 11.5px; padding: 7px 10px; flex: 1;">' +
                        '<button type="button" class="dakhl-btn-secondary dakhl-upload-service-img-btn" style="white-space: nowrap; font-size: 11px; padding: 6px 10px;">رسانه</button>' +
                    '</div>' +
                '</div>' +
                '<div style="grid-column: span 12; margin-top: 4px; padding-top: 6px; border-top: 1px dashed #f1f5f9;">' +
                    '<label style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: #334155; cursor: pointer;">' +
                        '<input type="checkbox" class="item-field-primary" value="1">' +
                        '<span>آیتم ویژه / شاخص (پس‌زمینه رنگی برجسته)</span>' +
                    '</label>' +
                '</div>' +
            '</div>' +
        '</div>';
      $('#dakhl-mobile-services-repeater').append(newHtml);
      syncMobileServicesJSON();
    });

    // Remove Service Item
    $(document).on('click', '.dakhl-remove-service-btn', function(e) {
      e.preventDefault();
      $(this).closest('.dakhl-service-repeater-item').fadeOut(200, function() {
        $(this).remove();
        syncMobileServicesJSON();
      });
    });

    // Media Upload for Service Item Image
    $(document).on('click', '.dakhl-upload-service-img-btn', function(e) {
      e.preventDefault();
      var $btn = $(this);
      var $input = $btn.closest('.image-source-wrapper').find('.item-field-image');
      
      var customUploader = wp.media({
        title: 'انتخاب تصویر آیکون سرویس موبایل',
        button: { text: 'استفاده از این تصویر' },
        multiple: false
      }).on('select', function() {
        var attachment = customUploader.state().get('selection').first().toJSON();
        $input.val(attachment.url).trigger('change');
      }).open();
    });

    // Trigger sync on input change in repeater
    $(document).on('input change', '#dakhl-mobile-services-repeater input', function() {
      syncMobileServicesJSON();
    });

    // --- MOBILE BOTTOM NAVIGATION (DOCK) REPEATER & DISPLAY RULES ---
    function syncMobileBottomNavJSON() {
      var items = [];
      $('#dakhl-bottom-nav-repeater .dakhl-bnav-repeater-item').each(function() {
        var $row = $(this);
        var title = $row.find('.bnav-field-title').val() || '';
        var link = $row.find('.bnav-field-link').val() || '#';
        var iconType = $row.find('.bnav-field-icon-type').val() || 'icon';
        var icon = $row.find('.bnav-field-icon').val() || 'home';
        var image = $row.find('.bnav-field-image').val() || '';
        var badge = $row.find('.bnav-field-badge').val() || 'none';
        var activeRule = $row.find('.bnav-field-active-rule').val() || 'auto';

        items.push({
          title: title,
          link: link,
          icon_type: iconType,
          icon: icon,
          image: image,
          badge: badge,
          active_rule: activeRule
        });
      });

      $('#mobile_bottom_nav_items').val(JSON.stringify(items));
    }

    // Toggle Specific Pages Box based on display mode
    $('#mobile_bottom_nav_display_mode').on('change', function() {
      var mode = $(this).val();
      if (mode === 'specific_pages' || mode === 'exclude_pages') {
        $('#dakhl-bnav-specific-pages-wrap').stop(true, true).slideDown(200);
      } else {
        $('#dakhl-bnav-specific-pages-wrap').stop(true, true).slideUp(200);
      }
    });

    // Checkboxes sync for specific pages
    $(document).on('change', '.dakhl-bnav-page-cb', function() {
      var selected = [];
      $('.dakhl-bnav-page-cb:checked').each(function() {
        selected.push($(this).val());
      });
      $('#mobile_bottom_nav_specific_pages').val(selected.join(','));
    });

    // Segmented toggle for Bottom Nav Icon Type
    $(document).on('click', '.dakhl-bnav-type-btn', function(e) {
      e.preventDefault();
      var $btn = $(this);
      var $parent = $btn.closest('.dakhl-bnav-repeater-item');
      var type = $btn.data('type');

      $btn.siblings('.dakhl-bnav-type-btn').removeClass('is-active').css({
        background: 'transparent',
        color: '#64748b'
      });
      $btn.addClass('is-active').css({
        background: '#0f172a',
        color: '#ffffff'
      });

      $parent.find('.bnav-field-icon-type').val(type);

      if (type === 'image') {
        $parent.find('.bnav-icon-source-wrapper').hide();
        $parent.find('.bnav-image-source-wrapper').show();
      } else {
        $parent.find('.bnav-image-source-wrapper').hide();
        $parent.find('.bnav-icon-source-wrapper').show();
      }
      syncMobileBottomNavJSON();
    });

    // Add New Bottom Nav Item
    $('#dakhl-add-bottom-nav-item').on('click', function(e) {
      e.preventDefault();
      var newIndex = $('#dakhl-bottom-nav-repeater .dakhl-bnav-repeater-item').length;
      var uniqueId = Date.now();
      var newHtml = '<div class="dakhl-bnav-repeater-item" data-index="' + newIndex + '" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 20px; padding: 16px; margin-bottom: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.02);">' +
          '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px;">' +
              '<div style="display: flex; align-items: center; gap: 8px;">' +
                  '<span class="dakhl-item-badge" style="font-size: 11px; background: #e2e8f0; padding: 3px 10px; border-radius: 100px; font-weight: 800; color: #1e293b;">#' + (newIndex + 1) + '</span>' +
                  '<strong class="bnav-card-title" style="font-size: 13.5px; color: #0f172a;">گزینه جدید</strong>' +
              '</div>' +
              '<button type="button" class="dakhl-btn-remove-item dakhl-remove-bnav-btn" style="width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: #fee2e2; border: none; color: #ef4444; cursor: pointer; transition: all 0.2s ease;" title="حذف این گزینه">' +
                  '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
              '</button>' +
          '</div>' +
          '<div style="display: grid; grid-template-columns: repeat(12, 1fr); gap: 10px;">' +
              '<div style="grid-column: span 6;">' +
                  '<label style="display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 5px;">عنوان متنی گزینه:</label>' +
                  '<input type="text" class="dakhl-input bnav-field-title" placeholder="مثلاً: خانه، فروشگاه" style="font-size: 12px; padding: 8px 14px; border-radius: 100px; background: #ffffff;">' +
              '</div>' +
              '<div style="grid-column: span 6;">' +
                  '<label style="display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 5px;">لینک مقصد:</label>' +
                  '<input type="text" class="dakhl-input bnav-field-link" value="#" placeholder="مثلاً: /shop یا #drawer" style="direction: ltr; text-align: left; font-size: 12px; padding: 8px 14px; border-radius: 100px; background: #ffffff;">' +
                  '<span style="font-size: 10px; color: #94a3b8; display: block; margin-top: 3px;">برای باز کردن منوی کشویی موبایل از <code>#drawer</code> استفاده کنید.</span>' +
              '</div>' +
              '<div style="grid-column: span 12; margin-top: 2px;">' +
                  '<div class="dakhl-bnav-type-toggle" style="display: inline-flex; gap: 4px; background: #e2e8f0; padding: 3px; border-radius: 100px;">' +
                      '<button type="button" class="dakhl-bnav-type-btn is-active" data-type="icon" style="border: none; background: #0f172a; color: #ffffff; font-weight: 700; font-size: 11px; padding: 5px 14px; border-radius: 100px; cursor: pointer; transition: all 0.2s ease;">کتابخانه آیکون‌ها</button>' +
                      '<button type="button" class="dakhl-bnav-type-btn" data-type="image" style="border: none; background: transparent; color: #64748b; font-weight: 700; font-size: 11px; padding: 5px 14px; border-radius: 100px; cursor: pointer; transition: all 0.2s ease;">تصویر اختصاصی / آیکون سفارشی</button>' +
                  '</div>' +
                  '<input type="hidden" class="bnav-field-icon-type" value="icon">' +
              '</div>' +
              '<div class="bnav-icon-source-wrapper" style="grid-column: span 12;">' +
                  '<label style="display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 5px;">نام آیکون از کتابخانه:</label>' +
                  '<div style="display: flex; gap: 8px; align-items: center;">' +
                      '<input type="text" class="dakhl-input bnav-field-icon dakhl-icon-input" data-preview="#bnav-icon-prev-' + uniqueId + '" value="home" placeholder="home" style="direction: ltr; font-family: monospace; font-size: 12px; padding: 8px 14px; border-radius: 100px; font-weight: 700; flex: 1; background: #ffffff;">' +
                      '<span id="bnav-icon-prev-' + uniqueId + '" style="width: 36px; height: 36px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 100px;">' +
                          '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>' +
                      '</span>' +
                      '<a href="/wp-admin/admin.php?page=dakhl-icons" target="_blank" class="dakhl-btn-secondary" style="white-space: nowrap; font-size: 11px; padding: 8px 16px; border-radius: 100px; text-decoration: none;">کتابخانه آیکون‌ها</a>' +
                  '</div>' +
              '</div>' +
              '<div class="bnav-image-source-wrapper" style="grid-column: span 12; display: none;">' +
                  '<label style="display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 5px;">آدرس یا انتخاب تصویر:</label>' +
                  '<div style="display: flex; gap: 8px; align-items: center;">' +
                      '<input type="text" class="dakhl-input bnav-field-image" placeholder="آدرس تصویر یا انتخاب از رسانه" style="direction: ltr; text-align: left; font-size: 11.5px; padding: 8px 14px; border-radius: 100px; flex: 1; background: #ffffff;">' +
                      '<button type="button" class="dakhl-btn-secondary dakhl-upload-bnav-img-btn" style="white-space: nowrap; font-size: 11px; padding: 8px 16px; border-radius: 100px;">انتخاب از رسانه</button>' +
                  '</div>' +
              '</div>' +
              '<div style="grid-column: span 6; margin-top: 4px;">' +
                  '<label style="display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 5px;">نشانگر روی آیکون:</label>' +
                  '<select class="dakhl-input bnav-field-badge" style="width: 100%; border-radius: 100px; font-size: 11.5px; padding: 8px 14px; background: #ffffff;">' +
                      '<option value="none">بدون نشانگر</option>' +
                      '<option value="cart_count">تعداد سبد خرید ووکامرس</option>' +
                      '<option value="dot">نقطه قرمز اعلان</option>' +
                  '</select>' +
              '</div>' +
              '<div style="grid-column: span 6; margin-top: 4px;">' +
                  '<label style="display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 5px;">شرط فعال بودن این گزینه:</label>' +
                  '<select class="dakhl-input bnav-field-active-rule" style="width: 100%; border-radius: 100px; font-size: 11.5px; padding: 8px 14px; background: #ffffff;">' +
                      '<option value="auto">تشخیص خودکار از روی آدرس صفحه</option>' +
                      '<option value="home">صفحه اصلی</option>' +
                      '<option value="shop">فروشگاه و دسته‌بندی‌ها</option>' +
                      '<option value="cart">سبد خرید</option>' +
                      '<option value="account">حساب کاربری</option>' +
                      '<option value="none">هیچ‌وقت فعال نباشد</option>' +
                  '</select>' +
              '</div>' +
          '</div>' +
      '</div>';
      $('#dakhl-bottom-nav-repeater').append(newHtml);
      syncMobileBottomNavJSON();
    });

    // Remove Bottom Nav Item
    $(document).on('click', '.dakhl-remove-bnav-btn', function(e) {
      e.preventDefault();
      $(this).closest('.dakhl-bnav-repeater-item').fadeOut(200, function() {
        $(this).remove();
        // Re-index badges
        $('#dakhl-bottom-nav-repeater .dakhl-bnav-repeater-item').each(function(idx) {
          $(this).attr('data-index', idx);
          $(this).find('.dakhl-item-badge').text('#' + (idx + 1));
        });
        syncMobileBottomNavJSON();
      });
    });

    // Live update card title on title input
    $(document).on('input', '.bnav-field-title', function() {
      var val = $(this).val().trim();
      $(this).closest('.dakhl-bnav-repeater-item').find('.bnav-card-title').text(val || 'گزینه جدید');
      syncMobileBottomNavJSON();
    });

    // Media Upload for Bottom Nav Image
    $(document).on('click', '.dakhl-upload-bnav-img-btn', function(e) {
      e.preventDefault();
      var $btn = $(this);
      var $input = $btn.closest('.bnav-image-source-wrapper').find('.bnav-field-image');

      var customUploader = wp.media({
        title: 'انتخاب تصویر آیکون نوار پایین موبایل',
        button: { text: 'استفاده از این تصویر' },
        multiple: false
      }).on('select', function() {
        var attachment = customUploader.state().get('selection').first().toJSON();
        $input.val(attachment.url).trigger('change');
      }).open();
    });

    // Sync on any input / select change inside Bottom Nav repeater
    $(document).on('input change', '#dakhl-bottom-nav-repeater input, #dakhl-bottom-nav-repeater select', function() {
      syncMobileBottomNavJSON();
    });

    // --- POPULAR SEARCH TAGS (EXACT DESKTOP PILLS STYLE) ---
    function syncMobilePopularTagsJSON() {
      var tags = [];
      $('#dakhl-mobile-trend-tags-container .dakhl-trend-tag').each(function() {
        var tag = $(this).attr('data-tag') || $(this).find('span').text().trim();
        if (tag) {
          tags.push(tag);
        }
      });
      $('#mobile_search_popular_tags').val(JSON.stringify(tags));
    }

    $('#dakhl-add-mobile-trend-btn').on('click', function(e) {
      e.preventDefault();
      var val = $('#dakhl-mobile-trend-input').val().trim();
      if (val !== '') {
        var html = '<span class="dakhl-trend-tag" data-tag="' + val + '" style="display: inline-flex; align-items: center; gap: 6px; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 4px 10px; border-radius: 20px; font-size: 11.5px; font-weight: 600; color: #334155;">' +
          '<span>' + val + '</span>' +
          '<button type="button" class="remove-mobile-trend-btn" style="background: transparent; border: none; color: #94a3b8; cursor: pointer; font-size: 13px; line-height: 1; padding: 0;" title="حذف">&times;</button>' +
        '</span>';
        $('#dakhl-mobile-trend-tags-container').append(html);
        $('#dakhl-mobile-trend-input').val('').focus();
        syncMobilePopularTagsJSON();
      }
    });

    $('#dakhl-mobile-trend-input').on('keydown', function(e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        $('#dakhl-add-mobile-trend-btn').trigger('click');
      }
    });

    $(document).on('click', '.remove-mobile-trend-btn', function(e) {
      e.preventDefault();
      $(this).closest('.dakhl-trend-tag').fadeOut(150, function() {
        $(this).remove();
        syncMobilePopularTagsJSON();
      });
    });

    // --- MOBILE SEARCH BAR LIVE PREVIEW CONTROLS ---
    $('#mobile_search_placeholder_text').on('input change', function() {
      var text = $(this).val().trim();
      $('#prev-search-placeholder-text').text(text !== '' ? text : 'جستجو در');
    });

    $('#mobile_search_show_logo').on('change', function() {
      if ($(this).is(':checked')) {
        $('#dakhl-mobile-search-logo-settings-wrap').slideDown(200);
        $('#prev-search-logo-img').fadeIn(150);
      } else {
        $('#dakhl-mobile-search-logo-settings-wrap').slideUp(200);
        $('#prev-search-logo-img').fadeOut(150);
      }
    });

    $('#mobile_search_logo_img').on('input change', function() {
      var url = $(this).val().trim();
      if (url !== '') {
        $('#prev-search-logo-img').attr('src', url).show();
      }
    });

    $('#mobile_search_logo_height').on('input change', function() {
      var h = $(this).val();
      $('#mobile-search-logo-height-val').text(h + 'px');
      $('#prev-search-logo-img').css({
        'height': h + 'px',
        'max-height': h + 'px'
      });
    });

    // Media Upload for Search Bar Logo
    $('#dakhl-upload-search-logo-btn').on('click', function(e) {
      e.preventDefault();
      var customUploader = wp.media({
        title: 'انتخاب لوگوی داخل نوار جستجوی موبایل',
        button: { text: 'استفاده از این لوگو' },
        multiple: false
      }).on('select', function() {
        var attachment = customUploader.state().get('selection').first().toJSON();
        $('#mobile_search_logo_img').val(attachment.url).trigger('change');
      }).open();
    });

    // Media Upload for Search Overlay Banner
    $('#dakhl-upload-search-banner-btn').on('click', function(e) {
      e.preventDefault();
      var customUploader = wp.media({
        title: 'انتخاب بنر صفحه جستجوی موبایل',
        button: { text: 'استفاده از این بنر' },
        multiple: false
      }).on('select', function() {
        var attachment = customUploader.state().get('selection').first().toJSON();
        $('#mobile_search_banner_image').val(attachment.url).trigger('change');
      }).open();
    });

    // --- DESKTOP FOOTER LIVE PREVIEW CONTROLS ---
    function updateFooterLivePreview() {
      var accent = $('#footer_desktop_accent_color').val() || '#008060';
      var btnColor = $('#footer_desktop_btn_color').val() || '#ffffff';
      var bgColor = $('#footer_desktop_bg_color').val() || '#ffffff';
      var pal = getCatBtnPalette(accent);

      $('#dakhl-footer-desktop-live-preview-box').css('background', bgColor);
      
      $('#prev-footer-phone-text').css({
        'background': pal.accent_bg,
        'border-color': pal.accent_border,
        'color': pal.accent
      });
      $('#prev-footer-phone-text svg').css('color', pal.accent);

      $('#prev-footer-btt-btn').css({
        'background': 'linear-gradient(135deg, ' + pal.start + ' 0%, ' + pal.end + ' 100%)',
        'color': btnColor,
        'box-shadow': '0 4px 12px ' + pal.shadow
      });
      $('#prev-footer-btt-btn svg').css('color', btnColor);

      $('#prev-footer-news-btn').css({
        'background': 'linear-gradient(135deg, ' + pal.start + ' 0%, ' + pal.end + ' 100%)',
        'color': btnColor,
        'box-shadow': '0 3px 10px ' + pal.shadow
      });

      $('.prev-footer-title-bar').css({
        'background': 'linear-gradient(180deg, ' + pal.start + ' 0%, ' + pal.badge_end + ' 100%)',
        'box-shadow': '0 2px 6px ' + pal.shadow
      });

      $('.prev-footer-link-hover').css('color', pal.accent);
    }

    $('#footer_desktop_accent_color').on('input change', function() {
      var color = $(this).val();
      $('.dakhl-badge-color-preset[data-target="#footer_desktop_accent_color"]').each(function() {
        $(this).toggleClass('active', $(this).data('color').toLowerCase() === color.toLowerCase());
      });
      updateFooterLivePreview();
    });

    $('#footer_desktop_btn_color').on('input change', function() {
      var color = $(this).val();
      $('.dakhl-badge-color-preset[data-target="#footer_desktop_btn_color"]').each(function() {
        $(this).toggleClass('active', $(this).data('color').toLowerCase() === color.toLowerCase());
      });
      updateFooterLivePreview();
    });

    $('#footer_desktop_bg_color').on('input change', function() {
      var color = $(this).val();
      $('.dakhl-badge-color-preset[data-target="#footer_desktop_bg_color"]').each(function() {
        $(this).toggleClass('active', $(this).data('color').toLowerCase() === color.toLowerCase());
      });
      updateFooterLivePreview();
    });

    if ($('#dakhl-footer-desktop-live-preview-box').length) {
      updateFooterLivePreview();
    }

    $('#footer_desktop_phone_text').on('input change', function() {
      var val = $(this).val().trim();
      $('#prev-footer-phone-text').text(val !== '' ? val : 'تلفن پشتیبانی: ۶۱۹۳۰۰۰۰ - ۰۲۱');
    });

    $('#footer_desktop_hours_text').on('input change', function() {
      var val = $(this).val().trim();
      $('#prev-footer-hours-text').text(val !== '' ? val : '۷ روز هفته، ۲۴ ساعته پاسخگوی شما هستیم');
    });

    $('#footer_desktop_back_to_top_text').on('input change', function() {
      var val = $(this).val().trim();
      $('#prev-footer-btt-text').text(val !== '' ? val : 'بازگشت به بالا');
    });

    $('#footer_desktop_back_to_top_enable').on('change', function() {
      if ($(this).is(':checked')) {
        $('#prev-footer-btt-wrap').css('display', 'flex');
      } else {
        $('#prev-footer-btt-wrap').hide();
      }
    });

    $('#footer_desktop_custom_logo').on('change', function() {
      if ($(this).is(':checked')) {
        $('#dakhl-footer-desktop-logo-settings-wrap').slideDown(200);
      } else {
        $('#dakhl-footer-desktop-logo-settings-wrap').slideUp(200);
      }
    });

    $('#footer_desktop_logo_img').on('input change', function() {
      var url = $(this).val().trim();
      if (url !== '') {
        $('#prev-footer-logo-img').attr('src', url);
      }
    });

    $('#footer_desktop_logo_height').on('input change', function() {
      var h = $(this).val();
      $('#footer-desktop-logo-height-val').text(h + 'px');
      $('#prev-footer-logo-img').css({
        'height': h + 'px',
        'max-height': h + 'px'
      });
    });

    $('#dakhl-upload-footer-logo-btn').on('click', function(e) {
      e.preventDefault();
      var customUploader = wp.media({
        title: 'انتخاب لوگوی فوتر',
        button: { text: 'استفاده از این لوگو' },
        multiple: false
      }).on('select', function() {
        var attachment = customUploader.state().get('selection').first().toJSON();
        $('#footer_desktop_logo_img').val(attachment.url).trigger('change');
      }).open();
    });

    // --- FOOTER DESKTOP FEATURES REPEATER ---
    function syncFooterFeaturesJSON() {
      var items = [];
      $('#dakhl-footer-features-repeater .dakhl-feature-repeater-item').each(function() {
        var $item = $(this);
        var title = $item.find('.item-field-title').val().trim();
        var link = $item.find('.item-field-link').val().trim();
        var iconType = $item.find('.item-field-icon-type').val() || 'icon';
        var icon = $item.find('.item-field-icon').val().trim();
        var image = $item.find('.item-field-image').val().trim();
        var hoverColor = $item.find('.item-field-hover-color').val() || '';

        items.push({
          title: title,
          link: link,
          icon_type: iconType,
          icon: icon,
          image: image,
          hover_color: hoverColor
        });
      });

      $('#footer_desktop_features_items').val(JSON.stringify(items));

      var $preview = $('#dakhl-footer-desktop-features-preview');
      if ($preview.length) {
        var defaultHover = $('#footer_desktop_features_hover_color').val() || '#ef4056';
        var html = '';
        items.forEach(function(item, idx) {
          if (!item.title) return;
          var hover = item.hover_color || defaultHover;
          var iconContent = '';
          if (item.icon_type === 'image' && item.image) {
            iconContent = '<img src="' + item.image + '" alt="' + item.title + '">';
          } else {
            var $origSvg = $('#footer-feature-icon-prev-' + idx).find('svg');
            if ($origSvg.length) {
              iconContent = $origSvg[0].outerHTML;
            } else {
              iconContent = '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16l-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z"/></svg>';
            }
          }
          html += '<div class="dk-feature-item" style="--dk-item-hover: ' + hover + ';">' +
                    '<div class="feature-icon">' + iconContent + '</div>' +
                    '<span class="feature-item-title">' + item.title + '</span>' +
                  '</div>';
        });
        $preview.html(html);
      }
    }

    // Toggle Icon / Image for Footer Features
    $(document).on('click', '.dakhl-feature-type-btn', function(e) {
      e.preventDefault();
      var $btn = $(this);
      var $parent = $btn.closest('.dakhl-feature-repeater-item');
      var type = $btn.data('type');

      $btn.siblings('.dakhl-feature-type-btn').removeClass('is-active').css({
        background: 'transparent',
        color: '#64748b',
        boxShadow: 'none'
      });
      $btn.addClass('is-active').css({
        background: '#ffffff',
        color: '#0f172a',
        boxShadow: '0 1px 3px rgba(0,0,0,0.05)'
      });

      $parent.find('.item-field-icon-type').val(type);

      if (type === 'image') {
        $parent.find('.icon-source-wrapper').hide();
        $parent.find('.image-source-wrapper').show();
      } else {
        $parent.find('.image-source-wrapper').hide();
        $parent.find('.icon-source-wrapper').show();
      }
      syncFooterFeaturesJSON();
    });

    // Add New Footer Feature Item
    $('#dakhl-add-footer-feature-item').on('click', function(e) {
      e.preventDefault();
      var newIndex = $('#dakhl-footer-features-repeater .dakhl-feature-repeater-item').length;
      var currentHoverColor = $('#footer_desktop_features_hover_color').val() || '#ef4056';
      var newHtml = '<div class="dakhl-feature-repeater-item" data-index="' + newIndex + '" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; margin-bottom: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.03);">' +
            '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">' +
                '<div style="display: flex; align-items: center; gap: 8px;">' +
                    '<span class="dakhl-item-badge" style="font-size: 11px; background: #f1f5f9; padding: 2px 8px; border-radius: 6px; font-weight: 700; color: #475569;">#' + (newIndex + 1) + '</span>' +
                    '<strong class="item-card-title" style="font-size: 13px; color: #0f172a;">مزیت جدید</strong>' +
                '</div>' +
                '<div style="display: flex; align-items: center; gap: 8px;">' +
                    '<label style="display: inline-flex; align-items: center; gap: 5px; font-size: 11px; font-weight: 700; color: #475569; margin: 0; cursor: pointer;" title="رنگ هاور اختصاصی این آیتم">' +
                        '<span>هاور:</span>' +
                        '<input type="color" class="item-field-hover-color" value="' + currentHoverColor + '" style="width: 22px; height: 22px; padding: 0; border: none; border-radius: 6px; cursor: pointer;">' +
                    '</label>' +
                    '<button type="button" class="dakhl-btn-remove-item dakhl-remove-feature-btn" style="background: transparent; border: none; color: #ef4444; cursor: pointer; padding: 2px;" title="حذف این آیتم">' +
                        '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
                    '</button>' +
                '</div>' +
            '</div>' +
            '<div style="display: grid; grid-template-columns: repeat(12, 1fr); gap: 10px;">' +
                '<div style="grid-column: span 6;">' +
                    '<label style="display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 4px;">عنوان مزیت / ویژگی:</label>' +
                    '<input type="text" class="dakhl-input item-field-title" placeholder="مثلاً: تحویل فوق سریع" style="font-size: 12px; padding: 7px 10px;">' +
                '</div>' +
                '<div style="grid-column: span 6;">' +
                    '<label style="display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 4px;">لینک مقصد (URL):</label>' +
                    '<input type="text" class="dakhl-input item-field-link" value="#" placeholder="مثلاً: /terms" style="direction: ltr; text-align: left; font-size: 12px; padding: 7px 10px;">' +
                '</div>' +
                '<div style="grid-column: span 12; margin-top: 4px;">' +
                    '<label style="display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 6px;">نوع نماد گرافیکی:</label>' +
                    '<div class="dakhl-feature-type-toggle" style="display: flex; gap: 6px; background: #f8fafc; padding: 3px; border-radius: 8px; border: 1px solid #e2e8f0; width: fit-content;">' +
                        '<button type="button" class="dakhl-feature-type-btn is-active" data-type="icon" style="border: none; background: #ffffff; color: #0f172a; font-weight: 700; font-size: 11px; padding: 5px 12px; border-radius: 6px; cursor: pointer; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">کتابخانه آیکون‌ها</button>' +
                        '<button type="button" class="dakhl-feature-type-btn" data-type="image" style="border: none; background: transparent; color: #64748b; font-weight: 700; font-size: 11px; padding: 5px 12px; border-radius: 6px; cursor: pointer;">تصویر اختصاصی</button>' +
                    '</div>' +
                    '<input type="hidden" class="item-field-icon-type" value="icon">' +
                '</div>' +
                '<div class="icon-source-wrapper" style="grid-column: span 12;">' +
                    '<label style="display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 4px;">نام آیکون کتابخانه:</label>' +
                    '<div style="display: flex; gap: 6px; align-items: center;">' +
                        '<input type="text" class="dakhl-input item-field-icon dakhl-icon-input" data-preview="#footer-feature-icon-prev-' + newIndex + '" value="fi-sr-shield-check" placeholder="fi-sr-shield-check" style="direction: ltr; font-family: monospace; font-size: 12px; padding: 7px 10px; font-weight: 700; flex: 1;">' +
                        '<span id="footer-feature-icon-prev-' + newIndex + '" style="width: 34px; height: 34px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">' +
                            '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16l-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z"/></svg>' +
                        '</span>' +
                        '<a href="/wp-admin/admin.php?page=dakhl-icons" target="_blank" class="dakhl-btn-secondary" style="white-space: nowrap; font-size: 11px; padding: 6px 10px; text-decoration: none;">کتابخانه</a>' +
                    '</div>' +
                '</div>' +
                '<div class="image-source-wrapper" style="grid-column: span 12; display: none;">' +
                    '<label style="display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 4px;">آدرس یا انتخاب تصویر:</label>' +
                    '<div style="display: flex; gap: 6px; align-items: center;">' +
                        '<input type="text" class="dakhl-input item-field-image" placeholder="آدرس تصویر یا انتخاب از رسانه" style="direction: ltr; text-align: left; font-size: 11.5px; padding: 7px 10px; flex: 1;">' +
                        '<button type="button" class="dakhl-btn-secondary dakhl-upload-feature-img-btn" style="white-space: nowrap; font-size: 11px; padding: 6px 10px;">رسانه</button>' +
                    '</div>' +
                '</div>' +
            '</div>' +
        '</div>';
      $('#dakhl-footer-features-repeater').append(newHtml);
      syncFooterFeaturesJSON();
    });

    // Remove Feature Item
    $(document).on('click', '.dakhl-remove-feature-btn', function(e) {
      e.preventDefault();
      $(this).closest('.dakhl-feature-repeater-item').fadeOut(200, function() {
        $(this).remove();
        syncFooterFeaturesJSON();
      });
    });

    // Media Upload for Feature Item Image
    $(document).on('click', '.dakhl-upload-feature-img-btn', function(e) {
      e.preventDefault();
      var $btn = $(this);
      var $input = $btn.closest('.image-source-wrapper').find('.item-field-image');
      
      var customUploader = wp.media({
        title: 'انتخاب تصویر نماد ویژگی فوتر',
        button: { text: 'استفاده از این تصویر' },
        multiple: false
      }).on('select', function() {
        var attachment = customUploader.state().get('selection').first().toJSON();
        $input.val(attachment.url).trigger('change');
      }).open();
    });

    // Trigger sync on input change in footer features repeater
    $(document).on('input change', '#dakhl-footer-features-repeater input', function() {
      var $card = $(this).closest('.dakhl-feature-repeater-item');
      var title = $card.find('.item-field-title').val().trim();
      $card.find('.item-card-title').text(title !== '' ? title : 'مزیت فوتر');
      syncFooterFeaturesJSON();
    });

    // Footer Features Global Hover Color Picker Presets
    $('#footer_desktop_features_hover_color').on('input change', function() {
      var color = $(this).val();
      $('.dakhl-badge-color-preset[data-target="#footer_desktop_features_hover_color"]').each(function() {
        $(this).toggleClass('active', $(this).data('color').toLowerCase() === color.toLowerCase());
      });
      syncFooterFeaturesJSON();
    });

    // --- FOOTER DESKTOP SOCIALS REPEATER ---
    function syncFooterSocialsJSON() {
      var items = [];
      $('#dakhl-footer-socials-repeater .dakhl-footer-social-row').each(function() {
        var $item = $(this);
        var title = $item.find('.fs-item-title').val().trim();
        var url = $item.find('.fs-item-url').val().trim();
        var icon = $item.find('.fs-item-icon').val().trim();
        var color = $item.find('.fs-item-color').val() || '#334155';

        items.push({
          title: title,
          url: url,
          icon: icon,
          color: color
        });
      });

      $('#footer_desktop_social_items').val(JSON.stringify(items));
    }

    // Add New Footer Social Item
    $('#dakhl-add-footer-social-item').on('click', function(e) {
      e.preventDefault();
      var newIndex = $('#dakhl-footer-socials-repeater .dakhl-footer-social-row').length;
      var newHtml = '<div class="dakhl-footer-social-row" data-index="' + newIndex + '" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 14px; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">' +
            '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">' +
                '<div style="display: flex; align-items: center; gap: 8px;">' +
                    '<span class="dakhl-item-badge" style="font-size: 10.5px; background: #f1f5f9; padding: 2px 7px; border-radius: 6px; font-weight: 700; color: #475569;">#' + (newIndex + 1) + '</span>' +
                    '<strong class="fs-card-title" style="font-size: 13px; color: #0f172a;">شبکه جدید</strong>' +
                '</div>' +
                '<div style="display: flex; align-items: center; gap: 10px;">' +
                    '<label style="display: inline-flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 700; color: #475569; margin: 0; cursor: pointer;" title="رنگ آیکون">' +
                        '<span>رنگ:</span>' +
                        '<input type="color" class="fs-item-color" value="#E1306C" title="انتخاب رنگ آیکون" style="width: 24px; height: 24px; padding: 0; border: none; border-radius: 6px; cursor: pointer;">' +
                    '</label>' +
                    '<button type="button" class="dakhl-remove-footer-social-btn" style="background: transparent; border: none; color: #ef4444; cursor: pointer; padding: 2px;" title="حذف این شبکه">' +
                        '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
                    '</button>' +
                '</div>' +
            '</div>' +
            '<div style="display: grid; grid-template-columns: repeat(12, 1fr); gap: 10px;">' +
                '<div style="grid-column: span 6;">' +
                    '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">عنوان شبکه اجتماعی:</label>' +
                    '<input type="text" class="dakhl-input fs-item-title" placeholder="مثلاً: اینستاگرام" style="font-size: 12px; padding: 7px 10px;">' +
                '</div>' +
                '<div style="grid-column: span 6;">' +
                    '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">لینک مقصد (URL):</label>' +
                    '<input type="text" class="dakhl-input fs-item-url" value="#" placeholder="مثلاً: https://instagram.com/dakhl" style="direction: ltr; text-align: left; font-size: 12px; padding: 7px 10px;">' +
                '</div>' +
                '<div style="grid-column: span 12;">' +
                    '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">نام آیکون از کتابخانه:</label>' +
                    '<div style="display: flex; gap: 6px; align-items: center;">' +
                        '<input type="text" class="dakhl-input fs-item-icon dakhl-icon-input" data-preview="#footer-social-icon-prev-' + newIndex + '" value="instagram" placeholder="instagram یا telegram" style="direction: ltr; font-family: monospace; font-size: 12px; padding: 7px 10px; font-weight: 700; flex: 1;">' +
                        '<span id="footer-social-icon-prev-' + newIndex + '" style="width: 34px; height: 34px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; color: #E1306C;">' +
                            '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>' +
                        '</span>' +
                        '<a href="/wp-admin/admin.php?page=dakhl-icons" target="_blank" class="dakhl-btn-secondary" style="white-space: nowrap; font-size: 11px; padding: 6px 10px; text-decoration: none;">کتابخانه</a>' +
                    '</div>' +
                '</div>' +
            '</div>' +
        '</div>';
      $('#dakhl-footer-socials-repeater').append(newHtml);
      syncFooterSocialsJSON();
    });

    // Remove Footer Social Item
    $(document).on('click', '.dakhl-remove-footer-social-btn', function(e) {
      e.preventDefault();
      $(this).closest('.dakhl-footer-social-row').fadeOut(200, function() {
        $(this).remove();
        syncFooterSocialsJSON();
      });
    });

    // Sync Footer Socials on Input Change
    $(document).on('input change', '#dakhl-footer-socials-repeater input', function() {
      var $row = $(this).closest('.dakhl-footer-social-row');
      var title = $row.find('.fs-item-title').val().trim();
      var color = $row.find('.fs-item-color').val();
      $row.find('.fs-card-title').text(title !== '' ? title : 'شبکه اجتماعی');
      $row.find('span[id^="footer-social-icon-prev-"]').css('color', color);
      syncFooterSocialsJSON();
    });

    // --- FOOTER DESKTOP TRUST BADGES REPEATER & LIVE PREVIEW ---
    function cleanBadgeHtmlJS(html) {
      if (!html || typeof html !== 'string') return '';
      var h = html.trim();
      h = h.replace(/<["'\\\s]+([a-zA-Z0-9]+)/gi, '<$1');
      h = h.replace(/<\/([a-zA-Z0-9]+)\s+>/gi, '</$1>');
      h = h.replace(/\balt=["']\s*(\/?>)/gi, 'alt="" $1');
      h = h.replace(/\b([a-zA-Z\-]+)=(['"])\s+([a-zA-Z\-]+=)/gi, '$1="" $3');
      h = h.replace(/=(['"])([^>"\']*?)\s*(\/?>)/gi, '=$1$2$1$3');
      h = h.replace(/(href|src)=(['"])\s*([^'"]+?)\s*(['"])/gi, function(m, p1, p2, p3, p4) {
        return p1 + '=' + p2 + p3.trim() + p4;
      });
      return h;
    }

    function updateBadgePreview($row) {
      var type = $row.find('.fb-item-type').val();
      var title = ($row.find('.fb-item-title').val() || '').trim();
      var rawHtml = ($row.find('.fb-item-html').val() || '').trim();
      var html = cleanBadgeHtmlJS(rawHtml);
      var image = ($row.find('.fb-item-image').val() || '').trim();
      var $preview = $row.find('.fb-preview-box');

      $row.find('.fb-card-title').text(title !== '' ? title : 'نماد جدید');

      if (type === 'html') {
        $row.find('.fb-mode-html').show();
        $row.find('.fb-mode-image').hide();
        if (html !== '') {
          try {
            $preview.html(html);
          } catch(e) {
            $preview.text(title || 'پیش‌نمایش نماد');
          }
        } else {
          $preview.html('<span style="color: #94a3b8; font-size: 11.5px;">(پیش‌نمایش نماد پس از وارد کردن کد HTML یا اسکریپت نمایش داده می‌شود)</span>');
        }
      } else {
        $row.find('.fb-mode-html').hide();
        $row.find('.fb-mode-image').show();
        if (image !== '') {
          $preview.html('<img src="' + image + '" alt="' + title + '" style="max-height: 60px; max-width: 100%; object-fit: contain;">');
        } else {
          $preview.html('<span style="color: #94a3b8; font-size: 11.5px;">(پیش‌نمایش نماد پس از انتخاب تصویر نمایش داده می‌شود)</span>');
        }
      }
    }

    function syncFooterBadgesJSON() {
      var badges = [];
      $('#dakhl-footer-badges-repeater .dakhl-footer-badge-row').each(function() {
        var $row = $(this);
        var title = ($row.find('.fb-item-title').val() || '').trim();
        var type = $row.find('.fb-item-type').val() || 'html';
        var rawHtml = $row.find('.fb-item-html').val() || '';
        var html = cleanBadgeHtmlJS(rawHtml);
        var image = ($row.find('.fb-item-image').val() || '').trim();
        var link = ($row.find('.fb-item-link').val() || '').trim();

        badges.push({
          title: title,
          type: type,
          html: html,
          image: image,
          link: link
        });
      });

      $('#footer_desktop_badges_items').val(JSON.stringify(badges)).trigger('input');
    }

    // Initialize existing badge previews on load
    $('#dakhl-footer-badges-repeater .dakhl-footer-badge-row').each(function() {
      updateBadgePreview($(this));
    });

    // Badge Row Type Change
    $(document).on('change', '.fb-item-type', function() {
      var $row = $(this).closest('.dakhl-footer-badge-row');
      updateBadgePreview($row);
      syncFooterBadgesJSON();
    });

    // Badge Row Inputs Live Sync & Preview
    $(document).on('input change', '#dakhl-footer-badges-repeater input, #dakhl-footer-badges-repeater textarea', function() {
      var $row = $(this).closest('.dakhl-footer-badge-row');
      updateBadgePreview($row);
      syncFooterBadgesJSON();
    });

    // Auto-clean on blur or paste in badge textarea
    $(document).on('blur paste', '.fb-item-html', function() {
      var $textarea = $(this);
      setTimeout(function() {
        var cleaned = cleanBadgeHtmlJS($textarea.val());
        if (cleaned !== $textarea.val()) {
          $textarea.val(cleaned);
        }
        var $row = $textarea.closest('.dakhl-footer-badge-row');
        updateBadgePreview($row);
        syncFooterBadgesJSON();
      }, 50);
    });

    // Add New Badge Row
    $('#dakhl-add-footer-badge-item').on('click', function(e) {
      e.preventDefault();
      var newIndex = $('#dakhl-footer-badges-repeater .dakhl-footer-badge-row').length;
      var newHtml = '<div class="dakhl-footer-badge-row" data-index="' + newIndex + '" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">' +
            '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">' +
                '<div style="display: flex; align-items: center; gap: 8px;">' +
                    '<span class="dakhl-item-badge" style="font-size: 10.5px; background: #f1f5f9; padding: 2px 7px; border-radius: 6px; font-weight: 700; color: #475569;">#' + (newIndex + 1) + '</span>' +
                    '<strong class="fb-card-title" style="font-size: 13px; color: #0f172a;">نماد جدید</strong>' +
                '</div>' +
                '<button type="button" class="dakhl-remove-footer-badge-btn" style="background: transparent; border: none; color: #ef4444; cursor: pointer; padding: 2px;" title="حذف این نماد">' +
                    '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
                '</button>' +
            '</div>' +
            '<div style="display: grid; grid-template-columns: repeat(12, 1fr); gap: 10px;">' +
                '<div style="grid-column: span 6;">' +
                    '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">عنوان یا نام نماد:</label>' +
                    '<input type="text" class="dakhl-input fb-item-title" placeholder="مثلاً: نماد اعتماد الکترونیکی (اینماد)" style="font-size: 12px; padding: 7px 10px;">' +
                '</div>' +
                '<div style="grid-column: span 6;">' +
                    '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">روش درج نماد:</label>' +
                    '<select class="dakhl-input fb-item-type" style="font-size: 12px; padding: 6px 10px;">' +
                        '<option value="html" selected>کد HTML / اسکریپت اینماد و ساماندهی</option>' +
                        '<option value="image">تصویر و لینک دلخواه</option>' +
                    '</select>' +
                '</div>' +
                '<div class="fb-mode-html" style="grid-column: span 12;">' +
                    '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">کد HTML / جاوااسکریپت اختصاصی نماد:</label>' +
                    '<textarea class="dakhl-input fb-item-html" rows="3" placeholder="کد دریافتی از اینماد یا ساماندهی را اینجا قرار دهید..." style="direction: ltr; font-family: monospace; font-size: 11.5px; line-height: 1.5; padding: 8px 10px; resize: vertical;"></textarea>' +
                '</div>' +
                '<div class="fb-mode-image" style="grid-column: span 12; display: none;">' +
                    '<div style="display: grid; grid-template-columns: repeat(12, 1fr); gap: 10px;">' +
                        '<div style="grid-column: span 7;">' +
                            '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">تصویر لوگوی نماد:</label>' +
                            '<div class="image-source-wrapper" style="display: flex; gap: 6px;">' +
                                '<input type="text" class="dakhl-input fb-item-image" placeholder="آدرس تصویر لوگو" style="direction: ltr; font-size: 12px; padding: 7px 10px; flex: 1;">' +
                                '<button type="button" class="dakhl-btn-secondary dakhl-upload-badge-img-btn" style="white-space: nowrap; font-size: 11px; padding: 6px 10px;">انتخاب تصویر</button>' +
                            '</div>' +
                        '</div>' +
                        '<div style="grid-column: span 5;">' +
                            '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">لینک مقصد کلیک (URL):</label>' +
                            '<input type="text" class="dakhl-input fb-item-link" placeholder="https://..." style="direction: ltr; font-size: 12px; padding: 7px 10px;">' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<div style="grid-column: span 12; margin-top: 4px;">' +
                    '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">پیش‌نمایش زنده نماد:</label>' +
                    '<div class="fb-preview-box" id="fb-preview-' + newIndex + '" style="min-height: 75px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 10px; display: flex; align-items: center; justify-content: center; padding: 8px; overflow: hidden; text-align: center;">' +
                        '<span style="color: #94a3b8; font-size: 11.5px;">(پیش‌نمایش نماد پس از وارد کردن کد یا تصویر نمایش داده می‌شود)</span>' +
                    '</div>' +
                '</div>' +
            '</div>' +
        '</div>';
      $('#dakhl-footer-badges-repeater').append(newHtml);
      syncFooterBadgesJSON();
    });

    // Remove Badge Row
    $(document).on('click', '.dakhl-remove-footer-badge-btn', function(e) {
      e.preventDefault();
      $(this).closest('.dakhl-footer-badge-row').fadeOut(200, function() {
        $(this).remove();
        syncFooterBadgesJSON();
      });
    });

    // Upload Badge Image Button
    $(document).on('click', '.dakhl-upload-badge-img-btn', function(e) {
      e.preventDefault();
      var $btn = $(this);
      var $input = $btn.closest('.image-source-wrapper').find('.fb-item-image');
      var $row = $btn.closest('.dakhl-footer-badge-row');

      var badgeUploader = wp.media({
        title: 'انتخاب تصویر نماد اعتماد یا مجوز',
        button: { text: 'استفاده از این تصویر' },
        multiple: false
      }).on('select', function() {
        var attachment = badgeUploader.state().get('selection').first().toJSON();
        $input.val(attachment.url).trigger('change');
        updateBadgePreview($row);
        syncFooterBadgesJSON();
      }).open();
    });

    // --- CONTACT PAGE FAQ REPEATER ---
    function syncContactFaqJSON() {
      var items = [];
      var pNums = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
      function toFa(n) {
        return String(n).replace(/[0-9]/g, function(d) { return pNums[d]; });
      }

      $('#dakhl-contact-faq-repeater .dakhl-contact-faq-item-card').each(function(idx) {
        var $item = $(this);
        var q = $item.find('.faq-field-question').val().trim();
        var a = $item.find('.faq-field-answer').val().trim();

        // Update badge index
        $item.attr('data-index', idx);
        $item.find('.dakhl-faq-badge-num').text('سوال ' + toFa(idx + 1));

        items.push({
          q: q,
          a: a
        });
      });

      $('#contact_page_faq_items').val(JSON.stringify(items)).trigger('input');
    }

    function addContactFaqCard() {
      var currentCount = $('#dakhl-contact-faq-repeater .dakhl-contact-faq-item-card').length;
      var pNums = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
      var numFa = String(currentCount + 1).replace(/[0-9]/g, function(d) { return pNums[d]; });

      var newHtml = '<div class="dakhl-contact-faq-item-card" data-index="' + currentCount + '" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; position: relative; transition: all 0.2s ease; display: none;">' +
        '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid #edf2f7;">' +
          '<div style="display: flex; align-items: center; gap: 6px;">' +
            '<span class="dakhl-faq-badge-num" style="background: #e2e8f0; color: #334155; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 6px;">سوال ' + numFa + '</span>' +
          '</div>' +
          '<button type="button" class="dakhl-remove-faq-item" style="background: transparent; border: none; color: #ef4444; cursor: pointer; padding: 4px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700;" title="حذف این سوال">' +
            '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
            '<span>حذف</span>' +
          '</button>' +
        '</div>' +
        '<div style="margin-bottom: 8px;">' +
          '<label style="display: block; font-size: 11.5px; font-weight: 800; color: #0f172a; margin-bottom: 4px;">متن پرسش:</label>' +
          '<input type="text" class="dakhl-input faq-field-question" style="margin-bottom: 0; background: #ffffff;" value="" placeholder="متن سوال را اینجا بنویسید...">' +
        '</div>' +
        '<div>' +
          '<label style="display: block; font-size: 11.5px; font-weight: 700; color: #64748b; margin-bottom: 4px;">متن پاسخ کامل:</label>' +
          '<textarea class="dakhl-textarea faq-field-answer" rows="3" style="background: #ffffff;" placeholder="متن پاسخ دقیق به سوال..."></textarea>' +
        '</div>' +
      '</div>';

      var $newEl = $(newHtml);
      $('#dakhl-contact-faq-repeater').append($newEl);
      $newEl.fadeIn(250);
      $newEl.find('.faq-field-question').focus();
      syncContactFaqJSON();
    }

    $(document).on('click', '#dakhl-add-contact-faq-item, #dakhl-add-contact-faq-item-bottom', function(e) {
      e.preventDefault();
      addContactFaqCard();
    });

    $(document).on('click', '.dakhl-remove-faq-item', function(e) {
      e.preventDefault();
      var $card = $(this).closest('.dakhl-contact-faq-item-card');
      $card.fadeOut(200, function() {
        $(this).remove();
        syncContactFaqJSON();
      });
    });

    $(document).on('input change', '#dakhl-contact-faq-repeater input, #dakhl-contact-faq-repeater textarea', function() {
      syncContactFaqJSON();
    });

    // --- CONTACT PAGE SOCIALS & MESSENGERS REPEATER ---
    function syncContactSocialsJSON() {
      var items = [];
      $('#dakhl-contact-socials-repeater .dakhl-contact-social-row').each(function() {
        var $row = $(this);
        var title = $row.find('.cs-item-title').val().trim();
        var url   = $row.find('.cs-item-url').val().trim();
        var icon  = $row.find('.cs-item-icon').val().trim();
        var color = $row.find('.cs-item-color').val() || '#0284c7';

        if (title !== '' || url !== '' || icon !== '') {
          items.push({
            title: title,
            url: url,
            icon: icon,
            color: color
          });
        }
      });
      $('#contact_page_socials_items').val(JSON.stringify(items));
    }

    function addContactSocialCard() {
      var newIndex = $('#dakhl-contact-socials-repeater .dakhl-contact-social-row').length;
      var newHtml = '<div class="dakhl-contact-social-row" data-index="' + newIndex + '" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; position: relative; display: none;">' +
        '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; border-bottom: 1px solid #edf2f7; padding-bottom: 8px;">' +
          '<div style="display: flex; align-items: center; gap: 8px;">' +
            '<span class="dakhl-item-badge" style="font-size: 10.5px; background: #e2e8f0; padding: 2px 7px; border-radius: 6px; font-weight: 800; color: #475569;">#' + (newIndex + 1) + '</span>' +
            '<strong class="cs-card-title" style="font-size: 13px; font-weight: 800; color: #0f172a;">پیام‌رسان جدید</strong>' +
          '</div>' +
          '<div style="display: flex; align-items: center; gap: 10px;">' +
            '<label style="display: inline-flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 700; color: #475569; margin: 0; cursor: pointer;" title="رنگ آیکون و دکمه">' +
              '<span>رنگ:</span>' +
              '<input type="color" class="cs-item-color" value="#0284c7" title="انتخاب رنگ" style="width: 24px; height: 24px; padding: 0; border: none; border-radius: 6px; cursor: pointer;">' +
            '</label>' +
            '<button type="button" class="dakhl-remove-contact-social-btn" style="background: transparent; border: none; color: #ef4444; cursor: pointer; padding: 2px;" title="حذف این پیام‌رسان">' +
              '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
            '</button>' +
          '</div>' +
        '</div>' +
        '<div style="display: flex; flex-direction: column; gap: 8px;">' +
          '<div>' +
            '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">عنوان نمایشی:</label>' +
            '<input type="text" class="dakhl-input cs-item-title" placeholder="مثلاً: تلگرام یا پشتیبانی واتس‌اپ" style="font-size: 12px; padding: 7px 10px; background: #ffffff;">' +
          '</div>' +
          '<div>' +
            '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">لینک پیام‌رسان (URL):</label>' +
            '<input type="text" class="dakhl-input cs-item-url" placeholder="https://..." style="direction: ltr; text-align: left; font-size: 12px; padding: 7px 10px; background: #ffffff;">' +
          '</div>' +
          '<div>' +
            '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">نام آیکون از کتابخانه:</label>' +
            '<div style="display: flex; gap: 6px; align-items: center;">' +
              '<input type="text" class="dakhl-input cs-item-icon dakhl-icon-input" data-preview="#contact-social-icon-prev-' + newIndex + '" value="telegram" placeholder="نام آیکون مثلا telegram" style="direction: ltr; font-family: monospace; font-size: 12px; padding: 7px 10px; font-weight: 700; flex: 1; background: #ffffff;">' +
              '<span id="contact-social-icon-prev-' + newIndex + '" style="width: 34px; height: 34px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; color: #0284c7;">' +
                '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 00-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.2-1.12-.31-1.08-.66.02-.18.27-.36.74-.55 2.92-1.27 4.86-2.11 5.83-2.51 2.78-1.16 3.35-1.36 3.73-1.36.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06.01.24 0 .39z"/></svg>' +
              '</span>' +
              '<a href="/wp-admin/admin.php?page=dakhl-icons" target="_blank" class="dakhl-btn-secondary" style="white-space: nowrap; font-size: 11px; padding: 6px 10px; text-decoration: none;" title="مشاهده کتابخانه آیکون‌ها">کتابخانه آیکون‌ها</a>' +
            '</div>' +
          '</div>' +
        '</div>' +
      '</div>';

      var $newEl = $(newHtml);
      $('#dakhl-contact-socials-repeater').append($newEl);
      $newEl.fadeIn(250);
      $newEl.find('.cs-item-title').focus();
      syncContactSocialsJSON();
    }

    $(document).on('click', '#dakhl-add-contact-social-item, #dakhl-add-contact-social-item-bottom', function(e) {
      e.preventDefault();
      addContactSocialCard();
    });

    $(document).on('click', '.dakhl-remove-contact-social-btn', function(e) {
      e.preventDefault();
      var $row = $(this).closest('.dakhl-contact-social-row');
      $row.fadeOut(200, function() {
        $(this).remove();
        syncContactSocialsJSON();
      });
    });

    $(document).on('input change', '#dakhl-contact-socials-repeater input', function() {
      var $row = $(this).closest('.dakhl-contact-social-row');
      var title = $row.find('.cs-item-title').val().trim();
      var color = $row.find('.cs-item-color').val();
      $row.find('.cs-card-title').text(title !== '' ? title : 'پیام‌رسان جدید');
      $row.find('span[id^="contact-social-icon-prev-"]').css('color', color);
      syncContactSocialsJSON();
    });

    // --- RETURNS PAGE RULES & CONDITIONS REPEATER ---
    function syncReturnsRulesJSON() {
      var items = [];
      var pNums = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
      function toFa(n) {
        return String(n).replace(/[0-9]/g, function(d) { return pNums[d]; });
      }

      $('#dakhl-returns-rules-repeater .dakhl-returns-rule-item-card').each(function(idx) {
        var $item = $(this);
        var title = $item.find('.rule-field-title').val().trim();
        var desc  = $item.find('.rule-field-desc').val().trim();

        $item.attr('data-index', idx);
        $item.find('.dakhl-rule-badge-num').text('شرط ' + toFa(idx + 1));

        items.push({
          title: title,
          desc: desc
        });
      });

      $('#returns_page_rules_items').val(JSON.stringify(items)).trigger('input');
    }

    function addReturnsRuleCard() {
      var currentCount = $('#dakhl-returns-rules-repeater .dakhl-returns-rule-item-card').length;
      var pNums = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
      var numFa = String(currentCount + 1).replace(/[0-9]/g, function(d) { return pNums[d]; });

      var newHtml = '<div class="dakhl-returns-rule-item-card" data-index="' + currentCount + '" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; position: relative; transition: all 0.2s ease; display: none;">' +
        '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid #edf2f7;">' +
          '<div style="display: flex; align-items: center; gap: 6px;">' +
            '<span class="dakhl-rule-badge-num" style="background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 6px;">شرط ' + numFa + '</span>' +
          '</div>' +
          '<button type="button" class="dakhl-remove-returns-rule-item" style="background: transparent; border: none; color: #ef4444; cursor: pointer; padding: 4px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700;" title="حذف این شرط">' +
            '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
            '<span>حذف</span>' +
          '</button>' +
        '</div>' +
        '<div style="margin-bottom: 8px;">' +
          '<label style="display: block; font-size: 11.5px; font-weight: 800; color: #0f172a; margin-bottom: 4px;">عنوان ضابطه:</label>' +
          '<input type="text" class="dakhl-input rule-field-title" style="margin-bottom: 0; background: #ffffff;" value="" placeholder="مثلاً: حفظ سلامت فیزیکی و جعبه...">' +
        '</div>' +
        '<div>' +
          '<label style="display: block; font-size: 11.5px; font-weight: 700; color: #64748b; margin-bottom: 4px;">شرح و جزئیات ضابطه:</label>' +
          '<textarea class="dakhl-textarea rule-field-desc" rows="3" style="background: #ffffff;" placeholder="توضیحات دقیق شرایط..."></textarea>' +
        '</div>' +
      '</div>';

      var $newEl = $(newHtml);
      $('#dakhl-returns-rules-repeater').append($newEl);
      $newEl.fadeIn(250);
      $newEl.find('.rule-field-title').focus();
      syncReturnsRulesJSON();
    }

    $(document).on('click', '#dakhl-add-returns-rule-item, #dakhl-add-returns-rule-item-bottom', function(e) {
      e.preventDefault();
      addReturnsRuleCard();
    });

    $(document).on('click', '.dakhl-remove-returns-rule-item', function(e) {
      e.preventDefault();
      var $card = $(this).closest('.dakhl-returns-rule-item-card');
      $card.fadeOut(200, function() {
        $(this).remove();
        syncReturnsRulesJSON();
      });
    });

    $(document).on('input change', '#dakhl-returns-rules-repeater input, #dakhl-returns-rules-repeater textarea', function() {
      syncReturnsRulesJSON();
    });

    // --- RETURNS PAGE FAQ REPEATER ---
    function syncReturnsFaqJSON() {
      var items = [];
      var pNums = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
      function toFa(n) {
        return String(n).replace(/[0-9]/g, function(d) { return pNums[d]; });
      }

      $('#dakhl-returns-faq-repeater .dakhl-returns-faq-item-card').each(function(idx) {
        var $item = $(this);
        var q = $item.find('.returns-faq-field-q').val().trim();
        var a = $item.find('.returns-faq-field-a').val().trim();

        $item.attr('data-index', idx);
        $item.find('.dakhl-returns-faq-badge-num').text('سوال ' + toFa(idx + 1));

        items.push({
          q: q,
          a: a
        });
      });

      $('#returns_page_faq_items').val(JSON.stringify(items)).trigger('input');
    }

    function addReturnsFaqCard() {
      var currentCount = $('#dakhl-returns-faq-repeater .dakhl-returns-faq-item-card').length;
      var pNums = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
      var numFa = String(currentCount + 1).replace(/[0-9]/g, function(d) { return pNums[d]; });

      var newHtml = '<div class="dakhl-returns-faq-item-card" data-index="' + currentCount + '" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; position: relative; transition: all 0.2s ease; display: none;">' +
        '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid #edf2f7;">' +
          '<div style="display: flex; align-items: center; gap: 6px;">' +
            '<span class="dakhl-returns-faq-badge-num" style="background: #e2e8f0; color: #334155; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 6px;">سوال ' + numFa + '</span>' +
          '</div>' +
          '<button type="button" class="dakhl-remove-returns-faq-item" style="background: transparent; border: none; color: #ef4444; cursor: pointer; padding: 4px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700;" title="حذف این سوال">' +
            '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
            '<span>حذف</span>' +
          '</button>' +
        '</div>' +
        '<div style="margin-bottom: 8px;">' +
          '<label style="display: block; font-size: 11.5px; font-weight: 800; color: #0f172a; margin-bottom: 4px;">متن پرسش:</label>' +
          '<input type="text" class="dakhl-input returns-faq-field-q" style="margin-bottom: 0; background: #ffffff;" value="" placeholder="متن پرسش را اینجا بنویسید...">' +
        '</div>' +
        '<div>' +
          '<label style="display: block; font-size: 11.5px; font-weight: 700; color: #64748b; margin-bottom: 4px;">متن پاسخ کامل:</label>' +
          '<textarea class="dakhl-textarea returns-faq-field-a" rows="3" style="background: #ffffff;" placeholder="متن پاسخ دقیق..."></textarea>' +
        '</div>' +
      '</div>';

      var $newEl = $(newHtml);
      $('#dakhl-returns-faq-repeater').append($newEl);
      $newEl.fadeIn(250);
      $newEl.find('.returns-faq-field-q').focus();
      syncReturnsFaqJSON();
    }

    $(document).on('click', '#dakhl-add-returns-faq-item, #dakhl-add-returns-faq-item-bottom', function(e) {
      e.preventDefault();
      addReturnsFaqCard();
    });

    $(document).on('click', '.dakhl-remove-returns-faq-item', function(e) {
      e.preventDefault();
      var $card = $(this).closest('.dakhl-returns-faq-item-card');
      $card.fadeOut(200, function() {
        $(this).remove();
        syncReturnsFaqJSON();
      });
    });

    $(document).on('input change', '#dakhl-returns-faq-repeater input, #dakhl-returns-faq-repeater textarea', function() {
      syncReturnsFaqJSON();
    });

    // --- RETURNS PAGE BENTO HIGHLIGHTS REPEATER ---
    function syncReturnsBentoJSON() {
      var items = [];
      var pNums = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
      function toFa(n) {
        return String(n).replace(/[0-9]/g, function(d) { return pNums[d]; });
      }

      $('#dakhl-returns-bento-repeater .dakhl-returns-bento-item-card').each(function(idx) {
        var $item = $(this);
        var title = $item.find('.bento-field-title').val().trim();
        var desc  = $item.find('.bento-field-desc').val().trim();
        var color = $item.find('.bento-field-color').val() || '#10b981';
        var icon  = $item.find('.bento-field-icon').val().trim() || 'sparkles';

        $item.attr('data-index', idx);
        $item.find('.dakhl-bento-badge-num').text('کارت ' + toFa(idx + 1));
        $item.find('.dakhl-bento-badge-num').css({
          'background': color + '18',
          'color': color,
          'border-color': color + '60'
        });
        $item.find('.dakhl-bento-card-title').text(title !== '' ? title : 'کارت ضمانت ' + toFa(idx + 1));
        $item.find('span[id^="returns-bento-icon-prev-"]').css('color', color);

        items.push({
          title: title,
          desc: desc,
          color: color,
          icon: icon
        });
      });

      $('#returns_page_bento_items').val(JSON.stringify(items)).trigger('input');
    }

    function addReturnsBentoCard() {
      var currentCount = $('#dakhl-returns-bento-repeater .dakhl-returns-bento-item-card').length;
      var pNums = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
      var numFa = String(currentCount + 1).replace(/[0-9]/g, function(d) { return pNums[d]; });
      var uniqueId = Date.now();
      var defaultColors = ['#10b981', '#3b82f6', '#8b5cf6', '#f59e0b', '#ec4899', '#06b6d4'];
      var pickColor = defaultColors[currentCount % defaultColors.length];

      var newHtml = '<div class="dakhl-returns-bento-item-card" data-index="' + currentCount + '" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; position: relative; transition: all 0.2s ease; display: none;">' +
        '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; padding-bottom: 6px; border-bottom: 1px solid #edf2f7;">' +
          '<div style="display: flex; align-items: center; gap: 8px;">' +
            '<span class="dakhl-bento-badge-num" style="background: ' + pickColor + '18; color: ' + pickColor + '; border: 1px solid ' + pickColor + '60; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 6px;">کارت ' + numFa + '</span>' +
            '<strong class="dakhl-bento-card-title" style="font-size: 12.5px; color: #0f172a;">کارت ضمانت جدید</strong>' +
          '</div>' +
          '<div style="display: flex; align-items: center; gap: 8px;">' +
            '<label style="display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700; color: #475569; margin: 0; cursor: pointer;" title="رنگ تم این کارت">' +
              '<span>رنگ:</span>' +
              '<input type="color" class="bento-field-color" value="' + pickColor + '" style="width: 24px; height: 24px; padding: 0; border: none; border-radius: 6px; cursor: pointer;">' +
            '</label>' +
            '<button type="button" class="dakhl-remove-returns-bento-item" style="background: transparent; border: none; color: #ef4444; cursor: pointer; padding: 4px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700;" title="حذف این کارت">' +
              '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
              '<span>حذف</span>' +
            '</button>' +
          '</div>' +
        '</div>' +
        '<div style="margin-bottom: 8px;">' +
          '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">عنوان کارت:</label>' +
          '<input type="text" class="dakhl-input bento-field-title" style="margin-bottom: 0; background: #ffffff;" value="" placeholder="مثلاً: مهلت تست ۷ روزه">' +
        '</div>' +
        '<div style="margin-bottom: 8px;">' +
          '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">توضیحات کارت:</label>' +
          '<textarea class="dakhl-textarea bento-field-desc" rows="2" style="background: #ffffff; margin-bottom: 0;" placeholder="توضیحات کوتاه این ویژگی..."></textarea>' +
        '</div>' +
        '<div>' +
          '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">آیکون کارت:</label>' +
          '<div style="display: flex; gap: 6px; align-items: center;">' +
            '<input type="text" class="dakhl-input bento-field-icon dakhl-icon-input" data-preview="#returns-bento-icon-prev-' + uniqueId + '" value="sparkles" placeholder="نام آیکون..." style="direction: ltr; font-family: monospace; font-size: 12px; padding: 7px 10px; font-weight: 700; flex: 1; margin-bottom: 0;">' +
            '<span id="returns-bento-icon-prev-' + uniqueId + '" style="width: 34px; height: 34px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; color: ' + pickColor + ';">' +
              '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.4 7.2h7.6l-6 4.8 2.4 7.2-6.4-4.8-6.4 4.8 2.4-7.2-6-4.8h7.6z"/></svg>' +
            '</span>' +
            '<a href="/wp-admin/admin.php?page=dakhl-icons" target="_blank" class="dakhl-btn-secondary" style="white-space: nowrap; font-size: 11px; padding: 6px 10px; text-decoration: none;">کتابخانه</a>' +
          '</div>' +
        '</div>' +
      '</div>';

      var $newEl = $(newHtml);
      $('#dakhl-returns-bento-repeater').append($newEl);
      $newEl.fadeIn(250);
      $newEl.find('.bento-field-title').focus();
      syncReturnsBentoJSON();
    }

    $(document).on('click', '#dakhl-add-returns-bento-item', function(e) {
      e.preventDefault();
      addReturnsBentoCard();
    });

    $(document).on('click', '.dakhl-remove-returns-bento-item', function(e) {
      e.preventDefault();
      var $card = $(this).closest('.dakhl-returns-bento-item-card');
      $card.fadeOut(200, function() {
        $(this).remove();
        syncReturnsBentoJSON();
      });
    });

    $(document).on('input change', '#dakhl-returns-bento-repeater input, #dakhl-returns-bento-repeater textarea', function() {
      syncReturnsBentoJSON();
    });

    // --- RETURNS PAGE PROCESS STEPS REPEATER ---
    function syncReturnsStepsJSON() {
      var items = [];
      var pNums = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
      function toFa(n) {
        return String(n).replace(/[0-9]/g, function(d) { return pNums[d]; });
      }

      $('#dakhl-returns-steps-repeater .dakhl-returns-step-item-card').each(function(idx) {
        var $item = $(this);
        var title = $item.find('.step-field-title').val().trim();
        var desc  = $item.find('.step-field-desc').val().trim();
        var icon  = $item.find('.step-field-icon').val().trim();

        $item.attr('data-index', idx);
        $item.find('.dakhl-step-badge-num').text('مرحله ' + toFa(idx + 1));
        $item.find('.dakhl-step-card-title').text(title !== '' ? title : 'مرحله ' + toFa(idx + 1));

        items.push({
          title: title,
          desc: desc,
          icon: icon
        });
      });

      $('#returns_page_steps_items').val(JSON.stringify(items)).trigger('input');
    }

    function addReturnsStepCard() {
      var currentCount = $('#dakhl-returns-steps-repeater .dakhl-returns-step-item-card').length;
      var pNums = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
      var numFa = String(currentCount + 1).replace(/[0-9]/g, function(d) { return pNums[d]; });
      var uniqueId = Date.now();

      var newHtml = '<div class="dakhl-returns-step-item-card" data-index="' + currentCount + '" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; position: relative; transition: all 0.2s ease; display: none;">' +
        '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; padding-bottom: 6px; border-bottom: 1px solid #edf2f7;">' +
          '<div style="display: flex; align-items: center; gap: 8px;">' +
            '<span class="dakhl-step-badge-num" style="background: #e0f2fe; color: #0284c7; border: 1px solid #bae6fd; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 6px;">مرحله ' + numFa + '</span>' +
            '<strong class="dakhl-step-card-title" style="font-size: 12.5px; color: #0f172a;">مرحله جدید</strong>' +
          '</div>' +
          '<button type="button" class="dakhl-remove-returns-step-item" style="background: transparent; border: none; color: #ef4444; cursor: pointer; padding: 4px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700;" title="حذف این مرحله">' +
            '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
            '<span>حذف</span>' +
          '</button>' +
        '</div>' +
        '<div style="margin-bottom: 8px;">' +
          '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">عنوان مرحله:</label>' +
          '<input type="text" class="dakhl-input step-field-title" style="margin-bottom: 0; background: #ffffff;" value="" placeholder="مثلاً: ثبت درخواست اولیه">' +
        '</div>' +
        '<div style="margin-bottom: 8px;">' +
          '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">توضیحات مرحله:</label>' +
          '<textarea class="dakhl-textarea step-field-desc" rows="2" style="background: #ffffff; margin-bottom: 0;" placeholder="توضیحات کامل این مرحله..."></textarea>' +
        '</div>' +
        '<div>' +
          '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">آیکون مرحله (اختیاری):</label>' +
          '<div style="display: flex; gap: 6px; align-items: center;">' +
            '<input type="text" class="dakhl-input step-field-icon dakhl-icon-input" data-preview="#returns-step-icon-prev-' + uniqueId + '" value="" placeholder="مثلاً: search یا خالی جهت نمایش شماره" style="direction: ltr; font-family: monospace; font-size: 12px; padding: 7px 10px; font-weight: 700; flex: 1; margin-bottom: 0;">' +
            '<span id="returns-step-icon-prev-' + uniqueId + '" style="width: 34px; height: 34px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; color: #0284c7;">' +
              '<span style="font-weight: 800; font-size: 12px;">' + numFa + '</span>' +
            '</span>' +
            '<a href="/wp-admin/admin.php?page=dakhl-icons" target="_blank" class="dakhl-btn-secondary" style="white-space: nowrap; font-size: 11px; padding: 6px 10px; text-decoration: none;">کتابخانه</a>' +
          '</div>' +
        '</div>' +
      '</div>';

      var $newEl = $(newHtml);
      $('#dakhl-returns-steps-repeater').append($newEl);
      $newEl.fadeIn(250);
      $newEl.find('.step-field-title').focus();
      syncReturnsStepsJSON();
    }

    $(document).on('click', '#dakhl-add-returns-step-item', function(e) {
      e.preventDefault();
      addReturnsStepCard();
    });

    $(document).on('click', '.dakhl-remove-returns-step-item', function(e) {
      e.preventDefault();
      var $card = $(this).closest('.dakhl-returns-step-item-card');
      $card.fadeOut(200, function() {
        $(this).remove();
        syncReturnsStepsJSON();
      });
    });

    $(document).on('input change', '#dakhl-returns-steps-repeater input, #dakhl-returns-steps-repeater textarea', function() {
      syncReturnsStepsJSON();
    });

    // --- DRAWER SOCIALS REPEATER (FULL ICON LIBRARY SUPPORT) ---
    function syncStructuredDrawerSocials() {
      var socials = [];
      $('#dakhl-drawer-socials-list .dakhl-social-item-row').each(function() {
        var title = $(this).find('.s-item-title').val().trim();
        var icon = $(this).find('.s-item-icon').val().trim();
        var url = $(this).find('.s-item-url').val().trim();
        var color = $(this).find('.s-item-color').val();
        if (title !== '' || icon !== '') {
          socials.push({ title: title, icon: icon, url: url, color: color });
        }
      });
      $('#mobile_drawer_socials_items').val(JSON.stringify(socials));
    }

    $('#dakhl-add-social-item-btn').on('click', function(e) {
      e.preventDefault();
      var count = $('#dakhl-drawer-socials-list .dakhl-social-item-row').length;
      var newIndex = count;
      var html = '<div class="dakhl-social-item-row" data-index="' + newIndex + '" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 14px; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">' +
        '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">' +
          '<div style="display: flex; align-items: center; gap: 8px;">' +
            '<span class="dakhl-item-badge" style="font-size: 10.5px; background: #f1f5f9; padding: 2px 7px; border-radius: 6px; font-weight: 700; color: #475569;">#' + (newIndex + 1) + '</span>' +
            '<strong class="s-card-title" style="font-size: 13px; color: #0f172a;">شبکه جدید</strong>' +
          '</div>' +
          '<div style="display: flex; align-items: center; gap: 10px;">' +
            '<label style="display: inline-flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 700; color: #475569; margin: 0; cursor: pointer;">' +
              '<span>رنگ:</span>' +
              '<input type="color" class="s-item-color" value="#3b82f6" title="انتخاب رنگ آیکون" style="width: 24px; height: 24px; padding: 0; border: none; border-radius: 6px; cursor: pointer;">' +
            '</label>' +
            '<button type="button" class="dakhl-remove-social-item" style="background: transparent; border: none; color: #ef4444; cursor: pointer; padding: 2px;" title="حذف این شبکه">' +
              '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
            '</button>' +
          '</div>' +
        '</div>' +
        '<div style="display: grid; grid-template-columns: repeat(12, 1fr); gap: 10px;">' +
          '<div style="grid-column: span 6;">' +
            '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">عنوان شبکه اجتماعی:</label>' +
            '<input type="text" class="dakhl-input s-item-title" placeholder="مثلاً: روبیکا" style="font-size: 12px; padding: 7px 10px;">' +
          '</div>' +
          '<div style="grid-column: span 6;">' +
            '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">لینک مقصد (URL):</label>' +
            '<input type="text" class="dakhl-input s-item-url" value="#" placeholder="مثلاً: https://rubika.ir/..." style="direction: ltr; text-align: left; font-size: 12px; padding: 7px 10px;">' +
          '</div>' +
          '<div style="grid-column: span 12;">' +
            '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">نام آیکون از کتابخانه:</label>' +
            '<div style="display: flex; gap: 6px; align-items: center;">' +
              '<input type="text" class="dakhl-input s-item-icon dakhl-icon-input" data-preview="#drawer-social-icon-prev-' + newIndex + '" value="chat" placeholder="instagram یا telegram" style="direction: ltr; font-family: monospace; font-size: 12px; padding: 7px 10px; font-weight: 700; flex: 1;">' +
              '<span id="drawer-social-icon-prev-' + newIndex + '" style="width: 34px; height: 34px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; color: #3b82f6;">' +
                '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12c0 1.82.49 3.53 1.33 5L2 22l5.25-1.31C8.67 21.49 10.28 22 12 22c5.52 0 10-4.48 10-10S17.52 2 12 2z"/></svg>' +
              '</span>' +
              '<a href="/wp-admin/admin.php?page=dakhl-icons" target="_blank" class="dakhl-btn-secondary" style="white-space: nowrap; font-size: 11px; padding: 6px 10px; text-decoration: none;" title="مشاهده کتابخانه آیکون‌ها">کتابخانه آیکون‌ها</a>' +
            '</div>' +
          '</div>' +
        '</div>' +
      '</div>';
      $('#dakhl-drawer-socials-list').append(html);
      syncStructuredDrawerSocials();
    });

    $(document).on('click', '.dakhl-remove-social-item', function(e) {
      e.preventDefault();
      $(this).closest('.dakhl-social-item-row').fadeOut(150, function() {
        $(this).remove();
        syncStructuredDrawerSocials();
      });
    });

    $(document).on('input change', '#dakhl-drawer-socials-list input', function() {
      var $row = $(this).closest('.dakhl-social-item-row');
      var title = $row.find('.s-item-title').val().trim();
      $row.find('.s-card-title').text(title !== '' ? title : 'شبکه جدید');
      var color = $row.find('.s-item-color').val();
      $row.find('[id^="drawer-social-icon-prev-"]').css('color', color);
      syncStructuredDrawerSocials();
    });

    // Gradient Presets for Drawer Socials
    $(document).on('click', '#dakhl-drawer-socials-gradient-pills .dakhl-seg-pill', function(e) {
      e.preventDefault();
      $('#dakhl-drawer-socials-gradient-pills .dakhl-seg-pill').removeClass('is-active').css('border-color', '#cbd5e1');
      $(this).addClass('is-active').css('border-color', '#3b82f6');
      var val = $(this).data('val');
      $('#mobile_drawer_socials_gradient').val(val);
    });

    // Live Color Picker Hex Label Update
    $(document).on('input change', 'input[type="color"]', function() {
      var val = $(this).val();
      var $span = $(this).siblings('span');
      if ($span.length) {
        $span.text(val);
      }
      var $textInput = $(this).siblings('input[type="text"]');
      if ($textInput.length) {
        $textInput.val(val);
      }
    });

    $(document).on('input change', 'input[type="text"]', function() {
      var val = $(this).val().trim();
      if (/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(val)) {
        var $colorInput = $(this).siblings('input[type="color"]');
        if ($colorInput.length) {
          $colorInput.val(val);
        }
      }
    });

    // Video Review Banner Live Preview in Admin
    $(document).on('input change', '#product_video_banner_color_input', function() {
      var color = $(this).val();
      $('#dakhl-vr-preview-banner').css({
        'background': 'linear-gradient(135deg, #ffffff 0%, ' + color + '20 100%)',
        'border-color': color + '45'
      });
      $('#dakhl-vr-preview-icon').css('background-color', color);
      $('#dakhl-vr-preview-title').css('color', color);
    });

    $(document).on('input change', 'input[name="product_video_banner_title"]', function() {
      var title = $(this).val().trim();
      $('#dakhl-vr-preview-title').text(title !== '' ? title : 'مشاهده ویدیوی بررسی');
    });

    // ==========================================
    // PRELOADER LIVE SIMULATOR & CONTROLS
    // ==========================================
    function renderPreloaderSimulator() {
      var style = $('#preloader_style_input').val() || 'pulse-dot';
      var bg = $('#preloader_bg_color_input').val() || '#000000';
      var accent = $('#preloader_accent_color_input').val() || '#ffffff';

      $('#dakhl-preloader-preview-stage').css('background', bg);
      $('#dakhl-preview-curtain').css('background', bg);
      $('#preloader_bg_color_hex').text(bg);
      $('#preloader_accent_color_hex').text(accent);

      var elemHtml = '';
      if (style === 'dual-spinner') {
        elemHtml = '<div style="position: relative; width: 44px; height: 44px;">' +
                   '<div style="position: absolute; inset: 0; border-radius: 50%; border: 3px solid transparent; border-top-color: ' + accent + '; border-right-color: ' + accent + '; animation: dakhl-spin-cw 0.9s cubic-bezier(0.68, -0.55, 0.27, 1.55) infinite; filter: drop-shadow(0 0 6px ' + accent + ');"></div>' +
                   '<div style="position: absolute; inset: 7px; border-radius: 50%; border: 2.5px solid transparent; border-bottom-color: ' + accent + '; border-left-color: ' + accent + '; opacity: 0.75; animation: dakhl-spin-ccw 0.7s linear infinite;"></div>' +
                   '</div>';
      } else if (style === 'wave-bars') {
        elemHtml = '<div style="display: flex; align-items: center; gap: 5px; height: 36px;">' +
                   '<span style="width: 4px; height: 10px; background: ' + accent + '; border-radius: 4px; box-shadow: 0 0 10px ' + accent + '; animation: dakhl-wave-anim 1s ease-in-out infinite; animation-delay: 0.0s;"></span>' +
                   '<span style="width: 4px; height: 10px; background: ' + accent + '; border-radius: 4px; box-shadow: 0 0 10px ' + accent + '; animation: dakhl-wave-anim 1s ease-in-out infinite; animation-delay: 0.15s;"></span>' +
                   '<span style="width: 4px; height: 10px; background: ' + accent + '; border-radius: 4px; box-shadow: 0 0 10px ' + accent + '; animation: dakhl-wave-anim 1s ease-in-out infinite; animation-delay: 0.3s;"></span>' +
                   '<span style="width: 4px; height: 10px; background: ' + accent + '; border-radius: 4px; box-shadow: 0 0 10px ' + accent + '; animation: dakhl-wave-anim 1s ease-in-out infinite; animation-delay: 0.45s;"></span>' +
                   '<span style="width: 4px; height: 10px; background: ' + accent + '; border-radius: 4px; box-shadow: 0 0 10px ' + accent + '; animation: dakhl-wave-anim 1s ease-in-out infinite; animation-delay: 0.6s;"></span>' +
                   '</div>';
      } else if (style === 'quantum-orbit') {
        elemHtml = '<div style="position: relative; width: 52px; height: 52px; display: flex; align-items: center; justify-content: center;">' +
                   '<div style="width: 11px; height: 11px; background: ' + accent + '; border-radius: 50%; box-shadow: 0 0 14px ' + accent + '; animation: dakhl-dot-pulse 0.85s infinite ease-in-out alternate;"></div>' +
                   '<div style="position: absolute; width: 46px; height: 46px; border-radius: 50%; border: 1.5px dashed ' + accent + '; opacity: 0.35; animation: dakhl-spin-cw 8s linear infinite;"></div>' +
                   '<div style="position: absolute; width: 7px; height: 7px; background: ' + accent + '; border-radius: 50%; box-shadow: 0 0 8px ' + accent + '; top: 50%; left: 50%; margin: -3.5px 0 0 -3.5px; animation: dakhl-orbit-1 1.5s infinite cubic-bezier(0.45, 0.05, 0.55, 0.95);"></div>' +
                   '<div style="position: absolute; width: 7px; height: 7px; background: ' + accent + '; border-radius: 50%; box-shadow: 0 0 8px ' + accent + '; top: 50%; left: 50%; margin: -3.5px 0 0 -3.5px; animation: dakhl-orbit-2 1.5s infinite cubic-bezier(0.45, 0.05, 0.55, 0.95); animation-delay: -0.5s;"></div>' +
                   '<div style="position: absolute; width: 7px; height: 7px; background: ' + accent + '; border-radius: 50%; box-shadow: 0 0 8px ' + accent + '; top: 50%; left: 50%; margin: -3.5px 0 0 -3.5px; animation: dakhl-orbit-3 1.5s infinite cubic-bezier(0.45, 0.05, 0.55, 0.95); animation-delay: -1.0s;"></div>' +
                   '</div>';
      } else {
        // default pulse-dot
        elemHtml = '<div style="position: relative; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center;">' +
                   '<div style="width: 14px; height: 14px; background: ' + accent + '; border-radius: 50%; box-shadow: 0 0 16px ' + accent + '; animation: dakhl-dot-pulse 0.85s infinite ease-in-out alternate;"></div>' +
                   '<div style="position: absolute; width: 36px; height: 36px; border-radius: 50%; border: 2px solid ' + accent + '; animation: dakhl-ring-pulse 1.7s infinite cubic-bezier(0.2, 0.8, 0.2, 1);"></div>' +
                   '</div>';
      }

      $('#dakhl-preview-loader-elem').html(elemHtml);
    }

    // Initialize Simulator when modal opens or on ready
    if ($('#modal-preloader').length) {
      renderPreloaderSimulator();
    }

    $(document).on('click', '[data-modal-target="modal-preloader"]', function() {
      setTimeout(renderPreloaderSimulator, 50);
    });

    // Style Card Selection
    $(document).on('click', '.dakhl-pl-style-card', function() {
      var style = $(this).data('style');
      $('#preloader_style_input').val(style).trigger('change');
      $('.dakhl-pl-style-card').removeClass('is-selected').css({
        'border-color': '#e2e8f0',
        'background': '#f8fafc'
      });
      $(this).addClass('is-selected').css({
        'border-color': '#2563eb',
        'background': '#eff6ff'
      });
      renderPreloaderSimulator();
    });

    // Background Color Picker & Presets
    $(document).on('input change', '#preloader_bg_color_input', function() {
      renderPreloaderSimulator();
    });

    $(document).on('click', '.dakhl-pl-bg-preset', function(e) {
      e.preventDefault();
      var color = $(this).data('color');
      $('#preloader_bg_color_input').val(color).trigger('change');
      renderPreloaderSimulator();
    });

    // Accent Color Picker & Presets
    $(document).on('input change', '#preloader_accent_color_input', function() {
      renderPreloaderSimulator();
    });

    $(document).on('click', '.dakhl-pl-accent-preset', function(e) {
      e.preventDefault();
      var color = $(this).data('color');
      $('#preloader_accent_color_input').val(color).trigger('change');
      renderPreloaderSimulator();
    });

    // Test Curtain Animation
    $(document).on('click', '#dakhl-test-preloader-anim-btn', function(e) {
      e.preventDefault();
      var $curtain = $('#dakhl-preview-curtain');
      $curtain.css({
        'transform': 'translateY(-100%)',
        'opacity': '0'
      });
      setTimeout(function() {
        $curtain.css({
          'transform': 'translateY(0)',
          'opacity': '1'
        });
      }, 700);
    });

    // ==========================================
    // NETWORK RESILIENCE SHIELD (سپر پایداری شبکه)
    // ==========================================

    // Shield Mode Selection
    $(document).on('click', '.dakhl-shield-mode-card', function() {
      var mode = $(this).data('mode');
      $('#national_internet_mode_input').val(mode).trigger('change');
      
      $('.dakhl-shield-mode-card').removeClass('is-selected').css({
        'border-color': '#e2e8f0',
        'background': '#f8fafc'
      });

      var activeBorder = '#10b981';
      var activeBg = '#f0fdf4';
      if (mode === 'strict') {
        activeBorder = '#f59e0b';
        activeBg = '#fffbeb';
      } else if (mode === 'lockdown') {
        activeBorder = '#ef4444';
        activeBg = '#fef2f2';
      }

      $(this).addClass('is-selected').css({
        'border-color': activeBorder,
        'background': activeBg
      });
    });

    // Preset Insert Chips
    $(document).on('click', '.dakhl-insert-preset-btn', function(e) {
      e.preventDefault();
      var $btn = $(this);
      var newDomains = ($btn.data('domains') || '').toString().split(/\r?\n/);
      var $textarea = $('#national_internet_whitelist_input');
      var currentVal = $textarea.val().trim();
      var currentList = currentVal ? currentVal.split(/\r?\n/).map(function(d) { return d.trim().toLowerCase(); }) : [];

      var addedCount = 0;
      newDomains.forEach(function(dom) {
        var clean = dom.trim().toLowerCase();
        if (clean && currentList.indexOf(clean) === -1) {
          currentList.push(clean);
          addedCount++;
        }
      });

      $textarea.val(currentList.join('\n')).trigger('change');

      var origText = $btn.html();
      $btn.html('✓ اضافه شد (' + addedCount + ')').css('border-color', '#10b981');
      setTimeout(function() {
        $btn.html(origText).css('border-color', '#e2e8f0');
      }, 1500);
    });

    // Live Connection Test
    $(document).on('click', '#dakhl-test-shield-conn-btn', function(e) {
      e.preventDefault();
      var $btn = $(this);
      var $resultsBox = $('#dakhl-shield-test-results');
      var $list = $('#dakhl-shield-test-list');
      var $status = $('#dakhl-shield-test-status');

      var val = $('#national_internet_whitelist_input').val().trim();
      if (!val) {
        alert('لطفاً ابتدا حداقل یک دامنه در لیست سفید وارد کنید.');
        return;
      }

      var domains = val.split(/\r?\n/).map(function(d) { return d.trim(); }).filter(function(d) { return d.length > 0; }).slice(0, 8);

      $resultsBox.slideDown(200);
      $list.empty();
      $status.text('در حال بررسی ' + domains.length + ' دامنه...');
      $btn.prop('disabled', true).css('opacity', '0.6');

      var completed = 0;
      domains.forEach(function(dom) {
        var $item = $('<div style="display: flex; justify-content: space-between; align-items: center; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 8px 12px; font-size: 12px;">' +
                      '<span style="font-family: monospace; font-weight: 600; color: #1e293b;">' + dom + '</span>' +
                      '<span class="dakhl-ping-badge" style="color: #64748b;">⏳ در حال پینگ...</span>' +
                      '</div>');
        $list.append($item);

        $.ajax({
          url: (typeof dakhl_admin_obj !== 'undefined') ? dakhl_admin_obj.ajax_url : ajaxurl,
          type: 'POST',
          dataType: 'json',
          data: {
            action: 'dakhl_test_national_connection',
            nonce: (typeof dakhl_admin_obj !== 'undefined') ? dakhl_admin_obj.nonce : '',
            domain: dom
          },
          success: function(res) {
            var $badge = $item.find('.dakhl-ping-badge');
            if (res && res.success && res.data) {
              if (res.data.status === 'online') {
                $badge.html('<span style="color: #15803d; font-weight: 700;">● آنلاین (' + res.data.latency + 'ms)</span>');
                $item.css('border-color', '#bbf7d0');
              } else if (res.data.status === 'warning') {
                $badge.html('<span style="color: #b45309; font-weight: 700;">▲ پاسخ ' + res.data.code + ' (' + res.data.latency + 'ms)</span>');
                $item.css('border-color', '#fde68a');
              } else {
                $badge.html('<span style="color: #b91c1c; font-weight: 700;">✕ قطعی / عدم پاسخ</span>');
                $item.css('border-color', '#fecaca');
              }
            } else {
              $badge.html('<span style="color: #b91c1c;">✕ خطا</span>');
            }
          },
          error: function() {
            $item.find('.dakhl-ping-badge').html('<span style="color: #b91c1c;">✕ خطا در سرور</span>');
          },
          complete: function() {
            completed++;
            if (completed >= domains.length) {
              $status.text('بررسی به پایان رسید.');
              $btn.prop('disabled', false).css('opacity', '1');
            }
          }
        });
      });
    });

    // ==========================================
    // IMAGE OPTIMIZER (بهینه‌ساز هوشمند تصاویر)
    // ==========================================

    // Quality slider and number input sync
    $(document).on('input', '#dakhl-webp-range', function() {
      $('#dakhl-webp-number').val($(this).val());
    });

    $(document).on('input change', '#dakhl-webp-number', function() {
      var val = parseInt($(this).val(), 10);
      if (isNaN(val) || val < 1) val = 1;
      if (val > 100) val = 100;
      $('#dakhl-webp-range').val(val);
    });

    // Quality Preset Buttons
    $(document).on('click', '.dakhl-img-preset-btn', function(e) {
      e.preventDefault();
      var q = $(this).data('quality');
      $('#dakhl-webp-range').val(q);
      $('#dakhl-webp-number').val(q).trigger('change');
      $('.dakhl-img-preset-btn').css({ 'background': '#f8fafc', 'color': '#475569', 'border-color': '#e2e8f0' });
      $(this).css({ 'background': '#fef3c7', 'color': '#b45309', 'border-color': '#fde68a' });
    });

    // Bulk Optimizer Logic
    var bulkLegacyIds = [];
    var bulkTotalToProcess = 0;
    var bulkProcessedCount = 0;
    var bulkTotalSavedKb = 0;

    $(document).on('click', '#dakhl-scan-media-btn', function(e) {
      e.preventDefault();
      var $btn = $(this);
      $btn.prop('disabled', true).css('opacity', '0.6').text('در حال اسکن...');
      $('#dakhl-bulk-status-msg').text('در حال بررسی پایگاه‌داده و تصاویر رسانه...');

      $.ajax({
        url: (typeof dakhl_admin_obj !== 'undefined') ? dakhl_admin_obj.ajax_url : ajaxurl,
        type: 'POST',
        dataType: 'json',
        data: {
          action: 'dakhl_image_optimizer_scan',
          nonce: (typeof dakhl_admin_obj !== 'undefined') ? dakhl_admin_obj.nonce : ''
        },
        success: function(res) {
          if (res && res.success && res.data) {
            $('#dakhl-bulk-total-count').text(res.data.total);
            $('#dakhl-bulk-optimized-count').text(res.data.optimized);
            $('#dakhl-bulk-legacy-count').text(res.data.legacy_count);

            bulkLegacyIds = res.data.legacy_ids || [];
            bulkTotalToProcess = bulkLegacyIds.length;
            bulkProcessedCount = 0;
            bulkTotalSavedKb = 0;

            if (res.data.legacy_count > 0) {
              $('#dakhl-bulk-status-msg').text(res.data.legacy_count + ' تصویر قدیمی آماده تبدیل به WebP هستند.');
              $('#dakhl-start-bulk-opt-btn').fadeIn(200);
            } else {
              $('#dakhl-bulk-status-msg').html('<span style="color: #15803d; font-weight: 700;">✓ تبریک! تمام تصاویر رسانه سایت بهینه و در فرمت WebP هستند.</span>');
              $('#dakhl-start-bulk-opt-btn').hide();
            }
          }
        },
        error: function() {
          $('#dakhl-bulk-status-msg').text('خطا در اسکن کتابخانه رسانه.');
        },
        complete: function() {
          $btn.prop('disabled', false).css('opacity', '1').html('<span>🔍 اسکن مجدد</span>');
        }
      });
    });

    $(document).on('click', '#dakhl-start-bulk-opt-btn', function(e) {
      e.preventDefault();
      if (!bulkLegacyIds || bulkLegacyIds.length === 0) {
        alert('هیچ تصویری برای بهینه‌سازی باقی نمانده است.');
        return;
      }

      var $btn = $(this);
      $btn.prop('disabled', true).css('opacity', '0.6').text('در حال پردازش...');
      $('#dakhl-scan-media-btn').prop('disabled', true);
      $('#dakhl-bulk-progress-wrap').slideDown(200);

      function processNextBatch() {
        if (bulkLegacyIds.length === 0) {
          // Finished
          $('#dakhl-bulk-progress-percent').text('100%');
          $('#dakhl-bulk-progress-bar').css('width', '100%');
          $('#dakhl-bulk-progress-text').text('بهینه‌سازی کامل شد!');
          
          var savedMb = (bulkTotalSavedKb / 1024).toFixed(2);
          $('#dakhl-bulk-status-msg').html('<span style="color: #15803d; font-weight: 800;">✓ ' + bulkProcessedCount + ' تصویر با موفقیت به WebP تبدیل شد (' + savedMb + ' MB صرفه‌جویی در هاست)!</span>');
          $btn.hide();
          $('#dakhl-scan-media-btn').prop('disabled', false).html('<span>🔍 اسکن مجدد</span>');
          $('#dakhl-bulk-legacy-count').text('0');
          var totalOpt = parseInt($('#dakhl-bulk-optimized-count').text(), 10) || 0;
          $('#dakhl-bulk-optimized-count').text(totalOpt + bulkProcessedCount);
          return;
        }

        var batch = bulkLegacyIds.splice(0, 4); // 4 images per batch
        $.ajax({
          url: (typeof dakhl_admin_obj !== 'undefined') ? dakhl_admin_obj.ajax_url : ajaxurl,
          type: 'POST',
          dataType: 'json',
          data: {
            action: 'dakhl_image_optimizer_batch',
            nonce: (typeof dakhl_admin_obj !== 'undefined') ? dakhl_admin_obj.nonce : '',
            ids: batch
          },
          success: function(res) {
            if (res && res.success && res.data) {
              bulkProcessedCount += (res.data.processed || 0);
              bulkTotalSavedKb += (res.data.saved_kb || 0);
            }
          },
          complete: function() {
            var percent = Math.round((bulkProcessedCount / bulkTotalToProcess) * 100);
            if (percent > 100) percent = 100;
            $('#dakhl-bulk-progress-percent').text(percent + '%');
            $('#dakhl-bulk-progress-bar').css('width', percent + '%');
            $('#dakhl-bulk-progress-text').text('در حال تبدیل: ' + bulkProcessedCount + ' از ' + bulkTotalToProcess + ' تصویر...');

            setTimeout(processNextBatch, 250);
          }
        });
      }

      processNextBatch();
    });

    // ==========================================
    // SMART POPUP (پاپ‌آپ هوشمند)
    // ==========================================

    // Style Card Selection
    $(document).on('click', '.dakhl-popup-style-card', function() {
      var style = $(this).data('style');
      $('#dakhl_popup_style_input').val(style).trigger('change');
      
      $('.dakhl-popup-style-card').removeClass('is-selected').css({
        'border-color': '#e2e8f0',
        'background': '#f8fafc'
      });

      $(this).addClass('is-selected').css({
        'border-color': '#14b8a6',
        'background': '#f0fdfa'
      });
    });

    // Image Upload
    $(document).on('click', '#dakhl-popup-img-uploader', function(e) {
      if ($(e.target).closest('#dakhl-popup-img-remove-btn').length) {
        return;
      }
      e.preventDefault();

      var popupUploader = wp.media({
        title: 'انتخاب تصویر پاپ‌آپ',
        button: { text: 'استفاده از این تصویر' },
        multiple: false
      }).on('select', function() {
        var attachment = popupUploader.state().get('selection').first().toJSON();
        $('#dakhl_popup_image_input').val(attachment.url).trigger('change');
        $('#dakhl-popup-img-preview').attr('src', attachment.url).show();
        $('#dakhl-popup-img-placeholder').hide();
        $('#dakhl-popup-img-remove-btn').css('display', 'flex');
      }).open();
    });

    // Image Remove
    $(document).on('click', '#dakhl-popup-img-remove-btn', function(e) {
      e.preventDefault();
      e.stopPropagation();
      $('#dakhl_popup_image_input').val('').trigger('change');
      $('#dakhl-popup-img-preview').attr('src', '').hide();
      $('#dakhl-popup-img-placeholder').css('display', 'flex');
      $(this).hide();
    });

    // Trigger Select Unit Sync
    $(document).on('change', '#dakhl_popup_trigger_select', function() {
      var val = $(this).val();
      if (val === 'scroll') {
        $('#dakhl_popup_unit_label').text('درصد (%)');
      } else {
        $('#dakhl_popup_unit_label').text('ثانیه');
      }
    });

    // ==========================================
    // SMS GATEWAY & AUTH (پنل پیامک و احراز هویت)
    // ==========================================

    // Toggle Password Visibility
    $(document).on('click', '#dakhl-toggle-password-btn', function(e) {
      e.preventDefault();
      var input = $('#dakhl_auth_password_input');
      if (input.attr('type') === 'password') {
        input.attr('type', 'text');
        $(this).text('مخفی').css('background', '#cbd5e1');
      } else {
        input.attr('type', 'password');
        $(this).text('نمایش').css('background', '#e2e8f0');
      }
    });

    // Toggle IPPanel Password / Key Visibility
    $(document).on('click', '#dakhl-toggle-ippanel-pass-btn, #dakhl-toggle-ippanel-key-btn', function(e) {
      e.preventDefault();
      var input = $('#dakhl_auth_ippanel_password_input');
      if (!input.length) {
        input = $('#dakhl_auth_ippanel_apikey_input');
      }
      if (input.attr('type') === 'password') {
        input.attr('type', 'text');
        $(this).text('مخفی').css('background', '#cbd5e1');
      } else {
        input.attr('type', 'password');
        $(this).text('نمایش').css('background', '#e2e8f0');
      }
    });

    // Toggle Online Payamak Key Visibility
    $(document).on('click', '#dakhl-toggle-onlinepayamak-key-btn', function(e) {
      e.preventDefault();
      var input = $('#dakhl_auth_onlinepayamak_apikey_input');
      if (input.attr('type') === 'password') {
        input.attr('type', 'text');
        $(this).text('مخفی').css('background', '#cbd5e1');
      } else {
        input.attr('type', 'password');
        $(this).text('نمایش').css('background', '#e2e8f0');
      }
    });

    // Toggle Kavenegar API Key Visibility
    $(document).on('click', '#dakhl-toggle-kavenegar-key-btn', function(e) {
      e.preventDefault();
      var input = $('#dakhl_auth_kavenegar_apikey_input');
      if (input.attr('type') === 'password') {
        input.attr('type', 'text');
        $(this).text('مخفی').css('background', '#cbd5e1');
      } else {
        input.attr('type', 'password');
        $(this).text('نمایش').css('background', '#e2e8f0');
      }
    });

    // SMS Provider Switcher
    $(document).on('click', '.dakhl-sms-provider-card', function(e) {
      e.preventDefault();
      var card = $(this);
      var provider = card.data('provider');
      if (!provider) return;

      // Update hidden input
      $('#auth_sms_provider').val(provider).trigger('change');

      // Update card styles
      $('.dakhl-sms-provider-card').each(function() {
        var c = $(this);
        if (c.data('provider') === provider) {
          c.addClass('is-active').css({
            'border': '1.5px solid #10b981',
            'background': '#ecfdf5',
            'box-shadow': '0 4px 12px rgba(16,185,129,0.12)'
          });
          c.find('.provider-badge').css({
            'background': '#10b981',
            'color': '#ffffff'
          }).text('فعال');
        } else {
          c.removeClass('is-active').css({
            'border': '1px solid #e2e8f0',
            'background': '#f8fafc',
            'box-shadow': 'none'
          });
          c.find('.provider-badge').css({
            'background': '#e2e8f0',
            'color': '#64748b'
          }).text('انتخاب');
        }
      });

      // Switch config boxes
      if (provider === 'ippanel') {
        $('#dakhl-sms-config-melipayamak, #dakhl-sms-config-onlinepayamak, #dakhl-sms-config-kavenegar').stop(true, true).slideUp(200);
        $('#dakhl-sms-config-ippanel').stop(true, true).slideDown(250);
      } else if (provider === 'onlinepayamak') {
        $('#dakhl-sms-config-melipayamak, #dakhl-sms-config-ippanel, #dakhl-sms-config-kavenegar').stop(true, true).slideUp(200);
        $('#dakhl-sms-config-onlinepayamak').stop(true, true).slideDown(250);
      } else if (provider === 'kavenegar') {
        $('#dakhl-sms-config-melipayamak, #dakhl-sms-config-ippanel, #dakhl-sms-config-onlinepayamak').stop(true, true).slideUp(200);
        $('#dakhl-sms-config-kavenegar').stop(true, true).slideDown(250);
      } else {
        $('#dakhl-sms-config-ippanel, #dakhl-sms-config-onlinepayamak, #dakhl-sms-config-kavenegar').stop(true, true).slideUp(200);
        $('#dakhl-sms-config-melipayamak').stop(true, true).slideDown(250);
      }
    });

    // Live SMS Test Button
    $(document).on('click', '#dakhl-btn-test-sms', function(e) {
      e.preventDefault();

      var btn = $(this);
      var phone = $('#dakhl_test_sms_phone').val().trim();
      var provider = $('#auth_sms_provider').val() || 'melipayamak';
      var resultBox = $('#dakhl_test_sms_result');

      if (!phone) {
        resultBox.show().css({
          'background': '#fef2f2',
          'color': '#b91c1c',
          'border': '1px solid #fecaca'
        }).html('لطفاً شماره موبایل گیرنده تست را وارد کنید.');
        $('#dakhl_test_sms_phone').focus();
        return;
      }

      var postData = {
        action: 'dakhl_test_sms',
        nonce: (typeof dakhl_admin_obj !== 'undefined' && dakhl_admin_obj.nonce) ? dakhl_admin_obj.nonce : '',
        phone: phone,
        provider: provider
      };

      if (provider === 'ippanel') {
        postData.username = $('input[name="auth_ippanel_username"]').val().trim();
        postData.password = $('input[name="auth_ippanel_password"]').val().trim();
        postData.from     = $('input[name="auth_ippanel_from"]').val().trim();
        postData.pattern  = $('input[name="auth_ippanel_pattern"]').val().trim();
        postData.param    = $('input[name="auth_ippanel_param"]').val().trim();

        if (!postData.password) {
          resultBox.show().css({
            'background': '#fef2f2',
            'color': '#b91c1c',
            'border': '1px solid #fecaca'
          }).html('لطفاً رمز عبور یا کلید دسترسی آی‌پی‌پنل را وارد کنید.');
          $('input[name="auth_ippanel_password"]').focus();
          return;
        }
        if (!postData.pattern) {
          resultBox.show().css({
            'background': '#fef2f2',
            'color': '#b91c1c',
            'border': '1px solid #fecaca'
          }).html('لطفاً کد پترن یا شناسه الگوی آی‌پی‌پنل را وارد کنید.');
          $('input[name="auth_ippanel_pattern"]').focus();
          return;
        }
      } else if (provider === 'onlinepayamak') {
        var toAscii = function(str) {
          if (!str) return '';
          return str.replace(/[۰-۹]/g, function(d) { return d.charCodeAt(0) - 1776; })
                    .replace(/[٠-٩]/g, function(d) { return d.charCodeAt(0) - 1632; });
        };
        postData.apikey   = toAscii($('input[name="auth_onlinepayamak_apikey"]').val().trim());
        postData.template = toAscii($('input[name="auth_onlinepayamak_template"]').val().trim());
        postData.param    = toAscii($('input[name="auth_onlinepayamak_param"]').val().trim());
        postData.type     = $('select[name="auth_onlinepayamak_type"]').val() || 'sms';
        postData.sender   = $('input[name="auth_onlinepayamak_sender"]').length ? toAscii($('input[name="auth_onlinepayamak_sender"]').val().trim()) : '';

        if (!postData.apikey) {
          resultBox.show().css({
            'background': '#fef2f2',
            'color': '#b91c1c',
            'border': '1px solid #fecaca'
          }).html('لطفاً کلید وب‌سرویس (API Key) آنلاین پیامک را وارد کنید.');
          $('input[name="auth_onlinepayamak_apikey"]').focus();
          return;
        }
        if (!postData.template) {
          resultBox.show().css({
            'background': '#fef2f2',
            'color': '#b91c1c',
            'border': '1px solid #fecaca'
          }).html('لطفاً نام قالب (Template) آنلاین پیامک را وارد کنید.');
          $('input[name="auth_onlinepayamak_template"]').focus();
          return;
        }
      } else if (provider === 'kavenegar') {
        postData.apikey  = $('input[name="auth_kavenegar_apikey"]').val().trim();
        postData.pattern = $('input[name="auth_kavenegar_sender"]').val().trim();

        if (!postData.apikey) {
          resultBox.show().css({
            'background': '#fef2f2',
            'color': '#b91c1c',
            'border': '1px solid #fecaca'
          }).html('لطفاً کلید وب‌سرویس (API Key) کاوه‌نگار را وارد کنید.');
          $('input[name="auth_kavenegar_apikey"]').focus();
          return;
        }
        if (!postData.pattern) {
          resultBox.show().css({
            'background': '#fef2f2',
            'color': '#b91c1c',
            'border': '1px solid #fecaca'
          }).html('لطفاً نام الگوی تایید شده در کاوه‌نگار را وارد کنید.');
          $('input[name="auth_kavenegar_sender"]').focus();
          return;
        }
      } else {
        postData.username = $('input[name="auth_melipayamak_username"]').val().trim();
        postData.password = $('input[name="auth_melipayamak_password"]').val().trim();
        postData.pattern  = $('input[name="auth_pattern_code"]').val().trim();

        if (!postData.username || !postData.password) {
          resultBox.show().css({
            'background': '#fef2f2',
            'color': '#b91c1c',
            'border': '1px solid #fecaca'
          }).html('لطفاً نام کاربری و رمز عبور ملی‌پیامک را وارد کنید.');
          return;
        }
        if (!postData.pattern) {
          resultBox.show().css({
            'background': '#fef2f2',
            'color': '#b91c1c',
            'border': '1px solid #fecaca'
          }).html('لطفاً کد پترن ملی‌پیامک را وارد کنید.');
          $('input[name="auth_pattern_code"]').focus();
          return;
        }
      }

      btn.prop('disabled', true).css('opacity', '0.7');
      btn.find('.btn-text').text('در حال ارسال...');
      btn.find('.spinner').show();
      resultBox.hide();

      var ajaxUrl = (typeof dakhl_admin_obj !== 'undefined' && dakhl_admin_obj.ajax_url) ? dakhl_admin_obj.ajax_url : (typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php');

      $.ajax({
        url: ajaxUrl,
        type: 'POST',
        data: postData,
        success: function(res) {
          resultBox.show();
          if (res.success) {
            resultBox.css({
              'background': '#f0fdf4',
              'color': '#15803d',
              'border': '1px solid #bbf7d0'
            }).html(res.data.message);
          } else {
            resultBox.css({
              'background': '#fef2f2',
              'color': '#b91c1c',
              'border': '1px solid #fecaca'
            }).html(res.data ? res.data.message : 'خطا در ارسال پیامک.');
          }
        },
        error: function() {
          resultBox.show().css({
            'background': '#fef2f2',
            'color': '#b91c1c',
            'border': '1px solid #fecaca'
          }).html('خطا در برقراری ارتباط با سرور.');
        },
        complete: function() {
          btn.prop('disabled', false).css('opacity', '1');
          btn.find('.btn-text').text('ارسال تست');
          btn.find('.spinner').hide();
        }
      });
    });

    // Toggle & Load SMS Logs
    $(document).on('click', '#dakhl-toggle-sms-logs-btn', function(e) {
      e.preventDefault();
      var wrapper = $('#dakhl-sms-logs-wrapper');
      if (wrapper.is(':visible')) {
        wrapper.slideUp(200);
        return;
      }
      wrapper.slideDown(250);
      loadSmsLogs();
    });

    function loadSmsLogs() {
      var tbody = $('#dakhl-sms-logs-tbody');
      tbody.html('<tr><td colspan="7" style="padding: 20px; text-align: center; color: #94a3b8;">در حال دریافت اطلاعات...</td></tr>');

      var ajaxUrl = (typeof dakhl_admin_obj !== 'undefined' && dakhl_admin_obj.ajax_url) ? dakhl_admin_obj.ajax_url : (typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php');
      var nonce = (typeof dakhl_admin_obj !== 'undefined' && dakhl_admin_obj.nonce) ? dakhl_admin_obj.nonce : '';

      $.ajax({
        url: ajaxUrl,
        type: 'POST',
        data: {
          action: 'dakhl_get_sms_logs',
          nonce: nonce
        },
        success: function(res) {
          if (res.success && res.data.logs && res.data.logs.length > 0) {
            var html = '';
            var eventNames = {
              'customer_order_placed': 'ثبت سفارش خریدار',
              'customer_order_processing': 'پرداخت موفق سفارش',
              'customer_order_completed': 'تکمیل سفارش',
              'customer_order_cancelled': 'لغو سفارش',
              'customer_order_shipped': 'ارسال با پست',
              'customer_ticket_reply': 'پاسخ تیکت',
              'customer_welcome_register': 'خوش‌آمدگویی',
              'admin_order_placed': 'سفارش جدید (مدیر)',
              'admin_ticket_created': 'تیکت جدید (مدیر)',
              'admin_low_stock': 'کمبود انبار',
              'admin_no_stock': 'اتمام موجودی'
            };

            $.each(res.data.logs, function(idx, log) {
              var evLabel = eventNames[log.event_key] || log.event_key;
              var isSuccess = log.status === 'success';
              var statusBadge = isSuccess
                ? '<span style="background: #ecfdf5; color: #047857; padding: 2px 8px; border-radius: 9999px; font-weight: 700; font-size: 11px;">موفق</span>'
                : '<span style="background: #fef2f2; color: #b91c1c; padding: 2px 8px; border-radius: 9999px; font-weight: 700; font-size: 11px;" title="' + (log.response_message || '') + '">خطا</span>';

              html += '<tr style="border-bottom: 1px solid #e2e8f0;">' +
                '<td style="padding: 10px 14px; font-weight: 700; color: #64748b;">#' + log.id + '</td>' +
                '<td style="padding: 10px 14px; font-family: monospace; font-weight: 700;">' + log.phone + '</td>' +
                '<td style="padding: 10px 14px; font-weight: 700; color: #0f172a;">' + evLabel + '</td>' +
                '<td style="padding: 10px 14px; color: #475569;">' + log.provider + '</td>' +
                '<td style="padding: 10px 14px; font-family: monospace; font-size: 11px; color: #64748b;">' + (log.tracking_id || '---') + '</td>' +
                '<td style="padding: 10px 14px;">' + statusBadge + '</td>' +
                '<td style="padding: 10px 14px; font-size: 11px; color: #64748b;">' + log.created_at + '</td>' +
                '</tr>';
            });
            tbody.html(html);
          } else {
            tbody.html('<tr><td colspan="7" style="padding: 24px; text-align: center; color: #64748b;">هنوز هیچ پیامکی در سامانه ثبت نشده است.</td></tr>');
          }
        },
        error: function() {
          tbody.html('<tr><td colspan="7" style="padding: 20px; text-align: center; color: #b91c1c;">خطا در دریافت لاگ‌ها.</td></tr>');
        }
      });
    }

    // Clear SMS Logs
    $(document).on('click', '#dakhl-clear-sms-logs-btn', function(e) {
      e.preventDefault();
      if (!confirm('آیا از پاکسازی تمام تاریخچه پیامک‌ها اطمینان دارید؟')) {
        return;
      }
      var ajaxUrl = (typeof dakhl_admin_obj !== 'undefined' && dakhl_admin_obj.ajax_url) ? dakhl_admin_obj.ajax_url : (typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php');
      var nonce = (typeof dakhl_admin_obj !== 'undefined' && dakhl_admin_obj.nonce) ? dakhl_admin_obj.nonce : '';

      $.ajax({
        url: ajaxUrl,
        type: 'POST',
        data: {
          action: 'dakhl_clear_sms_logs',
          nonce: nonce
        },
        success: function() {
          loadSmsLogs();
        }
      });
    });

    // ==========================================================================
    // Smart Event SMS Automations & Live Preview
    // ==========================================================================
    // Tab switching inside modal-sms-automation
    $(document).on('click', '.dakhl-sms-nav-btn', function(e) {
      e.preventDefault();
      var tab = $(this).data('tab');
      $('.dakhl-sms-nav-btn').removeClass('is-active').css({
        'background': 'transparent',
        'color': '#475569'
      });
      $(this).addClass('is-active').css({
        'background': '#0284c7',
        'color': '#ffffff'
      });
      $('.dakhl-sms-tab-pane').hide();
      $('#dakhl-sms-tab-' + tab).stop(true, true).fadeIn(150);
      if (tab === 'logs') {
        loadSmsLogsAuto();
      }
    });

    // Tag button insertion into textarea
    $(document).on('click', '.dakhl-sms-tag-btn', function(e) {
      e.preventDefault();
      var targetId = $(this).data('target');
      var tag = $(this).data('tag');
      var textarea = document.getElementById(targetId);
      if (!textarea) return;

      var start = textarea.selectionStart || 0;
      var end = textarea.selectionEnd || 0;
      var text = textarea.value;
      var replacement = ' ' + tag + ' ';
      textarea.value = text.substring(0, start) + replacement + text.substring(end);
      textarea.selectionStart = textarea.selectionEnd = start + replacement.length;
      textarea.focus();
      $(textarea).trigger('input');
    });

    // Update real-time SMS bubble preview
    function updateSmsBubblePreview(textarea) {
      var $ta = $(textarea);
      var targetPreviewId = $ta.data('preview-target');
      if (!targetPreviewId) return;
      var $bubble = $('#' + targetPreviewId);
      if (!$bubble.length) return;

      var text = $ta.val() || '';
      var sampleData = {
        '{نام}': 'علی رضایی',
        '{شماره_سفارش}': '۱۰۴۵۲',
        '{مبلغ}': '۱,۲۵۰,۰۰۰ تومان',
        '{کد_رهگیری}': '198273645019283746501928',
        '{نام_سایت}': 'فروشگاه ما',
        '{موضوع}': 'پیگیری ارسال سفارش',
        '{شماره_تیکت}': 'TK-402',
        '{نام_کالا}': 'گوشی سامسونگ A54',
        '{موجودی}': '۲'
      };

      for (var key in sampleData) {
        var regex = new RegExp(key.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g');
        text = text.replace(regex, sampleData[key]);
      }

      var safeText = $('<div>').text(text).html().replace(/\n/g, '<br>');
      $bubble.html(safeText || '<span style="color: #94a3b8; font-style: italic;">متن پیامک خالی است...</span>');
    }

    $(document).on('input', '.dakhl-sms-textarea', function() {
      updateSmsBubblePreview(this);
    });

    // Initialize all previews when modal opens
    $(document).on('click', '[data-modal-target="modal-sms-automation"]', function() {
      setTimeout(function() {
        $('.dakhl-sms-textarea').each(function() {
          updateSmsBubblePreview(this);
        });
      }, 50);
    });

    // Load logs in Automation modal
    function loadSmsLogsAuto() {
      var tbody = $('#dakhl-sms-logs-tbody-auto');
      if (!tbody.length) return;
      tbody.html('<tr><td colspan="8" style="padding: 24px; text-align: center; color: #94a3b8;">در حال دریافت اطلاعات گزارش‌ها...</td></tr>');

      var ajaxUrl = (typeof dakhl_admin_obj !== 'undefined' && dakhl_admin_obj.ajax_url) ? dakhl_admin_obj.ajax_url : (typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php');
      var nonce = (typeof dakhl_admin_obj !== 'undefined' && dakhl_admin_obj.nonce) ? dakhl_admin_obj.nonce : '';

      $.ajax({
        url: ajaxUrl,
        type: 'POST',
        data: {
          action: 'dakhl_get_sms_logs',
          nonce: nonce
        },
        success: function(res) {
          if (res.success && res.data.logs && res.data.logs.length > 0) {
            var html = '';
            var eventNames = {
              'customer_order_placed': 'ثبت سفارش خریدار',
              'customer_order_processing': 'پرداخت موفق سفارش',
              'customer_order_completed': 'تکمیل سفارش',
              'customer_order_cancelled': 'لغو سفارش',
              'customer_order_shipped': 'ارسال با پست',
              'customer_ticket_reply': 'پاسخ تیکت',
              'customer_welcome_register': 'خوش‌آمدگویی',
              'admin_order_placed': 'سفارش جدید (مدیر)',
              'admin_ticket_created': 'تیکت جدید (مدیر)',
              'admin_low_stock': 'کمبود انبار',
              'admin_no_stock': 'اتمام موجودی'
            };

            $.each(res.data.logs, function(idx, log) {
              var evLabel = eventNames[log.event_key] || log.event_key;
              var isSuccess = log.status === 'success';
              var statusBadge = isSuccess
                ? '<span style="background: #ecfdf5; color: #047857; padding: 2px 8px; border-radius: 9999px; font-weight: 700; font-size: 11px;">موفق</span>'
                : '<span style="background: #fef2f2; color: #b91c1c; padding: 2px 8px; border-radius: 9999px; font-weight: 700; font-size: 11px;" title="' + (log.response_message || '') + '">خطا</span>';

              var msgText = log.message_text ? $('<div>').text(log.message_text).html() : '<span style="color: #94a3b8;">---</span>';

              html += '<tr style="border-bottom: 1px solid #e2e8f0;">' +
                '<td style="padding: 10px 14px; font-weight: 700; color: #64748b;">#' + log.id + '</td>' +
                '<td style="padding: 10px 14px; font-family: monospace; font-weight: 700;">' + log.phone + '</td>' +
                '<td style="padding: 10px 14px; font-weight: 700; color: #0f172a;">' + evLabel + '</td>' +
                '<td style="padding: 10px 14px; font-size: 11.5px; color: #334155; max-width: 260px; line-height: 1.5;">' + msgText + '</td>' +
                '<td style="padding: 10px 14px; color: #475569;">' + log.provider + '</td>' +
                '<td style="padding: 10px 14px; font-family: monospace; font-size: 11px; color: #64748b;">' + (log.tracking_id || '---') + '</td>' +
                '<td style="padding: 10px 14px;">' + statusBadge + '</td>' +
                '<td style="padding: 10px 14px; font-size: 11px; color: #64748b;">' + log.created_at + '</td>' +
                '</tr>';
            });
            tbody.html(html);
          } else {
            tbody.html('<tr><td colspan="8" style="padding: 24px; text-align: center; color: #64748b;">هنوز هیچ پیامکی در سامانه ثبت نشده است.</td></tr>');
          }
        },
        error: function() {
          tbody.html('<tr><td colspan="8" style="padding: 20px; text-align: center; color: #b91c1c;">خطا در دریافت لاگ‌ها.</td></tr>');
        }
      });
    }

    $(document).on('click', '#dakhl-refresh-sms-logs-btn', function(e) {
      e.preventDefault();
      loadSmsLogsAuto();
    });

    $(document).on('click', '#dakhl-clear-sms-logs-btn-auto', function(e) {
      e.preventDefault();
      if (!confirm('آیا از پاکسازی تمام تاریخچه پیامک‌ها اطمینان دارید؟')) {
        return;
      }
      var ajaxUrl = (typeof dakhl_admin_obj !== 'undefined' && dakhl_admin_obj.ajax_url) ? dakhl_admin_obj.ajax_url : (typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php');
      var nonce = (typeof dakhl_admin_obj !== 'undefined' && dakhl_admin_obj.nonce) ? dakhl_admin_obj.nonce : '';

      $.ajax({
        url: ajaxUrl,
        type: 'POST',
        data: {
          action: 'dakhl_clear_sms_logs',
          nonce: nonce
        },
        success: function() {
          loadSmsLogsAuto();
          if (typeof loadSmsLogs === 'function') loadSmsLogs();
        }
      });
    });

    // Test SMS in Automation Modal
    $(document).on('click', '#dakhl-btn-test-sms-auto', function(e) {
      e.preventDefault();
      var btn = $(this);
      var phone = $('#dakhl_test_sms_phone_auto').val().trim();
      var resultBox = $('#dakhl_test_sms_result_auto');

      if (!phone) {
        resultBox.show().css({
          'background': '#fef2f2',
          'color': '#b91c1c',
          'border': '1px solid #fecaca'
        }).html('لطفاً شماره موبایل گیرنده تست را وارد کنید.');
        $('#dakhl_test_sms_phone_auto').focus();
        return;
      }

      // Sync phone to main test input and trigger main test
      $('#dakhl_test_sms_phone').val(phone);
      btn.prop('disabled', true).css('opacity', '0.7');
      btn.find('.btn-text').text('در حال ارسال...');
      btn.find('.spinner').show();
      resultBox.hide();

      $('#dakhl-btn-test-sms').trigger('click');

      // Poll result with safety timeout
      var pollAttempts = 0;
      var checkInterval = setInterval(function() {
        pollAttempts++;
        var mainRes = $('#dakhl_test_sms_result');
        if (mainRes.is(':visible') || pollAttempts > 100) {
          clearInterval(checkInterval);
          btn.prop('disabled', false).css('opacity', '1');
          btn.find('.btn-text').text('ارسال تست سریع');
          btn.find('.spinner').hide();
          if (mainRes.is(':visible')) {
            resultBox.show().attr('style', mainRes.attr('style')).html(mainRes.html());
            loadSmsLogsAuto();
          } else {
            resultBox.show().css({
              'background': '#fef2f2',
              'color': '#b91c1c',
              'border': '1px solid #fecaca'
            }).html('زمان پاسخ سرور به پایان رسید. لطفاً صحت اطلاعات درگاه را بررسی نمایید.');
          }
        }
      }, 300);
    });

    // ==========================================================================
    // Real-Time Online Visitors Live Polling & Admin Stream UI
    // ==========================================================================
    (function initAdminOnlineMonitor() {
      if (typeof dakhl_admin_obj === 'undefined' || !dakhl_admin_obj.ajax_url || !dakhl_admin_obj.nonce) {
        return;
      }

      var $pillTotal = $('#dakhl-live-total-badge');
      var $pillReg = $('#dakhl-live-reg-badge');
      var $pillGuest = $('#dakhl-live-guest-badge');

      var $cardTotal = $('#dakhl-card-online-total');
      var $cardReg = $('#dakhl-card-online-reg');
      var $cardGuest = $('#dakhl-card-online-guest');

      var $modalTotal = $('#dakhl-modal-online-total');
      var $modalReg = $('#dakhl-modal-online-reg');
      var $modalGuest = $('#dakhl-modal-online-guest');
      var $modalRegRatio = $('#dakhl-modal-online-reg-ratio');
      var $modalGuestRatio = $('#dakhl-modal-online-guest-ratio');

      var $ratioRegText = $('#dakhl-ratio-reg-text');
      var $ratioGuestText = $('#dakhl-ratio-guest-text');
      var $progressBar = $('#dakhl-progress-registered');
      var $tableBody = $('#dakhl-online-users-table-body');
      var $syncTime = $('#dakhl-online-sync-time');
      var $refreshBtn = $('#dakhl-refresh-online-btn');
      var $refreshIcon = $('#dakhl-refresh-online-icon');
      var $togglePoll = $('#dakhl-toggle-live-poll');

      var pollTimer = null;
      var isPolling = false;
      var POLL_INTERVAL = 30000; // 30 seconds safe interval to protect server concurrency

      function renderUsersTable(users) {
        if (!users || !users.length) {
          $tableBody.html('<tr><td colspan="5" style="text-align: center; padding: 40px; color: #94a3b8; font-weight: 600;">در حال حاضر هیچ کاربری در سایت فعال نیست.</td></tr>');
          return;
        }

        var html = '';
        users.forEach(function(u) {
          var avatarHtml = '';
          if (u.avatar) {
            avatarHtml = '<img src="' + u.avatar + '" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; border: 1px solid #e2e8f0;" alt="' + u.name + '">';
          } else {
            var iconBg = u.is_registered ? '#eef2ff' : '#fef3c7';
            var iconCol = u.is_registered ? '#4f46e5' : '#d97706';
            var iconChar = u.is_registered ? '👤' : '🌐';
            avatarHtml = '<div style="width: 32px; height: 32px; border-radius: 50%; background: ' + iconBg + '; color: ' + iconCol + '; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 800;">' + iconChar + '</div>';
          }

          var roleBadge = '';
          if (u.is_registered) {
            roleBadge = '<span style="background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; padding: 3px 10px; border-radius: 8px; font-size: 11px; font-weight: 800; display: inline-flex; align-items: center; gap: 4px;"><span>✓</span><span>' + u.role_label + '</span></span>';
          } else {
            roleBadge = '<span style="background: #fef3c7; color: #b45309; border: 1px solid #fde68a; padding: 3px 10px; border-radius: 8px; font-size: 11px; font-weight: 800; display: inline-flex; align-items: center; gap: 4px;"><span>مهمان</span></span>';
          }

          var subText = u.is_registered ? '<span style="font-size: 10.5px; color: #64748b; font-weight: 500;">شناسه: #' + u.user_id + '</span>' : '<span style="font-size: 10.5px; color: #94a3b8; font-weight: 500;">بازدیدکننده بدون لاگین</span>';

          html += '<tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s ease;" onmouseover="this.style.background=\'#f8fafc\';" onmouseout="this.style.background=\'transparent\';">';
          html += '  <td style="padding: 12px 16px;"><div style="display: flex; align-items: center; gap: 10px;">' + avatarHtml + '<div><strong style="color: #0f172a; font-size: 13px; display: block;">' + u.name + '</strong>' + subText + '</div></div></td>';
          html += '  <td style="padding: 12px 16px;">' + roleBadge + '</td>';
          html += '  <td style="padding: 12px 16px;"><a href="' + u.url + '" target="_blank" style="color: #0284c7; text-decoration: none; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; max-width: 220px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; direction: ltr; text-align: left;" title="' + u.url + '"><span>' + u.url_display + '</span><span style="font-size: 10px; opacity: 0.6;">↗</span></a></td>';
          html += '  <td style="padding: 12px 16px; color: #64748b; font-size: 12px; font-weight: 600;">' + u.last_active + '</td>';
          html += '  <td style="padding: 12px 16px; text-align: center;"><span style="display: inline-block; width: 9px; height: 9px; border-radius: 50%; background: #10b981; box-shadow: 0 0 0 3px rgba(16,185,129,0.2); animation: pulseIcon 2s infinite;" title="آنلاین و متصل"></span></td>';
          html += '</tr>';
        });

        $tableBody.html(html);
      }

      function updateUI(data) {
        if (!data) return;

        // Header Pill
        $pillTotal.text(data.total);
        $pillReg.text(data.registered);
        $pillGuest.text(data.guests);

        // Bento Grid Card
        $cardTotal.text(data.total);
        $cardReg.text(data.registered);
        $cardGuest.text(data.guests);

        // Modal KPIs
        $modalTotal.text(data.total);
        $modalReg.text(data.registered);
        $modalGuest.text(data.guests);
        $modalRegRatio.text(data.ratio_registered + '%');
        $modalGuestRatio.text(data.ratio_guests + '%');

        // Ratio Bar
        $ratioRegText.text(data.ratio_registered + '%');
        $ratioGuestText.text(data.ratio_guests + '%');
        $progressBar.css('width', data.ratio_registered + '%');

        // Sync Time
        if (data.timestamp) {
          $syncTime.text(data.timestamp);
        }

        // Table
        if (data.recent_users) {
          renderUsersTable(data.recent_users);
        }
      }

      function fetchStats(isManual) {
        if (isPolling) return;
        isPolling = true;

        if (isManual && $refreshIcon.length) {
          $refreshIcon.css('transform', 'rotate(360deg)');
        }

        $.ajax({
          url: dakhl_admin_obj.ajax_url,
          type: 'POST',
          data: {
            action: 'dakhl_get_online_users_stats',
            nonce: dakhl_admin_obj.nonce
          },
          success: function(res) {
            if (res && res.success && res.data) {
              updateUI(res.data);
            }
          },
          complete: function() {
            isPolling = false;
            if (isManual && $refreshIcon.length) {
              setTimeout(function() {
                $refreshIcon.css('transform', 'none');
              }, 400);
            }
          }
        });
      }

      // Manual Refresh button
      $refreshBtn.on('click', function(e) {
        e.preventDefault();
        fetchStats(true);
      });

      // Polling Loop
      function startPolling() {
        if (!pollTimer) {
          pollTimer = setInterval(function() {
            if ($togglePoll.length && !$togglePoll.is(':checked')) {
              return;
            }
            if (document.visibilityState === 'visible') {
              fetchStats(false);
            }
          }, POLL_INTERVAL);
        }
      }

      function stopPolling() {
        if (pollTimer) {
          clearInterval(pollTimer);
          pollTimer = null;
        }
      }

      // Initial fetch immediately on page load
      setTimeout(function() {
        fetchStats(false);
      }, 200);

      startPolling();

      // Pause/resume when tab is hidden/visible
      document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'visible') {
          fetchStats(false);
          startPolling();
        } else {
          stopPolling();
        }
      });

      // Refresh immediately when clicking pill or card to open modal
      $(document).on('click', '[data-modal-target="modal-online-users"]', function() {
        fetchStats(false);
      });

      // Send offline beacon if admin tab closes
      window.addEventListener('pagehide', function() {
        if (navigator.sendBeacon && dakhl_admin_obj && dakhl_admin_obj.ajax_url && dakhl_admin_obj.nonce) {
          var fd = new FormData();
          fd.append('action', 'dakhl_track_offline');
          fd.append('nonce', dakhl_admin_obj.nonce);
          navigator.sendBeacon(dakhl_admin_obj.ajax_url, fd);
        }
      });
    })();

    // ----------------------------------------------------
    // INVOICE BUILDER: MEDIA UPLOADERS & INTERACTIVITY
    // ----------------------------------------------------
    $('#upload-invoice-logo-btn').on('click', function (e) {
      e.preventDefault();
      var uploader = wp.media({
        title: 'انتخاب لوگوی فاکتور',
        button: { text: 'استفاده از این تصویر' },
        multiple: false
      });
      uploader.on('select', function () {
        var attachment = uploader.state().get('selection').first().toJSON();
        $('#invoice_shop_logo').val(attachment.url).trigger('change');
        $('#invoice-logo-thumb-wrap').html('<img src="' + attachment.url + '" style="max-width:100%;max-height:100%;object-fit:contain;" alt="لوگو">');
        $('#remove-invoice-logo-btn').show();
      });
      uploader.open();
    });

    $('#remove-invoice-logo-btn').on('click', function (e) {
      e.preventDefault();
      $('#invoice_shop_logo').val('').trigger('change');
      $('#invoice-logo-thumb-wrap').html('<span style="font-size:18px;color:#94a3b8;">🖼️</span>');
      $(this).hide();
    });

    $('#upload-invoice-stamp-btn').on('click', function (e) {
      e.preventDefault();
      var uploader = wp.media({
        title: 'انتخاب تصویر مهر و امضای رسمی',
        button: { text: 'استفاده از این تصویر' },
        multiple: false
      });
      uploader.on('select', function () {
        var attachment = uploader.state().get('selection').first().toJSON();
        $('#invoice_stamp_signature_img').val(attachment.url).trigger('change');
        $('#invoice-stamp-thumb-wrap').html('<img src="' + attachment.url + '" style="max-width:100%;max-height:100%;object-fit:contain;" alt="مهر و امضا">');
        $('#remove-invoice-stamp-btn').show();
      });
      uploader.open();
    });

    $('#remove-invoice-stamp-btn').on('click', function (e) {
      e.preventDefault();
      $('#invoice_stamp_signature_img').val('').trigger('change');
      $('#invoice-stamp-thumb-wrap').html('<span style="font-size:24px;color:#94a3b8;">🔏</span>');
      $(this).hide();
    });

    // Dynamic styling update for radio cards (paper size & orientation)
    $('input[name="invoice_paper_size"], input[name="invoice_paper_orientation"]').on('change', function () {
      var name = $(this).attr('name');
      $('input[name="' + name + '"]').each(function () {
        var $parentLabel = $(this).closest('label');
        if ($(this).is(':checked')) {
          $parentLabel.css({ 'border-color': '#10b981', 'background': '#ecfdf5' });
        } else {
          $parentLabel.css({ 'border-color': '#e2e8f0', 'background': '#f8fafc' });
        }
      });
    });

    $('#upload-shipping-label-logo-btn').on('click', function (e) {
      e.preventDefault();
      var uploader = wp.media({
        title: 'انتخاب لوگوی برچسب پستی',
        button: { text: 'استفاده از این تصویر' },
        multiple: false
      });
      uploader.on('select', function () {
        var attachment = uploader.state().get('selection').first().toJSON();
        $('#shipping_label_sender_logo').val(attachment.url).trigger('change');
        $('#shipping-label-logo-thumb-wrap').html('<img src="' + attachment.url + '" style="max-width:100%;max-height:100%;object-fit:contain;" alt="لوگو">');
        $('#remove-shipping-label-logo-btn').show();
      });
      uploader.open();
    });

    $('#remove-shipping-label-logo-btn').on('click', function (e) {
      e.preventDefault();
      $('#shipping_label_sender_logo').val('').trigger('change');
      $('#shipping-label-logo-thumb-wrap').html('<span style="font-size:24px;color:#94a3b8;">🏷️</span>');
      $(this).hide();
    });

    $('input[name="shipping_label_paper_size"], input[name="shipping_label_paper_orientation"]').on('change', function () {
      var name = $(this).attr('name');
      $('input[name="' + name + '"]').each(function () {
        var $parentLabel = $(this).closest('label');
        if ($(this).is(':checked')) {
          $parentLabel.css({ 'border-color': '#d97706', 'background': '#fffbeb' });
        } else {
          $parentLabel.css({ 'border-color': '#e2e8f0', 'background': '#ffffff' });
        }
      });
    });

    // Segmented buttons for checkout & order fields (Required / Optional / Hide)
    function syncFieldSegmentedUI() {
      $('.dakhl-field-segmented').each(function () {
        var $group = $(this);
        var $row = $group.closest('.dakhl-field-item-row');
        var $badge = $row.find('.dakhl-field-status-badge');
        var isCore = $group.hasClass('dakhl-field-segmented-core');
        var reqVal = $group.find('input[name$="_required"]').val();
        var enVal = isCore ? '1' : $group.find('input[name$="_enable"]').val();

        $group.find('.dakhl-field-seg-btn').removeClass('active');

        if (!isCore && enVal !== '1') {
          $group.find('.dakhl-btn-seg-hide').addClass('active');
          $badge.text('حذف شده از فرم').css({ 'background': '#f1f5f9', 'color': '#64748b', 'border-color': '#cbd5e1' });
          $row.addClass('is-hidden-field');
        } else if (reqVal === '1') {
          $group.find('.dakhl-btn-seg-req').addClass('active');
          $badge.text('اجباری').css({ 'background': '#fef2f2', 'color': '#dc2626', 'border-color': '#fecaca' });
          $row.removeClass('is-hidden-field');
        } else {
          $group.find('.dakhl-btn-seg-opt').addClass('active');
          $badge.text('اختیاری').css({ 'background': '#f0fdf4', 'color': '#16a34a', 'border-color': '#bbf7d0' });
          $row.removeClass('is-hidden-field');
        }
      });
    }

    $(document).on('click', '.dakhl-field-seg-btn', function (e) {
      e.preventDefault();
      e.stopPropagation();
      var $btn = $(this);
      var action = $btn.data('action'); // 'required', 'optional', 'hide'
      var $group = $btn.closest('.dakhl-field-segmented');
      var field = $group.data('field');
      var $row = $btn.closest('.dakhl-field-item-row');
      var $badge = $row.find('.dakhl-field-status-badge');

      $group.find('.dakhl-field-seg-btn').removeClass('active');
      $btn.addClass('active');

      if (action === 'hide') {
        $group.find('input[name$="_enable"]').val('0').trigger('change');
        $group.find('input[name$="_required"]').val('0').trigger('change');
        $badge.text('حذف شده از فرم').css({ 'background': '#f1f5f9', 'color': '#64748b', 'border-color': '#cbd5e1' });
        $row.addClass('is-hidden-field');
      } else if (action === 'optional') {
        $group.find('input[name$="_enable"]').val('1').trigger('change');
        $group.find('input[name$="_required"]').val('0').trigger('change');
        $badge.text('اختیاری').css({ 'background': '#f0fdf4', 'color': '#16a34a', 'border-color': '#bbf7d0' });
        $row.removeClass('is-hidden-field');
      } else if (action === 'required') {
        $group.find('input[name$="_enable"]').val('1').trigger('change');
        $group.find('input[name$="_required"]').val('1').trigger('change');
        $badge.text('اجباری').css({ 'background': '#fef2f2', 'color': '#dc2626', 'border-color': '#fecaca' });
        $row.removeClass('is-hidden-field');
      }

      if (field === 'postcode') {
        var isPostcodeReq = (action === 'required');
        $('#dakhl-card-postcode-badge').text(isPostcodeReq ? 'کد پستی اجباری' : 'کد پستی اختیاری').css({
          'background': isPostcodeReq ? '#eff6ff' : '#f8fafc',
          'color': isPostcodeReq ? '#2563eb' : '#64748b',
          'border-color': isPostcodeReq ? '#bfdbfe' : '#cbd5e1'
        });
      }
    });

    // Realtime badge update for checkout fields requirement toggles (legacy fallback)
    $(document).on('change', '.dakhl-field-req-toggle', function () {
      var isReq = $(this).is(':checked');
      var inputName = $(this).attr('name');
      var $badge = $('.dakhl-field-status-badge[data-for="' + inputName + '"]');
      if (isReq) {
        $badge.text('اجباری').css({ 'background': '#fef2f2', 'color': '#dc2626', 'border-color': '#fecaca' });
      } else {
        $badge.text('اختیاری').css({ 'background': '#f0fdf4', 'color': '#16a34a', 'border-color': '#bbf7d0' });
      }
      if (inputName === 'checkout_postcode_required') {
        $('#dakhl-card-postcode-badge').text(isReq ? 'کد پستی اجباری' : 'کد پستی اختیاری').css({
          'background': isReq ? '#eff6ff' : '#f8fafc',
          'color': isReq ? '#2563eb' : '#64748b',
          'border-color': isReq ? '#bfdbfe' : '#cbd5e1'
        });
      }
    });

    // Click anywhere on option row to toggle switch (prevent if inside segmented control)
    $(document).on('click', '.dakhl-field-item-row', function (e) {
      if ($(e.target).closest('.dakhl-toggle, .dakhl-field-segmented').length) {
        return;
      }
      var $chk = $(this).find('input[type="checkbox"]');
      if ($chk.length) {
        $chk.prop('checked', !$chk.prop('checked')).trigger('change');
      }
    });

    // ==========================================
    // ABOUT US PAGE REPEATERS (STATS, VALUES, TIMELINE, TEAM)
    // ==========================================

    var pNumsFaAbout = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    function toPersianDigitsAbout(n) {
      return String(n).replace(/[0-9]/g, function(d) { return pNumsFaAbout[d]; });
    }

    // 1. STATS REPEATER
    function syncAboutStatsJSON() {
      var items = [];
      $('#dakhl-about-stats-repeater .dakhl-about-stat-item-card').each(function(idx) {
        var $item = $(this);
        var number = $item.find('.about-stat-number').val().trim();
        var suffix = $item.find('.about-stat-suffix').val().trim();
        var title  = $item.find('.about-stat-title').val().trim();
        var desc   = $item.find('.about-stat-desc').val().trim();
        var color  = $item.find('.about-stat-color').val() || '#3b82f6';
        var icon   = $item.find('.about-stat-icon').val().trim() || 'check';

        $item.attr('data-index', idx);
        $item.find('.dakhl-stat-badge-num').text('آمار ' + toPersianDigitsAbout(idx + 1)).css({
          'background': color + '18',
          'color': color,
          'border-color': color + '60'
        });
        $item.find('.dakhl-stat-card-title').text(title !== '' ? title : 'آمار ' + toPersianDigitsAbout(idx + 1));
        $item.find('span[id^="about-stat-prev-"]').css('color', color);

        items.push({
          number: number,
          suffix: suffix,
          title: title,
          desc: desc,
          color: color,
          icon: icon
        });
      });

      $('#about_page_stats_items').val(JSON.stringify(items)).trigger('input');
    }

    function addAboutStatCard() {
      var currentCount = $('#dakhl-about-stats-repeater .dakhl-about-stat-item-card').length;
      var numFa = toPersianDigitsAbout(currentCount + 1);
      var uniqueId = Date.now();
      var defaultColors = ['#3b82f6', '#10b981', '#8b5cf6', '#f59e0b', '#ec4899', '#06b6d4'];
      var pickColor = defaultColors[currentCount % defaultColors.length];

      var html = '<div class="dakhl-about-stat-item-card" data-index="' + currentCount + '" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; position: relative; transition: all 0.2s ease; display: none;">' +
        '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; padding-bottom: 6px; border-bottom: 1px solid #edf2f7;">' +
          '<div style="display: flex; align-items: center; gap: 8px;">' +
            '<span class="dakhl-stat-badge-num" style="background: ' + pickColor + '18; color: ' + pickColor + '; border: 1px solid ' + pickColor + '60; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 6px;">آمار ' + numFa + '</span>' +
            '<strong class="dakhl-stat-card-title" style="font-size: 12.5px; color: #0f172a;">آمار جدید</strong>' +
          '</div>' +
          '<div style="display: flex; align-items: center; gap: 8px;">' +
            '<label style="display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700; color: #475569; margin: 0; cursor: pointer;" title="رنگ این آمار">' +
              '<span>رنگ:</span>' +
              '<input type="color" class="about-stat-color" value="' + pickColor + '" style="width: 24px; height: 24px; padding: 0; border: none; border-radius: 6px; cursor: pointer;">' +
            '</label>' +
            '<button type="button" class="dakhl-remove-about-stat-item" style="background: transparent; border: none; color: #ef4444; cursor: pointer; padding: 4px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700;" title="حذف این آمار">' +
              '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
              '<span>حذف</span>' +
            '</button>' +
          '</div>' +
        '</div>' +
        '<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 8px; margin-bottom: 8px;">' +
          '<div>' +
            '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">مقدار عدد:</label>' +
            '<input type="text" class="dakhl-input about-stat-number" style="margin-bottom: 0; background: #ffffff;" value="" placeholder="مثلاً: ۱۰۰">' +
          '</div>' +
          '<div>' +
            '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">پسوند (علامت):</label>' +
            '<input type="text" class="dakhl-input about-stat-suffix" style="margin-bottom: 0; background: #ffffff; text-align: center;" value="+" placeholder="+ یا ٪">' +
          '</div>' +
        '</div>' +
        '<div style="margin-bottom: 8px;">' +
          '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">عنوان آمار:</label>' +
          '<input type="text" class="dakhl-input about-stat-title" style="margin-bottom: 0; background: #ffffff;" value="" placeholder="مثلاً: رضایت خریداران">' +
        '</div>' +
        '<div style="margin-bottom: 8px;">' +
          '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">توضیحات کوتاه:</label>' +
          '<input type="text" class="dakhl-input about-stat-desc" style="margin-bottom: 0; background: #ffffff;" value="" placeholder="توضیح کوتاه این دستاورد...">' +
        '</div>' +
        '<div>' +
          '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">آیکون:</label>' +
          '<div style="display: flex; gap: 6px; align-items: center;">' +
            '<input type="text" class="dakhl-input about-stat-icon dakhl-icon-input" data-preview="#about-stat-prev-' + uniqueId + '" value="check" placeholder="نام آیکون..." style="direction: ltr; font-family: monospace; font-size: 12px; padding: 7px 10px; font-weight: 700; flex: 1; margin-bottom: 0;">' +
            '<span id="about-stat-prev-' + uniqueId + '" style="width: 34px; height: 34px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; color: ' + pickColor + ';">' +
              '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>' +
            '</span>' +
            '<a href="/wp-admin/admin.php?page=dakhl-icons" target="_blank" class="dakhl-btn-secondary" style="white-space: nowrap; font-size: 11px; padding: 6px 10px; text-decoration: none;">کتابخانه</a>' +
          '</div>' +
        '</div>' +
      '</div>';

      var $newEl = $(html);
      $('#dakhl-about-stats-repeater').append($newEl);
      $newEl.fadeIn(250);
      $newEl.find('.about-stat-number').focus();
      syncAboutStatsJSON();
    }

    $(document).on('click', '#dakhl-add-about-stat-item', function(e) {
      e.preventDefault();
      addAboutStatCard();
    });

    $(document).on('click', '.dakhl-remove-about-stat-item', function(e) {
      e.preventDefault();
      var $card = $(this).closest('.dakhl-about-stat-item-card');
      $card.fadeOut(200, function() {
        $(this).remove();
        syncAboutStatsJSON();
      });
    });

    $(document).on('input change', '#dakhl-about-stats-repeater input', function() {
      syncAboutStatsJSON();
    });

    // 2. VALUES REPEATER
    function syncAboutValuesJSON() {
      var items = [];
      $('#dakhl-about-values-repeater .dakhl-about-value-item-card').each(function(idx) {
        var $item = $(this);
        var title = $item.find('.about-value-title').val().trim();
        var desc  = $item.find('.about-value-desc').val().trim();
        var color = $item.find('.about-value-color').val() || '#10b981';
        var icon  = $item.find('.about-value-icon').val().trim() || 'sparkles';

        $item.attr('data-index', idx);
        $item.find('.dakhl-value-badge-num').text('اصل ' + toPersianDigitsAbout(idx + 1)).css({
          'background': color + '18',
          'color': color,
          'border-color': color + '60'
        });
        $item.find('.dakhl-value-card-title').text(title !== '' ? title : 'اصل ' + toPersianDigitsAbout(idx + 1));
        $item.find('span[id^="about-val-prev-"]').css('color', color);

        items.push({
          title: title,
          desc: desc,
          color: color,
          icon: icon
        });
      });

      $('#about_page_values_items').val(JSON.stringify(items)).trigger('input');
    }

    function addAboutValueCard() {
      var currentCount = $('#dakhl-about-values-repeater .dakhl-about-value-item-card').length;
      var numFa = toPersianDigitsAbout(currentCount + 1);
      var uniqueId = Date.now();
      var defaultColors = ['#10b981', '#3b82f6', '#8b5cf6', '#f59e0b', '#ec4899', '#06b6d4'];
      var pickColor = defaultColors[currentCount % defaultColors.length];

      var html = '<div class="dakhl-about-value-item-card" data-index="' + currentCount + '" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; position: relative; transition: all 0.2s ease; display: none;">' +
        '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; padding-bottom: 6px; border-bottom: 1px solid #edf2f7;">' +
          '<div style="display: flex; align-items: center; gap: 8px;">' +
            '<span class="dakhl-value-badge-num" style="background: ' + pickColor + '18; color: ' + pickColor + '; border: 1px solid ' + pickColor + '60; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 6px;">اصل ' + numFa + '</span>' +
            '<strong class="dakhl-value-card-title" style="font-size: 12.5px; color: #0f172a;">اصل جدید</strong>' +
          '</div>' +
          '<div style="display: flex; align-items: center; gap: 8px;">' +
            '<label style="display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700; color: #475569; margin: 0; cursor: pointer;" title="رنگ این اصل">' +
              '<span>رنگ:</span>' +
              '<input type="color" class="about-value-color" value="' + pickColor + '" style="width: 24px; height: 24px; padding: 0; border: none; border-radius: 6px; cursor: pointer;">' +
            '</label>' +
            '<button type="button" class="dakhl-remove-about-value-item" style="background: transparent; border: none; color: #ef4444; cursor: pointer; padding: 4px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700;" title="حذف این اصل">' +
              '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
              '<span>حذف</span>' +
            '</button>' +
          '</div>' +
        '</div>' +
        '<div style="margin-bottom: 8px;">' +
          '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">عنوان اصل:</label>' +
          '<input type="text" class="dakhl-input about-value-title" style="margin-bottom: 0; background: #ffffff;" value="" placeholder="مثلاً: مشتری‌مداری">' +
        '</div>' +
        '<div style="margin-bottom: 8px;">' +
          '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">توضیحات اصل:</label>' +
          '<textarea class="dakhl-textarea about-value-desc" rows="2" style="background: #ffffff; margin-bottom: 0;" placeholder="شرح پایبندی به این ارزش..."></textarea>' +
        '</div>' +
        '<div>' +
          '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">آیکون اصل:</label>' +
          '<div style="display: flex; gap: 6px; align-items: center;">' +
            '<input type="text" class="dakhl-input about-value-icon dakhl-icon-input" data-preview="#about-val-prev-' + uniqueId + '" value="sparkles" placeholder="نام آیکون..." style="direction: ltr; font-family: monospace; font-size: 12px; padding: 7px 10px; font-weight: 700; flex: 1; margin-bottom: 0;">' +
            '<span id="about-val-prev-' + uniqueId + '" style="width: 34px; height: 34px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; color: ' + pickColor + ';">' +
              '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.4 7.2h7.6l-6 4.8 2.4 7.2-6.4-4.8-6.4 4.8 2.4-7.2-6-4.8h7.6z"/></svg>' +
            '</span>' +
            '<a href="/wp-admin/admin.php?page=dakhl-icons" target="_blank" class="dakhl-btn-secondary" style="white-space: nowrap; font-size: 11px; padding: 6px 10px; text-decoration: none;">کتابخانه</a>' +
          '</div>' +
        '</div>' +
      '</div>';

      var $newEl = $(html);
      $('#dakhl-about-values-repeater').append($newEl);
      $newEl.fadeIn(250);
      $newEl.find('.about-value-title').focus();
      syncAboutValuesJSON();
    }

    $(document).on('click', '#dakhl-add-about-value-item', function(e) {
      e.preventDefault();
      addAboutValueCard();
    });

    $(document).on('click', '.dakhl-remove-about-value-item', function(e) {
      e.preventDefault();
      var $card = $(this).closest('.dakhl-about-value-item-card');
      $card.fadeOut(200, function() {
        $(this).remove();
        syncAboutValuesJSON();
      });
    });

    $(document).on('input change', '#dakhl-about-values-repeater input, #dakhl-about-values-repeater textarea', function() {
      syncAboutValuesJSON();
    });

    // 3. TIMELINE REPEATER
    function syncAboutTimelineJSON() {
      var items = [];
      $('#dakhl-about-timeline-repeater .dakhl-about-timeline-item-card').each(function(idx) {
        var $item = $(this);
        var year  = $item.find('.about-timeline-year').val().trim();
        var title = $item.find('.about-timeline-title').val().trim();
        var desc  = $item.find('.about-timeline-desc').val().trim();
        var icon  = $item.find('.about-timeline-icon').val().trim() || 'sparkles';

        $item.attr('data-index', idx);
        $item.find('.dakhl-timeline-card-title-preview').text(title !== '' ? title : 'رویداد شماره ' + toPersianDigitsAbout(idx + 1));

        items.push({
          year: year,
          title: title,
          desc: desc,
          icon: icon
        });
      });

      $('#about_page_timeline_items').val(JSON.stringify(items)).trigger('input');
    }

    function addAboutTimelineCard() {
      var currentCount = $('#dakhl-about-timeline-repeater .dakhl-about-timeline-item-card').length;
      var numFa = toPersianDigitsAbout(currentCount + 1);
      var uniqueId = Date.now();

      var html = '<div class="dakhl-about-timeline-item-card" data-index="' + currentCount + '" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; position: relative; transition: all 0.2s ease; display: none;">' +
        '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; padding-bottom: 6px; border-bottom: 1px solid #edf2f7;">' +
          '<div style="display: flex; align-items: center; gap: 8px;">' +
            '<span style="background: #dbeafe; color: #1e40af; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 6px;">رویداد ' + numFa + '</span>' +
            '<strong class="dakhl-timeline-card-title-preview" style="font-size: 12.5px; color: #0f172a;">رویداد جدید</strong>' +
          '</div>' +
          '<button type="button" class="dakhl-remove-about-timeline-item" style="background: transparent; border: none; color: #ef4444; cursor: pointer; padding: 4px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700;" title="حذف این رویداد">' +
            '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
            '<span>حذف</span>' +
          '</button>' +
        '</div>' +
        '<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 8px; margin-bottom: 8px;">' +
          '<div>' +
            '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">سال / زمان:</label>' +
            '<input type="text" class="dakhl-input about-timeline-year" style="margin-bottom: 0; background: #ffffff;" value="" placeholder="مثلاً: ۱۴۰۲">' +
          '</div>' +
          '<div>' +
            '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">عنوان رویداد:</label>' +
            '<input type="text" class="dakhl-input about-timeline-title" style="margin-bottom: 0; background: #ffffff;" value="" placeholder="مثلاً: توسعه زیرساخت هوشمند">' +
          '</div>' +
        '</div>' +
        '<div style="margin-bottom: 8px;">' +
          '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">توضیحات رویداد:</label>' +
          '<textarea class="dakhl-textarea about-timeline-desc" rows="2" style="background: #ffffff; margin-bottom: 0;" placeholder="شرح این نقطه عطف..."></textarea>' +
        '</div>' +
        '<div>' +
          '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">آیکون رویداد:</label>' +
          '<div style="display: flex; gap: 6px; align-items: center;">' +
            '<input type="text" class="dakhl-input about-timeline-icon dakhl-icon-input" data-preview="#about-tl-prev-' + uniqueId + '" value="sparkles" placeholder="نام آیکون..." style="direction: ltr; font-family: monospace; font-size: 12px; padding: 7px 10px; font-weight: 700; flex: 1; margin-bottom: 0;">' +
            '<span id="about-tl-prev-' + uniqueId + '" style="width: 34px; height: 34px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; color: #2563eb;">' +
              '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.4 7.2h7.6l-6 4.8 2.4 7.2-6.4-4.8-6.4 4.8 2.4-7.2-6-4.8h7.6z"/></svg>' +
            '</span>' +
            '<a href="/wp-admin/admin.php?page=dakhl-icons" target="_blank" class="dakhl-btn-secondary" style="white-space: nowrap; font-size: 11px; padding: 6px 10px; text-decoration: none;">کتابخانه</a>' +
          '</div>' +
        '</div>' +
      '</div>';

      var $newEl = $(html);
      $('#dakhl-about-timeline-repeater').append($newEl);
      $newEl.fadeIn(250);
      $newEl.find('.about-timeline-year').focus();
      syncAboutTimelineJSON();
    }

    $(document).on('click', '#dakhl-add-about-timeline-item', function(e) {
      e.preventDefault();
      addAboutTimelineCard();
    });

    $(document).on('click', '.dakhl-remove-about-timeline-item', function(e) {
      e.preventDefault();
      var $card = $(this).closest('.dakhl-about-timeline-item-card');
      $card.fadeOut(200, function() {
        $(this).remove();
        syncAboutTimelineJSON();
      });
    });

    $(document).on('input change', '#dakhl-about-timeline-repeater input, #dakhl-about-timeline-repeater textarea', function() {
      syncAboutTimelineJSON();
    });

    // 4. TEAM REPEATER
    function syncAboutTeamJSON() {
      var items = [];
      $('#dakhl-about-team-repeater .dakhl-about-team-item-card').each(function(idx) {
        var $item = $(this);
        var name  = $item.find('.about-team-name').val().trim();
        var role  = $item.find('.about-team-role').val().trim();
        var image = $item.find('.about-team-image').val().trim();
        var bio   = $item.find('.about-team-bio').val().trim();
        var link  = $item.find('.about-team-link').val().trim();

        $item.attr('data-index', idx);
        $item.find('.dakhl-team-card-title-preview').text(name !== '' ? name : 'عضو شماره ' + toPersianDigitsAbout(idx + 1));

        items.push({
          name: name,
          role: role,
          image: image,
          bio: bio,
          link: link
        });
      });

      $('#about_page_team_items').val(JSON.stringify(items)).trigger('input');
    }

    function addAboutTeamCard() {
      var currentCount = $('#dakhl-about-team-repeater .dakhl-about-team-item-card').length;
      var numFa = toPersianDigitsAbout(currentCount + 1);

      var html = '<div class="dakhl-about-team-item-card" data-index="' + currentCount + '" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; position: relative; transition: all 0.2s ease; display: none;">' +
        '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; padding-bottom: 6px; border-bottom: 1px solid #edf2f7;">' +
          '<strong class="dakhl-team-card-title-preview" style="font-size: 12.5px; color: #0f172a;">عضو جدید (' + numFa + ')</strong>' +
          '<button type="button" class="dakhl-remove-about-team-item" style="background: transparent; border: none; color: #ef4444; cursor: pointer; padding: 4px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700;" title="حذف این عضو">' +
            '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
            '<span>حذف</span>' +
          '</button>' +
        '</div>' +
        '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 8px;">' +
          '<div>' +
            '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">نام و نام خانوادگی:</label>' +
            '<input type="text" class="dakhl-input about-team-name" style="margin-bottom: 0; background: #ffffff;" value="" placeholder="مثلاً: نام همکار">' +
          '</div>' +
          '<div>' +
            '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">سمت سازمانی:</label>' +
            '<input type="text" class="dakhl-input about-team-role" style="margin-bottom: 0; background: #ffffff;" value="" placeholder="مثلاً: کارشناس پشتیبانی">' +
          '</div>' +
        '</div>' +
        '<div style="margin-bottom: 8px;">' +
          '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">لینک تصویر پرسنلی (آواتار):</label>' +
          '<input type="text" class="dakhl-input about-team-image" style="margin-bottom: 0; background: #ffffff;" value="" dir="ltr" placeholder="https://example.com/avatar.jpg">' +
        '</div>' +
        '<div style="margin-bottom: 8px;">' +
          '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">بیوگرافی یا شرح وظایف:</label>' +
          '<textarea class="dakhl-textarea about-team-bio" rows="2" style="background: #ffffff; margin-bottom: 0;" placeholder="توضیح کوتاه سوابق و تخصص..."></textarea>' +
        '</div>' +
        '<div>' +
          '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">لینک ارتباطی (لینکدین / ایمیل):</label>' +
          '<input type="text" class="dakhl-input about-team-link" style="margin-bottom: 0; background: #ffffff;" value="" dir="ltr" placeholder="https://linkedin.com/in/username">' +
        '</div>' +
      '</div>';

      var $newEl = $(html);
      $('#dakhl-about-team-repeater').append($newEl);
      $newEl.fadeIn(250);
      $newEl.find('.about-team-name').focus();
      syncAboutTeamJSON();
    }

    $(document).on('click', '#dakhl-add-about-team-item', function(e) {
      e.preventDefault();
      addAboutTeamCard();
    });

    $(document).on('click', '.dakhl-remove-about-team-item', function(e) {
      e.preventDefault();
      var $card = $(this).closest('.dakhl-about-team-item-card');
      $card.fadeOut(200, function() {
        $(this).remove();
        syncAboutTeamJSON();
      });
    });

    $(document).on('input change', '#dakhl-about-team-repeater input, #dakhl-about-team-repeater textarea', function() {
      syncAboutTeamJSON();
    });

    // ----------------------------------------------------
    // ABOUT US PAGE: HERO IMAGE MEDIA UPLOADER
    // ----------------------------------------------------
    $(document).on('click', '#dakhl-upload-about-hero-img-btn', function(e) {
      e.preventDefault();
      var uploader = wp.media({
        title: 'انتخاب تصویر شاخص معرفی برند (Hero Image)',
        button: { text: 'استفاده از این تصویر' },
        multiple: false
      });
      uploader.on('select', function() {
        var attachment = uploader.state().get('selection').first().toJSON();
        $('#about_page_hero_image').val(attachment.url).trigger('change');
        $('#about-hero-img-preview-wrap').html('<img src="' + attachment.url + '" style="width: 100%; height: 100%; object-fit: cover;" alt="پیش‌نمایش تصویر">');
        $('#dakhl-remove-about-hero-img-btn').show();
      });
      uploader.open();
    });

    $(document).on('click', '#dakhl-remove-about-hero-img-btn', function(e) {
      e.preventDefault();
      $('#about_page_hero_image').val('').trigger('change');
      $('#about-hero-img-preview-wrap').html('<span style="color: #94a3b8; font-size: 11px; text-align: center; padding: 4px;">بدون تصویر</span>');
      $(this).hide();
    });

    $(document).on('input change', '#about_page_hero_image', function() {
      var val = $(this).val().trim();
      if (val !== '') {
        $('#about-hero-img-preview-wrap').html('<img src="' + val + '" style="width: 100%; height: 100%; object-fit: cover;" alt="پیش‌نمایش تصویر">');
        $('#dakhl-remove-about-hero-img-btn').show();
      } else {
        $('#about-hero-img-preview-wrap').html('<span style="color: #94a3b8; font-size: 11px; text-align: center; padding: 4px;">بدون تصویر</span>');
        $('#dakhl-remove-about-hero-img-btn').hide();
      }
    });

    // ----------------------------------------------------
    // ABOUT US PAGE: HIGHLIGHTS REPEATER (3 FEATURE BADGES)
    // ----------------------------------------------------
    function syncAboutHighlightsJSON() {
      var items = [];
      $('#dakhl-about-highlights-repeater .dakhl-about-hl-item-card').each(function(idx) {
        var $item = $(this);
        var title = $item.find('.about-hl-title').val().trim();
        var desc  = $item.find('.about-hl-desc').val().trim();
        var color = $item.find('.about-hl-color').val() || '#3b82f6';
        var icon  = $item.find('.about-hl-icon').val().trim() || 'check';

        $item.attr('data-index', idx);
        $item.find('.dakhl-hl-card-title-preview').text(title !== '' ? title : 'ویژگی ' + toPersianDigitsAbout(idx + 1));
        $item.find('span[id^="about-hl-prev-"]').css('color', color);

        items.push({
          title: title,
          desc: desc,
          color: color,
          icon: icon
        });
      });

      $('#about_page_highlights_items').val(JSON.stringify(items)).trigger('input');
    }

    function addAboutHighlightCard() {
      var currentCount = $('#dakhl-about-highlights-repeater .dakhl-about-hl-item-card').length;
      var numFa = toPersianDigitsAbout(currentCount + 1);
      var uniqueId = Date.now();
      var defaultColors = ['#3b82f6', '#10b981', '#8b5cf6', '#f59e0b', '#ec4899', '#06b6d4'];
      var pickColor = defaultColors[currentCount % defaultColors.length];

      var html = '<div class="dakhl-about-hl-item-card" data-index="' + currentCount + '" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px; position: relative; display: none;">' +
        '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; padding-bottom: 4px; border-bottom: 1px solid #edf2f7;">' +
          '<strong class="dakhl-hl-card-title-preview" style="font-size: 12px; color: #0f172a;">ویژگی جدید (' + numFa + ')</strong>' +
          '<div style="display: flex; align-items: center; gap: 6px;">' +
            '<label style="display: inline-flex; align-items: center; gap: 4px; font-size: 10px; font-weight: 700; color: #475569; margin: 0; cursor: pointer;">' +
              '<span>رنگ:</span>' +
              '<input type="color" class="about-hl-color" value="' + pickColor + '" style="width: 20px; height: 20px; padding: 0; border: none; border-radius: 4px; cursor: pointer;">' +
            '</label>' +
            '<button type="button" class="dakhl-remove-about-highlight-item" style="background: transparent; border: none; color: #ef4444; cursor: pointer; padding: 2px;" title="حذف این ویژگی">' +
              '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
            '</button>' +
          '</div>' +
        '</div>' +
        '<div style="margin-bottom: 6px;">' +
          '<label style="display: block; font-size: 10.5px; font-weight: 700; color: #475569; margin-bottom: 2px;">عنوان ویژگی:</label>' +
          '<input type="text" class="dakhl-input about-hl-title" style="margin-bottom: 0; font-size: 12px; padding: 6px 8px; background: #ffffff;" value="" placeholder="مثلاً: تضمین اصالت کالا">' +
        '</div>' +
        '<div style="margin-bottom: 6px;">' +
          '<label style="display: block; font-size: 10.5px; font-weight: 700; color: #475569; margin-bottom: 2px;">توضیح کوتاه:</label>' +
          '<input type="text" class="dakhl-input about-hl-desc" style="margin-bottom: 0; font-size: 12px; padding: 6px 8px; background: #ffffff;" value="" placeholder="مثلاً: ۱۰۰٪ اورجینال">' +
        '</div>' +
        '<div>' +
          '<label style="display: block; font-size: 10.5px; font-weight: 700; color: #475569; margin-bottom: 2px;">آیکون:</label>' +
          '<div style="display: flex; gap: 4px; align-items: center;">' +
            '<input type="text" class="dakhl-input about-hl-icon dakhl-icon-input" data-preview="#about-hl-prev-' + uniqueId + '" value="check" placeholder="check" style="direction: ltr; font-family: monospace; font-size: 11px; padding: 5px 8px; font-weight: 700; flex: 1; margin-bottom: 0;">' +
            '<span id="about-hl-prev-' + uniqueId + '" style="width: 28px; height: 28px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; color: ' + pickColor + ';">' +
              '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>' +
            '</span>' +
          '</div>' +
        '</div>' +
      '</div>';

      var $newEl = $(html);
      $('#dakhl-about-highlights-repeater').append($newEl);
      $newEl.fadeIn(250);
      $newEl.find('.about-hl-title').focus();
      syncAboutHighlightsJSON();
    }

    $(document).on('click', '#dakhl-add-about-highlight-item', function(e) {
      e.preventDefault();
      addAboutHighlightCard();
    });

    $(document).on('click', '.dakhl-remove-about-highlight-item', function(e) {
      e.preventDefault();
      var $card = $(this).closest('.dakhl-about-hl-item-card');
      $card.fadeOut(200, function() {
        $(this).remove();
        syncAboutHighlightsJSON();
      });
    });

    $(document).on('input change', '#dakhl-about-highlights-repeater input', function() {
      syncAboutHighlightsJSON();
    });

    // ----------------------------------------------------
    // ABOUT US PAGE: CERTIFICATES & TRUST SYMBOLS REPEATER
    // ----------------------------------------------------
    function updateAboutCertPreview($card) {
      var type  = $card.find('.cert-item-type').val();
      var title = ($card.find('.cert-item-title').val() || '').trim();
      var image = ($card.find('.cert-item-image').val() || '').trim();
      var html  = ($card.find('.cert-item-html').val() || '').trim();
      var $prev = $card.find('.cert-preview-box');

      if (type === 'image') {
        if (image !== '') {
          $prev.html('<img src="' + image + '" alt="' + (title || 'نماد') + '" style="max-height: 55px; max-width: 100%; object-fit: contain;">');
        } else {
          $prev.html('<span style="color: #94a3b8; font-size: 11px;">(تصویری انتخاب نشده است)</span>');
        }
      } else {
        if (html !== '') {
          try {
            $prev.html(html);
          } catch(e) {
            $prev.text(title || 'پیش‌نمایش نماد');
          }
        } else {
          $prev.html('<span style="color: #94a3b8; font-size: 11px;">(کد HTML نماد را وارد کنید)</span>');
        }
      }
    }

    function syncAboutCertsJSON() {
      var items = [];
      $('#dakhl-about-certs-repeater .dakhl-about-cert-row').each(function(idx) {
        var $item = $(this);
        var title = ($item.find('.cert-item-title').val() || '').trim();
        var type  = $item.find('.cert-item-type').val() || 'html';
        var html  = ($item.find('.cert-item-html').val() || '').trim();
        var image = ($item.find('.cert-item-image').val() || '').trim();
        var link  = ($item.find('.cert-item-link').val() || '').trim();

        $item.attr('data-index', idx);
        $item.find('.cert-card-title-preview').text(title !== '' ? title : 'نماد ' + toPersianDigitsAbout(idx + 1));

        items.push({
          title: title,
          type: type,
          html: html,
          image: image,
          link: link
        });
      });

      $('#about_page_certs_items').val(JSON.stringify(items)).trigger('input');
    }

    function addAboutCertCard() {
      var currentCount = $('#dakhl-about-certs-repeater .dakhl-about-cert-row').length;
      var numFa = toPersianDigitsAbout(currentCount + 1);

      var cardHtml = '<div class="dakhl-about-cert-row" data-index="' + currentCount + '" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; display: none;">' +
        '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; border-bottom: 1px solid #edf2f7; padding-bottom: 6px;">' +
          '<div style="display: flex; align-items: center; gap: 8px;">' +
            '<span style="font-size: 11px; font-weight: 800; background: #e0e7ff; color: #4338ca; padding: 2px 7px; border-radius: 6px;">نماد #' + numFa + '</span>' +
            '<strong class="cert-card-title-preview" style="font-size: 12.5px; color: #0f172a;">نماد جدید</strong>' +
          '</div>' +
          '<button type="button" class="dakhl-remove-about-cert-btn" style="background: transparent; border: none; color: #ef4444; cursor: pointer; padding: 2px;" title="حذف این نماد">' +
            '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
          '</button>' +
        '</div>' +
        '<div style="display: grid; grid-template-columns: repeat(12, 1fr); gap: 10px;">' +
          '<div style="grid-column: span 6;">' +
            '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">عنوان یا نام نماد:</label>' +
            '<input type="text" class="dakhl-input cert-item-title" value="" placeholder="مثلاً: نماد اعتماد الکترونیکی (اینماد)" style="font-size: 12px; padding: 7px 10px; margin-bottom: 0;">' +
          '</div>' +
          '<div style="grid-column: span 6;">' +
            '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">روش درج نماد:</label>' +
            '<select class="dakhl-input cert-item-type" style="font-size: 12px; padding: 6px 10px; margin-bottom: 0;">' +
              '<option value="html" selected>کد HTML / اسکریپت اینماد و ساماندهی</option>' +
              '<option value="image">تصویر و لینک دلخواه</option>' +
            '</select>' +
          '</div>' +
          '<div class="cert-mode-html" style="grid-column: span 12;">' +
            '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">کد HTML / اسکریپت اختصاصی نماد (اینماد، ساماندهی و...):</label>' +
            '<textarea class="dakhl-input cert-item-html" rows="3" placeholder="کد دریافتی از اینماد یا ساماندهی را اینجا قرار دهید..." style="direction: ltr; font-family: monospace; font-size: 11.5px; line-height: 1.5; padding: 8px 10px; resize: vertical; margin-bottom: 0; background: #ffffff;"></textarea>' +
          '</div>' +
          '<div class="cert-mode-image" style="grid-column: span 12; display: none;">' +
            '<div style="display: grid; grid-template-columns: repeat(12, 1fr); gap: 10px;">' +
              '<div style="grid-column: span 7;">' +
                '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">تصویر نماد یا گواهینامه:</label>' +
                '<div class="cert-image-source-wrap" style="display: flex; gap: 6px;">' +
                  '<input type="text" class="dakhl-input cert-item-image" value="" placeholder="آدرس تصویر لوگوی نماد" style="direction: ltr; font-size: 12px; padding: 7px 10px; flex: 1; margin-bottom: 0;">' +
                  '<button type="button" class="dakhl-btn-secondary dakhl-upload-cert-img-btn" style="white-space: nowrap; font-size: 11px; padding: 6px 10px;">انتخاب تصویر</button>' +
                '</div>' +
              '</div>' +
              '<div style="grid-column: span 5;">' +
                '<label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">لینک مقصد کلیک (اختیاری):</label>' +
                '<input type="text" class="dakhl-input cert-item-link" value="" placeholder="https://..." style="direction: ltr; font-size: 12px; padding: 7px 10px; margin-bottom: 0;">' +
              '</div>' +
            '</div>' +
          '</div>' +
          '<div style="grid-column: span 12;">' +
            '<label style="display: block; font-size: 10.5px; font-weight: 700; color: #64748b; margin-bottom: 4px;">پیش‌نمایش نماد در پنل:</label>' +
            '<div class="cert-preview-box" style="min-height: 60px; background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 8px; display: flex; align-items: center; justify-content: center; padding: 6px;">' +
              '<span style="color: #94a3b8; font-size: 11px;">(نماد پس از وارد کردن کد یا تصویر نمایش داده می‌شود)</span>' +
            '</div>' +
          '</div>' +
        '</div>' +
      '</div>';

      var $newEl = $(cardHtml);
      $('#dakhl-about-certs-repeater').append($newEl);
      $newEl.fadeIn(250);
      $newEl.find('.cert-item-title').focus();
      syncAboutCertsJSON();
    }

    $(document).on('click', '#dakhl-add-about-cert-item', function(e) {
      e.preventDefault();
      addAboutCertCard();
    });

    $(document).on('click', '.dakhl-remove-about-cert-btn', function(e) {
      e.preventDefault();
      var $row = $(this).closest('.dakhl-about-cert-row');
      $row.fadeOut(200, function() {
        $(this).remove();
        syncAboutCertsJSON();
      });
    });

    $(document).on('change', '.cert-item-type', function() {
      var $card = $(this).closest('.dakhl-about-cert-row');
      var type = $(this).val();
      if (type === 'image') {
        $card.find('.cert-mode-html').hide();
        $card.find('.cert-mode-image').show();
      } else {
        $card.find('.cert-mode-image').hide();
        $card.find('.cert-mode-html').show();
      }
      updateAboutCertPreview($card);
      syncAboutCertsJSON();
    });

    $(document).on('input change', '#dakhl-about-certs-repeater input, #dakhl-about-certs-repeater textarea', function() {
      var $card = $(this).closest('.dakhl-about-cert-row');
      updateAboutCertPreview($card);
      syncAboutCertsJSON();
    });

    $(document).on('click', '.dakhl-upload-cert-img-btn', function(e) {
      e.preventDefault();
      var $btn = $(this);
      var $card = $btn.closest('.dakhl-about-cert-row');
      var $input = $card.find('.cert-item-image');

      var uploader = wp.media({
        title: 'انتخاب تصویر نماد یا گواهینامه',
        button: { text: 'استفاده از این تصویر' },
        multiple: false
      });
      uploader.on('select', function() {
        var attachment = uploader.state().get('selection').first().toJSON();
        $input.val(attachment.url).trigger('change');
      });
      uploader.open();
    });

    /* ==========================================================================
       MINIMAL RECENT SETTINGS BAR (CUTE & WATERFALL OPACITY ANIMATION)
       ========================================================================== */
    var RECENT_STORAGE_KEY = 'dakhl_recent_settings';

    function getRecentSettings() {
      try {
        var raw = localStorage.getItem(RECENT_STORAGE_KEY);
        if (!raw) return [];
        var parsed = JSON.parse(raw);
        return Array.isArray(parsed) ? parsed : [];
      } catch (e) {
        return [];
      }
    }

    function saveRecentSettings(list) {
      try {
        localStorage.setItem(RECENT_STORAGE_KEY, JSON.stringify(list));
      } catch (e) {}
    }

    function escapeRecentHtml(str) {
      return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function escapeRecentAttr(str) {
      return String(str || '')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function renderRecentSettings() {
      var $wrap = $('#dakhl-recent-bar-wrap');
      var $container = $('#dakhl-recent-chips-list');
      if (!$wrap.length || !$container.length) return;

      var list = getRecentSettings();
      if (!list.length) {
        $wrap.hide();
        $container.empty();
        return;
      }

      $container.empty();
      list.forEach(function (item, idx) {
        var delay = (idx * 0.05).toFixed(2);
        
        var boxBg = item.boxBg;
        var boxBorder = item.boxBorder;
        if (!boxBg || !boxBorder) {
          var hexMatch = (item.bg || '').match(/#([a-fA-F0-9]{6})/);
          if (hexMatch) {
            var hex = hexMatch[1];
            var r = parseInt(hex.substring(0, 2), 16);
            var g = parseInt(hex.substring(2, 4), 16);
            var b = parseInt(hex.substring(4, 6), 16);
            boxBg = boxBg || 'linear-gradient(150deg, #ffffff 35%, rgba(' + r + ', ' + g + ', ' + b + ', 0.1) 100%)';
            boxBorder = boxBorder || 'rgba(' + r + ', ' + g + ', ' + b + ', 0.28)';
          } else {
            boxBg = boxBg || 'linear-gradient(150deg, #ffffff 35%, #f8fafc 100%)';
            boxBorder = boxBorder || 'rgba(226, 232, 240, 0.9)';
          }
        }

        var chipHtml = '<div class="dakhl-recent-chip" data-id="' + escapeRecentAttr(item.id) + '" data-type="' + escapeRecentAttr(item.type) + '" data-target="' + escapeRecentAttr(item.target) + '" style="background: ' + escapeRecentAttr(boxBg) + '; border-color: ' + escapeRecentAttr(boxBorder) + '; animation-delay: ' + delay + 's;" title="باز کردن ' + escapeRecentAttr(item.title) + '">' +
          '<span class="dakhl-recent-chip-icon" style="background: ' + escapeRecentAttr(item.bg) + ';">' +
            item.icon +
          '</span>' +
          '<span class="dakhl-recent-chip-title">' + escapeRecentHtml(item.title) + '</span>' +
        '</div>';
        $container.append(chipHtml);
      });

      $wrap.css('display', 'block');
    }

    function addRecentSetting(item) {
      if (!item || !item.id || !item.title) return;
      var list = getRecentSettings();
      list = list.filter(function (x) {
        return x.id !== item.id;
      });
      list.unshift(item);
      if (list.length > 6) {
        list = list.slice(0, 6);
      }
      saveRecentSettings(list);
      renderRecentSettings();
    }

    function recordRecentSetting($el) {
      if (!$el || !$el.length) return;
      if ($el.hasClass('dakhl-recent-chip') || $el.closest('#dakhl-recent-bar-wrap').length) return;

      var modalTarget = $el.data('modal-target');
      var onclickAttr = $el.attr('onclick') || '';
      var hrefAttr = $el.attr('href') || '';
      var type = 'modal';
      var target = modalTarget;

      if (!modalTarget) {
        if (onclickAttr && onclickAttr.indexOf('location.href') !== -1) {
          var match = onclickAttr.match(/['"]([^'"]+)['"]/);
          if (match) {
            type = 'url';
            target = match[1];
          }
        } else if (hrefAttr && hrefAttr !== '#' && !hrefAttr.startsWith('javascript:')) {
          type = 'url';
          target = hrefAttr;
        }
      }

      if (!target) return;

      // Extract title
      var title = '';
      var $h3 = $el.find('h3');
      if ($h3.length) {
        title = $h3.first().text().trim();
      } else if ($el.find('.dakhl-vision-content h3').length) {
        title = $el.find('.dakhl-vision-content h3').first().text().trim();
      } else if (modalTarget) {
        var $modal = $('#' + modalTarget);
        if ($modal.length) {
          title = $modal.find('.dakhl-modal-title h2').first().text().trim();
        }
      }
      if (!title) {
        title = $el.text().trim();
      }
      if (!title) return;
      if (title.length > 35) {
        title = title.substring(0, 32) + '...';
      }

      // Extract icon
      var iconHtml = '';
      var $iconWrap = $el.find('.dakhl-vision-icon-wrap, .dakhl-card-icon-badge');
      if ($iconWrap.length && $iconWrap.find('svg').length) {
        iconHtml = $iconWrap.find('svg')[0].outerHTML;
      } else if ($el.find('svg').length) {
        iconHtml = $el.find('svg')[0].outerHTML;
      } else if (modalTarget) {
        var $targetModal = $('#' + modalTarget);
        if ($targetModal.length && $targetModal.find('.dakhl-modal-title svg').length) {
          iconHtml = $targetModal.find('.dakhl-modal-title svg')[0].outerHTML;
        }
      }
      if (!iconHtml) {
        iconHtml = '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg>';
      }

      // Extract background style
      var bgStyle = '';
      if ($iconWrap.length && $iconWrap.attr('style')) {
        var s = $iconWrap.attr('style');
        var bgMatch = s.match(/background\s*:\s*([^;]+)/i);
        if (bgMatch) {
          bgStyle = bgMatch[1].trim();
        }
      }
      if (!bgStyle) {
        var gradients = [
          'linear-gradient(135deg, #f43f5e, #fb7185)',
          'linear-gradient(135deg, #8b5cf6, #a855f7)',
          'linear-gradient(135deg, #10b981, #34d399)',
          'linear-gradient(135deg, #3b82f6, #60a5fa)',
          'linear-gradient(135deg, #f97316, #fb923c)',
          'linear-gradient(135deg, #e11d48, #f43f5e)',
          'linear-gradient(135deg, #0ea5e9, #38bdf8)'
        ];
        var hash = 0;
        for (var i = 0; i < title.length; i++) {
          hash = (hash << 5) - hash + title.charCodeAt(i);
        }
        bgStyle = gradients[Math.abs(hash) % gradients.length];
      }

      // Extract card's own gradient & border
      var $card = $el.hasClass('dakhl-vision-card') ? $el : ($el.closest('.dakhl-vision-card').length ? $el.closest('.dakhl-vision-card') : $el);
      var cardStyle = $card.attr('style') || $el.attr('style') || '';
      var boxBg = '';
      var boxBorder = '';

      var cardBgMatch = cardStyle.match(/background\s*:\s*([^;]+)/i);
      if (cardBgMatch && cardBgMatch[1].indexOf('linear-gradient') !== -1) {
        boxBg = cardBgMatch[1].trim();
      }

      var cardBorderMatch = cardStyle.match(/border(?:-color)?\s*:\s*(?:1px solid\s+)?([^;]+)/i);
      if (cardBorderMatch) {
        var bVal = cardBorderMatch[1].trim();
        var colMatch = bVal.match(/#([a-fA-F0-9]{3,6})|rgba?\([^)]+\)/);
        if (colMatch) {
          boxBorder = colMatch[0];
        } else {
          boxBorder = bVal;
        }
      }

      // Fallback matching gradient from icon color
      if (!boxBg || !boxBorder) {
        var hMatch = (bgStyle || '').match(/#([a-fA-F0-9]{6})/);
        if (hMatch) {
          var hHex = hMatch[1];
          var hr = parseInt(hHex.substring(0, 2), 16);
          var hg = parseInt(hHex.substring(2, 4), 16);
          var hb = parseInt(hHex.substring(4, 6), 16);
          if (!boxBg) {
            boxBg = 'linear-gradient(150deg, #ffffff 35%, rgba(' + hr + ', ' + hg + ', ' + hb + ', 0.1) 100%)';
          }
          if (!boxBorder) {
            boxBorder = 'rgba(' + hr + ', ' + hg + ', ' + hb + ', 0.28)';
          }
        }
      }

      addRecentSetting({
        id: target,
        type: type,
        target: target,
        title: title,
        icon: iconHtml,
        bg: bgStyle,
        boxBg: boxBg,
        boxBorder: boxBorder
      });
    }

    // Capture clicks on all setting cards and modal triggers
    $(document).on('click', '.dakhl-vision-card, .dakhl-vision-card-trigger, [data-modal-target]', function (e) {
      if ($(this).closest('#dakhl-recent-bar-wrap').length) return;
      if ($(e.target).closest('.dakhl-modal-close, .dakhl-modal-back-btn, #dakhl-recent-clear-btn').length) return;
      recordRecentSetting($(this));
    });

    // Handle click on recent chips
    $(document).on('click', '.dakhl-recent-chip', function (e) {
      e.preventDefault();
      var id = $(this).data('id');
      var type = $(this).data('type');
      var target = $(this).data('target');

      // Move clicked item to the top
      var list = getRecentSettings();
      var selected = null;
      list = list.filter(function (x) {
        if (x.id === id) {
          selected = x;
          return false;
        }
        return true;
      });
      if (selected) {
        list.unshift(selected);
        saveRecentSettings(list);
        renderRecentSettings();
      }

      if (type === 'modal') {
        var $targetModal = $('#' + target);
        if ($targetModal.length) {
          $('.dakhl-modal-overlay.open').removeClass('open');
          if (typeof storeOriginalValues === 'function') {
            storeOriginalValues($targetModal);
          }
          $targetModal.addClass('open');
          $('body').css('overflow', 'hidden');
        }
      } else if (type === 'url') {
        window.location.href = target;
      }
    });

    // Clear history
    $(document).on('click', '#dakhl-recent-clear-btn', function (e) {
      e.preventDefault();
      e.stopPropagation();
      try {
        localStorage.removeItem(RECENT_STORAGE_KEY);
      } catch (e) {}
      $('#dakhl-recent-bar-wrap').fadeOut(220, function () {
        $('#dakhl-recent-chips-list').empty();
      });
    });

    // Track direct sub-page visits
    if (window.location.search.indexOf('page=dakhl-theme-builder') !== -1) {
      addRecentSetting({
        id: 'admin.php?page=dakhl-theme-builder',
        type: 'url',
        target: 'admin.php?page=dakhl-theme-builder',
        title: 'قالب‌ساز اختصاصی',
        icon: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>',
        bg: 'linear-gradient(135deg, #8b5cf6, #a855f7)',
        boxBg: 'linear-gradient(160deg, #ffffff 20%, #f5f3ff 100%)',
        boxBorder: '#ddd6fe'
      });
    } else if (window.location.search.indexOf('page=dakhl-icons') !== -1) {
      addRecentSetting({
        id: 'admin.php?page=dakhl-icons',
        type: 'url',
        target: 'admin.php?page=dakhl-icons',
        title: 'کتابخانه آیکون‌ها',
        icon: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polygon points="6 3 18 3 22 9 12 22 2 9 6 3"></polygon></svg>',
        bg: 'linear-gradient(135deg, #c026d3, #e879f9)',
        boxBg: 'linear-gradient(150deg, #ffffff 35%, #fdf4ff 100%)',
        boxBorder: '#f5d0fe'
      });
    }

    // =========================================================================
    // CUSTOM FONT & TYPOGRAPHY MANAGER
    // =========================================================================

    function updateLiveFontPreview() {
      var fontType = $('input[name="site_font_type"]:checked').val() || 'vazirmatn';
      var $previewWrap = $('#dakhl-font-live-preview-content');
      var $badge = $('#dakhl-font-preview-active-name');
      if (!$previewWrap.length) return;

      // Update capsule pill tabs styling
      $('.dakhl-font-pill-tab').each(function() {
        var isChecked = $(this).find('input[type="radio"]').is(':checked');
        if (isChecked) {
          $(this).addClass('active').css({
            'background': '#0f172a',
            'color': '#ffffff',
            'box-shadow': '0 4px 12px rgba(15,23,42,0.18)'
          });
        } else {
          $(this).removeClass('active').css({
            'background': 'transparent',
            'color': '#64748b',
            'box-shadow': 'none'
          });
        }
      });

      var styleTag = document.getElementById('dakhl-preview-font-face-style');
      if (!styleTag) {
        styleTag = document.createElement('style');
        styleTag.id = 'dakhl-preview-font-face-style';
        document.head.appendChild(styleTag);
      }

      if (fontType === 'vazirmatn') {
        styleTag.textContent = "#dakhl-font-live-preview-content, #dakhl-font-live-preview-content *, .dakhl-font-preview-text { font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, Tahoma, sans-serif !important; }";
        $badge.text('وزیرمتن (پیش‌فرض)');
        $('#dakhl-custom-font-fields-wrap').slideUp(200);
        $('#site_font_has_toman_badge').val('0');
        $('#dakhl-toman-detect-status').text('فاقد نماد در فونت - بج گرافیکی قالب').css('color', '#64748b');
        updateTomanPreview();
        return;
      }

      $('#dakhl-custom-font-fields-wrap').slideDown(200);

      var woff2 = $('#site_custom_font_woff2').val() || '';
      var woff = $('#site_custom_font_woff').val() || '';
      var ttf = $('#site_custom_font_ttf').val() || '';
      var fontName = $('#site_custom_font_name').val() || 'فونت سفارشی';
      var fontUrl = woff2 || woff || ttf;

      if (!fontUrl) {
        styleTag.textContent = "#dakhl-font-live-preview-content, #dakhl-font-live-preview-content *, .dakhl-font-preview-text { font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, Tahoma, sans-serif !important; }";
        $badge.text('وزیرمتن (فایلی بارگذاری نشده)');
        $('#site_font_has_toman_badge').val('0');
        $('#dakhl-toman-detect-status').text('فاقد نماد در فونت - بج گرافیکی قالب').css('color', '#64748b');
        updateTomanPreview();
        return;
      }

      $badge.text(fontName);

      var previewFamily = 'RokhsarLivePreviewFont';
      var srcParts = [];
      if (woff2) {
        srcParts.push("url('" + woff2 + "') format('woff2 supports variations'), url('" + woff2 + "') format('woff2-variations'), url('" + woff2 + "') format('woff2')");
      }
      if (woff) {
        srcParts.push("url('" + woff + "') format('woff')");
      }
      if (ttf) {
        srcParts.push("url('" + ttf + "') format('truetype')");
      }

      var srcCss = srcParts.join(', ');
      var cssRules = 
        "@font-face { font-family: '" + previewFamily + "'; src: " + srcCss + "; font-weight: 100 900; font-style: normal; font-display: swap; }\n" +
        "@font-face { font-family: '" + previewFamily + "'; src: " + srcCss + "; font-weight: normal; font-style: normal; font-display: swap; }\n" +
        "@font-face { font-family: '" + previewFamily + "'; src: " + srcCss + "; font-weight: bold; font-style: normal; font-display: swap; }\n" +
        "#dakhl-font-live-preview-content, #dakhl-font-live-preview-content *, .dakhl-font-preview-text { font-family: '" + previewFamily + "', 'Vazirmatn', Tahoma, sans-serif !important; }";
      
      styleTag.textContent = cssRules;

      function onFontLoaded() {
        detectFontTomanBadge(previewFamily, function(hasBadge) {
          if (hasBadge) {
            $('#site_font_has_toman_badge').val('1');
            $('#dakhl-toman-detect-status').text('✓ نماد اختصاصی در فونت شناسایی شد').css('color', '#059669');
          } else {
            $('#site_font_has_toman_badge').val('0');
            $('#dakhl-toman-detect-status').text('فاقد نماد در فونت - بج گرافیکی قالب').css('color', '#64748b');
          }
          updateTomanPreview();
        });
      }

      if (typeof FontFace !== 'undefined') {
        try {
          var ff = new FontFace(previewFamily, 'url(' + fontUrl + ')');
          ff.load().then(function(loadedFace) {
            document.fonts.add(loadedFace);
            onFontLoaded();
          }).catch(function() {
            onFontLoaded();
          });
        } catch (e) {
          onFontLoaded();
        }
      } else {
        setTimeout(onFontLoaded, 120);
      }
    }

    // Smart Toman Badge Detection probe
    function detectFontTomanBadge(fontFamily, callback) {
      try {
        var probe = document.createElement('div');
        probe.setAttribute('aria-hidden', 'true');
        probe.style.cssText = 'position:absolute;left:-9999px;top:-9999px;visibility:hidden;white-space:nowrap;font-size:40px;line-height:normal;';

        var spanNorm = document.createElement('span');
        spanNorm.style.cssText = "font-family:'" + fontFamily + "', monospace !important; font-feature-settings: 'normal' !important; font-variant: normal !important; display:inline-block;";
        spanNorm.textContent = 'تومان';

        var spanSs01 = document.createElement('span');
        spanSs01.style.cssText = "font-family:'" + fontFamily + "', monospace !important; font-feature-settings: 'ss01' 1 !important; display:inline-block;";
        spanSs01.textContent = 'تومان';

        probe.appendChild(spanNorm);
        probe.appendChild(spanSs01);
        document.body.appendChild(probe);

        function measure() {
          try {
            var wNorm = spanNorm.getBoundingClientRect().width;
            var wSs01 = spanSs01.getBoundingClientRect().width;
            var diff = Math.abs(wNorm - wSs01);
            if (probe.parentNode) {
              probe.parentNode.removeChild(probe);
            }
            callback(diff > 1.0);
          } catch (err) {
            if (probe.parentNode) probe.parentNode.removeChild(probe);
            callback(false);
          }
        }

        if (document.fonts && document.fonts.ready) {
          document.fonts.ready.then(function () {
            setTimeout(measure, 60);
          });
        } else {
          setTimeout(measure, 120);
        }
      } catch (e) {
        callback(false);
      }
    }

    // Update Toman Symbol appearance in live preview
    function updateTomanPreview() {
      var fontType = $('input[name="site_font_type"]:checked').val() || 'vazirmatn';
      var mode = $('input[name="site_font_toman_mode"]:checked').val() || 'auto';
      var hasBadge = $('#site_font_has_toman_badge').val() === '1';
      var $tomanBadge = $('#dakhl-preview-toman-badge');
      if (!$tomanBadge.length) return;

      var useFontBadge = false;
      if (fontType === 'custom') {
        if (mode === 'font') {
          useFontBadge = true;
        } else if (mode === 'auto' && hasBadge) {
          useFontBadge = true;
        }
      }

      if (useFontBadge) {
        $tomanBadge.css({
          'font-feature-settings': "'ss01' 1",
          '-webkit-font-feature-settings': "'ss01' 1"
        });
      } else {
        $tomanBadge.css({
          'font-feature-settings': 'normal',
          '-webkit-font-feature-settings': 'normal'
        });
      }
    }

    // Font upload helper
    function setupFontUploader(btnId, inputId, removeBtnId, formatLabel) {
      $(btnId).on('click', function (e) {
        e.preventDefault();
        var uploader = wp.media({
          title: 'انتخاب یا بارگذاری فایل فونت ' + formatLabel,
          button: { text: 'استفاده از این فونت' },
          multiple: false
        });
        uploader.on('select', function () {
          var attachment = uploader.state().get('selection').first().toJSON();
          $(inputId).val(attachment.url).trigger('change');
          $(removeBtnId).show();
          updateLiveFontPreview();
        });
        uploader.open();
      });

      $(removeBtnId).on('click', function (e) {
        e.preventDefault();
        $(inputId).val('').trigger('change');
        $(this).hide();
        updateLiveFontPreview();
      });
    }

    setupFontUploader('#dakhl-upload-font-woff2', '#site_custom_font_woff2', '#dakhl-remove-font-woff2', 'WOFF2');
    setupFontUploader('#dakhl-upload-font-woff', '#site_custom_font_woff', '#dakhl-remove-font-woff', 'WOFF');
    setupFontUploader('#dakhl-upload-font-ttf', '#site_custom_font_ttf', '#dakhl-remove-font-ttf', 'TTF / OTF');

    // Font Type Switcher (Capsule Tabs)
    $(document).on('click', '.dakhl-font-pill-tab', function (e) {
      var $radio = $(this).find('input[type="radio"]');
      if (!$radio.is(':checked')) {
        $radio.prop('checked', true).trigger('change');
      }
      updateLiveFontPreview();
    });

    $(document).on('change', 'input[name="site_font_type"]', function () {
      updateLiveFontPreview();
    });

    // Toman Symbol Mode Switcher (Capsule Tabs)
    $(document).on('click', '.dakhl-toman-mode-pill', function (e) {
      var $radio = $(this).find('input[type="radio"]');
      if (!$radio.is(':checked')) {
        $radio.prop('checked', true).trigger('change');
      }
      $('.dakhl-toman-mode-pill').removeClass('active').css({
        'background': 'transparent',
        'color': '#64748b'
      });
      $(this).addClass('active').css({
        'background': '#0f172a',
        'color': '#ffffff'
      });
      updateTomanPreview();
    });

    $(document).on('change', 'input[name="site_font_toman_mode"]', function () {
      updateTomanPreview();
    });

    // Inputs change
    $(document).on('input change', '#site_custom_font_woff2, #site_custom_font_woff, #site_custom_font_ttf, #site_custom_font_name', function () {
      updateLiveFontPreview();
    });

    // Slider for font size preview
    $(document).on('input', '#dakhl-font-preview-size', function () {
      var size = $(this).val();
      $('#dakhl-font-preview-size-val').text(size + 'px');
      $('#dakhl-font-live-preview-content').css('font-size', size + 'px');
      $('#dakhl-preview-headline').css('font-size', (parseInt(size) + 6) + 'px');
      $('#dakhl-preview-paragraph').css('font-size', size + 'px');
    });

    // Weight toggles
    $(document).on('click', '.dakhl-preview-weight-btn', function () {
      var weight = $(this).data('weight');
      $('.dakhl-preview-weight-btn').removeClass('active').css({
        'background': 'transparent',
        'color': '#64748b'
      });
      $(this).addClass('active').css({
        'background': '#0f172a',
        'color': '#ffffff'
      });
      $('#dakhl-font-live-preview-content, #dakhl-font-live-preview-content *').css('font-weight', weight);
    });

    // When modal opens, initialize preview
    $(document).on('click', '[data-modal-target="modal-custom-font"]', function () {
      updateLiveFontPreview();
    });

    // Initial render on load
    renderRecentSettings();

  });
})(jQuery);




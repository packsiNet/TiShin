/**
 * Dakhl / Rokhsar Theme Demo Importer
 * Sequential Chunked AJAX Pipeline
 */
jQuery(document).ready(function ($) {
    'use strict';

    var currentDemoSlug = '';
    var demoMediaFrame = null;

    // Helper to update Media Library Picker UI
    function updateMediaUI(items, ids) {
        $('#dakhl-selected-media-ids').val(ids.join(','));
        try {
            localStorage.setItem('dakhl_demo_media_items', JSON.stringify(items));
            localStorage.setItem('dakhl_demo_media_ids', ids.join(','));
        } catch (err) {}

        if (items && items.length > 0) {
            $('#dakhl-media-preview-count').text(items.length);
            var html = '';
            $.each(items, function (idx, it) {
                html += '<div style="position: relative; flex: 0 0 60px; width: 60px; height: 60px; border-radius: 10px; overflow: hidden; border: 1.5px solid #e2e8f0; background: #ffffff;">' +
                        '<img src="' + it.url + '" style="width: 100%; height: 100%; object-fit: cover;" alt="تصویر ' + (idx + 1) + '" />' +
                        '</div>';
            });
            $('#dakhl-media-thumbnails-grid').html(html);
            $('#dakhl-media-preview-box').slideDown(200);
        } else {
            $('#dakhl-media-thumbnails-grid').empty();
            $('#dakhl-media-preview-box').slideUp(200);
        }
    }

    // Restore saved media from localStorage
    try {
        var savedItems = JSON.parse(localStorage.getItem('dakhl_demo_media_items') || '[]');
        var savedIds   = (localStorage.getItem('dakhl_demo_media_ids') || '').split(',').filter(Boolean);
        if (savedItems.length > 0 && savedIds.length > 0) {
            updateMediaUI(savedItems, savedIds);
        }
    } catch (err) {}

    // Open WP Media Library Picker
    $('#dakhl-open-media-picker').on('click', function (e) {
        e.preventDefault();
        if (demoMediaFrame) {
            demoMediaFrame.open();
            return;
        }

        demoMediaFrame = wp.media({
            title: 'انتخاب تصاویر محصولات دمو',
            button: { text: 'تایید و استفاده از تصاویر انتخابی' },
            multiple: true,
            library: { type: 'image' }
        });

        demoMediaFrame.on('select', function () {
            var selection = demoMediaFrame.state().get('selection');
            var selectedItems = [];
            var ids = [];
            selection.each(function (att) {
                var data = att.toJSON();
                var thumbUrl = (data.sizes && data.sizes.thumbnail) ? data.sizes.thumbnail.url : data.url;
                selectedItems.push({ id: data.id, url: thumbUrl });
                ids.push(data.id);
            });
            updateMediaUI(selectedItems, ids);
        });

        demoMediaFrame.open();
    });

    // Clear Selected Media
    $('#dakhl-clear-selected-media').on('click', function (e) {
        e.preventDefault();
        updateMediaUI([], []);
    });

    // Sync Images Button Click
    $('#dakhl-sync-media-btn').on('click', function (e) {
        e.preventDefault();
        var $btn = $(this);
        var originalText = $btn.text();
        var selectedIds = $('#dakhl-selected-media-ids').val();

        $btn.text('در حال اتصال و بروزرسانی تصاویر...').prop('disabled', true).css('opacity', '0.7');

        $.ajax({
            type: 'POST',
            url: dakhl_demo_params.ajax_url,
            data: {
                action: 'dakhl_demo_sync_images',
                nonce: dakhl_demo_params.nonce,
                selected_media_ids: selectedIds
            },
            success: function (res) {
                $btn.text(originalText).prop('disabled', false).css('opacity', '1');
                if (res.success) {
                    alert(res.data.message || 'تصاویر با موفقیت به محصولات دمو متصل گردیدند.');
                } else {
                    alert(res.data.message || 'خطا در اتصال تصاویر.');
                }
            },
            error: function () {
                $btn.text(originalText).prop('disabled', false).css('opacity', '1');
                alert('خطا در برقراری ارتباط جهت اتصال تصاویر.');
            }
        });
    });

    // 1. One-Click Cloud Demo Install Button Click
    var pendingDemoSlug = '';
    var pendingDemoTitle = '';
    var activeSelectedParts = [
        'colors', 'options', 'homepage', 'categories', 'brands', 'products', 'articles', 'reviews', 'menu', 'widgets'
    ];

    function updateConfigCardVisuals() {
        $('.dakhl-config-card').each(function () {
            var $card = $(this);
            var isChecked = $card.find('.dakhl-config-checkbox').is(':checked');
            if (isChecked) {
                $card.addClass('selected');
            } else {
                $card.removeClass('selected');
            }
        });
    }

    // Initialize visual checkbox card states
    updateConfigCardVisuals();

    // 1. One-Click Cloud Demo Install Button Click -> Open Config & Selection Modal
    $(document).on('click', '.dakhl-btn-install-demo', function (e) {
        e.preventDefault();
        pendingDemoSlug  = $(this).data('demo-slug');
        pendingDemoTitle = $(this).data('demo-title') || pendingDemoSlug;
        var category     = $(this).data('demo-category') || 'فروشگاهی';

        // Set modal content
        $('#dakhl-config-demo-title').text('پیکربندی استقرار دمو: ' + pendingDemoTitle);
        $('#dakhl-config-demo-category').text(category);
        $('#dakhl-config-error').hide();

        // Default all checkboxes to checked
        $('.dakhl-config-checkbox').prop('checked', true);
        updateConfigCardVisuals();

        // Open custom selection modal
        $('#dakhl-demo-config-modal').css('display', 'flex').hide().fadeIn(250);
    });

    // Toggle card selection state on checkbox change
    $(document).on('change', '.dakhl-config-checkbox', function () {
        updateConfigCardVisuals();
        $('#dakhl-config-error').hide();
    });

    // Select All components
    $('#dakhl-btn-select-all').on('click', function (e) {
        e.preventDefault();
        $('.dakhl-config-checkbox').prop('checked', true);
        updateConfigCardVisuals();
        $('#dakhl-config-error').hide();
    });

    // Deselect All components
    $('#dakhl-btn-deselect-all').on('click', function (e) {
        e.preventDefault();
        $('.dakhl-config-checkbox').prop('checked', false);
        updateConfigCardVisuals();
    });

    // Cancel / Close config modal
    $('#dakhl-btn-cancel-config').on('click', function (e) {
        e.preventDefault();
        $('#dakhl-demo-config-modal').fadeOut(200);
    });

    // Close on overlay backdrop click
    $('#dakhl-demo-config-modal').on('click', function (e) {
        if ($(e.target).is('#dakhl-demo-config-modal')) {
            $('#dakhl-demo-config-modal').fadeOut(200);
        }
    });

    // Confirm selection and launch import pipeline
    $('#dakhl-btn-confirm-import').on('click', function (e) {
        e.preventDefault();

        var chosen = [];
        $('.dakhl-config-checkbox:checked').each(function () {
            chosen.push($(this).val());
        });

        if (chosen.length === 0) {
            $('#dakhl-config-error').fadeIn(200);
            return;
        }

        activeSelectedParts = chosen;

        $('#dakhl-demo-config-modal').fadeOut(200, function () {
            currentDemoSlug = pendingDemoSlug;
            startImportPipeline(pendingDemoTitle, activeSelectedParts);
        });
    });

    // 2. Refresh Cloud Demos Catalog
    $('#dakhl-btn-refresh-catalog').on('click', function (e) {
        e.preventDefault();
        var $btn = $(this);
        var originalText = $btn.text();

        $btn.text('در حال همگام‌سازی...').css('opacity', '0.6').prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: dakhl_demo_params.ajax_url,
            data: {
                action: 'dakhl_demo_refresh_catalog',
                nonce: dakhl_demo_params.nonce
            },
            success: function (res) {
                if (res.success) {
                    $btn.text('بروزرسانی شد');
                    setTimeout(function () {
                        window.location.reload();
                    }, 500);
                } else {
                    alert(res.data.message || 'خطا در دریافت فهرست تازه دموها');
                    $btn.text(originalText).css('opacity', '1').prop('disabled', false);
                }
            },
            error: function () {
                alert('خطا در برقراری ارتباط با سرور ابری');
                $btn.text(originalText).css('opacity', '1').prop('disabled', false);
            }
        });
    });

    // Close Modal
    $('#dakhl-btn-close-modal').on('click', function () {
        $('#dakhl-importer-modal').fadeOut(200);
    });

    // 3. Category Tab & Search Filter Logic
    var activeCategory = 'all';
    var searchQuery = '';

    function filterDemoCards() {
        var visibleCount = 0;
        $('.dakhl-demo-card').each(function () {
            var $card = $(this);
            var cardCategory = $card.data('category') || '';
            var cardTitle = ($card.data('title') || '').toString().toLowerCase();

            var matchesCategory = (activeCategory === 'all' || cardCategory === activeCategory);
            var matchesSearch = (!searchQuery || cardTitle.indexOf(searchQuery) !== -1);

            if (matchesCategory && matchesSearch) {
                $card.show();
                visibleCount++;
            } else {
                $card.hide();
            }
        });

        if (visibleCount === 0) {
            $('#dakhl-no-demos-found').show();
        } else {
            $('#dakhl-no-demos-found').hide();
        }
    }

    $(document).on('click', '.dakhl-tab-btn', function (e) {
        e.preventDefault();
        $('.dakhl-tab-btn').removeClass('active');
        $(this).addClass('active');
        activeCategory = $(this).data('category') || 'all';
        filterDemoCards();
    });

    $('#dakhl-demo-search-input').on('input', function () {
        searchQuery = $(this).val().trim().toLowerCase();
        filterDemoCards();
    });

    /**
     * Start the 5-step import sequence
     */
    function startImportPipeline(demoTitle, parts) {
        activeSelectedParts = (parts && parts.length > 0) ? parts : [
            'colors', 'options', 'homepage', 'categories', 'brands', 'products', 'articles', 'reviews', 'menu', 'widgets'
        ];

        // Reset UI
        $('#dakhl-modal-demo-tag').text('استقرار دمو: ' + demoTitle);
        $('#dakhl-modal-title').text('در حال استقرار بخش‌های انتخابی دمو');
        $('#dakhl-modal-desc').text('لطفاً تا پایان پردازش کامل شکیبا باشید و پنجره مرورگر را نبندید.');
        $('#dakhl-progress-fill').css('width', '5%');
        $('#dakhl-progress-percent').text('۵٪');
        $('#dakhl-progress-stage').text(dakhl_demo_params.text_step_init);
        $('#dakhl-modal-foot').hide();

        $('.dakhl-step-item').removeClass('active completed');
        $('#step-badge-init').addClass('active');

        $('#dakhl-importer-modal').css('display', 'flex').hide().fadeIn(250);

        // Step 1: Init & Cloud Download
        runStepInit();
    }

    /**
     * Step 1: Init, Cloud Download & Attributes
     */
    function runStepInit() {
        $.ajax({
            type: 'POST',
            url: dakhl_demo_params.ajax_url,
            data: {
                action: 'dakhl_demo_step_init',
                nonce: dakhl_demo_params.nonce,
                demo_slug: currentDemoSlug,
                selected_parts: activeSelectedParts,
                selected_media_ids: $('#dakhl-selected-media-ids').val()
            },
            success: function (res) {
                if (res.success) {
                    $('#step-badge-init').removeClass('active').addClass('completed');
                    $('#dakhl-progress-fill').css('width', '20%');
                    $('#dakhl-progress-percent').text('۲۰٪');

                    var totalPosts = res.data.total_posts || 0;
                    var totalMedia = res.data.total_media || 0;
                    var postBatch  = res.data.post_batch_size || 10;
                    var mediaBatch = res.data.media_batch_size || 5;

                    runStepOptions(totalPosts, totalMedia, postBatch, mediaBatch);
                } else {
                    handleError(res.data.message || dakhl_demo_params.text_error);
                }
            },
            error: function () {
                handleError(dakhl_demo_params.text_error);
            }
        });
    }

    /**
     * Step 2: Theme Options & Colors
     */
    function runStepOptions(totalPosts, totalMedia, postBatch, mediaBatch) {
        $('#step-badge-options').addClass('active');
        $('#dakhl-progress-stage').text(dakhl_demo_params.text_step_options);

        $.ajax({
            type: 'POST',
            url: dakhl_demo_params.ajax_url,
            data: {
                action: 'dakhl_demo_step_options',
                nonce: dakhl_demo_params.nonce,
                demo_slug: currentDemoSlug,
                selected_parts: activeSelectedParts
            },
            success: function (res) {
                if (res.success) {
                    $('#step-badge-options').removeClass('active').addClass('completed');
                    $('#dakhl-progress-fill').css('width', '30%');
                    $('#dakhl-progress-percent').text('۳۰٪');

                    runStepPosts(0, totalPosts, totalMedia, postBatch, mediaBatch);
                } else {
                    handleError(res.data.message || dakhl_demo_params.text_error);
                }
            },
            error: function () {
                handleError(dakhl_demo_params.text_error);
            }
        });
    }

    /**
     * Step 3: Posts & Products Chunked Loop
     */
    function runStepPosts(offset, totalPosts, totalMedia, postBatch, mediaBatch) {
        $('#step-badge-posts').addClass('active');

        if (totalPosts === 0) {
            $('#step-badge-posts').removeClass('active').addClass('completed');
            $('#dakhl-progress-fill').css('width', '70%');
            $('#dakhl-progress-percent').text('۷۰٪');
            runStepMedia(0, totalMedia, mediaBatch);
            return;
        }

        var progressPct = 30 + Math.round((offset / totalPosts) * 40);
        $('#dakhl-progress-fill').css('width', progressPct + '%');
        $('#dakhl-progress-percent').text(progressPct + '٪');
        $('#dakhl-progress-stage').text(dakhl_demo_params.text_step_posts + ' (' + offset + ' از ' + totalPosts + ')');

        $.ajax({
            type: 'POST',
            url: dakhl_demo_params.ajax_url,
            data: {
                action: 'dakhl_demo_step_posts',
                nonce: dakhl_demo_params.nonce,
                demo_slug: currentDemoSlug,
                selected_parts: activeSelectedParts,
                selected_media_ids: $('#dakhl-selected-media-ids').val(),
                offset: offset,
                limit: postBatch
            },
            success: function (res) {
                if (res.success) {
                    if (res.data.done || res.data.offset >= totalPosts) {
                        $('#step-badge-posts').removeClass('active').addClass('completed');
                        $('#dakhl-progress-fill').css('width', '70%');
                        $('#dakhl-progress-percent').text('۷۰٪');
                        runStepMedia(0, totalMedia, mediaBatch);
                    } else {
                        runStepPosts(res.data.offset, totalPosts, totalMedia, postBatch, mediaBatch);
                    }
                } else {
                    handleError(res.data.message || dakhl_demo_params.text_error);
                }
            },
            error: function () {
                handleError(dakhl_demo_params.text_error);
            }
        });
    }

    /**
     * Step 4: Media Attachments Chunked Loop
     */
    function runStepMedia(offset, totalMedia, mediaBatch) {
        $('#step-badge-media').addClass('active');

        if (totalMedia === 0) {
            $('#step-badge-media').removeClass('active').addClass('completed');
            $('#dakhl-progress-fill').css('width', '90%');
            $('#dakhl-progress-percent').text('۹۰٪');
            runStepFinalize();
            return;
        }

        var progressPct = 70 + Math.round((offset / totalMedia) * 20);
        $('#dakhl-progress-fill').css('width', progressPct + '%');
        $('#dakhl-progress-percent').text(progressPct + '٪');
        $('#dakhl-progress-stage').text(dakhl_demo_params.text_step_media + ' (' + offset + ' از ' + totalMedia + ')');

        $.ajax({
            type: 'POST',
            url: dakhl_demo_params.ajax_url,
            data: {
                action: 'dakhl_demo_step_media',
                nonce: dakhl_demo_params.nonce,
                demo_slug: currentDemoSlug,
                selected_parts: activeSelectedParts,
                selected_media_ids: $('#dakhl-selected-media-ids').val(),
                offset: offset,
                limit: mediaBatch
            },
            success: function (res) {
                if (res.success) {
                    if (res.data.done || res.data.offset >= totalMedia) {
                        $('#step-badge-media').removeClass('active').addClass('completed');
                        $('#dakhl-progress-fill').css('width', '90%');
                        $('#dakhl-progress-percent').text('۹۰٪');
                        runStepFinalize();
                    } else {
                        runStepMedia(res.data.offset, totalMedia, mediaBatch);
                    }
                } else {
                    // Graceful fallback: continue to finalize even if some media fail
                    $('#step-badge-media').removeClass('active').addClass('completed');
                    runStepFinalize();
                }
            },
            error: function () {
                // Graceful fallback
                $('#step-badge-media').removeClass('active').addClass('completed');
                runStepFinalize();
            }
        });
    }

    /**
     * Step 5: Finalize
     */
    function runStepFinalize() {
        $('#step-badge-finalize').addClass('active');
        $('#dakhl-progress-stage').text(dakhl_demo_params.text_step_finalize);
        $('#dakhl-progress-fill').css('width', '95%');
        $('#dakhl-progress-percent').text('۹۵٪');

        $.ajax({
            type: 'POST',
            url: dakhl_demo_params.ajax_url,
            data: {
                action: 'dakhl_demo_step_finalize',
                nonce: dakhl_demo_params.nonce,
                demo_slug: currentDemoSlug,
                selected_parts: activeSelectedParts
            },
            success: function (res) {
                if (res.success) {
                    $('#step-badge-finalize').removeClass('active').addClass('completed');
                    $('#dakhl-progress-fill').css('width', '100%');
                    $('#dakhl-progress-percent').text('۱۰۰٪');
                    $('#dakhl-progress-stage').text(dakhl_demo_params.text_completed);

                    $('#dakhl-modal-title').text('استقرار دمو با موفقیت پایان یافت');
                    $('#dakhl-modal-desc').text('تمامی بخش‌های انتخابی دمو با موفقیت کامل بر روی وب‌سایت شما فعال گردیدند.');
                    $('#dakhl-modal-foot').fadeIn(200);
                } else {
                    handleError(res.data.message || dakhl_demo_params.text_error);
                }
            },
            error: function () {
                handleError(dakhl_demo_params.text_error);
            }
        });
    }

    /**
     * Error handler
     */
    function handleError(msg) {
        $('.dakhl-step-item.active').removeClass('active');
        $('#dakhl-progress-stage').text('خطا در فرآیند استقرار');
        alert(msg);
        $('#dakhl-btn-close-modal').parent().show();
    }
});

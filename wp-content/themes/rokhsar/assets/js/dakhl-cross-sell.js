/**
 * اسکریپت تعاملی پنجره محصولات مکمل سبد خرید (مشابه دیجی‌کالا)
 * 
 * @package Dakhl
 */

(function($) {
    'use strict';

    var isCrossSellAdding = false;
    var autoDismissTimer = null;
    var cascadeTimer = null;

    $(document).ready(function() {
        var $modal       = $('#dakhl-cross-sell-modal');
        var $container   = $modal.find('.dakhl-cs-container');
        var $closeBtn    = $modal.find('.dakhl-cs-close-btn');
        var $section     = $('#dakhl-cs-cross-sell-section');
        var $body        = $('#dakhl-cs-body');
        var $list        = $('#dakhl-cs-items-list');
        var $loader      = $('#dakhl-cs-loader');
        var $addedBanner = $('#dakhl-cs-added-banner');
        var $addedName   = $('#dakhl-cs-added-name');
        var $addedImg    = $('#dakhl-cs-added-img');

        // باز کردن پنجره شناور در پایین سمت چپ
        function openModal() {
            $modal.addClass('is-open').attr('aria-hidden', 'false');

            // ریست تایمر بسته شدن خودکار
            clearTimeout(autoDismissTimer);
            autoDismissTimer = setTimeout(function() {
                closeModal();
            }, 16000);
        }

        // بستن پنجره
        function closeModal() {
            clearTimeout(autoDismissTimer);
            clearTimeout(cascadeTimer);
            $modal.removeClass('is-open').attr('aria-hidden', 'true');

            setTimeout(function() {
                if (!$modal.hasClass('is-open')) {
                    $container.removeClass('is-cascade-state').addClass('is-hero-state');
                    $section.hide();
                    $body.hide();
                    $list.empty().hide();
                    $loader.hide();
                }
            }, 420);
        }

        // توقف تایمر هنگام هاور ماوس
        $modal.on('mouseenter', function() {
            clearTimeout(autoDismissTimer);
        }).on('mouseleave', function() {
            clearTimeout(autoDismissTimer);
            autoDismissTimer = setTimeout(function() {
                closeModal();
            }, 10000);
        });

        $closeBtn.on('click', closeModal);

        // بستن با کلید Escape
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' || e.keyCode === 27) {
                if ($modal.hasClass('is-open')) {
                    closeModal();
                }
            }
        });

        // بستن با کلیک بیرون از کادر پنجره
        $(document).on('click', function(e) {
            if ($modal.hasClass('is-open')) {
                if (!$(e.target).closest('.dakhl-cs-container, .single_add_to_cart_button, .ajax_add_to_cart, .dakhl-custom-add-to-cart-btn, .buy-btn').length) {
                    closeModal();
                }
            }
        });

        // متد دریافت اطلاعات و اجرای انیمیشن دو مرحله‌ای نرم
        function fetchAndShowCrossSell(productId, title, img) {
            if (!productId || isCrossSellAdding) {
                return;
            }

            clearTimeout(cascadeTimer);

            // مرحله اول: فعال‌سازی حالت اولیه هیرو (فوکوس آرام روی محصول افزوده شده)
            $container.removeClass('is-cascade-state').addClass('is-hero-state');
            $section.hide();

            // تنظیم مشخصات کالای اضافه شده اولیه
            if (title) {
                $addedName.text(title);
            }
            if (img) {
                $addedImg.attr('src', img);
                $addedBanner.show();
            } else {
                $addedBanner.hide();
            }

            // پاکسازی اقلام مکمل قبلی
            $list.empty().hide();
            $loader.hide();

            // باز کردن آرام پنجره در پایین سمت چپ
            openModal();

            var ajaxUrl = (window.dakhlCrossSellData && window.dakhlCrossSellData.ajaxUrl) ? window.dakhlCrossSellData.ajaxUrl : '/wp-admin/admin-ajax.php';
            var nonce   = (window.dakhlCrossSellData && window.dakhlCrossSellData.nonce) ? window.dakhlCrossSellData.nonce : '';
            var fetchStartTime = Date.now();
            var heroMinDuration = 700; // ۷۰۰ میلی‌ثانیه مکث هوشمند برای دیده شدن آرام و دلنشین تایید افزودن

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'dakhl_get_cart_cross_sell',
                    product_id: productId,
                    nonce: nonce
                },
                success: function(res) {
                    // تکمیل اطلاعات کالای افزوده شده از سرور
                    if (res && res.data && res.data.added_product) {
                        var ap = res.data.added_product;
                        if (ap.title) {
                            $addedName.text(ap.title);
                        }
                        if (ap.image_url) {
                            $addedImg.attr('src', ap.image_url);
                        }
                        $addedBanner.show();
                    }

                    // به‌روزرسانی نوار پیشرفت ارسال رایگان متناسب با کالای اضافه شده
                    if (res && res.data && typeof res.data.fsp_html !== 'undefined') {
                        var $fsp = $('#dakhl-cs-fsp-container');
                        if ($fsp.length) {
                            $fsp.html(res.data.fsp_html);
                            if ($.trim(res.data.fsp_html) !== '') {
                                $fsp.show();
                            } else {
                                $fsp.hide();
                            }
                        }
                    }

                    var elapsed = Date.now() - fetchStartTime;
                    var delayToCascade = Math.max(0, heroMinDuration - elapsed);

                    cascadeTimer = setTimeout(function() {
                        $loader.hide();

                        if (res && res.success && res.data && res.data.has_products && res.data.html) {
                            // در صورت وجود کالاهای مکمل: بخش باز شده و کارت‌ها آبشاری ظاهر می‌شوند
                            $section.show();
                            $body.show();
                            $list.html(res.data.html).show();
                            $container.removeClass('is-hero-state').addClass('is-cascade-state');
                        } else {
                            // در صورتی که دسته یا کالای مکملی وجود ندارد:
                            // پنجره به شکل اعلان تک‌خطی جمع‌وجور می‌ماند و پس از ۴.۵ ثانیه آرام بسته می‌شود
                            $section.hide();
                            $body.hide();
                            $container.removeClass('is-cascade-state').addClass('is-hero-state');

                            clearTimeout(autoDismissTimer);
                            autoDismissTimer = setTimeout(function() {
                                closeModal();
                            }, 4500);
                        }
                    }, delayToCascade);
                },
                error: function() {
                    var elapsed = Date.now() - fetchStartTime;
                    var delayToCascade = Math.max(0, heroMinDuration - elapsed);

                    cascadeTimer = setTimeout(function() {
                        $loader.hide();
                        $section.hide();
                        $body.hide();
                        $container.removeClass('is-cascade-state').addClass('is-hero-state');

                        clearTimeout(autoDismissTimer);
                        autoDismissTimer = setTimeout(function() {
                            closeModal();
                        }, 4500);
                    }, delayToCascade);
                }
            });
        }

        // در دسترس قرار دادن تابع به صورت سراسری
        window.dakhlOpenCrossSellModal = fetchAndShowCrossSell;

        // شنود رخداد افزودن به سبد در کارت‌های آرشیو و صفحه اصلی ووکامرس
        $(document.body).on('added_to_cart', function(event, fragments, cart_hash, $button) {
            if (fragments && fragments['#dakhl-cs-fsp-container']) {
                $('#dakhl-cs-fsp-container').replaceWith(fragments['#dakhl-cs-fsp-container']);
            }

            if (isCrossSellAdding) {
                return;
            }

            if ($button && $button.length) {
                var pId = $button.data('product_id') || $button.attr('data-product_id') || $button.val();
                var $card = $button.closest('.product, .dakhl-product-card, .dakhl-article-card');
                var title = '';
                var img = '';

                if ($card.length) {
                    if (!pId) {
                        pId = $card.data('product_id') || $card.attr('data-product_id');
                    }
                    title = $card.find('.woocommerce-loop-product__title, .dakhl-product-title, h2, h3').first().text().trim();
                    img = $card.find('img').first().attr('src');
                }

                if (pId) {
                    fetchAndShowCrossSell(pId, title, img);
                }
            }
        });

        // شنود موفقیت درخواست‌های ایجکس اختصاصی قالب رخسار برای صفحه تکی محصول
        $(document).ajaxSuccess(function(event, xhr, settings) {
            if (isCrossSellAdding) {
                return;
            }

            if (settings && settings.data && typeof settings.data === 'string') {
                if (settings.data.indexOf('action=dakhl_ajax_add_to_cart') !== -1) {
                    var params = new URLSearchParams(settings.data);
                    var pId = params.get('product_id') || params.get('add-to-cart');
                    var singleTitle = $('.product_title').first().text().trim() || $('h1').first().text().trim();
                    var singleImg = $('.woocommerce-product-gallery__image img, .wp-post-image, .dakhl-main-product-image img').first().attr('src');

                    if (pId) {
                        fetchAndShowCrossSell(pId, singleTitle, singleImg);
                    }
                }
            }
        });

        // مدیریت کلیک روی دکمه مثبت (+) برای افزودن مستقیم کالای مکمل به سبد خرید
        $(document).on('click', '.dakhl-cs-quick-add-btn:not(.is-variable)', function(e) {
            e.preventDefault();
            e.stopPropagation();

            var $btn = $(this);
            var pId = $btn.data('product-id');

            if (!pId || $btn.hasClass('is-loading') || $btn.hasClass('is-added')) {
                return;
            }

            $btn.addClass('is-loading');
            isCrossSellAdding = true;

            var ajaxUrl = (window.dakhlCrossSellData && window.dakhlCrossSellData.ajaxUrl) ? window.dakhlCrossSellData.ajaxUrl : '/wp-admin/admin-ajax.php';
            var nonce   = (window.dakhlCrossSellData && window.dakhlCrossSellData.nonce) ? window.dakhlCrossSellData.nonce : '';

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'dakhl_quick_add_cross_sell',
                    product_id: pId,
                    nonce: nonce
                },
                success: function(res) {
                    $btn.removeClass('is-loading').addClass('is-added');

                    // به‌روزرسانی بخش‌های سبد خرید در هدر و منو
                    if (res && res.fragments) {
                        $.each(res.fragments, function(key, val) {
                            $(key).replaceWith(val);
                        });
                    }

                    $(document.body).trigger('wc_fragment_refresh');

                    setTimeout(function() {
                        isCrossSellAdding = false;
                    }, 500);
                },
                error: function() {
                    $btn.removeClass('is-loading');
                    alert('خطا در افزودن کالای مکمل به سبد خرید.');
                    isCrossSellAdding = false;
                }
            });
        });
    });

})(jQuery);

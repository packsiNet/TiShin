jQuery(document).ready(function($) {
    if (typeof window.woo_variation_swatches_options !== 'undefined') {
        window.woo_variation_swatches_options.clear_on_reselect = false;
    }

    // Helper: Normalize image URLs and strip WordPress resize dimensions (-600x600, etc.)
    function getCleanImageBasename(url) {
        if (!url) return '';
        var clean = String(url).split('?')[0].split('#')[0];
        var filename = clean.split('/').pop();
        try {
            filename = decodeURIComponent(filename);
        } catch(e) {}
        return filename.replace(/-\d+x\d+(?=\.[a-zA-Z0-9]+$)/, '').toLowerCase();
    }
    window.getCleanImageBasename = getCleanImageBasename;

    window.initDakhlSwatchesEvents = function() {
        // Wait for WooCommerce variations form to initialize
        $('.variations_form').each(function() {
            var form = $(this);
            
            // If we already bound to this form, skip
            if (form.data('dakhl-swatches-bound')) return;
            form.data('dakhl-swatches-bound', true);
            
            // Custom swatches generation removed because woo-variation-swatches plugin handles this now.
            
            // --- Left Buy Box Logic ---
            
            function calculateDiscount() {
                var $priceBox = $('.dakhl-buy-box-price .price');
                // Support both standard text and bdi tags
                var delText = $priceBox.find('del').text().replace(/[^0-9]/g, '');
                var insText = $priceBox.find('ins').text().replace(/[^0-9]/g, '');
                
                if (delText && insText) {
                    var delPrice = parseInt(delText, 10);
                    var insPrice = parseInt(insText, 10);
                    if (delPrice > insPrice) {
                        var percent = Math.round(((delPrice - insPrice) / delPrice) * 100);
                        if (percent > 0 && $priceBox.find('.dakhl-discount-badge').length === 0) {
                            var $del = $priceBox.find('del');
                            if (!$del.parent().hasClass('dakhl-price-old-row')) {
                                $del.wrap('<div class="dakhl-price-old-row"></div>');
                            }
                            $del.before('<span class="dakhl-discount-badge">٪' + percent + '</span>');
                        }
                    }
                }
            }

            var persianDigits = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
            var arabicDigits = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
            function toFa(num) {
                return String(num).replace(/\d/g, function(d) { return persianDigits[d]; });
            }
            function fmtPrice(val) {
                return toFa(Number(val).toLocaleString('en-US'));
            }
            function toEnDigits(str) {
                if (!str) return '';
                var s = String(str);
                for (var i = 0; i < 10; i++) {
                    s = s.split(persianDigits[i]).join(i).split(arabicDigits[i]).join(i);
                }
                return s.replace(/[^0-9]/g, '');
            }

            var originalPriceHTML = $('.dakhl-buy-box-price').html();
            var initialDisplay = $('.dakhl-buy-box-price').css('display');
            var originalStickyPriceHTML = $('.dakhl-mobile-sticky-cart .dakhl-price-toman').html();
            var isCallForPrice = $('.dakhl-buy-box').data('is-call-for-price') === 1 || 
                                 $('.dakhl-buy-box').data('is-call-for-price') === '1' || 
                                 document.body.classList.contains('dakhl-product-call-for-price');

            // Cache parent featured image on mobile and desktop
            var $mobileGrid = $('.dakhl-mobile-gallery-grid');
            var $desktopMain = $('.dakhl-product-main');
            var hasParentFeaturedImg = $mobileGrid.attr('data-has-featured-image') === '1' || 
                                       $desktopMain.attr('data-has-featured-image') === '1' ||
                                       $('.dakhl-product-gallery').attr('data-has-featured-image') === '1';

            var $mobileMainImg = $('.dakhl-mobile-gallery-grid .mobile-main-img:first-child img, .dakhl-mobile-gallery-grid .mobile-main-img img').first();
            if ($mobileMainImg.length && !$mobileMainImg.data('parent-featured-src')) {
                $mobileMainImg.data('parent-featured-src', $mobileMainImg.attr('src') || '');
                $mobileMainImg.data('parent-featured-srcset', $mobileMainImg.attr('srcset') || '');
                $mobileMainImg.data('parent-featured-alt', $mobileMainImg.attr('alt') || '');
                $mobileMainImg.data('parent-featured-att-id', $mobileMainImg.closest('.mobile-main-img').attr('data-attachment-id') || '');
            }

            var $firstMainImg = $('.dakhl-product-main .swiper-slide:first-child img');
            if ($firstMainImg.length && !$firstMainImg.data('parent-featured-src')) {
                $firstMainImg.data('parent-featured-src', $firstMainImg.attr('src') || '');
                $firstMainImg.data('parent-featured-srcset', $firstMainImg.attr('srcset') || '');
                $firstMainImg.data('parent-featured-alt', $firstMainImg.attr('alt') || '');
                $firstMainImg.data('parent-featured-large', $firstMainImg.attr('data-large_image') || '');
            }

            var $firstThumbImg = $('.dakhl-product-thumbs .swiper-slide:first-child img');
            if ($firstThumbImg.length && !$firstThumbImg.data('parent-featured-src')) {
                $firstThumbImg.data('parent-featured-src', $firstThumbImg.attr('src') || '');
                $firstThumbImg.data('parent-featured-srcset', $firstThumbImg.attr('srcset') || '');
                $firstThumbImg.data('parent-featured-alt', $firstThumbImg.attr('alt') || '');
            }

            // Restore Slide 0 (Parent Featured Image) so WooCommerce core wc_variations_image_update never destroys it
            function restoreSlide0Featured() {
                var $slides = $('.dakhl-product-main .swiper-slide');
                if ($slides.length > 1) {
                    if ($firstMainImg.length && $firstMainImg.data('parent-featured-src')) {
                        $firstMainImg.attr('src', $firstMainImg.data('parent-featured-src'));
                        if ($firstMainImg.data('parent-featured-srcset')) {
                            $firstMainImg.attr('srcset', $firstMainImg.data('parent-featured-srcset'));
                        } else {
                            $firstMainImg.removeAttr('srcset');
                        }
                        if ($firstMainImg.data('parent-featured-large')) {
                            $firstMainImg.attr('data-large_image', $firstMainImg.data('parent-featured-large'));
                        }
                    }
                    if ($firstThumbImg.length && $firstThumbImg.data('parent-featured-src')) {
                        $firstThumbImg.attr('src', $firstThumbImg.data('parent-featured-src'));
                        if ($firstThumbImg.data('parent-featured-srcset')) {
                            $firstThumbImg.attr('srcset', $firstThumbImg.data('parent-featured-srcset'));
                        } else {
                            $firstThumbImg.removeAttr('srcset');
                        }
                    }
                }
            }

            // Synchronize Variation Image with Mobile Gallery Grid, Desktop Swiper, Thumbs, and Modal Swiper
            function syncVariationImages(variation) {
                if (!hasParentFeaturedImg) {
                    hasParentFeaturedImg = $('.dakhl-mobile-gallery-grid, .dakhl-product-main, .dakhl-product-gallery').first().attr('data-has-featured-image') === '1';
                }

                // If product has a parent featured image, keep the gallery on the featured image during initial page load!
                // Only synchronize gallery images to the variation AFTER the user has explicitly selected/interacted with a variation.
                if (hasParentFeaturedImg && !window.hasUserSelectedVariation) {
                    // 1. Mobile: Keep parent featured image in main box
                    if ($mobileMainImg.length && $mobileMainImg.data('parent-featured-src')) {
                        $mobileMainImg.attr('src', $mobileMainImg.data('parent-featured-src'));
                        if ($mobileMainImg.data('parent-featured-srcset')) {
                            $mobileMainImg.attr('srcset', $mobileMainImg.data('parent-featured-srcset'));
                        } else {
                            $mobileMainImg.removeAttr('srcset');
                        }
                        if ($mobileMainImg.data('parent-featured-alt')) {
                            $mobileMainImg.attr('alt', $mobileMainImg.data('parent-featured-alt'));
                        }
                        $mobileMainImg.closest('.mobile-main-img').attr('data-slide-index', '0');
                        if ($mobileMainImg.data('parent-featured-att-id')) {
                            $mobileMainImg.closest('.mobile-main-img').attr('data-attachment-id', $mobileMainImg.data('parent-featured-att-id'));
                        }
                    }

                    // 2. Desktop: Ensure slide 0 keeps the parent featured image
                    restoreSlide0Featured();
                    if (window.dakhlMainSwiper && typeof window.dakhlMainSwiper.slideTo === 'function') {
                        window.dakhlIsProgrammaticSlide = true;
                        window.dakhlMainSwiper.slideTo(0, 0);
                        setTimeout(function() {
                            window.dakhlIsProgrammaticSlide = false;
                        }, 300);
                    }
                    var $thumbSlides = $('.dakhl-product-thumbs .swiper-slide');
                    if ($thumbSlides.length) {
                        $thumbSlides.removeClass('swiper-slide-thumb-active is-active');
                        $thumbSlides.first().addClass('swiper-slide-thumb-active is-active');
                    }
                    if (window.dakhlModalSwiper && typeof window.dakhlModalSwiper.slideTo === 'function') {
                        window.dakhlModalSwiper.slideTo(0, 0);
                    }

                    setTimeout(restoreSlide0Featured, 60);
                    setTimeout(restoreSlide0Featured, 200);
                    return;
                }

                // Always protect Slide 0 (featured image) when gallery has multiple slides
                restoreSlide0Featured();
                setTimeout(restoreSlide0Featured, 50);
                setTimeout(restoreSlide0Featured, 150);

                var hasImg = Boolean(variation && variation.image && (variation.image.src || variation.image.full_src));
                var fullSrc = hasImg ? (variation.image.full_src || variation.image.url || variation.image.src || '') : '';
                var thumbSrc = hasImg ? (variation.image.thumb_src || variation.image.src || fullSrc) : '';
                var srcset = (hasImg && variation.image.srcset) ? variation.image.srcset : '';
                var alt = (hasImg && variation.image.alt) ? variation.image.alt : '';
                var variationImgId = 0;
                if (variation) {
                    if (variation.image_id) {
                        variationImgId = parseInt(variation.image_id, 10);
                    } else if (variation.image && variation.image.id) {
                        variationImgId = parseInt(variation.image.id, 10);
                    } else if (variation.image && variation.image.image_id) {
                        variationImgId = parseInt(variation.image.image_id, 10);
                    }
                }

                // Match Desktop / Modal slide
                var matchedSlideIdx = -1;
                var $mainSlides = $('.dakhl-product-main .swiper-slide');
                if (hasImg && $mainSlides.length > 0) {
                    var cleanVarName = getCleanImageBasename(fullSrc);

                    // PASS 1: Strict match by Attachment ID across ALL slides (most reliable & ignores mutated slide 0)
                    if (variationImgId > 0) {
                        $mainSlides.each(function(idx) {
                            var slideAttId = parseInt($(this).attr('data-attachment-id') || $(this).data('attachment-id'), 10);
                            if (slideAttId > 0 && slideAttId === variationImgId) {
                                matchedSlideIdx = idx;
                                return false; // break
                            }
                        });
                    }

                    // PASS 2: Match by clean image filename across slides idx >= 1 FIRST
                    // (Slide 0 is checked last because WooCommerce mutates Slide 0's img src on found_variation)
                    if (matchedSlideIdx === -1 && cleanVarName) {
                        for (var sIdx = 1; sIdx < $mainSlides.length; sIdx++) {
                            var $sEl = $mainSlides.eq(sIdx);
                            var $sImg = $sEl.find('img');
                            var sSrc = $sImg.attr('data-large_image') || $sImg.attr('data-src') || $sImg.attr('src') || '';
                            if (sSrc) {
                                var cSlideName = getCleanImageBasename(sSrc);
                                if (cSlideName && (cSlideName === cleanVarName || cSlideName.indexOf(cleanVarName) !== -1 || cleanVarName.indexOf(cSlideName) !== -1)) {
                                    matchedSlideIdx = sIdx;
                                    break;
                                }
                            }
                        }
                    }

                    // PASS 3: Check Slide 0 by filename only if no slide >= 1 matched
                    if (matchedSlideIdx === -1 && cleanVarName) {
                        var $s0 = $mainSlides.eq(0);
                        var s0Src = $s0.find('img').data('orig-src') || $s0.find('img').attr('data-large_image') || $s0.find('img').attr('src') || '';
                        if (s0Src) {
                            var c0Name = getCleanImageBasename(s0Src);
                            if (c0Name && (c0Name === cleanVarName || c0Name.indexOf(cleanVarName) !== -1 || cleanVarName.indexOf(c0Name) !== -1)) {
                                matchedSlideIdx = 0;
                            }
                        }
                    }

                    // PASS 4: Reliable fallback by variation order if ID and filename didn't match
                    if (matchedSlideIdx === -1 && variation && variation.variation_id) {
                        var allVars = $('form.variations_form').data('product_variations');
                        if (allVars && allVars.length) {
                            for (var vi = 0; vi < allVars.length; vi++) {
                                if (parseInt(allVars[vi].variation_id, 10) === parseInt(variation.variation_id, 10)) {
                                    var $grid = $('.dakhl-mobile-gallery-grid');
                                    var hasParent = $grid.attr('data-has-featured-image') === '1' || $grid.data('has-featured-image') === 1 || $grid.data('has-featured-image') === '1';
                                    var candidateIdx = hasParent ? (vi + 1) : vi;
                                    if (candidateIdx < $mainSlides.length) {
                                        matchedSlideIdx = candidateIdx;
                                    }
                                    break;
                                }
                            }
                        }
                    }
                }

                // ========================================================
                // 1. MOBILE RESPONSIVE: ALWAYS UPDATE FIRST / MAIN BOX
                // ========================================================
                var $mobileGrid = $('.dakhl-mobile-gallery-grid');
                var hasParentFeaturedImg = $mobileGrid.attr('data-has-featured-image') === '1' || $mobileGrid.data('has-featured-image') === 1 || $mobileGrid.data('has-featured-image') === '1';
                var $mobileMainImg = $('.dakhl-mobile-gallery-grid .mobile-main-img:first-child img, .dakhl-mobile-gallery-grid .mobile-main-img img').first();

                if ($mobileMainImg.length) {
                    if (!$mobileMainImg.data('orig-src')) {
                        $mobileMainImg.data('orig-src', $mobileMainImg.attr('src') || '');
                        $mobileMainImg.data('orig-srcset', $mobileMainImg.attr('srcset') || '');
                        $mobileMainImg.data('orig-alt', $mobileMainImg.attr('alt') || '');
                    }
                    if (hasImg && fullSrc) {
                        // The variation's image MUST be shown in the first main box on mobile!
                        $mobileMainImg.attr('src', fullSrc);
                        if (srcset) {
                            $mobileMainImg.attr('srcset', srcset);
                        } else {
                            $mobileMainImg.removeAttr('srcset');
                        }
                        if (alt) {
                            $mobileMainImg.attr('alt', alt);
                        }
                        if (matchedSlideIdx >= 0) {
                            $mobileMainImg.closest('.mobile-main-img').attr('data-slide-index', matchedSlideIdx);
                            if (variationImgId > 0) {
                                $mobileMainImg.closest('.mobile-main-img').attr('data-attachment-id', variationImgId);
                            }
                        }
                        // Reset mobile grid horizontal scroll to 0 so the main box stays front and center!
                        if ($mobileGrid.length && $mobileGrid[0]) {
                            $mobileGrid[0].scrollTo({ left: 0, behavior: 'smooth' });
                        }
                    } else if (!variation) {
                        // On reset / deselect: restore parent featured image if product had one and no swatch selected
                        if (!$('.variable-item.selected, .dakhl-swatch.selected').length) {
                            if (hasParentFeaturedImg && $mobileMainImg.data('orig-src')) {
                                $mobileMainImg.attr('src', $mobileMainImg.data('orig-src'));
                                if ($mobileMainImg.data('orig-srcset')) {
                                    $mobileMainImg.attr('srcset', $mobileMainImg.data('orig-srcset'));
                                } else {
                                    $mobileMainImg.removeAttr('srcset');
                                }
                                if ($mobileMainImg.data('orig-alt')) {
                                    $mobileMainImg.attr('alt', $mobileMainImg.data('orig-alt'));
                                }
                            }
                            $mobileMainImg.closest('.mobile-main-img').attr('data-slide-index', '0');
                            if ($mobileGrid.length && $mobileGrid[0]) {
                                $mobileGrid[0].scrollTo({ left: 0, behavior: 'smooth' });
                            }
                        }
                    }
                }

                // ========================================================
                // 2. DESKTOP SWIPER & THUMBNAILS
                // ========================================================
                if (hasImg && matchedSlideIdx !== -1) {
                    // Desktop Swiper: slide smoothly to matched variation slide
                    if (window.dakhlMainSwiper && typeof window.dakhlMainSwiper.slideTo === 'function') {
                        window.dakhlIsProgrammaticSlide = true;
                        window.dakhlMainSwiper.slideTo(matchedSlideIdx);
                        setTimeout(function() {
                            window.dakhlIsProgrammaticSlide = false;
                        }, 500);
                    }

                    // Desktop Thumbs: synchronize active thumbnail
                    var $thumbSlides = $('.dakhl-product-thumbs .swiper-slide');
                    if ($thumbSlides.length) {
                        $thumbSlides.removeClass('swiper-slide-thumb-active is-active');
                        var $activeThumb = $thumbSlides.eq(matchedSlideIdx);
                        $activeThumb.addClass('swiper-slide-thumb-active is-active');
                        if ($activeThumb.length && typeof $activeThumb[0].scrollIntoView === 'function') {
                            $activeThumb[0].scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
                        }
                    }

                    // Modal Swiper (if active)
                    if (window.dakhlModalSwiper && typeof window.dakhlModalSwiper.slideTo === 'function') {
                        window.dakhlModalSwiper.slideTo(matchedSlideIdx, 0);
                    }

                    // Modal Swiper - First Slide Image (always keep in sync for slide 0 or single-slide fallback)
                    var $modalMainImg = $('#dakhlGalleryModal .dakhl-modal-swiper .swiper-slide:first-child img');
                    if ($modalMainImg.length && (matchedSlideIdx === 0 || $mainSlides.length <= 1)) {
                        if (!$modalMainImg.data('orig-src')) {
                            $modalMainImg.data('orig-src', $modalMainImg.attr('src') || '');
                        }
                        if (hasImg && fullSrc) {
                            $modalMainImg.attr('src', fullSrc);
                        }
                    }

                    // Sticky Buy Box Thumbnail
                    var $sbbThumb = $('.dakhl-sticky-buy-box .dakhl-sbb-thumb img');
                    if ($sbbThumb.length) {
                        if (!$sbbThumb.data('main-img')) {
                            $sbbThumb.data('main-img', $sbbThumb.attr('src') || '');
                        }
                        if (thumbSrc) {
                            $sbbThumb.attr('src', thumbSrc);
                        }
                    }
                    return;
                } else if (!variation) {
                    // Only return to slide 0 if NO swatch is currently selected
                    if (!$('.variable-item.selected, .dakhl-swatch.selected').length) {
                        if (window.dakhlMainSwiper && typeof window.dakhlMainSwiper.slideTo === 'function') {
                            window.dakhlIsProgrammaticSlide = true;
                            window.dakhlMainSwiper.slideTo(0);
                            setTimeout(function() {
                                window.dakhlIsProgrammaticSlide = false;
                            }, 500);
                        }
                        var $thumbSlidesReset = $('.dakhl-product-thumbs .swiper-slide');
                        if ($thumbSlidesReset.length) {
                            $thumbSlidesReset.removeClass('swiper-slide-thumb-active is-active');
                            $thumbSlidesReset.first().addClass('swiper-slide-thumb-active is-active');
                        }
                    }
                }

                // ========================================================
                // 3. FALLBACK FOR SINGLE SLIDE ONLY (Do not touch multi-slide galleries!)
                // ========================================================
                if ($mainSlides.length <= 1) {
                    var $desktopMainImg = $('.dakhl-product-main .swiper-slide:first-child img');
                    if ($desktopMainImg.length) {
                        if (!$desktopMainImg.data('orig-src')) {
                            $desktopMainImg.data('orig-src', $desktopMainImg.attr('src') || '');
                            $desktopMainImg.data('orig-srcset', $desktopMainImg.attr('srcset') || '');
                        }
                        if (hasImg && fullSrc) {
                            $desktopMainImg.attr('src', fullSrc);
                            if (srcset) {
                                $desktopMainImg.attr('srcset', srcset);
                            } else {
                                $desktopMainImg.removeAttr('srcset');
                            }
                        } else if ($desktopMainImg.data('orig-src')) {
                            $desktopMainImg.attr('src', $desktopMainImg.data('orig-src'));
                            if ($desktopMainImg.data('orig-srcset')) {
                                $desktopMainImg.attr('srcset', $desktopMainImg.data('orig-srcset'));
                            } else {
                                $desktopMainImg.removeAttr('srcset');
                            }
                        }
                    }
                }

                // Modal Swiper - First Slide Image
                var $modalMainImg = $('#dakhlGalleryModal .dakhl-modal-swiper .swiper-slide:first-child img');
                if ($modalMainImg.length) {
                    if (!$modalMainImg.data('orig-src')) {
                        $modalMainImg.data('orig-src', $modalMainImg.attr('src') || '');
                    }
                    if (hasImg && fullSrc) {
                        $modalMainImg.attr('src', fullSrc);
                    } else if ($modalMainImg.data('orig-src')) {
                        $modalMainImg.attr('src', $modalMainImg.data('orig-src'));
                    }
                }

                // Sticky Buy Box Thumbnail
                var $sbbThumbFallback = $('.dakhl-sticky-buy-box .dakhl-sbb-thumb img');
                if ($sbbThumbFallback.length) {
                    if (!$sbbThumbFallback.data('main-img')) {
                        $sbbThumbFallback.data('main-img', $sbbThumbFallback.attr('src') || '');
                    }
                    if (hasImg && thumbSrc) {
                        $sbbThumbFallback.attr('src', thumbSrc);
                    } else if ($sbbThumbFallback.data('main-img')) {
                        $sbbThumbFallback.attr('src', $sbbThumbFallback.data('main-img'));
                    }
                }
            }
            window.dakhlSyncVariationImages = syncVariationImages;

            form.on('change', '.variations select', function(e) {
                if (e.originalEvent) {
                    window.hasUserSelectedVariation = true;
                }
            });

            // 1. Sync the Price and Gallery in the Left Box when variation changes
            form.on('found_variation', function(event, variation) {
                $('.dakhl-variation-error').remove();
                form.find('.variations').removeClass('variation-error-highlight');
                
                // Synchronize variation image across all gallery components
                syncVariationImages(variation);

                if (isCallForPrice) {
                    return;
                }
                if (variation) {
                    var $tempPrice = variation.price_html ? $('<div>').html(variation.price_html) : $('<div>');
                    var $del = $tempPrice.find('del');
                    var $ins = $tempPrice.find('ins');
                    
                    var regPrice = parseFloat(variation.display_regular_price || 0);
                    var salePrice = parseFloat(variation.display_price || 0);
                    var percent = 0;
                    if (regPrice > salePrice && regPrice > 0 && salePrice > 0) {
                        percent = Math.round(((regPrice - salePrice) / regPrice) * 100);
                    } else if (variation.dakhl_discount_percent) {
                        percent = parseInt(variation.dakhl_discount_percent, 10) || 0;
                    }

                    var tomanBadge = (window.dakhl_params && window.dakhl_params.toman_svg) ? window.dakhl_params.toman_svg : '<span class="woocommerce-Price-currencySymbol">تومان</span>';
                    var newPriceHtml = '';
                    if (regPrice > salePrice && salePrice > 0 && percent > 0) {
                        var percentFa = toFa(percent);
                        var regFormatted = fmtPrice(regPrice);
                        var saleFormatted = fmtPrice(salePrice);
                        
                        var insHtml = $ins.length ? $ins.html() : ('<span class="woocommerce-Price-amount amount"><bdi>' + saleFormatted + '&nbsp;' + tomanBadge + '</bdi></span>');
                        
                        newPriceHtml = '<span class="price">' +
                            '<div class="dakhl-price-old-row">' +
                                '<del><span class="woocommerce-Price-amount amount"><bdi>' + regFormatted + '</bdi></span></del>' +
                                '<span class="dakhl-discount-badge">٪' + percentFa + '</span>' +
                            '</div>' +
                            '<ins>' + insHtml + '</ins>' +
                        '</span>';
                    } else {
                        var cleanSinglePrice = $ins.length ? $ins.html() : (variation.price_html || '');
                        if (!cleanSinglePrice) {
                            var currentPrice = salePrice > 0 ? salePrice : (regPrice > 0 ? regPrice : parseFloat(variation.price || 0));
                            if (currentPrice > 0) {
                                cleanSinglePrice = '<span class="woocommerce-Price-amount amount"><bdi>' + fmtPrice(currentPrice) + '&nbsp;' + tomanBadge + '</bdi></span>';
                            }
                        }
                        newPriceHtml = '<span class="price">' + cleanSinglePrice + '</span>';
                    }
                    
                    if (newPriceHtml) {
                        $('.dakhl-buy-box-price').html(newPriceHtml).show();
                        $('.dakhl-mobile-sticky-cart .dakhl-price-toman').html(newPriceHtml);
                        $('.dakhl-sticky-buy-box .dakhl-sbb-price-val').html(newPriceHtml);
                    }

                    // Update Lower Sticky Card Thumbnail if variation has an image
                    if (variation && variation.image && (variation.image.thumb_src || variation.image.src)) {
                        $('.dakhl-sticky-buy-box .dakhl-sbb-thumb img').attr('src', variation.image.thumb_src || variation.image.src);
                    }
                    
                    // Update Stock Status, Buttons, and Nudge Ticker based on variation in-stock status
                    var isInStock = Boolean(variation && variation.is_in_stock);
                    var $desktopBtn = $('.dakhl-buy-box .dakhl-custom-add-to-cart-btn');
                    var $stickyBtn  = $('.dakhl-mobile-sticky-cart .dakhl-sticky-add-btn');
                    var $sidebarStickyBtn = $('.dakhl-sticky-buy-box .dakhl-sticky-add-btn');
                    var $stockStatus = $('.dakhl-buy-box-stock-status');
                    var $sbbStockStatus = $('.dakhl-sticky-buy-box .dakhl-sbb-stock-status');

                    if (!isInStock) {
                        // Variation is OUT OF STOCK -> Hide Prices
                        $('.dakhl-buy-box .dakhl-buy-box-price-row').slideUp(180);
                        $('.dakhl-mobile-sticky-cart').addClass('is-out-of-stock');
                        $('.dakhl-mobile-sticky-cart .sticky-buy-price-area').hide();
                        $('.dakhl-sticky-buy-box .dakhl-sbb-price-row').slideUp(180);
                        $('.dakhl-sticky-buy-box .dakhl-sbb-out-of-stock-alert').slideDown(180);

                        // Buttons -> Disabled & "ناموجود"
                        $desktopBtn.addClass('out-of-stock').prop('disabled', true);
                        $desktopBtn.find('.dakhl-btn-text, span:not(.dakhl-spinner)').first().text('ناموجود');
                        $desktopBtn.find('.dakhl-spinner').empty();
                        $desktopBtn.find('.dakhl-cart-btn-icon').hide();

                        $stickyBtn.removeClass('dakhl-custom-add-to-cart-btn dakhl-scroll-to-top')
                                  .addClass('out-of-stock')
                                  .prop('disabled', true);
                        $stickyBtn.find('.dakhl-btn-text, span:not(.dakhl-spinner)').first().text('ناموجود');
                        if (!$stickyBtn.find('.dakhl-btn-text').length) $stickyBtn.text('ناموجود');

                        if ($sidebarStickyBtn.length) {
                            $sidebarStickyBtn.addClass('out-of-stock').prop('disabled', true);
                            $sidebarStickyBtn.find('.dakhl-btn-text, span:not(.dakhl-spinner)').first().text('ناموجود');
                            $sidebarStickyBtn.find('.dakhl-spinner').empty();
                            $sidebarStickyBtn.find('.dakhl-cart-btn-icon').hide();
                        }

                        if ($stockStatus.length) {
                            $stockStatus.addClass('is-out-of-stock').find('.dakhl-stock-text').text('ناموجود');
                        }
                        if ($sbbStockStatus.length) {
                            $sbbStockStatus.addClass('is-out-of-stock').find('.dakhl-sbb-stock-text').text('ناموجود');
                        }

                        // Disable quantity stepper
                        if (typeof window.dakhlUpdateQtyStepper === 'function') {
                            window.dakhlUpdateQtyStepper({ disabled: true });
                        }

                        // Hide persuasive nudges automatically
                        $('.dakhl-buy-box .dakhl-nudge-ticker-slot').stop(true, true).slideUp(200);
                        if (window.dakhlStickyNudge && typeof window.dakhlStickyNudge.hide === 'function') {
                            window.dakhlStickyNudge.hide();
                        }
                        $('.dakhl-mobile-sticky-nudge-slot').stop(true, true).slideUp(200);
                        if (window.dakhlNudgeTicker && typeof window.dakhlNudgeTicker.pause === 'function') {
                            window.dakhlNudgeTicker.pause();
                        }
                    } else {
                        // Variation is IN STOCK -> Show Prices
                        $('.dakhl-buy-box .dakhl-buy-box-price-row').slideDown(180);
                        $('.dakhl-mobile-sticky-cart').removeClass('is-out-of-stock');
                        $('.dakhl-mobile-sticky-cart .sticky-buy-price-area').show();
                        $('.dakhl-sticky-buy-box .dakhl-sbb-price-row').slideDown(180);
                        $('.dakhl-sticky-buy-box .dakhl-sbb-out-of-stock-alert').slideUp(180);

                        // Buttons -> Enabled & "افزودن به سبد خرید"
                        $desktopBtn.removeClass('out-of-stock dakhl-ajax-loading').prop('disabled', false);
                        $desktopBtn.find('.dakhl-btn-text, span:not(.dakhl-spinner)').first().text('افزودن به سبد خرید');
                        $desktopBtn.find('.dakhl-spinner').empty();
                        $desktopBtn.find('.dakhl-cart-btn-icon').show();

                        $stickyBtn.removeClass('out-of-stock dakhl-scroll-to-top dakhl-ajax-loading')
                                  .addClass('dakhl-custom-add-to-cart-btn')
                                  .prop('disabled', false);
                        $stickyBtn.find('.dakhl-btn-text, span:not(.dakhl-spinner)').first().text('افزودن به سبد خرید');
                        if (!$stickyBtn.find('.dakhl-btn-text').length) $stickyBtn.text('افزودن به سبد خرید');

                        if ($sidebarStickyBtn.length) {
                            $sidebarStickyBtn.removeClass('out-of-stock dakhl-ajax-loading').prop('disabled', false);
                            $sidebarStickyBtn.find('.dakhl-btn-text, span:not(.dakhl-spinner)').first().text('افزودن به سبد خرید');
                            $sidebarStickyBtn.find('.dakhl-spinner').empty();
                            $sidebarStickyBtn.find('.dakhl-cart-btn-icon').show();
                        }

                        if ($stockStatus.length) {
                            $stockStatus.removeClass('is-out-of-stock').find('.dakhl-stock-text').text('موجود در انبار');
                        }
                        if ($sbbStockStatus.length) {
                            $sbbStockStatus.removeClass('is-out-of-stock').find('.dakhl-sbb-stock-text').text('موجود در انبار');
                        }

                        // Update quantity stepper bounds & status
                        if (typeof window.dakhlUpdateQtyStepper === 'function') {
                            var minQty = (variation && variation.min_qty) ? parseInt(variation.min_qty, 10) : 1;
                            var maxQty = (variation && variation.max_qty && parseInt(variation.max_qty, 10) > 0) ? parseInt(variation.max_qty, 10) : '';
                            var isSoldIndiv = Boolean(variation && (variation.is_sold_individually === 'yes' || variation.is_sold_individually === true));
                            window.dakhlUpdateQtyStepper({
                                min: minQty,
                                max: maxQty,
                                disabled: isSoldIndiv
                            });
                        }

                        // Show persuasive nudges
                        $('.dakhl-buy-box .dakhl-nudge-ticker-slot').stop(true, true).slideDown(200);
                        $('.dakhl-mobile-sticky-nudge-slot').stop(true, true).slideDown(200);
                        if (window.dakhlNudgeTicker && typeof window.dakhlNudgeTicker.resume === 'function') {
                            window.dakhlNudgeTicker.resume();
                        }
                    }
                    
                    // Update wonder timer if variation has end time
                    if (variation.dakhl_end_time && typeof window.startWonderTimer === 'function') {
                        $('.dakhl-wonder-banner').attr('data-end-time', variation.dakhl_end_time);
                        window.startWonderTimer(variation.dakhl_end_time);
                    }

                    if (typeof translateAllNumbers === 'function') {
                        translateAllNumbers();
                    }
                }
            });
            
            form.on('reset_data', function() {
                $('.dakhl-variation-error').remove();
                form.find('.variations, tr, .variable-items-wrapper').removeClass('variation-error-highlight');
                // Only reset gallery image to featured image if no variation or swatch has been chosen
                if (!window.hasUserSelectedVariation && form.find('.variable-item.selected, .dakhl-swatch.selected').length === 0) {
                    syncVariationImages(null);
                }
                if (isCallForPrice) {
                    return;
                }
                setTimeout(function() {
                    var currentVarId = form.find('input[name="variation_id"]').val();
                    if (!currentVarId || currentVarId === '0' || currentVarId === '') {
                        if (originalPriceHTML) {
                            $('.dakhl-buy-box-price').html(originalPriceHTML).css('display', initialDisplay);
                            $('.dakhl-sticky-buy-box .dakhl-sbb-price-val').html(originalPriceHTML);
                        } else {
                            $('.dakhl-buy-box-price').hide().html('');
                        }
                        
                        if (originalStickyPriceHTML) {
                            $('.dakhl-mobile-sticky-cart .dakhl-price-toman').html(originalStickyPriceHTML);
                        }

                        // Restore original image if changed
                        var $sbbThumb = $('.dakhl-sticky-buy-box .dakhl-sbb-thumb img');
                        if ($sbbThumb.data('main-img')) {
                            $sbbThumb.attr('src', $sbbThumb.data('main-img'));
                        }

                        var parentInStock = $('.dakhl-buy-box').data('initial-in-stock') === 1 || 
                                            $('.dakhl-buy-box').data('initial-in-stock') === '1' ||
                                            (!document.body.classList.contains('dakhl-product-out-of-stock') && !$('#product-' + form.data('product_id')).hasClass('outofstock'));

                        var $desktopBtn = $('.dakhl-buy-box .dakhl-custom-add-to-cart-btn');
                        var $stickyBtn  = $('.dakhl-mobile-sticky-cart .dakhl-sticky-add-btn');
                        var $sidebarStickyBtn = $('.dakhl-sticky-buy-box .dakhl-sticky-add-btn');
                        var $stockStatus = $('.dakhl-buy-box-stock-status');
                        var $sbbStockStatus = $('.dakhl-sticky-buy-box .dakhl-sbb-stock-status');

                        if (!parentInStock) {
                            $('.dakhl-buy-box .dakhl-buy-box-price-row').hide();
                            $('.dakhl-mobile-sticky-cart').addClass('is-out-of-stock');
                            $('.dakhl-mobile-sticky-cart .sticky-buy-price-area').hide();
                            $('.dakhl-sticky-buy-box .dakhl-sbb-price-row').hide();
                            $('.dakhl-sticky-buy-box .dakhl-sbb-out-of-stock-alert').show();

                            $desktopBtn.addClass('out-of-stock').prop('disabled', true);
                            $desktopBtn.find('.dakhl-btn-text, span:not(.dakhl-spinner)').first().text('ناموجود');
                            $desktopBtn.find('.dakhl-spinner').empty();
                            $desktopBtn.find('.dakhl-cart-btn-icon').hide();
                            $stickyBtn.removeClass('dakhl-custom-add-to-cart-btn dakhl-scroll-to-top')
                                      .addClass('out-of-stock')
                                      .prop('disabled', true);
                            $stickyBtn.find('.dakhl-btn-text, span:not(.dakhl-spinner)').first().text('ناموجود');
                            $stickyBtn.find('.dakhl-spinner').empty();
                            if ($sidebarStickyBtn.length) {
                                $sidebarStickyBtn.addClass('out-of-stock').prop('disabled', true);
                                $sidebarStickyBtn.find('.dakhl-btn-text, span:not(.dakhl-spinner)').first().text('ناموجود');
                                $sidebarStickyBtn.find('.dakhl-spinner').empty();
                                $sidebarStickyBtn.find('.dakhl-cart-btn-icon').hide();
                            }
                            if ($stockStatus.length) {
                                $stockStatus.addClass('is-out-of-stock').find('.dakhl-stock-text').text('ناموجود');
                            }
                            if ($sbbStockStatus.length) {
                                $sbbStockStatus.addClass('is-out-of-stock').find('.dakhl-sbb-stock-text').text('ناموجود');
                            }
                            if (typeof window.dakhlUpdateQtyStepper === 'function') {
                                window.dakhlUpdateQtyStepper({ disabled: true });
                            }
                            $('.dakhl-nudge-ticker-slot').hide();
                        } else {
                            $('.dakhl-buy-box .dakhl-buy-box-price-row').show();
                            $('.dakhl-mobile-sticky-cart').removeClass('is-out-of-stock');
                            $('.dakhl-mobile-sticky-cart .sticky-buy-price-area').show();
                            $('.dakhl-sticky-buy-box .dakhl-sbb-price-row').show();
                            $('.dakhl-sticky-buy-box .dakhl-sbb-out-of-stock-alert').hide();

                            $desktopBtn.removeClass('out-of-stock dakhl-ajax-loading').prop('disabled', false);
                            $desktopBtn.find('.dakhl-btn-text, span:not(.dakhl-spinner)').first().text('افزودن به سبد خرید');
                            $desktopBtn.find('.dakhl-spinner').empty();
                            $desktopBtn.find('.dakhl-cart-btn-icon').show();
                            $stickyBtn.removeClass('out-of-stock dakhl-scroll-to-top')
                                      .addClass('dakhl-custom-add-to-cart-btn')
                                      .prop('disabled', false);
                            $stickyBtn.find('.dakhl-btn-text, span:not(.dakhl-spinner)').first().text('افزودن به سبد خرید');
                            $stickyBtn.find('.dakhl-spinner').empty();
                            if ($sidebarStickyBtn.length) {
                                $sidebarStickyBtn.removeClass('out-of-stock dakhl-ajax-loading').prop('disabled', false);
                                $sidebarStickyBtn.find('.dakhl-btn-text, span:not(.dakhl-spinner)').first().text('افزودن به سبد خرید');
                                $sidebarStickyBtn.find('.dakhl-spinner').empty();
                                $sidebarStickyBtn.find('.dakhl-cart-btn-icon').show();
                            }
                            if ($stockStatus.length) {
                                $stockStatus.removeClass('is-out-of-stock').find('.dakhl-stock-text').text('موجود در انبار');
                            }
                            if ($sbbStockStatus.length) {
                                $sbbStockStatus.removeClass('is-out-of-stock').find('.dakhl-sbb-stock-text').text('موجود در انبار');
                            }
                            if (typeof window.dakhlUpdateQtyStepper === 'function') {
                                var $stepperEl = $('.dakhl-product-qty-stepper');
                                var initialMin = $stepperEl.attr('data-initial-min') || 1;
                                var initialMax = $stepperEl.attr('data-initial-max') || '';
                                window.dakhlUpdateQtyStepper({
                                    min: initialMin,
                                    max: initialMax,
                                    disabled: false
                                });
                            }
                            if (!$('.dakhl-nudge-ticker-slot').is(':visible')) {
                                $('.dakhl-nudge-ticker-slot').show();
                            }
                        }

                        if (typeof translateAllNumbers === 'function') {
                            translateAllNumbers();
                        }
                    }
                }, 20);
            });

            if (typeof window.applySwatchColors === 'function') {
                window.applySwatchColors();
            }
            if (typeof updateSwatchesAvailability === 'function') {
                updateSwatchesAvailability(form);
            }
        });
    };
    
    // Call on initial load
    window.initDakhlSwatchesEvents();
    setTimeout(function() {
        $('form.variations_form').each(function() {
            if (typeof updateSwatchesAvailability === 'function') {
                updateSwatchesAvailability($(this));
            }
        });
    }, 150);

    // Run discount calc for simple products on load
    function calculateGlobalDiscount() {
        var persianDigits = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        var arabicDigits = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        function toEnNum(str) {
            if (!str) return '';
            var s = String(str);
            for (var i = 0; i < 10; i++) {
                s = s.split(persianDigits[i]).join(i).split(arabicDigits[i]).join(i);
            }
            return s.replace(/[^0-9]/g, '');
        }

        var $priceBoxes = $('.dakhl-buy-box-price .price, .dakhl-mobile-sticky-cart .price, .dakhl-sticky-buy-box .price');
        $priceBoxes.each(function() {
            var $priceBox = $(this);
            var delText = toEnNum($priceBox.find('del').text());
            var insText = toEnNum($priceBox.find('ins').text());
            
            if (delText && insText) {
                var delPrice = parseInt(delText, 10);
                var insPrice = parseInt(insText, 10);
                if (delPrice > insPrice) {
                    var percent = Math.round(((delPrice - insPrice) / delPrice) * 100);
                    if (percent > 0 && $priceBox.find('.dakhl-discount-badge').length === 0) {
                        var $del = $priceBox.find('del');
                        $del.find('.woocommerce-Price-currencySymbol').remove();
                        if (!$del.parent().hasClass('dakhl-price-old-row')) {
                            $del.wrap('<div class="dakhl-price-old-row"></div>');
                        }
                        var percentFa = String(percent).replace(/\d/g, function(d) { return persianDigits[d]; });
                        $del.after('<span class="dakhl-discount-badge">٪' + percentFa + '</span>');
                    }
                }
            }
        });
    }
    calculateGlobalDiscount();

    // 1. Identify all required attribute names for the variations form
    function getRequiredAttributes($form) {
        if (!$form || !$form.length) {
            $form = $('form.variations_form');
        }
        var attrs = [];
        $form.find('.variations select').each(function() {
            var name = $(this).attr('name');
            if (name && attrs.indexOf(name) === -1) {
                attrs.push(name);
            }
        });
        if (!attrs.length) {
            $form.find('.variable-items-wrapper, .woo-variation-items-wrapper, .dakhl-swatches-container').each(function() {
                var name = $(this).data('attribute_name') || $(this).attr('data-attribute_name');
                if (name && attrs.indexOf(name) === -1) {
                    attrs.push(name);
                }
            });
        }
        return attrs;
    }
    window.dakhlGetFormAttributes = getRequiredAttributes;

    // 2. Collect current chosen attribute values from selected swatches and selects
    function getChosenAttributes($form) {
        if (!$form || !$form.length) {
            $form = $('form.variations_form');
        }
        var chosen = {};

        // A. From selected swatches
        $form.find('.variable-items-wrapper, .woo-variation-items-wrapper, .dakhl-swatches-container').each(function() {
            var rawAttr = $(this).data('attribute_name') || $(this).attr('data-attribute_name');
            var $sel = $(this).find('.variable-item.selected, .dakhl-swatch.selected');
            if ($sel.length && rawAttr) {
                var v = $sel.data('value') || $sel.attr('data-value');
                if (v !== undefined && v !== null && String(v) !== '') {
                    var strVal = String(v);
                    var clean = String(rawAttr).replace(/^attribute_/, '');
                    chosen[rawAttr] = strVal;
                    chosen[clean] = strVal;
                    chosen['attribute_' + clean] = strVal;
                }
            }
        });

        // B. From select elements (fallback / override)
        $form.find('.variations select').each(function() {
            var name = $(this).attr('name');
            var val = $(this).val();
            if (name && val !== undefined && val !== null && String(val) !== '') {
                var strVal = String(val);
                var clean = String(name).replace(/^attribute_/, '');
                chosen[name] = strVal;
                chosen[clean] = strVal;
                chosen['attribute_' + clean] = strVal;
            }
        });

        return chosen;
    }
    window.dakhlGetChosenAttributes = getChosenAttributes;

    // 3. Determine which required attributes have not been chosen yet
    function getMissingAttributes($form) {
        if (!$form || !$form.length) {
            $form = $('form.variations_form');
        }
        var required = getRequiredAttributes($form);
        var chosen = getChosenAttributes($form);
        var missing = [];

        for (var i = 0; i < required.length; i++) {
            var attr = required[i];
            var clean = attr.replace(/^attribute_/, '');
            var val = chosen[attr] || chosen[clean] || chosen['attribute_' + clean];
            if (!val || val === '') {
                missing.push(attr);
            }
        }
        return missing;
    }
    window.dakhlGetMissingAttributes = getMissingAttributes;

    // 4. Find matching variation from product_variations data ONLY when all required attributes are chosen
    function findMatchingVariation($form, chosen) {
        if (!$form || !$form.length) {
            $form = $('form.variations_form');
        }
        var variations = $form.data('product_variations');
        if (!variations || !variations.length) return null;

        var required = getRequiredAttributes($form);
        if (!chosen) chosen = getChosenAttributes($form);

        for (var i = 0; i < variations.length; i++) {
            var v = variations[i];
            var match = true;

            for (var j = 0; j < required.length; j++) {
                var rAttr = required[j];
                var clean = rAttr.replace(/^attribute_/, '');
                var userVal = chosen[rAttr] || chosen[clean] || chosen['attribute_' + clean];

                // Value defined on the variation
                var vVal = v.attributes[rAttr] !== undefined 
                    ? v.attributes[rAttr] 
                    : (v.attributes['attribute_' + clean] !== undefined 
                        ? v.attributes['attribute_' + clean] 
                        : v.attributes[clean]);

                // In WooCommerce, an empty string attribute value represents "Any" (wildcard match)
                if (vVal !== undefined && vVal !== '') {
                    if (!userVal || (vVal !== userVal && decodeURIComponent(vVal) !== decodeURIComponent(userVal))) {
                        match = false;
                        break;
                    }
                }
            }

            if (match) {
                return v;
            }
        }
        return null;
    }
    window.dakhlFindMatchingVariation = findMatchingVariation;

    // 5. Update availability & in-stock state of all swatches based on other chosen attributes
    function updateSwatchesAvailability($form) {
        if (!$form || !$form.length) {
            $form = $('form.variations_form');
        }
        if (!$form.length) return;
        var variations = $form.data('product_variations');
        if (!variations || !variations.length) return;

        var required = getRequiredAttributes($form);
        var chosen = getChosenAttributes($form);

        $form.find('.variable-items-wrapper, .woo-variation-items-wrapper, .dakhl-swatches-container').each(function() {
            var $wrapper = $(this);
            var currentAttr = $wrapper.data('attribute_name') || $wrapper.attr('data-attribute_name');
            if (!currentAttr) return;
            var cleanCurrent = String(currentAttr).replace(/^attribute_/, '');

            $wrapper.find('.variable-item, .dakhl-swatch').each(function() {
                var $item = $(this);
                var itemVal = $item.data('value') || $item.attr('data-value');
                if (itemVal === undefined || itemVal === null) return;
                var strItemVal = String(itemVal);

                var hasCombination = false;
                var hasInStock = false;

                for (var i = 0; i < variations.length; i++) {
                    var v = variations[i];
                    var comboMatch = true;

                    // Check other chosen attributes
                    for (var j = 0; j < required.length; j++) {
                        var otherAttr = required[j];
                        var cleanOther = otherAttr.replace(/^attribute_/, '');
                        if (cleanOther === cleanCurrent) continue; // Don't check current attribute against itself

                        var otherVal = chosen[otherAttr] || chosen[cleanOther] || chosen['attribute_' + cleanOther];
                        if (!otherVal) continue; // Attribute not selected yet, so it doesn't filter out this combination

                        var vOtherVal = v.attributes[otherAttr] !== undefined 
                            ? v.attributes[otherAttr] 
                            : (v.attributes['attribute_' + cleanOther] !== undefined 
                                ? v.attributes['attribute_' + cleanOther] 
                                : v.attributes[cleanOther]);

                        if (vOtherVal !== undefined && vOtherVal !== '') {
                            if (vOtherVal !== otherVal && decodeURIComponent(vOtherVal) !== decodeURIComponent(otherVal)) {
                                comboMatch = false;
                                break;
                            }
                        }
                    }

                    if (!comboMatch) continue;

                    // Now check if variation matches this swatch's value
                    var vCurrentVal = v.attributes[currentAttr] !== undefined 
                        ? v.attributes[currentAttr] 
                        : (v.attributes['attribute_' + cleanCurrent] !== undefined 
                            ? v.attributes['attribute_' + cleanCurrent] 
                            : v.attributes[cleanCurrent]);

                    if (vCurrentVal === undefined || vCurrentVal === '' || vCurrentVal === strItemVal || decodeURIComponent(vCurrentVal) === decodeURIComponent(strItemVal)) {
                        hasCombination = true;
                        if (v.is_in_stock && v.is_purchasable) {
                            hasInStock = true;
                            break; // Found an in-stock variation matching this option!
                        }
                    }
                }

                if (!hasCombination) {
                    $item.addClass('disabled is-unavailable').removeClass('no-stock');
                } else if (!hasInStock) {
                    $item.addClass('no-stock').removeClass('is-unavailable disabled');
                } else {
                    $item.removeClass('disabled no-stock is-unavailable');
                }
            });
        });
    }
    window.dakhlUpdateSwatchesAvailability = updateSwatchesAvailability;

    // 6. Shake and highlight missing attributes
    function highlightMissingAttributes($form, missing) {
        $form.removeClass('shake-anim variation-error-highlight');
        void $form[0].offsetWidth;
        $form.addClass('shake-anim variation-error-highlight');

        var variationsContainer = $form.find('.variations');
        if (variationsContainer.length) {
            variationsContainer.removeClass('shake-anim variation-error-highlight');
            void variationsContainer[0].offsetWidth;
            variationsContainer.addClass('shake-anim variation-error-highlight');
        }

        if (missing && missing.length) {
            for (var m = 0; m < missing.length; m++) {
                var mAttr = missing[m];
                var $targetRow = $form.find('.variable-items-wrapper[data-attribute_name="' + mAttr + '"], .woo-variation-items-wrapper[data-attribute_name="' + mAttr + '"]').closest('tr, .variable-items-wrapper');
                if ($targetRow.length) {
                    $targetRow.removeClass('shake-anim variation-error-highlight');
                    void $targetRow[0].offsetWidth;
                    $targetRow.addClass('shake-anim variation-error-highlight');
                }
            }
        }

        setTimeout(function() {
            $form.removeClass('shake-anim');
            if (variationsContainer.length) {
                variationsContainer.removeClass('shake-anim');
            }
            $form.find('tr, .variable-items-wrapper').removeClass('shake-anim');
        }, 500);

        clearTimeout(window.dakhlVariationAlertTimer);
        window.dakhlVariationAlertTimer = setTimeout(function() {
            $form.removeClass('variation-error-highlight');
            if (variationsContainer.length) {
                variationsContainer.removeClass('variation-error-highlight');
            }
            $form.find('tr, .variable-items-wrapper').removeClass('variation-error-highlight');
        }, 2600);

        // Smoothly scroll to the first missing attribute row
        var $firstTarget = missing && missing.length 
            ? $form.find('.variable-items-wrapper[data-attribute_name="' + missing[0] + '"]').first() 
            : $form;
        if (!$firstTarget.length) $firstTarget = $form;

        if ($firstTarget.length && $firstTarget.offset()) {
            var targetScrollTop = Math.max(0, $firstTarget.offset().top - 130);
            var windowScroll = $(window).scrollTop();
            var windowHeight = $(window).height();
            if ($firstTarget.offset().top < windowScroll + 60 || $firstTarget.offset().top > windowScroll + windowHeight - 150) {
                $('html, body').animate({ scrollTop: targetScrollTop }, 300);
            }
        }
    }
    window.dakhlHighlightMissingAttributes = highlightMissingAttributes;

    // 7. Robust Variation ID resolver: only returns valid ID if ALL attributes are selected AND in stock!
    function ensureVariationIdSelected($form) {
        if (!$form || !$form.length) {
            $form = $('form.variations_form');
        }
        if (!$form.length) return '';

        var missing = getMissingAttributes($form);
        if (missing.length > 0) {
            $form.find('input[name="variation_id"]').val('');
            return '';
        }

        var chosen = getChosenAttributes($form);
        var matched = findMatchingVariation($form, chosen);

        if (matched && matched.variation_id && matched.is_in_stock && matched.is_purchasable) {
            $form.find('input[name="variation_id"]').val(matched.variation_id);
            return matched.variation_id;
        }

        $form.find('input[name="variation_id"]').val('');
        return '';
    }
    window.ensureVariationIdSelected = ensureVariationIdSelected;

    // 8. Update complete variation form state
    function updateVariationFormState($form, lastChangedAttr, lastChangedVal) {
        if (!$form || !$form.length) {
            $form = $('form.variations_form');
        }
        if (!$form.length) return;

        var variations = $form.data('product_variations');
        if (!variations || !variations.length) return;

        var required = getRequiredAttributes($form);
        var chosen = getChosenAttributes($form);
        var missing = getMissingAttributes($form);

        var $desktopBtn = $('.dakhl-buy-box .dakhl-custom-add-to-cart-btn');
        var $stickyBtn  = $('.dakhl-mobile-sticky-cart .dakhl-sticky-add-btn');
        var $sidebarStickyBtn = $('.dakhl-sticky-buy-box .dakhl-sticky-add-btn');
        var $stockStatus = $('.dakhl-buy-box-stock-status');
        var $sbbStockStatus = $('.dakhl-sticky-buy-box .dakhl-sbb-stock-status');
        var $varIdInput = $form.find('input[name="variation_id"]');

        // Always dynamically update availability of other swatches
        updateSwatchesAvailability($form);

        if (missing.length > 0) {
            // SELECTION IS INCOMPLETE (e.g. only 1 attribute out of 2 chosen)
            $varIdInput.val('');

            // If a color was selected, sync gallery images to that color
            var colorAttr = lastChangedAttr || required[0];
            var colorVal = chosen[colorAttr] || (lastChangedVal ? String(lastChangedVal) : '');
            if (colorVal) {
                var cleanColorAttr = colorAttr.replace(/^attribute_/, '');
                for (var ci = 0; ci < variations.length; ci++) {
                    var cCandidate = variations[ci];
                    var cvVal = cCandidate.attributes[colorAttr] !== undefined 
                        ? cCandidate.attributes[colorAttr] 
                        : (cCandidate.attributes['attribute_' + cleanColorAttr] !== undefined ? cCandidate.attributes['attribute_' + cleanColorAttr] : cCandidate.attributes[cleanColorAttr]);
                    if (cvVal === colorVal || decodeURIComponent(cvVal) === decodeURIComponent(colorVal)) {
                        if (cCandidate.image && (cCandidate.image.src || cCandidate.image.full_src)) {
                            syncVariationImages(cCandidate);
                            break;
                        }
                    }
                }
            }

            // Restore base price if available
            if (originalPriceHTML) {
                $('.dakhl-buy-box-price').html(originalPriceHTML).show();
                $('.dakhl-sticky-buy-box .dakhl-sbb-price-val').html(originalPriceHTML);
            }
            if (originalStickyPriceHTML) {
                $('.dakhl-mobile-sticky-cart .dakhl-price-toman').html(originalStickyPriceHTML);
            }

            // Ensure buttons remain interactive so clicking them triggers the missing attribute highlight
            $desktopBtn.removeClass('out-of-stock dakhl-ajax-loading').prop('disabled', false);
            $desktopBtn.find('.dakhl-btn-text, span:not(.dakhl-spinner)').first().text('افزودن به سبد خرید');
            $stickyBtn.removeClass('out-of-stock dakhl-scroll-to-top dakhl-ajax-loading').addClass('dakhl-custom-add-to-cart-btn').prop('disabled', false);
            $stickyBtn.find('.dakhl-btn-text, span:not(.dakhl-spinner)').first().text('افزودن به سبد خرید');

            if ($sidebarStickyBtn.length) {
                $sidebarStickyBtn.removeClass('out-of-stock dakhl-ajax-loading').prop('disabled', false);
                $sidebarStickyBtn.find('.dakhl-btn-text, span:not(.dakhl-spinner)').first().text('افزودن به سبد خرید');
            }

            return;
        }

        // ALL ATTRIBUTES ARE SELECTED!
        var matched = findMatchingVariation($form, chosen);

        if (matched) {
            $varIdInput.val(matched.variation_id);
            syncVariationImages(matched);
            $form.trigger('found_variation', [matched]);
        } else {
            // Combination does not exist!
            $varIdInput.val('');
            $('.dakhl-buy-box .dakhl-buy-box-price-row').slideUp(180);
            $('.dakhl-mobile-sticky-cart').addClass('is-out-of-stock');
            $('.dakhl-mobile-sticky-cart .sticky-buy-price-area').hide();
            $('.dakhl-sticky-buy-box .dakhl-sbb-price-row').slideUp(180);
            $('.dakhl-sticky-buy-box .dakhl-sbb-out-of-stock-alert').slideDown(180);

            $desktopBtn.addClass('out-of-stock').prop('disabled', true).find('.dakhl-btn-text, span:not(.dakhl-spinner)').first().text('ناموجود');
            $stickyBtn.removeClass('dakhl-custom-add-to-cart-btn dakhl-scroll-to-top').addClass('out-of-stock').prop('disabled', true).find('.dakhl-btn-text, span:not(.dakhl-spinner)').first().text('ناموجود');
            if ($sidebarStickyBtn.length) {
                $sidebarStickyBtn.addClass('out-of-stock').prop('disabled', true).find('.dakhl-btn-text, span:not(.dakhl-spinner)').first().text('ناموجود');
            }
            if ($stockStatus.length) {
                $stockStatus.addClass('is-out-of-stock').find('.dakhl-stock-text').text('ناموجود');
            }
            if ($sbbStockStatus.length) {
                $sbbStockStatus.addClass('is-out-of-stock').find('.dakhl-sbb-stock-text').text('ناموجود');
            }
            if (typeof window.dakhlUpdateQtyStepper === 'function') {
                window.dakhlUpdateQtyStepper({ disabled: true });
            }
        }
    }
    window.dakhlUpdateVariationFormState = updateVariationFormState;

    // 9. Proxy the Custom Add to Cart Button Click (Global for all products)
    $(document).on('click', '.dakhl-custom-add-to-cart-btn', function(e) {
        if ($(this).hasClass('dakhl-call-for-price-btn') || $(this).is('a[href^="tel:"]') || $(this).closest('.dakhl-call-for-price-btn').length) {
            return true;
        }

        if ($(this).is(':disabled') || $(this).hasClass('out-of-stock')) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            return false;
        }

        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        
        var form = $('form.variations_form');
        if (!form.length) {
            form = $('form.cart');
        }
        
        // If the variations form exists, ensure all variations are selected and in-stock
        if (form.hasClass('variations_form')) {
            var missing = getMissingAttributes(form);
            if (missing.length > 0) {
                // Keep buttons enabled and red
                $('.dakhl-custom-add-to-cart-btn, .dakhl-sticky-add-btn').removeClass('dakhl-ajax-loading').prop('disabled', false).find('.dakhl-spinner').empty();

                // Highlight and shake missing variations container with smooth red animation
                highlightMissingAttributes(form, missing);
                return false;
            }

            var chosen = getChosenAttributes(form);
            var matchedVar = findMatchingVariation(form, chosen);

            if (!matchedVar || !matchedVar.is_in_stock || !matchedVar.is_purchasable) {
                $('.dakhl-custom-add-to-cart-btn, .dakhl-sticky-add-btn')
                    .removeClass('dakhl-ajax-loading')
                    .addClass('out-of-stock')
                    .prop('disabled', true)
                    .find('.dakhl-btn-text, span:not(.dakhl-spinner)').first().text('ناموجود');
                alert('متغیر انتخاب شده در حال حاضر موجود نمی‌باشد.');
                return false;
            }

            form.find('input[name="variation_id"]').val(matchedVar.variation_id);
            form.removeClass('variation-error-highlight shake-anim');
            form.find('.variations, tr, .variable-items-wrapper').removeClass('variation-error-highlight shake-anim');
        }
        
        // Single unified trigger for AJAX Add to Cart (prevents double submission!)
        form.trigger('submit');
    });

    // 3. Convert English numbers to Persian numbers (Farsi Digits)
    function convertToPersianNumbers(selector) {
        var persian = {0: '۰', 1: '۱', 2: '۲', 3: '۳', 4: '۴', 5: '۵', 6: '۶', 7: '۷', 8: '۸', 9: '۹'};
        $(selector).each(function() {
            var text = $(this).text();
            if (/[0-9]/.test(text)) {
                // If it contains child elements, only replace text nodes to avoid destroying HTML structure
                var processNode = function(node) {
                    if (node.nodeType === 3) { // Text node
                        node.nodeValue = node.nodeValue.replace(/[0-9]/g, function (w) { return persian[w]; });
                    } else {
                        for (var i = 0; i < node.childNodes.length; i++) {
                            processNode(node.childNodes[i]);
                        }
                    }
                };
                processNode(this);
            }
        });
    }

    // Apply translation to all prices and snapp pay
    function translateAllNumbers() {
        convertToPersianNumbers('.price .amount, .dakhl-snapp-pay, .dakhl-discount-badge, .dakhl-number-convert, .dakhl-price-toman');
    }
    translateAllNumbers();
    
    // 4. Smooth Drag-to-Scroll & Mousewheel Support for Swatches (Desktop Mouse Only)
    function initSwatchesDragScroll() {
        var isTouchDevice = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0) || (window.matchMedia && window.matchMedia('(pointer: coarse)').matches);

        $('.woocommerce div.product form.cart .variations td.value, .variable-items-wrapper, .dakhl-swatches-container').each(function() {
            var container = this;
            if ($(container).data('dakhl-drag-bound')) return;
            $(container).data('dakhl-drag-bound', true);

            // On touch/mobile devices, native momentum scrolling is handled by the browser. Never intercept touches or block clicks!
            if (isTouchDevice) {
                return;
            }

            var isDown = false;
            var startX = 0;
            var scrollLeft = 0;
            var hasMoved = false;

            $(container).on('mousedown', function(e) {
                if (e.which !== 1) return;
                isDown = true;
                hasMoved = false;
                startX = e.pageX - container.offsetLeft;
                scrollLeft = container.scrollLeft;
            });

            $(window).on('mouseup', function() {
                if (isDown) {
                    isDown = false;
                    setTimeout(function() {
                        hasMoved = false;
                    }, 50);
                }
            });

            $(container).on('mousemove', function(e) {
                if (!isDown) return;
                var x = e.pageX - container.offsetLeft;
                var walk = (x - startX) * 1.5;
                if (Math.abs(walk) > 10) {
                    hasMoved = true;
                }
                container.scrollLeft = scrollLeft - walk;
            });

            // Prevent native HTML5 drag on container and inner links/images
            $(container).on('dragstart', function(e) {
                e.preventDefault();
                return false;
            });
            $(container).find('a, img').on('dragstart', function(e) {
                e.preventDefault();
                return false;
            });

            // Prevent accidental click ONLY if actively dragging
            $(container).find('li, .variable-item, .dakhl-swatch, a').on('click', function(e) {
                if (hasMoved) {
                    e.preventDefault();
                    hasMoved = false;
                    return false;
                }
            });

            // Horizontal scroll with standard mousewheel
            $(container).on('wheel', function(e) {
                if (e.originalEvent.deltaY !== 0) {
                    e.preventDefault();
                    container.scrollLeft += (e.originalEvent.deltaY * 0.8);
                }
            });
        });
    }
    initSwatchesDragScroll();
    $(document).ajaxComplete(function() {
        setTimeout(initSwatchesDragScroll, 100);
    });

    // 5. Dynamic Swatch Color Application (Sets CSS --swatch-color from inline background)
    function applySwatchColors() {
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
                        if (lum > 0.85) {
                            item.classList.add('is-light-swatch');
                        } else {
                            item.classList.remove('is-light-swatch');
                        }
                    }
                }
            }
        });
    }
    window.applySwatchColors = applySwatchColors;
    applySwatchColors();
    $(document).ajaxComplete(function() {
        setTimeout(applySwatchColors, 80);
    });

    /**
     * Gallery Browsing is independent:
     * Clicking gallery thumbnails or swiping photos must NEVER hijack or change variation selection.
     */
    window.dakhlSelectVariationByImage = function(attachmentId, imgSrc) {
        // Disabled: Gallery browsing is completely independent.
    };

    // 6. Capture-Phase Swatch Click Handler (immune to event.stopPropagation)
    document.addEventListener('click', function(e) {
        var item = e.target.closest ? e.target.closest('.variable-item, .dakhl-swatch') : $(e.target).closest('.variable-item, .dakhl-swatch')[0];
        if (!item) return;

        if (item.classList.contains('is-unavailable')) {
            return;
        }

        // Set user selection and programmatic slide lock flags immediately
        window.hasUserSelectedVariation = true;
        window.dakhlIsProgrammaticSlide = true;
        setTimeout(function() {
            window.dakhlIsProgrammaticSlide = false;
        }, 800);

        // STOP propagation to prevent woo-variation-swatches's deselect handler from clearing the swatch!
        e.preventDefault();
        e.stopPropagation();
        if (e.stopImmediatePropagation) {
            e.stopImmediatePropagation();
        }

        var $item = $(item);
        var $wrapper = $item.closest('.variable-items-wrapper, .woo-variation-items-wrapper, .dakhl-swatches-container');
        if (!$wrapper.length) return;

        // 1. Immediately visually select the clicked swatch
        $wrapper.find('.variable-item, .dakhl-swatch').removeClass('selected').attr('aria-checked', 'false');
        $item.addClass('selected').attr('aria-checked', 'true');

        // Remove any variation error message immediately
        $('.dakhl-variation-error').remove();
        $('form.variations_form').removeClass('variation-error-highlight shake-anim');
        $('form.variations_form').find('.variations').removeClass('variation-error-highlight shake-anim');

        // 2. Identify the attribute & value
        var rawAttrName = $item.data('attribute_name') || $wrapper.data('attribute_name') || $wrapper.attr('data-attribute_name') || '';
        var val = $item.data('value') || $item.attr('data-value');
        var itemIndex = $wrapper.find('.variable-item, .dakhl-swatch').index($item);

        // 3. Find the corresponding select dropdown
        var $form = $item.closest('form.variations_form');
        if (!$form.length) {
            $form = $('form.variations_form');
        }

        var attrKey = rawAttrName ? String(rawAttrName).replace(/^attribute_/, '') : '';
        var $select = null;
        if (rawAttrName) {
            $select = $form.find('select[name="' + rawAttrName + '"], select[name="attribute_' + attrKey + '"], select[name="' + attrKey + '"]');
            if (!$select.length) {
                $select = $wrapper.closest('td').find('select');
            }
        } else {
            $select = $wrapper.closest('td').find('select');
        }
        if (!$select || !$select.length) {
            $select = $form.find('.variations select').first();
        }

        var matchedVal = '';
        if ($select && $select.length) {
            var $options = $select.find('option:not([value=""])');
            var optionFound = false;
            $options.each(function() {
                if (this.value === String(val) || decodeURIComponent(this.value) === decodeURIComponent(String(val))) {
                    matchedVal = this.value;
                    $select.val(this.value);
                    $(this).prop('selected', true);
                    optionFound = true;
                    return false;
                }
            });

            if (!optionFound && itemIndex >= 0 && itemIndex < $options.length) {
                var targetOpt = $options.eq(itemIndex);
                matchedVal = targetOpt.val();
                $select.val(matchedVal);
                targetOpt.prop('selected', true);
            }

            // Trigger change so WooCommerce core updates variation details (price, stock, image, etc.)
            $select.trigger('change');

            // Also trigger woo-variation-swatches custom event for compatibility
            $item.trigger('wvs-selected-item', [rawAttrName, matchedVal || val, $select, $form]);
        }

        // 4. Update complete form state (stock checking, multi-attribute completeness, button state & gallery sync)
        updateVariationFormState($form, rawAttrName, matchedVal || val);

        // 6. Update the selected label text immediately (e.g. رنگ : بی‌رنگ مات)
        if (typeof window.updateSelectedVariationLabels === 'function') {
            window.updateSelectedVariationLabels();
            setTimeout(window.updateSelectedVariationLabels, 40);
            setTimeout(window.updateSelectedVariationLabels, 180);
        }

        applySwatchColors();
    }, true); // true = CAPTURE PHASE!

    // 7. Keep selection and labels synchronized whenever WooCommerce variations change
    $(document).on('found_variation reset_data woocommerce_variation_has_changed check_variations', 'form.variations_form', function() {
        var $form = $(this);
        $form.find('.variations select').each(function() {
            var $select = $(this);
            var val = $select.val();
            var $td = $select.closest('td');
            var $wrapper = $td.find('.variable-items-wrapper, .woo-variation-items-wrapper');
            if (!$wrapper.length) {
                var attrName = $select.attr('name');
                if (attrName) {
                    $wrapper = $form.find('.variable-items-wrapper[data-attribute_name="' + attrName + '"]');
                }
            }
            if ($wrapper.length && val) {
                var $matched = $wrapper.find('.variable-item').filter(function() {
                    var v = $(this).data('value') || $(this).attr('data-value');
                    return String(v) === String(val) || decodeURIComponent(String(v)) === decodeURIComponent(String(val));
                });
                if (!$matched.length && $select.find('option:selected').length) {
                    var optIdx = $select.find('option:not([value=""])').index($select.find('option:selected'));
                    if (optIdx >= 0) {
                        $matched = $wrapper.find('.variable-item').eq(optIdx);
                    }
                }
                if ($matched.length) {
                    $wrapper.find('.variable-item').removeClass('selected').attr('aria-checked', 'false');
                    $matched.addClass('selected').attr('aria-checked', 'true');
                }
            }
        });

        if (typeof window.dakhlUpdateSwatchesAvailability === 'function') {
            window.dakhlUpdateSwatchesAvailability($form);
        }

        if (typeof window.updateSelectedVariationLabels === 'function') {
            setTimeout(window.updateSelectedVariationLabels, 40);
        }
        applySwatchColors();
    });

    // Clear variation error highlight on any swatch/select interaction
    $(document).on('click change', '.variable-item, .dakhl-swatch, .variations select, .variable-items-wrapper', function() {
        $('form.variations_form').removeClass('variation-error-highlight shake-anim');
        $('form.variations_form').find('.variations').removeClass('variation-error-highlight shake-anim');
    });

    // Native capture-phase prevention of text dragging, rotation and selection
    if (typeof window !== 'undefined' && window.addEventListener) {
        window.addEventListener('dragstart', function(e) {
            var t = e.target;
            if (t && (t.closest && t.closest('.dakhl-custom-add-to-cart-btn, .dakhl-sticky-add-btn, .single_add_to_cart_button') || (t.classList && t.classList.contains('dakhl-custom-add-to-cart-btn')))) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        }, true);

        window.addEventListener('selectstart', function(e) {
            var t = e.target;
            if (t && (t.closest && t.closest('.dakhl-custom-add-to-cart-btn, .dakhl-sticky-add-btn, .single_add_to_cart_button') || (t.classList && t.classList.contains('dakhl-custom-add-to-cart-btn')))) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        }, true);
    }

    $(document).on('dragstart selectstart', '.dakhl-custom-add-to-cart-btn, .dakhl-custom-add-to-cart-btn *, .dakhl-sticky-add-btn, .dakhl-sticky-add-btn *', function(e) {
        e.preventDefault();
        return false;
    });

    $(document).on('mousedown', '.dakhl-custom-add-to-cart-btn, .dakhl-sticky-add-btn', function(e) {
        try {
            if (window.getSelection) {
                window.getSelection().removeAllRanges();
            }
        } catch(err) {}
    });

    // Cleanup any legacy error elements or wrappers
    $('.dakhl-variation-error').remove();
    $('.dakhl-custom-add-to-cart-btn').each(function() {
        if ($(this).parent().hasClass('dakhl-btn-wrapper')) {
            $(this).unwrap();
        }
    });
    $('.dakhl-spinner').empty();
});


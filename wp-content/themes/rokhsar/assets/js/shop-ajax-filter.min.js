/**
 * Dakhl WooCommerce Shop AJAX Filter & Infinite Scroll Engine
 * Handles instant filtering, price slider handles, sidebar accordions, 
 * automated infinite scroll on reaching scroll threshold, and shimmer skeleton loading.
 * 
 * @package Dakhl
 */

(function($) {
  'use strict';

  var dakhlShopState = {
    isFilterRunning: false,
    isInfiniteLoading: false,
    infiniteObserver: null,
    currentPage: 1,
    maxPages: 1
  };

  // 1. Helper: Generate Skeleton Cards HTML (Pixel-Perfect Parity with Real Dakhl Product Card)
  function generateSkeletonCards(count) {
    count = count || ($(window).width() > 768 ? 10 : 4);
    var html = '';
    for (var i = 0; i < count; i++) {
      html += '<li class="product dakhl-loop-product-card dakhl-skeleton-card" aria-hidden="true">' +
        '<div class="dakhl-skeleton-link">' +
          '<div class="dakhl-card-image">' +
            '<div class="dakhl-skeleton-box dakhl-skeleton-img"></div>' +
          '</div>' +
          '<div class="dakhl-card-content">' +
            '<div class="dakhl-card-brand">' +
              '<span class="dakhl-skeleton-box dakhl-skeleton-brand-pill"></span>' +
            '</div>' +
            '<div class="woocommerce-loop-product__title dakhl-skeleton-title-wrap">' +
              '<span class="dakhl-skeleton-box dakhl-skeleton-title-1"></span>' +
              '<span class="dakhl-skeleton-box dakhl-skeleton-title-2"></span>' +
            '</div>' +
            '<div class="dakhl-card-price-wrap">' +
              '<div class="dakhl-card-price-top">' +
                '<span class="dakhl-skeleton-box dakhl-skeleton-discount"></span>' +
                '<span class="dakhl-skeleton-box dakhl-skeleton-reg-price"></span>' +
              '</div>' +
              '<div class="dakhl-card-price-bottom">' +
                '<span class="dakhl-skeleton-box dakhl-skeleton-final-price"></span>' +
                '<span class="dakhl-skeleton-box dakhl-skeleton-toman"></span>' +
              '</div>' +
            '</div>' +
          '</div>' +
        '</div>' +
      '</li>';
    }
    return html;
  }

  // 2. Helper: Compute Next Page URL
  function getNextPageUrl(page) {
    var $nextLink = $('.woocommerce-pagination a[href*="page/' + page + '"], .woocommerce-pagination a[href*="paged=' + page + '"]');
    if ($nextLink.length && $nextLink.attr('href')) {
      return $nextLink.attr('href');
    }

    var $genericNext = $('.woocommerce-pagination a.next, .dakhl-pagination a.next');
    if ($genericNext.length && $genericNext.attr('href') && page === dakhlShopState.currentPage + 1) {
      return $genericNext.attr('href');
    }

    try {
      var currentUrl = new URL(window.location.href);
      var pathname = currentUrl.pathname;
      if (/\/page\/\d+\/?/.test(pathname)) {
        currentUrl.pathname = pathname.replace(/\/page\/\d+\/?/, '/page/' + page + '/');
      } else {
        if (!pathname.endsWith('/')) {
          pathname += '/';
        }
        currentUrl.pathname = pathname + 'page/' + page + '/';
      }
      currentUrl.searchParams.delete('paged');
      currentUrl.searchParams.delete('product-page');
      currentUrl.searchParams.delete('dakhl_ajax_products');
      return currentUrl.toString();
    } catch (e) {
      var raw = window.location.href;
      if (raw.indexOf('?') > -1) {
        var parts = raw.split('?');
        return parts[0].replace(/\/$/, '') + '/page/' + page + '/?' + parts[1];
      }
      return raw.replace(/\/$/, '') + '/page/' + page + '/';
    }
  }

  // 3. Infinite Scroll / Load More Initialization Engine
  function initInfiniteScroll() {
    if (dakhlShopState.infiniteObserver) {
      dakhlShopState.infiniteObserver.disconnect();
      dakhlShopState.infiniteObserver = null;
    }
    $(window).off('scroll.dakhlInfinite resize.dakhlInfinite wheel.dakhlInfinite touchmove.dakhlInfinite');
    $(document).off('scroll.dakhlInfinite');
    $(document).off('click.dakhlLoadMore', '.dakhl-load-more-btn');
    $(document).off('click.dakhlRetry', '.dakhl-infinite-retry-btn');

    var $wrapper = $('.dakhl-shop-products-wrapper');
    if (!$wrapper.length) return;

    var $main = $('.dakhl-shop-main');
    var isPaginationMode = $main.hasClass('dakhl-pagination-pagination');
    if (isPaginationMode) {
      // Standard numeric pagination mode: no infinite scroll needed
      return;
    }

    dakhlShopState.currentPage = parseInt($wrapper.attr('data-current-page'), 10) || 1;
    dakhlShopState.maxPages = parseInt($wrapper.attr('data-max-pages'), 10) || 1;

    // Check pagination link count as secondary source of truth
    var $pageLinks = $('.woocommerce-pagination a.page-numbers:not(.next):not(.prev)');
    if ($pageLinks.length) {
      var highestPage = 1;
      $pageLinks.each(function() {
        var num = parseInt($(this).text().replace(/[^\d]/g, ''), 10);
        if (!isNaN(num) && num > highestPage) {
          highestPage = num;
        }
      });
      if (highestPage > dakhlShopState.maxPages) {
        dakhlShopState.maxPages = highestPage;
        $wrapper.attr('data-max-pages', dakhlShopState.maxPages);
      }
    }

    var $status = $wrapper.find('.dakhl-infinite-scroll-status');
    if (!$status.length) {
      $status = $('<div class="dakhl-infinite-scroll-status">' +
        '<div class="dakhl-infinite-scroll-sentinel"></div>' +
        '<div class="dakhl-infinite-scroll-end" style="display: none;">' +
          '<span class="end-dot"></span>' +
          '<span>تمامی کالاها بارگذاری شدند</span>' +
          '<span class="end-dot"></span>' +
        '</div>' +
      '</div>');
      $wrapper.append($status);
    }

    var isLoadMoreMode = $main.hasClass('dakhl-pagination-load_more') || ($status.length && $status.attr('data-pagination-type') === 'load_more');
    var $sentinel = $status.find('.dakhl-infinite-scroll-sentinel');
    var $loadMoreWrapper = $status.find('.dakhl-load-more-wrapper');
    var $endMsg = $status.find('.dakhl-infinite-scroll-end');

    // Handler for Retry Button
    $(document).on('click.dakhlRetry', '.dakhl-infinite-retry-btn', function(e) {
      e.preventDefault();
      $(this).remove();
      loadNextProductsPage();
    });

    if (dakhlShopState.maxPages <= 1 || dakhlShopState.currentPage >= dakhlShopState.maxPages) {
      $sentinel.hide();
      $loadMoreWrapper.hide();
      $endMsg.css('display', 'flex').show();
      return;
    } else {
      $endMsg.hide();
      if (isLoadMoreMode) {
        $sentinel.hide();
        $loadMoreWrapper.css('display', 'flex').show();
      } else {
        $sentinel.show();
        $loadMoreWrapper.hide();
      }
    }

    // Load More Button Click
    if (isLoadMoreMode) {
      $(document).on('click.dakhlLoadMore', '.dakhl-load-more-btn', function(e) {
        e.preventDefault();
        if (!dakhlShopState.isInfiniteLoading && !dakhlShopState.isFilterRunning) {
          loadNextProductsPage();
        }
      });
      return;
    }

    var sentinelEl = $sentinel[0];

    // Modern IntersectionObserver (Triggers when user reaches near bottom)
    if ('IntersectionObserver' in window && sentinelEl) {
      dakhlShopState.infiniteObserver = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
          if (entry.isIntersecting && !dakhlShopState.isInfiniteLoading && !dakhlShopState.isFilterRunning) {
            if (dakhlShopState.currentPage < dakhlShopState.maxPages) {
              loadNextProductsPage();
            }
          }
        });
      }, {
        root: null,
        rootMargin: '0px 0px 80px 0px',
        threshold: 0.1
      });

      dakhlShopState.infiniteObserver.observe(sentinelEl);
    }

    // Direct getBoundingClientRect scroll watcher
    function checkSentinelScroll() {
      if (dakhlShopState.isInfiniteLoading || dakhlShopState.isFilterRunning || dakhlShopState.currentPage >= dakhlShopState.maxPages) return;
      var $s = $('.dakhl-infinite-scroll-sentinel');
      if (!$s.length || !$s.is(':visible')) return;

      var el = $s[0];
      var rect = el.getBoundingClientRect();
      var viewportHeight = window.innerHeight || document.documentElement.clientHeight || 800;

      // When sentinel is within 80px of entering viewport
      if (rect.top <= viewportHeight + 80) {
        loadNextProductsPage();
      }
    }

    $(window).on('scroll.dakhlInfinite resize.dakhlInfinite wheel.dakhlInfinite touchmove.dakhlInfinite', checkSentinelScroll);
    $(document).on('scroll.dakhlInfinite', checkSentinelScroll);
  }

  // 4. Load Next Page Products via Fast Partial AJAX
  function loadNextProductsPage() {
    if (dakhlShopState.isInfiniteLoading || dakhlShopState.isFilterRunning || dakhlShopState.currentPage >= dakhlShopState.maxPages) return;
    dakhlShopState.isInfiniteLoading = true;

    var nextPage = dakhlShopState.currentPage + 1;
    var nextUrl = getNextPageUrl(nextPage);
    var $productsList = $('.dakhl-shop-products-wrapper ul.products');
    var $loadMoreBtn = $('.dakhl-load-more-btn');
    var $retryBtn = $('.dakhl-infinite-retry-btn');
    $retryBtn.remove();

    if (!$productsList.length) {
      dakhlShopState.isInfiniteLoading = false;
      return;
    }

    if ($loadMoreBtn.length) {
      $loadMoreBtn.addClass('is-loading').prop('disabled', true);
    }

    // Append Skeleton Cards to the product grid
    var count = $(window).width() > 768 ? 10 : 4;
    var $skeletons = $(generateSkeletonCards(count));
    $productsList.append($skeletons);

    var fetchStartTime = Date.now();
    var minSkeletonDuration = 450;

    // Build ultra-fast partial AJAX endpoint URL
    var sep = nextUrl.indexOf('?') > -1 ? '&' : '?';
    var ajaxUrl = nextUrl + sep + 'dakhl_ajax_products=1';

    $.ajax({
      url: ajaxUrl,
      type: 'GET',
      dataType: 'html',
      cache: false,
      timeout: 12000,
      headers: {
        'X-Dakhl-Ajax': 'products'
      },
      success: function(response) {
        var tempDiv = document.createElement('div');
        tempDiv.innerHTML = response;
        var $temp = $(tempDiv);

        var $newProducts = $temp.find('.dakhl-shop-products-wrapper ul.products > li.product:not(.dakhl-skeleton-card)');
        if (!$newProducts.length) {
          $newProducts = $temp.find('ul.products > li.product:not(.dakhl-skeleton-card)');
        }
        if (!$newProducts.length) {
          $newProducts = $temp.find('ul.products > li.dakhl-loop-product-card:not(.dakhl-skeleton-card)');
        }
        if (!$newProducts.length) {
          $newProducts = $temp.find('li.dakhl-loop-product-card:not(.dakhl-skeleton-card)');
        }
        if (!$newProducts.length) {
          $newProducts = $temp.find('li.product:not(.dakhl-skeleton-card)');
        }

        var $ajaxMeta = $temp.find('.dakhl-ajax-meta');
        if ($ajaxMeta.length && $ajaxMeta.attr('data-max-pages')) {
          dakhlShopState.maxPages = parseInt($ajaxMeta.attr('data-max-pages'), 10) || dakhlShopState.maxPages;
        }

        var $newPagination = $temp.find('.woocommerce-pagination');
        var $newWrapper = $temp.find('.dakhl-shop-products-wrapper');
        if ($newWrapper.length && $newWrapper.attr('data-max-pages')) {
          dakhlShopState.maxPages = parseInt($newWrapper.attr('data-max-pages'), 10) || dakhlShopState.maxPages;
        }

        var elapsed = Date.now() - fetchStartTime;
        var delayRemaining = Math.max(0, minSkeletonDuration - elapsed);

        setTimeout(function() {
          $skeletons.remove();
          if ($loadMoreBtn.length) {
            $loadMoreBtn.removeClass('is-loading').prop('disabled', false);
          }

          if ($newProducts.length) {
            $newProducts.addClass('dakhl-item-animated');
            $productsList.append($newProducts);
            dakhlShopState.currentPage = nextPage;
            $('.dakhl-shop-products-wrapper').attr('data-current-page', dakhlShopState.currentPage);
            $('.dakhl-infinite-scroll-status').attr('data-current-page', dakhlShopState.currentPage);
            console.log('[Dakhl Shop] Page ' + nextPage + ' loaded successfully with ' + $newProducts.length + ' products.');

            if (dakhlShopState.currentPage >= dakhlShopState.maxPages) {
              $('.dakhl-infinite-scroll-end').stop(true, true).css('display', 'flex').fadeIn(300);
              $('.dakhl-infinite-scroll-sentinel').hide();
              $('.dakhl-load-more-wrapper').hide();
              if (dakhlShopState.infiniteObserver) {
                dakhlShopState.infiniteObserver.disconnect();
                dakhlShopState.infiniteObserver = null;
              }
            }

            $(document.body).trigger('post-load');
            $(document.body).trigger('dakhl_infinite_scroll_loaded', [$newProducts]);
          } else {
            $('.dakhl-infinite-scroll-end').stop(true, true).css('display', 'flex').fadeIn(300);
            $('.dakhl-infinite-scroll-sentinel').hide();
            $('.dakhl-load-more-wrapper').hide();
            if (dakhlShopState.infiniteObserver) {
              dakhlShopState.infiniteObserver.disconnect();
              dakhlShopState.infiniteObserver = null;
            }
          }
          dakhlShopState.isInfiniteLoading = false;
        }, delayRemaining);
      },
      error: function(xhr, status, error) {
        $skeletons.remove();
        if ($loadMoreBtn.length) {
          $loadMoreBtn.removeClass('is-loading').prop('disabled', false);
        }
        dakhlShopState.isInfiniteLoading = false;
        console.warn('[Dakhl Shop] Product batch load error or timeout (' + status + '): ' + error);

        // Render retry button to avoid user getting stuck
        var $status = $('.dakhl-infinite-scroll-status');
        if ($status.length && !$('.dakhl-infinite-retry-btn').length) {
          var $retry = $('<button type="button" class="dakhl-infinite-retry-btn">' +
            '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>' +
            '<span>تلاش مجدد برای بارگذاری کالاها</span>' +
          '</button>');
          $status.prepend($retry);
        }
      }
    });
  }

  // 5. Sidebar Widget Accordions (Closed by default, open if active filter exists)
  function init_widget_accordions() {
    $('.dakhl-shop-sidebar:not(.dakhl-specific-filter-modal) .widget').each(function() {
      var $widget = $(this);
      var $title = $widget.find('.widget-title');
      if (!$title.length) return;

      // Check if widget has an active filter
      var hasActive = $widget.find('.chosen, .current-cat, input[type="checkbox"]:checked, .temp-chosen, .has-active-items').length > 0;
      
      // Price widget check
      if ($widget.hasClass('widget_price_filter')) {
        var $minIn = $widget.find('#min_price');
        var $maxIn = $widget.find('#max_price');
        if ($minIn.length && $maxIn.length) {
          var minVal = parseFloat($minIn.val());
          var minData = parseFloat($minIn.attr('data-min'));
          var maxVal = parseFloat($maxIn.val());
          var maxData = parseFloat($maxIn.attr('data-max'));
          if ((!isNaN(minVal) && !isNaN(minData) && minVal > minData) || (!isNaN(maxVal) && !isNaN(maxData) && maxVal < maxData)) {
            hasActive = true;
          }
        }
      }

      if (hasActive) {
        $title.removeClass('closed');
        $title.nextAll().show();
      } else {
        $title.addClass('closed');
        $title.nextAll().hide();
      }
    });
  }

  // 6. Price Slider Initializer
  function initPriceSlider() {
    try {
      $('.widget_price_filter, .is-price-filter').each(function() {
        var $widget = $(this);
        var $slider = $widget.find('.price_slider');
        var $minInput = $widget.find('#min_price');
        var $maxInput = $widget.find('#max_price');

        if (!$minInput.length || !$maxInput.length) return;

        var minData = parseFloat($minInput.attr('data-min')) || 0;
        var maxData = parseFloat($maxInput.attr('data-max')) || 10000000;
        var minVal = parseFloat($minInput.val()) || minData;
        var maxVal = parseFloat($maxInput.val()) || maxData;

        // Inject custom text boxes if missing
        var $customUI = $widget.find('.dakhl-custom-price-ui');
        if (!$customUI.length) {
          var html = '<div class="dakhl-custom-price-ui">' +
            '<div class="dakhl-price-inputs">' +
              '<div class="dakhl-price-box">' +
                '<span class="dakhl-price-label">از</span>' +
                '<div class="dakhl-price-input-wrap">' +
                  '<input type="text" class="dakhl-custom-min-price" value="' + Number(minVal).toLocaleString('fa-IR') + '" placeholder="۰">' +
                  '<span class="currency">تومان</span>' +
                '</div>' +
              '</div>' +
              '<div class="dakhl-price-box">' +
                '<span class="dakhl-price-label">تا</span>' +
                '<div class="dakhl-price-input-wrap">' +
                  '<input type="text" class="dakhl-custom-max-price" value="' + Number(maxVal).toLocaleString('fa-IR') + '" placeholder="۰">' +
                  '<span class="currency">تومان</span>' +
                '</div>' +
              '</div>' +
            '</div>' +
          '</div>';

          var $wrapper = $widget.find('.price_slider_wrapper');
          if ($wrapper.length) {
            $wrapper.prepend(html);
          } else {
            $widget.prepend(html);
          }
        }

        // Initialize jQuery UI Slider
        if ($slider.length && typeof $.fn.slider !== 'undefined') {
          try {
            if ($slider.hasClass('ui-slider') && ($slider.data('ui-slider') || $slider.data('uiSlider'))) {
              $slider.slider('destroy');
            }
          } catch(e) {}

          try {
            $slider.show().slider({
              range: true,
              animate: true,
              min: minData,
              max: maxData,
              values: [minVal, maxVal],
              slide: function(event, ui) {
                $minInput.val(ui.values[0]);
                $maxInput.val(ui.values[1]);
                $widget.find('.dakhl-custom-min-price').val(Number(ui.values[0]).toLocaleString('fa-IR'));
                $widget.find('.dakhl-custom-max-price').val(Number(ui.values[1]).toLocaleString('fa-IR'));
                $(document.body).trigger('price_slider_slide', [ui.values[0], ui.values[1]]);
              },
              change: function(event, ui) {
                $(document.body).trigger('price_slider_change', [ui.values[0], ui.values[1]]);
                if (event.originalEvent) {
                  try {
                    var currentUrl = new URL(window.location.href);
                    currentUrl.searchParams.set('min_price', ui.values[0]);
                    currentUrl.searchParams.set('max_price', ui.values[1]);
                    currentUrl.searchParams.delete('paged');
                    currentUrl.searchParams.delete('dakhl_ajax_products');
                    performShopAjaxFilter(currentUrl.toString());
                  } catch (e) {
                    var $form = $widget.find('form');
                    if ($form.length) {
                      var formUrl = $form.attr('action') || window.location.href;
                      var params = $form.serialize();
                      var targetUrl = formUrl + (formUrl.indexOf('?') > -1 ? '&' : '?') + params;
                      performShopAjaxFilter(targetUrl);
                    }
                  }
                }
              }
            });
          } catch(e) {}
        }
      });
    } catch(e) {}
  }

  // 7. Main AJAX Filter Handler (With Shimmer Skeleton on Grid)
  function performShopAjaxFilter(targetUrl, pushState) {
    if (!targetUrl || dakhlShopState.isFilterRunning) return;
    if (typeof pushState === 'undefined') pushState = true;

    var $shopMain = $('.dakhl-shop-main');
    var $shopSidebar = $('.dakhl-shop-layout aside.dakhl-shop-sidebar');
    if (!$shopMain.length) {
      window.location.href = targetUrl;
      return;
    }

    dakhlShopState.isFilterRunning = true;

    // Display Skeleton Loading state across the product grid
    var $productsList = $shopMain.find('.dakhl-shop-products-wrapper ul.products');
    if ($productsList.length) {
      $productsList.html(generateSkeletonCards(10));
    } else {
      $shopMain.addClass('is-loading');
    }

    // Disconnect infinite scroll observer during filter fetch
    if (dakhlShopState.infiniteObserver) {
      dakhlShopState.infiniteObserver.disconnect();
      dakhlShopState.infiniteObserver = null;
    }

    // Fetch new content via AJAX
    $.ajax({
      url: targetUrl,
      type: 'GET',
      dataType: 'html',
      cache: false,
      success: function(response) {
        var tempDiv = document.createElement('div');
        tempDiv.innerHTML = response;
        var $temp = $(tempDiv);

        var $newMain = $temp.find('.dakhl-shop-main');
        var $newSidebarInner = $temp.find('.dakhl-shop-layout aside.dakhl-shop-sidebar .dakhl-sidebar-inner');

        if ($newMain.length) {
          // Preserve currently open accordion widgets
          var openWidgetClasses = [];
          $shopSidebar.find('.widget').each(function() {
            var $w = $(this);
            var $title = $w.find('.widget-title');
            if ($title.length && !$title.hasClass('closed')) {
              var cls = $w.attr('class');
              if (cls) openWidgetClasses.push(cls);
            }
          });

          // Replace main products content
          $shopMain.html($newMain.html());

          // Replace ONLY the shop sidebar widgets state in shop layout
          if ($newSidebarInner.length && $shopSidebar.find('.dakhl-sidebar-inner').length) {
            $shopSidebar.find('.dakhl-sidebar-inner').html($newSidebarInner.first().html());
          }

          // Restore open accordion states
          $shopSidebar.find('.widget').each(function() {
            var $w = $(this);
            var cls = $w.attr('class');
            if (cls && openWidgetClasses.indexOf(cls) > -1) {
              var $title = $w.find('.widget-title');
              $title.removeClass('closed');
              $title.nextAll().show();
            }
          });

          // Smooth scroll to top of products list / shop layout
          var $layout = $('.dakhl-shop-layout');
          if ($layout.length) {
            var targetScrollTop = Math.max(0, $layout.offset().top - 90);
            $('html, body').stop(true, false).animate({ scrollTop: targetScrollTop }, 350);
          }

          // Update Document Title
          var newTitle = $temp.filter('title').text() || (response.match(/<title>(.*?)<\/title>/i) ? response.match(/<title>(.*?)<\/title>/i)[1] : '');
          if (newTitle) {
            document.title = newTitle;
          }

          // Update Browser URL
          if (pushState && window.history && window.history.pushState) {
            window.history.pushState({ dakhl_shop_url: targetUrl }, '', targetUrl);
          }

          // Re-initialize all interactive components & infinite scroll
          init_widget_accordions();
          initPriceSlider();
          initScrollFades();
          initInfiniteScroll();

          $(document.body).trigger('dakhl_shop_ajax_complete');
          $(document.body).trigger('post-load');
          if (typeof window.initDakhlMobileFilters === 'function') {
            window.initDakhlMobileFilters();
          }
        } else {
          window.location.href = targetUrl;
        }
      },
      error: function() {
        window.location.href = targetUrl;
      },
      complete: function() {
        $shopMain.removeClass('is-loading');
        dakhlShopState.isFilterRunning = false;
      }
    });
  }

  // 8. Section Scroll Fade Indicator
  function initScrollFades() {
    try {
      $('.dakhl-shop-sidebar .widget_layered_nav, .dakhl-shop-sidebar .widget_product_categories, .dakhl-shop-sidebar .widget').each(function() {
        var $widget = $(this);
        var $ul = $widget.find('ul').first();
        if (!$ul.length) return;

        var ulEl = $ul[0];

        function updateFade() {
          var hasScroll = ulEl.scrollHeight > ulEl.clientHeight + 12;
          if (hasScroll) {
            $widget.addClass('dakhl-has-scroll-fade');
            var atBottom = (ulEl.scrollTop + ulEl.clientHeight) >= (ulEl.scrollHeight - 14);
            if (atBottom) {
              $widget.addClass('dakhl-scroll-at-bottom');
              $ul.addClass('dakhl-at-bottom');
            } else {
              $widget.removeClass('dakhl-scroll-at-bottom');
              $ul.removeClass('dakhl-at-bottom');
            }
          } else {
            $widget.removeClass('dakhl-has-scroll-fade dakhl-scroll-at-bottom');
            $ul.removeClass('dakhl-at-bottom');
          }
        }

        $ul.off('scroll.dakhlFade').on('scroll.dakhlFade', updateFade);
        updateFade();
      });
    } catch(e) {}
  }

  // Make globally accessible
  window.initDakhlShopAccordions = init_widget_accordions;
  window.initAllCustomPriceUIs = initPriceSlider;
  window.initDakhlScrollFades = initScrollFades;
  window.initDakhlInfiniteScroll = initInfiniteScroll;
  window.performShopAjaxFilter = performShopAjaxFilter;
  window.generateDakhlSkeletonCards = generateSkeletonCards;

  // Sidebar scroll detection
  document.addEventListener('scroll', function(e) {
    try {
      var target = e.target;
      if (target && target.matches && target.matches('.dakhl-shop-sidebar .widget_layered_nav ul, .dakhl-shop-sidebar .widget_product_categories ul, .dakhl-shop-sidebar .widget ul')) {
        var atBottom = (target.scrollTop + target.clientHeight) >= (target.scrollHeight - 14);
        var parentWidget = target.closest('.widget');
        if (atBottom) {
          target.classList.add('dakhl-at-bottom');
          if (parentWidget) parentWidget.classList.add('dakhl-scroll-at-bottom');
        } else {
          target.classList.remove('dakhl-at-bottom');
          if (parentWidget) parentWidget.classList.remove('dakhl-scroll-at-bottom');
        }
      }
    } catch(e) {}
  }, true);

  function bootShopScripts() {
    try {
      var loc = window.location.href;
      if (/\/page\/\d+\/?/.test(loc)) {
        var cleanLoc = loc.replace(/\/page\/\d+\/?/, '/');
        if (window.history && window.history.replaceState) {
          window.history.replaceState({ dakhl_shop_url: cleanLoc }, '', cleanLoc);
        }
      }
    } catch(e) {}
    try { initInfiniteScroll(); } catch(e) {}
    try { init_widget_accordions(); } catch(e) {}
    try { initPriceSlider(); } catch(e) {}
    try { initScrollFades(); } catch(e) {}
  }

  $(document).ready(function() {
    bootShopScripts();

    // Accordion Toggle Click
    $(document).off('click.dakhlAccordion', '.dakhl-shop-sidebar:not(.dakhl-specific-filter-modal) .widget-title')
      .on('click.dakhlAccordion', '.dakhl-shop-sidebar:not(.dakhl-specific-filter-modal) .widget-title', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var $title = $(this);
        var $content = $title.nextAll();
        
        if ($title.hasClass('closed')) {
          $title.removeClass('closed');
          $content.stop(true, true).slideDown(200, function() {
            initPriceSlider();
            initScrollFades();
          });
        } else {
          $title.addClass('closed');
          $content.stop(true, true).slideUp(200, function() {
            initScrollFades();
          });
        }
      });

    // Custom Price text input changes
    $(document).on('change', '.dakhl-custom-min-price', function() {
      var val = $(this).val().replace(/[^\d]/g, '');
      var $widget = $(this).closest('.widget_price_filter, .is-price-filter');
      var $minInput = $widget.find('#min_price');
      if ($minInput.length && val) {
        $minInput.val(val);
        var $slider = $widget.find('.price_slider');
        if ($slider.hasClass('ui-slider')) {
          try { $slider.slider('values', 0, parseFloat(val)); } catch(e) {}
        }
        try {
          var currentUrl = new URL(window.location.href);
          currentUrl.searchParams.set('min_price', val);
          currentUrl.searchParams.delete('paged');
          currentUrl.searchParams.delete('dakhl_ajax_products');
          performShopAjaxFilter(currentUrl.toString());
        } catch(e) {
          var $form = $widget.find('form');
          if ($form.length) {
            var formUrl = $form.attr('action') || window.location.href;
            performShopAjaxFilter(formUrl + (formUrl.indexOf('?') > -1 ? '&' : '?') + $form.serialize());
          }
        }
      }
    });

    $(document).on('change', '.dakhl-custom-max-price', function() {
      var val = $(this).val().replace(/[^\d]/g, '');
      var $widget = $(this).closest('.widget_price_filter, .is-price-filter');
      var $maxInput = $widget.find('#max_price');
      if ($maxInput.length && val) {
        $maxInput.val(val);
        var $slider = $widget.find('.price_slider');
        if ($slider.hasClass('ui-slider')) {
          try { $slider.slider('values', 1, parseFloat(val)); } catch(e) {}
        }
        try {
          var currentUrl = new URL(window.location.href);
          currentUrl.searchParams.set('max_price', val);
          currentUrl.searchParams.delete('paged');
          currentUrl.searchParams.delete('dakhl_ajax_products');
          performShopAjaxFilter(currentUrl.toString());
        } catch(e) {
          var $form = $widget.find('form');
          if ($form.length) {
            var formUrl = $form.attr('action') || window.location.href;
            performShopAjaxFilter(formUrl + (formUrl.indexOf('?') > -1 ? '&' : '?') + $form.serialize());
          }
        }
      }
    });

    // 1. In-Stock Switch Toggle
    $(document).on('click', '.dakhl-instock-toggle', function(e) {
      e.preventDefault();
      var $toggle = $(this);
      try {
        var currentUrl = new URL(window.location.href);
        currentUrl.searchParams.delete('paged');
        currentUrl.searchParams.delete('dakhl_ajax_products');
        
        var isCurrentlyActive = $toggle.hasClass('active') || currentUrl.searchParams.get('instock_filter') === '1';
        if (isCurrentlyActive) {
          $toggle.removeClass('active');
          currentUrl.searchParams.delete('instock_filter');
        } else {
          $toggle.addClass('active');
          currentUrl.searchParams.set('instock_filter', '1');
        }
        performShopAjaxFilter(currentUrl.toString());
      } catch (err) {
        var href = $toggle.attr('href');
        if (href) {
          $toggle.toggleClass('active');
          performShopAjaxFilter(href);
        }
      }
    });

    // 2. Layered Nav / Attribute Filter Links
    $(document).on('click', '.woocommerce-widget-layered-nav-list a, .widget_layered_nav a, .widget_product_categories a, .dakhl-cat-main-trigger a', function(e) {
      var href = $(this).attr('href');
      if (href && href.indexOf('#') === -1 && href.indexOf('javascript:') === -1) {
        e.preventDefault();
        try {
          var currentUrl = new URL(window.location.href);
          var targetUrl = new URL(href, window.location.origin);
          if (currentUrl.searchParams.get('instock_filter') === '1' || $('.dakhl-instock-toggle.active').length) {
            targetUrl.searchParams.set('instock_filter', '1');
          }
          performShopAjaxFilter(targetUrl.toString());
        } catch (err) {
          performShopAjaxFilter(href);
        }
      }
    });

    // 3. Active Filter Chips & Clear Buttons
    $(document).on('click', '.dakhl-active-filters-wrap a, .dakhl-active-filter-item a, .dakhl-clear-all-filters-btn, .woocommerce-widget-layered-nav-filter a, .dakhl-instock-active-filter a', function(e) {
      var href = $(this).attr('href');
      if (href && href.indexOf('#') === -1) {
        e.preventDefault();
        performShopAjaxFilter(href);
      }
    });

    // 4. Pagination Links
    $(document).on('click', '.woocommerce-pagination a, .dakhl-pagination a', function(e) {
      var href = $(this).attr('href');
      if (href && href.indexOf('#') === -1) {
        e.preventDefault();
        performShopAjaxFilter(href);
      }
    });

    // 5. Sorting Options
    $(document).on('click', '.dakhl-sort-option', function(e) {
      e.preventDefault();
      var sortValue = $(this).data('sort');
      if (sortValue) {
        var currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set('orderby', sortValue);
        currentUrl.searchParams.delete('paged');
        currentUrl.searchParams.delete('dakhl_ajax_products');
        performShopAjaxFilter(currentUrl.toString());
      }
    });

    // 6. Handle Browser Back / Forward buttons
    window.addEventListener('popstate', function(e) {
      if (e.state && e.state.dakhl_shop_url) {
        performShopAjaxFilter(e.state.dakhl_shop_url, false);
      } else if ($('.dakhl-shop-main').length) {
        performShopAjaxFilter(window.location.href, false);
      }
    });
  });

  $(window).on('load', bootShopScripts);
  if (document.readyState === 'interactive' || document.readyState === 'complete') {
    bootShopScripts();
  }

})(jQuery);


/**
 * Dakhl Theme - Product Price History Chart
 * High-performance, Persian localized, Chart.js powered modal
 */
(function($) {
    'use strict';

    var priceChart = null;
    var currentProductId = null;
    var currentVariationId = 0;
    var currentRange = '30d';

    var $modal = null;
    var $dialog = null;
    var $canvas = null;
    var $loading = null;
    var $empty = null;

    // iOS Touch Drag Tracking Variables
    var touchStartY = 0;
    var touchStartX = 0;
    var touchCurrentY = 0;
    var touchStartTime = 0;
    var isDragging = false;
    var dragTouchTarget = null;
    var hasMoved = false;

    // Helper: Convert English digits to Persian
    function toPersianDigits(str) {
        if (str === null || str === undefined) return '';
        var id = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return String(str).replace(/[0-9]/g, function(w) {
            return id[+w];
        });
    }

    // Helper: Format Number with commas and Persian digits
    function formatPriceFa(num) {
        if (!num && num !== 0) return '---';
        var parts = Math.round(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        return toPersianDigits(parts);
    }

    // Helper: Convert Hex color to RGBA
    function hexToRgba(hex, alpha) {
        if (!hex) return 'rgba(2, 132, 199, ' + alpha + ')';
        hex = hex.replace('#', '').trim();
        if (hex.length === 3) {
            hex = hex[0] + hex[0] + hex[1] + hex[1] + hex[2] + hex[2];
        }
        var num = parseInt(hex, 16);
        if (isNaN(num)) return 'rgba(2, 132, 199, ' + alpha + ')';
        var r = (num >> 16) & 255;
        var g = (num >> 8) & 255;
        var b = num & 255;
        return 'rgba(' + r + ', ' + g + ', ' + b + ', ' + alpha + ')';
    }

    function init() {
        $modal = $('#dakhl-price-history-modal');
        if (!$modal.length) return;

        $dialog = $modal.find('.dakhl-ph-dialog');
        $canvas = $('#dakhlPriceChartCanvas');
        $loading = $modal.find('.dakhl-ph-loading');
        $empty = $modal.find('.dakhl-ph-empty');

        // Bind Trigger Buttons (Desktop & Mobile)
        $(document).on('click', '.dakhl-price-history-trigger-btn', function(e) {
            e.preventDefault();
            var btn = $(this);
            var prodId = btn.attr('data-product-id') || (window.dakhlPriceHistoryData ? window.dakhlPriceHistoryData.product_id : 0);
            var varId = btn.attr('data-variation-id') || 0;

            openModal(prodId, varId);
        });

        // Close Modal Events
        $modal.on('click', '.dakhl-ph-close, .dakhl-ph-backdrop', function(e) {
            e.preventDefault();
            closeModal();
        });

        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' && $modal.hasClass('is-active')) {
                closeModal();
            }
        });

        var dialogEl = $dialog[0];

        // Toggle between half-screen and expanded on handle bar or header click
        $modal.on('click', '.dakhl-ph-handle-bar, .dakhl-ph-header', function(e) {
            if ($(window).width() > 768) return;
            if (hasMoved) {
                hasMoved = false;
                return;
            }
            if ($(e.target).closest('.dakhl-ph-close, button, a').length) return;
            e.preventDefault();
            $dialog.toggleClass('is-expanded');
        });

        // 1:1 Real-time Touch Dragging for Mobile Bottom Sheet (Half State <-> Expanded State)
        var baseTranslateY = 0;

        if (dialogEl) {
            dialogEl.addEventListener('touchstart', function(e) {
                if ($(window).width() > 768) return;
                if ($(e.target).closest('button, a, input, select, textarea').length) return;
                var touch = e.touches ? e.touches[0] : e;
                touchStartY = touch.clientY;
                touchStartX = touch.clientX;
                touchCurrentY = touch.clientY;
                touchStartTime = Date.now();
                dragTouchTarget = e.target;
                isDragging = false;
                hasMoved = false;

                var isExpanded = $dialog.hasClass('is-expanded');
                var halfOffsetPx = window.innerHeight * 0.32;
                baseTranslateY = isExpanded ? 0 : halfOffsetPx;
            }, { passive: true });
        }

        document.addEventListener('touchmove', function(e) {
            if (!touchStartY || $(window).width() > 768) return;
            if (!$modal.hasClass('is-active')) return;

            var touch = e.touches ? e.touches[0] : e;
            touchCurrentY = touch.clientY;
            var deltaY = touchCurrentY - touchStartY;
            var deltaX = touch.clientX - touchStartX;

            if (!isDragging) {
                // Ignore small tap jitter (< 6px)
                if (Math.abs(deltaY) < 6) return;
                // Gesture must be vertical
                if (Math.abs(deltaY) <= Math.abs(deltaX)) return;

                var $target = $(dragTouchTarget);
                var isHandleOrHeader = $target.closest('.dakhl-ph-handle-bar, .dakhl-ph-header').length > 0;
                var $body = $target.closest('.dakhl-ph-body');
                var isExpanded = $dialog.hasClass('is-expanded');

                if (isHandleOrHeader) {
                    isDragging = true;
                } else if (!isExpanded) {
                    // In Half State: any vertical drag moves the entire card together with content!
                    isDragging = true;
                } else if (isExpanded && $body.length) {
                    // In Expanded State: pull down at top moves the card down
                    if ($body.scrollTop() <= 2 && deltaY > 0) {
                        isDragging = true;
                    }
                }

                if (isDragging) {
                    $dialog.addClass('is-dragging');
                }
            }

            if (isDragging) {
                hasMoved = true;
                var currentTranslateY = baseTranslateY + deltaY;

                // When pulling above the top, add rubber-band damping
                if (currentTranslateY < 0) {
                    currentTranslateY = currentTranslateY * 0.25;
                }

                if (dialogEl) {
                    dialogEl.style.setProperty('transform', 'translateY(' + currentTranslateY + 'px)', 'important');
                }
                if (e.cancelable) {
                    e.preventDefault();
                }
            }
        }, { passive: false });

        var handleTouchEnd = function(e) {
            if (!touchStartY) return;

            if (isDragging) {
                isDragging = false;
                $dialog.removeClass('is-dragging');

                if (dialogEl) {
                    void dialogEl.offsetHeight;
                    dialogEl.style.removeProperty('transform');
                }

                var deltaY = touchCurrentY - touchStartY;
                var elapsed = Math.max(1, Date.now() - touchStartTime);
                var velocity = deltaY / elapsed; // px/ms
                var isCurrentlyExpanded = $dialog.hasClass('is-expanded');

                if (!isCurrentlyExpanded) {
                    // In Half State: Dragged UP -> expand to full screen
                    if (deltaY < -35 || velocity < -0.3) {
                        $dialog.addClass('is-expanded');
                    }
                    // Dragged DOWN -> close modal
                    else if (deltaY > 50 || velocity > 0.35) {
                        closeModal();
                    }
                } else {
                    // In Expanded State: Dragged DOWN strongly -> close modal
                    if (deltaY > 160 || velocity > 0.65) {
                        closeModal();
                    }
                    // Dragged DOWN moderately -> collapse back to half-screen
                    else if (deltaY > 40 || velocity > 0.3) {
                        $dialog.removeClass('is-expanded');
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

        // Prevent background scroll when touching backdrop
        $modal.on('touchmove', '.dakhl-ph-backdrop', function(e) {
            if (e.cancelable) e.preventDefault();
        });

        // Range Filter Tabs
        $modal.on('click', '.dakhl-ph-range-btn', function(e) {
            e.preventDefault();
            var $btn = $(this);
            if ($btn.hasClass('active')) return;

            $modal.find('.dakhl-ph-range-btn').removeClass('active');
            $btn.addClass('active');

            currentRange = $btn.data('range') || '30d';
            fetchAndRender(currentProductId, currentVariationId, currentRange);
        });

        // Listen for WooCommerce Variation changes
        $('form.variations_form').on('found_variation', function(event, variation) {
            if (variation && variation.variation_id) {
                currentVariationId = variation.variation_id;
                $('.dakhl-price-history-trigger-btn').attr('data-variation-id', variation.variation_id);

                // If modal is currently open, dynamically update chart
                if ($modal.hasClass('is-active')) {
                    fetchAndRender(currentProductId, currentVariationId, currentRange);
                }
            }
        });

        $('form.variations_form').on('reset_data', function() {
            currentVariationId = 0;
            $('.dakhl-price-history-trigger-btn').attr('data-variation-id', '0');
            if ($modal.hasClass('is-active')) {
                fetchAndRender(currentProductId, 0, currentRange);
            }
        });

        // Direct deep-link support: #price-history or ?open_ph=1
        if (window.location.hash === '#price-history' || window.location.search.indexOf('open_ph=1') !== -1) {
            setTimeout(function() {
                var prodId = (window.dakhlPriceHistoryData ? window.dakhlPriceHistoryData.product_id : 0);
                if (prodId) {
                    openModal(prodId, 0);
                }
            }, 300);
        }
    }

    function lockBodyScroll() {
        var scrollbarWidth = window.innerWidth - document.documentElement.clientWidth;
        if (scrollbarWidth > 0) {
            $('body').css('padding-right', scrollbarWidth + 'px');
        }
        $('body').addClass('dakhl-ph-modal-open dakhl-modal-open dakhl-sg-modal-open');
    }

    function unlockBodyScroll() {
        $('body').removeClass('dakhl-ph-modal-open dakhl-modal-open dakhl-sg-modal-open').css('padding-right', '');
    }

    function openModal(productId, variationId) {
        currentProductId = productId;
        currentVariationId = variationId || 0;
        currentRange = '30d';

        $modal.find('.dakhl-ph-range-btn').removeClass('active');
        $modal.find('.dakhl-ph-range-btn[data-range="30d"]').addClass('active');

        // Reset stats display
        $modal.find('.dakhl-ph-lowest-val, .dakhl-ph-highest-val, .dakhl-ph-current-val').text('---');
        $modal.find('.dakhl-ph-lowest-date, .dakhl-ph-highest-date').text('');

        // Reset iOS Sheet State
        if ($dialog && $dialog.length) {
            $dialog.removeClass('is-dragging is-expanded');
            if ($dialog[0]) {
                $dialog[0].style.removeProperty('transform');
            }
        }

        $modal.css('display', 'flex').addClass('is-active');
        lockBodyScroll();

        fetchAndRender(currentProductId, currentVariationId, currentRange);
    }

    function closeModal() {
        $modal.removeClass('is-active');
        unlockBodyScroll();
        if ($dialog && $dialog.length) {
            $dialog.removeClass('is-dragging is-expanded');
            if ($dialog[0]) {
                $dialog[0].style.removeProperty('transform');
            }
        }
        setTimeout(function() {
            if (!$modal.hasClass('is-active')) {
                $modal.css('display', 'none');
            }
        }, 400);
    }

    function fetchAndRender(productId, variationId, range) {
        if (!window.dakhlPriceHistoryData) return;

        $loading.show();
        $empty.hide();
        $canvas.css('opacity', '0.2');

        $.ajax({
            url: window.dakhlPriceHistoryData.ajax_url,
            type: 'GET',
            dataType: 'json',
            data: {
                action: 'dakhl_get_price_history',
                nonce: window.dakhlPriceHistoryData.nonce,
                product_id: productId,
                variation_id: variationId,
                range: range
            },
            success: function(res) {
                $loading.hide();
                $canvas.css('opacity', '1');

                if (res.success && res.data) {
                    renderStats(res.data);
                    renderChart(res.data);
                } else {
                    $empty.show();
                    destroyChart();
                }
            },
            error: function() {
                $loading.hide();
                $empty.show();
                destroyChart();
            }
        });
    }

    function renderStats(data) {
        if (data.title) {
            $modal.find('.dakhl-ph-product-name').text(data.title);
        }

        $modal.find('.dakhl-ph-lowest-val').text(data.min_formatted || '---');
        $modal.find('.dakhl-ph-lowest-date').text(data.min_date ? '(' + data.min_date + ')' : '');

        $modal.find('.dakhl-ph-highest-val').text(data.max_formatted || '---');
        $modal.find('.dakhl-ph-highest-date').text(data.max_date ? '(' + data.max_date + ')' : '');

        $modal.find('.dakhl-ph-current-val').text(data.current_formatted || '---');

        var $currCard = $modal.find('.dakhl-ph-stat-current');
        if (data.is_stable) {
            $currCard.find('.dakhl-ph-stat-status').text('قیمت ثابت و پایدار');
        } else {
            $currCard.find('.dakhl-ph-stat-status').text('دارای نوسان در دوره');
        }
    }

    function renderChart(data) {
        if (typeof Chart === 'undefined') {
            console.warn('Chart.js is not loaded.');
            return;
        }

        destroyChart();

        if (!data.points || data.points.length === 0) {
            $empty.show();
            return;
        }

        var ctx = $canvas[0].getContext('2d');

        // Dynamically read theme accent color
        var accentColor = '#0284c7';
        if ($modal && $modal.length) {
            accentColor = getComputedStyle(document.documentElement).getPropertyValue('--dakhl-ph-accent').trim() || '#0284c7';
        }

        // Create gradient fill under line matching theme accent
        var gradient = ctx.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, hexToRgba(accentColor, 0.28));
        gradient.addColorStop(1, hexToRgba(accentColor, 0.01));

        var labels = [];
        var values = [];
        var tooltipsData = [];

        data.points.forEach(function(pt) {
            labels.push(pt.date);
            values.push(pt.price);
            tooltipsData.push(pt);
        });

        // Determine min and max with pleasant padding
        var minVal = Math.min.apply(null, values);
        var maxVal = Math.max.apply(null, values);
        var padding = (maxVal - minVal) * 0.15;
        if (padding === 0) {
            padding = minVal * 0.1;
        }
        var suggestedMin = Math.max(0, minVal - padding);
        var suggestedMax = maxVal + padding;

        priceChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'قیمت کالا',
                    data: values,
                    borderColor: accentColor,
                    borderWidth: 2.8,
                    backgroundColor: gradient,
                    fill: true,
                    tension: 0.3,
                    cubicInterpolationMode: 'monotone',
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: accentColor,
                    pointBorderWidth: 2.5,
                    pointRadius: values.length <= 15 ? 4.5 : 2.5,
                    pointHoverRadius: 6.5,
                    pointHoverBackgroundColor: accentColor,
                    pointHoverBorderColor: '#ffffff',
                    pointHoverBorderWidth: 2.5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                locale: 'fa-IR',
                layout: {
                    padding: {
                        top: 20,
                        bottom: 10,
                        right: 15,
                        left: 15
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        rtl: true,
                        textDirection: 'rtl',
                        backgroundColor: 'rgba(15, 23, 42, 0.92)',
                        titleFont: {
                            family: 'Vazirmatn, system-ui, -apple-system, sans-serif',
                            size: 12,
                            weight: '600'
                        },
                        bodyFont: {
                            family: 'Vazirmatn, system-ui, -apple-system, sans-serif',
                            size: 13,
                            weight: 'bold'
                        },
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: false,
                        callbacks: {
                            title: function(items) {
                                if (!items.length) return '';
                                var idx = items[0].dataIndex;
                                return tooltipsData[idx] ? tooltipsData[idx].readable_date : items[0].label;
                            },
                            label: function(context) {
                                var val = context.parsed.y;
                                return 'قیمت: ' + formatPriceFa(val) + ' تومان';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: {
                                family: 'Vazirmatn, system-ui, sans-serif',
                                size: 11
                            },
                            color: '#64748b',
                            callback: function(val, index) {
                                var label = labels[index] || '';
                                return toPersianDigits(label);
                            },
                            maxRotation: 0,
                            autoSkip: true,
                            maxTicksLimit: 7
                        }
                    },
                    y: {
                        position: 'right',
                        suggestedMin: suggestedMin,
                        suggestedMax: suggestedMax,
                        grid: {
                            color: 'rgba(226, 232, 240, 0.7)',
                            drawBorder: false
                        },
                        ticks: {
                            font: {
                                family: 'Vazirmatn, system-ui, sans-serif',
                                size: 11
                            },
                            color: '#64748b',
                            callback: function(val) {
                                return formatPriceFa(val);
                            },
                            maxTicksLimit: 6
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index'
                }
            }
        });
    }

    function destroyChart() {
        if (priceChart) {
            priceChart.destroy();
            priceChart = null;
        }
    }

    $(document).ready(init);

})(jQuery);

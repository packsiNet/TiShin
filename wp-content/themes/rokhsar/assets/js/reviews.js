jQuery(document).ready(function($) {
    // Helpful Vote AJAX
    $('.dakhl-vote-btn').on('click', function(e) {
        e.preventDefault();
        
        var $btn = $(this);
        var $container = $btn.closest('.dakhl-helpful-vote');
        var comment_id = $container.data('comment-id');
        var vote_type = $btn.data('type');
        
        if ($btn.hasClass('loading')) {
            return;
        }
        
        $btn.addClass('loading');
        
        $.ajax({
            url: dakhl_reviews_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'dakhl_helpful_vote',
                nonce: dakhl_reviews_ajax.nonce,
                comment_id: comment_id,
                vote_type: vote_type
            },
            success: function(response) {
                $btn.removeClass('loading');
                if (response.success) {
                    if (response.data.voted) {
                        $btn.addClass('voted');
                    } else {
                        $btn.removeClass('voted');
                    }
                    var persianDigits = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
                    var fa_count = response.data.new_count.toString().replace(/\d/g, function(d) { return persianDigits[d]; });
                    $btn.find('.dakhl-vote-count').text(fa_count);
                } else {
                    alert(response.data.message);
                }
            },
            error: function() {
                $btn.removeClass('loading');
                alert('خطایی رخ داد. لطفا دوباره تلاش کنید.');
            }
        });
    });

    // Review Form Modal Open / Close Logic
    function openReviewModal(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        var $modal = $('#dakhl-review-form-modal');
        if (!$modal.length) return;
        
        if ($modal[0].parentNode !== document.body) {
            document.body.appendChild($modal[0]);
        }
        
        $('#dakhlFullReviewsModal').removeClass('active');
        $modal.addClass('active');
        $('body').addClass('dakhl-ph-modal-open');
        $('#review_form p.stars, .comment-form-rating p.stars, .dakhl-rating-card p.stars, p.stars').remove();
    }

    function closeReviewModal(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        var $modal = $('#dakhl-review-form-modal');
        if (!$modal.length) return;
        $modal.removeClass('active');
        $modal.find('.dakhl-unified-modal-content, .dakhl-review-form-content').css('transform', '');
        
        if (!$('.dakhl-unified-modal-overlay.active, .dakhl-modal.active').length) {
            $('body').removeClass('dakhl-ph-modal-open').css('padding-right', '');
        }
    }

    $(document).on('click', '.dakhl-add-review-btn, .dakhl-open-write-review-modal, #dakhlMobileWriteReviewBtn, .dakhl-empty-pill-write-btn, .dakhl-empty-state-btn', openReviewModal);
    $(document).on('click', '.dakhl-review-form-close', closeReviewModal);
    $(document).on('click', '#dakhl-review-form-modal', function(e) {
        if (e.target === this || $(e.target).hasClass('dakhl-modal-overlay') || $(e.target).hasClass('dakhl-unified-modal-overlay')) {
            closeReviewModal(e);
        }
    });

    // Remove WooCommerce default injected stars if present
    $('#review_form p.stars, .comment-form-rating p.stars, .dakhl-rating-card p.stars, p.stars').remove();

    // Interactive Star Rating Logic (Delegated)
    var starLabels = {
        1: 'خیلی بد',
        2: 'ضعیف',
        3: 'معمولی',
        4: 'خوب',
        5: 'عالی'
    };

    function updateRatingStatus(val) {
        var $status = $('#dakhl-rating-status');
        if (!$status.length) return;
        if (val && starLabels[val]) {
            $status.text(starLabels[val] + ' ⭐').addClass('is-rated');
        } else {
            var currentVal = $('#rating').val();
            if (currentVal && starLabels[currentVal]) {
                $status.text(starLabels[currentVal] + ' ⭐').addClass('is-rated');
            } else {
                $status.text('انتخاب کنید').removeClass('is-rated');
            }
        }
    }

    $(document).on('mouseenter', '.dakhl-star-select', function() {
        var val = $(this).data('val');
        var $stars = $(this).closest('.dakhl-interactive-stars').find('.dakhl-star-select');
        $stars.each(function() {
            var starVal = $(this).data('val');
            $(this).toggleClass('hover', starVal <= val);
        });
        updateRatingStatus(val);
    });
    
    $(document).on('mouseleave', '.dakhl-interactive-stars', function() {
        $(this).find('.dakhl-star-select').removeClass('hover');
        updateRatingStatus(null);
    });
    
    $(document).on('click', '.dakhl-star-select', function() {
        var val = $(this).data('val');
        $('#rating').val(val).trigger('change');
        var $stars = $(this).closest('.dakhl-interactive-stars').find('.dakhl-star-select');
        $stars.each(function() {
            var starVal = $(this).data('val');
            $(this).toggleClass('active', starVal <= val);
        });
        updateRatingStatus(val);
    });


    // File Upload Preview
    $(document).on('change', '#review_images', function() {
        var $preview = $('#dakhl-file-upload-preview');
        $preview.empty();
        var files = this.files;
        
        if (files && files.length > 0) {
            var countFa = files.length.toString().replace(/\d/g, function(d) {
                return ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'][d];
            });
            $('.dakhl-upload-title').text(countFa + ' تصویر انتخاب شد');
            $('.dakhl-upload-hint').text('برای تغییر یا افزودن مجدد لمس کنید');
            $('.dakhl-file-upload-label').addClass('has-files');

            $.each(files, function(i, file) {
                if (file.type.match('image.*')) {
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        $preview.append('<div class="dakhl-preview-thumb"><img src="' + e.target.result + '" alt="پیش‌نمایش"></div>');
                    };
                    reader.readAsDataURL(file);
                }
            });
        } else {
            $('.dakhl-upload-title').text('افزودن تصویر محصول');
            $('.dakhl-upload-hint').text('اختیاری - حداکثر ۵ تصویر (JPG یا PNG)');
            $('.dakhl-file-upload-label').removeClass('has-files');
        }
    });

    // Buyer Image Modal Logic
    var $modal = $('#dakhl-buyer-image-modal');
    if ($modal.length) {
        var currentIndex = 0;
        var isDragging = false;
        var $currentTriggers = $('.dakhl-buyer-img-trigger');

        function toFaDigits(str) {
            if (str === null || str === undefined) return '';
            var persianDigits = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
            return str.toString().replace(/\d/g, function(d) { return persianDigits[d]; });
        }

        function getActiveTriggers($fromEl) {
            if ($fromEl && $fromEl.length) {
                var $list = $fromEl.closest('.dakhl-buyer-images-list');
                if ($list && $list.length) {
                    var $found = $list.find('.dakhl-buyer-img-trigger');
                    if ($found.length) return $found;
                }
            }
            var $primary = $('#reviews .dakhl-buyer-images-showcase:not(#dakhlModalReviewsContainer *) .dakhl-buyer-img-trigger');
            if ($primary.length) return $primary;
            return $('.dakhl-buyer-img-trigger');
        }

        var $mainImg = $('#dakhl-modal-main-img');
        var $imgWrap = $('.dakhl-buyer-modal-image-wrap');

        function updateModal(index, $scopeTriggers, slideDirection) {
            if ($scopeTriggers && $scopeTriggers.length) {
                $currentTriggers = $scopeTriggers;
            } else if (!$currentTriggers || !$currentTriggers.length) {
                $currentTriggers = getActiveTriggers();
            }
            if (!$currentTriggers.length || index < 0 || index >= $currentTriggers.length) return;
            
            var $trigger = $($currentTriggers[index]);
            var author = $trigger.data('author') || '';
            var date = $trigger.data('date') || '';
            var badge = $trigger.data('badge') || 'خریدار';
            var content = $trigger.data('content') || '';
            var upvotes = ($trigger.data('upvotes') || 0).toString();
            var commentId = $trigger.data('comment-id');
            var imgSrc = $trigger.data('full-img') || $trigger.attr('data-full-img') || $trigger.attr('href');

            // Slide visual transition for image (RTL: next slides out right, enters from left)
            if (slideDirection) {
                var outX = slideDirection === 'next' ? 80 : -80;
                var inX = slideDirection === 'next' ? -80 : 80;
                $mainImg.css({
                    'transition': 'transform 0.18s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.18s ease',
                    'transform': 'translateX(' + outX + 'px)',
                    'opacity': '0.1'
                });
            } else {
                $mainImg.css({
                    'transition': 'none',
                    'transform': 'translateX(0)',
                    'opacity': '0.8'
                });
            }

            var img = new Image();
            img.onload = function() {
                $mainImg.attr('src', imgSrc);
                if (slideDirection) {
                    $mainImg.css({
                        'transition': 'none',
                        'transform': 'translateX(' + inX + 'px)',
                        'opacity': '0.1'
                    });
                    void $mainImg[0].offsetWidth; // trigger reflow
                    $mainImg.css({
                        'transition': 'transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.22s ease',
                        'transform': 'translateX(0)',
                        'opacity': '1'
                    });
                } else {
                    $mainImg.css({
                        'transition': 'opacity 0.22s ease',
                        'transform': 'translateX(0)',
                        'opacity': '1'
                    });
                }
                $imgWrap.removeClass('is-loading');
            };
            img.src = imgSrc;

            // Details
            $('#dakhl-modal-author').text(author);
            var initial = author ? author.trim().charAt(0) : 'ک';
            $('#dakhl-modal-avatar').text(initial);

            $('#dakhl-modal-date').text(date);
            $('#dakhl-modal-badge')
                .text(badge)
                .removeClass('dakhl-buyer-badge dakhl-guest-badge')
                .addClass(badge === 'خریدار' ? 'dakhl-buyer-badge' : 'dakhl-guest-badge');

            $('#dakhl-modal-content').text(content);
            $('#dakhl-modal-upvotes').text(toFaDigits(upvotes));

            // Set comment ID for vote
            $('#dakhl-modal-helpful-vote-container').data('comment-id', commentId);

            // Counter
            var total = $currentTriggers.length;
            $('#dakhl-buyer-modal-counter').text(toFaDigits(index + 1) + ' از ' + toFaDigits(total));

            // Bounds checking & button states
            var isFirst = index <= 0;
            var isLast = index >= total - 1;

            $('#dakhl-modal-prev, #dakhl-buyer-image-prev')
                .prop('disabled', isFirst)
                .toggleClass('is-disabled', isFirst);

            $('#dakhl-modal-next, #dakhl-buyer-image-next')
                .prop('disabled', isLast)
                .toggleClass('is-disabled', isLast);
        }

        function goToPrev() {
            if (currentIndex > 0) {
                currentIndex--;
                updateModal(currentIndex, $currentTriggers, 'prev');
            }
        }

        function goToNext() {
            if (currentIndex < $currentTriggers.length - 1) {
                currentIndex++;
                updateModal(currentIndex, $currentTriggers, 'next');
            }
        }

        var savedBuyerScrollY = 0;

        function openBuyerModal(index, $triggers) {
            savedBuyerScrollY = window.pageYOffset || document.documentElement.scrollTop || document.body.scrollTop || 0;
            currentIndex = index >= 0 ? index : 0;
            updateModal(currentIndex, $triggers);
            $modal.find('.dakhl-buyer-modal-content').css('transform', '');
            $modal.addClass('active');
            
            // Safe scroll lock without resetting scroll position
            $('body').addClass('dakhl-modal-open dakhl-ph-modal-open');
            
            // Re-verify scroll hasn't jumped
            setTimeout(function() {
                var currentScroll = window.pageYOffset || document.documentElement.scrollTop || document.body.scrollTop || 0;
                if (savedBuyerScrollY > 0 && currentScroll === 0) {
                    window.scrollTo(0, savedBuyerScrollY);
                }
            }, 10);
        }

        function closeBuyerModal() {
            $modal.removeClass('active');
            $modal.find('.dakhl-buyer-modal-content').css('transform', '');
            // Sheet on sheet: only remove dakhl-modal-open from body if no parent modal is active
            var isParentModalActive = $('#dakhlFullReviewsModal').hasClass('active') ||
                                     $('#dakhlSingleReviewModal').hasClass('active') ||
                                     $('#dakhl-review-form-modal').hasClass('active');
            if (!isParentModalActive) {
                $('body').removeClass('dakhl-modal-open dakhl-ph-modal-open');
                $('html, body').removeClass('dakhl-modal-open');
                if (savedBuyerScrollY > 0) {
                    window.scrollTo(0, savedBuyerScrollY);
                }
            }
        }

        // Desktop Slider Controls & Smooth Drag for Buyer Images Thumbnails List
        var isListDragging = false;
        var listStartX = 0;
        var listInitialScroll = 0;
        var hasListMoved = false;

        $(document).on('mousedown', '.dakhl-buyer-images-list', function(e) {
            if (e.which !== 1) return;
            isListDragging = true;
            listStartX = e.pageX;
            listInitialScroll = this.scrollLeft;
            hasListMoved = false;
            $(this).addClass('is-dragging');
        });

        $(document).on('mousemove', function(e) {
            if (!isListDragging) return;
            var delta = e.pageX - listStartX;
            if (Math.abs(delta) > 4) {
                hasListMoved = true;
                isDragging = true;
            }
            if (hasListMoved) {
                var $activeList = $('.dakhl-buyer-images-list.is-dragging');
                if ($activeList.length) {
                    $activeList[0].scrollLeft = listInitialScroll - delta;
                }
            }
        });

        $(document).on('mouseup', function(e) {
            if (!isListDragging) return;
            isListDragging = false;
            $('.dakhl-buyer-images-list').removeClass('is-dragging');
            if (hasListMoved) {
                setTimeout(function() {
                    isDragging = false;
                }, 50);
            } else {
                isDragging = false;
            }
        });

        // Mouse wheel horizontal scroll on thumbnails
        $(document).on('wheel', '.dakhl-buyer-images-list', function(e) {
            if (this.scrollWidth > this.clientWidth) {
                var delta = e.originalEvent.deltaY || e.originalEvent.deltaX;
                if (Math.abs(delta) > 0) {
                    e.preventDefault();
                    this.scrollBy({ left: delta, behavior: 'auto' });
                }
            }
        });

        // Desktop Slider Navigation Arrows for Thumbnails
        $(document).on('click', '.dakhl-buyer-images-nav-next', function(e) {
            e.preventDefault();
            var $list = $(this).closest('.dakhl-buyer-images-showcase').find('.dakhl-buyer-images-list');
            if ($list.length) {
                $list[0].scrollBy({ left: -220, behavior: 'smooth' });
            }
        });

        $(document).on('click', '.dakhl-buyer-images-nav-prev', function(e) {
            e.preventDefault();
            var $list = $(this).closest('.dakhl-buyer-images-showcase').find('.dakhl-buyer-images-list');
            if ($list.length) {
                $list[0].scrollBy({ left: 220, behavior: 'smooth' });
            }
        });

        // Open modal on image click (both page and inside full reviews drawer)
        $(document).on('click', '.dakhl-buyer-img-trigger', function(e) {
            e.preventDefault();
            e.stopPropagation();
            if (isDragging) {
                return;
            }
            var $triggers = getActiveTriggers($(this));
            var idx = $triggers.index(this);
            openBuyerModal(idx, $triggers);
        });

        // Close modal
        $(document).on('click', '#dakhl-buyer-image-modal .dakhl-modal-close, #dakhl-buyer-image-modal .dakhl-modal-overlay', function(e) {
            e.preventDefault();
            closeBuyerModal();
        });

        // Prevent background touch scrolling on modal overlay
        $(document).on('touchmove', '#dakhl-buyer-image-modal .dakhl-modal-overlay', function(e) {
            e.preventDefault();
        });

        $(document).on('click', '#dakhl-modal-prev, #dakhl-buyer-image-prev', function(e) {
            e.preventDefault();
            goToPrev();
        });

        $(document).on('click', '#dakhl-modal-next, #dakhl-buyer-image-next', function(e) {
            e.preventDefault();
            goToNext();
        });

        // Drag down handle bar / header to dismiss on mobile
        var sheetTouchStartY = 0;
        var sheetTouchCurrentY = 0;
        var $sheetContent = $modal.find('.dakhl-buyer-modal-content');

        $modal.on('touchstart', '.dakhl-unified-modal-handle-bar, .dakhl-buyer-modal-header', function(e) {
            if (window.innerWidth > 768) return;
            var touch = e.originalEvent.touches ? e.originalEvent.touches[0] : (e.touches ? e.touches[0] : e);
            sheetTouchStartY = touch.clientY;
            sheetTouchCurrentY = touch.clientY;
        });

        $modal.on('touchmove', '.dakhl-unified-modal-handle-bar, .dakhl-buyer-modal-header', function(e) {
            if (!sheetTouchStartY || window.innerWidth > 768) return;
            var touch = e.originalEvent.touches ? e.originalEvent.touches[0] : (e.touches ? e.touches[0] : e);
            sheetTouchCurrentY = touch.clientY;
            var deltaY = sheetTouchCurrentY - sheetTouchStartY;
            if (deltaY > 0) {
                $sheetContent.css('transform', 'translateY(' + deltaY + 'px)');
                if (e.cancelable) e.preventDefault();
            }
        });

        $modal.on('touchend touchcancel', '.dakhl-unified-modal-handle-bar, .dakhl-buyer-modal-header', function() {
            if (!sheetTouchStartY || window.innerWidth > 768) return;
            var deltaY = sheetTouchCurrentY - sheetTouchStartY;
            sheetTouchStartY = 0;
            sheetTouchCurrentY = 0;
            if (deltaY > 60) {
                closeBuyerModal();
                setTimeout(function() {
                    $sheetContent.css('transform', '');
                }, 350);
            } else {
                $sheetContent.css('transform', '');
            }
        });

        // Interactive 1:1 Touch & Desktop Mouse Drag for Modal Image (Real Slider feel on both)
        var imgTouchStartX = 0;
        var imgTouchStartY = 0;
        var imgTouchCurrentX = 0;
        var isImgSwiping = false;
        var isMouseDraggingImg = false;

        $modal.on('touchstart', '.dakhl-buyer-modal-image-wrap', function(e) {
            if (e.target.closest('button')) return;
            var touch = e.originalEvent.touches ? e.originalEvent.touches[0] : (e.touches ? e.touches[0] : e);
            imgTouchStartX = touch.clientX;
            imgTouchStartY = touch.clientY;
            imgTouchCurrentX = touch.clientX;
            isImgSwiping = false;
            $mainImg.css('transition', 'none');
        });

        $modal.on('mousedown', '.dakhl-buyer-modal-image-wrap', function(e) {
            if (e.target.closest('button')) return;
            if (e.which !== 1) return;
            isMouseDraggingImg = true;
            imgTouchStartX = e.clientX;
            imgTouchStartY = e.clientY;
            imgTouchCurrentX = e.clientX;
            isImgSwiping = false;
            $mainImg.css('transition', 'none');
            $(this).addClass('is-grabbing');
        });

        $modal.on('touchmove', '.dakhl-buyer-modal-image-wrap', function(e) {
            if (!imgTouchStartX) return;
            var touch = e.originalEvent.touches ? e.originalEvent.touches[0] : (e.touches ? e.touches[0] : e);
            imgTouchCurrentX = touch.clientX;
            var deltaX = imgTouchCurrentX - imgTouchStartX;
            var deltaY = touch.clientY - imgTouchStartY;

            if (!isImgSwiping) {
                if (Math.abs(deltaX) > 6 && Math.abs(deltaX) > Math.abs(deltaY)) {
                    isImgSwiping = true;
                }
            }

            if (isImgSwiping) {
                if (e.cancelable) e.preventDefault(); // lock vertical scroll while swiping image!
                var isAtStart = (currentIndex <= 0 && deltaX < 0);
                var isAtEnd = (currentIndex >= $currentTriggers.length - 1 && deltaX > 0);
                var moveX = (isAtStart || isAtEnd) ? deltaX * 0.25 : deltaX * 0.75;
                $mainImg.css('transform', 'translateX(' + moveX + 'px)');
            }
        });

        $(document).on('mousemove', function(e) {
            if (!isMouseDraggingImg || !$modal.hasClass('active')) return;
            imgTouchCurrentX = e.clientX;
            var deltaX = imgTouchCurrentX - imgTouchStartX;

            if (!isImgSwiping && Math.abs(deltaX) > 4) {
                isImgSwiping = true;
            }

            if (isImgSwiping) {
                e.preventDefault();
                var isAtStart = (currentIndex <= 0 && deltaX < 0);
                var isAtEnd = (currentIndex >= $currentTriggers.length - 1 && deltaX > 0);
                var moveX = (isAtStart || isAtEnd) ? deltaX * 0.25 : deltaX * 0.75;
                $mainImg.css('transform', 'translateX(' + moveX + 'px)');
            }
        });

        function finishImgSwipe() {
            if (!imgTouchStartX) return;
            var deltaX = imgTouchCurrentX - imgTouchStartX;
            imgTouchStartX = 0;

            if (isImgSwiping) {
                isImgSwiping = false;
                // Swiped Right in RTL (pulling next slide from left) -> Next Image
                if (deltaX > 35 && currentIndex < $currentTriggers.length - 1) {
                    goToNext();
                } else if (deltaX < -35 && currentIndex > 0) {
                    // Swiped Left in RTL (pulling prev slide from right) -> Prev Image
                    goToPrev();
                } else {
                    // Reset position smoothly
                    $mainImg.css({
                        'transition': 'transform 0.22s ease',
                        'transform': 'translateX(0)'
                    });
                }
            }
        }

        $modal.on('touchend touchcancel', '.dakhl-buyer-modal-image-wrap', function() {
            finishImgSwipe();
        });

        $(document).on('mouseup', function() {
            if (!isMouseDraggingImg) return;
            isMouseDraggingImg = false;
            $modal.find('.dakhl-buyer-modal-image-wrap').removeClass('is-grabbing');
            finishImgSwipe();
        });

        // Keyboard navigation (RTL: ArrowLeft -> Next, ArrowRight -> Prev)
        $(document).on('keydown', function(e) {
            if (!$modal.hasClass('active')) return;
            if (e.key === 'Escape' || e.keyCode === 27) {
                closeBuyerModal();
            } else if (e.key === 'ArrowLeft' || e.keyCode === 37) {
                goToNext();
            } else if (e.key === 'ArrowRight' || e.keyCode === 39) {
                goToPrev();
            }
        });
    }

    // AJAX Comments Pagination
    $(document).on('click', '#dakhl-comments-wrapper .woocommerce-pagination a', function(e) {
        var href = $(this).attr('href');
        if (href) {
            e.preventDefault();
            
            var $commentsContainer = $('#dakhl-comments-wrapper');
            $commentsContainer.css('opacity', '0.5'); // simple loading state
            
            $('html, body').animate({
                scrollTop: $commentsContainer.offset().top - 100
            }, 300);
            
            $.get(href, function(data) {
                var newHtml = $(data).find('#dakhl-comments-wrapper').html();
                $commentsContainer.html(newHtml);
                $commentsContainer.css('opacity', '1');
            });
        }
    });

    // ==========================================================================
    // Video Reviews Logic (TikTok / Story Style - Optimized)
    // ==========================================================================
    var $vrModal = $('#dakhl-video-review-modal');
    var $vrVideo = $('#dakhl-vr-player');
    var vrVideoEl = $vrVideo[0];
    var $vrProgress = $('.dakhl-vr-progress-filled');
    var $vrProgressBar = $('.dakhl-vr-progress-bar');
    
    function formatVrTime(seconds) {
        if (isNaN(seconds) || seconds < 0) return '۰۰:۰۰';
        var mins = Math.floor(seconds / 60);
        var secs = Math.floor(seconds % 60);
        var formatted = (mins < 10 ? '0' + mins : mins) + ':' + (secs < 10 ? '0' + secs : secs);
        var persianDigits = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        return formatted.replace(/\d/g, function(d) { return persianDigits[d]; });
    }

    function updateVrMuteUI() {
        if (!vrVideoEl) return;
        if (vrVideoEl.muted) {
            $vrModal.find('.dakhl-vr-icon-unmuted').hide();
            $vrModal.find('.dakhl-vr-icon-muted').show();
        } else {
            $vrModal.find('.dakhl-vr-icon-unmuted').show();
            $vrModal.find('.dakhl-vr-icon-muted').hide();
        }
    }

    function toggleVrPlay() {
        if (!vrVideoEl) return;
        if (vrVideoEl.paused) {
            vrVideoEl.play().catch(function() {});
            $vrVideo.parent().removeClass('paused');
        } else {
            vrVideoEl.pause();
            $vrVideo.parent().addClass('paused');
        }
    }

    function closeVrModal() {
        $vrModal.removeClass('active');
        $('body').css('overflow', '');
        $('body').removeClass('dakhl-modal-open');
        if (vrVideoEl) {
            vrVideoEl.pause();
        }
        $vrVideo.attr('src', '');
    }

    // Open Modal
    $(document).on('click', '.dakhl-vr-thumbnail', function() {
        var videoUrl = $(this).data('video-url');
        var videoTitle = $(this).data('video-title');
        var videoDesc = $(this).data('video-desc');
        
        $vrModal.find('.dakhl-vr-modal-title').text(videoTitle || '');
        $vrModal.find('.dakhl-vr-desc-text').text(videoDesc || '');
        $vrModal.find('.dakhl-vr-desc-text').removeClass('expanded');
        $vrModal.find('.dakhl-vr-read-more').show();
        $vrProgress.css('width', '0%');
        $vrModal.find('.dakhl-vr-time-current').text('۰۰:۰۰');
        $vrModal.find('.dakhl-vr-time-total').text('۰۰:۰۰');
        
        // Check if description is long enough to need read more
        setTimeout(function() {
            var descEl = $vrModal.find('.dakhl-vr-desc-text')[0];
            if (descEl && descEl.scrollHeight <= descEl.clientHeight) {
                $vrModal.find('.dakhl-vr-read-more').hide();
            }
        }, 120);

        if (videoUrl) {
            $vrVideo.attr('src', videoUrl);
            $vrModal.addClass('active');
            $('body').css('overflow', 'hidden');
            $('body').addClass('dakhl-modal-open');
            
            if (vrVideoEl) {
                vrVideoEl.currentTime = 0;
                vrVideoEl.muted = false;
                updateVrMuteUI();
                var playPromise = vrVideoEl.play();
                if (playPromise !== undefined) {
                    playPromise.catch(function() {
                        // If autoplay with sound is blocked, fallback to muted autoplay
                        vrVideoEl.muted = true;
                        updateVrMuteUI();
                        vrVideoEl.play().catch(function(){});
                    });
                }
            }
            $vrVideo.parent().removeClass('paused');
        }
    });

    // Close Modal
    $vrModal.on('click', '.dakhl-vr-close, .dakhl-modal-overlay', function(e) {
        e.preventDefault();
        closeVrModal();
    });

    // Mute / Unmute Toggle
    $vrModal.on('click', '.dakhl-vr-mute-toggle', function(e) {
        e.preventDefault();
        e.stopPropagation();
        if (vrVideoEl) {
            vrVideoEl.muted = !vrVideoEl.muted;
            updateVrMuteUI();
        }
    });

    // Toggle Play/Pause on Video Click
    $vrVideo.on('click', function(e) {
        e.stopPropagation();
        toggleVrPlay();
    });

    // Time Update & Progress Bar
    $vrVideo.on('timeupdate', function() {
        if (vrVideoEl && vrVideoEl.duration) {
            var percentage = (vrVideoEl.currentTime / vrVideoEl.duration) * 100;
            $vrProgress.css('width', percentage + '%');
            $vrModal.find('.dakhl-vr-time-current').text(formatVrTime(vrVideoEl.currentTime));
            $vrModal.find('.dakhl-vr-time-total').text(formatVrTime(vrVideoEl.duration));
        }
    });

    $vrVideo.on('loadedmetadata', function() {
        if (vrVideoEl && vrVideoEl.duration) {
            $vrModal.find('.dakhl-vr-time-total').text(formatVrTime(vrVideoEl.duration));
        }
    });

    // Seek Video
    $vrProgressBar.on('click', function(e) {
        e.stopPropagation();
        if (!vrVideoEl || !vrVideoEl.duration) return;
        var rect = this.getBoundingClientRect();
        var x = e.clientX - rect.left;
        var percent = Math.max(0, Math.min(1, x / rect.width));
        vrVideoEl.currentTime = percent * vrVideoEl.duration;
    });

    // Read More Toggle
    $vrModal.on('click', '.dakhl-vr-read-more', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var $desc = $vrModal.find('.dakhl-vr-desc-text');
        if ($desc.hasClass('expanded')) {
            $desc.removeClass('expanded');
            $(this).text('مشاهده بیشتر');
        } else {
            $desc.addClass('expanded');
            $(this).text('بستن');
        }
    });

    // Product Card Click - Smooth scroll to buy/form if on single product page
    $vrModal.on('click', '#dakhl-vr-product-link', function(e) {
        var $cartForm = $('form.cart');
        if ($cartForm.length) {
            e.preventDefault();
            closeVrModal();
            $('html, body').animate({
                scrollTop: $cartForm.offset().top - 120
            }, 400);
            $cartForm.find('.single_add_to_cart_button, .dakhl-single-main-cart-btn').first().focus();
        }
    });

    // Keyboard Shortcuts
    $(document).on('keydown', function(e) {
        if (!$vrModal.hasClass('active')) return;
        if (e.key === 'Escape') {
            closeVrModal();
        } else if (e.key === ' ' || e.key === 'k' || e.key === 'K') {
            e.preventDefault();
            toggleVrPlay();
        } else if (e.key === 'm' || e.key === 'M') {
            e.preventDefault();
            if (vrVideoEl) {
                vrVideoEl.muted = !vrVideoEl.muted;
                updateVrMuteUI();
            }
        }
    });

});

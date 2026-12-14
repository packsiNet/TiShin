window.initDakhlProductGallery = function() {
    // Check if Swiper and our containers exist
    if (typeof Swiper === 'undefined' || !document.querySelector('.dakhl-product-gallery')) {
        return;
    }

    var thumbsSwiper = null;

    // Initialize Main Image Swiper
    var mainSwiper = new Swiper('.dakhl-product-main', {
        spaceBetween: 10,
        observer: true,
        observeParents: true,
        pagination: {
            el: '.dakhl-gallery-progress-bar .swiper-pagination',
            type: 'progressbar',
        },
        breakpoints: {
            0: {
                slidesPerView: 1.15,
                effect: 'slide'
            },
            768: {
                slidesPerView: 1,
                effect: 'fade',
                fadeEffect: {
                    crossFade: true
                }
            }
        },
        navigation: {
            nextEl: '.dakhl-main-next',
            prevEl: '.dakhl-main-prev',
        }
    });

    window.dakhlMainSwiper = mainSwiper;
    window.dakhlThumbsSwiper = thumbsSwiper;

    var isUserInteractingWithSlider = false;

    mainSwiper.on('touchStart', function() {
        isUserInteractingWithSlider = true;
        window.dakhlIsProgrammaticSlide = false;
    });

    mainSwiper.on('transitionEnd', function() {
        isUserInteractingWithSlider = false;
    });

    var nextBtn = document.querySelector('.dakhl-main-next');
    var prevBtn = document.querySelector('.dakhl-main-prev');
    if (nextBtn) {
        nextBtn.addEventListener('click', function() {
            isUserInteractingWithSlider = true;
            window.dakhlIsProgrammaticSlide = false;
        });
    }
    if (prevBtn) {
        prevBtn.addEventListener('click', function() {
            isUserInteractingWithSlider = true;
            window.dakhlIsProgrammaticSlide = false;
        });
    }

    // Active thumb synchronization on slideChange
    mainSwiper.on('slideChange', function() {
        var activeIdx = mainSwiper.activeIndex;
        var thumbSlides = document.querySelectorAll('.dakhl-product-thumbs .swiper-slide');
        thumbSlides.forEach(function(el, i) {
            if (i === activeIdx) {
                el.classList.add('swiper-slide-thumb-active', 'is-active');
                if (typeof el.scrollIntoView === 'function') {
                    el.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
                }
            } else {
                el.classList.remove('swiper-slide-thumb-active', 'is-active');
            }
        });
    });

    // Horizontal Scroll & Drag-to-scroll & Click Handling for Thumbnails
    var thumbsContainer = document.querySelector('.dakhl-product-thumbs');
    if (thumbsContainer && !thumbsContainer.dataset.thumbsInit) {
        thumbsContainer.dataset.thumbsInit = '1';

        // Natural Drag-to-scroll for mouse users
        var isDown = false, startX = 0, lastX = 0, hasMoved = false;

        thumbsContainer.addEventListener('mousedown', function(e) {
            if (e.button !== 0) return;
            isDown = true;
            hasMoved = false;
            startX = e.clientX;
            lastX = e.clientX;
            thumbsContainer.style.cursor = 'grabbing';
        });

        window.addEventListener('mouseup', function() {
            if (isDown) {
                isDown = false;
                if (thumbsContainer) thumbsContainer.style.cursor = 'grab';
            }
        });

        window.addEventListener('mousemove', function(e) {
            if (!isDown) return;
            var delta = e.clientX - lastX;
            lastX = e.clientX;
            if (Math.abs(e.clientX - startX) > 4) {
                hasMoved = true;
            }
            thumbsContainer.scrollBy({ left: -delta, behavior: 'instant' });
        });

        // Horizontal wheel scroll (vertical mouse wheel scrolls thumbnail row horizontally)
        thumbsContainer.addEventListener('wheel', function(e) {
            var delta = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : -e.deltaY;
            if (delta !== 0) {
                e.preventDefault();
                thumbsContainer.scrollBy({ left: delta, behavior: 'auto' });
            }
        }, { passive: false });

        // Click handler for thumbnails: instantly switch main image
        thumbsContainer.addEventListener('click', function(e) {
            if (hasMoved) {
                e.preventDefault();
                e.stopPropagation();
                hasMoved = false;
                return;
            }
            var slide = e.target.closest('.swiper-slide');
            if (slide) {
                e.preventDefault();
                e.stopPropagation();
                var slides = Array.from(thumbsContainer.querySelectorAll('.swiper-slide'));
                var idx = slides.indexOf(slide);
                if (idx !== -1 && mainSwiper) {
                    window.dakhlIsProgrammaticSlide = true;
                    mainSwiper.slideTo(idx);
                    setTimeout(function() {
                        window.dakhlIsProgrammaticSlide = false;
                    }, 400);
                }
                slides.forEach(function(el) {
                    el.classList.remove('swiper-slide-thumb-active', 'is-active');
                });
                slide.classList.add('swiper-slide-thumb-active', 'is-active');
                if (typeof slide.scrollIntoView === 'function') {
                    slide.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
                }
            }
        }, true);
    }

    // Main Image Slides: Cursor and Click to open Modal (NO hover zoom)
    var mainSlides = document.querySelectorAll('.dakhl-product-main .swiper-slide');
    mainSlides.forEach(function(slide) {
        slide.style.cursor = 'pointer';
        var parentLink = slide.querySelector('a');
        if (parentLink) {
            parentLink.addEventListener('click', function(e) {
                e.preventDefault();
            });
        }
    });

    // Mobile Gallery Modal Logic
    var galleryModal = document.getElementById('dakhlGalleryModal');
    if (galleryModal && galleryModal.parentNode !== document.body) {
        document.body.appendChild(galleryModal);
    }

    // Native Scroll Progress Bar for Mobile Gallery Grid
    var targetGrid = document.getElementById('openMobileGalleryModal') || document.querySelector('.dakhl-mobile-gallery-grid');
    var progressBarFill = document.querySelector('.dakhl-gallery-mobile-overlay .swiper-pagination-progressbar-fill');
    
    if (targetGrid && progressBarFill) {
        targetGrid.addEventListener('scroll', function() {
            var maxScroll = targetGrid.scrollWidth - targetGrid.clientWidth;
            if (maxScroll > 0) {
                var scrollAmount = Math.abs(targetGrid.scrollLeft);
                var progress = scrollAmount / maxScroll;
                progress = Math.max(0, Math.min(1, progress));
                progressBarFill.style.transform = 'scaleX(' + progress + ')';
            }
        });
        
        var maxScrollInit = targetGrid.scrollWidth - targetGrid.clientWidth;
        if (maxScrollInit > 0) {
            var initProgress = Math.abs(targetGrid.scrollLeft) / maxScrollInit;
            progressBarFill.style.transform = 'scaleX(' + initProgress + ')';
        }
    }

    // Horizontal wheel scroll & drag-to-scroll for category pills (if not already initialized by inline script)
    var catWrap = document.querySelector('.dakhl-cat-links-wrap');
    if (catWrap && !catWrap.dataset.catScrollBound && !catWrap.dataset.catScrollInit) {
        catWrap.dataset.catScrollBound = '1';

        // Prevent native image/link drag so mouse drag scroll works 100% reliably
        catWrap.addEventListener('dragstart', function(e) {
            e.preventDefault();
            return false;
        });

        // Horizontal wheel scroll (Down/Left scrolls into content)
        catWrap.addEventListener('wheel', function(e) {
            var delta = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : -e.deltaY;
            if (delta !== 0) {
                e.preventDefault();
                catWrap.scrollBy({ left: delta, behavior: 'auto' });
            }
        }, { passive: false });

        // Natural 1:1 Drag-to-scroll
        var isDown = false, startX = 0, lastX = 0, hasMoved = false;

        catWrap.addEventListener('mousedown', function(e) {
            if (e.button !== 0) return;
            isDown = true;
            hasMoved = false;
            startX = e.clientX;
            lastX = e.clientX;
            catWrap.style.cursor = 'grabbing';
        });

        window.addEventListener('mouseup', function() {
            if (isDown) {
                isDown = false;
                if (catWrap) catWrap.style.cursor = 'grab';
            }
        });

        window.addEventListener('mousemove', function(e) {
            if (!isDown) return;
            var delta = e.clientX - lastX;
            lastX = e.clientX;
            if (Math.abs(e.clientX - startX) > 4) {
                hasMoved = true;
            }
            catWrap.scrollBy({ left: -delta, behavior: 'instant' });
        });

        catWrap.addEventListener('click', function(e) {
            if (hasMoved) {
                e.preventDefault();
                e.stopPropagation();
                hasMoved = false;
            }
        }, true);
    }
};

// Global Delegated Click Handlers (Guarantees 1st click opens immediately)
(function() {
    var modalSwiper = null;
    var isUserInteractingWithModal = false;

    function openModal(e, initialIndex) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        var targetIndex = (typeof initialIndex === 'number') ? initialIndex : 0;
        var galleryModal = document.getElementById('dakhlGalleryModal');
        if (galleryModal) {
            if (galleryModal.parentNode !== document.body) {
                document.body.appendChild(galleryModal);
            }

            // Guard against programmatic slideChange firing variation switch
            isUserInteractingWithModal = false;
            window.dakhlIsProgrammaticSlide = true;
            setTimeout(function() {
                window.dakhlIsProgrammaticSlide = false;
            }, 500);

            // Smart Target Index Resolution:
            // Match the exact image clicked by attachment ID or image filename
            var clickedEl = e ? e.target : null;
            var clickedImg = clickedEl ? (clickedEl.tagName === 'IMG' ? clickedEl : clickedEl.querySelector('img')) : null;
            var clickedSrc = clickedImg ? (clickedImg.currentSrc || clickedImg.src || clickedImg.getAttribute('src') || '') : '';
            var clickedAttId = 0;
            if (clickedEl) {
                var elWithAtt = clickedEl.closest('[data-attachment-id]');
                if (elWithAtt) {
                    clickedAttId = parseInt(elWithAtt.getAttribute('data-attachment-id'), 10) || 0;
                }
            }

            var modalSlides = galleryModal.querySelectorAll('.dakhl-modal-swiper .swiper-slide');
            if (modalSlides && modalSlides.length > 0) {
                var resolvedIdx = -1;

                // 1. Strict match by Attachment ID
                if (clickedAttId > 0) {
                    for (var mi = 0; mi < modalSlides.length; mi++) {
                        var sAttId = parseInt(modalSlides[mi].getAttribute('data-attachment-id'), 10) || 0;
                        if (sAttId > 0 && sAttId === clickedAttId) {
                            resolvedIdx = mi;
                            break;
                        }
                    }
                }

                // 2. Match by clean image filename (check slides 1 to N first, then slide 0)
                if (resolvedIdx === -1 && clickedSrc && typeof window.getCleanImageBasename === 'function') {
                    var cleanClicked = window.getCleanImageBasename(clickedSrc);
                    if (cleanClicked) {
                        for (var mj = 1; mj < modalSlides.length; mj++) {
                            var mImg = modalSlides[mj].querySelector('img');
                            var mSrc = mImg ? (mImg.getAttribute('src') || mImg.currentSrc || '') : '';
                            if (mSrc) {
                                var cleanModal = window.getCleanImageBasename(mSrc);
                                if (cleanModal && (cleanModal === cleanClicked || cleanModal.indexOf(cleanClicked) !== -1 || cleanClicked.indexOf(cleanModal) !== -1)) {
                                    resolvedIdx = mj;
                                    break;
                                }
                            }
                        }
                        if (resolvedIdx === -1 && modalSlides.length > 0) {
                            var mImg0 = modalSlides[0].querySelector('img');
                            var mSrc0 = mImg0 ? (mImg0.getAttribute('src') || mImg0.currentSrc || '') : '';
                            if (mSrc0) {
                                var cleanModal0 = window.getCleanImageBasename(mSrc0);
                                if (cleanModal0 && (cleanModal0 === cleanClicked || cleanModal0.indexOf(cleanClicked) !== -1 || cleanClicked.indexOf(cleanModal0) !== -1)) {
                                    resolvedIdx = 0;
                                }
                            }
                        }
                    }
                }

                if (resolvedIdx >= 0) {
                    targetIndex = resolvedIdx;
                } else if (targetIndex >= modalSlides.length) {
                    targetIndex = 0;
                }

                // Fallback: If clicked image does not match any existing modal slide,
                // update modal slide 0's image so the user always sees the exact image they clicked!
                if (resolvedIdx === -1 && clickedSrc && targetIndex === 0) {
                    var firstModalImg = modalSlides[0].querySelector('img');
                    if (firstModalImg) {
                        firstModalImg.src = clickedSrc;
                    }
                }
            }

            galleryModal.classList.add('active');
            document.documentElement.style.overflow = 'hidden';
            document.body.style.overflow = 'hidden';
            document.body.classList.add('dakhl-modal-open');

            if (!modalSwiper) {
                modalSwiper = new Swiper('.dakhl-modal-swiper', {
                    initialSlide: targetIndex,
                    spaceBetween: 20,
                    observer: true,
                    observeParents: true,
                    resizeObserver: true,
                    watchOverflow: true,
                    zoom: {
                        maxRatio: 3,
                        minRatio: 1,
                        toggle: true,
                    },
                    pagination: {
                        el: '.dakhl-modal-pagination',
                        clickable: true,
                    },
                    navigation: {
                        nextEl: '.dakhl-modal-next',
                        prevEl: '.dakhl-modal-prev',
                    },
                });
                window.dakhlModalSwiper = modalSwiper;

                modalSwiper.on('touchStart', function() {
                    isUserInteractingWithModal = true;
                });

                var modalNext = galleryModal.querySelector('.dakhl-modal-next');
                var modalPrev = galleryModal.querySelector('.dakhl-modal-prev');
                if (modalNext) {
                    modalNext.addEventListener('click', function() {
                        isUserInteractingWithModal = true;
                    });
                }
                if (modalPrev) {
                    modalPrev.addEventListener('click', function() {
                        isUserInteractingWithModal = true;
                    });
                }

                modalSwiper.on('slideChange', function() {
                    var modalIdx = modalSwiper.activeIndex;
                    if (window.dakhlMainSwiper && typeof window.dakhlMainSwiper.slideTo === 'function') {
                        window.dakhlMainSwiper.slideTo(modalIdx, 0);
                    }
                });

                modalSwiper.on('zoomChange', function(swiper, scale) {
                    var isZoomed = scale > 1;
                    var galleryModal = document.getElementById('dakhlGalleryModal');
                    if (galleryModal) {
                        galleryModal.classList.toggle('dakhl-modal-zoomed', isZoomed);
                    }
                });
            } else {
                modalSwiper.update();
                modalSwiper.slideTo(targetIndex, 0);
            }

            // Ensure exact container measurements after reflow & RTL layout calculation
            requestAnimationFrame(function() {
                if (modalSwiper) {
                    modalSwiper.update();
                    modalSwiper.slideTo(targetIndex, 0);
                }
            });
            setTimeout(function() {
                if (modalSwiper) {
                    modalSwiper.update();
                    modalSwiper.slideTo(targetIndex, 0);
                }
            }, 60);
            setTimeout(function() {
                if (modalSwiper) {
                    modalSwiper.update();
                    modalSwiper.slideTo(targetIndex, 0);
                }
            }, 180);
        }
    }

    function closeModal(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        isUserInteractingWithModal = false;
        var galleryModal = document.getElementById('dakhlGalleryModal');
        if (galleryModal) {
            if (modalSwiper && modalSwiper.zoom && modalSwiper.zoom.scale > 1) {
                modalSwiper.zoom.out();
            }
            galleryModal.classList.remove('active', 'dakhl-modal-zoomed');
            document.documentElement.style.overflow = '';
            document.body.style.overflow = '';
            document.body.classList.remove('dakhl-modal-open');
        }
    }

    window.openDakhlGalleryModal = openModal;
    window.closeDakhlGalleryModal = closeModal;

    // Desktop double-click to zoom in/out directly
    document.addEventListener('dblclick', function(e) {
        var modalImg = e.target.closest('#dakhlGalleryModal .dakhl-modal-swiper img, #dakhlGalleryModal .swiper-zoom-container');
        if (modalImg && modalSwiper && modalSwiper.zoom) {
            e.preventDefault();
            e.stopPropagation();
            modalSwiper.zoom.toggle(e);
        }
    });

    document.addEventListener('click', function(e) {
        // Mobile gallery grid click
        var gridTarget = e.target.closest('#openMobileGalleryModal, .dakhl-mobile-gallery-grid');
        if (gridTarget) {
            var clickedSlide = e.target.closest('[data-slide-index]');
            var initialIdx = 0;
            if (clickedSlide && clickedSlide.hasAttribute('data-slide-index')) {
                initialIdx = parseInt(clickedSlide.getAttribute('data-slide-index'), 10) || 0;
            }
            openModal(e, initialIdx);
            return;
        }

        // Close button click
        var closeTarget = e.target.closest('#closeGalleryModal, .dakhl-close-modal-btn');
        if (closeTarget) {
            closeModal(e);
            return;
        }

        // Backdrop click inside modal (clicking outside image container to close)
        var galleryModal = document.getElementById('dakhlGalleryModal');
        if (galleryModal && galleryModal.classList.contains('active')) {
            // Do not close modal when image is currently zoomed
            if (modalSwiper && modalSwiper.zoom && modalSwiper.zoom.scale > 1) {
                return;
            }
            if (e.target.classList.contains('dakhl-modal-swiper') || 
                e.target.classList.contains('swiper-slide')) {
                closeModal(e);
                return;
            }
        }

        var modalLink = e.target.closest('#dakhlGalleryModal a');
        if (modalLink) {
            e.preventDefault();
        }

        // Main product image click: OPEN ENLARGED MODAL
        var mainSlide = e.target.closest('.dakhl-product-main .swiper-slide, .dakhl-product-main a');
        if (mainSlide && !e.target.closest('.dakhl-gallery-video-badge, .dakhl-main-prev, .dakhl-main-next, #openMobileGalleryModal, .dakhl-mobile-gallery-grid')) {
            var activeIdx = window.dakhlMainSwiper ? window.dakhlMainSwiper.activeIndex : 0;
            openModal(e, activeIdx);
            return;
        }
    }, true);

    // Keyboard navigation (Esc to close, ArrowLeft / ArrowRight to slide)
    document.addEventListener('keydown', function(e) {
        var galleryModal = document.getElementById('dakhlGalleryModal');
        if (galleryModal && galleryModal.classList.contains('active')) {
            if (e.key === 'Escape' || e.key === 'Esc') {
                closeModal(e);
            } else if (e.key === 'ArrowLeft') {
                if (modalSwiper) modalSwiper.slideNext();
            } else if (e.key === 'ArrowRight') {
                if (modalSwiper) modalSwiper.slidePrev();
            }
        }
    });
})();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.initDakhlProductGallery);
} else {
    window.initDakhlProductGallery();
}
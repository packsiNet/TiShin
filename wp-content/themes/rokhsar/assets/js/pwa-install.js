/**
 * Dakhl Theme - Progressive Web App (PWA) Client Controller
 */
(function($) {
    'use strict';

    if (typeof dakhlPwaData === 'undefined') {
        return;
    }

    // 1. Register Service Worker
    if ('serviceWorker' in navigator && dakhlPwaData.swUrl) {
        window.addEventListener('load', function() {
            navigator.serviceWorker.register(dakhlPwaData.swUrl, { scope: '/' })
                .then(function(registration) {
                    // SW Registered
                })
                .catch(function(err) {
                    // SW Registration Failed
                });
        });
    }

    var deferredPrompt = null;
    var isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    var isIos = /iphone|ipad|ipod/.test(window.navigator.userAgent.toLowerCase());
    var isSafari = /^((?!chrome|android).)*safari/i.test(navigator.userAgent);

    function getCookie(name) {
        var matches = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([\.$?*|{}\(\)\[\]\\\/\+^])/g, '\\$1') + '=([^;]*)'));
        return matches ? decodeURIComponent(matches[1]) : null;
    }

    function setCookie(name, value, days) {
        var d = new Date();
        d.setTime(d.getTime() + (days * 24 * 60 * 60 * 1000));
        var expires = "expires=" + d.toUTCString();
        document.cookie = name + "=" + encodeURIComponent(value) + ";" + expires + ";path=/;SameSite=Lax";
    }

    function showToast(msg) {
        var $toast = $('<div class="dk-pwa-toast">' + msg + '</div>').appendTo('body');
        setTimeout(function() { $toast.addClass('is-visible'); }, 50);
        setTimeout(function() {
            $toast.removeClass('is-visible');
            setTimeout(function() { $toast.remove(); }, 350);
        }, 3000);
    }

    // Smart Entrance Floating Notification (Capsule Design)
    function initEntranceNotice() {
        if (!dakhlPwaData.noticeEnable) return;
        if (!dakhlPwaData.isHomePage) return;
        if (isStandalone) return;
        if (!dakhlPwaData.isAdmin && getCookie('dakhl_pwa_notice_dismissed')) return;
        if (dakhlPwaData.isAdmin && sessionStorage.getItem('dakhl_pwa_admin_dismissed')) return;
        if ($('#dk-pwa-entrance-notice').length) return;

        var title   = dakhlPwaData.noticeTitle || 'خرید سریع‌تر';
        var desc    = dakhlPwaData.noticeDesc || 'با نصب مستقیم اپلیکیشن، دسترسی سریع‌تری به تخفیف‌ها و حراج‌های روزانه داشته باشید.';
        var btnText = dakhlPwaData.noticeBtnText || 'نصب رایگان';
        var icon    = dakhlPwaData.noticeIcon || '';

        var iconHtml = icon ? '<div class="dk-pwa-notice-icon-wrap"><img src="' + icon + '" alt="' + (dakhlPwaData.appName || '') + '"></div>' : '';

        var html = '<div id="dk-pwa-entrance-notice" class="dk-pwa-entrance-notice' + (icon ? '' : ' dk-no-icon') + '" dir="rtl">' +
            '<div class="dk-pwa-notice-main">' +
                iconHtml +
                '<div class="dk-pwa-notice-body">' +
                    '<h4 class="dk-pwa-notice-title">' + title + '</h4>' +
                    '<p class="dk-pwa-notice-desc">' + desc + '</p>' +
                '</div>' +
            '</div>' +
            '<div class="dk-pwa-notice-actions">' +
                '<button type="button" class="dk-pwa-notice-btn-install" id="dk-pwa-notice-install">' +
                    '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>' +
                    '<span class="dk-btn-text-desktop">' + btnText + '</span>' +
                    '<span class="dk-btn-text-mobile">نصب</span>' +
                '</button>' +
                '<button type="button" class="dk-pwa-notice-close-btn" id="dk-pwa-notice-close" title="بستن اعلان" aria-label="بستن">' +
                    '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>' +
                '</button>' +
            '</div>' +
        '</div>';

        if (window.innerWidth <= 768) {
            if ($('#page').length) {
                $('#page').prepend(html);
            } else {
                $('body').prepend(html);
            }
        } else {
            $('body').append(html);
        }

        setTimeout(function() {
            $('#dk-pwa-entrance-notice').addClass('is-visible');
        }, 1200);

        function closeNotice() {
            var $notice = $('#dk-pwa-entrance-notice');
            if (!$notice.length || $notice.hasClass('is-closing')) return;
            $notice.addClass('is-closing').removeClass('is-visible');
            var days = parseInt(dakhlPwaData.noticeCookieDays, 10) || 7;
            setCookie('dakhl_pwa_notice_dismissed', '1', days);
            if (dakhlPwaData.isAdmin) {
                sessionStorage.setItem('dakhl_pwa_admin_dismissed', '1');
            }
            setTimeout(function() {
                $notice.remove();
            }, 450);
        }

        $('#dk-pwa-notice-close').on('click', function(e) {
            e.preventDefault();
            closeNotice();
        });

        $('#dk-pwa-notice-install').on('click', function(e) {
            e.preventDefault();
            triggerInstall();
        });

        // Touch Swipe-Up on Mobile to dismiss like native notification
        var touchStartY = 0;
        var touchStartTime = 0;
        var $noticeEl = $('#dk-pwa-entrance-notice');

        $noticeEl.on('touchstart', function(e) {
            if (e.originalEvent && e.originalEvent.touches && e.originalEvent.touches.length) {
                touchStartY = e.originalEvent.touches[0].clientY;
                touchStartTime = Date.now();
            }
        });

        $noticeEl.on('touchend', function(e) {
            if (e.originalEvent && e.originalEvent.changedTouches && e.originalEvent.changedTouches.length) {
                var touchEndY = e.originalEvent.changedTouches[0].clientY;
                var diffY = touchStartY - touchEndY; // Positive = swiped up
                var timeDiff = Date.now() - touchStartTime;
                if (diffY > 25 && timeDiff < 600) {
                    closeNotice();
                }
            }
        });

        // Smart Scroll: Auto-Tuck on scroll down for desktop floating notice
        var lastScrollY = window.pageYOffset || document.documentElement.scrollTop;
        $(window).on('scroll', function() {
            var currentScrollY = window.pageYOffset || document.documentElement.scrollTop;
            var $notice = $('#dk-pwa-entrance-notice');
            if (!$notice.length || !$notice.hasClass('is-visible') || $notice.hasClass('is-closing')) return;

            if (window.innerWidth > 768) {
                if (currentScrollY > lastScrollY && currentScrollY > 70) {
                    $notice.addClass('is-scrolled-away');
                } else if (currentScrollY < lastScrollY) {
                    $notice.removeClass('is-scrolled-away');
                }
            }
            lastScrollY = currentScrollY;
        });
    }

    // Build iOS Safari Guide Modal DOM
    function initIosModal() {
        if ($('#dk-ios-modal').length) return;

        var html = '<div id="dk-ios-backdrop" class="dk-ios-guide-backdrop"></div>' +
        '<div id="dk-ios-modal" class="dk-ios-guide-modal">' +
            '<img src="' + dakhlPwaData.appIcon + '" alt="' + dakhlPwaData.appName + '" class="dk-ios-app-icon">' +
            '<h3 class="dk-ios-title">نصب اپلیکیشن روی آیفون (iOS)</h3>' +
            '<p class="dk-ios-desc">برای افزودن اپلیکیشن ' + dakhlPwaData.appName + ' به صفحه اصلی آیفون خود، دو مرحله زیر را انجام دهید:</p>' +
            '<div class="dk-ios-step">' +
                '<div class="dk-ios-step-icon">' +
                    '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><polyline points="16 6 12 2 8 6"/><line x1="12" y1="2" x2="12" y2="15"/></svg>' +
                '</div>' +
                '<span>۱. دکمه اشتراک‌گذاری (Share) را در نوار پایین مرورگر سافاری لمس کنید.</span>' +
            '</div>' +
            '<div class="dk-ios-step">' +
                '<div class="dk-ios-step-icon">＋</div>' +
                '<span>۲. به پایین اسکرول کرده و گزینه «Add to Home Screen» (افزودن به صفحه اصلی) را انتخاب کنید.</span>' +
            '</div>' +
            '<button type="button" class="dk-ios-close-btn" id="dk-ios-close-btn">متوجه شدم</button>' +
        '</div>';

        $('body').append(html);

        $('#dk-ios-close-btn, #dk-ios-backdrop').on('click', function() {
            $('#dk-ios-modal').removeClass('is-visible');
            $('#dk-ios-backdrop').removeClass('is-visible');
            var days = parseInt(dakhlPwaData.noticeCookieDays, 10) || 7;
            setCookie('dakhl_pwa_notice_dismissed', '1', days);
        });
    }

    function showIosGuide() {
        initIosModal();
        $('#dk-ios-backdrop').addClass('is-visible');
        $('#dk-ios-modal').addClass('is-visible');
    }

    function triggerInstall() {
        if (deferredPrompt) {
            $('#dk-pwa-entrance-notice').removeClass('is-visible');
            deferredPrompt.prompt();
            deferredPrompt.userChoice.then(function(choiceResult) {
                if (choiceResult.outcome === 'accepted') {
                    showToast(dakhlPwaData.installedNotice || 'برنامه در حال نصب روی گوشی شما است...');
                    var days = parseInt(dakhlPwaData.noticeCookieDays, 10) || 30;
                    setCookie('dakhl_pwa_notice_dismissed', '1', days);
                }
                deferredPrompt = null;
            });
        } else if (isIos) {
            $('#dk-pwa-entrance-notice').removeClass('is-visible');
            showIosGuide();
        } else {
            showToast('برای نصب برنامه، از منوی مرورگر خود گزینه «Install App» یا «Add to Home screen» را لمس کنید.');
        }
    }

    // Listen for Before Install Prompt (Android & Chrome)
    window.addEventListener('beforeinstallprompt', function(e) {
        e.preventDefault();
        deferredPrompt = e;
    });

    $(document).ready(function() {
        // Trigger Entrance Notice after short delay
        initEntranceNotice();

        // Attach click triggers to any button with .dk-pwa-install-trigger or #dk-footer-pwa-install
        $(document).on('click', '.dk-pwa-install-trigger, #dk-footer-pwa-install', function(e) {
            e.preventDefault();
            triggerInstall();
        });
    });

    // When App is Installed
    window.addEventListener('appinstalled', function() {
        $('#dk-pwa-entrance-notice').removeClass('is-visible');
        showToast(dakhlPwaData.installedNotice || 'اپلیکیشن با موفقیت نصب شد.');
        var days = parseInt(dakhlPwaData.noticeCookieDays, 10) || 365;
        setCookie('dakhl_pwa_notice_dismissed', '1', days);
        deferredPrompt = null;
    });

})(jQuery);

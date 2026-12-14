<?php
namespace Dakhl\Admin;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Interactive Review & Rating Notice for Dakhl Theme
 */
class ReviewNotice {

    private static $instance = null;
    private static $rendered = false;

    public static function init() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        // Only hook to admin_notices so it stays neatly inside .wrap with other notices
        add_action('admin_notices', [$this, 'render_notice'], 1);
        add_action('wp_ajax_dakhl_dismiss_review_notice', [$this, 'ajax_dismiss_notice']);
    }

    /**
     * Check whether to display the review notice
     */
    private function should_display() {
        if (!current_user_can('manage_options')) {
            return false;
        }

        $user_id = get_current_user_id();

        // Support easy reset for testing
        if (isset($_GET['reset_review_notice'])) {
            delete_user_meta($user_id, 'dakhl_review_notice_dismissed');
            return true;
        }

        $dismissed = get_user_meta($user_id, 'dakhl_review_notice_dismissed', true);
        if (!empty($dismissed)) {
            return false;
        }

        return true;
    }

    /**
     * Render the interactive review notice banner in admin notices
     */
    public function render_notice() {
        if (self::$rendered) {
            return;
        }

        if (!$this->should_display()) {
            return;
        }

        self::$rendered = true;

        $review_url = 'https://www.rtl-theme.com/?p=316012#reviews';
        $ajax_nonce = wp_create_nonce('dakhl_review_notice_nonce');
        ?>
        <div id="dakhl-playful-review-banner" class="dakhl-review-banner-wrapper" aria-label="اعلان ثبت نظر">
            <!-- Runaway Close Button Container -->
            <div class="dakhl-runaway-btn-anchor">
                <button type="button" class="dakhl-runaway-close-btn" id="dakhlRunawayCloseBtn" aria-label="بستن">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
                <!-- Playful Speech Bubble Tooltip -->
                <div class="dakhl-runaway-speech-bubble" id="dakhlRunawayBubble">
                    <span id="dakhlRunawayBubbleText">نچ! اول برو نظر بده بعد 😉</span>
                    <div class="dakhl-bubble-arrow" id="dakhlBubbleArrow"></div>
                </div>
            </div>

            <!-- Main Flex Container -->
            <div class="dakhl-banner-content-grid">
                <!-- Right Side: Badge & Message -->
                <div class="dakhl-banner-message-col">
                    <div class="dakhl-banner-icon-badge">
                        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" fill="#fef3c7"></polygon>
                        </svg>
                        <span class="dakhl-badge-pulse"></span>
                    </div>

                    <div class="dakhl-banner-text-group">
                        <div class="dakhl-banner-title-row">
                            <h3 class="dakhl-banner-title">سلام رفیق! از قالب رخسار راضی هستی؟ ✨</h3>
                            <span class="dakhl-banner-subtitle">ثبت نظر در راست‌چین</span>
                        </div>

                        <p class="dakhl-banner-description">
                            اگه از کیفیت و پشتیبانی رخسار راضی هستی، ۱ دقیقه وقت بذار و توی راست‌چین بهمون ۵ ستاره بده؛ نظرت به بقیه کمک می‌کنه و دلگرمی بزرگی برای ماست! ❤️
                        </p>
                    </div>
                </div>

                <!-- Left Side: Actions & Stars -->
                <div class="dakhl-banner-actions-col">
                    <a href="<?php echo esc_url($review_url); ?>" target="_blank" rel="noopener noreferrer" class="dakhl-banner-cta-btn" id="dakhlReviewCtaBtn">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" style="transform: scaleX(-1);">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                        <span>ثبت نظر و امتیاز ۵ ستاره</span>
                    </a>

                    <!-- Interactive Stars Under CTA Button -->
                    <div class="dakhl-stars-row" title="ثبت امتیاز ۵ ستاره">
                        <span class="dakhl-star" data-index="1">★</span>
                        <span class="dakhl-star" data-index="2">★</span>
                        <span class="dakhl-star" data-index="3">★</span>
                        <span class="dakhl-star" data-index="4">★</span>
                        <span class="dakhl-star" data-index="5">★</span>
                    </div>
                </div>
            </div>

            <!-- Thank You Overlay -->
            <div class="dakhl-thank-you-view" id="dakhlThankYouView" style="display: none;">
                <div class="dakhl-thank-you-icon">🎉</div>
                <h4>دمت گرم رفیق با‌معرفت!</h4>
                <p>یه دنیا ممنون از همراهی و انرژی مثبتت. بهترین‌ها برای کسب‌وکارت! ❤️</p>
            </div>
        </div>

        <style>
            @keyframes dakhlLivingBanner {
                0% {
                    box-shadow: 0 10px 28px -6px rgba(245, 158, 11, 0.16), 0 0 0 1px rgba(245, 158, 11, 0.35);
                    transform: translateY(0);
                    border-color: rgba(245, 158, 11, 0.35);
                }
                50% {
                    box-shadow: 0 18px 45px -6px rgba(234, 88, 12, 0.25), 0 0 24px 2px rgba(251, 191, 36, 0.2), 0 0 0 1.5px rgba(245, 158, 11, 0.65);
                    transform: translateY(-2.5px);
                    border-color: rgba(245, 158, 11, 0.65);
                }
                100% {
                    box-shadow: 0 10px 28px -6px rgba(245, 158, 11, 0.16), 0 0 0 1px rgba(245, 158, 11, 0.35);
                    transform: translateY(0);
                    border-color: rgba(245, 158, 11, 0.35);
                }
            }

            .dakhl-review-banner-wrapper {
                position: relative;
                width: 100%;
                max-width: 100%;
                box-sizing: border-box;
                margin: 18px 0 24px 0 !important;
                background: linear-gradient(135deg, #ffffff 0%, #fffdf8 50%, #fefce8 100%);
                border: 1px solid rgba(245, 158, 11, 0.35) !important;
                border-radius: 20px;
                padding: 22px 28px 20px 28px;
                font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Tahoma, sans-serif;
                direction: rtl;
                text-align: right;
                overflow: visible;
                animation: dakhlLivingBanner 4.5s ease-in-out infinite;
                transition: opacity 0.35s ease, transform 0.35s ease;
            }

            /* Anchor & Runaway Close Button */
            .dakhl-runaway-btn-anchor {
                position: absolute;
                top: 14px;
                left: 16px;
                width: 34px;
                height: 34px;
                z-index: 20;
            }

            .dakhl-runaway-close-btn {
                position: absolute;
                top: 0;
                left: 0;
                width: 34px;
                height: 34px;
                border-radius: 50%;
                border: 1px solid #e2e8f0;
                background: #ffffff;
                color: #64748b;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                outline: none;
                padding: 0;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
                transition: transform 0.28s cubic-bezier(0.34, 1.56, 0.64, 1), background 0.2s, color 0.2s, border-color 0.2s;
                will-change: transform;
            }

            .dakhl-runaway-close-btn:hover {
                background: #f1f5f9;
                color: #0f172a;
            }

            .dakhl-runaway-close-btn.dakhl-surrendered {
                border-color: #fca5a5;
                background: #fef2f2;
                color: #ef4444;
            }

            /* Speech Bubble Tooltip */
            .dakhl-runaway-speech-bubble {
                position: absolute;
                bottom: 42px;
                left: -15px;
                background: #090d16;
                color: #ffffff;
                font-size: 14px;
                font-weight: 800;
                line-height: 1.45;
                padding: 9px 18px;
                border-radius: 14px;
                white-space: nowrap;
                pointer-events: none;
                opacity: 0;
                transform: scale(0.8) translateY(8px);
                transition: opacity 0.25s, transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
                box-shadow: 0 12px 28px rgba(0, 0, 0, 0.35);
                z-index: 30;
            }

            .dakhl-runaway-speech-bubble.dakhl-bubble-show {
                opacity: 1;
                transform: scale(1) translateY(0);
            }

            .dakhl-bubble-arrow {
                position: absolute;
                bottom: -5px;
                left: 25px;
                width: 10px;
                height: 10px;
                background: #090d16;
                transform: rotate(45deg);
            }

            /* Flex Grid */
            .dakhl-banner-content-grid {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 28px;
            }

            .dakhl-banner-message-col {
                display: flex;
                align-items: flex-start;
                gap: 18px;
                flex: 1;
            }

            .dakhl-banner-icon-badge {
                position: relative;
                width: 52px;
                height: 52px;
                min-width: 52px;
                border-radius: 16px;
                background: linear-gradient(135deg, #fef3c7, #fed7aa);
                display: flex;
                align-items: center;
                justify-content: center;
                box-shadow: 0 6px 14px rgba(245, 158, 11, 0.22);
                margin-top: 2px;
            }

            .dakhl-badge-pulse {
                position: absolute;
                inset: -3px;
                border-radius: 18px;
                border: 2px solid #f59e0b;
                opacity: 0.45;
                animation: dakhlPulseRing 2.4s infinite;
            }

            @keyframes dakhlPulseRing {
                0% { transform: scale(0.96); opacity: 0.6; }
                50% { transform: scale(1.12); opacity: 0; }
                100% { transform: scale(0.96); opacity: 0; }
            }

            .dakhl-banner-text-group {
                flex: 1;
            }

            .dakhl-banner-title-row {
                display: flex;
                align-items: center;
                gap: 12px;
                margin-bottom: 8px;
                flex-wrap: wrap;
            }

            .dakhl-banner-title {
                font-size: 17.5px;
                font-weight: 800;
                color: #0f172a;
                margin: 0 !important;
                line-height: 1.3;
            }

            .dakhl-banner-subtitle {
                font-size: 12px;
                font-weight: 700;
                color: #d97706;
                background: #fef3c7;
                padding: 3px 12px;
                border-radius: 100px;
            }

            .dakhl-banner-description {
                font-size: 15px;
                font-weight: 600;
                line-height: 1.85;
                color: #1e293b;
                margin: 0 !important;
                max-width: 900px;
                text-align: justify;
            }

            /* Actions Column & Stars */
            .dakhl-banner-actions-col {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 6px;
                min-width: 230px;
                padding-left: 40px;
            }

            .dakhl-banner-cta-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 10px;
                padding: 13px 22px;
                width: 100%;
                box-sizing: border-box;
                border-radius: 14px;
                background: linear-gradient(135deg, #f59e0b 0%, #d97706 50%, #ea580c 100%);
                background-size: 200% 100%;
                color: #ffffff !important;
                font-size: 14.5px;
                font-weight: 800;
                text-decoration: none !important;
                box-shadow: 0 8px 20px -4px rgba(245, 158, 11, 0.45);
                transition: transform 0.2s, box-shadow 0.2s, background-position 0.4s;
                white-space: nowrap;
            }

            .dakhl-banner-cta-btn:hover {
                transform: translateY(-2px);
                background-position: 100% 0;
                box-shadow: 0 12px 24px -4px rgba(245, 158, 11, 0.55);
                color: #ffffff !important;
            }

            /* Golden Stars Under Button */
            .dakhl-stars-row {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 6px;
                direction: ltr;
                padding: 4px 0 0 0;
            }

            .dakhl-star {
                font-size: 26px;
                color: #f59e0b;
                cursor: pointer;
                transition: transform 0.2s, filter 0.2s, opacity 0.2s;
                text-shadow: 0 2px 8px rgba(245, 158, 11, 0.4);
            }

            .dakhl-star:hover {
                transform: scale(1.3) rotate(-8deg);
                filter: brightness(1.2);
            }

            /* Thank You Overlay */
            .dakhl-thank-you-view {
                position: absolute;
                inset: 0;
                border-radius: 20px;
                background: rgba(255, 255, 255, 0.98);
                backdrop-filter: blur(16px);
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 30px;
                text-align: center;
                z-index: 40;
                animation: dakhlFadeIn 0.3s ease;
            }

            .dakhl-thank-you-icon {
                font-size: 46px;
                margin-bottom: 8px;
                animation: dakhlTada 0.8s ease;
            }

            .dakhl-thank-you-view h4 {
                font-size: 17px;
                font-weight: 800;
                color: #0f172a;
                margin: 0 0 6px 0 !important;
            }

            .dakhl-thank-you-view p {
                font-size: 13px;
                line-height: 1.7;
                color: #475569;
                margin: 0 !important;
            }

            @keyframes dakhlFadeIn {
                from { opacity: 0; }
                to { opacity: 1; }
            }

            @keyframes dakhlTada {
                0% { transform: scale(1); }
                10%, 20% { transform: scale(0.9) rotate(-3deg); }
                30%, 50%, 70%, 90% { transform: scale(1.1) rotate(3deg); }
                40%, 60%, 80% { transform: scale(1.1) rotate(-3deg); }
                100% { transform: scale(1) rotate(0); }
            }

            @media (max-width: 900px) {
                .dakhl-banner-content-grid {
                    flex-direction: column;
                    align-items: stretch;
                }
                .dakhl-banner-actions-col {
                    padding-left: 0;
                    min-width: 0;
                }
            }
        </style>

        <script>
            (function () {
                var storageKey = 'dakhl_playful_review_dismissed_v1';
                if (window.location.search.indexOf('reset_review_notice') !== -1) {
                    localStorage.removeItem(storageKey);
                    localStorage.removeItem('dakhl_review_notice_dismissed');
                }
                if (localStorage.getItem(storageKey) === 'true') {
                    var el = document.getElementById('dakhl-playful-review-banner');
                    if (el) el.remove();
                    return;
                }

                var banner = document.getElementById('dakhl-playful-review-banner');
                if (!banner) return;

                // Move banner directly under page heading (h1) among other notices
                function placeUnderHeading() {
                    var heading = document.querySelector('.wrap > h1, .wrap > h2, .wrap > hr.wp-header-end, .wp-heading-inline');
                    if (heading && heading.parentNode && banner.previousElementSibling !== heading) {
                        heading.parentNode.insertBefore(banner, heading.nextSibling);
                    }
                }
                placeUnderHeading();
                document.addEventListener('DOMContentLoaded', placeUnderHeading);
                setTimeout(placeUnderHeading, 60);
                setTimeout(placeUnderHeading, 300);

                var closeBtn = document.getElementById('dakhlRunawayCloseBtn');
                var bubble = document.getElementById('dakhlRunawayBubble');
                var bubbleText = document.getElementById('dakhlRunawayBubbleText');
                var bubbleArrow = document.getElementById('dakhlBubbleArrow');
                var ctaBtn = document.getElementById('dakhlReviewCtaBtn');
                var thankYouView = document.getElementById('dakhlThankYouView');

                var attemptCount = 0;
                var maxAttempts = 20;
                var bubbleTimer = null;

                var playfulMessages = [
                    'نچ! اول برو نظر بده بعد 😉',
                    'دستت بهم نمی‌رسه! بدو راست‌چین رای بده 🏃‍♂️💨',
                    'یه ۵ ستاره مگه چقدر کار داره؟ دلت میاد؟ 🥺',
                    'برو نظر بده برو رای بده! 🗣️',
                    'نه دیگه، زرنگی؟! تا ۵ ستاره ندی من اینجام 😜',
                    'هنوز داری زور می‌زنی دکمه رو بزنی؟ 😂',
                    'خیلی سمجی خدایی! ولی اول راست‌چین بعد بستن ⚡',
                    'نمی‌تونی ببندیم! ستاره‌ها رو بده خلاص شو ⭐',
                    'به جای تعقیب من، بدو ۲ کلمه نظر بنویس ✍️',
                    'جاخالی رو حال کردی؟ بدو راست‌چین تا خسته نشدم! 🚀',
                    'هر چقدر تلاش کنی فایده نداره، اول ۵ ستاره! 🌟',
                    'تسلیم شو دیگه! برو نظر بده بیا جایزه داری 🎁',
                    'دلت میاد این همه زحمت کشیدیم نظر ندی؟ 🥺❤️',
                    'عجب تلاشی! ولی دکمه فرار دست منه 🏃‍♂️',
                    'برو ثبت نظر رو بزن خلاص شی از دستم! 😆',
                    'هنوز خسته نشدی؟! من تا صبح می‌تونم فرار کنم ⏰',
                    'دکمه بستن رفت استراحت، شما برو نظر بده! 🏖️',
                    'رکورد سرعت جاخالی رو زدم! راست‌چین منتظرته 🏆',
                    'نزدیک شدی ولی نگرفتی! بدو ستاره‌ها رو بده ⭐',
                    'عجب اراده‌ای داری! ولی اول ۵ ستاره قشنگت 💫'
                ];

                function triggerRunaway() {
                    if (attemptCount >= maxAttempts) {
                        return;
                    }

                    var bannerRect = banner.getBoundingClientRect();
                    // Leave safe margin so neither button nor speech bubble ever overflow the banner
                    var safeMarginRight = 280;
                    var minX = 20;
                    var maxX = Math.max(minX + 60, bannerRect.width - safeMarginRight);
                    var maxY = Math.max(45, bannerRect.height - 65);

                    var curX = parseFloat(closeBtn.getAttribute('data-x') || '0');
                    var curY = parseFloat(closeBtn.getAttribute('data-y') || '0');

                    // Compute random offset ensuring noticeable jump distance
                    var newX, newY, tries = 0;
                    do {
                        newX = Math.floor(Math.random() * (maxX - minX)) + minX;
                        newY = Math.floor(Math.random() * (maxY - 10)) + 8;
                        tries++;
                    } while (Math.hypot(newX - curX, newY - curY) < 120 && tries < 15);

                    closeBtn.setAttribute('data-x', newX);
                    closeBtn.setAttribute('data-y', newY);

                    var msg = playfulMessages[attemptCount % playfulMessages.length];
                    attemptCount++;

                    // Apply snappy transform to button
                    closeBtn.style.transform = 'translate(' + newX + 'px, ' + newY + 'px)';

                    // Dynamically align speech bubble so it NEVER overflows outside the banner
                    bubbleText.innerText = msg;

                    // Horizontal flip if near right edge
                    if (newX > (bannerRect.width - 320)) {
                        bubble.style.left = 'auto';
                        bubble.style.right = '-10px';
                        if (bubbleArrow) {
                            bubbleArrow.style.left = 'auto';
                            bubbleArrow.style.right = '20px';
                        }
                    } else {
                        bubble.style.right = 'auto';
                        bubble.style.left = '-15px';
                        if (bubbleArrow) {
                            bubbleArrow.style.right = 'auto';
                            bubbleArrow.style.left = '25px';
                        }
                    }

                    // Vertical flip if near top edge so bubble never clips at top
                    if (newY < 38) {
                        bubble.style.bottom = 'auto';
                        bubble.style.top = '44px';
                        if (bubbleArrow) {
                            bubbleArrow.style.bottom = 'auto';
                            bubbleArrow.style.top = '-5px';
                        }
                    } else {
                        bubble.style.top = 'auto';
                        bubble.style.bottom = '44px';
                        if (bubbleArrow) {
                            bubbleArrow.style.top = 'auto';
                            bubbleArrow.style.bottom = '-5px';
                        }
                    }

                    bubble.style.transform = 'translate(' + newX + 'px, ' + (newY - 14) + 'px) scale(1)';
                    bubble.classList.add('dakhl-bubble-show');

                    clearTimeout(bubbleTimer);
                    bubbleTimer = setTimeout(function () {
                        bubble.classList.remove('dakhl-bubble-show');
                    }, 4500);

                    // When 20 attempts reached, surrender playfully
                    if (attemptCount >= maxAttempts) {
                        setTimeout(function () {
                            closeBtn.classList.add('dakhl-surrendered');
                            closeBtn.style.transform = 'translate(0, 0)';
                            bubble.style.right = 'auto';
                            bubble.style.left = '-15px';
                            bubble.style.top = 'auto';
                            bubble.style.bottom = '44px';
                            if (bubbleArrow) {
                                bubbleArrow.style.right = 'auto';
                                bubbleArrow.style.left = '25px';
                                bubbleArrow.style.top = 'auto';
                                bubbleArrow.style.bottom = '-5px';
                            }
                            bubbleText.innerText = 'باشه بابا تسلیم! ولی نامردی نکن نظر بده ها ❤️';
                            bubble.style.transform = 'translate(0, 0) scale(1)';
                            bubble.classList.add('dakhl-bubble-show');

                            setTimeout(function () {
                                bubble.classList.remove('dakhl-bubble-show');
                            }, 5000);
                        }, 800);
                    }
                }

                // Trigger escape strictly on hover or touch of the button itself
                closeBtn.addEventListener('mouseenter', function (e) {
                    if (attemptCount < maxAttempts) {
                        e.preventDefault();
                        triggerRunaway();
                    }
                });

                closeBtn.addEventListener('mouseover', function (e) {
                    if (attemptCount < maxAttempts) {
                        e.preventDefault();
                        triggerRunaway();
                    }
                });

                closeBtn.addEventListener('touchstart', function (e) {
                    if (attemptCount < maxAttempts) {
                        e.preventDefault();
                        triggerRunaway();
                    }
                }, { passive: false });

                // Interactive 5 stars
                var stars = banner.querySelectorAll('.dakhl-star');
                stars.forEach(function (star, idx) {
                    star.addEventListener('mouseenter', function () {
                        stars.forEach(function (s, i) {
                            s.style.opacity = (i <= idx) ? '1' : '0.35';
                        });
                    });
                    star.addEventListener('click', function () {
                        if (ctaBtn) {
                            ctaBtn.click();
                        }
                    });
                });
                var starsRow = banner.querySelector('.dakhl-stars-row');
                if (starsRow) {
                    starsRow.addEventListener('mouseleave', function () {
                        stars.forEach(function (s) {
                            s.style.opacity = '1';
                        });
                    });
                }

                // Close handler (active once surrendered)
                closeBtn.addEventListener('click', function () {
                    if (attemptCount >= maxAttempts) {
                        dismissNoticePermanently();
                    } else {
                        triggerRunaway();
                    }
                });

                // CTA Click handler: celebration & dismiss
                if (ctaBtn) {
                    ctaBtn.addEventListener('click', function () {
                        if (thankYouView) {
                            thankYouView.style.display = 'flex';
                        }
                        dismissNoticePermanently();
                        setTimeout(function () {
                            closeBannerAnimation();
                        }, 2800);
                    });
                }

                function closeBannerAnimation() {
                    banner.style.opacity = '0';
                    banner.style.transform = 'scale(0.96) translateY(-10px)';
                    setTimeout(function () {
                        banner.remove();
                    }, 400);
                }

                function dismissNoticePermanently() {
                    localStorage.setItem(storageKey, 'true');
                    closeBannerAnimation();

                    // Send AJAX to save user meta in WordPress
                    var formData = new FormData();
                    formData.append('action', 'dakhl_dismiss_review_notice');
                    formData.append('nonce', '<?php echo esc_js($ajax_nonce); ?>');

                    if (window.fetch) {
                        fetch('<?php echo esc_url(admin_url('admin-ajax.php')); ?>', {
                            method: 'POST',
                            body: formData
                        }).catch(function () {});
                    }
                }
            })();
        </script>
        <?php
    }

    /**
     * AJAX handler to permanently dismiss the notice for the current user
     */
    public function ajax_dismiss_notice() {
        check_ajax_referer('dakhl_review_notice_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized']);
        }

        $user_id = get_current_user_id();
        update_user_meta($user_id, 'dakhl_review_notice_dismissed', time());

        wp_send_json_success(['dismissed' => true]);
    }
}

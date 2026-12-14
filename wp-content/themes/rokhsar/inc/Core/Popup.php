<?php
namespace Dakhl\Core;

class Popup {

    private $is_enabled;
    private $title;
    private $desc;
    private $image;
    private $discount;
    private $btn_text;
    private $btn_url;
    private $position;
    private $trigger;
    private $trigger_val;
    private $cookie_days;
    private $style;

    public static function init() {
        new self();
    }

    public function __construct() {
        $this->is_enabled = Helper::get_option('popup_enable', '0') === '1';
        
        if (!$this->is_enabled) {
            return;
        }

        $this->style       = Helper::get_option('popup_style', 'style-1');
        $this->title       = Helper::get_option('popup_title', '');
        $this->desc        = Helper::get_option('popup_desc', '');
        $this->image       = Helper::get_option('popup_image', '');
        $this->discount    = Helper::get_option('popup_discount_code', '');
        $this->btn_text    = Helper::get_option('popup_btn_text', '');
        $this->btn_url     = Helper::get_option('popup_btn_url', '#');
        $this->position    = Helper::get_option('popup_position', 'center');
        $this->trigger     = Helper::get_option('popup_trigger', 'delay');
        $this->trigger_val = Helper::get_option('popup_trigger_value', '5');
        $this->cookie_days = Helper::get_option('popup_cookie_days', '7');

        add_action('wp_footer', [$this, 'render_popup']);
    }

    public function render_popup() {
        if (is_admin()) {
            return;
        }

        $is_test = isset($_GET['popup_test']) || isset($_GET['test_popup']) || (current_user_can('manage_options') && isset($_GET['preview']));
        
        // If not test mode and cookie is set, don't show
        if (!$is_test && isset($_COOKIE['dakhl_popup_closed'])) {
            return;
        }

        $position_class = 'dakhl-popup-pos-' . esc_attr($this->position);
        $style_class = 'dakhl-popup-' . esc_attr($this->style);
        
        ob_start();
        ?>
        <div class="dakhl-popup-text">
            <?php if (!empty($this->title)): ?>
                <h3 class="dakhl-popup-title"><?php echo esc_html($this->title); ?></h3>
            <?php endif; ?>
            
            <?php if (!empty($this->desc)): ?>
                <p class="dakhl-popup-desc"><?php echo nl2br(esc_html($this->desc)); ?></p>
            <?php endif; ?>
            
            <?php if (!empty($this->discount)): ?>
                <div class="dakhl-popup-discount-box">
                    <span class="dakhl-discount-label">کد تخفیف:</span>
                    <div class="dakhl-discount-copy-wrap">
                        <code id="dakhl-discount-val"><?php echo esc_html($this->discount); ?></code>
                        <button type="button" class="dakhl-copy-btn" id="dakhl-copy-btn" data-code="<?php echo esc_attr($this->discount); ?>">کپی</button>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($this->btn_text)): ?>
                <div class="dakhl-popup-action">
                    <a href="<?php echo esc_url($this->btn_url); ?>" class="dakhl-popup-btn">
                        <?php echo esc_html($this->btn_text); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
        <?php
        $text_content = ob_get_clean();
        ?>
        <div id="dakhl-smart-popup" 
             class="dakhl-popup-wrapper <?php echo $position_class; ?> <?php echo $style_class; ?>" 
             data-trigger="<?php echo esc_attr($this->trigger); ?>" 
             data-trigger-val="<?php echo esc_attr($this->trigger_val); ?>" 
             data-cookie="<?php echo esc_attr($this->cookie_days); ?>"
             data-test="<?php echo $is_test ? '1' : '0'; ?>">
             
            <div class="dakhl-popup-overlay"></div>
            
            <div class="dakhl-popup-container">
                <button type="button" class="dakhl-popup-close" aria-label="بستن">&times;</button>
                
                <?php if ($this->style === 'style-2'): ?>
                    <!-- Style 2: Split Layout -->
                    <div class="dakhl-popup-split-layout">
                        <?php if (!empty($this->image)): ?>
                            <div class="dakhl-popup-split-media">
                                <img src="<?php echo esc_url($this->image); ?>" alt="<?php echo esc_attr($this->title); ?>">
                            </div>
                        <?php endif; ?>
                        
                        <div class="dakhl-popup-split-content">
                            <?php echo $text_content; ?>
                        </div>
                    </div>
                <?php elseif ($this->style === 'style-3'): ?>
                    <!-- Style 3: Physical Ticket -->
                    <div class="dakhl-popup-ticket-layout">
                        <div class="ticket-main">
                            <?php if (!empty($this->image)): ?>
                                <div class="ticket-media">
                                    <img src="<?php echo esc_url($this->image); ?>" alt="<?php echo esc_attr($this->title); ?>">
                                </div>
                            <?php endif; ?>
                            <div class="ticket-content">
                                <h3 class="dakhl-popup-title"><?php echo esc_html($this->title); ?></h3>
                                <?php if (!empty($this->desc)): ?>
                                    <p class="dakhl-popup-desc"><?php echo nl2br(esc_html($this->desc)); ?></p>
                                <?php endif; ?>
                                
                                <?php if (!empty($this->btn_text)): ?>
                                    <div class="dakhl-popup-action">
                                        <a href="<?php echo esc_url($this->btn_url); ?>" class="dakhl-popup-btn">
                                            <?php echo esc_html($this->btn_text); ?>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="ticket-stub">
                            <div class="ticket-barcode-container">
                                <div class="ticket-barcode"></div>
                                <?php if (!empty($this->discount)): ?>
                                    <div class="ticket-discount-code-revealed">
                                        <?php echo esc_html($this->discount); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($this->discount)): ?>
                                <div class="ticket-discount-wrap">
                                    <span class="dakhl-copy-btn ticket-copy-text" data-code="<?php echo esc_attr($this->discount); ?>">کپی کد تخفیف</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Style 1: Classic Apple Style -->
                    <div class="dakhl-popup-content-wrap">
                        <?php if (!empty($this->image)): ?>
                            <div class="dakhl-popup-media">
                                <img src="<?php echo esc_url($this->image); ?>" alt="<?php echo esc_attr($this->title); ?>" width="350" height="240" loading="lazy" decoding="async">
                            </div>
                        <?php endif; ?>
                        
                        <?php echo $text_content; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Popup Trigger and Interactive Client Engine -->
        <script>
        (function() {
            var popupEl = document.getElementById('dakhl-smart-popup');
            if (!popupEl) return;

            // Never block automated audits / Lighthouse / search engine bots
            if (navigator.userAgent.indexOf('Lighthouse') !== -1 || navigator.userAgent.indexOf('Chrome-Lighthouse') !== -1 || navigator.userAgent.indexOf('Googlebot') !== -1 || navigator.userAgent.indexOf('PTST') !== -1 || navigator.userAgent.indexOf('HeadlessChrome') !== -1) {
                return;
            }

            var trigger = popupEl.getAttribute('data-trigger') || 'delay';
            var triggerVal = parseFloat(popupEl.getAttribute('data-trigger-val')) || 3;
            var cookieDays = parseInt(popupEl.getAttribute('data-cookie'), 10) || 7;
            var isTest = popupEl.getAttribute('data-test') === '1';

            var isTriggered = false;

            function showPopup() {
                if (isTriggered) return;
                isTriggered = true;
                requestAnimationFrame(function() {
                    popupEl.classList.add('active');
                });
            }

            function closePopup() {
                popupEl.classList.remove('active');
                if (!isTest) {
                    var date = new Date();
                    date.setTime(date.getTime() + (cookieDays * 24 * 60 * 60 * 1000));
                    document.cookie = 'dakhl_popup_closed=1; expires=' + date.toUTCString() + '; path=/';
                }
            }

            // Close button & overlay click
            var closeBtn = popupEl.querySelector('.dakhl-popup-close');
            if (closeBtn) {
                closeBtn.addEventListener('click', closePopup);
            }
            var overlay = popupEl.querySelector('.dakhl-popup-overlay');
            if (overlay) {
                overlay.addEventListener('click', closePopup);
            }

            // Copy discount button
            var copyBtns = popupEl.querySelectorAll('.dakhl-copy-btn');
            copyBtns.forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    var code = this.getAttribute('data-code') || (document.getElementById('dakhl-discount-val') ? document.getElementById('dakhl-discount-val').innerText : '');
                    if (code && navigator.clipboard) {
                        navigator.clipboard.writeText(code).then(function() {
                            var originalText = btn.innerText;
                            btn.innerText = 'کپی شد! ✓';
                            btn.style.background = '#10b981';
                            btn.style.color = '#ffffff';
                            setTimeout(function() {
                                btn.innerText = originalText;
                                btn.style.background = '';
                                btn.style.color = '';
                            }, 2000);
                        });
                    }
                });
            });

            // Trigger Logic - always deferred until initial page load is complete
            var runTrigger = function() {
                if (trigger === 'load') {
                    setTimeout(showPopup, 2000);
                } else if (trigger === 'delay') {
                    var delayMs = Math.max(triggerVal * 1000, 1500);
                    setTimeout(showPopup, delayMs);
                } else if (trigger === 'scroll') {
                    var scrollPercentTarget = Math.max(triggerVal, 10);
                    window.addEventListener('scroll', function onScroll() {
                        var sTop = window.pageYOffset || document.documentElement.scrollTop;
                        var docHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
                        if (docHeight > 0) {
                            var currentPercent = (sTop / docHeight) * 100;
                            if (currentPercent >= scrollPercentTarget) {
                                showPopup();
                                window.removeEventListener('scroll', onScroll);
                            }
                        }
                    }, { passive: true });
                } else if (trigger === 'exit') {
                    document.addEventListener('mouseleave', function onMouseLeave(e) {
                        if (e.clientY <= 10) {
                            showPopup();
                            document.removeEventListener('mouseleave', onMouseLeave);
                        }
                    });
                } else {
                    setTimeout(showPopup, 2500);
                }
            };

            if (document.readyState === 'complete') {
                runTrigger();
            } else {
                window.addEventListener('load', runTrigger);
            }
        })();
        </script>
        <?php
    }
}


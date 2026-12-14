<?php
/**
 * Mobile Offcanvas Navigation Drawer for Dakhl Theme (Full Screen Aesthetic)
 * 
 * @package Dakhl
 */

use Dakhl\Core\Helper;
?>

<div class="dakhl-mobile-drawer-overlay" id="dakhl-mobile-drawer-overlay"></div>

<div class="dakhl-mobile-drawer" id="dakhl-mobile-drawer">
    <div class="dakhl-drawer-header">
        <button type="button" class="dakhl-drawer-close" id="dakhl-mobile-drawer-close" aria-label="بستن منو">
            <?php echo Helper::get_icon('close'); ?>
        </button>
    </div>

    <div class="dakhl-drawer-body">
        <nav class="dakhl-mobile-nav">
            <?php
            if (has_nav_menu('primary_menu')) {
                wp_nav_menu([
                    'theme_location' => 'primary_menu',
                    'container'      => false,
                    'menu_class'     => 'dakhl-mobile-menu-list',
                    'walker'         => new \Dakhl\Core\MenuWalker(),
                    'fallback_cb'    => '__return_false',
                ]);
            } else {
                echo '<ul class="dakhl-mobile-menu-list">';
                echo '<li><a href="' . esc_url(admin_url('nav-menus.php')) . '" style="color:#f43f5e;">+ تنظیم منوی موبایل</a></li>';
                echo '</ul>';
            }
            ?>
        </nav>
        
        <?php
        $show_socials = Helper::get_option('mobile_drawer_socials_enable', '1');
        $socials_title = Helper::get_option('mobile_drawer_socials_title', 'ما رو در شبکه‌های اجتماعی دنبال کنید');
        $socials_json = Helper::get_option('mobile_drawer_socials_items', '');
        $socials_items = !empty($socials_json) ? json_decode($socials_json, true) : [];
        if (empty($socials_items) || !is_array($socials_items)) {
            $socials_items = [
                ['title' => 'اینستاگرام', 'icon' => 'instagram', 'url' => '#', 'color' => '#E1306C'],
                ['title' => 'توییتر / X', 'icon' => 'twitter', 'url' => '#', 'color' => '#1DA1F2'],
                ['title' => 'تلگرام', 'icon' => 'telegram', 'url' => '#', 'color' => '#2AABEE'],
            ];
        }

        if ($show_socials === '1' && !empty($socials_items)) :
        ?>
            <div class="dakhl-drawer-footer">
                <?php if (!empty($socials_title)) : ?>
                    <p class="dakhl-drawer-slogan"><?php echo esc_html($socials_title); ?></p>
                <?php endif; ?>
                <div class="dakhl-drawer-socials">
                    <?php foreach ($socials_items as $s_net) : 
                        $net_title = isset($s_net['title']) ? $s_net['title'] : '';
                        $net_icon  = !empty($s_net['icon']) ? $s_net['icon'] : 'sparkles';
                        $net_url   = !empty($s_net['url']) ? $s_net['url'] : '#';
                        $net_color = !empty($s_net['color']) ? $s_net['color'] : '';
                    ?>
                        <a href="<?php echo esc_url($net_url); ?>" aria-label="<?php echo esc_attr($net_title); ?>" title="<?php echo esc_attr($net_title); ?>" target="_blank" rel="noopener noreferrer" style="<?php echo !empty($net_color) ? 'color: ' . esc_attr($net_color) . ';' : ''; ?>">
                            <?php echo Helper::get_icon($net_icon); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {

    // Accordion Logic for Mobile Menu Submenus (Multi-level support)
    setTimeout(() => {
        const menuItems = document.querySelectorAll('.dakhl-mobile-menu-list .menu-item-has-children');
        
        // Helper to update all ancestor sub-menus
        function updateAncestors(el) {
            let p = el.parentElement ? el.parentElement.closest('.sub-menu.open') : null;
            while (p) {
                p.style.maxHeight = 'none';
                p = p.parentElement ? p.parentElement.closest('.sub-menu.open') : null;
            }
        }

        function closeSubmenuNode(sub, btn) {
            if (!sub || !btn) return;
            
            // Close all nested children first
            const childToggles = sub.querySelectorAll('.dakhl-submenu-toggle.active');
            childToggles.forEach(ct => ct.classList.remove('active'));
            
            const childSubmenus = sub.querySelectorAll('.sub-menu.open');
            childSubmenus.forEach(cs => {
                cs.classList.remove('open');
                cs.style.maxHeight = '0px';
            });

            // Smooth close current submenu
            sub.style.maxHeight = sub.scrollHeight + 'px';
            void sub.offsetHeight; // Force reflow
            sub.classList.remove('open');
            btn.classList.remove('active');
            sub.style.maxHeight = '0px';
        }

        function openSubmenuNode(sub, btn, itemEl) {
            if (!sub || !btn) return;
            
            btn.classList.add('active');
            sub.classList.add('open');
            sub.style.maxHeight = sub.scrollHeight + 'px';
            
            // Expand all open ancestors so they don't clip this child
            let p = sub.parentElement ? sub.parentElement.closest('.sub-menu.open') : null;
            while (p) {
                p.style.maxHeight = (p.scrollHeight + sub.scrollHeight + 500) + 'px';
                p = p.parentElement ? p.parentElement.closest('.sub-menu.open') : null;
            }
            
            // After transition finishes, set maxHeight to 'none' for unlimited nesting growth
            setTimeout(() => {
                if (sub.classList.contains('open')) {
                    sub.style.maxHeight = 'none';
                    updateAncestors(sub);
                }
            }, 450);

            // Smooth scroll into view if needed
            setTimeout(() => {
                const drawerBody = document.querySelector('.dakhl-drawer-body');
                if (drawerBody && itemEl) {
                    const rect = itemEl.getBoundingClientRect();
                    const bodyRect = drawerBody.getBoundingClientRect();
                    if (rect.bottom > bodyRect.bottom - 40) {
                        drawerBody.scrollBy({
                            top: (rect.bottom - bodyRect.bottom) + 60,
                            behavior: 'smooth'
                        });
                    }
                }
            }, 150);
        }

        menuItems.forEach(item => {
            // Create toggle button +
            const toggleBtn = document.createElement('span');
            toggleBtn.className = 'dakhl-submenu-toggle';
            toggleBtn.innerHTML = '+';
            
            // Insert toggle button into the item
            item.insertBefore(toggleBtn, item.firstChild);
            
            const submenu = item.querySelector(':scope > .sub-menu');
            if (submenu) {
                // Initial state
                submenu.style.maxHeight = '0px';
                submenu.style.transition = 'max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1)';
                
                const handleToggle = function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const isOpen = toggleBtn.classList.contains('active');
                    
                    if (isOpen) {
                        closeSubmenuNode(submenu, toggleBtn);
                    } else {
                        // Close other open siblings at the same level
                        const parentUl = item.closest('ul');
                        if (parentUl) {
                            const openSiblings = parentUl.querySelectorAll(':scope > .menu-item-has-children > .dakhl-submenu-toggle.active');
                            openSiblings.forEach(siblingBtn => {
                                if (siblingBtn !== toggleBtn) {
                                    const siblingItem = siblingBtn.closest('.menu-item-has-children');
                                    const siblingSubmenu = siblingItem ? siblingItem.querySelector(':scope > .sub-menu') : null;
                                    if (siblingSubmenu) {
                                        closeSubmenuNode(siblingSubmenu, siblingBtn);
                                    }
                                }
                            });
                        }

                        openSubmenuNode(submenu, toggleBtn, item);
                    }
                };

                toggleBtn.addEventListener('click', handleToggle);
                
                // Also trigger toggle if empty space (the li itself) is clicked, but NOT the link
                item.addEventListener('click', function(e) {
                    if (e.target === item) {
                        handleToggle(e);
                    }
                });
            }
        });
    }, 100);
});
</script>

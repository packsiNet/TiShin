<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles custom Theme Builder templates (Header, Footer, etc.)
 */
class ThemeBuilder {

    public function __construct() {
        add_action('init', [$this, 'register_template_cpt']);
        add_action('admin_menu', [$this, 'add_admin_submenu'], 99);
        add_action('admin_init', [$this, 'force_elementor_support']);
    }

    /**
     * Register Custom Post Type for Templates
     */
    public function register_template_cpt() {
        $labels = [
            'name'               => _x('قالب‌های رخسار', 'post type general name', 'dakhl'),
            'singular_name'      => _x('قالب', 'post type singular name', 'dakhl'),
            'menu_name'          => _x('قالب‌های رخسار', 'admin menu', 'dakhl'),
            'name_admin_bar'     => _x('قالب رخسار', 'add new on admin bar', 'dakhl'),
            'add_new'            => _x('افزودن قالب جدید', 'template', 'dakhl'),
            'add_new_item'       => __('افزودن قالب جدید', 'dakhl'),
            'new_item'           => __('قالب جدید', 'dakhl'),
            'edit_item'          => __('ویرایش قالب', 'dakhl'),
            'view_item'          => __('نمایش قالب', 'dakhl'),
            'all_items'          => __('همه قالب‌ها', 'dakhl'),
            'search_items'       => __('جستجوی قالب‌ها', 'dakhl'),
            'not_found'          => __('قالبی یافت نشد.', 'dakhl'),
            'not_found_in_trash' => __('قالبی در زباله‌دان یافت نشد.', 'dakhl'),
        ];

        $args = [
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => false, // We will add it as a submenu to our theme settings
            'query_var'          => true,
            'rewrite'            => ['slug' => 'dakhl-template'],
            'capability_type'    => 'post',
            'has_archive'        => false,
            'hierarchical'       => false,
            'menu_position'      => null,
            'supports'           => ['title', 'editor', 'elementor'], // Elementor support
        ];

        register_post_type('dakhl_template', $args);
        
        // Ensure rewrite rules are flushed if not already
        if (get_option('dakhl_template_flushed') !== 'yes') {
            flush_rewrite_rules();
            update_option('dakhl_template_flushed', 'yes');
        }
    }

    /**
     * Add submenu under the main theme settings menu
     */
    public function add_admin_submenu() {
        // Change from native post_type list to custom page
        add_submenu_page(
            'dakhl-settings',
            __('قالب‌ساز رخسار', 'dakhl'),
            __('قالب‌ساز رخسار', 'dakhl'),
            'manage_options',
            'dakhl-theme-builder',
            [$this, 'render_theme_builder_page']
        );
    }
    
    /**
     * Render the Custom Theme Builder Page
     */
    public function render_theme_builder_page() {
        // Include the custom view for Theme Builder
        require_once get_template_directory() . '/inc/Admin/views/theme-builder-page.php';
    }
    
    /**
     * Force Elementor to support dakhl_template CPT by default
     */
    public function force_elementor_support() {
        $cpt_support = get_option('elementor_cpt_support', ['page', 'post']);
        if (!in_array('dakhl_template', $cpt_support)) {
            $cpt_support[] = 'dakhl_template';
            update_option('elementor_cpt_support', $cpt_support);
        }
    }
}

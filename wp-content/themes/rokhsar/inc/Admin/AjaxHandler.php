<?php
namespace Dakhl\Admin;

use Dakhl\Core\Helper;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * AJAX Handler for saving Dakhl theme settings
 */
class AjaxHandler {

    public function __construct() {
        add_action('wp_ajax_dakhl_save_options', [$this, 'save_options']);
        add_action('wp_ajax_dakhl_create_builder_template', [$this, 'create_builder_template']);
        add_action('wp_ajax_dakhl_delete_builder_template', [$this, 'delete_builder_template']);
        add_action('wp_ajax_dakhl_get_icon_svg', [$this, 'get_icon_svg']);
        add_action('wp_ajax_dakhl_subscribe_newsletter', [$this, 'subscribe_newsletter']);
        add_action('wp_ajax_nopriv_dakhl_subscribe_newsletter', [$this, 'subscribe_newsletter']);
        add_action('wp_ajax_dakhl_delete_newsletter_subscriber', [$this, 'delete_newsletter_subscriber']);
        add_action('wp_ajax_dakhl_clear_newsletter_subscribers', [$this, 'clear_newsletter_subscribers']);
        add_action('wp_ajax_dakhl_export_newsletter_csv', [$this, 'export_newsletter_csv']);
        add_action('admin_post_dakhl_export_newsletter_csv', [$this, 'export_newsletter_csv']);
        add_action('admin_post_dakhl_export_theme_options', [$this, 'export_theme_options']);
        add_action('wp_ajax_dakhl_import_theme_options', [$this, 'import_theme_options']);
        add_action('wp_ajax_dakhl_test_sms', [$this, 'test_sms']);
        add_action('wp_ajax_dakhl_get_sms_logs', [$this, 'get_sms_logs']);
        add_action('wp_ajax_dakhl_clear_sms_logs', [$this, 'clear_sms_logs']);
        add_action('wp_ajax_dakhl_purge_cache_ajax', [$this, 'purge_cache_ajax']);
        add_action('wp_ajax_dakhl_get_cache_stats', [$this, 'get_cache_stats']);
        add_action('wp_ajax_dakhl_clear_php_error', [$this, 'clear_php_error']);
    }

    /**
     * Get Icon SVG dynamically for live preview
     */
    public function get_icon_svg() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dakhl_admin_nonce')) {
            wp_send_json_error();
        }
        $icon = isset($_POST['icon']) ? sanitize_text_field($_POST['icon']) : '';
        if (empty($icon)) {
            wp_send_json_error();
        }
        $svg = \Dakhl\Core\Helper::get_icon($icon);
        if (!empty($svg)) {
            wp_send_json_success($svg);
        } else {
            wp_send_json_error();
        }
    }

    /**
     * Save options via AJAX
     */
    public function save_options() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dakhl_admin_nonce')) {
            wp_send_json_error(['message' => __('خطای امنیتی. لطفاً صفحه را تازه‌سازی کنید.', 'dakhl')]);
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('شما اجازه دسترسی به این بخش را ندارید.', 'dakhl')]);
        }

        if (!\Dakhl\Core\Helper::is_license_active()) {
            wp_send_json_error(['message' => __('لایسنس قالب رخسار فعال نیست. امکان ذخیره تغییرات وجود ندارد.', 'dakhl')]);
        }

        parse_str(wp_unslash($_POST['form_data']), $form_fields);

        $allowed_keys = [
            'elementor_header_id',
            'elementor_footer_id',
            'elementor_single_post_id',
            'elementor_archive_id',
            'elementor_404_id',
            'elementor_single_product_id',
            'elementor_shop_archive_id',
            'shop_pagination_type',
            'shop_products_per_page',
            'header_style',
            'header_topbar_enable',
            'header_topbar_type',
            'header_topbar_image',
            'header_topbar_image_mobile',
            'header_topbar_height_desktop',
            'header_topbar_height_mobile',
            'header_topbar_text',
            'header_topbar_badge_text',
            'header_topbar_btn_text',
            'header_topbar_url',
            'header_topbar_target',
            'header_topbar_animation',
            'header_topbar_bg_color',
            'header_topbar_text_color',
            'header_topbar_badge_bg',
            'header_topbar_badge_color',
            'header_topbar_dismissible',
            'header_topbar_display_pages',
            'header_bg_color',
            'header_text_color',
            'header_padding_top',
            'header_padding_bottom',
            'header_border_bottom',
            'header_logo_type',
            'header_logo_text',
            'header_logo_badge',
            'header_logo_badge_color',
            'header_logo_image',
            'header_logo_height',
            'header_search_placeholder',
            'header_show_search',
            'header_search_enable_banner',
            'header_search_banner_image',
            'header_search_banner_url',
            'header_search_enable_popular',
            'header_search_popular_keywords',
            'header_show_cart',
            'header_cart_icon',
            'header_show_phone',
            'header_phone_number',
            'header_phone_icon',
            'header_show_user_panel',
            'header_user_btn_text',
            'header_user_btn_url',
            'header_user_icon',
            'header_show_categories',
            'header_categories_title',
            'header_sticky',
            'header_blur_effect',
            'header_push_content',
            'mobile_show_bottom_bar',
            'mobile_bottom_nav_display_mode',
            'mobile_bottom_nav_specific_pages',
            'mobile_bottom_nav_hide_on_product',
            'mobile_bottom_nav_hide_on_cart_checkout',
            'mobile_bottom_nav_style',
            'mobile_bottom_nav_show_labels',
            'mobile_bottom_nav_theme',
            'mobile_bottom_nav_bg_color',
            'mobile_bottom_nav_text_color',
            'mobile_bottom_nav_active_color',
            'mobile_bottom_nav_badge_color',
            'mobile_bottom_nav_badge_style',
            'mobile_bottom_nav_items',
            'mobile_header_services_enable',
            'mobile_header_search',
            'mobile_header_primary_color',
            'mobile_header_menu_icon',
            'mobile_header_services_items',
            'mobile_search_placeholder_text',
            'mobile_search_show_logo',
            'mobile_search_logo_img',
            'mobile_search_logo_height',
            'mobile_search_banner_image',
            'mobile_search_banner_url',
            'mobile_search_popular_tags',
            'mobile_drawer_socials_enable',
            'mobile_drawer_socials_title',
            'mobile_drawer_socials_gradient',
            'mobile_drawer_socials_bg',
            'mobile_drawer_socials_items',
            'auth_enable_sms',
            'auth_terms_enable',
            'auth_terms_page_id',
            'auth_terms_text',
            'auth_sms_provider',
            'auth_pattern_code',
            'auth_melipayamak_username',
            'auth_melipayamak_password',
            'auth_ippanel_username',
            'auth_ippanel_password',
            'auth_ippanel_apikey',
            'auth_ippanel_from',
            'auth_ippanel_pattern',
            'auth_ippanel_param',
            'auth_onlinepayamak_apikey',
            'auth_onlinepayamak_template',
            'auth_onlinepayamak_param',
            'auth_onlinepayamak_type',
            'auth_onlinepayamak_sender',
            'auth_kavenegar_apikey',
            'auth_kavenegar_sender',
            'sms_admin_phones',
            'sms_event_customer_order_placed_enabled',
            'sms_event_customer_order_placed_pattern',
            'sms_event_customer_order_placed_text',
            'sms_event_customer_order_processing_enabled',
            'sms_event_customer_order_processing_pattern',
            'sms_event_customer_order_processing_text',
            'sms_event_customer_order_completed_enabled',
            'sms_event_customer_order_completed_pattern',
            'sms_event_customer_order_completed_text',
            'sms_event_customer_order_cancelled_enabled',
            'sms_event_customer_order_cancelled_pattern',
            'sms_event_customer_order_cancelled_text',
            'sms_event_customer_order_shipped_enabled',
            'sms_event_customer_order_shipped_pattern',
            'sms_event_customer_order_shipped_text',
            'sms_event_customer_ticket_reply_enabled',
            'sms_event_customer_ticket_reply_pattern',
            'sms_event_customer_ticket_reply_text',
            'sms_event_customer_welcome_register_enabled',
            'sms_event_customer_welcome_register_pattern',
            'sms_event_customer_welcome_register_text',
            'sms_event_admin_order_placed_enabled',
            'sms_event_admin_order_placed_pattern',
            'sms_event_admin_order_placed_text',
            'sms_event_admin_ticket_created_enabled',
            'sms_event_admin_ticket_created_pattern',
            'sms_event_admin_ticket_created_text',
            'sms_event_admin_low_stock_enabled',
            'sms_event_admin_low_stock_pattern',
            'sms_event_admin_low_stock_text',
            'sms_event_admin_no_stock_enabled',
            'sms_event_admin_no_stock_pattern',
            'sms_event_admin_no_stock_text',
            'custom_login_enable',
            'custom_login_slug',
            'custom_login_redirect_slug',
            'custom_login_disable_wp_admin_redirect',
            'footer_copyright',
            'footer_desktop_accent_color',
            'footer_desktop_btn_color',
            'footer_desktop_bg_color',
            'footer_desktop_custom_logo',
            'footer_desktop_logo_img',
            'footer_desktop_logo_height',
            'footer_desktop_phone_text',
            'footer_desktop_hours_text',
            'footer_desktop_back_to_top_enable',
            'footer_desktop_back_to_top_text',
            'footer_desktop_features_enable',
            'footer_desktop_features_hover_color',
            'footer_desktop_features_items',
            'footer_desktop_newsletter_enable',
            'footer_desktop_social_title',
            'footer_desktop_social_items',
            'footer_desktop_newsletter_title',
            'footer_desktop_badges_enable',
            'footer_desktop_badges_items',
            'footer_desktop_seo_enable',
            'footer_desktop_seo_title',
            'footer_desktop_seo_text',
            'footer_mobile_contact_enable',
            'footer_mobile_contact_title',
            'footer_mobile_contact_subtitle',
            'footer_mobile_contact_phone',
            'footer_mobile_contact_btn_text',
            'footer_mobile_accordion_enable',
            'footer_app_enable',
            'footer_app_title',
            'footer_app_subtitle',
            'footer_app_badge_text',
            'footer_app_apk_url',
            'footer_app_bazaar_url',
            'footer_app_myket_url',
            'footer_app_direct_btn_text',
            'pwa_enable',
            'pwa_name',
            'pwa_short_name',
            'pwa_desc',
            'pwa_theme_color',
            'pwa_bg_color',
            'pwa_icon_id',
            'pwa_prompt_enable',
            'pwa_ios_guide_enable',
            'pwa_notice_enable',
            'pwa_notice_title',
            'pwa_notice_desc',
            'pwa_notice_btn_text',
            'pwa_notice_cookie_days',
            'pwa_notice_icon_id',
            'footer_pwa_enable',
            'footer_pwa_title',
            'footer_pwa_subtitle',
            'footer_pwa_bazaar_url',
            'footer_pwa_myket_url',
            'invoice_enable',
            'invoice_shop_name',
            'invoice_shop_label',
            'invoice_shop_logo',
            'invoice_shop_state',
            'invoice_shop_city',
            'invoice_shop_address',
            'invoice_shop_postcode',
            'invoice_shop_email',
            'invoice_shop_phone',
            'invoice_shop_economic_code',
            'invoice_shop_reg_number',
            'invoice_paper_size',
            'invoice_paper_orientation',
            'invoice_print_margin',
            'invoice_preview_enable',
            'invoice_btn_order_list',
            'invoice_btn_single_order',
            'invoice_btn_bulk_action',
            'invoice_btn_thankyou',
            'invoice_btn_my_account',
            'invoice_checkout_checkbox',
            'invoice_checkout_checkbox_label',
            'invoice_show_logo',
            'invoice_show_title',
            'invoice_title_text',
            'invoice_show_barcode',
            'invoice_show_customer_ncode',
            'invoice_ncode_meta_key',
            'invoice_show_customer_note',
            'invoice_show_product_image',
            'invoice_show_total_in_words',
            'invoice_show_discount_percent',
            'invoice_footer_custom_text',
            'invoice_show_stamp_signature',
            'invoice_stamp_signature_img',
            'shipping_label_enable',
            'shipping_label_paper_size',
            'shipping_label_paper_orientation',
            'shipping_label_print_margin',
            'shipping_label_preview_enable',
            'shipping_label_btn_order_list',
            'shipping_label_btn_single_order',
            'shipping_label_btn_bulk_action',
            'shipping_label_show_logo',
            'shipping_label_show_sender_address',
            'shipping_label_show_sender_website',
            'shipping_label_show_payment_method',
            'shipping_label_show_shipping_method',
            'shipping_label_show_order_id',
            'shipping_label_show_print_date',
            'shipping_label_show_customer_note',
            'shipping_label_show_barcode',
            'shipping_label_sender_name',
            'shipping_label_sender_address',
            'shipping_label_sender_postcode',
            'shipping_label_sender_phone',
            'shipping_label_sender_email',
            'shipping_label_sender_website',
            'shipping_label_sender_logo',
            'checkout_postcode_required',
            'checkout_national_code_enable',
            'checkout_national_code_required',
            'checkout_plaque_enable',
            'checkout_plaque_required',
            'checkout_unit_enable',
            'checkout_unit_required',
            'checkout_address_required',
            'checkout_city_required',
            'checkout_name_required',
            'free_shipping_threshold_enable',
            'free_shipping_threshold_amount',
            'free_shipping_ignore_discounts',
            'product_btn_cart_text',
            'product_btn_variable_text',
            'product_btn_cart_bg',
            'product_btn_cart_color',
            'product_btn_cart_hover_bg',
            'call_for_price_default_phone',
            'call_for_price_default_btn_text',
            'call_for_price_default_price_text',
            'call_for_price_btn_bg',
            'call_for_price_btn_color',
            'call_for_price_btn_hover_bg',
            'product_btn_specs_text',
            'product_btn_specs_color',
            'product_read_more_text',
            'product_read_less_text',
            'product_read_more_color',
            'product_guarantees_enable',
            'product_guarantee_1_text',
            'product_guarantee_1_icon',
            'product_guarantee_2_text',
            'product_guarantee_2_icon',
            'product_guarantee_3_text',
            'product_guarantee_3_icon',
            'product_guarantee_4_text',
            'product_guarantee_4_icon',
            'product_btn_add_review_text',
            'product_btn_add_review_color',
            'product_btn_submit_review_text',
            'product_btn_submit_review_color',
            'product_rating_stars_color',
            'product_desktop_buy_box_enable',
            'product_mobile_sticky_buy_bar',
            'product_quantity_input_enable',
            'product_video_banner_title',
            'product_video_banner_color',
            'social_proof_enable',
            'social_proof_duration',
            'social_proof_pause_hover',
            'social_proof_dynamic_numbers',
            'social_proof_bg_color',
            'social_proof_text_color',
            'social_proof_border_color',
            'social_proof_messages',
            'dynamic_pricing_enable',
            'dynamic_pricing_wholesale_enable',
            'dynamic_pricing_wholesale_role_name',
            'dynamic_pricing_prevent_coupon_stacking',
            'dynamic_pricing_cart_progress_enable',
            'dynamic_pricing_cart_progress_threshold',
            'dynamic_pricing_cart_progress_reward_text',
            'dynamic_pricing_table_title',
            'live_sales_enable',
            'live_sales_display_scope',
            'live_sales_interval',
            'live_sales_duration',
            'live_sales_position',
            'live_sales_theme',
            'live_sales_bg_custom',
            'live_sales_border_custom',
            'live_sales_items',
            'primary_color',
            'secondary_color',
            'accent_color',
            'custom_css',
            'custom_js_header',
            'custom_js_footer',
            'custom_php',
            'custom_php_enable',
            'site_font_type',
            'site_custom_font_name',
            'site_custom_font_woff2',
            'site_custom_font_woff',
            'site_custom_font_ttf',
            'site_custom_font_apply_admin',
            'site_font_toman_mode',
            'site_font_has_toman_badge',
            'header_menu_hover_style',
            'header_menu_accent_color',
            'header_category_btn_bg',
            'header_category_btn_color',
            'header_category_btn_icon',
            'header_category_btn_style',
            'mega_menu_style',
            'mega_menu_columns',
            'mega_menu_tab_accent_color',
            'mega_menu_compact_mode',
            'mega_menu_banner_enable',
            'mega_menu_banner_type',
            'mega_menu_banner_gradient',
            'mega_menu_banner_custom_gradient',
            'mega_menu_banner_title',
            'mega_menu_banner_subtitle',
            'mega_menu_banner_link_text',
            'mega_menu_banner_link_url',
            'mega_menu_banner_image',
            'mega_menu_banner_image_url',
            'popup_enable',
            'popup_style',
            'popup_title',
            'popup_desc',
            'popup_image',
            'popup_discount_code',
            'popup_btn_text',
            'popup_btn_url',
            'popup_position',
            'popup_trigger',
            'popup_trigger_value',
            'popup_cookie_days',
            'webp_enable',
            'webp_quality',
            'image_resize_large',
            'image_max_width',
            'image_backup_original',
            'cache_enable',
            'cache_ttl',
            'cache_max_files',
            'cache_max_size_mb',
            'cache_strip_query',
            'live_chat_enable',
            'live_chat_display_pages',
            'live_chat_position',
            'live_chat_primary_color',
            'live_chat_agent_name',
            'live_chat_welcome_msg',
            'live_chat_tooltip_enable',
            'live_chat_tooltip_text',
            'live_chat_preset',
            'live_chat_grad_start',
            'live_chat_grad_mid',
            'live_chat_grad_end',
            'live_chat_border_color',
            'live_chat_text_color',
            'live_chat_icon_color',
            'ticketing_enable',
            'ticketing_dashboard_card',
            'ticketing_preset',
            'ticketing_accent_color',
            'ticketing_user_bubble_bg',
            'ticketing_user_bubble_txt',
            'ticketing_admin_bubble_bg',
            'ticketing_admin_bubble_txt',
            'ticketing_bubble_radius',
            'ticketing_max_file_size',
            'ticketing_notify_admin',
            'ticketing_notify_user',
            'ticketing_departments',
            'ticketing_canned_responses',
            'preloader_enable',
            'preloader_style',
            'preloader_bg_color',
            'preloader_accent_color',
            'preloader_speed',
            'national_internet_enable',
            'national_internet_mode',
            'national_internet_timeout',
            'national_block_google_fonts',
            'national_disable_gravatar',
            'national_internet_whitelist',
            // Contact Page Keys
            'contact_page_enable_hero',
            'contact_page_badge_text',
            'contact_page_title',
            'contact_page_subtitle',
            'contact_page_phone_1',
            'contact_page_phone_1_label',
            'contact_page_phone_2',
            'contact_page_phone_2_label',
            'contact_page_mobile',
            'contact_page_mobile_label',
            'contact_page_work_hours_weekday',
            'contact_page_work_hours_weekend',
            'contact_page_address',
            'contact_page_postal_code',
            'contact_page_province_city',
            'contact_page_email_support',
            'contact_page_email_sales',
            'contact_page_social_telegram',
            'contact_page_social_whatsapp',
            'contact_page_social_instagram',
            'contact_page_social_eitaa',
            'contact_page_social_bale',
            'contact_page_social_rubika',
            'contact_page_socials_items',
            'contact_page_form_enable',
            'contact_page_form_title',
            'contact_page_form_desc',
            'contact_page_form_email_recipient',
            'contact_page_map_enable',
            'contact_page_map_iframe',
            'contact_page_map_neshan_url',
            'contact_page_map_balad_url',
            'contact_page_map_google_url',
            'contact_page_faq_enable',
            'contact_page_faq_items',
            'contact_page_faq_q1',
            'contact_page_faq_a1',
            'contact_page_faq_q2',
            'contact_page_faq_a2',
            'contact_page_faq_q3',
            'contact_page_faq_a3',
            'contact_page_faq_q4',
            'contact_page_faq_a4',
            'blog_archive_badge',
            'blog_archive_title',
            'blog_archive_subtitle',
            'blog_archive_enable_featured',
            'blog_archive_featured_post_id',
            'blog_archive_enable_sidebar',
            'blog_archive_enable_reading_time',
            'blog_archive_posts_per_page',
            'single_post_enable_progress',
            'single_post_enable_toc',
            'single_post_enable_sidebar',
            'single_post_enable_author_box',
            'single_post_enable_feedback_box',
            'single_post_enable_social_share',
            'single_post_enable_post_nav',
            'single_post_enable_related_posts',
            'single_post_enable_floating_mobile',
            // Returns Policy Page Keys
            'returns_page_enable_hero',
            'returns_page_badge_text',
            'returns_page_title',
            'returns_page_subtitle',
            'returns_page_enable_bento',
            'returns_page_bento_1_title',
            'returns_page_bento_1_desc',
            'returns_page_bento_2_title',
            'returns_page_bento_2_desc',
            'returns_page_bento_3_title',
            'returns_page_bento_3_desc',
            'returns_page_enable_steps',
            'returns_page_steps_badge',
            'returns_page_steps_title',
            'returns_page_steps_desc',
            'returns_page_step_1_title',
            'returns_page_step_1_desc',
            'returns_page_step_2_title',
            'returns_page_step_2_desc',
            'returns_page_step_3_title',
            'returns_page_step_3_desc',
            'returns_page_step_4_title',
            'returns_page_step_4_desc',
            'returns_page_bento_items',
            'returns_page_steps_items',
            'returns_page_enable_rules',
            'returns_page_rules_badge',
            'returns_page_rules_title',
            'returns_page_rules_desc',
            'returns_page_rules_items',
            'returns_page_enable_warning',
            'returns_page_warning_title',
            'returns_page_warning_desc',
            'returns_page_faq_enable',
            'returns_page_faq_badge',
            'returns_page_faq_title',
            'returns_page_faq_desc',
            'returns_page_faq_items',
            'returns_page_enable_cta',
            'returns_page_cta_title',
            'returns_page_cta_desc',
            'returns_page_cta_btn_text',
            'returns_page_cta_btn_url',
            // About Us Page Options
            'about_page_enable_hero',
            'about_page_badge_text',
            'about_page_title',
            'about_page_subtitle',
            'about_page_story_text',
            'about_page_hero_image',
            'about_page_visual_tag_title',
            'about_page_visual_tag_subtitle',
            'about_page_visual_tag_icon',
            'about_page_exp_years',
            'about_page_exp_label',
            'about_page_enable_highlights',
            'about_page_highlights_items',
            'about_page_enable_stats',
            'about_page_stats_items',
            'about_page_enable_values',
            'about_page_values_badge',
            'about_page_values_title',
            'about_page_values_desc',
            'about_page_values_items',
            'about_page_enable_timeline',
            'about_page_timeline_badge',
            'about_page_timeline_title',
            'about_page_timeline_desc',
            'about_page_timeline_items',
            'about_page_enable_team',
            'about_page_team_badge',
            'about_page_team_title',
            'about_page_team_desc',
            'about_page_team_items',
            'about_page_enable_certs',
            'about_page_certs_badge',
            'about_page_certs_title',
            'about_page_certs_desc',
            'about_page_certs_items',
            'about_page_certs_custom_html',
            'about_page_enable_cta',
            'about_page_cta_title',
            'about_page_cta_desc',
            'about_page_cta_btn_text',
            'about_page_cta_btn_url',
            'about_page_cta_btn2_text',
            'about_page_cta_btn2_url',
            // Post & Order Tracking Page Keys (رهگیری مرسولات و سفارشات)
            'tracking_page_enable_hero',
            'tracking_page_badge_text',
            'tracking_page_title',
            'tracking_page_subtitle',
            'tracking_enable_order_tab',
            'tracking_enable_post_tab',
            'tracking_require_phone',
            'tracking_order_title',
            'tracking_order_desc',
            'tracking_post_title',
            'tracking_post_desc',
            'tracking_enable_demo_btn',
            'tracking_demo_order_id',
            'tracking_demo_phone',
            'tracking_demo_barcode',
            // Size Guide Keys (راهنمای جامع سایز بندی)
            'size_guide_enable',
            'size_guide_display_pages',
            'size_guide_show_on_product',
            'size_guide_btn_text',
            'size_guide_btn_bg',
            'size_guide_btn_color',
            'size_guide_btn_hover_bg',
            'size_guide_preset',
            'size_guide_grad_start',
            'size_guide_grad_mid',
            'size_guide_grad_end',
            'size_guide_border_color',
            'size_guide_text_color',
            'size_guide_subtext_color',
            'size_guide_btn_bottom',
            'size_guide_btn_left',
            'size_guide_btn_right',
            'size_guide_show_mobile',
            'size_guide_modal_title',
            'size_guide_modal_subtitle',
            'size_guide_modal_accent',
            'size_guide_calc_enable',
            'size_guide_calc_title',
            'size_guide_tab1_enable',
            'size_guide_tab1_title',
            'size_guide_tab2_enable',
            'size_guide_tab2_title',
            'size_guide_tab3_enable',
            'size_guide_tab3_title',
            'size_guide_steps_enable',
            'size_guide_steps_title',
            'size_guide_step_1',
            'size_guide_step_2',
            'size_guide_step_3',
            'size_guide_step_4',
            'size_guide_tips_enable',
            'size_guide_tips_title',
            'size_guide_tips_text',
            // Price History (نمودار تغییرات قیمت)
            'product_price_history_enable',
            'price_history_box_title',
            'price_history_box_subtitle',
            'price_history_preset',
            'price_history_grad_start',
            'price_history_grad_mid',
            'price_history_grad_end',
            'price_history_border_color',
            'price_history_text_color',
            'price_history_subtext_color',
            'price_history_accent',
        ];

        $current_options = get_option('dakhl_theme_options', []);
        $is_main_options_form = !empty($form_fields['dakhl_main_options_form']);

        foreach ($allowed_keys as $key) {
            if (isset($form_fields[$key])) {
                if ($key === 'custom_css') {
                    $current_options[$key] = wp_strip_all_tags(wp_unslash($form_fields[$key]));
                } elseif ($key === 'custom_js_header' || $key === 'custom_js_footer') {
                    $new_val  = wp_unslash($form_fields[$key]);
                    $old_val  = isset($current_options[$key]) ? $current_options[$key] : '';
                    $new_norm = str_replace(["\r\n", "\r"], "\n", trim($new_val));
                    $old_norm = str_replace(["\r\n", "\r"], "\n", trim($old_val));
                    if ($new_norm !== $old_norm) {
                        if (!current_user_can('unfiltered_html') && is_multisite()) {
                            wp_send_json_error(['message' => __('شما دسترسی لازم برای درج اسکریپت‌های سفارشی را ندارید.', 'dakhl')]);
                        }
                    }
                    $current_options[$key] = $new_val;
                } elseif ($key === 'custom_php') {
                    $new_val  = wp_unslash($form_fields[$key]);
                    $old_val  = isset($current_options[$key]) ? $current_options[$key] : '';
                    $new_norm = str_replace(["\r\n", "\r"], "\n", trim($new_val));
                    $old_norm = str_replace(["\r\n", "\r"], "\n", trim($old_val));

                    if ($new_norm !== $old_norm) {
                        if (!current_user_can('manage_options') || (!current_user_can('unfiltered_html') && is_multisite())) {
                            wp_send_json_error(['message' => __('شما دسترسی لازم برای درج کدهای PHP را ندارید.', 'dakhl')]);
                        }
                        if (defined('DISALLOW_FILE_EDIT') && DISALLOW_FILE_EDIT) {
                            wp_send_json_error(['message' => __('ویرایش کدهای PHP از طریق پیشخوان وردپرس غیرفعال شده است.', 'dakhl')]);
                        }
                        $syntax_res = \Dakhl\Core\CustomCode::validate_php_syntax($new_val);
                        if ($syntax_res !== true) {
                            wp_send_json_error([
                                'message' => __('خطای سینتکس در کدهای PHP: ', 'dakhl') . $syntax_res
                            ]);
                        }
                        $current_options[$key] = $new_val;
                        delete_option('dakhl_custom_php_last_error');
                    }
                } elseif ($key === 'custom_php_enable' || $key === 'site_custom_font_apply_admin' || $key === 'site_font_has_toman_badge') {
                    $current_options[$key] = ($form_fields[$key] === '1') ? '1' : '0';
                } elseif ($key === 'site_font_toman_mode') {
                    $val = sanitize_text_field(trim($form_fields[$key]));
                    $current_options[$key] = in_array($val, ['auto', 'font', 'svg'], true) ? $val : 'auto';
                } elseif ($key === 'site_custom_font_woff2' || $key === 'site_custom_font_woff' || $key === 'site_custom_font_ttf') {
                    $current_options[$key] = esc_url_raw(trim($form_fields[$key]));
                } elseif ($key === 'national_internet_whitelist' || (strpos($key, 'sms_event_') === 0 && substr($key, -5) === '_text') || in_array($key, ['pwa_desc', 'pwa_notice_desc', 'footer_pwa_subtitle', 'live_sales_items', 'social_proof_messages', 'size_guide_tips_text', 'size_guide_modal_subtitle', 'contact_page_subtitle', 'contact_page_address', 'contact_page_form_desc', 'contact_page_faq_a1', 'contact_page_faq_a2', 'contact_page_faq_a3', 'contact_page_faq_a4', 'blog_archive_subtitle', 'invoice_shop_address', 'shipping_label_sender_address', 'returns_page_subtitle', 'returns_page_steps_desc', 'returns_page_rules_desc', 'returns_page_warning_desc', 'returns_page_faq_desc', 'returns_page_cta_desc', 'about_page_subtitle', 'about_page_story_text', 'about_page_values_desc', 'about_page_timeline_desc', 'about_page_team_desc', 'about_page_certs_desc', 'about_page_cta_desc', 'tracking_page_subtitle', 'tracking_order_desc', 'tracking_post_desc'], true)) {
                    $current_options[$key] = sanitize_textarea_field(\Dakhl\Core\Helper::fix_newlines($form_fields[$key]));
                } elseif ($key === 'invoice_footer_custom_text' || $key === 'auth_terms_text') {
                    $current_options[$key] = wp_kses_post(wp_unslash($form_fields[$key]));
                } elseif ($key === 'contact_page_map_iframe' || $key === 'about_page_certs_custom_html') {
                    $current_options[$key] = wp_unslash($form_fields[$key]);
                } elseif (in_array($key, ['mobile_header_services_items', 'mobile_search_popular_tags', 'mobile_drawer_socials_items', 'footer_desktop_features_items', 'footer_desktop_social_items', 'footer_desktop_badges_items', 'contact_page_faq_items', 'contact_page_socials_items', 'returns_page_rules_items', 'returns_page_faq_items', 'returns_page_bento_items', 'returns_page_steps_items', 'about_page_highlights_items', 'about_page_stats_items', 'about_page_values_items', 'about_page_timeline_items', 'about_page_team_items', 'about_page_certs_items'], true)) {
                    $raw_json = $form_fields[$key];
                    $decoded = \Dakhl\Core\Helper::safe_json_decode($raw_json);
                    if (is_array($decoded) && (!empty($decoded) || in_array(trim((string)$raw_json), ['[]', ''], true))) {
                        $sanitized = self::sanitize_repeater_data($decoded, $key);
                        $current_options[$key] = json_encode($sanitized, JSON_UNESCAPED_UNICODE);
                    } else {
                        if (!empty($raw_json) && is_string($raw_json) && strpos($raw_json, '[object Object]') === false) {
                            $current_options[$key] = $raw_json;
                        }
                    }
                } else {
                    $val = sanitize_text_field($form_fields[$key]);
                    if (in_array($key, ['auth_onlinepayamak_apikey', 'auth_onlinepayamak_template', 'auth_onlinepayamak_param'], true)) {
                        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
                        $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
                        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
                        $val     = str_replace($persian, $english, $val);
                        $val     = str_replace($arabic, $english, $val);
                        $val     = trim($val);
                    }
                    $current_options[$key] = $val;
                }
            }
        }

        if (isset($form_fields['contact_page_faq_items'])) {
            $raw_faq = $form_fields['contact_page_faq_items'];
            $faq_sync = json_decode($raw_faq, true);
            if ($faq_sync === null && !empty($raw_faq)) {
                $faq_sync = json_decode(wp_unslash($raw_faq), true);
            }
            if (is_array($faq_sync)) {
                $faq_sync = \Dakhl\Core\Helper::fix_repeater_newlines($faq_sync);
                for ($fi = 1; $fi <= 4; $fi++) {
                    $fidx = $fi - 1;
                    $current_options["contact_page_faq_q{$fi}"] = isset($faq_sync[$fidx]['q']) ? sanitize_text_field($faq_sync[$fidx]['q']) : '';
                    $current_options["contact_page_faq_a{$fi}"] = isset($faq_sync[$fidx]['a']) ? sanitize_textarea_field(\Dakhl\Core\Helper::fix_newlines($faq_sync[$fidx]['a'])) : '';
                }
            }
        }

        if (isset($form_fields['contact_page_socials_items'])) {
            $raw_soc = $form_fields['contact_page_socials_items'];
            $soc_sync = json_decode($raw_soc, true);
            if ($soc_sync === null && !empty($raw_soc)) {
                $soc_sync = json_decode(wp_unslash($raw_soc), true);
            }
            if (is_array($soc_sync)) {
                $platform_map = [
                    'تلگرام' => 'telegram',
                    'telegram' => 'telegram',
                    'واتس‌اپ' => 'whatsapp',
                    'واتساپ' => 'whatsapp',
                    'whatsapp' => 'whatsapp',
                    'اینستاگرام' => 'instagram',
                    'instagram' => 'instagram',
                    'ایتا' => 'eitaa',
                    'eitaa' => 'eitaa',
                    'بله' => 'bale',
                    'bale' => 'bale',
                    'روبیکا' => 'rubika',
                    'rubika' => 'rubika',
                ];
                foreach ($soc_sync as $s_item) {
                    $title_low = isset($s_item['title']) ? trim(mb_strtolower($s_item['title'])) : '';
                    $icon_low  = isset($s_item['icon']) ? trim(strtolower($s_item['icon'])) : '';
                    $url_val   = isset($s_item['url']) ? esc_url_raw($s_item['url']) : '';
                    $matched   = $platform_map[$icon_low] ?? ($platform_map[$title_low] ?? null);
                    if ($matched) {
                        $current_options["contact_page_social_{$matched}"] = $url_val;
                    }
                }
            }
        }

        update_option('dakhl_theme_options', $current_options);

        // Clear Elementor CSS cache if active
        if (class_exists('\Elementor\Plugin')) {
            \Elementor\Plugin::$instance->files_manager->clear_cache();
        }

        \Dakhl\Core\PageCache::purge_all();

        $stats = \Dakhl\Core\PageCache::get_cache_stats();

        wp_send_json_success([
            'message'     => __('تنظیمات با موفقیت ذخیره گردید.', 'dakhl'),
            'cache_stats' => $stats,
        ]);
    }

    /**
     * Recursively sanitize repeater data while preserving newlines in multiline fields
     *
     * @param array $data
     * @param string $parent_key
     * @return array
     */
    private static function sanitize_repeater_data($data, $parent_key = '') {
        if (!is_array($data)) {
            return $data;
        }

        $sanitized = [];
        foreach ($data as $k => $v) {
            if (is_array($v)) {
                $sanitized[$k] = self::sanitize_repeater_data($v, $parent_key);
            } elseif (is_string($v)) {
                $v = \Dakhl\Core\Helper::fix_newlines($v);
                if (in_array($k, ['desc', 'description', 'a', 'answer', 'bio', 'text', 'content', 'subtitle'], true)) {
                    $sanitized[$k] = sanitize_textarea_field($v);
                } elseif (in_array($k, ['html', 'custom_html'], true)) {
                    if (in_array($parent_key, ['footer_desktop_badges_items', 'about_page_certs_items'], true)) {
                        $sanitized[$k] = \Dakhl\Core\Helper::clean_badge_html(wp_unslash($v));
                    } else {
                        $sanitized[$k] = wp_kses_post($v);
                    }
                } elseif (in_array($k, ['url', 'link', 'image', 'icon_url'], true)) {
                    $sanitized[$k] = esc_url_raw($v);
                } else {
                    $sanitized[$k] = sanitize_text_field($v);
                }
            } else {
                $sanitized[$k] = $v;
            }
        }

        return $sanitized;
    }

    /**
     * Create Theme Builder Template via AJAX
     */
    public function create_builder_template() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dakhl_admin_nonce')) {
            wp_send_json_error(['message' => __('خطای امنیتی.', 'dakhl')]);
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('شما اجازه دسترسی ندارید.', 'dakhl')]);
        }

        if (!\Dakhl\Core\Helper::is_license_active()) {
            wp_send_json_error(['message' => __('لایسنس قالب رخسار فعال نیست.', 'dakhl')]);
        }

        $type = sanitize_text_field($_POST['template_type'] ?? ''); // e.g. 'elementor_header_id'
        $title_map = [
            'elementor_header_id'         => 'هدر سراسری اختصاصی',
            'elementor_footer_id'         => 'فوتر سراسری اختصاصی',
            'elementor_single_post_id'    => 'نوشته تکی وبلاگ',
            'elementor_archive_id'        => 'آرشیو مقالات و دسته‌بندی',
            'elementor_404_id'            => 'صفحه خطای ۴۰۴',
            'elementor_single_product_id' => 'صفحه محصول تکی',
            'elementor_shop_archive_id'   => 'فروشگاه و آرشیو محصولات',
        ];

        $title = isset($title_map[$type]) ? $title_map[$type] . ' - ' . wp_date('Y/m/d H:i') : 'قالب جدید رخسار - ' . wp_date('Y/m/d H:i');

        // Create standard Dakhl Template CPT with Elementor metadata
        $post_id = wp_insert_post([
            'post_title'   => $title,
            'post_status'  => 'publish',
            'post_type'    => 'dakhl_template',
            'meta_input'   => [
                '_elementor_edit_mode'     => 'builder',
                '_elementor_template_type' => 'page',
            ]
        ]);

        if (is_wp_error($post_id) || !$post_id) {
            wp_send_json_error(['message' => __('خطا در ساخت قالب جدید.', 'dakhl')]);
        }

        // Automatically assign new template to the section option
        if (!empty($type)) {
            $options = get_option('dakhl_theme_options', []);
            $options[$type] = $post_id;
            update_option('dakhl_theme_options', $options);
        }

        $edit_url = admin_url('post.php?post=' . $post_id . '&action=elementor');

        wp_send_json_success([
            'message'     => __('قالب با موفقیت ایجاد شد.', 'dakhl'),
            'template_id' => $post_id,
            'edit_url'    => $edit_url
        ]);
    }

    /**
     * Delete builder template via AJAX
     */
    public function delete_builder_template() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dakhl_admin_nonce')) {
            wp_send_json_error(['message' => __('خطای امنیتی.', 'dakhl')]);
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('عدم دسترسی.', 'dakhl')]);
        }

        if (!\Dakhl\Core\Helper::is_license_active()) {
            wp_send_json_error(['message' => __('لایسنس قالب رخسار فعال نیست.', 'dakhl')]);
        }

        $post_id = intval($_POST['post_id'] ?? $_POST['template_id'] ?? 0);
        $type = sanitize_text_field($_POST['template_type'] ?? '');

        if ($post_id > 0) {
            wp_delete_post($post_id, true);

            // Also unassign from options if linked
            if (!empty($type)) {
                $options = get_option('dakhl_theme_options', []);
                if (isset($options[$type]) && intval($options[$type]) === $post_id) {
                    $options[$type] = '';
                    update_option('dakhl_theme_options', $options);
                }
            }

            wp_send_json_success(['message' => __('قالب با موفقیت حذف شد.', 'dakhl')]);
        }
        
        wp_send_json_error(['message' => __('قالب پیدا نشد.', 'dakhl')]);
    }

    /**
     * Frontend Newsletter Subscription AJAX
     */
    public function subscribe_newsletter() {
        if (isset($_POST['nonce']) && !empty($_POST['nonce'])) {
            if (!wp_verify_nonce($_POST['nonce'], 'dakhl_nonce') && !wp_verify_nonce($_POST['nonce'], 'dakhl_admin_nonce')) {
                // Ignore soft nonce mismatch for cached pages, but validate email strictly
            }
        }

        $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
        if (empty($email) || !is_email($email)) {
            wp_send_json_error(['message' => __('لطفاً یک آدرس ایمیل معتبر وارد نمایید.', 'dakhl')]);
        }

        $res = \Dakhl\Core\Helper::add_newsletter_subscriber($email);
        if ($res['status'] === 'success') {
            wp_send_json_success(['message' => $res['message']]);
        } else {
            wp_send_json_error(['message' => $res['message']]);
        }
    }

    /**
     * Delete Newsletter Subscriber
     */
    public function delete_newsletter_subscriber() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dakhl_admin_nonce')) {
            wp_send_json_error(['message' => __('خطای امنیتی. لطفاً صفحه را تازه‌سازی کنید.', 'dakhl')]);
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('شما اجازه دسترسی به این بخش را ندارید.', 'dakhl')]);
        }

        $id = isset($_POST['id']) ? sanitize_text_field($_POST['id']) : '';
        if (empty($id)) {
            wp_send_json_error(['message' => __('شناسه کاربر نامعتبر است.', 'dakhl')]);
        }

        \Dakhl\Core\Helper::delete_newsletter_subscriber($id);
        wp_send_json_success(['message' => __('عضو خبرنامه با موفقیت حذف شد.', 'dakhl')]);
    }

    /**
     * Clear All Newsletter Subscribers
     */
    public function clear_newsletter_subscribers() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dakhl_admin_nonce')) {
            wp_send_json_error(['message' => __('خطای امنیتی.', 'dakhl')]);
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'dakhl')]);
        }

        \Dakhl\Core\Helper::clear_newsletter_subscribers();
        wp_send_json_success(['message' => __('تمامی اعضای خبرنامه با موفقیت پاکسازی شدند.', 'dakhl')]);
    }

    /**
     * Export Newsletter Subscribers to CSV
     */
    public function export_newsletter_csv() {
        if (!current_user_can('manage_options')) {
            wp_die(__('دسترسی غیرمجاز.', 'dakhl'));
        }

        $subs = \Dakhl\Core\Helper::get_newsletter_subscribers();
        $filename = 'dakhl-newsletter-subscribers-' . date('Y-m-d') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        // Output UTF-8 BOM for Microsoft Excel Persian compatibility
        echo "\xEF\xBB\xBF";

        $output = fopen('php://output', 'w');
        fputcsv($output, ['ردیف', 'آدرس ایمیل', 'تاریخ عضویت', 'IP']);

        $i = 1;
        foreach ($subs as $sub) {
            fputcsv($output, [
                $i++,
                isset($sub['email']) ? $sub['email'] : '',
                isset($sub['date_fa']) ? $sub['date_fa'] : (isset($sub['created_at']) ? $sub['created_at'] : ''),
                isset($sub['ip']) ? $sub['ip'] : '',
            ]);
        }

        fclose($output);
        exit;
    }

    /**
     * Export Dakhl Theme Options as JSON file download
     */
    public function export_theme_options() {
        if (!current_user_can('manage_options')) {
            wp_die(__('دسترسی غیرمجاز.', 'dakhl'));
        }

        check_admin_referer('dakhl_export_options_action', 'dakhl_export_nonce');

        $options = get_option('dakhl_theme_options', []);

        $export_payload = [
            'generator'   => 'Rokhsar Theme Options Exporter',
            'version'     => defined('DAKHL_VERSION') ? DAKHL_VERSION : '3.1.0',
            'exported_at' => current_time('mysql'),
            'site_url'    => home_url(),
            'options'     => $options,
        ];

        $json_data = json_encode($export_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $filename  = 'rokhsar-options-' . sanitize_title(get_bloginfo('name')) . '-' . date('Y-m-d') . '.json';

        header('Content-Description: File Transfer');
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($json_data));
        header('Pragma: no-cache');
        header('Expires: 0');

        echo $json_data;
        exit;
    }

    /**
     * Import Dakhl Theme Options via AJAX (from uploaded file or JSON text)
     */
    public function import_theme_options() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dakhl_admin_nonce')) {
            wp_send_json_error(['message' => __('خطای امنیتی. لطفاً صفحه را تازه‌سازی کنید.', 'dakhl')]);
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('شما اجازه دسترسی به این بخش را ندارید.', 'dakhl')]);
        }

        $raw_json = '';

        // Case 1: Uploaded JSON file
        if (!empty($_FILES['import_file']['tmp_name'])) {
            $uploaded_file = $_FILES['import_file']['tmp_name'];
            $file_content  = file_get_contents($uploaded_file);
            if ($file_content !== false) {
                $raw_json = $file_content;
            }
        } elseif (!empty($_POST['import_json'])) {
            // Case 2: Pasted JSON text
            $raw_json = wp_unslash($_POST['import_json']);
        }

        if (empty($raw_json)) {
            wp_send_json_error(['message' => __('هیچ فایل یا متنی برای درون‌ریزی یافت نشد.', 'dakhl')]);
        }

        $decoded = json_decode($raw_json, true);
        if (!is_array($decoded)) {
            wp_send_json_error(['message' => __('فرمت فایل یا کد وارد شده نامعتبر است. ساختار باید یک فایل JSON معتبر باشد.', 'dakhl')]);
        }

        // Support both wrapped options payload and raw array
        $options_to_import = [];
        if (isset($decoded['options']) && is_array($decoded['options'])) {
            $options_to_import = $decoded['options'];
        } else {
            $options_to_import = $decoded;
        }

        if (empty($options_to_import) || !is_array($options_to_import)) {
            wp_send_json_error(['message' => __('هیچ تنظیماتی در داده‌های ارسالی پیدا نشد.', 'dakhl')]);
        }

        // Update database option
        update_option('dakhl_theme_options', $options_to_import);

        // Clear Elementor CSS cache if active
        if (class_exists('\Elementor\Plugin')) {
            \Elementor\Plugin::$instance->files_manager->clear_cache();
        }

        // Purge Dakhl PageCache
        \Dakhl\Core\PageCache::purge_all();

        wp_send_json_success([
            'message' => __('تنظیمات قالب با موفقیت درون‌ریزی و جایگزین گردید.', 'dakhl')
        ]);
    }

    /**
     * Test SMS sending via AJAX (supports Melipayamak and IPPanel)
     */
    public function test_sms() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dakhl_admin_nonce')) {
            wp_send_json_error(['message' => __('خطای امنیتی. لطفاً صفحه را تازه‌سازی کنید.', 'dakhl')]);
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('شما اجازه دسترسی به این بخش را ندارید.', 'dakhl')]);
        }

        $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
        if (empty($phone)) {
            wp_send_json_error(['message' => 'لطفاً شماره موبایل گیرنده را وارد نمایید.']);
        }

        // Normalize Persian/Arabic digits
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $phone   = str_replace($persian, $english, $phone);
        $phone   = str_replace($arabic, $english, $phone);
        $phone   = trim($phone);

        $provider = isset($_POST['provider']) && !empty($_POST['provider'])
            ? sanitize_key($_POST['provider'])
            : Helper::get_option('auth_sms_provider', 'melipayamak');

        // Test OTP code
        $test_code = wp_rand(10000, 99999);

        // Branch 1: IPPanel / Faraz SMS
        if ($provider === 'ippanel') {
            $username = isset($_POST['username']) && !empty($_POST['username']) ? sanitize_text_field($_POST['username']) : Helper::get_option('auth_ippanel_username', '');
            $password = isset($_POST['password']) && !empty($_POST['password']) ? sanitize_text_field($_POST['password']) : Helper::get_option('auth_ippanel_password', Helper::get_option('auth_ippanel_apikey', ''));
            $from     = isset($_POST['from']) && !empty($_POST['from']) ? sanitize_text_field($_POST['from']) : Helper::get_option('auth_ippanel_from', '+983000505');
            $pattern  = isset($_POST['pattern']) && !empty($_POST['pattern']) ? sanitize_text_field($_POST['pattern']) : Helper::get_option('auth_ippanel_pattern', '');
            $param    = isset($_POST['param']) && !empty($_POST['param']) ? sanitize_text_field($_POST['param']) : Helper::get_option('auth_ippanel_param', 'code');

            if (empty($password)) {
                wp_send_json_error(['message' => 'کلید دسترسی (API Key) یا رمز عبور آی‌پی‌پنل وارد نشده است.']);
            }
            if (empty($pattern)) {
                wp_send_json_error(['message' => 'کد پترن یا شناسه الگوی آی‌پی‌پنل وارد نشده است.']);
            }

            $res = Helper::send_ippanel_sms($phone, $test_code, $username, $password, $from, $pattern, $param);
            if ($res['success']) {
                $rec_id = !empty($res['tracking_id']) ? $res['tracking_id'] : '';
                if (!empty($res['is_duplicate'])) {
                    $msg = "پیامک با این پترن اخیراً به شماره $phone ارسال شده و در صف تحویل قرار دارد (تایید ارسال توسط آی‌پی‌پنل).";
                } else {
                    $msg = "پیامک تستی با کد ($test_code) با موفقیت از طریق درگاه آی‌پی‌پنل به شماره $phone ارسال شد!";
                }
                if ($rec_id && $rec_id !== 'DUPLICATE_ACCEPTED') {
                    $msg .= " (شناسه پیگیری: $rec_id)";
                }
                wp_send_json_success(['message' => '✅ ' . $msg]);
            } else {
                wp_send_json_error(['message' => '❌ خطا در ارسال پیامک با آی‌پی‌پنل: ' . $res['message']]);
            }
        }

        // Branch 2: Online Payamak (سامانه آنلاین پیامک)
        if ($provider === 'onlinepayamak') {
            $persian  = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
            $arabic   = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
            $english  = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

            $apikey   = isset($_POST['apikey']) && !empty($_POST['apikey']) ? sanitize_text_field($_POST['apikey']) : Helper::get_option('auth_onlinepayamak_apikey', '');
            $apikey   = str_replace($persian, $english, $apikey);
            $apikey   = str_replace($arabic, $english, $apikey);
            $apikey   = trim($apikey);

            $template = isset($_POST['template']) && !empty($_POST['template']) ? sanitize_text_field($_POST['template']) : Helper::get_option('auth_onlinepayamak_template', '');
            $template = str_replace($persian, $english, $template);
            $template = str_replace($arabic, $english, $template);
            $template = trim($template);

            $param    = isset($_POST['param']) && !empty($_POST['param']) ? sanitize_text_field($_POST['param']) : Helper::get_option('auth_onlinepayamak_param', 'token');
            $param    = str_replace($persian, $english, $param);
            $param    = str_replace($arabic, $english, $param);
            $param    = trim($param);

            $type     = isset($_POST['type']) && !empty($_POST['type']) ? sanitize_text_field($_POST['type']) : Helper::get_option('auth_onlinepayamak_type', 'sms');
            $sender   = isset($_POST['sender']) && !empty($_POST['sender']) ? sanitize_text_field($_POST['sender']) : Helper::get_option('auth_onlinepayamak_sender', '');

            if (empty($apikey)) {
                wp_send_json_error(['message' => 'کلید وب‌سرویس (API Key) آنلاین پیامک وارد نشده است.']);
            }
            if (empty($template)) {
                wp_send_json_error(['message' => 'نام قالب (Template) آنلاین پیامک وارد نشده است.']);
            }

            $res = Helper::send_onlinepayamak_sms($phone, $test_code, $apikey, $template, $param, $sender, $type);
            if ($res['success']) {
                $rec_id = !empty($res['tracking_id']) ? $res['tracking_id'] : '';
                $msg = "پیامک تستی با کد ($test_code) با موفقیت از طریق سامانه آنلاین پیامک به شماره $phone ارسال شد!";
                if ($rec_id) {
                    $msg .= " (شناسه پیگیری: $rec_id)";
                }
                wp_send_json_success(['message' => $msg]);
            } else {
                wp_send_json_error(['message' => 'خطا در ارسال پیامک با سامانه آنلاین پیامک: ' . $res['message']]);
            }
        }

        // Branch 3: Kavenegar (کاوه‌نگار)
        if ($provider === 'kavenegar') {
            $apikey  = isset($_POST['apikey']) && !empty($_POST['apikey']) ? sanitize_text_field($_POST['apikey']) : Helper::get_option('auth_kavenegar_apikey', '');
            $pattern = isset($_POST['pattern']) && !empty($_POST['pattern']) ? sanitize_text_field($_POST['pattern']) : Helper::get_option('auth_pattern_code', '');

            if (empty($apikey)) {
                wp_send_json_error(['message' => 'کلید وب‌سرویس سامانه کاوه‌نگار وارد نشده است.']);
            }
            if (empty($pattern)) {
                wp_send_json_error(['message' => 'نام الگوی پیامک (Template) در کاوه‌نگار مشخص نشده است.']);
            }

            $res = \Dakhl\Core\SmsGateways::send_kavenegar($phone, $pattern, ['token' => $test_code]);
            if (!empty($res['success'])) {
                $rec_id = !empty($res['tracking_id']) ? $res['tracking_id'] : '';
                $msg = "پیامک تستی با کد ($test_code) با موفقیت از طریق درگاه کاوه‌نگار به شماره $phone ارسال شد!";
                if ($rec_id && $rec_id !== 'OK') {
                    $msg .= " (شناسه پیگیری: $rec_id)";
                }
                wp_send_json_success(['message' => '✅ ' . $msg]);
            } else {
                wp_send_json_error(['message' => '❌ ' . $res['message']]);
            }
        }

        // Branch 4: MeliPayamak (Default)
        $username = isset($_POST['username']) && !empty($_POST['username']) ? sanitize_text_field($_POST['username']) : Helper::get_option('auth_melipayamak_username', '');
        $password = isset($_POST['password']) && !empty($_POST['password']) ? sanitize_text_field($_POST['password']) : Helper::get_option('auth_melipayamak_password', '');
        $pattern  = isset($_POST['pattern']) && !empty($_POST['pattern']) ? sanitize_text_field($_POST['pattern']) : Helper::get_option('auth_pattern_code', '');

        if (empty($username) || empty($password)) {
            wp_send_json_error(['message' => 'نام کاربری یا رمز عبور ملی‌پیامک وارد نشده است. لطفاً ابتدا اطلاعات را ذخیره نمایید.']);
        }
        if (empty($pattern)) {
            wp_send_json_error(['message' => 'کد پترن سامانه پیامکی وارد نشده است.']);
        }

        // Send via Meli Payamak REST API BaseServiceNumber
        $api_url = 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber';
        $body = [
            'username' => $username,
            'password' => $password,
            'text'     => (string) $test_code,
            'to'       => $phone,
            'bodyId'   => (int) $pattern
        ];

        $response = wp_remote_post($api_url, [
            'body'    => $body,
            'timeout' => 15
        ]);

        if (is_wp_error($response)) {
            wp_send_json_error(['message' => 'خطا در برقراری ارتباط با سرور ملی‌پیامک: ' . $response->get_error_message()]);
        }

        $body_response = wp_remote_retrieve_body($response);
        $json = json_decode($body_response, true);

        // MeliPayamak Success Check: RetStatus must be strictly 1
        if (isset($json['RetStatus']) && intval($json['RetStatus']) === 1) {
            $rec_id = isset($json['Value']) ? $json['Value'] : '';
            wp_send_json_success(['message' => "✅ پیامک تستی با کد ($test_code) با موفقیت به شماره $phone ارسال شد! (شناسه پیگیری: $rec_id)"]);
        }

        // Map MeliPayamak Error Codes to Clear Persian Explanations
        $error_code = isset($json['RetStatus']) ? intval($json['RetStatus']) : -1;
        $error_desc = isset($json['StrRetStatus']) ? sanitize_text_field($json['StrRetStatus']) : '';

        $error_map = [
            0  => 'نام کاربری یا رمز عبور سامانه ملی‌پیامک اشتباه است.',
            2  => 'اعتبار پنل پیامک شما کافی نیست.',
            6  => 'سامانه پیامک موقتاً در حال به‌روزرسانی است.',
            7  => 'کد پترن در پنل ملی‌پیامک شما یافت نشد یا هنوز تایید نشده است.',
            11 => 'شماره موبایل گیرنده در لیست سیاه مخابرات قرار دارد.',
            35 => 'اطلاعات ارسالی نامعتبر است (کد پترن یا متغیرهای آن همخوانی ندارد).',
        ];

        $friendly_msg = isset($error_map[$error_code]) ? $error_map[$error_code] : "خطا در ارسال پیامک ($error_desc - کد وضعیت: $error_code)";

        wp_send_json_error(['message' => '❌ ' . $friendly_msg]);
    }

    /**
     * دریافت تاریخچه پیامک‌های ارسالی به صورت ایجکس
     */
    public function get_sms_logs() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dakhl_admin_nonce')) {
            wp_send_json_error(['message' => 'خطای امنیتی. لطفاً صفحه را تازه‌سازی کنید.']);
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'شما اجازه دسترسی به این بخش را ندارید.']);
        }

        $limit  = isset($_POST['limit']) ? intval($_POST['limit']) : 50;
        $offset = isset($_POST['offset']) ? intval($_POST['offset']) : 0;
        $event  = isset($_POST['event']) ? sanitize_text_field($_POST['event']) : '';
        $status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';

        $logs  = \Dakhl\Core\SmsLogDB::get_logs($limit, $offset, $event, $status);
        $total = \Dakhl\Core\SmsLogDB::get_total_count($event, $status);

        wp_send_json_success([
            'logs'  => $logs,
            'total' => $total,
        ]);
    }

    /**
     * پاکسازی تمام گزارش‌های پیامک
     */
    public function clear_sms_logs() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dakhl_admin_nonce')) {
            wp_send_json_error(['message' => 'خطای امنیتی. لطفاً صفحه را تازه‌سازی کنید.']);
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'شما اجازه دسترسی به این بخش را ندارید.']);
        }

        \Dakhl\Core\SmsLogDB::clear_logs();
        wp_send_json_success(['message' => 'تاریخچه گزارش‌های پیامک با موفقیت پاکسازی شد.']);
    }

    /**
     * Purge Dakhl Turbo Page Cache via AJAX
     */
    public function purge_cache_ajax() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dakhl_admin_nonce')) {
            wp_send_json_error(['message' => __('خطای امنیتی. لطفاً صفحه را تازه‌سازی کنید.', 'dakhl')]);
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'dakhl')]);
        }

        \Dakhl\Core\PageCache::purge_all();

        if (class_exists('\Elementor\Plugin')) {
            \Elementor\Plugin::$instance->files_manager->clear_cache();
        }

        $stats = \Dakhl\Core\PageCache::get_cache_stats();

        wp_send_json_success([
            'message' => __('کش توربو با موفقیت به طور کامل پاک‌سازی شد و کلیه فایل‌های موقت حذف شدند.', 'dakhl'),
            'stats'   => $stats,
        ]);
    }

    /**
     * Get Dakhl Turbo Page Cache stats via AJAX
     */
    public function get_cache_stats() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dakhl_admin_nonce')) {
            wp_send_json_error(['message' => __('خطای امنیتی.', 'dakhl')]);
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'dakhl')]);
        }

        $stats = \Dakhl\Core\PageCache::get_cache_stats();
        wp_send_json_success($stats);
    }

    /**
     * Clear Dakhl Custom PHP last error log via AJAX
     */
    public function clear_php_error() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dakhl_admin_nonce')) {
            wp_send_json_error(['message' => __('خطای امنیتی.', 'dakhl')]);
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'dakhl')]);
        }

        delete_option('dakhl_custom_php_last_error');
        wp_send_json_success(['message' => __('گزارش خطا با موفقیت پاک شد.', 'dakhl')]);
    }
}



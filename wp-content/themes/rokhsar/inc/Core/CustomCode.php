<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Custom Code Manager (CSS, JavaScript, PHP)
 * 
 * Provides safe execution and injection of custom styles,
 * frontend scripts (Header & Footer), and server-side PHP snippets
 * with syntax validation, error boundaries, and emergency recovery modes.
 * 
 * @package Dakhl
 */
class CustomCode {

    /**
     * Initialize hooks
     */
    public static function init() {
        // Output frontend JS in head and footer
        add_action('wp_head', [__CLASS__, 'output_header_js'], 99);
        add_action('wp_footer', [__CLASS__, 'output_footer_js'], 99);

        // Execute Custom PHP early on after_setup_theme
        add_action('after_setup_theme', [__CLASS__, 'execute_php'], 30);
    }

    /**
     * Check if custom PHP execution is permitted and safe
     *
     * @return bool
     */
    public static function is_php_execution_allowed() {
        // 1. Check emergency constant defined in wp-config.php
        if (defined('DAKHL_DISABLE_CUSTOM_PHP') && DAKHL_DISABLE_CUSTOM_PHP) {
            return false;
        }

        // 2. Check if file editing is explicitly disallowed in WordPress
        if (defined('DISALLOW_FILE_EDIT') && DISALLOW_FILE_EDIT) {
            return false;
        }

        // 3. Emergency safe mode query parameter (accessible only by administrators)
        if (isset($_GET['dakhl_safe_mode']) || isset($_GET['dakhl_disable_php'])) {
            if (is_user_logged_in() && current_user_can('manage_options')) {
                return false;
            }
        }

        // 4. Panel toggle option
        $is_enabled = Helper::get_option('custom_php_enable', '1');
        if ($is_enabled !== '1') {
            return false;
        }

        return true;
    }

    /**
     * Validate PHP code syntax using token_get_all with TOKEN_PARSE
     *
     * @param string $code
     * @return true|string Returns true on valid syntax, or error message string
     */
    public static function validate_php_syntax($code) {
        $trimmed = trim($code);
        if (empty($trimmed)) {
            return true;
        }

        // Ensure snippet starts with PHP tag for parsing
        if (stripos($trimmed, '<?php') !== 0) {
            $trimmed = "<?php\n" . $trimmed;
        }

        try {
            @token_get_all($trimmed, TOKEN_PARSE);
            return true;
        } catch (\ParseError $e) {
            return sprintf(
                __('خطای گرامری: %s در سطر %d', 'dakhl'),
                $e->getMessage(),
                $e->getLine()
            );
        } catch (\Throwable $e) {
            return $e->getMessage();
        }
    }

    /**
     * Execute custom PHP code with strict error boundary
     */
    public static function execute_php() {
        if (!self::is_php_execution_allowed()) {
            return;
        }

        $code = Helper::get_option('custom_php', '');
        $trimmed = trim($code);
        if (empty($trimmed)) {
            return;
        }

        // Double-check syntax before evaluating
        $validation = self::validate_php_syntax($trimmed);
        if ($validation !== true) {
            error_log('Dakhl Custom PHP Syntax Check Failed: ' . $validation);
            return;
        }

        // Strip leading <?php if present
        $to_run = $trimmed;
        if (stripos($to_run, '<?php') === 0) {
            $to_run = substr($to_run, 5);
        }

        // Execute within error boundary and output buffer
        try {
            ob_start();
            eval($to_run);
            $direct_output = ob_get_clean();

            // If the code produced direct output, render it safely in wp_footer
            if (!empty($direct_output)) {
                add_action('wp_footer', function () use ($direct_output) {
                    echo $direct_output;
                }, 999);
            }
        } catch (\Throwable $e) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }

            $error_details = [
                'message' => $e->getMessage(),
                'line'    => $e->getLine(),
                'file'    => $e->getFile(),
                'time'    => current_time('mysql'),
            ];

            error_log(sprintf(
                'Dakhl Custom PHP Runtime Error: %s on line %d',
                $e->getMessage(),
                $e->getLine()
            ));

            update_option('dakhl_custom_php_last_error', $error_details, false);
        }
    }

    /**
     * Output custom JavaScript in <head>
     */
    public static function output_header_js() {
        $js = Helper::get_option('custom_js_header', '');
        self::render_js($js, 'dakhl-custom-head-js');
    }

    /**
     * Output custom JavaScript before </body>
     */
    public static function output_footer_js() {
        $js = Helper::get_option('custom_js_footer', '');
        self::render_js($js, 'dakhl-custom-footer-js');
    }

    /**
     * Helper to render JavaScript or script tags safely
     *
     * @param string $code
     * @param string $id
     */
    public static function render_js($code, $id = 'dakhl-custom-js') {
        $trimmed = trim($code);
        if (empty($trimmed)) {
            return;
        }

        // If the code already contains script tags, output directly
        if (stripos($trimmed, '<script') !== false || stripos($trimmed, '<noscript') !== false) {
            echo $trimmed . "\n";
        } else {
            // Pure JavaScript code: wrap in script tags
            echo "<script id=\"" . esc_attr($id) . "\">\n" . $trimmed . "\n</script>\n";
        }
    }
}

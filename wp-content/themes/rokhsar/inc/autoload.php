<?php
/**
 * Dakhl Theme Autoloader
 * 
 * Automatically loads PHP classes from namespace Dakhl\ to inc/ directory.
 * Example: Dakhl\Core\ThemeSetup -> inc/Core/ThemeSetup.php
 * 
 * @package Dakhl
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

spl_autoload_register(function ($class) {
    // Project-specific namespace prefix
    $prefix = 'Dakhl\\';

    // Base directory for the namespace prefix
    $base_dir = get_template_directory() . '/inc/';

    // Does the class use the prefix?
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    // Get the relative class name
    $relative_class = substr($class, $len);

    // Replace the namespace prefix with the base directory, replace namespace
    // separators with directory separators in the relative class name, append .php
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    // If the file exists, require it
    if (file_exists($file)) {
        require_once $file;
    }
});

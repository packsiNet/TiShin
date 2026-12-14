<?php
namespace Dakhl\Admin;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * High-Performance Standalone WXR XML Parser for Dakhl Theme Demos
 * Parses content, WooCommerce attributes, categories, menus, and media
 */
class DemoContentParser {

    /**
     * Parse WXR XML file and create an indexed manifest in temporary storage
     *
     * @param string $file_path Path to the XML file
     * @return array|false Manifest summary or false on failure
     */
    public static function create_manifest($file_path) {
        if (!file_exists($file_path) || !is_readable($file_path)) {
            return false;
        }

        // Increase memory and execution limits safely if permitted
        if (function_exists('ini_set')) {
            @ini_set('memory_limit', '512M');
            @ini_set('max_execution_time', '300');
        }

        libxml_use_internal_errors(true);
        $xml = simplexml_load_file($file_path, 'SimpleXMLElement', LIBXML_PARSEHUGE | LIBXML_NOCDATA);

        if (!$xml) {
            libxml_clear_errors();
            return false;
        }

        $namespaces = $xml->getNamespaces(true);
        $wp_ns   = isset($namespaces['wp']) ? $namespaces['wp'] : 'http://wordpress.org/export/1.2/';
        $content = isset($namespaces['content']) ? $namespaces['content'] : 'http://purl.org/rss/1.0/modules/content/';
        $excerpt = isset($namespaces['excerpt']) ? $namespaces['excerpt'] : 'http://wordpress.org/export/1.2/excerpt/';

        $manifest = [
            'taxonomies' => [],
            'terms'      => [],
            'nav_menus'  => [],
            'posts'      => [],
            'media'      => [],
            'nav_items'  => [],
        ];

        // 1. Extract Categories and Taxonomies from Channel Level
        if (isset($xml->channel)) {
            $channel = $xml->channel;

            // Categories
            if (isset($channel->children($wp_ns)->category)) {
                foreach ($channel->children($wp_ns)->category as $cat) {
                    $cat_wp  = $cat->children($wp_ns);
                    $term_id = (int)$cat_wp->term_id;
                    $slug    = (string)$cat_wp->category_nicename;
                    $name    = (string)$cat_wp->cat_name;
                    $parent  = (string)$cat_wp->category_parent;

                    $meta = [];
                    if (isset($cat_wp->termmeta)) {
                        foreach ($cat_wp->termmeta as $tm) {
                            $k = (string)$tm->children($wp_ns)->meta_key;
                            $v = (string)$tm->children($wp_ns)->meta_value;
                            if (!empty($k)) {
                                $meta[$k] = $v;
                            }
                        }
                    }

                    $manifest['terms'][] = [
                        'import_id' => $term_id,
                        'taxonomy'  => 'category',
                        'slug'      => $slug,
                        'name'      => $name,
                        'parent'    => $parent,
                        'meta'      => $meta,
                    ];
                }
            }

            // Custom Taxonomies (including pa_* WooCommerce attributes and product_cat)
            if (isset($channel->children($wp_ns)->term)) {
                foreach ($channel->children($wp_ns)->term as $t) {
                    $t_wp     = $t->children($wp_ns);
                    $term_id  = (int)$t_wp->term_id;
                    $tax_name = (string)$t_wp->term_taxonomy;
                    $slug     = (string)$t_wp->term_slug;
                    $name     = (string)$t_wp->term_name;
                    $parent   = (string)$t_wp->term_parent;

                    $meta = [];
                    if (isset($t_wp->termmeta)) {
                        foreach ($t_wp->termmeta as $tm) {
                            $k = (string)$tm->children($wp_ns)->meta_key;
                            $v = (string)$tm->children($wp_ns)->meta_value;
                            if (!empty($k)) {
                                $meta[$k] = $v;
                            }
                        }
                    }

                    if (!empty($tax_name)) {
                        if (!in_array($tax_name, $manifest['taxonomies'], true)) {
                            $manifest['taxonomies'][] = $tax_name;
                        }
                        $manifest['terms'][] = [
                            'import_id' => $term_id,
                            'taxonomy'  => $tax_name,
                            'slug'      => $slug,
                            'name'      => $name,
                            'parent'    => $parent,
                            'meta'      => $meta,
                        ];

                        if ($tax_name === 'nav_menu') {
                            $manifest['nav_menus'][] = [
                                'import_id' => $term_id,
                                'slug'      => $slug,
                                'name'      => $name,
                            ];
                        }
                    }
                }
            }

            // 2. Extract Items (Posts, Pages, Products, Attachments, Menus)
            if (isset($channel->item)) {
                foreach ($channel->item as $item) {
                    $wp_data   = $item->children($wp_ns);
                    $post_type = (string)$wp_data->post_type;
                    $title     = (string)$item->title;
                    $post_name = (string)$wp_data->post_name;
                    $status    = (string)$wp_data->status;
                    $order     = (int)$wp_data->menu_order;
                    $parent_id = (int)$wp_data->post_parent;
                    $post_id   = (int)$wp_data->post_id;

                    $post_content = '';
                    if (isset($item->children($content)->encoded)) {
                        $post_content = (string)$item->children($content)->encoded;
                    }

                    $post_excerpt = '';
                    if (isset($item->children($excerpt)->encoded)) {
                        $post_excerpt = (string)$item->children($excerpt)->encoded;
                    }

                    // Extract Post Meta
                    $meta = [];
                    if (isset($wp_data->postmeta)) {
                        foreach ($wp_data->postmeta as $pm) {
                            $k = (string)$pm->children($wp_ns)->meta_key;
                            $v = (string)$pm->children($wp_ns)->meta_value;
                            $meta[$k] = $v;
                        }
                    }

                    // Extract Item Terms
                    $item_terms = [];
                    if (isset($item->category)) {
                        foreach ($item->category as $c) {
                            $dom  = (string)$c->attributes()->domain;
                            $slug = (string)$c->attributes()->nicename;
                            $t_name = (string)$c;
                            if (!empty($dom)) {
                                if (!in_array($dom, $manifest['taxonomies'], true)) {
                                    $manifest['taxonomies'][] = $dom;
                                }
                                $item_terms[] = [
                                    'taxonomy' => $dom,
                                    'slug'     => $slug,
                                    'name'     => $t_name,
                                ];
                            }
                        }
                    }

                    $record = [
                        'import_id'    => $post_id,
                        'post_type'    => $post_type,
                        'title'        => $title,
                        'post_name'    => $post_name,
                        'post_status'  => ($status === 'publish' || $status === 'inherit') ? $status : 'publish',
                        'post_content' => $post_content,
                        'post_excerpt' => $post_excerpt,
                        'menu_order'   => $order,
                        'post_parent'  => $parent_id,
                        'meta'         => $meta,
                        'terms'        => $item_terms,
                    ];

                    if ($post_type === 'attachment') {
                        $url = (string)$wp_data->attachment_url;
                        if (empty($url)) {
                            $url = (string)$item->guid;
                        }
                        $record['attachment_url'] = $url;
                        $manifest['media'][] = $record;
                    } elseif ($post_type === 'nav_menu_item') {
                        $manifest['nav_items'][] = $record;
                    } else {
                        $manifest['posts'][] = $record;
                    }
                }
            }
        }

        unset($xml);

        // Save manifest to temporary cache folder
        $upload_dir = wp_upload_dir();
        $cache_dir  = trailingslashit($upload_dir['basedir']) . 'dakhl-demo-temp';
        if (!file_exists($cache_dir)) {
            wp_mkdir_p($cache_dir);
        }

        $manifest_file = $cache_dir . '/manifest.json';
        file_put_contents($manifest_file, json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return [
            'taxonomies_count' => count($manifest['taxonomies']),
            'terms_count'      => count($manifest['terms']),
            'posts_count'      => count($manifest['posts']),
            'media_count'      => count($manifest['media']),
            'nav_count'        => count($manifest['nav_items']),
        ];
    }

    /**
     * Get manifest from cache
     *
     * @return array|false
     */
    public static function get_manifest() {
        $upload_dir = wp_upload_dir();
        $file = trailingslashit($upload_dir['basedir']) . 'dakhl-demo-temp/manifest.json';
        if (!file_exists($file)) {
            return false;
        }
        $raw = file_get_contents($file);
        return json_decode($raw, true);
    }

    /**
     * Clean up temporary demo cache
     */
    public static function cleanup() {
        $upload_dir = wp_upload_dir();
        $dir = trailingslashit($upload_dir['basedir']) . 'dakhl-demo-temp';
        if (is_dir($dir)) {
            $files = glob($dir . '/*');
            if (is_array($files)) {
                foreach ($files as $f) {
                    if (is_file($f)) {
                        @unlink($f);
                    }
                }
            }
            @rmdir($dir);
        }
    }
}

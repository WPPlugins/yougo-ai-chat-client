<?php
/**
 * Plugin Name: YouGo AI Chat Client
 * Plugin URI:  https://yougomedia.com/chatbot-registration/
 * Description: Embed YouGo AI ("AI chat, with people in control") by You Go Media on WordPress, sync site pages and WooCommerce catalogs, and manage regional branding and Email Studio.
 * Version:     3.4.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author:      You Go Media (Winnipeg, MB)
 * Author URI:  https://yougomedia.com/about/
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: yougo-ai-chat-client
 */

if (!defined('ABSPATH')) {
    exit;
}

class YouGoMedia_Chatbot_Client {
    const VERSION                     = '3.4.1';
    const OPTION_BUSINESS_ID          = 'ygm_client_business_id';
    const OPTION_BOT_NAME             = 'ygm_client_bot_name';
    const OPTION_INVITATION_TEXT      = 'ygm_client_invitation_text';
    const OPTION_BUBBLE_BG            = 'ygm_client_bubble_bg';
    const OPTION_DESIGN               = 'ygm_client_design';
    const OPTION_DESKTOP_WIDTH        = 'ygm_client_desktop_width';
    const OPTION_DESKTOP_HEIGHT       = 'ygm_client_desktop_height';
    const OPTION_ALLOW_DESKTOP_RESIZE = 'ygm_client_allow_desktop_resize';
    const OPTION_AUTO_FOOTER          = 'ygm_client_auto_footer';
    const OPTION_EXCLUDE_PATHS        = 'ygm_client_exclude_paths';
    const OPTION_HOST_URL             = 'ygm_client_host_url';
    const OPTION_HUB_URL              = 'ygm_client_hub_url';
    const OPTION_ENABLE_HUB_MIRROR    = 'ygm_client_enable_hub_mirror';
    const OPTION_FEED_API_KEY         = 'ygm_client_feed_api_key';
    const OPTION_SYNC_POST_TYPE       = 'ygm_client_sync_post_type';
    const OPTION_REMOTE_FEED_URL      = 'ygm_client_remote_feed_url';
    const OPTION_AUTO_SYNC_ON_SAVE    = 'ygm_client_auto_sync_on_save';
    const OPTION_AUTO_SYNC_PAGES      = 'ygm_client_auto_sync_pages';
    const OPTION_AUTO_SYNC_POSTS      = 'ygm_client_auto_sync_posts';
    const OPTION_AUTO_SYNC_PDFS       = 'ygm_client_auto_sync_pdfs';
    const OPTION_AUTO_SYNC_PRODUCTS   = 'ygm_client_auto_sync_products';
    const OPTION_ENABLE_PAGE_CONTEXT       = 'ygm_client_enable_page_context';
    const OPTION_ENABLE_FRONTEND_ANALYTICS = 'ygm_client_enable_frontend_analytics';
    const OPTION_LAST_SYNC_RECEIPT    = 'ygm_client_last_sync_receipt';
    const OPTION_WIDGET_POSITION      = 'ygm_client_widget_position';
    const OPTION_WIDGET_OFFSET_X      = 'ygm_client_widget_offset_x';
    const OPTION_WIDGET_OFFSET_Y      = 'ygm_client_widget_offset_y';
    const OPTION_EMAIL_STUDIO_CACHE   = 'ygm_client_email_studio_cache';
    const OPTION_BASIC_BRAND_THEMING  = 'ygm_client_basic_brand_theming';
    const OPTION_REGIONAL_STANDARDS   = 'ygm_client_regional_standards';
    const OPTION_DEFAULT_THEME        = 'ygm_client_default_theme';
    const OPTION_WINDOW_TEMPLATE      = 'ygm_client_window_template';

    // WordPress Multisite Network-Wide Franchise Auto-Resolver options (stored via *_site_option)
    const SITE_OPTION_NETWORK_KEY          = 'ygm_client_network_franchise_key';
    const SITE_OPTION_FALLBACK_BUSINESS_ID = 'ygm_client_network_fallback_business_id';
    const SITE_OPTION_DOMAIN_MAP_JSON      = 'ygm_client_network_domain_map_json';
    const SITE_OPTION_NETWORK_AUTO_FOOTER  = 'ygm_client_network_auto_footer';

    private static $instance = null;
    private $widget_rendered = false;
    private $widget_inline_attached = false;

    public static function instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        self::$instance = $this;
        register_activation_hook(__FILE__, [$this, 'activate_client_plugin']);
        add_action('admin_init', [$this, 'maybe_handle_portable_export_download']);
        add_action('admin_menu', [$this, 'register_admin_menu']);
        if (function_exists('is_multisite') && is_multisite()) {
            add_action('network_admin_menu', [$this, 'register_network_admin_menu']);
        }
        add_action('wp_enqueue_scripts', [$this, 'register_frontend_assets']);
        add_action('admin_enqueue_scripts', [$this, 'register_admin_assets']);
        add_shortcode('yougomedia_chatbot', [$this, 'render_chatbot_shortcode']);
        // Run at priority 5 so wp_enqueue_script/wp_add_inline_script execute BEFORE WordPress prints footer scripts (priority 20)
        add_action('wp_footer', [$this, 'maybe_render_footer_chatbot'], 5);
        add_action('save_post', [$this, 'maybe_sync_post_to_ygm_hub'], 20, 2);
        add_action('add_attachment', [$this, 'maybe_sync_attachment_to_ygm_hub'], 20, 1);
        add_action('edit_attachment', [$this, 'maybe_sync_attachment_to_ygm_hub'], 20, 1);
        add_action('wp_trash_post', [$this, 'maybe_remove_deleted_post_from_ygm_hub'], 20, 1);
        add_action('before_delete_post', [$this, 'maybe_remove_deleted_post_from_ygm_hub'], 20, 1);
    }

    /**
     * Register frontend widget script cleanly via WordPress enqueue API (WordPress.org compliant).
     */
    public function register_frontend_assets() {
        wp_register_script(
            'ygm-client-widget',
            plugins_url('assets/js/ygm-client-widget.js', __FILE__),
            [],
            self::VERSION,
            true
        );

        // Pre-enqueue when sitewide auto-footer is active so asset optimizers and wp_print_footer_scripts always include it
        $effective_business_id = $this->resolve_effective_business_id();
        $auto_footer_enabled = get_option(self::OPTION_AUTO_FOOTER, '1') === '1'
            || (function_exists('is_multisite') && is_multisite() && get_site_option(self::SITE_OPTION_NETWORK_AUTO_FOOTER, '1') === '1');
        if (
            !is_admin()
            && $auto_footer_enabled
            && $effective_business_id !== ''
            && sanitize_key(get_option(self::OPTION_DESIGN, 'circular_bubble')) !== 'standard_frame'
            && !$this->is_current_page_excluded()
        ) {
            wp_enqueue_script('ygm-client-widget');
        }
    }

    /**
     * Resolve effective Business ID for single-site and WordPress Multisite Franchise networks.
     * Priority:
     *  1. Explicit shortcode/arg override ($explicit_business_id)
     *  2. Per-site WordPress option (ygm_client_business_id) - keeps single-site & custom overrides 100% backwards-compatible
     *  3. WordPress Multisite Network Domain / Subsite Path JSON map (exact host+path -> host -> subsite path slug)
     *  4. WordPress Multisite Network Fallback Corporate HQ Business ID
     */
    public function resolve_effective_business_id($explicit_business_id = '') {
        $explicit = sanitize_key((string) $explicit_business_id);
        if ($explicit !== '') {
            return $explicit;
        }

        $local_id = sanitize_key((string) get_option(self::OPTION_BUSINESS_ID, ''));
        if ($local_id !== '') {
            return $local_id;
        }

        if (!function_exists('is_multisite') || !is_multisite()) {
            return '';
        }

        $raw_map = (string) get_site_option(self::SITE_OPTION_DOMAIN_MAP_JSON, '');
        if (trim($raw_map) !== '') {
            $decoded = json_decode($raw_map, true);
            if (is_array($decoded)) {
                $flat_entries = [];
                if (isset($decoded['domains']) && is_array($decoded['domains'])) {
                    foreach ($decoded['domains'] as $dk => $dv) {
                        $flat_entries[$dk] = $dv;
                    }
                }
                if (isset($decoded['subsitePaths']) && is_array($decoded['subsitePaths'])) {
                    foreach ($decoded['subsitePaths'] as $pk => $pv) {
                        $flat_entries[$pk] = $pv;
                    }
                }
                if (empty($flat_entries)) {
                    $flat_entries = $decoded;
                }
                $lookup = [];
                foreach ($flat_entries as $k => $v) {
                    if (!is_scalar($v)) {
                        continue;
                    }
                    $norm_k = strtolower(trim((string) $k));
                    $norm_k = preg_replace('#^https?://#i', '', $norm_k);
                    $norm_k = preg_replace('#^www\.#i', '', $norm_k);
                    $norm_k = rtrim($norm_k, '/');
                    $clean_v = sanitize_key((string) $v);
                    if ($norm_k !== '' && $clean_v !== '') {
                        $lookup[$norm_k] = $clean_v;
                    }
                }

                $site_url   = home_url('/');
                $site_host  = strtolower((string) (wp_parse_url($site_url, PHP_URL_HOST) ?: ''));
                $site_host  = preg_replace('#^www\.#i', '', $site_host);
                $site_path  = trim(strtolower((string) (wp_parse_url($site_url, PHP_URL_PATH) ?: '')), '/');

                // Candidate 1: host/subsite-path (e.g., example-franchise.com/denver)
                if ($site_host !== '' && $site_path !== '') {
                    $host_plus_path = $site_host . '/' . $site_path;
                    if (!empty($lookup[$host_plus_path])) {
                        return $lookup[$host_plus_path];
                    }
                    // Also check first path segment (e.g., example-franchise.com/denver when nested)
                    $first_seg = explode('/', $site_path)[0];
                    if ($first_seg !== '' && !empty($lookup[$site_host . '/' . $first_seg])) {
                        return $lookup[$site_host . '/' . $first_seg];
                    }
                }

                // Candidate 2: exact host (e.g., denver.example-franchise.com or custom franchise domain)
                if ($site_host !== '' && !empty($lookup[$site_host])) {
                    return $lookup[$site_host];
                }

                // Candidate 3: subsite slug key (e.g., /denver or denver)
                if ($site_path !== '') {
                    $first_seg = explode('/', $site_path)[0];
                    if (!empty($lookup['/' . $site_path])) {
                        return $lookup['/' . $site_path];
                    }
                    if (!empty($lookup[$site_path])) {
                        return $lookup[$site_path];
                    }
                    if ($first_seg !== '' && !empty($lookup['/' . $first_seg])) {
                        return $lookup['/' . $first_seg];
                    }
                    if ($first_seg !== '' && !empty($lookup[$first_seg])) {
                        return $lookup[$first_seg];
                    }
                }
            }
        }

        return sanitize_key((string) get_site_option(self::SITE_OPTION_FALLBACK_BUSINESS_ID, ''));
    }

    /**
     * Register admin helper script for Email Studio preview and plugin settings tools.
     */
    public function register_admin_assets($hook_suffix) {
        if ($hook_suffix !== 'settings_page_ygm-chatbot-client') {
            return;
        }
        wp_register_script(
            'ygm-client-admin',
            plugins_url('assets/js/ygm-client-admin.js', __FILE__),
            [],
            self::VERSION,
            true
        );
    }

    /**
     * Allowed HTML tags for sanitized widget container output via wp_kses().
     */
    public static function get_allowed_embed_html_tags() {
        return [
            'div' => [
                'id'    => true,
                'class' => true,
                'style' => true,
            ],
            'iframe' => [
                'src'   => true,
                'style' => true,
                'allow' => true,
                'title' => true,
            ],
        ];
    }

    /**
     * Read local WordPress media file safely via WP_Filesystem API (zero raw file_get_contents).
     */
    private function read_local_file_safely($file_path, $max_bytes = 524288) {
        if (!$file_path || !file_exists($file_path) || !is_readable($file_path)) {
            return '';
        }
        if (!function_exists('WP_Filesystem')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        global $wp_filesystem;
        if (empty($wp_filesystem)) {
            WP_Filesystem();
        }
        if (empty($wp_filesystem) || !$wp_filesystem->exists($file_path)) {
            return '';
        }
        $contents = $wp_filesystem->get_contents($file_path);
        if (!is_string($contents) || $contents === '') {
            return '';
        }
        return strlen($contents) > $max_bytes ? substr($contents, 0, $max_bytes) : $contents;
    }

    /**
     * Initialize sensible defaults on a fresh WordPress install without overwriting existing settings
     */
    public function activate_client_plugin() {
        $site_host = wp_parse_url(home_url(), PHP_URL_HOST) ?: '';
        $is_ygm    = (stripos($site_host, 'yougomedia.com') !== false);

        if (get_option(self::OPTION_BUSINESS_ID, null) === null) {
            update_option(self::OPTION_BUSINESS_ID, $is_ygm ? 'you-go-media' : '');
        }
        if (get_option(self::OPTION_BOT_NAME, null) === null) {
            update_option(self::OPTION_BOT_NAME, 'YouGo AI');
        }
        if (get_option(self::OPTION_BUBBLE_BG, null) === null) {
            update_option(self::OPTION_BUBBLE_BG, '#0099cc');
        }
        if (get_option(self::OPTION_DEFAULT_THEME, null) === null) {
            update_option(self::OPTION_DEFAULT_THEME, 'classic');
        }
        if (get_option(self::OPTION_WINDOW_TEMPLATE, null) === null) {
            update_option(self::OPTION_WINDOW_TEMPLATE, 'default_rounded');
        }
        if (get_option(self::OPTION_DESIGN, null) === null) {
            update_option(self::OPTION_DESIGN, 'circular_bubble');
        }
        if (get_option(self::OPTION_DESKTOP_WIDTH, null) === null) {
            update_option(self::OPTION_DESKTOP_WIDTH, 400);
        }
        if (get_option(self::OPTION_DESKTOP_HEIGHT, null) === null) {
            update_option(self::OPTION_DESKTOP_HEIGHT, 740);
        }
        if (get_option(self::OPTION_ALLOW_DESKTOP_RESIZE, null) === null) {
            update_option(self::OPTION_ALLOW_DESKTOP_RESIZE, '1');
        }
        if (get_option(self::OPTION_AUTO_FOOTER, null) === null) {
            update_option(self::OPTION_AUTO_FOOTER, '1');
        }
        if (get_option(self::OPTION_AUTO_SYNC_ON_SAVE, null) === null) {
            update_option(self::OPTION_AUTO_SYNC_ON_SAVE, '0');
        }
        if (get_option(self::OPTION_AUTO_SYNC_PAGES, null) === null) {
            update_option(self::OPTION_AUTO_SYNC_PAGES, '0');
        }
        if (get_option(self::OPTION_AUTO_SYNC_POSTS, null) === null) {
            update_option(self::OPTION_AUTO_SYNC_POSTS, '0');
        }
        if (get_option(self::OPTION_AUTO_SYNC_PDFS, null) === null) {
            update_option(self::OPTION_AUTO_SYNC_PDFS, '0');
        }
        if (get_option(self::OPTION_AUTO_SYNC_PRODUCTS, null) === null) {
            update_option(self::OPTION_AUTO_SYNC_PRODUCTS, '0');
        }
        if (get_option(self::OPTION_ENABLE_HUB_MIRROR, null) === null) {
            update_option(self::OPTION_ENABLE_HUB_MIRROR, '0');
        }
        if (get_option(self::OPTION_ENABLE_PAGE_CONTEXT, null) === null) {
            update_option(self::OPTION_ENABLE_PAGE_CONTEXT, '0');
        }
        if (get_option(self::OPTION_ENABLE_FRONTEND_ANALYTICS, null) === null) {
            update_option(self::OPTION_ENABLE_FRONTEND_ANALYTICS, '0');
        }
        if (get_option(self::OPTION_HOST_URL, null) === null) {
            update_option(self::OPTION_HOST_URL, 'https://chat.yougomedia.com');
        }
        if (get_option(self::OPTION_HUB_URL, null) === null) {
            update_option(self::OPTION_HUB_URL, '');
        }
    }

    /**
     * Check if current front-end URL path matches any excluded paths
     */
    private function is_current_page_excluded() {
        $raw_excludes = trim((string) get_option(self::OPTION_EXCLUDE_PATHS, ''));
        if ($raw_excludes === '') {
            return false;
        }
        $request_uri = isset($_SERVER['REQUEST_URI']) ? strtolower(sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI']))) : '';
        $lines = preg_split('/[\r\n,]+/', $raw_excludes);
        foreach ($lines as $pattern) {
            $clean = trim(strtolower($pattern));
            if ($clean !== '' && strpos($request_uri, $clean) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Strip Gutenberg block comments, shortcodes, scripts, and HTML tags for clean AI context
     */
    public function clean_post_text_for_ai($raw_html, $max_chars = 60000) {
        $text = (string) $raw_html;
        $text = preg_replace('/<!--\s*\/?wp:.*?-->/s', ' ', $text);
        $text = strip_shortcodes($text);
        $text = wp_strip_all_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);
        $text = trim($text);
        if (strlen($text) > $max_chars) {
            $text = substr($text, 0, $max_chars);
        }
        return $text;
    }

    /**
     * Estimate token footprint (~1 token per 4 chars) and one-time upload indexing tokens
     */
    public function estimate_tokens_from_text($text, $byte_size = 0) {
        $chars = strlen((string) $text);
        $est   = max(1, (int) ceil($chars / 4));
        if ($byte_size > 0 && $chars < 80) {
            $est = max($est, min(12000, (int) ceil($byte_size / 18)));
        }
        return $est;
    }

    /**
     * Extract readable ASCII text strings from a local PDF attachment on the WordPress server with size fallback
     */
    public function extract_local_pdf_text($attachment_id, $max_chars = 40000) {
        $file_path = get_attached_file($attachment_id);
        $url       = wp_get_attachment_url($attachment_id) ?: '';
        $title     = get_the_title($attachment_id) ?: basename((string) $file_path);
        $byte_size = ($file_path && file_exists($file_path)) ? (int) @filesize($file_path) : 0;

        $extracted_chunks = [];
        if ($file_path && file_exists($file_path) && is_readable($file_path) && $byte_size > 0 && $byte_size <= 8388608) {
            $raw_bytes = $this->read_local_file_safely($file_path, 524288);
            if (is_string($raw_bytes) && $raw_bytes !== '') {
                if (preg_match_all('/\(([\x20-\x7E]{4,240})\)/', $raw_bytes, $matches)) {
                    foreach ($matches[1] as $m) {
                        $clean_m = trim(preg_replace('/\\\\[nrtbf()\\\\]/', ' ', $m));
                        if (strlen($clean_m) >= 4 && !preg_match('/^(Type|Font|Page|Catalog|Outlines|Parent|MediaBox|Resources|ProcSet)/i', $clean_m)) {
                            $extracted_chunks[] = $clean_m;
                        }
                        if ( count($extracted_chunks) >= 400 ) {
                            break;
                        }
                    }
                }
            }
        }

        $joined = trim(implode(' ', $extracted_chunks));
        if (strlen($joined) >= 60) {
            if (strlen($joined) > $max_chars) {
                $joined = substr($joined, 0, $max_chars);
            }
            return [
                'content'          => "WordPress Media PDF: {$title}\nURL: {$url}\n\n" . $joined,
                'byteSize'         => $byte_size,
                'extractionMethod' => 'pdf_stream_extract',
            ];
        }

        $caption = wp_get_attachment_caption($attachment_id) ?: '';
        $desc    = $this->clean_post_text_for_ai(get_post_field('post_content', $attachment_id), 4000);
        $fallback_text = trim("WordPress Media PDF: {$title}\nDirect PDF URL: {$url}\n" . ($caption ? "Caption: {$caption}\n" : '') . ($desc ? "Description: {$desc}\n" : ''));
        return [
            'content'          => $fallback_text,
            'byteSize'         => $byte_size,
            'extractionMethod' => 'pdf_size_fallback',
        ];
    }

    /**
     * Gather comprehensive WordPress site context (Identity, Menus, Pages, Posts, PDFs/Media, Products)
     */
    public function gather_site_onboarding_snapshot() {
        // 1. Company Identity, Brand Logos & Local SEO Metadata
        $custom_logo_id  = (int) get_theme_mod('custom_logo');
        $custom_logo_url = $custom_logo_id ? (wp_get_attachment_image_url($custom_logo_id, 'full') ?: '') : '';
        $site_icon_url   = function_exists('get_site_icon_url') ? (get_site_icon_url(512) ?: '') : '';

        // Check Yoast SEO / RankMath / WooCommerce store address options if present
        $wpseo_titles = get_option('wpseo_titles', []);
        $wpseo_local  = get_option('wpseo_local', []);
        $rm_titles    = get_option('rank-math-options-titles', []);

        $company_name = !empty($wpseo_titles['company_name'])
            ? (string) $wpseo_titles['company_name']
            : (!empty($rm_titles['knowledgegraph_name']) ? (string) $rm_titles['knowledgegraph_name'] : get_bloginfo('name'));
        if (!$custom_logo_url && !empty($wpseo_titles['company_logo'])) {
            $custom_logo_url = (string) $wpseo_titles['company_logo'];
        }

        $phone = !empty($wpseo_local['location_phone'])
            ? (string) $wpseo_local['location_phone']
            : (!empty($rm_titles['phone']) ? (string) $rm_titles['phone'] : (string) get_option('woocommerce_store_phone', ''));
        $address = !empty($wpseo_local['location_address'])
            ? (string) $wpseo_local['location_address']
            : (string) get_option('woocommerce_store_address', '');
        $city = !empty($wpseo_local['location_city'])
            ? (string) $wpseo_local['location_city']
            : (string) get_option('woocommerce_store_city', '');
        $state = !empty($wpseo_local['location_state'])
            ? (string) $wpseo_local['location_state']
            : (string) get_option('woocommerce_default_country', '');
        $postal = !empty($wpseo_local['location_zipcode'])
            ? (string) $wpseo_local['location_zipcode']
            : (string) get_option('woocommerce_store_postcode', '');

        $identity = [
            'companyName'   => sanitize_text_field($company_name ?: get_bloginfo('name')),
            'tagline'       => sanitize_text_field(get_bloginfo('description')),
            'websiteUrl'    => esc_url_raw(home_url('/')),
            'contactEmail'  => sanitize_email(get_option('admin_email')),
            'contactPhone'  => sanitize_text_field($phone),
            'streetAddress' => sanitize_text_field($address),
            'city'          => sanitize_text_field($city),
            'stateProvince' => sanitize_text_field($state),
            'postalCode'    => sanitize_text_field($postal),
            'timezone'      => function_exists('wp_timezone_string') ? wp_timezone_string() : (string) get_option('timezone_string', 'UTC'),
            'locale'        => get_locale(),
            'logoUrl'       => esc_url_raw($custom_logo_url),
            'siteIconUrl'   => esc_url_raw($site_icon_url),
        ];

        // 2. Navigation Menus & Key Links
        $menus = [];
        $seen_menu_urls = [];
        if (function_exists('wp_get_nav_menus')) {
            $nav_menus = wp_get_nav_menus();
            if (is_array($nav_menus)) {
                foreach ($nav_menus as $nav_menu) {
                    $menu_items = wp_get_nav_menu_items($nav_menu->term_id);
                    if (!is_array($menu_items)) {
                        continue;
                    }
                    foreach ($menu_items as $m_item) {
                        $m_label = trim(wp_strip_all_tags((string) $m_item->title));
                        $m_url   = esc_url_raw((string) $m_item->url);
                        if ($m_label === '' || $m_url === '' || isset($seen_menu_urls[$m_url])) {
                            continue;
                        }
                        $seen_menu_urls[$m_url] = true;
                        $menus[] = [
                            'id'       => 'menu-' . intval($m_item->ID),
                            'label'    => $m_label,
                            'url'      => $m_url,
                            'menuName' => sanitize_text_field($nav_menu->name),
                            'type'     => 'navigation',
                        ];
                        if (count($menus) >= 20) {
                            break 2;
                        }
                    }
                }
            }
        }

        // 3. Published Pages & Posts for Chatbot Documentation
        $pages_and_posts = get_posts([
            'post_type'      => ['page', 'post'],
            'post_status'    => 'publish',
            'posts_per_page' => 50,
            'orderby'        => 'menu_order date',
            'order'          => 'DESC',
        ]);
        $documents = [];
        foreach ($pages_and_posts as $p) {
            $clean_body = $this->clean_post_text_for_ai($p->post_content, 45000);
            $excerpt    = $this->clean_post_text_for_ai($p->post_excerpt, 1500);
            if ($clean_body === '' && $excerpt === '') {
                continue;
            }
            $combined_text = trim(
                "Title: " . get_the_title($p->ID) . "\n" .
                "URL: " . get_permalink($p->ID) . "\n" .
                "Type: " . ucfirst($p->post_type) . "\n\n" .
                ($excerpt !== '' ? "Summary: {$excerpt}\n\n" : '') .
                $clean_body
            );
            $bytes   = strlen($combined_text);
            $est_tok = $this->estimate_tokens_from_text($combined_text, $bytes);
            $slug    = sanitize_title($p->post_name ?: get_the_title($p->ID));
            $is_core = ($p->post_type === 'page' && preg_match('/(about|contact|service|pricing|faq|policy|terms|warranty|financing|hour|location)/i', $slug . ' ' . get_the_title($p->ID)));

            $documents[] = [
                'externalId'      => $p->post_type . '-' . intval($p->ID),
                'postId'          => intval($p->ID),
                'title'           => get_the_title($p->ID) ?: ('Untitled ' . ucfirst($p->post_type)),
                'url'             => get_permalink($p->ID),
                'sourceType'      => $p->post_type === 'page' ? 'page' : 'post',
                'fileName'        => ($slug ?: ($p->post_type . '-' . $p->ID)) . '.txt',
                'mimeType'        => 'text/plain',
                'category'        => $p->post_type === 'page' ? 'company_overview' : 'general_faq',
                'injectionMode'   => $is_core ? 'always_include' : 'keyword_triggered',
                'triggerKeywords' => array_values(array_filter(explode('-', $slug))),
                'excerpt'         => wp_trim_words($clean_body ?: $excerpt, 24),
                'content'         => $combined_text,
                'wordCount'       => str_word_count($clean_body),
                'byteSize'        => $bytes,
                'estimatedTokens' => $est_tok,
                'recommended'     => ($p->post_type === 'page'),
                'updatedAt'       => get_post_modified_time('c', true, $p->ID) ?: gmdate('c'),
            ];

            // If no nav menus were registered, populate key pages into the menu list automatically
            if (count($menus) < 10 && $p->post_type === 'page') {
                $p_url = get_permalink($p->ID);
                if ($p_url && !isset($seen_menu_urls[$p_url])) {
                    $seen_menu_urls[$p_url] = true;
                    $menus[] = [
                        'id'       => 'page-link-' . intval($p->ID),
                        'label'    => get_the_title($p->ID),
                        'url'      => $p_url,
                        'menuName' => 'Published Pages',
                        'type'     => 'navigation',
                    ];
                }
            }
        }

        // 4. Media Library PDFs, Text/CSV Docs & Brand Images
        $media_attachments = get_posts([
            'post_type'      => 'attachment',
            'post_status'    => 'inherit',
            'posts_per_page' => 40,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ]);
        $media_files  = [];
        $brand_images = [];
        foreach ($media_attachments as $att) {
            $mime     = strtolower((string) $att->post_mime_type);
            $att_url  = wp_get_attachment_url($att->ID) ?: '';
            $file_loc = get_attached_file($att->ID);
            $f_name   = $file_loc ? basename($file_loc) : basename(wp_parse_url($att_url, PHP_URL_PATH) ?: ('media-' . $att->ID));
            $f_bytes  = ($file_loc && file_exists($file_loc)) ? (int) @filesize($file_loc) : 0;

            if (strpos($mime, 'pdf') !== false || preg_match('/\.(pdf|txt|md|csv)$/i', $f_name)) {
                $is_pdf = (strpos($mime, 'pdf') !== false || preg_match('/\.pdf$/i', $f_name));
                if ($is_pdf) {
                    $pdf_info = $this->extract_local_pdf_text($att->ID);
                    $doc_text = $pdf_info['content'];
                    $f_bytes  = $pdf_info['byteSize'] ?: $f_bytes;
                } else {
                    $raw_file_text = ($file_loc && file_exists($file_loc) && is_readable($file_loc) && $f_bytes <= 2097152)
                        ? $this->read_local_file_safely($file_loc, 60000)
                        : '';
                    $doc_text = $this->clean_post_text_for_ai($raw_file_text ?: $att->post_content, 45000);
                }
                $est_tok = $this->estimate_tokens_from_text($doc_text, $f_bytes);
                $media_files[] = [
                    'externalId'      => 'media-' . intval($att->ID),
                    'postId'          => intval($att->ID),
                    'title'           => get_the_title($att->ID) ?: $f_name,
                    'url'             => $att_url,
                    'sourceType'      => $is_pdf ? 'pdf' : 'doc',
                    'fileName'        => $f_name,
                    'mimeType'        => $mime ?: ($is_pdf ? 'application/pdf' : 'text/plain'),
                    'category'        => $is_pdf ? 'product_manuals' : 'general_faq',
                    'injectionMode'   => 'always_include',
                    'triggerKeywords' => ['pdf', 'brochure', 'manual', 'guide', sanitize_title(pathinfo($f_name, PATHINFO_FILENAME))],
                    'content'         => $doc_text,
                    'byteSize'        => $f_bytes,
                    'estimatedTokens' => $est_tok,
                    'recommended'     => true,
                    'updatedAt'       => get_post_modified_time('c', true, $att->ID) ?: gmdate('c'),
                ];
            } elseif (strpos($mime, 'image/') === 0 && count($brand_images) < 16) {
                $alt_text = (string) get_post_meta($att->ID, '_wp_attachment_image_alt', true);
                $brand_images[] = [
                    'id'      => intval($att->ID),
                    'title'   => get_the_title($att->ID) ?: $f_name,
                    'altText' => sanitize_text_field($alt_text),
                    'url'     => $att_url,
                    'thumb'   => wp_get_attachment_image_url($att->ID, 'medium') ?: $att_url,
                ];
            }
        }

        // 5. WooCommerce Products or Custom Post Type Inventory
        $sync_type = sanitize_key(get_option(self::OPTION_SYNC_POST_TYPE, ''));
        if ($sync_type === '' && post_type_exists('product')) {
            $sync_type = 'product';
        }
        $products = [];
        if ($sync_type !== '' && post_type_exists($sync_type)) {
            $prod_posts = get_posts([
                'post_type'      => $sync_type,
                'post_status'    => 'publish',
                'posts_per_page' => 150,
                'orderby'        => 'date',
                'order'          => 'DESC',
            ]);
            foreach ($prod_posts as $prod_post) {
                $products[] = $this->build_single_product_payload($prod_post);
            }
        }

        return [
            'identity'    => $identity,
            'menus'       => $menus,
            'documents'   => $documents,
            'mediaFiles'  => $media_files,
            'brandImages' => $brand_images,
            'products'    => $products,
            'syncType'    => $sync_type,
        ];
    }

    /**
     * Build normalized product payload with up to 20 gallery images and custom meta attributes
     */
    public function build_single_product_payload($p) {
        $price      = get_post_meta($p->ID, '_price', true) ?: get_post_meta($p->ID, 'price', true) ?: '0';
        $sale_price = get_post_meta($p->ID, '_sale_price', true) ?: get_post_meta($p->ID, 'sale_price', true) ?: '';
        $sku        = get_post_meta($p->ID, '_sku', true) ?: get_post_meta($p->ID, 'sku', true) ?: ('WP-' . $p->ID);
        $thumb      = get_the_post_thumbnail_url($p->ID, 'large') ?: '';

        $photos = [];
        if ($thumb !== '') {
            $photos[] = (string) $thumb;
        }
        $gallery_ids_raw = get_post_meta($p->ID, '_product_image_gallery', true) ?: get_post_meta($p->ID, 'gallery_image_ids', true) ?: '';
        if (!empty($gallery_ids_raw)) {
            $gallery_ids = array_filter(array_map('intval', explode(',', (string) $gallery_ids_raw)));
            foreach ($gallery_ids as $att_id) {
                if (count($photos) >= 20) {
                    break;
                }
                $att_url = wp_get_attachment_image_url($att_id, 'large') ?: wp_get_attachment_url($att_id);
                if ($att_url && !in_array((string) $att_url, $photos, true)) {
                    $photos[] = (string) $att_url;
                }
            }
        }
        for ($pi = 1; $pi <= 20; $pi++) {
            if (count($photos) >= 20) {
                break;
            }
            $meta_photo = get_post_meta($p->ID, 'photo' . $pi, true) ?: get_post_meta($p->ID, 'PHOTO' . $pi, true) ?: '';
            if (!empty($meta_photo) && is_string($meta_photo) && !in_array($meta_photo, $photos, true)) {
                $photos[] = $meta_photo;
            }
        }
        $photos = array_slice($photos, 0, 20);

        $terms = get_the_terms($p->ID, 'product_cat');
        $cat   = (is_array($terms) && !empty($terms)) ? $terms[0]->name : ucfirst($p->post_type);

        $item_payload = [
            'externalId'  => (string) $p->ID,
            'id'          => (string) $p->ID,
            'sku'         => (string) $sku,
            'title'       => get_the_title($p->ID),
            'price'       => (string) $price,
            'salePrice'   => (string) $sale_price,
            'url'         => get_permalink($p->ID),
            'imageUrl'    => (string) ($photos[0] ?? $thumb),
            'image_url'   => (string) ($photos[0] ?? $thumb),
            'photos'      => $photos,
            'category'    => (string) $cat,
            'description' => $this->clean_post_text_for_ai($p->post_excerpt ?: wp_trim_words($p->post_content, 45), 1200),
            'status'      => 'available',
        ];
        for ($pi = 1; $pi <= 20; $pi++) {
            if (!empty($photos[$pi - 1])) {
                $item_payload['photo' . $pi] = $photos[$pi - 1];
            }
        }
        return $item_payload;
    }

    /**
     * Send a signed, zero-knowledge public client ingest request to the You Go Media Chatbot Service
     */
    public function send_signed_client_ingest_payload($payload, $blocking = true) {
        $business_id = $this->resolve_effective_business_id($payload['businessId'] ?? '');
        $sync_key    = trim((string) get_option(self::OPTION_FEED_API_KEY, ''));
        $host_url          = rtrim(esc_url_raw((string) get_option(self::OPTION_HOST_URL, 'https://chat.yougomedia.com')), '/');
        $enable_hub_mirror = get_option(self::OPTION_ENABLE_HUB_MIRROR, '0') === '1';
        $hub_url           = rtrim(esc_url_raw((string) get_option(self::OPTION_HUB_URL, '')), '/');

        if ($business_id === '' || $sync_key === '') {
            return new WP_Error('missing_credentials', 'Please enter both your Business ID and Client Sync Key (Feed API Key) in Section 1 before pushing data.');
        }

        $payload['businessId']    = $business_id;
        $payload['siteUrl']       = home_url('/');
        $payload['pluginVersion'] = self::VERSION;

        $body_json = wp_json_encode($payload);
        $timestamp = (string) time();
        $signature = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $business_id, $sync_key);

        $headers = [
            'Content-Type'       => 'application/json',
            'Authorization'      => 'Bearer ' . $sync_key,
            'X-Client-Site-Url'  => home_url('/'),
            'X-Client-Timestamp' => $timestamp,
            'X-Client-Signature' => $signature,
        ];

        $primary_endpoint = $host_url . '/api/v1/client-ingest';
        $response = wp_remote_post($primary_endpoint, [
            'timeout'  => $blocking ? 25 : 8,
            'blocking' => $blocking,
            'headers'  => $headers,
            'body'     => $body_json,
        ]);

        // Mirror to Central Hub ONLY when the administrator has explicitly opted in (OFF by default)
        if ($enable_hub_mirror && $hub_url !== '' && preg_match('#^https?://#i', $hub_url)) {
            $hub_endpoint = $hub_url . '/wp-json/yougomedia-chat/v1/client-ingest';
            wp_remote_post($hub_endpoint, [
                'timeout'  => 8,
                'blocking' => false,
                'headers'  => $headers,
                'body'     => $body_json,
            ]);
        }

        if (!$blocking) {
            return ['status' => 'queued'];
        }
        if (is_wp_error($response)) {
            return $response;
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $raw  = wp_remote_retrieve_body($response);
        $data = json_decode($raw, true);

        if ($code >= 200 && $code < 300 && is_array($data)) {
            update_option(self::OPTION_LAST_SYNC_RECEIPT, $data);
            return $data;
        }

        $err_msg = is_array($data) && !empty($data['error'])
            ? (string) $data['error']
            : ('HTTP ' . $code . ' response from Chatbot Ingest Gateway');
        return new WP_Error('ingest_failed', $err_msg);
    }

    /**
     * Handle 1-Click Portable WordPress Context (.json) or Native WordPress WXR (.xml) Export Download
     */
    public function maybe_handle_portable_export_download() {
        if (!is_admin() || empty($_GET['ygm_client_export_format'])) {
            return;
        }
        if (!current_user_can('manage_options')) {
            wp_die('Access Denied');
        }
        check_admin_referer('ygm_client_export_nonce');

        $format      = sanitize_key(wp_unslash($_GET['ygm_client_export_format']));
        $business_id = $this->resolve_effective_business_id() ?: 'you-go-media';
        $snapshot    = $this->gather_site_onboarding_snapshot();
        $all_docs    = array_merge($snapshot['documents'], $snapshot['mediaFiles']);

        if ($format === 'wxr_xml') {
            header('Content-Type: application/xml; charset=utf-8');
            header('Content-Disposition: attachment; filename="yougomedia-wp-context-' . $business_id . '-' . gmdate('Y-m-d') . '.xml"');
            echo '<?xml version="1.0" encoding="UTF-8" ?>' . "\n";
            echo '<rss version="2.0" xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:wp="http://wordpress.org/export/1.2/">' . "\n";
            echo "<channel>\n";
            echo '  <title>' . esc_xml($snapshot['identity']['companyName']) . "</title>\n";
            echo '  <link>' . esc_url($snapshot['identity']['websiteUrl']) . "</link>\n";
            echo '  <description>' . esc_xml($snapshot['identity']['tagline']) . "</description>\n";
            echo '  <language>' . esc_xml($snapshot['identity']['locale']) . "</language>\n";
            echo "  <wp:wxr_version>1.2</wp:wxr_version>\n";
            foreach ($all_docs as $doc) {
                $p_type = ($doc['sourceType'] === 'pdf' || $doc['sourceType'] === 'doc') ? 'attachment' : sanitize_key((string) $doc['sourceType']);
                echo "  <item>\n";
                echo '    <title>' . esc_xml((string) ($doc['title'] ?? '')) . "</title>\n";
                echo '    <link>' . esc_url($doc['url']) . "</link>\n";
                echo '    <wp:post_id>' . absint($doc['postId'] ?? 0) . "</wp:post_id>\n";
                echo '    <wp:post_type>' . esc_xml($p_type) . "</wp:post_type>\n";
                echo "    <wp:status>publish</wp:status>\n";
                if ($p_type === 'attachment') {
                    echo '    <wp:attachment_url>' . esc_url($doc['url']) . "</wp:attachment_url>\n";
                }
                echo '    <content:encoded>' . esc_xml((string) ($doc['content'] ?? '')) . "</content:encoded>\n";
                echo "  </item>\n";
            }
            echo "</channel>\n</rss>";
            exit;
        }

        // Default: Portable WordPress Context Bundle (.json)
        $bundle = [
            'businessId'    => $business_id,
            'siteUrl'       => home_url('/'),
            'exportedAt'    => gmdate('c'),
            'pluginVersion' => self::VERSION,
            'action'        => 'wxr_bundle_import',
            'identity'      => $snapshot['identity'],
            'menus'         => $snapshot['menus'],
            'documents'     => $all_docs,
            'products'      => $snapshot['products'],
        ];
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="yougomedia-wp-context-' . $business_id . '-' . gmdate('Y-m-d') . '.json"');
        echo wp_json_encode($bundle, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Build the clean, self-contained HTML/JS embed snippet for a given configuration
     */
    public function get_embed_script_html($args = []) {
        $business_id = $this->resolve_effective_business_id($args['business_id'] ?? '');
        if ($business_id === '') {
            $business_id = 'you-go-media';
        }
        $bot_name    = sanitize_text_field($args['bot_name'] ?? get_option(self::OPTION_BOT_NAME, 'YouGo AI'));
        $raw_invite  = sanitize_text_field($args['invitation_text'] ?? get_option(self::OPTION_INVITATION_TEXT, ''));
        $invite_text = $raw_invite !== ''
            ? str_replace('{botName}', $bot_name, $raw_invite)
            : ('Chat with ' . $bot_name);
        $has_manual_override = $raw_invite !== '';
        $bubble_bg   = sanitize_hex_color($args['bubble_bg'] ?? get_option(self::OPTION_BUBBLE_BG, '#0099cc')) ?: '#0099cc';
        $default_theme = sanitize_key($args['theme'] ?? get_option(self::OPTION_DEFAULT_THEME, 'classic')) ?: 'classic';
        $raw_window_template = sanitize_key($args['window_template'] ?? get_option(self::OPTION_WINDOW_TEMPLATE, 'default_rounded'));
        $valid_window_templates = [
            'default_rounded'  => 24,
            'executive_square' => 4,
            'wide_showroom'    => 16,
            'compact_minimal'  => 12,
        ];
        $window_template = isset($valid_window_templates[$raw_window_template]) ? $raw_window_template : 'default_rounded';
        $open_radius_px  = $valid_window_templates[$window_template];
        $design      = sanitize_key($args['design'] ?? get_option(self::OPTION_DESIGN, 'circular_bubble'));
        $desktop_width  = max(340, min(760, intval($args['desktop_width'] ?? get_option(self::OPTION_DESKTOP_WIDTH, 400))));
        $desktop_height = max(520, min(920, intval($args['desktop_height'] ?? get_option(self::OPTION_DESKTOP_HEIGHT, 740))));
        $allow_resize   = ($args['allow_desktop_resize'] ?? get_option(self::OPTION_ALLOW_DESKTOP_RESIZE, '1')) !== '0';
        $position_raw   = sanitize_key($args['position'] ?? get_option(self::OPTION_WIDGET_POSITION, 'bottom-right'));
        $widget_position = in_array($position_raw, ['bottom-right', 'bottom-left', 'top-right', 'top-left'], true) ? $position_raw : 'bottom-right';
        $offset_x       = max(0, min(300, intval($args['offset_x'] ?? get_option(self::OPTION_WIDGET_OFFSET_X, 24))));
        $offset_y       = max(0, min(300, intval($args['offset_y'] ?? get_option(self::OPTION_WIDGET_OFFSET_Y, 24))));
        $is_left        = ($widget_position === 'bottom-left' || $widget_position === 'top-left');
        $is_top         = ($widget_position === 'top-right' || $widget_position === 'top-left');
        $vert_prop      = $is_top ? 'top' : 'bottom';
        $horiz_prop     = $is_left ? 'left' : 'right';
        $host_url    = rtrim(esc_url_raw($args['host_url'] ?? get_option(self::OPTION_HOST_URL, 'https://chat.yougomedia.com')), '/');
        $site_host   = wp_parse_url(home_url(), PHP_URL_HOST) ?: 'yougomedia.com';
        $iframe_url_raw = $host_url . '/?businessId=' . rawurlencode($business_id) . '&parentHost=' . rawurlencode($site_host) . '&theme=' . rawurlencode($default_theme) . '&windowTemplate=' . rawurlencode($window_template);

        if ($design === 'standard_frame') {
            ob_start();
            ?>
<div id="ygm-chatbot-embed-wrapper" style="position:fixed;<?php echo esc_attr($vert_prop); ?>:<?php echo intval($offset_y); ?>px;<?php echo esc_attr($horiz_prop); ?>:<?php echo intval($offset_x); ?>px;width:<?php echo intval($desktop_width); ?>px;height:<?php echo intval($desktop_height); ?>px;max-width:100vw;max-height:100dvh;z-index:2147483000;pointer-events:none;">
    <iframe
        src="<?php echo esc_url($iframe_url_raw); ?>"
        style="width:100%;height:100%;border:none;background:transparent;pointer-events:auto;"
        <?php if (function_exists('wp_is_mobile') && wp_is_mobile()) : ?>allow="microphone"<?php endif; ?>
        title="<?php echo esc_attr($invite_text); ?>"
    ></iframe>
</div>
            <?php
            return trim((string) ob_get_clean());
        }

        // Enqueue WordPress-registered launcher script + inline configuration object (no raw inline <script> tag)
        if (!wp_script_is('ygm-client-widget', 'registered')) {
            $this->register_frontend_assets();
        }
        $widget_cfg = [
            'appUrl'                  => esc_url_raw($iframe_url_raw),
            'botName'                 => $bot_name,
            'invitationText'          => $invite_text,
            'hasManualOverride'       => $has_manual_override,
            'bubbleBg'                => $bubble_bg,
            'windowTemplate'          => $window_template,
            'openRadiusPx'            => $open_radius_px,
            'desktopWidth'            => $desktop_width,
            'desktopHeight'           => $desktop_height,
            'allowDesktopResize'      => $allow_resize,
            'widgetPosition'          => $widget_position,
            'offsetX'                 => $offset_x,
            'offsetY'                 => $offset_y,
            'enablePageContext'       => get_option(self::OPTION_ENABLE_PAGE_CONTEXT, '0') === '1',
            'enableFrontendAnalytics' => get_option(self::OPTION_ENABLE_FRONTEND_ANALYTICS, '0') === '1',
        ];
        wp_enqueue_script('ygm-client-widget');
        if (!$this->widget_inline_attached) {
            wp_add_inline_script(
                'ygm-client-widget',
                'window.YGM_CLIENT_WIDGET_CFG = ' . wp_json_encode($widget_cfg) . ';',
                'before'
            );
            $this->widget_inline_attached = true;
        }
        // Fallback: if a theme calls the template tag or shortcode after wp_print_footer_scripts has already fired,
        // flush the registered handle immediately so the inline config and widget script still load.
        if (did_action('wp_print_footer_scripts')) {
            wp_print_scripts(['ygm-client-widget']);
        }

        return '<div id="ygm-chatbot-mount-anchor"></div>';
    }

    /**
     * Build copy-pasteable standalone HTML/JS embed snippet text for the Settings screen textarea.
     */
    public function get_manual_embed_snippet_text($args = []) {
        $business_id = $this->resolve_effective_business_id($args['business_id'] ?? '');
        if ($business_id === '') {
            $business_id = 'you-go-media';
        }
        $host_url        = rtrim(esc_url_raw($args['host_url'] ?? get_option(self::OPTION_HOST_URL, 'https://chat.yougomedia.com')), '/');
        $default_theme   = sanitize_key($args['theme'] ?? get_option(self::OPTION_DEFAULT_THEME, 'classic')) ?: 'classic';
        $raw_tpl         = sanitize_key($args['window_template'] ?? get_option(self::OPTION_WINDOW_TEMPLATE, 'default_rounded'));
        $window_template = in_array($raw_tpl, ['default_rounded', 'executive_square', 'wide_showroom', 'compact_minimal'], true) ? $raw_tpl : 'default_rounded';
        $bubble_bg       = sanitize_hex_color($args['bubble_bg'] ?? get_option(self::OPTION_BUBBLE_BG, '#0099cc')) ?: '#0099cc';
        $bot_name        = sanitize_text_field($args['bot_name'] ?? get_option(self::OPTION_BOT_NAME, 'YouGo AI'));
        return sprintf(
            '<scr' . 'ipt src="%s/embed.js" data-business-id="%s" data-theme="%s" data-window-template="%s" data-bubble-bg="%s" data-bot-name="%s" defer></scr' . 'ipt>',
            esc_url($host_url),
            esc_attr($business_id),
            esc_attr($default_theme),
            esc_attr($window_template),
            esc_attr($bubble_bg),
            esc_attr($bot_name)
        );
    }

    /**
     * Shortcode: [yougomedia_chatbot business_id="" bot_name="" invitation_text="" bubble_bg="" window_template="default_rounded" design="circular_bubble"]
     */
    public function render_chatbot_shortcode($atts = []) {
        if ($this->widget_rendered) {
            return '';
        }
        $atts = shortcode_atts([
            'business_id'          => '',
            'bot_name'             => get_option(self::OPTION_BOT_NAME, 'YouGo AI'),
            'invitation_text'      => get_option(self::OPTION_INVITATION_TEXT, ''),
            'bubble_bg'            => get_option(self::OPTION_BUBBLE_BG, '#0099cc'),
            'theme'                => get_option(self::OPTION_DEFAULT_THEME, 'classic'),
            'window_template'      => get_option(self::OPTION_WINDOW_TEMPLATE, 'default_rounded'),
            'design'               => get_option(self::OPTION_DESIGN, 'circular_bubble'),
            'desktop_width'        => get_option(self::OPTION_DESKTOP_WIDTH, 400),
            'desktop_height'       => get_option(self::OPTION_DESKTOP_HEIGHT, 740),
            'allow_desktop_resize' => get_option(self::OPTION_ALLOW_DESKTOP_RESIZE, '1'),
        ], $atts, 'yougomedia_chatbot');

        $atts['business_id'] = $this->resolve_effective_business_id($atts['business_id']);
        if (empty($atts['business_id'])) {
            return '<!-- You Go Media Chatbot: Please configure your Business ID in Settings -> YGM Chatbot or Network Admin -> YGM Franchise Network -->';
        }

        $this->widget_rendered = true;
        return $this->get_embed_script_html($atts);
    }

    /**
     * Optional Automatic Sitewide Footer Attachment (wp_footer)
     */
    public function maybe_render_footer_chatbot() {
        if (is_admin() || $this->widget_rendered) {
            return;
        }
        $auto_footer_enabled = get_option(self::OPTION_AUTO_FOOTER, '1') === '1'
            || (function_exists('is_multisite') && is_multisite() && get_site_option(self::SITE_OPTION_NETWORK_AUTO_FOOTER, '1') === '1');
        if (!$auto_footer_enabled) {
            return;
        }
        $business_id = $this->resolve_effective_business_id();
        if ($business_id === '' || $this->is_current_page_excluded()) {
            return;
        }
        echo wp_kses(
            $this->render_chatbot_shortcode([
                'business_id'     => $business_id,
                'bot_name'        => get_option(self::OPTION_BOT_NAME, 'YouGo AI'),
                'invitation_text' => get_option(self::OPTION_INVITATION_TEXT, ''),
                'bubble_bg'       => get_option(self::OPTION_BUBBLE_BG, '#0099cc'),
                'theme'           => get_option(self::OPTION_DEFAULT_THEME, 'classic'),
                'window_template' => get_option(self::OPTION_WINDOW_TEMPLATE, 'default_rounded'),
                'design'          => get_option(self::OPTION_DESIGN, 'circular_bubble'),
            ]),
            self::get_allowed_embed_html_tags()
        );
    }

    /**
     * Opt-In Automatic Delta Sync when a WordPress Page, Post, or Product is saved (OFF by default)
     */
    public function maybe_sync_post_to_ygm_hub($post_id, $post) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (wp_is_post_revision($post_id) || !$post || $post->post_status !== 'publish') {
            return;
        }
        if (get_option(self::OPTION_AUTO_SYNC_ON_SAVE, '0') !== '1') {
            return;
        }
        $business_id  = $this->resolve_effective_business_id();
        $feed_api_key = trim((string) get_option(self::OPTION_FEED_API_KEY, ''));
        if ($business_id === '' || $feed_api_key === '') {
            return;
        }

        $sync_type = sanitize_key(get_option(self::OPTION_SYNC_POST_TYPE, ''));
        if ($sync_type === '' && post_type_exists('product')) {
            $sync_type = 'product';
        }

        // If this is a WooCommerce product or configured custom post type, sync ONLY if Products auto-sync is explicitly opted in
        if ($sync_type !== '' && $post->post_type === $sync_type) {
            if (get_option(self::OPTION_AUTO_SYNC_PRODUCTS, '0') !== '1') {
                return;
            }
            $prod_item = $this->build_single_product_payload($post);
            $this->send_signed_client_ingest_payload([
                'businessId' => $business_id,
                'action'     => 'delta_upsert',
                'products'   => [$prod_item],
            ], false);
            return;
        }

        // If this is a published Page or Post, sync ONLY if that specific content type is explicitly opted in
        if ($post->post_type === 'page' || $post->post_type === 'post') {
            $type_opted_in = ($post->post_type === 'page')
                ? (get_option(self::OPTION_AUTO_SYNC_PAGES, '0') === '1')
                : (get_option(self::OPTION_AUTO_SYNC_POSTS, '0') === '1');
            if (!$type_opted_in) {
                return;
            }
            $clean_body = $this->clean_post_text_for_ai($post->post_content, 45000);
            if ($clean_body === '') {
                return;
            }
            $slug = sanitize_title($post->post_name ?: get_the_title($post->ID));
            $combined_text = "Title: " . get_the_title($post->ID) . "\nURL: " . get_permalink($post->ID) . "\n\n" . $clean_body;
            $this->send_signed_client_ingest_payload([
                'businessId' => $business_id,
                'action'     => 'delta_upsert',
                'documents'  => [
                    [
                        'externalId'      => $post->post_type . '-' . intval($post->ID),
                        'title'           => get_the_title($post->ID),
                        'url'             => get_permalink($post->ID),
                        'sourceType'      => $post->post_type === 'page' ? 'page' : 'post',
                        'fileName'        => ($slug ?: ($post->post_type . '-' . $post->ID)) . '.txt',
                        'mimeType'        => 'text/plain',
                        'category'        => $post->post_type === 'page' ? 'company_overview' : 'general_faq',
                        'injectionMode'   => $post->post_type === 'page' ? 'always_include' : 'keyword_triggered',
                        'triggerKeywords' => array_values(array_filter(explode('-', $slug))),
                        'content'         => $combined_text,
                        'byteSize'        => strlen($combined_text),
                    ],
                ],
            ], false);
        }
    }

    /**
     * Opt-In Automatic Delta Sync when a PDF is uploaded/edited in the WordPress Media Library (OFF by default)
     */
    public function maybe_sync_attachment_to_ygm_hub($attachment_id) {
        if (
            get_option(self::OPTION_AUTO_SYNC_ON_SAVE, '0') !== '1'
            || get_option(self::OPTION_AUTO_SYNC_PDFS, '0') !== '1'
        ) {
            return;
        }
        $business_id  = $this->resolve_effective_business_id();
        $feed_api_key = trim((string) get_option(self::OPTION_FEED_API_KEY, ''));
        if ($business_id === '' || $feed_api_key === '') {
            return;
        }
        $att = get_post($attachment_id);
        if (!$att || $att->post_type !== 'attachment') {
            return;
        }
        $mime    = strtolower((string) $att->post_mime_type);
        $att_url = wp_get_attachment_url($att->ID) ?: '';
        if (strpos($mime, 'pdf') === false && !preg_match('/\.pdf$/i', $att_url)) {
            return;
        }
        $pdf_info = $this->extract_local_pdf_text($att->ID);
        $file_loc = get_attached_file($att->ID);
        $f_name   = $file_loc ? basename($file_loc) : ('document-' . $att->ID . '.pdf');

        $this->send_signed_client_ingest_payload([
            'businessId' => $business_id,
            'action'     => 'delta_upsert',
            'documents'  => [
                [
                    'externalId'      => 'media-' . intval($att->ID),
                    'title'           => get_the_title($att->ID) ?: $f_name,
                    'url'             => $att_url,
                    'sourceType'      => 'pdf',
                    'fileName'        => $f_name,
                    'mimeType'        => 'application/pdf',
                    'category'        => 'product_manuals',
                    'injectionMode'   => 'always_include',
                    'triggerKeywords' => ['pdf', 'brochure', 'manual', 'guide'],
                    'content'         => $pdf_info['content'],
                    'byteSize'        => $pdf_info['byteSize'],
                ],
            ],
        ], false);
    }

    /**
     * Opt-In Automatic Delta Removal when an opted-in WordPress Post, Page, Product, or PDF is trashed or deleted (OFF by default)
     */
    public function maybe_remove_deleted_post_from_ygm_hub($post_id) {
        if (get_option(self::OPTION_AUTO_SYNC_ON_SAVE, '0') !== '1') {
            return;
        }
        $business_id  = $this->resolve_effective_business_id();
        $feed_api_key = trim((string) get_option(self::OPTION_FEED_API_KEY, ''));
        if ($business_id === '' || $feed_api_key === '') {
            return;
        }
        $post = get_post($post_id);
        if (!$post) {
            return;
        }

        $sync_type = sanitize_key(get_option(self::OPTION_SYNC_POST_TYPE, ''));
        if ($sync_type === '' && post_type_exists('product')) {
            $sync_type = 'product';
        }

        $allowed = false;
        if ($sync_type !== '' && $post->post_type === $sync_type) {
            $allowed = get_option(self::OPTION_AUTO_SYNC_PRODUCTS, '0') === '1';
        } elseif ($post->post_type === 'page') {
            $allowed = get_option(self::OPTION_AUTO_SYNC_PAGES, '0') === '1';
        } elseif ($post->post_type === 'post') {
            $allowed = get_option(self::OPTION_AUTO_SYNC_POSTS, '0') === '1';
        } elseif ($post->post_type === 'attachment') {
            $mime    = strtolower((string) $post->post_mime_type);
            $att_url = wp_get_attachment_url($post->ID) ?: '';
            $is_pdf  = (strpos($mime, 'pdf') !== false || preg_match('/\.pdf$/i', $att_url));
            $allowed = $is_pdf && (get_option(self::OPTION_AUTO_SYNC_PDFS, '0') === '1');
        }
        if (!$allowed) {
            return;
        }

        $ids_to_remove = [
            (string) $post_id,
            $post->post_type . '-' . intval($post_id),
            'media-' . intval($post_id),
        ];
        $this->send_signed_client_ingest_payload([
            'businessId'        => $business_id,
            'action'            => 'remove_item',
            'removeExternalIds' => $ids_to_remove,
        ], false);
    }

    public function register_admin_menu() {
        add_options_page(
            'You Go Media AI Chatbot',
            'YGM AI Chatbot',
            'manage_options',
            'ygm-chatbot-client',
            [$this, 'render_settings_page']
        );
    }

    /**
     * Register WordPress Multisite Network Admin Settings page for Franchise Networks (v3.3.0).
     */
    public function register_network_admin_menu() {
        add_submenu_page(
            'settings.php',
            'YGM Franchise Network',
            'YGM Franchise Network',
            'manage_network_options',
            'ygm-chatbot-franchise-network',
            [$this, 'render_network_settings_page']
        );
    }

    /**
     * Render Network Admin page for deploying a single Network-Activated plugin across 65+ franchise subsites.
     */
    public function render_network_settings_page() {
        if (!current_user_can('manage_network_options')) {
            wp_die('Access Denied');
        }

        $save_notice = '';
        if (isset($_POST['ygm_network_save']) && check_admin_referer('ygm_network_franchise_nonce')) {
            $network_key = isset($_POST['ygm_network_franchise_key'])
                ? sanitize_text_field(wp_unslash($_POST['ygm_network_franchise_key']))
                : '';
            $fallback_id = isset($_POST['ygm_network_fallback_business_id'])
                ? sanitize_key(wp_unslash($_POST['ygm_network_fallback_business_id']))
                : '';
            $auto_footer = isset($_POST['ygm_network_auto_footer']) ? '1' : '0';
            $raw_json    = isset($_POST['ygm_network_domain_map_json'])
                ? trim(sanitize_textarea_field(wp_unslash($_POST['ygm_network_domain_map_json'])))
                : '';

            $valid_json = true;
            if ($raw_json !== '') {
                $decoded = json_decode($raw_json, true);
                if (!is_array($decoded)) {
                    $valid_json = false;
                } else {
                    $source_entries = [];
                    $has_nested_sections = (isset($decoded['domains']) && is_array($decoded['domains']))
                        || (isset($decoded['subsitePaths']) && is_array($decoded['subsitePaths']));
                    if ($has_nested_sections) {
                        if (isset($decoded['domains']) && is_array($decoded['domains'])) {
                            foreach ($decoded['domains'] as $dk => $dv) {
                                $source_entries[$dk] = $dv;
                            }
                        }
                        if (isset($decoded['subsitePaths']) && is_array($decoded['subsitePaths'])) {
                            foreach ($decoded['subsitePaths'] as $pk => $pv) {
                                $source_entries[$pk] = $pv;
                            }
                        }
                    } else {
                        $source_entries = $decoded;
                    }
                    $sanitized_map = [];
                    foreach ($source_entries as $domain_key => $bid_val) {
                        if (!is_scalar($bid_val)) {
                            continue;
                        }
                        $clean_k = strtolower(trim(sanitize_text_field((string) $domain_key)));
                        $clean_k = preg_replace('#^https?://#i', '', $clean_k);
                        $clean_k = preg_replace('#^www\.#i', '', $clean_k);
                        $clean_k = rtrim($clean_k, '/');
                        $clean_v = sanitize_key((string) $bid_val);
                        if ($clean_k !== '' && $clean_v !== '') {
                            $sanitized_map[$clean_k] = $clean_v;
                        }
                    }
                    $raw_json = wp_json_encode($sanitized_map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
                }
            }

            update_site_option(self::SITE_OPTION_NETWORK_KEY, $network_key);
            update_site_option(self::SITE_OPTION_FALLBACK_BUSINESS_ID, $fallback_id);
            update_site_option(self::SITE_OPTION_NETWORK_AUTO_FOOTER, $auto_footer);

            if ($valid_json) {
                update_site_option(self::SITE_OPTION_DOMAIN_MAP_JSON, $raw_json);
                $save_notice = '<div class="notice notice-success is-dismissible"><p><strong>Franchise Network Multisite settings saved.</strong> Subsites automatically resolve their assigned Franchise Business ID.</p></div>';
            } else {
                $save_notice = '<div class="notice notice-error is-dismissible"><p><strong>Invalid Domain Map JSON:</strong> Please paste a valid JSON object mapping domains or subsite paths to Business IDs (e.g., <code>{"denver.example-franchise.com": "branch-denver-co"}</code>).</p></div>';
            }
        }

        $network_key = (string) get_site_option(self::SITE_OPTION_NETWORK_KEY, '');
        $fallback_id = (string) get_site_option(self::SITE_OPTION_FALLBACK_BUSINESS_ID, '');
        $domain_map  = (string) get_site_option(self::SITE_OPTION_DOMAIN_MAP_JSON, '');
        $auto_footer = get_site_option(self::SITE_OPTION_NETWORK_AUTO_FOOTER, '1') === '1';
        $decoded_map = json_decode($domain_map, true);
        if (is_array($decoded_map) && (isset($decoded_map['domains']) || isset($decoded_map['subsitePaths']))) {
            $mapped_count = (isset($decoded_map['domains']) && is_array($decoded_map['domains']) ? count($decoded_map['domains']) : 0)
                + (isset($decoded_map['subsitePaths']) && is_array($decoded_map['subsitePaths']) ? count($decoded_map['subsitePaths']) : 0);
        } else {
            $mapped_count = is_array($decoded_map) ? count($decoded_map) : 0;
        }
        ?>
        <div class="wrap">
            <h1>YouGo AI - WordPress Multisite Franchise Network (v<?php echo esc_html(self::VERSION); ?>)</h1>
            <p>Network-activate this plugin once and paste the Domain-to-Franchise JSON map exported from Command Console &rarr; Franchise Network &rarr; WordPress Multisite. Each subsite automatically loads its local franchise chatbot while local site overrides remain respected.</p>
            <?php echo wp_kses_post($save_notice); ?>
            <form method="post" action="">
                <?php wp_nonce_field('ygm_network_franchise_nonce'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="ygm_network_franchise_key">Corporate Franchise Network Key</label></th>
                        <td>
                            <input type="text" id="ygm_network_franchise_key" name="ygm_network_franchise_key" class="regular-text code" value="<?php echo esc_attr($network_key); ?>" placeholder="fnk_..." />
                            <p class="description">Copy from Command Console &rarr; Franchise Network &rarr; WordPress Multisite.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ygm_network_fallback_business_id">Corporate HQ Fallback Business ID</label></th>
                        <td>
                            <input type="text" id="ygm_network_fallback_business_id" name="ygm_network_fallback_business_id" class="regular-text code" value="<?php echo esc_attr($fallback_id); ?>" placeholder="franchise-corporate-hq" />
                            <p class="description">Used for the main corporate site or any unmapped subsite without a local Business ID override.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Network-Wide Auto-Footer</th>
                        <td>
                            <label>
                                <input type="checkbox" name="ygm_network_auto_footer" value="1" <?php checked($auto_footer); ?> />
                                Automatically attach the resolved franchise chatbot launcher to <code>wp_footer</code> on every subsite
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ygm_network_domain_map_json">Domain / Subsite Path &rarr; Business ID Map (JSON)</label></th>
                        <td>
                            <textarea id="ygm_network_domain_map_json" name="ygm_network_domain_map_json" rows="14" class="large-text code" placeholder='{"denver.example-franchise.com": "branch-denver-co", "example-franchise.com/dallas": "branch-dallas-tx"}'><?php echo esc_textarea($domain_map); ?></textarea>
                            <p class="description">
                                Currently mapped entries: <strong><?php echo intval($mapped_count); ?></strong>.
                                Resolution order per subsite: (1) local subsite Business ID override, (2) <code>host/subsite-path</code>, (3) <code>host</code>, (4) <code>/subsite-slug</code>, (5) Corporate HQ Fallback Business ID.
                            </p>
                        </td>
                    </tr>
                </table>
                <?php submit_button('Save Franchise Network Settings', 'primary', 'ygm_network_save'); ?>
            </form>
        </div>
        <?php
    }

    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            wp_die('Access Denied');
        }

        // 1. Handle Settings Save
        if (isset($_POST['ygm_client_save']) && check_admin_referer('ygm_client_settings_nonce')) {
            update_option(self::OPTION_BUSINESS_ID, sanitize_key(wp_unslash($_POST['ygm_client_business_id'] ?? '')));
            update_option(self::OPTION_BOT_NAME, sanitize_text_field(wp_unslash($_POST['ygm_client_bot_name'] ?? 'YouGo AI')));
            update_option(self::OPTION_INVITATION_TEXT, sanitize_text_field(wp_unslash($_POST['ygm_client_invitation_text'] ?? '')));
            update_option(self::OPTION_BUBBLE_BG, sanitize_hex_color(wp_unslash($_POST['ygm_client_bubble_bg'] ?? '#0099cc')) ?: '#0099cc');
            update_option(self::OPTION_DEFAULT_THEME, sanitize_key(wp_unslash($_POST['ygm_client_default_theme'] ?? 'classic')) ?: 'classic');
            $submitted_window_template = sanitize_key(wp_unslash($_POST['ygm_client_window_template'] ?? 'default_rounded'));
            if (!in_array($submitted_window_template, ['default_rounded', 'executive_square', 'wide_showroom', 'compact_minimal'], true)) {
                $submitted_window_template = 'default_rounded';
            }
            update_option(self::OPTION_WINDOW_TEMPLATE, $submitted_window_template);
            update_option(self::OPTION_DESIGN, sanitize_key(wp_unslash($_POST['ygm_client_design'] ?? 'circular_bubble')));
            update_option(self::OPTION_DESKTOP_WIDTH, max(340, min(760, intval($_POST['ygm_client_desktop_width'] ?? 400))));
            update_option(self::OPTION_DESKTOP_HEIGHT, max(520, min(920, intval($_POST['ygm_client_desktop_height'] ?? 740))));
            update_option(self::OPTION_ALLOW_DESKTOP_RESIZE, isset($_POST['ygm_client_allow_desktop_resize']) ? '1' : '0');
            update_option(self::OPTION_AUTO_FOOTER, isset($_POST['ygm_client_auto_footer']) ? '1' : '0');
            update_option(self::OPTION_AUTO_SYNC_ON_SAVE, isset($_POST['ygm_client_auto_sync_on_save']) ? '1' : '0');
            update_option(self::OPTION_AUTO_SYNC_PAGES, isset($_POST['ygm_client_auto_sync_pages']) ? '1' : '0');
            update_option(self::OPTION_AUTO_SYNC_POSTS, isset($_POST['ygm_client_auto_sync_posts']) ? '1' : '0');
            update_option(self::OPTION_AUTO_SYNC_PDFS, isset($_POST['ygm_client_auto_sync_pdfs']) ? '1' : '0');
            update_option(self::OPTION_AUTO_SYNC_PRODUCTS, isset($_POST['ygm_client_auto_sync_products']) ? '1' : '0');
            update_option(self::OPTION_ENABLE_HUB_MIRROR, isset($_POST['ygm_client_enable_hub_mirror']) ? '1' : '0');
            update_option(self::OPTION_ENABLE_PAGE_CONTEXT, isset($_POST['ygm_client_enable_page_context']) ? '1' : '0');
            update_option(self::OPTION_ENABLE_FRONTEND_ANALYTICS, isset($_POST['ygm_client_enable_frontend_analytics']) ? '1' : '0');
            update_option(self::OPTION_EXCLUDE_PATHS, sanitize_textarea_field(wp_unslash($_POST['ygm_client_exclude_paths'] ?? '')));
            update_option(self::OPTION_HOST_URL, esc_url_raw(wp_unslash($_POST['ygm_client_host_url'] ?? 'https://chat.yougomedia.com')));
            $submitted_hub_url = trim((string) esc_url_raw(wp_unslash($_POST['ygm_client_hub_url'] ?? '')));
            if ($submitted_hub_url !== '' && !preg_match('#^https?://#i', $submitted_hub_url)) {
                $submitted_hub_url = '';
            }
            update_option(self::OPTION_HUB_URL, $submitted_hub_url);
            update_option(self::OPTION_FEED_API_KEY, sanitize_text_field(wp_unslash($_POST['ygm_client_feed_api_key'] ?? '')));
            update_option(self::OPTION_SYNC_POST_TYPE, sanitize_key(wp_unslash($_POST['ygm_client_sync_post_type'] ?? '')));
            update_option(self::OPTION_REMOTE_FEED_URL, esc_url_raw(wp_unslash($_POST['ygm_client_remote_feed_url'] ?? '')));

            echo '<div class="notice notice-success is-dismissible"><p><strong>You Go Media AI Chatbot settings saved.</strong></p></div>';
        }

        // 2. Handle Interactive 5-Step Onboarding Wizard Selective Push
        $wizard_notice_html = '';
        if (isset($_POST['ygm_client_wizard_push']) && check_admin_referer('ygm_client_wizard_nonce')) {
            $snapshot = $this->gather_site_onboarding_snapshot();
            $include_identity = !empty($_POST['ygm_wiz_include_identity']);
            $selected_menus   = isset($_POST['ygm_wiz_menus']) && is_array($_POST['ygm_wiz_menus'])
                ? array_map('sanitize_text_field', wp_unslash($_POST['ygm_wiz_menus']))
                : [];
            $selected_docs    = isset($_POST['ygm_wiz_docs']) && is_array($_POST['ygm_wiz_docs'])
                ? array_map('sanitize_text_field', wp_unslash($_POST['ygm_wiz_docs']))
                : [];
            $doc_modes        = isset($_POST['ygm_wiz_doc_mode']) && is_array($_POST['ygm_wiz_doc_mode'])
                ? array_map('sanitize_key', wp_unslash($_POST['ygm_wiz_doc_mode']))
                : [];
            $selected_prods   = isset($_POST['ygm_wiz_products']) && is_array($_POST['ygm_wiz_products'])
                ? array_map('sanitize_text_field', wp_unslash($_POST['ygm_wiz_products']))
                : [];

            $push_menus = [];
            foreach ($snapshot['menus'] as $m) {
                if (in_array($m['id'], $selected_menus, true)) {
                    $push_menus[] = $m;
                }
            }

            $all_available_docs = array_merge($snapshot['documents'], $snapshot['mediaFiles']);
            $push_docs = [];
            foreach ($all_available_docs as $d) {
                if (in_array($d['externalId'], $selected_docs, true)) {
                    if (!empty($doc_modes[$d['externalId']])) {
                        $d['injectionMode'] = ($doc_modes[$d['externalId']] === 'always_include') ? 'always_include' : 'keyword_triggered';
                    }
                    $push_docs[] = $d;
                }
            }

            $push_prods = [];
            foreach ($snapshot['products'] as $pr) {
                if (in_array((string) $pr['externalId'], $selected_prods, true)) {
                    $push_prods[] = $pr;
                }
            }

            $stored_reg_for_push = get_option(self::OPTION_REGIONAL_STANDARDS, ['mode' => 'auto']);
            $ingest_result = $this->send_signed_client_ingest_payload([
                'businessId'     => get_option(self::OPTION_BUSINESS_ID, ''),
                'action'         => 'onboarding_push',
                'identity'       => $include_identity ? $snapshot['identity'] : null,
                'regionalConfig' => is_array($stored_reg_for_push) ? $stored_reg_for_push : ['mode' => 'auto'],
                'menus'          => $push_menus,
                'documents'      => $push_docs,
                'products'       => $push_prods,
            ], true);

            if (is_wp_error($ingest_result)) {
                $wizard_notice_html = '<div class="notice notice-error is-dismissible"><p><strong>WordPress Onboarding Sync Error:</strong> ' . esc_html($ingest_result->get_error_message()) . '</p></div>';
            } else {
                $warn_html = '';
                if (!empty($ingest_result['warnings']) && is_array($ingest_result['warnings'])) {
                    foreach ($ingest_result['warnings'] as $w) {
                        $warn_html .= '<br/><span style="color:#b45309;font-weight:600;">Note: ' . esc_html((string) $w) . '</span>';
                    }
                }
                $wizard_notice_html = '<div class="notice notice-success is-dismissible"><p><strong>WordPress Site Context Synced to Your AI Chatbot!</strong> ' .
                    'Identity Updated: <strong>' . (!empty($ingest_result['identityUpdated']) ? 'Yes' : 'No') . '</strong> | ' .
                    'Menu Links Added: <strong>' . intval($ingest_result['menusSynced'] ?? 0) . '</strong> | ' .
                    'Pages/PDFs Indexed: <strong>' . intval($ingest_result['documentsUpserted'] ?? 0) . '</strong> (' .
                    'Vault Quota: <strong>' . intval($ingest_result['vaultDocumentCount'] ?? 0) . ' / ' . intval($ingest_result['maxAllowedVaultFiles'] ?? 10) . ' files</strong>, ' .
                    'One-Time Indexing Tokens Charged: <strong>' . number_format_i18n(intval($ingest_result['indexingTokensCharged'] ?? 0)) . ' tok</strong>) | ' .
                    'Products Synced: <strong>' . intval($ingest_result['productsSynced'] ?? 0) . '</strong>.' .
                    $warn_html .
                    '</p></div>';
            }
        }

        // 3. Handle Two-Way Email Studio & Free Basic Brand Colors Sync (Business Emails Only; Platform Billing Locked)
        $email_studio_notice = '';
        $default_client_templates = [
            'customer_lead_confirmation' => [
                'templateId'      => 'customer_lead_confirmation',
                'label'           => 'Customer Lead & Form Confirmation',
                'category'        => 'customer',
                'enabled'         => true,
                'formatMode'      => 'branded_html_and_text',
                'toRecipients'    => '{{visitor_email}}',
                'ccRecipients'    => '',
                'bccRecipients'   => '',
                'replyToOverride' => '',
                'subjectTemplate' => 'We received your {{form_type}} request - {{company_name}}',
                'bodyTemplate'    => "Hi {{visitor_name}},\n\nThank you for reaching out to {{company_name}}! Our team has received your {{form_type}} request and will follow up shortly.\n\n- Inquiry: {{unit_title}}\n- Phone on File: {{visitor_phone}}\n- Notes: {{lead_notes}}",
            ],
            'customer_unit_details' => [
                'templateId'      => 'customer_unit_details',
                'label'           => 'Customer Unit / Spec Sheet Brochure',
                'category'        => 'customer',
                'enabled'         => true,
                'formatMode'      => 'branded_html_and_text',
                'toRecipients'    => '{{visitor_email}}',
                'ccRecipients'    => '',
                'bccRecipients'   => '',
                'replyToOverride' => '',
                'subjectTemplate' => 'Requested Specs & Pricing: {{unit_title}} - {{company_name}}',
                'bodyTemplate'    => "Hi {{visitor_name}},\n\nHere are the details you requested from {{company_name}}:\n\n- Item / Unit: {{unit_title}}\n- Stock / SKU: {{stock_number}}\n- Price: {{unit_price}}\n- Direct Link: {{unit_url}}",
            ],
            'customer_transcript_copy' => [
                'templateId'      => 'customer_transcript_copy',
                'label'           => 'Customer Chat Transcript Copy',
                'category'        => 'customer',
                'enabled'         => true,
                'formatMode'      => 'branded_html_and_text',
                'toRecipients'    => '{{visitor_email}}',
                'ccRecipients'    => '',
                'bccRecipients'   => '',
                'replyToOverride' => '',
                'subjectTemplate' => 'Your Chat Transcript with {{company_name}}',
                'bodyTemplate'    => "Hi {{visitor_name}},\n\nHere is a copy of your conversation with {{bot_name}} at {{company_name}}:\n\n{{transcript_excerpt}}",
            ],
            'staff_lead_notification' => [
                'templateId'      => 'staff_lead_notification',
                'label'           => 'Staff New Lead & CRM Notification',
                'category'        => 'staff',
                'enabled'         => true,
                'formatMode'      => 'branded_html_and_text',
                'toRecipients'    => sanitize_email(get_option('admin_email')),
                'ccRecipients'    => '',
                'bccRecipients'   => '',
                'replyToOverride' => '{{visitor_email}}',
                'subjectTemplate' => '[New Lead] {{form_type}} from {{visitor_name}} ({{company_name}})',
                'bodyTemplate'    => "New lead captured by {{bot_name}}:\n\n- Visitor: {{visitor_name}}\n- Email: {{visitor_email}}\n- Phone: {{visitor_phone}}\n- Form: {{form_type}}\n- Unit: {{unit_title}} ({{stock_number}})\n- Notes: {{lead_notes}}",
            ],
            'staff_live_takeover_alert' => [
                'templateId'      => 'staff_live_takeover_alert',
                'label'           => 'Staff Live Human Takeover Escalation',
                'category'        => 'staff',
                'enabled'         => true,
                'formatMode'      => 'branded_html_and_text',
                'toRecipients'    => sanitize_email(get_option('admin_email')),
                'ccRecipients'    => '',
                'bccRecipients'   => '',
                'replyToOverride' => '',
                'subjectTemplate' => '[URGENT LIVE CHAT] {{visitor_name}} requested a specialist ({{company_name}})',
                'bodyTemplate'    => "A live visitor requested a specialist on {{company_name}}.\n\n- Visitor: {{visitor_name}}\n- Join Live Chat: {{console_url}}",
            ],
            'staff_silent_watch_alert' => [
                'templateId'      => 'staff_silent_watch_alert',
                'label'           => 'Staff High-Engagement Silent Watch Alert',
                'category'        => 'staff',
                'enabled'         => false,
                'formatMode'      => 'branded_html_and_text',
                'toRecipients'    => sanitize_email(get_option('admin_email')),
                'ccRecipients'    => '',
                'bccRecipients'   => '',
                'replyToOverride' => '',
                'subjectTemplate' => '[High-Intent Visitor] Active multi-turn chat on {{company_name}}',
                'bodyTemplate'    => "A visitor reached the high-engagement turn threshold on {{company_name}}.\n\nMonitor Silently: {{console_url}}",
            ],
            'staff_survey_digest' => [
                'templateId'      => 'staff_survey_digest',
                'label'           => 'Staff End-of-Chat CSAT Survey Alert',
                'category'        => 'staff',
                'enabled'         => true,
                'formatMode'      => 'branded_html_and_text',
                'toRecipients'    => sanitize_email(get_option('admin_email')),
                'ccRecipients'    => '',
                'bccRecipients'   => '',
                'replyToOverride' => '',
                'subjectTemplate' => '[CSAT {{survey_rating}}/5] New Chat Feedback for {{company_name}}',
                'bodyTemplate'    => "New satisfaction survey for {{company_name}}:\n- Rating: {{survey_rating}}/5\n- Feedback: {{survey_comment}}",
            ],
            'admin_token_budget_alert' => [
                'templateId'      => 'admin_token_budget_alert',
                'label'           => 'Business Admin Monthly Conversation Credit Alert',
                'category'        => 'staff',
                'enabled'         => true,
                'formatMode'      => 'branded_html_and_text',
                'toRecipients'    => sanitize_email(get_option('admin_email')),
                'ccRecipients'    => '',
                'bccRecipients'   => '',
                'replyToOverride' => '',
                'subjectTemplate' => '[Usage Notice] {{company_name}} reached {{usage_percent}} of monthly AI Conversations',
                'bodyTemplate'    => "Your AI Chatbot has used {{usage_percent}} of its monthly conversation allowance ({{estimated_conversations_remaining}} estimated conversations / {{chat_credits_remaining}} Chat Credits remaining).",
            ],
        ];

        $cached_es = get_option(self::OPTION_EMAIL_STUDIO_CACHE, []);
        if (!is_array($cached_es)) {
            $cached_es = [];
        }
        $cached_theming = get_option(self::OPTION_BASIC_BRAND_THEMING, []);
        if (!is_array($cached_theming)) {
            $cached_theming = [];
        }
        $cached_regional = get_option(self::OPTION_REGIONAL_STANDARDS, []);
        if (!is_array($cached_regional)) {
            $cached_regional = [];
        }

        if (isset($_POST['ygm_client_pull_email_studio']) && check_admin_referer('ygm_client_email_studio_nonce')) {
            $pull_res = $this->send_signed_client_ingest_payload([
                'businessId' => get_option(self::OPTION_BUSINESS_ID, ''),
                'action'     => 'pull_email_studio',
            ], true);
            if (is_wp_error($pull_res)) {
                $email_studio_notice = '<div class="notice notice-error is-dismissible"><p><strong>Pull from Hub Failed:</strong> ' . esc_html($pull_res->get_error_message()) . '</p></div>';
            } else {
                if (!empty($pull_res['emailStudioConfig']) && is_array($pull_res['emailStudioConfig'])) {
                    $cached_es = $pull_res['emailStudioConfig'];
                    update_option(self::OPTION_EMAIL_STUDIO_CACHE, $cached_es);
                }
                if (!empty($pull_res['basicBrandTheming']) && is_array($pull_res['basicBrandTheming'])) {
                    $cached_theming = $pull_res['basicBrandTheming'];
                    update_option(self::OPTION_BASIC_BRAND_THEMING, $cached_theming);
                }
                if (!empty($pull_res['resolvedRegionalProfile']) && is_array($pull_res['resolvedRegionalProfile'])) {
                    $cached_regional = array_merge(
                        is_array($pull_res['regionalConfig'] ?? null) ? $pull_res['regionalConfig'] : [],
                        $pull_res['resolvedRegionalProfile']
                    );
                    update_option(self::OPTION_REGIONAL_STANDARDS, $cached_regional);
                } elseif (!empty($pull_res['regionalConfig']) && is_array($pull_res['regionalConfig'])) {
                    $cached_regional = $pull_res['regionalConfig'];
                    update_option(self::OPTION_REGIONAL_STANDARDS, $cached_regional);
                }
                $email_studio_notice = '<div class="notice notice-success is-dismissible"><p><strong>Pulled latest Email Studio templates, recipient routing, Regional Standards, and brand colors from your You Go Media Chatbot Hub!</strong></p></div>';
            }
        }

        if (isset($_POST['ygm_client_save_email_studio']) && check_admin_referer('ygm_client_email_studio_nonce')) {
            $brand_payload = [
                'senderName'           => sanitize_text_field(wp_unslash($_POST['es_brand_senderName'] ?? ('AIChat ' . get_bloginfo('name')))),
                'replyToEmail'         => sanitize_email(wp_unslash($_POST['es_brand_replyToEmail'] ?? get_option('admin_email'))),
                'logoUrl'              => esc_url_raw(wp_unslash($_POST['es_brand_logoUrl'] ?? '')),
                'headerBgColor'        => sanitize_hex_color(wp_unslash($_POST['es_brand_headerBgColor'] ?? '#1e293b')) ?: '#1e293b',
                'accentButtonColor'    => sanitize_hex_color(wp_unslash($_POST['es_brand_accentButtonColor'] ?? '#0284c7')) ?: '#0284c7',
                'layoutStyle'          => in_array(($_POST['es_brand_layoutStyle'] ?? ''), ['executive_card', 'minimal_letterhead', 'modern_banner'], true)
                    ? sanitize_key(wp_unslash($_POST['es_brand_layoutStyle']))
                    : 'executive_card',
                'headerSubtitle'       => sanitize_text_field(wp_unslash($_POST['es_brand_headerSubtitle'] ?? (get_bloginfo('name') . ' AI Concierge'))),
                'footerComplianceText' => sanitize_text_field(wp_unslash($_POST['es_brand_footerComplianceText'] ?? ('Sent on behalf of ' . get_bloginfo('name')))),
            ];
            $sync_tpls = [];
            foreach ($default_client_templates as $tid => $tdef) {
                $sync_tpls[$tid] = [
                    'templateId'      => $tid,
                    'label'           => $tdef['label'],
                    'category'        => $tdef['category'],
                    'enabled'         => !empty($_POST['es_tpl'][$tid]['enabled']),
                    'formatMode'      => isset($_POST['es_tpl'][$tid]['formatMode']) && sanitize_key(wp_unslash($_POST['es_tpl'][$tid]['formatMode'])) === 'plain_text_only' ? 'plain_text_only' : 'branded_html_and_text',
                    'toRecipients'    => isset($_POST['es_tpl'][$tid]['toRecipients']) ? sanitize_text_field(wp_unslash($_POST['es_tpl'][$tid]['toRecipients'])) : $tdef['toRecipients'],
                    'ccRecipients'    => isset($_POST['es_tpl'][$tid]['ccRecipients']) ? sanitize_text_field(wp_unslash($_POST['es_tpl'][$tid]['ccRecipients'])) : '',
                    'bccRecipients'   => isset($_POST['es_tpl'][$tid]['bccRecipients']) ? sanitize_text_field(wp_unslash($_POST['es_tpl'][$tid]['bccRecipients'])) : '',
                    'replyToOverride' => isset($_POST['es_tpl'][$tid]['replyToOverride']) ? sanitize_text_field(wp_unslash($_POST['es_tpl'][$tid]['replyToOverride'])) : '',
                    'subjectTemplate' => isset($_POST['es_tpl'][$tid]['subjectTemplate']) ? sanitize_text_field(wp_unslash($_POST['es_tpl'][$tid]['subjectTemplate'])) : $tdef['subjectTemplate'],
                    'bodyTemplate'    => isset($_POST['es_tpl'][$tid]['bodyTemplate']) ? sanitize_textarea_field(wp_unslash($_POST['es_tpl'][$tid]['bodyTemplate'])) : $tdef['bodyTemplate'],
                ];
            }
            $basic_theming_payload = [
                'primaryBrandColor' => sanitize_hex_color(wp_unslash($_POST['ygm_basic_primary_color'] ?? '#0099cc')) ?: '#0099cc',
                'accentColor'       => sanitize_hex_color(wp_unslash($_POST['ygm_basic_accent_color'] ?? '#0284c7')) ?: '#0284c7',
                'companyLogoUrl'    => esc_url_raw(wp_unslash($_POST['ygm_basic_company_logo'] ?? '')),
            ];
            $reg_mode_post = sanitize_key(wp_unslash($_POST['ygm_reg_mode'] ?? 'auto'));
            $reg_cnt_post  = strtoupper(sanitize_text_field(wp_unslash($_POST['ygm_reg_country'] ?? 'CA')));
            $reg_loc_post  = sanitize_text_field(wp_unslash($_POST['ygm_reg_locale'] ?? 'en-CA'));
            $reg_dt_post   = sanitize_text_field(wp_unslash($_POST['ygm_reg_date_format'] ?? 'YYYY-MM-DD'));
            $reg_clk_post  = sanitize_key(wp_unslash($_POST['ygm_reg_clock_format'] ?? '12h'));
            $reg_tz_post   = sanitize_text_field(wp_unslash($_POST['ygm_reg_timezone'] ?? (function_exists('wp_timezone_string') ? wp_timezone_string() : 'America/Winnipeg')));
            $reg_cur_post  = strtoupper(sanitize_text_field(wp_unslash($_POST['ygm_reg_catalog_currency'] ?? 'CAD')));
            $regional_payload = [
                'mode'              => ($reg_mode_post === 'manual') ? 'manual' : 'auto',
                'countryCode'       => in_array($reg_cnt_post, ['CA', 'US'], true) ? $reg_cnt_post : 'CA',
                'languageLocale'    => in_array($reg_loc_post, ['en-CA', 'en-US', 'fr-CA'], true) ? $reg_loc_post : 'en-CA',
                'numericDateFormat' => in_array($reg_dt_post, ['YYYY-MM-DD', 'DD/MM/YYYY', 'MM/DD/YYYY'], true) ? $reg_dt_post : 'YYYY-MM-DD',
                'clockFormat'       => in_array($reg_clk_post, ['12h', '24h'], true) ? $reg_clk_post : '12h',
                'timezone'          => $reg_tz_post ?: 'America/Winnipeg',
                'catalogCurrency'   => in_array($reg_cur_post, ['CAD', 'USD'], true) ? $reg_cur_post : 'CAD',
            ];
            $prev_es_cache = get_option(self::OPTION_EMAIL_STUDIO_CACHE, []);
            $cached_es = [
                'brand'     => $brand_payload,
                'templates' => $sync_tpls,
                'updatedAt' => gmdate('c'),
            ];
            if (is_array($prev_es_cache) && !empty($prev_es_cache['deliveryProvider']) && is_array($prev_es_cache['deliveryProvider'])) {
                $dp_copy = $prev_es_cache['deliveryProvider'];
                if (!empty($dp_copy['providerMode']) && empty($dp_copy['mode'])) {
                    $dp_copy['mode'] = $dp_copy['providerMode'];
                }
                $cached_es['deliveryProvider'] = $dp_copy;
            }
            $cached_theming  = $basic_theming_payload;
            $cached_regional = $regional_payload;
            update_option(self::OPTION_EMAIL_STUDIO_CACHE, $cached_es);
            update_option(self::OPTION_BASIC_BRAND_THEMING, $cached_theming);
            update_option(self::OPTION_REGIONAL_STANDARDS, $cached_regional);

            $sync_res = $this->send_signed_client_ingest_payload([
                'businessId'        => get_option(self::OPTION_BUSINESS_ID, ''),
                'action'            => 'sync_email_studio',
                'emailStudioConfig' => $cached_es,
                'basicBrandTheming' => $basic_theming_payload,
                'regionalConfig'    => $regional_payload,
            ], true);
            if (is_wp_error($sync_res)) {
                $email_studio_notice = '<div class="notice notice-warning is-dismissible"><p><strong>Saved Locally (Remote Sync Note):</strong> ' . esc_html($sync_res->get_error_message()) . '</p></div>';
            } else {
                $email_studio_notice = '<div class="notice notice-success is-dismissible"><p><strong>Email Studio templates, recipient routing, Regional Standards, and free basic brand colors synced two-way with your AI Chatbot Hub!</strong></p></div>';
            }
        }

        echo wp_kses_post($wizard_notice_html);
        echo wp_kses_post($email_studio_notice);

        $business_id          = get_option(self::OPTION_BUSINESS_ID, '');
        $bot_name             = get_option(self::OPTION_BOT_NAME, 'YouGo AI');
        $invitation_text      = get_option(self::OPTION_INVITATION_TEXT, '');
        $bubble_bg            = get_option(self::OPTION_BUBBLE_BG, '#0099cc');
        $default_theme        = get_option(self::OPTION_DEFAULT_THEME, 'classic');
        $window_template      = get_option(self::OPTION_WINDOW_TEMPLATE, 'default_rounded');
        $design               = get_option(self::OPTION_DESIGN, 'circular_bubble');
        $desktop_width        = intval(get_option(self::OPTION_DESKTOP_WIDTH, 400));
        $desktop_height       = intval(get_option(self::OPTION_DESKTOP_HEIGHT, 740));
        $allow_desktop_resize = get_option(self::OPTION_ALLOW_DESKTOP_RESIZE, '1') === '1';
        $auto_footer               = get_option(self::OPTION_AUTO_FOOTER, '1') === '1';
        $auto_sync_on_save         = get_option(self::OPTION_AUTO_SYNC_ON_SAVE, '0') === '1';
        $auto_sync_pages           = get_option(self::OPTION_AUTO_SYNC_PAGES, '0') === '1';
        $auto_sync_posts           = get_option(self::OPTION_AUTO_SYNC_POSTS, '0') === '1';
        $auto_sync_pdfs            = get_option(self::OPTION_AUTO_SYNC_PDFS, '0') === '1';
        $auto_sync_products        = get_option(self::OPTION_AUTO_SYNC_PRODUCTS, '0') === '1';
        $enable_hub_mirror         = get_option(self::OPTION_ENABLE_HUB_MIRROR, '0') === '1';
        $enable_page_context       = get_option(self::OPTION_ENABLE_PAGE_CONTEXT, '0') === '1';
        $enable_frontend_analytics = get_option(self::OPTION_ENABLE_FRONTEND_ANALYTICS, '0') === '1';
        $exclude_paths             = get_option(self::OPTION_EXCLUDE_PATHS, '');
        $host_url                  = get_option(self::OPTION_HOST_URL, 'https://chat.yougomedia.com');
        $hub_url                   = get_option(self::OPTION_HUB_URL, '');
        $feed_api_key              = get_option(self::OPTION_FEED_API_KEY, '');
        $sync_post_type            = get_option(self::OPTION_SYNC_POST_TYPE, '');
        $remote_feed_url           = get_option(self::OPTION_REMOTE_FEED_URL, '');
        $last_receipt         = get_option(self::OPTION_LAST_SYNC_RECEIPT, []);
        $active_client_tab    = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'onboarding'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        $snapshot = $this->gather_site_onboarding_snapshot();
        $export_json_url = wp_nonce_url(add_query_arg(['ygm_client_export_format' => 'json']), 'ygm_client_export_nonce');
        $export_wxr_url  = wp_nonce_url(add_query_arg(['ygm_client_export_format' => 'wxr_xml']), 'ygm_client_export_nonce');

        $manual_script = $this->get_manual_embed_snippet_text([
            'business_id'          => $business_id ?: 'you-go-media',
            'bot_name'             => $bot_name,
            'invitation_text'      => $invitation_text,
            'bubble_bg'            => $bubble_bg,
            'theme'                => $default_theme,
            'window_template'      => $window_template,
            'design'               => $design,
            'desktop_width'        => $desktop_width,
            'desktop_height'       => $desktop_height,
            'allow_desktop_resize' => $allow_desktop_resize ? '1' : '0',
            'host_url'             => $host_url,
        ]);

        $vault_used_files = isset($last_receipt['vaultDocumentCount']) ? intval($last_receipt['vaultDocumentCount']) : 0;
        $vault_max_files  = isset($last_receipt['maxAllowedVaultFiles']) ? intval($last_receipt['maxAllowedVaultFiles']) : 10;
        $is_trial_capped  = isset($last_receipt['isTrialCapped']) ? (bool) $last_receipt['isTrialCapped'] : true;
        $conv_metrics     = isset($last_receipt['conversationMetrics']) && is_array($last_receipt['conversationMetrics'])
            ? $last_receipt['conversationMetrics']
            : ['estimatedConversationsRemaining' => 600, 'chatCreditsRemaining' => 1500];

        $client_brand = array_merge([
            'senderName'           => 'AIChat ' . ($snapshot['identity']['companyName'] ?: get_bloginfo('name')),
            'replyToEmail'         => $snapshot['identity']['contactEmail'] ?: get_option('admin_email'),
            'logoUrl'              => $snapshot['identity']['logoUrl'] ?? '',
            'headerBgColor'        => '#1e293b',
            'accentButtonColor'    => '#0284c7',
            'layoutStyle'          => 'executive_card',
            'headerSubtitle'       => ($snapshot['identity']['companyName'] ?: get_bloginfo('name')) . ' AI Concierge',
            'footerComplianceText' => 'Sent on behalf of ' . ($snapshot['identity']['companyName'] ?: get_bloginfo('name')),
        ], is_array($cached_es['brand'] ?? null) ? $cached_es['brand'] : []);

        $client_tpls = [];
        foreach ($default_client_templates as $tid => $tdef) {
            $client_tpls[$tid] = isset($cached_es['templates'][$tid]) && is_array($cached_es['templates'][$tid])
                ? array_merge($tdef, $cached_es['templates'][$tid])
                : $tdef;
        }
        $basic_primary_hex = $cached_theming['primaryBrandColor'] ?? $bubble_bg;
        $basic_accent_hex  = $cached_theming['accentColor'] ?? '#0284c7';
        $basic_logo_url    = $cached_theming['companyLogoUrl'] ?? ($snapshot['identity']['logoUrl'] ?? '');
        ?>
        <div class="wrap">
            <h1>You Go Media AI Chatbot - Client Connector, Email Studio &amp; WordPress Onboarding (v<?php echo esc_html(self::VERSION); ?>)</h1>
            <p>Connect your WordPress website to your custom AI Chatbot hosted by <a href="https://yougomedia.com" target="_blank" rel="noopener">You Go Media</a>. Customize customer &amp; staff emails, sync free brand colors &amp; logos, and push your pages, PDFs, and products straight to your chatbot.</p>

            <!-- Prominent Client Documentation & Full-Screen Command Console Bar -->
            <div style="background:linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);color:#fff;padding:22px 26px;border-radius:12px;margin:20px 0 18px 0;border:1px solid #334155;box-shadow:0 8px 24px rgba(0,0,0,0.12);">
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:18px;">
                    <div>
                        <span style="display:inline-block;padding:3px 9px;background:rgba(2,132,199,0.25);color:#38bdf8;border:1px solid rgba(56,189,248,0.4);border-radius:9999px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:6px;">
                            WordPress Onboarding Excellence &bull; ~<?php echo intval($conv_metrics['estimatedConversationsRemaining'] ?? 600); ?> Est. Conversations (<?php echo esc_html(number_format_i18n(intval($conv_metrics['chatCreditsRemaining'] ?? 1500))); ?> Chat Credits)
                        </span>
                        <h2 style="color:#fff;margin:0 0 4px 0;font-size:19px;font-weight:700;">
                            1-Click WordPress Context Sync, Two-Way Email Studio &amp; Free Brand Colors
                        </h2>
                        <p style="color:#cbd5e1;margin:0;font-size:13px;max-width:720px;line-height:1.5;">
                            Backed by <strong>The Honest Pay-Per-Lead Guarantee</strong>: no double charges for the same visitor, no charges for staff testing, and clicks never cost more than a flat lead fee.
                        </p>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
                        <a href="<?php echo esc_url('https://chat.yougomedia.com/?businessId=' . rawurlencode($business_id ?: 'you-go-media') . '&console=1&fullscreen=1'); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary button-hero" style="background:#0284c7;border-color:#0369a1;color:#fff;font-weight:700;text-shadow:none;box-shadow:0 4px 12px rgba(2,132,199,0.4);display:inline-flex;align-items:center;gap:6px;">
                            <span>Launch Command Console &#8599;</span>
                        </a>
                        <a href="<?php echo esc_url($export_json_url); ?>" class="button button-secondary button-hero" style="background:#1e293b;border-color:#475569;color:#f1f5f9;font-weight:700;display:inline-flex;align-items:center;gap:6px;">
                            <span>Download WP Context Bundle (.json) &#11015;</span>
                        </a>
                        <a href="<?php echo esc_url($export_wxr_url); ?>" class="button button-secondary button-hero" style="background:#1e293b;border-color:#475569;color:#cbd5e1;font-weight:600;display:inline-flex;align-items:center;gap:6px;">
                            <span>Download WP WXR (.xml) &#128196;</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Top-Level Client Plugin Navigation Tabs -->
            <h2 class="nav-tab-wrapper" style="margin-bottom:20px;">
                <a href="<?php echo esc_url(admin_url('options-general.php?page=ygm-chatbot-client&tab=onboarding')); ?>" class="nav-tab <?php echo $active_client_tab !== 'email_studio' ? 'nav-tab-active' : ''; ?>">
                    1. Onboarding Wizard &amp; Widget Placement
                </a>
                <a href="<?php echo esc_url(admin_url('options-general.php?page=ygm-chatbot-client&tab=email_studio')); ?>" class="nav-tab <?php echo $active_client_tab === 'email_studio' ? 'nav-tab-active' : ''; ?>">
                    &#9993; 2. Email Studio, Routing &amp; Free Brand Colors
                </a>
            </h2>

            <?php if ($active_client_tab === 'email_studio') : ?>
            <!-- Top-Level Tab 2: Two-Way Client Email Studio & Free Basic Brand Colors -->
            <form method="post" style="background:#fff;padding:24px;border:1px solid #cbd5e1;border-radius:10px;margin-bottom:28px;box-shadow:0 2px 10px rgba(0,0,0,0.04);">
                <?php wp_nonce_field('ygm_client_email_studio_nonce'); ?>
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;border-bottom:1px solid #e2e8f0;padding-bottom:16px;margin-bottom:18px;">
                    <div>
                        <h2 style="margin:0 0 4px 0;font-size:18px;color:#0f172a;">
                            Two-Way Email Studio, Recipient Routing &amp; Free Brand Colors
                        </h2>
                        <p style="margin:0;color:#475569;font-size:13px;">
                            Control who receives every customer confirmation, unit spec sheet, transcript copy, and staff lead/takeover alert, and customize what your emails look like. Syncs two-way with your Command Console using your Client Sync Key.
                        </p>
                    </div>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;">
                        <button type="submit" name="ygm_client_pull_email_studio" value="1" class="button button-secondary">
                            &#8635; Pull Latest from Hub
                        </button>
                        <button type="submit" name="ygm_client_save_email_studio" value="1" class="button button-primary" style="background:#0284c7;border-color:#0369a1;font-weight:700;">
                            Save &amp; Sync Email Studio to Hub
                        </button>
                    </div>
                </div>

                <!-- Free Basic Brand Colors & Logo ($0/mo on all plans) -->
                <div style="background:#eff6ff;border:1px solid #93c5fd;border-radius:8px;padding:14px;margin-bottom:16px;">
                    <div style="font-size:12px;font-weight:800;color:#1e3a8a;margin-bottom:6px;">
                        Free Basic Chatbot Brand Colors &amp; Logo (Included at $0/mo on $29.95 Basic, $99 Growth &amp; All Plans)
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:10px;">
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;color:#1e293b;">Chatbot Primary Brand Hex</label>
                            <input type="text" name="ygm_basic_primary_color" value="<?php echo esc_attr($basic_primary_hex); ?>" style="width:100%;font-family:monospace;" />
                        </div>
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;color:#1e293b;">Chatbot Accent / CTA Hex</label>
                            <input type="text" name="ygm_basic_accent_color" value="<?php echo esc_attr($basic_accent_hex); ?>" style="width:100%;font-family:monospace;" />
                        </div>
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;color:#1e293b;">Company Logo URL</label>
                            <input type="url" name="ygm_basic_company_logo" value="<?php echo esc_attr($basic_logo_url); ?>" placeholder="https://..." style="width:100%;" />
                        </div>
                    </div>
                </div>

                <!-- Email Brand Identity Bar -->
                <div style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;padding:14px;margin-bottom:16px;">
                    <strong style="display:block;font-size:13px;color:#0f172a;margin-bottom:8px;">Outbound Email Brand Theme, Logo &amp; Sender Identity</strong>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(195px,1fr));gap:10px;">
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;">Sender Name</label>
                            <input type="text" id="ygm-cl-es-sender" name="es_brand_senderName" value="<?php echo esc_attr($client_brand['senderName']); ?>" style="width:100%;" oninput="window.ygmRefreshClientEsPreview();" />
                        </div>
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;">Default Reply-To Email</label>
                            <input type="email" name="es_brand_replyToEmail" value="<?php echo esc_attr($client_brand['replyToEmail']); ?>" style="width:100%;" />
                        </div>
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;">Email Header Logo URL</label>
                            <input type="url" id="ygm-cl-es-logo" name="es_brand_logoUrl" value="<?php echo esc_attr($client_brand['logoUrl']); ?>" style="width:100%;" oninput="window.ygmRefreshClientEsPreview();" />
                        </div>
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;">Email Header Hex Color</label>
                            <input type="text" id="ygm-cl-es-hdr" name="es_brand_headerBgColor" value="<?php echo esc_attr($client_brand['headerBgColor']); ?>" style="width:100%;font-family:monospace;" oninput="window.ygmRefreshClientEsPreview();" />
                        </div>
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;">Button Accent Hex Color</label>
                            <input type="text" id="ygm-cl-es-acc" name="es_brand_accentButtonColor" value="<?php echo esc_attr($client_brand['accentButtonColor']); ?>" style="width:100%;font-family:monospace;" oninput="window.ygmRefreshClientEsPreview();" />
                        </div>
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;">Layout Style</label>
                            <select name="es_brand_layoutStyle" style="width:100%;">
                                <option value="executive_card" <?php selected($client_brand['layoutStyle'], 'executive_card'); ?>>Executive Card</option>
                                <option value="modern_banner" <?php selected($client_brand['layoutStyle'], 'modern_banner'); ?>>Modern Banner</option>
                                <option value="minimal_letterhead" <?php selected($client_brand['layoutStyle'], 'minimal_letterhead'); ?>>Minimal Letterhead</option>
                            </select>
                        </div>
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;">Header Subtitle</label>
                            <input type="text" id="ygm-cl-es-sub" name="es_brand_headerSubtitle" value="<?php echo esc_attr($client_brand['headerSubtitle']); ?>" style="width:100%;" oninput="window.ygmRefreshClientEsPreview();" />
                        </div>
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;">Footer Compliance Line</label>
                            <input type="text" id="ygm-cl-es-ftr" name="es_brand_footerComplianceText" value="<?php echo esc_attr($client_brand['footerComplianceText']); ?>" style="width:100%;" oninput="window.ygmRefreshClientEsPreview();" />
                        </div>
                    </div>
                </div>

                <!-- Location-Aware Regional Standards (Canada vs United States Spelling, Date Picker & Catalog Currency) -->
                <?php
                $wp_site_host = strtolower((string)(wp_parse_url(home_url('/'), PHP_URL_HOST) ?: ''));
                $wp_state_raw = strtoupper(trim((string)($snapshot['identity']['stateProvince'] ?? '')));
                $wp_auto_us   = (!preg_match('/\.ca$/i', $wp_site_host)) && in_array($wp_state_raw, ['AL','AK','AZ','AR','CA','CO','CT','DE','DC','FL','GA','HI','ID','IL','IN','IA','KS','KY','LA','ME','MD','MA','MI','MN','MS','MO','MT','NE','NV','NH','NJ','NM','NY','NC','ND','OH','OK','OR','PA','RI','SC','SD','TN','TX','UT','VT','VA','WA','WV','WI','WY'], true);
                $reg_ui_mode  = ($cached_regional['mode'] ?? 'auto') === 'manual' ? 'manual' : 'auto';
                $reg_ui_cnt   = $cached_regional['countryCode'] ?? ($wp_auto_us ? 'US' : 'CA');
                $reg_ui_loc   = $cached_regional['languageLocale'] ?? ($reg_ui_cnt === 'US' ? 'en-US' : 'en-CA');
                $reg_ui_dt    = $cached_regional['numericDateFormat'] ?? ($reg_ui_cnt === 'US' ? 'MM/DD/YYYY' : 'YYYY-MM-DD');
                $reg_ui_clk   = $cached_regional['clockFormat'] ?? '12h';
                $reg_ui_tz    = $cached_regional['timezone'] ?? ($snapshot['identity']['timezone'] ?: ($reg_ui_cnt === 'US' ? 'America/Chicago' : 'America/Winnipeg'));
                $reg_ui_cur   = $cached_regional['catalogCurrency'] ?? ($reg_ui_cnt === 'US' ? 'USD' : 'CAD');
                ?>
                <div style="background:#f0fdf4;border:1px solid #86efac;border-radius:8px;padding:14px;margin-bottom:16px;">
                    <div style="font-size:12px;font-weight:800;color:#14532d;margin-bottom:4px;">
                        Regional Standards (Location, Spelling, Date Format &amp; Catalog Currency)
                    </div>
                    <div style="font-size:11.5px;color:#166534;margin-bottom:10px;">
                        Your business location sets brand defaults across AI replies, intake forms (Province/Postal Code vs. State/ZIP Code), UI spelling (colour/centre/catalogue vs. color/center/catalog), and Email Studio merge tags. Platform SaaS billing remains in USD while RV length and weight stay in ft and lbs.
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(165px,1fr));gap:10px;">
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;color:#1e293b;">Detection Mode</label>
                            <select name="ygm_reg_mode" style="width:100%;">
                                <option value="auto" <?php selected($reg_ui_mode, 'auto'); ?>>Auto-Detect from Location</option>
                                <option value="manual" <?php selected($reg_ui_mode, 'manual'); ?>>Manual Override</option>
                            </select>
                        </div>
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;color:#1e293b;">Country Standard</label>
                            <select name="ygm_reg_country" style="width:100%;">
                                <option value="CA" <?php selected($reg_ui_cnt, 'CA'); ?>>Canada (CA)</option>
                                <option value="US" <?php selected($reg_ui_cnt, 'US'); ?>>United States (US)</option>
                            </select>
                        </div>
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;color:#1e293b;">Spelling Standard</label>
                            <select name="ygm_reg_locale" style="width:100%;">
                                <option value="en-CA" <?php selected($reg_ui_loc, 'en-CA'); ?>>Canadian English (en-CA)</option>
                                <option value="en-US" <?php selected($reg_ui_loc, 'en-US'); ?>>American English (en-US)</option>
                                <option value="fr-CA" <?php selected($reg_ui_loc, 'fr-CA'); ?>>Canadian French (fr-CA)</option>
                            </select>
                        </div>
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;color:#1e293b;">Numeric Date Format</label>
                            <select name="ygm_reg_date_format" style="width:100%;">
                                <option value="YYYY-MM-DD" <?php selected($reg_ui_dt, 'YYYY-MM-DD'); ?>>YYYY-MM-DD (ISO / Canada)</option>
                                <option value="DD/MM/YYYY" <?php selected($reg_ui_dt, 'DD/MM/YYYY'); ?>>DD/MM/YYYY (Day/Month/Year)</option>
                                <option value="MM/DD/YYYY" <?php selected($reg_ui_dt, 'MM/DD/YYYY'); ?>>MM/DD/YYYY (US Standard)</option>
                            </select>
                        </div>
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;color:#1e293b;">Clock Format</label>
                            <select name="ygm_reg_clock_format" style="width:100%;">
                                <option value="12h" <?php selected($reg_ui_clk, '12h'); ?>>12-Hour (9:30 AM)</option>
                                <option value="24h" <?php selected($reg_ui_clk, '24h'); ?>>24-Hour (09:30)</option>
                            </select>
                        </div>
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;color:#1e293b;">Business Timezone</label>
                            <input type="text" name="ygm_reg_timezone" value="<?php echo esc_attr($reg_ui_tz); ?>" style="width:100%;font-family:monospace;" />
                        </div>
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;color:#1e293b;">Catalog Currency</label>
                            <select name="ygm_reg_catalog_currency" style="width:100%;">
                                <option value="CAD" <?php selected($reg_ui_cur, 'CAD'); ?>>CAD ($ CAD)</option>
                                <option value="USD" <?php selected($reg_ui_cur, 'USD'); ?>>USD ($ USD)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Merge Tags Helper Bar -->
                <div style="background:#f1f5f9;border:1px solid #cbd5e1;border-radius:8px;padding:10px 12px;margin-bottom:16px;">
                    <div style="font-size:11px;font-weight:700;color:#334155;margin-bottom:6px;">Click a Merge Tag to insert into the active Subject or Body field:</div>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                        <?php foreach (['{{company_name}}','{{bot_name}}','{{company_phone}}','{{visitor_name}}','{{visitor_email}}','{{visitor_phone}}','{{form_type}}','{{lead_notes}}','{{unit_title}}','{{stock_number}}','{{unit_price}}','{{catalog_currency}}','{{current_date}}','{{current_written_date}}','{{submitted_date}}','{{unit_url}}','{{transcript_excerpt}}','{{console_url}}'] as $ctag) : ?>
                            <button type="button" class="button button-small" style="font-family:monospace;font-size:11px;" onclick="window.ygmInsertClientMergeTag('<?php echo esc_js($ctag); ?>');"><?php echo esc_html($ctag); ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:minmax(420px, 1.15fr) minmax(340px, 0.85fr);gap:18px;align-items:start;">
                    <div>
                        <?php foreach ($client_tpls as $tid => $tcfg) : ?>
                            <details <?php echo $tid === 'staff_lead_notification' ? 'open' : ''; ?> style="background:#fff;border:1px solid #cbd5e1;border-radius:8px;padding:10px 12px;margin-bottom:10px;" ontoggle="if(this.open){ window.ygmSelectClientEsTpl('<?php echo esc_js($tid); ?>'); }">
                                <summary style="cursor:pointer;font-weight:700;font-size:13px;color:#0f172a;display:flex;justify-content:space-between;align-items:center;">
                                    <span>
                                        <span style="display:inline-block;padding:1px 6px;border-radius:4px;font-size:10px;text-transform:uppercase;background:<?php echo $tcfg['category'] === 'customer' ? '#dcfce7' : '#e0f2fe'; ?>;color:<?php echo $tcfg['category'] === 'customer' ? '#166534' : '#075985'; ?>;margin-right:6px;"><?php echo esc_html($tcfg['category']); ?></span>
                                        <?php echo esc_html($tcfg['label']); ?>
                                    </span>
                                    <span style="font-size:11px;font-family:monospace;color:<?php echo !empty($tcfg['enabled']) ? '#047857' : '#64748b'; ?>;"><?php echo !empty($tcfg['enabled']) ? 'ON' : 'OFF'; ?></span>
                                </summary>
                                <div style="margin-top:10px;padding-top:10px;border-top:1px solid #e2e8f0;">
                                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;flex-wrap:wrap;gap:8px;">
                                        <label style="font-weight:600;font-size:12px;">
                                            <input type="checkbox" name="es_tpl[<?php echo esc_attr($tid); ?>][enabled]" value="1" <?php checked(!empty($tcfg['enabled'])); ?> />
                                            Enable this outbound email
                                        </label>
                                        <select name="es_tpl[<?php echo esc_attr($tid); ?>][formatMode]" style="font-size:12px;">
                                            <option value="branded_html_and_text" <?php selected($tcfg['formatMode'] ?? 'branded_html_and_text', 'branded_html_and_text'); ?>>Branded HTML + Plain-Text</option>
                                            <option value="plain_text_only" <?php selected($tcfg['formatMode'] ?? '', 'plain_text_only'); ?>>Plain-Text Only</option>
                                        </select>
                                    </div>
                                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                                        <div>
                                            <label style="display:block;font-size:11px;font-weight:700;">To Recipients</label>
                                            <input type="text" name="es_tpl[<?php echo esc_attr($tid); ?>][toRecipients]" value="<?php echo esc_attr($tcfg['toRecipients']); ?>" style="width:100%;font-family:monospace;font-size:12px;" />
                                        </div>
                                        <div>
                                            <label style="display:block;font-size:11px;font-weight:700;">Reply-To Override</label>
                                            <input type="text" name="es_tpl[<?php echo esc_attr($tid); ?>][replyToOverride]" value="<?php echo esc_attr($tcfg['replyToOverride'] ?? ''); ?>" style="width:100%;font-family:monospace;font-size:12px;" />
                                        </div>
                                        <div>
                                            <label style="display:block;font-size:11px;font-weight:700;">CC Recipients</label>
                                            <input type="text" name="es_tpl[<?php echo esc_attr($tid); ?>][ccRecipients]" value="<?php echo esc_attr($tcfg['ccRecipients'] ?? ''); ?>" style="width:100%;font-family:monospace;font-size:12px;" />
                                        </div>
                                        <div>
                                            <label style="display:block;font-size:11px;font-weight:700;">BCC Recipients</label>
                                            <input type="text" name="es_tpl[<?php echo esc_attr($tid); ?>][bccRecipients]" value="<?php echo esc_attr($tcfg['bccRecipients'] ?? ''); ?>" style="width:100%;font-family:monospace;font-size:12px;" />
                                        </div>
                                    </div>
                                    <div style="margin-bottom:8px;">
                                        <label style="display:block;font-size:11px;font-weight:700;">Subject Line</label>
                                        <input type="text" class="ygm-cl-es-subj" data-tpl="<?php echo esc_attr($tid); ?>" name="es_tpl[<?php echo esc_attr($tid); ?>][subjectTemplate]" value="<?php echo esc_attr($tcfg['subjectTemplate']); ?>" style="width:100%;" onfocus="window.__ygmClEsField=this;window.ygmSelectClientEsTpl('<?php echo esc_js($tid); ?>');" oninput="window.ygmRefreshClientEsPreview();" />
                                    </div>
                                    <div>
                                        <label style="display:block;font-size:11px;font-weight:700;">Message Body</label>
                                        <textarea rows="5" class="ygm-cl-es-body" data-tpl="<?php echo esc_attr($tid); ?>" name="es_tpl[<?php echo esc_attr($tid); ?>][bodyTemplate]" style="width:100%;font-family:monospace;font-size:12px;" onfocus="window.__ygmClEsField=this;window.ygmSelectClientEsTpl('<?php echo esc_js($tid); ?>');" oninput="window.ygmRefreshClientEsPreview();"><?php echo esc_textarea($tcfg['bodyTemplate']); ?></textarea>
                                    </div>
                                </div>
                            </details>
                        <?php endforeach; ?>

                        <!-- Read-Only Locked Platform Billing Notice -->
                        <div style="background:#fef3c7;border:1px solid #fcd34d;border-radius:8px;padding:10px 12px;font-size:12px;color:#92400e;">
                            <strong>Locked Platform Governance Emails (Managed by You Go Media Billing):</strong>
                            <code>Subscription Invoice &amp; Remittance</code> and <code>24-Hour Domain Security &amp; Owner Verification</code> are managed centrally by You Go Media billing administrators and cannot be modified from client WordPress installations.
                        </div>
                    </div>

                    <!-- Live Branded HTML Preview -->
                    <div style="position:sticky;top:42px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:10px;padding:14px;">
                        <div style="font-size:12px;font-weight:700;color:#0f172a;margin-bottom:8px;">
                            Live Email Preview (<code id="ygm-cl-es-name">staff_lead_notification</code>)
                        </div>
                        <div style="background:#fff;border:1px solid #e2e8f0;border-radius:6px;padding:8px 10px;margin-bottom:10px;font-size:11px;">
                            <div><strong>From:</strong> <span id="ygm-cl-prev-from"><?php echo esc_html($client_brand['senderName']); ?></span> &lt;no-reply@yougomedia.com&gt;</div>
                            <div><strong>Subject:</strong> <span id="ygm-cl-prev-subj"></span></div>
                        </div>
                        <div style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;overflow:hidden;">
                            <div id="ygm-cl-prev-hdr" style="background:<?php echo esc_attr($client_brand['headerBgColor']); ?>;color:#fff;padding:16px 18px;">
                                <img id="ygm-cl-prev-logo" src="<?php echo esc_url($client_brand['logoUrl']); ?>" alt="" style="<?php echo empty($client_brand['logoUrl']) ? 'display:none;' : 'display:block;'; ?>max-height:36px;max-width:150px;margin-bottom:6px;" />
                                <div style="font-size:15px;font-weight:700;"><?php echo esc_html($snapshot['identity']['companyName'] ?: get_bloginfo('name')); ?></div>
                                <div id="ygm-cl-prev-sub" style="font-size:11px;opacity:0.85;"><?php echo esc_html($client_brand['headerSubtitle']); ?></div>
                            </div>
                            <div style="padding:16px 18px;font-size:13px;line-height:1.6;color:#1e293b;">
                                <div id="ygm-cl-prev-body" style="white-space:pre-wrap;"></div>
                                <div style="margin-top:14px;">
                                    <span id="ygm-cl-prev-btn" style="display:inline-block;background:<?php echo esc_attr($client_brand['accentButtonColor']); ?>;color:#fff;padding:8px 14px;border-radius:6px;font-size:12px;font-weight:700;">Open Command Console</span>
                                </div>
                            </div>
                            <div id="ygm-cl-prev-ftr" style="padding:10px 18px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:11px;color:#64748b;">
                                <?php echo esc_html($client_brand['footerComplianceText']); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
            <?php
            $ygm_admin_js_cfg = [
                'emailStudioSample' => [
                    'company_name'                      => (string) ($snapshot['identity']['companyName'] ?: get_bloginfo('name')),
                    'bot_name'                          => (string) $bot_name,
                    'company_phone'                     => (string) ($snapshot['identity']['contactPhone'] ?: '204-555-0199'),
                    'visitor_name'                      => 'Alex Morgan',
                    'visitor_email'                     => 'alex.morgan@example.com',
                    'visitor_phone'                     => '204-555-0188',
                    'form_type'                         => 'Availability & Quote Request',
                    'lead_notes'                        => 'Interested in booking an appointment this week.',
                    'unit_title'                        => 'Featured Showcase Item',
                    'stock_number'                      => 'SKU-1042',
                    'unit_price'                        => '$24,900',
                    'unit_url'                          => home_url('/'),
                    'transcript_excerpt'                => "Visitor: Can you email me the full specs?\nBot: Absolutely! Sending them right over.",
                    'console_url'                       => 'https://chat.yougomedia.com/?businessId=' . rawurlencode($business_id ?: 'you-go-media') . '&console=1',
                    'survey_rating'                     => '5',
                    'survey_comment'                    => 'Helpful and accurate!',
                    'usage_percent'                     => '75%',
                    'estimated_conversations_remaining' => '300',
                    'chat_credits_remaining'            => '750',
                ],
            ];
            wp_enqueue_script('ygm-client-admin');
            wp_add_inline_script(
                'ygm-client-admin',
                'window.YGM_CLIENT_ADMIN_CFG = Object.assign(window.YGM_CLIENT_ADMIN_CFG || {}, ' . wp_json_encode($ygm_admin_js_cfg) . ');',
                'before'
            );
            ?>
            <?php else : ?>
            <!-- Interactive 5-Step WordPress Onboarding Wizard & Selective Context Previewer -->
            <form method="post" style="background:#fff;padding:24px;border:1px solid #cbd5e1;border-radius:10px;margin-bottom:28px;box-shadow:0 2px 10px rgba(0,0,0,0.04);">
                <?php wp_nonce_field('ygm_client_wizard_nonce'); ?>
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;border-bottom:1px solid #e2e8f0;padding-bottom:16px;margin-bottom:20px;">
                    <div>
                        <h2 style="margin:0 0 4px 0;font-size:18px;color:#0f172a;">
                            Interactive WordPress Site Onboarding Wizard &amp; Selective Context Preview
                        </h2>
                        <p style="margin:0;color:#475569;font-size:13px;">
                            Review the information automatically discovered from your WordPress installation below. Check the items you want your AI Chatbot to know, then click <strong>Push Selected Site Data to Chatbot</strong>.
                        </p>
                    </div>
                    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                        <div style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;padding:8px 12px;font-size:12px;color:#334155;">
                            <strong>Files Vault Quota:</strong>
                            <span style="color:#0284c7;font-weight:700;"><?php echo intval($vault_used_files); ?> / <?php echo intval($vault_max_files); ?> files</span>
                            <?php if ($is_trial_capped) : ?>
                                <span style="background:#fef3c7;color:#92400e;padding:2px 6px;border-radius:4px;font-size:11px;margin-left:4px;">3-Day Trial (10-File Cap)</span>
                            <?php endif; ?>
                        </div>
                        <button type="submit" name="ygm_client_wizard_push" class="button button-primary button-large" style="background:#0284c7;border-color:#0369a1;font-weight:700;">
                            Push Selected Site Data to Chatbot
                        </button>
                    </div>
                </div>

                <!-- Step 1: Company Identity, Brand Logos & Local SEO -->
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;margin-bottom:18px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                        <label style="font-weight:700;font-size:14px;color:#0f172a;display:flex;align-items:center;gap:8px;">
                            <input type="checkbox" name="ygm_wiz_include_identity" value="1" checked="checked" />
                            Step 1: Company Identity, Brand Logos &amp; Contact Profile
                        </label>
                        <span style="font-size:12px;color:#64748b;">Auto-detected from WordPress Settings, Customizer &amp; Local SEO</span>
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;font-size:12px;color:#334155;">
                        <div><strong>Company Name:</strong> <?php echo esc_html($snapshot['identity']['companyName']); ?></div>
                        <div><strong>Tagline:</strong> <?php echo esc_html($snapshot['identity']['tagline'] ?: 'Not set'); ?></div>
                        <div><strong>Website URL:</strong> <code><?php echo esc_html($snapshot['identity']['websiteUrl']); ?></code></div>
                        <div><strong>Admin Email:</strong> <?php echo esc_html($snapshot['identity']['contactEmail']); ?></div>
                        <div><strong>Phone:</strong> <?php echo esc_html($snapshot['identity']['contactPhone'] ?: 'Auto-detected from pages'); ?></div>
                        <div><strong>Location:</strong> <?php echo esc_html(trim($snapshot['identity']['streetAddress'] . ' ' . $snapshot['identity']['city'] . ' ' . $snapshot['identity']['stateProvince']) ?: 'Auto-detected from pages'); ?></div>
                        <div><strong>Timezone / Locale:</strong> <?php echo esc_html($snapshot['identity']['timezone'] . ' (' . $snapshot['identity']['locale'] . ')'); ?></div>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <strong>Brand Logo:</strong>
                            <?php if (!empty($snapshot['identity']['logoUrl'])) : ?>
                                <img src="<?php echo esc_url($snapshot['identity']['logoUrl']); ?>" alt="Logo" style="max-height:28px;max-width:90px;object-fit:contain;background:#fff;padding:2px;border:1px solid #cbd5e1;border-radius:4px;" />
                            <?php elseif (!empty($snapshot['identity']['siteIconUrl'])) : ?>
                                <img src="<?php echo esc_url($snapshot['identity']['siteIconUrl']); ?>" alt="Site Icon" style="max-height:28px;max-width:28px;object-fit:contain;border-radius:4px;" />
                            <?php else : ?>
                                <span>None set in Customizer</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Navigation Menus & Key Page Links -->
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;margin-bottom:18px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                        <strong style="font-size:14px;color:#0f172a;">
                            Step 2: Navigation Menus &amp; Quick-Action Links (<?php echo count($snapshot['menus']); ?> discovered)
                        </strong>
                        <span style="font-size:12px;color:#64748b;">Selected links become quick-access buttons in your Chatbot menu</span>
                    </div>
                    <?php if (empty($snapshot['menus'])) : ?>
                        <p style="margin:0;font-size:12px;color:#64748b;">No navigation menu items found.</p>
                    <?php else : ?>
                        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:8px;max-height:150px;overflow-y:auto;padding:4px;">
                            <?php foreach ($snapshot['menus'] as $idx => $m_item) : ?>
                                <label style="display:flex;align-items:center;gap:6px;background:#fff;border:1px solid #cbd5e1;border-radius:6px;padding:6px 10px;font-size:12px;">
                                    <input type="checkbox" name="ygm_wiz_menus[]" value="<?php echo esc_attr($m_item['id']); ?>" <?php checked($idx < 6); ?> />
                                    <span style="font-weight:600;color:#0f172a;"><?php echo esc_html($m_item['label']); ?></span>
                                    <span style="color:#64748b;font-size:11px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">(<?php echo esc_html($m_item['menuName']); ?>)</span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Step 3: Published Pages & Posts for Chatbot Documentation -->
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;margin-bottom:18px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                        <strong style="font-size:14px;color:#0f172a;">
                            Step 3: Published Pages &amp; Posts for Chatbot Knowledge Vault (<?php echo count($snapshot['documents']); ?> discovered)
                        </strong>
                        <span style="font-size:12px;color:#64748b;">Each selected page/post is cleaned of shortcodes/HTML and indexed into your Knowledge Vault (counts toward file &amp; token quota)</span>
                    </div>
                    <?php if (empty($snapshot['documents'])) : ?>
                        <p style="margin:0;font-size:12px;color:#64748b;">No published pages or posts found.</p>
                    <?php else : ?>
                        <div style="max-height:240px;overflow-y:auto;border:1px solid #cbd5e1;border-radius:6px;background:#fff;">
                            <table class="widefat striped" style="border:none;">
                                <thead>
                                    <tr>
                                        <th style="width:32px;">Push</th>
                                        <th>Title &amp; Type</th>
                                        <th>Excerpt Preview</th>
                                        <th style="width:130px;">Words / Est. Tokens</th>
                                        <th style="width:165px;">AI Injection Mode</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($snapshot['documents'] as $d_idx => $doc) : ?>
                                        <tr>
                                            <td>
                                                <input type="checkbox" name="ygm_wiz_docs[]" value="<?php echo esc_attr($doc['externalId']); ?>" <?php checked($d_idx < 5 && $doc['sourceType'] === 'page'); ?> />
                                            </td>
                                            <td>
                                                <strong><?php echo esc_html($doc['title']); ?></strong>
                                                <span style="display:inline-block;padding:1px 6px;border-radius:4px;font-size:10px;background:#e0f2fe;color:#0369a1;margin-left:4px;text-transform:uppercase;"><?php echo esc_html($doc['sourceType']); ?></span>
                                                <div style="font-size:11px;color:#64748b;"><a href="<?php echo esc_url($doc['url']); ?>" target="_blank" rel="noopener"><?php echo esc_html($doc['url']); ?></a></div>
                                            </td>
                                            <td style="font-size:12px;color:#475569;"><?php echo esc_html($doc['excerpt']); ?></td>
                                            <td style="font-size:12px;font-family:monospace;color:#0f172a;">
                                                <?php echo intval($doc['wordCount']); ?> words<br/>
                                                <span style="color:#0284c7;font-weight:700;">~<?php echo esc_html(number_format_i18n(intval($doc['estimatedTokens']))); ?> tok</span>
                                            </td>
                                            <td>
                                                <select name="ygm_wiz_doc_mode[<?php echo esc_attr($doc['externalId']); ?>]" style="font-size:12px;width:100%;">
                                                    <option value="always_include" <?php selected($doc['injectionMode'], 'always_include'); ?>>Always Include in AI</option>
                                                    <option value="keyword_triggered" <?php selected($doc['injectionMode'], 'keyword_triggered'); ?>>Keyword Triggered</option>
                                                </select>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Step 4: Media Library PDFs, Brochures, Manuals & Brand Images -->
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;margin-bottom:18px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                        <strong style="font-size:14px;color:#0f172a;">
                            Step 4: Media Library PDFs, Manuals &amp; Brand Images (<?php echo count($snapshot['mediaFiles']); ?> PDFs/Docs, <?php echo count($snapshot['brandImages']); ?> Images)
                        </strong>
                        <span style="font-size:12px;color:#64748b;">Extracts text from local PDFs with byte-size fallback and accounts toward Vault file &amp; token counts</span>
                    </div>
                    <?php if (!empty($snapshot['mediaFiles'])) : ?>
                        <div style="max-height:190px;overflow-y:auto;border:1px solid #cbd5e1;border-radius:6px;background:#fff;margin-bottom:10px;">
                            <table class="widefat striped" style="border:none;">
                                <thead>
                                    <tr>
                                        <th style="width:32px;">Push</th>
                                        <th>File Name &amp; Title</th>
                                        <th>Format / Size</th>
                                        <th style="width:140px;">Estimated Tokens</th>
                                        <th style="width:165px;">AI Injection Mode</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($snapshot['mediaFiles'] as $m_idx => $m_doc) : ?>
                                        <tr>
                                            <td>
                                                <input type="checkbox" name="ygm_wiz_docs[]" value="<?php echo esc_attr($m_doc['externalId']); ?>" <?php checked($m_idx < 3); ?> />
                                            </td>
                                            <td>
                                                <strong><?php echo esc_html($m_doc['title']); ?></strong>
                                                <div style="font-size:11px;color:#64748b;"><code><?php echo esc_html($m_doc['fileName']); ?></code></div>
                                            </td>
                                            <td style="font-size:12px;color:#475569;">
                                                <?php echo esc_html(strtoupper($m_doc['sourceType'])); ?>
                                                (<?php echo esc_html(size_format(max(1, intval($m_doc['byteSize'])))); ?>)
                                            </td>
                                            <td style="font-size:12px;font-family:monospace;color:#0284c7;font-weight:700;">
                                                ~<?php echo esc_html(number_format_i18n(intval($m_doc['estimatedTokens']))); ?> tok
                                            </td>
                                            <td>
                                                <select name="ygm_wiz_doc_mode[<?php echo esc_attr($m_doc['externalId']); ?>]" style="font-size:12px;width:100%;">
                                                    <option value="always_include" selected="selected">Always Include in AI</option>
                                                    <option value="keyword_triggered">Keyword Triggered</option>
                                                </select>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else : ?>
                        <p style="margin:0 0 8px 0;font-size:12px;color:#64748b;">No PDF brochures or text documents found in your WordPress Media Library.</p>
                    <?php endif; ?>
                </div>

                <!-- Step 5: WooCommerce Products & Custom Post Type Inventory -->
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                        <strong style="font-size:14px;color:#0f172a;">
                            Step 5: WooCommerce &amp; Custom Post Type Catalog Cards (<?php echo count($snapshot['products']); ?> items found<?php echo $snapshot['syncType'] ? ' in "' . esc_html($snapshot['syncType']) . '"' : ''; ?>)
                        </strong>
                        <span style="font-size:12px;color:#64748b;">Includes up to 20 gallery photos per item, SKU, price, and permalink</span>
                    </div>
                    <?php if (empty($snapshot['products'])) : ?>
                        <p style="margin:0;font-size:12px;color:#64748b;">No WooCommerce products or custom post type items found. To sync a custom post type (e.g. <code>inventory</code>, <code>vehicle</code>, <code>property</code>), set the <strong>Auto-Sync Post Type</strong> in Section 1 below.</p>
                    <?php else : ?>
                        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:10px;max-height:200px;overflow-y:auto;padding:4px;">
                            <?php foreach ($snapshot['products'] as $p_item) : ?>
                                <label style="display:flex;align-items:center;gap:8px;background:#fff;border:1px solid #cbd5e1;border-radius:6px;padding:8px;font-size:12px;">
                                    <input type="checkbox" name="ygm_wiz_products[]" value="<?php echo esc_attr($p_item['externalId']); ?>" checked="checked" />
                                    <?php if (!empty($p_item['imageUrl'])) : ?>
                                        <img src="<?php echo esc_url($p_item['imageUrl']); ?>" alt="" style="width:36px;height:36px;object-fit:cover;border-radius:4px;border:1px solid #e2e8f0;" />
                                    <?php endif; ?>
                                    <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                        <strong style="display:block;color:#0f172a;overflow:hidden;text-overflow:ellipsis;"><?php echo esc_html($p_item['title']); ?></strong>
                                        <span style="color:#0284c7;font-weight:600;">$<?php echo esc_html($p_item['price']); ?></span>
                                        <span style="color:#64748b;font-size:11px;">(<?php echo count($p_item['photos']); ?> photos)</span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </form>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(440px,1fr));gap:20px;max-width:1200px;margin-top:20px;">
                <!-- Column 1: Client Configuration Form -->
                <form method="post" style="background:#fff;padding:20px;border:1px solid #ccd0d4;border-radius:8px;">
                    <?php wp_nonce_field('ygm_client_settings_nonce'); ?>
                    <h2 style="margin-top:0;">1. Your Business Chatbot &amp; Sync Settings</h2>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="ygm_client_business_id">Business ID (Required)</label></th>
                            <td>
                                <input type="text" id="ygm_client_business_id" name="ygm_client_business_id" value="<?php echo esc_attr($business_id); ?>" placeholder="e.g. you-go-media" class="regular-text" required />
                                <p class="description">Provided by You Go Media during onboarding.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="ygm_client_feed_api_key">Client Sync Key / Feed API Key</label></th>
                            <td>
                                <input type="password" id="ygm_client_feed_api_key" name="ygm_client_feed_api_key" value="<?php echo esc_attr($feed_api_key); ?>" placeholder="ygm_feed_..." class="regular-text" autocomplete="off" />
                                <p class="description">Scoped write-only key used to authenticate 1-Click Onboarding Pushes and automatic delta syncs.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="ygm_client_auto_sync_on_save">Auto-Sync Edits on Save (Opt-In, OFF by Default)</label></th>
                            <td>
                                <label style="display:block;font-weight:600;margin-bottom:6px;">
                                    <input type="checkbox" id="ygm_client_auto_sync_on_save" name="ygm_client_auto_sync_on_save" value="1" <?php checked($auto_sync_on_save); ?> />
                                    Enable automatic background sync when selected content types are published, updated, or trashed
                                </label>
                                <div style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:6px;padding:10px 12px;margin:6px 0;">
                                    <div style="font-size:11.5px;font-weight:700;color:#334155;margin-bottom:6px;">Opt-in content types to auto-sync (all OFF by default):</div>
                                    <label style="display:block;margin-bottom:4px;">
                                        <input type="checkbox" name="ygm_client_auto_sync_pages" value="1" <?php checked($auto_sync_pages); ?> />
                                        Published Pages
                                    </label>
                                    <label style="display:block;margin-bottom:4px;">
                                        <input type="checkbox" name="ygm_client_auto_sync_posts" value="1" <?php checked($auto_sync_posts); ?> />
                                        Published Posts
                                    </label>
                                    <label style="display:block;margin-bottom:4px;">
                                        <input type="checkbox" name="ygm_client_auto_sync_pdfs" value="1" <?php checked($auto_sync_pdfs); ?> />
                                        Media Library PDFs
                                    </label>
                                    <label style="display:block;">
                                        <input type="checkbox" name="ygm_client_auto_sync_products" value="1" <?php checked($auto_sync_products); ?> />
                                        WooCommerce Products / Configured Catalog Post Type
                                    </label>
                                </div>
                                <p class="description">Disabled by default. Nothing is sent automatically on save unless you check both the master toggle above and the specific content types you want synced to your configured Chatbot Service URL.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="ygm_client_enable_hub_mirror">Optional Central Hub Mirroring (OFF by Default)</label></th>
                            <td>
                                <label style="display:block;margin-bottom:6px;">
                                    <input type="checkbox" id="ygm_client_enable_hub_mirror" name="ygm_client_enable_hub_mirror" value="1" <?php checked($enable_hub_mirror); ?> />
                                    Also mirror signed sync payloads (Onboarding push, Email Studio sync, and opted-in Auto-Sync updates) to a Central Hub URL
                                </label>
                                <input type="url" id="ygm_client_hub_url" name="ygm_client_hub_url" value="<?php echo esc_attr($hub_url); ?>" placeholder="https://yougomedia.com" class="regular-text" />
                                <p class="description">Disabled by default. No requests are sent to Central Hub unless you explicitly check the box above and enter a valid HTTPS Hub URL.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Frontend Context &amp; Analytics (Opt-In, OFF by Default)</th>
                            <td>
                                <label style="display:block;margin-bottom:6px;">
                                    <input type="checkbox" id="ygm_client_enable_page_context" name="ygm_client_enable_page_context" value="1" <?php checked($enable_page_context); ?> />
                                    Share current public page context (sanitized URL, page title, H1, and product metadata) with the embedded chat widget for contextual answers
                                </label>
                                <label style="display:block;">
                                    <input type="checkbox" id="ygm_client_enable_frontend_analytics" name="ygm_client_enable_frontend_analytics" value="1" <?php checked($enable_frontend_analytics); ?> />
                                    Forward public frontend chatbot events to this site's existing <code>dataLayer</code> / <code>gtag</code> snippet
                                </label>
                                <p class="description">Both options are OFF by default. This plugin never loads Google Analytics and never tracks activity inside <code>wp-admin</code>.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="ygm_client_bot_name">Chatbot Name</label></th>
                            <td>
                                <input type="text" id="ygm_client_bot_name" name="ygm_client_bot_name" value="<?php echo esc_attr($bot_name); ?>" placeholder="e.g. YouGo AI" class="regular-text" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="ygm_client_invitation_text">Invitation Bubble Text (Hover Callout)</label></th>
                            <td>
                                <input type="text" id="ygm_client_invitation_text" name="ygm_client_invitation_text" value="<?php echo esc_attr($invitation_text); ?>" placeholder="e.g. Chat with {botName} or Ask a Strategist" class="regular-text" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="ygm_client_window_template">Chatbox Window Template (Layout &amp; Structure)</label></th>
                            <td>
                                <select id="ygm_client_window_template" name="ygm_client_window_template">
                                    <?php foreach ([
                                        'default_rounded'  => 'Default Rounded (400x740, Bottom Inventory Drawer, Full CTAs)',
                                        'executive_square' => 'Executive Square (440x720, Crisp Squared Frame, Top Slide-Down Shelf, Max 2 CTAs)',
                                        'wide_showroom'    => 'Wide Showroom (660x740, 2-Column Top Shelf, Split Detail Modal, Max 3 CTAs)',
                                        'compact_minimal'  => 'Compact Minimal (360x620, Single-Row Header, Compact Top Shelf, Max 2 CTAs)',
                                    ] as $wt_k => $wt_label) : ?>
                                        <option value="<?php echo esc_attr($wt_k); ?>" <?php selected($window_template ?? 'default_rounded', $wt_k); ?>><?php echo esc_html($wt_label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="description">Controls window shape, header layout, top slide-down vs. bottom inventory shelf, and quick-action CTA limits (separate from Colour Theme below).</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="ygm_client_default_theme">Default Chat Theme (Colour Coordination)</label></th>
                            <td>
                                <select id="ygm_client_default_theme" name="ygm_client_default_theme">
                                    <?php foreach ([
                                        'classic'  => 'Classic Sky-Blue (#0099cc - Default)',
                                        'sunset'   => 'Sunset (Warm Orange)',
                                        'forest'   => 'Forest (Emerald Green)',
                                        'ocean'    => 'Ocean (Deep Teal)',
                                        'dark'     => 'Dark Mode',
                                        'luxury'   => 'Luxury (Black & Gold)',
                                        'royal'    => 'Royal (Violet & Gold)',
                                    ] as $ct_k => $ct_label) : ?>
                                        <option value="<?php echo esc_attr($ct_k); ?>" <?php selected($default_theme ?? 'classic', $ct_k); ?>><?php echo esc_html($ct_label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="description">Pairs any colour palette with your chosen Chatbox Window Template above.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="ygm_client_bubble_bg">Bubble Background Color</label></th>
                            <td>
                                <input type="text" id="ygm_client_bubble_bg" name="ygm_client_bubble_bg" value="<?php echo esc_attr($bubble_bg); ?>" placeholder="#0099cc" style="width:120px;font-family:monospace;" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="ygm_client_design">Launcher Style</label></th>
                            <td>
                                <select id="ygm_client_design" name="ygm_client_design">
                                    <option value="circular_bubble" <?php selected($design, 'circular_bubble'); ?>>
                                        Circular 80x80 Launcher + Hover Bubble (Expands to Desktop Width x Height)
                                    </option>
                                    <option value="standard_frame" <?php selected($design, 'standard_frame'); ?>>
                                        Standard Floating Frame
                                    </option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="ygm_client_desktop_width">Desktop Chatbox Size &amp; Resizing</label></th>
                            <td>
                                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:6px;">
                                    <label>Width (px): <input type="number" id="ygm_client_desktop_width" name="ygm_client_desktop_width" min="340" max="760" step="10" value="<?php echo esc_attr($desktop_width); ?>" style="width:90px;" /></label>
                                    <label>Height (px): <input type="number" id="ygm_client_desktop_height" name="ygm_client_desktop_height" min="520" max="920" step="10" value="<?php echo esc_attr($desktop_height); ?>" style="width:90px;" /></label>
                                </div>
                                <label>
                                    <input type="checkbox" name="ygm_client_allow_desktop_resize" value="1" <?php checked($allow_desktop_resize); ?> />
                                    Allow desktop visitors to drag-resize the chatbox
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="ygm_client_auto_footer">Automatic Footer Injection</label></th>
                            <td>
                                <label>
                                    <input type="checkbox" id="ygm_client_auto_footer" name="ygm_client_auto_footer" value="1" <?php checked($auto_footer); ?> />
                                    Automatically attach chatbot in sitewide footer (<code>wp_footer</code>)
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="ygm_client_exclude_paths">Exclude URL Paths (Optional)</label></th>
                            <td>
                                <textarea id="ygm_client_exclude_paths" name="ygm_client_exclude_paths" rows="2" class="large-text" placeholder="/checkout, /cart, /wp-login.php"><?php echo esc_textarea($exclude_paths); ?></textarea>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="ygm_client_sync_post_type">Auto-Sync Catalog Post Type</label></th>
                            <td>
                                <input type="text" id="ygm_client_sync_post_type" name="ygm_client_sync_post_type" value="<?php echo esc_attr($sync_post_type); ?>" placeholder="e.g. product (defaults to WooCommerce product)" class="regular-text" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="ygm_client_remote_feed_url">Remote CSV / JSON Feed URL (Optional)</label></th>
                            <td>
                                <input type="url" id="ygm_client_remote_feed_url" name="ygm_client_remote_feed_url" value="<?php echo esc_attr($remote_feed_url); ?>" placeholder="https://..." class="regular-text" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="ygm_client_host_url">Chatbot Service URL</label></th>
                            <td>
                                <input type="url" id="ygm_client_host_url" name="ygm_client_host_url" value="<?php echo esc_attr($host_url); ?>" class="regular-text" />
                            </td>
                        </tr>
                    </table>

                    <?php submit_button('Save Chatbot Settings', 'primary', 'ygm_client_save'); ?>
                </form>

                <!-- Column 2: Shortcode, PHP Template Tag & Manual Theme Code -->
                <div style="background:#fff;padding:20px;border:1px solid #ccd0d4;border-radius:8px;">
                    <h2 style="margin-top:0;">2. Placement Options (Auto or Manual)</h2>

                    <h3>Option A: Automatic Sitewide Footer (Recommended)</h3>
                    <p>When <strong>Automatic Footer Injection</strong> is checked on the left, the plugin automatically renders your chatbot across your WordPress site without editing theme files.</p>

                    <hr style="margin:18px 0;" />
                    <h3>Option B: WordPress Shortcode (Any Page, Post, or Elementor/Divi Widget)</h3>
                    <p>Paste this shortcode on any individual page or widget area:</p>
                    <pre style="background:#0f172a;color:#38bdf8;padding:12px;border-radius:6px;overflow-x:auto;"><code>[yougomedia_chatbot business_id="<?php echo esc_attr($business_id ?: 'you-go-media'); ?>" bot_name="<?php echo esc_attr($bot_name); ?>" invitation_text="<?php echo esc_attr($invitation_text); ?>" bubble_bg="<?php echo esc_attr($bubble_bg); ?>" theme="<?php echo esc_attr($default_theme); ?>" window_template="<?php echo esc_attr($window_template); ?>" design="<?php echo esc_attr($design); ?>" desktop_width="<?php echo esc_attr($desktop_width); ?>" desktop_height="<?php echo esc_attr($desktop_height); ?>" allow_desktop_resize="<?php echo $allow_desktop_resize ? '1' : '0'; ?>"]</code></pre>

                    <hr style="margin:18px 0;" />
                    <h3>Option C: PHP Theme Template Tag (<code>footer.php</code>)</h3>
                    <p>If you are customizing a WordPress child theme, place this PHP snippet before <code>&lt;/body&gt;</code> in <code>footer.php</code>:</p>
                    <pre style="background:#0f172a;color:#a7f3d0;padding:12px;border-radius:6px;overflow-x:auto;"><code>&lt;?php
if (function_exists('yougomedia_render_chatbot')) {
    yougomedia_render_chatbot([
        'business_id'          =&gt; '<?php echo esc_js($business_id ?: 'you-go-media'); ?>',
        'bot_name'             =&gt; '<?php echo esc_js($bot_name); ?>',
        'invitation_text'      =&gt; '<?php echo esc_js($invitation_text); ?>',
        'bubble_bg'            =&gt; '<?php echo esc_js($bubble_bg); ?>',
        'theme'                =&gt; '<?php echo esc_js($default_theme); ?>',
        'window_template'      =&gt; '<?php echo esc_js($window_template); ?>',
        'design'               =&gt; '<?php echo esc_js($design); ?>',
        'desktop_width'        =&gt; <?php echo intval($desktop_width); ?>,
        'desktop_height'       =&gt; <?php echo intval($desktop_height); ?>,
        'allow_desktop_resize' =&gt; '<?php echo $allow_desktop_resize ? '1' : '0'; ?>',
    ]);
}
?&gt;</code></pre>

                    <hr style="margin:18px 0;" />
                    <h3>Option D: Pure HTML/JS Snippet (Any Header/Footer Code Manager)</h3>
                    <p>Copy and paste this standalone snippet into any custom HTML block or non-WordPress landing page:</p>
                    <textarea readonly rows="10" class="large-text code" style="font-family:monospace;font-size:12px;background:#f8fafc;"><?php echo esc_textarea($manual_script); ?></textarea>

                    <hr style="margin:18px 0;" />
                    <div id="ygm-client-wporg-updates-card" style="background:#0f172a;color:#f8fafc;padding:16px;border-radius:10px;border:1px solid #1e293b;">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:8px;">
                            <div>
                                <span style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#38bdf8;display:block;">
                                    WordPress.org Native Updates
                                </span>
                                <strong style="font-size:14px;color:#fff;">
                                    You Go Media AI Chatbot Plugin Version
                                </strong>
                            </div>
                            <span style="font-size:11px;font-weight:700;padding:4px 10px;border-radius:999px;background:#059669;color:#fff;">
                                Installed: v<?php echo esc_html(self::VERSION); ?>
                            </span>
                        </div>
                        <p style="font-size:12px;color:#cbd5e1;margin:0;">
                            Plugin updates are delivered securely through the official WordPress.org Plugin Directory via <strong>Dashboard &rarr; Updates</strong> and <strong>Plugins</strong>.
                        </p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }
}

YouGoMedia_Chatbot_Client::instance();

if (!function_exists('yougomedia_render_chatbot')) {
    /**
     * Global PHP Template Tag for manual placement in theme files (e.g. footer.php).
     */
    function yougomedia_render_chatbot($args = [], $echo = true) {
        $html = YouGoMedia_Chatbot_Client::instance()->get_embed_script_html($args);
        if ($echo) {
            echo wp_kses($html, YouGoMedia_Chatbot_Client::get_allowed_embed_html_tags());
        }
        return $html;
    }
}

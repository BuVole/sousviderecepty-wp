<?php
/*
Plugin Name: Inline Related Posts PRO
Plugin URI: http://intellywp.com/intelly-related-posts/
Description: Inline Related Posts AUTOMATICALLY inserts related posts INSIDE your content, capturing immediately the reader's attention.
Author: Data443
Author URI: https://Data443.com/
Email: support@intellywp.com
Version: 3.2.1
Requires at least: 3.6.0
Requires PHP: 7.3
*/
define('IRPP_PLUGIN_PREFIX', 'IRPP_');
define('IRPP_PLUGIN_FILE',__FILE__);
define('IRPP_PLUGIN_SLUG', 'intelly-related-posts-pro');
define('IRPP_PLUGIN_NAME', 'Inline Related Posts PRO');
define('IRPP_PLUGIN_VERSION', '3.2.1');
define('IRPP_PLUGIN_AUTHOR', 'Data443');
define('IRPP_PLUGIN_ROOT', dirname(__FILE__).'/');
define('IRPP_PLUGIN_IMAGES', plugins_url( 'assets/images/', __FILE__ ));
define('IRPP_PLUGIN_ASSETS', plugins_url( 'assets/', __FILE__ ));

define('IRPP_LOGGER', FALSE);
define('IRPP_DEBUG_BLOCK', FALSE);
define('IRPP_DISABLE_RELATED', FALSE);
define('IRPP_QUERY_POSTS_OF_TYPE', 1);
define('IRPP_QUERY_POST_TYPES', 2);
define('IRPP_QUERY_CATEGORIES', 3);
define('IRPP_QUERY_TAGS', 4);
define('IRP_DEFAULT_LINK_REL_ATTRIBUTE', 'dofollow'); // use dofollow or nofollow

define('IRPP_ENGINE_SEARCH_CATEGORIES_TAGS', 0);
define('IRPP_ENGINE_SEARCH_CATEGORIES', 1);
define('IRPP_ENGINE_SEARCH_TAGS', 2);
define('IRPP_ENGINE_SEARCH_CATEGORIES_SUBCATEGORIES', 3);
define('IRPP_ENGINE_SEARCH_CATEGORIES_SUBCATEGORIES_TAGS', 4);

define('IRPP_PLUGIN_URI', plugins_url('/', __FILE__ ));
define('IRPP_INTELLYWP_SITE', 'http://www.intellywp.com/');
define('IRPP_INTELLYWP_ENDPOINT', IRPP_INTELLYWP_SITE.'wp-content/plugins/intellywp-manager/data.php');
define('IRPP_PAGE_FAQ', IRPP_INTELLYWP_SITE.IRPP_PLUGIN_SLUG);
define('IRPP_PAGE_WORDPRESS', 'https://wordpress.org/plugins/'.IRPP_PLUGIN_SLUG.'/');
define('IRPP_PAGE_PREMIUM', IRPP_INTELLYWP_SITE.IRPP_PLUGIN_SLUG);
define('IRPP_PAGE_SETTINGS', admin_url().'options-general.php?page='.IRPP_PLUGIN_SLUG);

define('IRPP_TAB_STATISTICS', 'statistics');
define('IRPP_TAB_STATISTICS_URI', IRPP_PAGE_SETTINGS.'&tab='.IRPP_TAB_STATISTICS);

define('IRPP_TAB_SETTINGS', 'settings');
define('IRPP_TAB_SETTINGS_URI', IRPP_PAGE_SETTINGS.'&tab='.IRPP_TAB_SETTINGS);
define('IRPP_TAB_ABOUT', 'about');
define('IRPP_TAB_ABOUT_URI', IRPP_PAGE_SETTINGS.'&tab='.IRPP_TAB_ABOUT);
define('IRPP_TAB_DOCS', 'docs');
define('IRPP_TAB_DOCS_URI', 'http://intellywp.com/docs/category/inline-related-posts/');
define('IRPP_TAB_WHATS_NEW', 'whatsnew');
define('IRPP_TAB_WHATS_NEW_URI', IRPP_PAGE_SETTINGS.'&tab='.IRPP_TAB_WHATS_NEW);
define('IRPP_DEFAULT_DIV_CLASSES_EXCLUDE', 'yuzo_related_post,shareaholic-,wp-caption,wordpress-post-tabs,amp-wp-article-content,title-wrapper,sa-source-wrapper,et_pb_text_inner,wprm-recipe-name,toc_light_blue,ast-oembed-container,depiction,wc-tab,gkblock-3,et_pb_toggle_content,et_pb_module,aawp-product__description,fusion-text,fusion-alert-content,mv-create-instructions,recipe-ingredients-wrap,guide-box,underPostOptin,x-columnize');

include_once(dirname(__FILE__).'/autoload.php');
irpp_include_php(dirname(__FILE__).'/includes/');

function irpp_load_textdomain()
{
    load_plugin_textdomain(IRPP_PLUGIN_SLUG, false, dirname( plugin_basename(__FILE__ )) . '/languages');
}
add_action('init', 'irpp_load_textdomain');

// Load assets for wp-admin when editor is active
function gutenberg_irpp_shortcode_block() {
    wp_enqueue_script(
       'gutenberg-irpp-shortcode-block-active-editor',
       plugins_url('shortcode-block.js', __FILE__),
       array('wp-blocks', 'wp-element')
    );
 }
 add_action('enqueue_block_editor_assets', 'gutenberg_irpp_shortcode_block');

function irpp_block_category($categories, $post) {
    return array_merge(
        $categories,
        array(
            array(
                'slug' => 'data443-category',
                'title' => __('Data443', 'intelly-related-posts'),
            ),
        )
    );
}
add_filter('block_categories_all', 'irpp_block_category', 10, 2);

global $irpp;
$irpp=new IRPP_Singleton();
$irpp->init();

function irpp_check_for_whmcs_updates() {
    global $irpp;
    if ( $irpp->License->type() == 'WHMCS' ) {
        $licensekey = $irpp->Options->getLicenseKey();
        $localkey = $irpp->Options->getLocalKey();
        $results = $irpp->License->check_license($licensekey, $localkey);
        if ( isset($results['download']) && strlen($results['download']) > 0 ) {
            $downloadKey = $results['download'];
            $download = 'https://orders.data443.com/downloads/irp/'. $downloadKey .'.json';
            require dirname(__FILE__).'/plugin-update-checker/plugin-update-checker.php';
            $myUpdateChecker = Puc_v4_Factory::buildUpdateChecker(
                $download,
                __FILE__, //Full path to the main plugin file or functions.php.
                IRPP_PLUGIN_SLUG
            );
        }
    }
}
add_action('plugins_loaded', 'irpp_check_for_whmcs_updates');

<?php

/**
 * Load google fonts.
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
    exit;
}

class Parallax_Slider_Helper
{

    private static $instance;

    /**
     * Registers the plugin.
     */
    public static function register()
    {
        if (null === self::$instance) {
            self::$instance = new self;
        }
        return self::$instance;
    }

    /**
     * The Constructor.
     */
    public function __construct()
    {
        add_action('admin_enqueue_scripts', array($this, 'enqueues'));
    }

    /**
     * Load fonts.
     *
     * @access public
     */
    public function enqueues($hook)
    {
        global $pagenow;

        /**
         * Only for admin add/edit pages/posts
         */
        if ($pagenow == 'post-new.php' || $pagenow == 'post.php' || $pagenow == 'site-editor.php' || ($pagenow == 'themes.php' && !empty($_SERVER['QUERY_STRING']) && str_contains($_SERVER['QUERY_STRING'], 'gutenberg-edit-site'))) {

            $controls_dependencies = require PARALLAX_SLIDER_BLOCK_ADMIN_PATH . '/dist/modules.asset.php';
            wp_register_script(
                "parallax-slider-block-controls-util",
                PARALLAX_SLIDER_BLOCK_ADMIN_URL . '/dist/modules.js',
                array_merge($controls_dependencies['dependencies'],['lodash']),
                $controls_dependencies['version'],
                true
            );

            // The editor wraps tablet/mobile styles in media queries built from these;
            // use the same breakpoints the style handler uses for the frontend CSS.
            // EbStyleHandlerParseCss is shared (class_exists-guarded) across EB-family
            // plugins, so an older copy loaded by another plugin may lack this method.
            $responsive_breakpoints = array('tablet' => 1024, 'mobile' => 767);
            if (method_exists('EbStyleHandlerParseCss', 'get_responsive_breakpoints')) {
                $responsive_breakpoints = array(
                    'tablet' => EbStyleHandlerParseCss::get_responsive_breakpoints('tablet'),
                    'mobile' => EbStyleHandlerParseCss::get_responsive_breakpoints('mobile'),
                );
            }

            /*
             * `ParallaxSliderBlockLocalize`, not `EssentialBlocksLocalize`.
             *
             * wp_localize_script() prints a plain global `var`. Every Essential
             * Blocks plugin printed the same name, so the last one printed replaced
             * everyone else's data, and the controls bundles read it lazily, long
             * after every `-js-extra` block has run. The build rebinds the bundle's
             * free `EssentialBlocksLocalize` / `eb_conditional_localize` references
             * onto `ParallaxSliderBlockLocalize` / `ParallaxSliderBlockConditionalLocalize`
             * (config/localize.js, config/modules.webpack.config.js); keep the
             * names in sync.
             */
            wp_localize_script('parallax-slider-block-controls-util', 'ParallaxSliderBlockLocalize', array(
                'eb_wp_version' => (float) get_bloginfo('version'),
                'rest_rootURL' => get_rest_url(),
                'responsiveBreakpoints' => $responsive_breakpoints,
                // The controls bundle and the inserter preview (src/example.js) build
                // image paths from this.
                'eb_plugins_url'        => PARALLAX_SLIDER_BLOCK_ADMIN_URL,
                // typography-control-v2 hides the Google font list only on "false".
                'googleFont'            => 'true',
                // ebConditionalRegisterBlockType() destructures `all_blocks` and
                // supportPanel indexes `all_blocks_default`; both must be objects.
                'all_blocks'            => (object) array(),
                'all_blocks_default'    => (object) array(),
            ));

            if ($pagenow == 'post-new.php' || $pagenow == 'post.php') {
                wp_localize_script('parallax-slider-block-controls-util', 'ParallaxSliderBlockConditionalLocalize', array(
                    'editor_type' => 'edit-post'
                ));
            } else if ($pagenow == 'site-editor.php' || $pagenow == 'themes.php') {
                wp_localize_script('parallax-slider-block-controls-util', 'ParallaxSliderBlockConditionalLocalize', array(
                    'editor_type' => 'edit-site'
                ));
            }

            wp_enqueue_style(
                'parallax-slider-block-controls-css',
                PARALLAX_SLIDER_BLOCK_ADMIN_URL . '/dist/modules.css',
                array(),
                $controls_dependencies['version'],
                'all'
            );
        }
    }
    public static function get_block_register_path($blockname, $blockPath)
    {
        if ((float) get_bloginfo('version') <= 5.6) {
            return $blockname;
        } else {
            return $blockPath;
        }
    }

    /**
     * Empty slide button links that would run script (javascript:, vbscript:, data:).
     *
     * Other links are left byte for byte as saved. Needs the HTML API
     * (WordPress 6.2+); on older versions the markup is returned as is.
     *
     * @param string $content Saved block markup.
     * @return string
     */
    public static function sanitize_links($content)
    {
        if (!is_string($content) || false === stripos($content, 'data-link') || !class_exists('WP_HTML_Tag_Processor')) {
            return $content;
        }

        $tags    = new WP_HTML_Tag_Processor($content);
        // Only schemes that run script are dropped; app links such as whatsapp: are kept.
        $blocked = array('javascript', 'vbscript', 'data');
        while ($tags->next_tag(array('class_name' => 'slide__action'))) {
            $link = $tags->get_attribute('data-link');
            if (!is_string($link)) {
                continue;
            }
            // Browsers ignore leading/trailing control characters and spaces,
            // and tabs or newlines anywhere, when they read a URL's scheme.
            $normalised = preg_replace('/[\t\n\r]/', '', trim($link, "\x00..\x20"));
            if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $normalised, $scheme) && in_array(strtolower($scheme[1]), $blocked, true)) {
                $tags->set_attribute('data-link', '');
            }
        }

        return $tags->get_updated_html();
    }
}
Parallax_Slider_Helper::register();

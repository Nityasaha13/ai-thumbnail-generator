<?php
/**
 * Plugin Name: AI Thumbnail Generator
 * Plugin URI: https://example.com/ai-thumbnail-generator
 * Description: Generate AI-powered featured images for your posts using text prompts
 * Version: 1.0.0
 * Author: Nitya
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ai-thumbnail-generator
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants
define( 'AITG_VERSION', '1.0.0' );
define( 'AITG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AITG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AITG_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main plugin class
 */
class AI_Thumbnail_Generator {
    
    /**
     * Instance of this class
     *
     * @var object
     */
    private static $instance = null;
    
    /**
     * Get instance of this class
     *
     * @return object
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }
    
    /**
     * Load required dependencies
     */
    private function load_dependencies() {
        require_once AITG_PLUGIN_DIR . 'includes/class-aitg-settings.php';
        require_once AITG_PLUGIN_DIR . 'includes/class-aitg-meta-box.php';
        require_once AITG_PLUGIN_DIR . 'includes/class-aitg-ajax.php';
        require_once AITG_PLUGIN_DIR . 'includes/class-aitg-image-generator.php';
        require_once AITG_PLUGIN_DIR . 'includes/class-aitg-post-save-handler.php';
    }
    
    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {

        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        
        // Initialize components
        AITG_Settings::get_instance();
        AITG_Meta_Box::get_instance();
        AITG_Ajax::get_instance();
    }

    
    /**
     * Enqueue admin assets
     *
     * @param string $hook Current admin page hook
     */
    public function enqueue_admin_assets( $hook ) {
        // Only load on post edit screens
        if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ) ) ) {
            return;
        }
        
        // Check if current post type is enabled
        $post_type = get_post_type();
        $enabled_post_types = get_option( 'aitg_enabled_post_types', array( 'post' ) );
        
        if ( ! in_array( $post_type, $enabled_post_types ) ) {
            return;
        }
        
        // Enqueue CSS
        wp_enqueue_style(
            'aitg-admin-style',
            AITG_PLUGIN_URL . 'assets/css/admin-style.css',
            array(),
            AITG_VERSION
        );
        
        // Enqueue JS
        wp_enqueue_script(
            'aitg-admin-script',
            AITG_PLUGIN_URL . 'assets/js/admin-script.js',
            array( 'jquery' ),
            AITG_VERSION,
            true
        );
        
        // Localize script
        wp_localize_script(
            'aitg-admin-script',
            'aitgData',
            array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce' => wp_create_nonce( 'aitg_nonce' ),
                'postId' => get_the_ID(),
                'strings' => array(
                    'generating' => __( 'Generating image...', 'ai-thumbnail-generator' ),
                    'error' => __( 'An error occurred. Please try again.', 'ai-thumbnail-generator' ),
                    'enterPrompt' => __( 'Please enter a prompt.', 'ai-thumbnail-generator' ),
                    'saving' => __( 'Saving image...', 'ai-thumbnail-generator' ),
                    'success' => __( 'Thumbnail set successfully!', 'ai-thumbnail-generator' ),
                )
            )
        );
    }
}

/**
 * Initialize the plugin
 */
function aitg_init() {
    return AI_Thumbnail_Generator::get_instance();
}

// Start the plugin
add_action( 'plugins_loaded', 'aitg_init' );
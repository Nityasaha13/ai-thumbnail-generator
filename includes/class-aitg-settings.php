<?php
/**
 * Settings class
 *
 * @package AI_Thumbnail_Generator
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * AITG Settings class
 */
class AITG_Settings {
    
    /**
     * Instance of this class
     *
     * @var object
     */
    private static $instance = null;
    
    /**
     * Get instance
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
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }
    
    /**
     * Add settings page under Media menu
     */
    public function add_settings_page() {
        add_media_page(
            __( 'AI Thumbnail Settings', 'ai-thumbnail-generator' ),
            __( 'AI Thumbnail', 'ai-thumbnail-generator' ),
            'manage_options',
            'ai-thumbnail-generator',
            array( $this, 'render_settings_page' )
        );
    }
    
    /**
     * Register plugin settings
     */
    public function register_settings() {
        // Register setting
        register_setting(
            'aitg_settings_group',
            'aitg_enabled_post_types',
            array(
                'type' => 'array',
                'sanitize_callback' => array( $this, 'sanitize_post_types' ),
                'default' => array( 'post' )
            )
        );
        
        // Add settings section
        add_settings_section(
            'aitg_main_section',
            __( 'General Settings', 'ai-thumbnail-generator' ),
            array( $this, 'render_section_description' ),
            'ai-thumbnail-generator'
        );
        
        // Add post types field
        add_settings_field(
            'aitg_enabled_post_types',
            __( 'Enabled Post Types', 'ai-thumbnail-generator' ),
            array( $this, 'render_post_types_field' ),
            'ai-thumbnail-generator',
            'aitg_main_section'
        );
    }
    
    /**
     * Sanitize post types array
     *
     * @param array $input Input array
     * @return array Sanitized array
     */
    public function sanitize_post_types( $input ) {
        if ( ! is_array( $input ) ) {
            return array( 'post' );
        }
        
        $sanitized = array();
        foreach ( $input as $post_type ) {
            $post_type = sanitize_key( $post_type );
            if ( post_type_exists( $post_type ) ) {
                $sanitized[] = $post_type;
            }
        }
        
        return ! empty( $sanitized ) ? $sanitized : array( 'post' );
    }
    
    /**
     * Render section description
     */
    public function render_section_description() {
        echo '<p>' . esc_html__( 'Configure AI Thumbnail Generator settings.', 'ai-thumbnail-generator' ) . '</p>';
    }
    
    /**
     * Render post types field
     */
    public function render_post_types_field() {
        $enabled_post_types = get_option( 'aitg_enabled_post_types', array( 'post' ) );
        $post_types = get_post_types( array( 'public' => true ), 'objects' );
        
        echo '<fieldset>';
        foreach ( $post_types as $post_type ) {
            if ( in_array( $post_type->name, array( 'attachment' ) ) ) {
                continue;
            }
            
            $checked = in_array( $post_type->name, $enabled_post_types ) ? 'checked="checked"' : '';
            ?>
            <label>
                <input type="checkbox" 
                       name="aitg_enabled_post_types[]" 
                       value="<?php echo esc_attr( $post_type->name ); ?>" 
                       <?php echo $checked; ?> />
                <?php echo esc_html( $post_type->label ); ?>
            </label><br>
            <?php
        }
        echo '</fieldset>';
        echo '<p class="description">' . esc_html__( 'Select post types where AI Thumbnail Generator should be available.', 'ai-thumbnail-generator' ) . '</p>';
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        
        // Show success message if settings saved
        if ( isset( $_GET['settings-updated'] ) ) {
            add_settings_error(
                'aitg_messages',
                'aitg_message',
                __( 'Settings saved successfully.', 'ai-thumbnail-generator' ),
                'updated'
            );
        }
        
        settings_errors( 'aitg_messages' );
        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields( 'aitg_settings_group' );
                do_settings_sections( 'ai-thumbnail-generator' );
                submit_button( __( 'Save Settings', 'ai-thumbnail-generator' ) );
                ?>
            </form>
        </div>
        <?php
    }
}
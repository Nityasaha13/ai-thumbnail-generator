<?php
/**
 * Post Save Handler
 * Handles saving pending AI thumbnail data when post is saved
 *
 * @package AI_Thumbnail_Generator
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * AITG Post Save Handler class
 */
class AITG_Post_Save_Handler {
    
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
        add_action( 'save_post', array( $this, 'handle_pending_thumbnail_save' ), 10, 3 );
    }
    
    /**
     * Handle saving pending AI thumbnail when post is saved
     *
     * @param int $post_id Post ID
     * @param WP_Post $post Post object
     * @param bool $update Whether this is an existing post being updated
     */
    public function handle_pending_thumbnail_save( $post_id, $post, $update ) {
        // Check if this is an autosave
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        
        // Verify nonce
        if ( ! isset( $_POST['aitg_meta_box_nonce'] ) || 
             ! wp_verify_nonce( $_POST['aitg_meta_box_nonce'], 'aitg_meta_box' ) ) {
            return;
        }
        
        // Check user permissions
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        
        // Check if post type is enabled
        $enabled_post_types = get_option( 'aitg_enabled_post_types', array( 'post' ) );
        if ( ! in_array( $post->post_type, $enabled_post_types ) ) {
            return;
        }
        
        // Check if we have pending data
        $pending_image_data = isset( $_POST['aitg_pending_image_data'] ) ? $_POST['aitg_pending_image_data'] : '';
        $pending_prompt = isset( $_POST['aitg_pending_prompt'] ) ? sanitize_text_field( $_POST['aitg_pending_prompt'] ) : '';
        
        if ( empty( $pending_image_data ) || empty( $pending_prompt ) ) {
            return;
        }
        
        // Save pending data to post meta (will be processed by AJAX class)
        $pending_data = array(
            'image_data' => $pending_image_data,
            'prompt' => $pending_prompt,
            'timestamp' => time()
        );
        
        update_post_meta( $post_id, '_aitg_thumbnail_pending', $pending_data );
    }
}
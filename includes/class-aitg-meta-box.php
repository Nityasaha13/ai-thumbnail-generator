<?php
/**
 * Meta Box class
 *
 * @package AI_Thumbnail_Generator
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * AITG Meta Box class
 */
class AITG_Meta_Box {
    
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
        add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
        
        // Frontend filters - only apply on frontend
        if ( ! is_admin() ) {
            add_filter( 'post_thumbnail_id', array( $this, 'filter_thumbnail_id' ), 10, 2 );
            add_filter( 'get_post_metadata', array( $this, 'filter_thumbnail_id_meta' ), 10, 4 );
        }
    }
    
    /**
     * Add meta box to enabled post types
     */
    public function add_meta_box() {
        $enabled_post_types = get_option( 'aitg_enabled_post_types', array( 'post' ) );
        
        foreach ( $enabled_post_types as $post_type ) {
            add_meta_box(
                'aitg_meta_box',
                __( 'AI Thumbnail Generator', 'ai-thumbnail-generator' ),
                array( $this, 'render_meta_box' ),
                $post_type,
                'side',
                'default'
            );
        }
    }
    
    /**
     * Filter to use AI thumbnail instead of featured image on frontend
     *
     * @param int $thumbnail_id Post thumbnail ID
     * @param int|WP_Post $post Post ID or post object
     * @return int Modified thumbnail ID
     */
    public function filter_thumbnail_id( $thumbnail_id, $post ) {
        $post_id = is_object( $post ) ? $post->ID : $post;
        
        // Get AI thumbnail ID
        $ai_thumbnail_id = get_post_meta( $post_id, '_aitg_thumbnail_id', true );
        
        // If AI thumbnail exists, use it instead
        if ( $ai_thumbnail_id ) {
            return $ai_thumbnail_id;
        }
        
        return $thumbnail_id;
    }
    
    /**
     * Filter get_post_metadata to return AI thumbnail for _thumbnail_id on frontend
     *
     * @param mixed $value The value to return
     * @param int $object_id Post ID
     * @param string $meta_key Meta key
     * @param bool $single Whether to return a single value
     * @return mixed
     */
    public function filter_thumbnail_id_meta( $value, $object_id, $meta_key, $single ) {
        // Only filter _thumbnail_id requests
        if ( $meta_key !== '_thumbnail_id' ) {
            return $value;
        }
        
        // Get AI thumbnail ID
        $ai_thumbnail_id = get_post_meta( $object_id, '_aitg_thumbnail_id', true );
        
        if ( $ai_thumbnail_id ) {
            return $single ? $ai_thumbnail_id : array( $ai_thumbnail_id );
        }
        
        return $value;
    }
    
    /**
     * Render meta box content
     *
     * @param WP_Post $post Current post object
     */
    public function render_meta_box( $post ) {
        // Add nonce for verification
        wp_nonce_field( 'aitg_meta_box', 'aitg_meta_box_nonce' );
        
        // Get existing AI thumbnail
        $ai_thumbnail_id = get_post_meta( $post->ID, '_aitg_thumbnail_id', true );
        $ai_thumbnail_prompt = get_post_meta( $post->ID, '_aitg_thumbnail_prompt', true );
        
        // Check for pending thumbnail data
        $pending_data = get_post_meta( $post->ID, '_aitg_thumbnail_pending', true );
        $has_pending = ! empty( $pending_data ) && is_array( $pending_data );
        
        ?>
        <div class="aitg-meta-box">
            
            <!-- Hidden field to store pending image data -->
            <input type="hidden" id="aitg-pending-image-data" name="aitg_pending_image_data" value="">
            <input type="hidden" id="aitg-pending-prompt" name="aitg_pending_prompt" value="">
            
            <!-- AI Thumbnail Preview Container -->
            <div id="aitg-thumbnail-container" class="aitg-thumbnail-container">
                <?php if ( $has_pending ) : ?>
                    <!-- Show pending thumbnail -->
                    <div class="aitg-thumbnail-preview aitg-pending">
                        <img src="<?php echo esc_attr( $pending_data['image_data'] ); ?>" alt="<?php esc_attr_e( 'Pending AI thumbnail', 'ai-thumbnail-generator' ); ?>" class="aitg-preview-img">
                        <div class="aitg-pending-badge">
                            <span class="dashicons dashicons-clock"></span>
                            <?php esc_html_e( 'Pending - Save post to finalize', 'ai-thumbnail-generator' ); ?>
                        </div>
                        <div class="aitg-thumbnail-actions">
                            <button type="button" class="button button-secondary aitg-edit-btn" id="aitg-edit-btn">
                                <span class="dashicons dashicons-edit"></span>
                                <?php esc_html_e( 'Regenerate', 'ai-thumbnail-generator' ); ?>
                            </button>
                            <button type="button" class="button aitg-remove-btn" id="aitg-remove-pending-btn">
                                <span class="dashicons dashicons-no"></span>
                                <?php esc_html_e( 'Discard', 'ai-thumbnail-generator' ); ?>
                            </button>
                        </div>
                        <?php if ( ! empty( $pending_data['prompt'] ) ) : ?>
                            <p class="aitg-prompt-info">
                                <small><strong><?php esc_html_e( 'Prompt:', 'ai-thumbnail-generator' ); ?></strong> <?php echo esc_html( $pending_data['prompt'] ); ?></small>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php elseif ( $ai_thumbnail_id ) : ?>
                    <!-- Show saved thumbnail -->
                    <div class="aitg-thumbnail-preview">
                        <?php echo wp_get_attachment_image( $ai_thumbnail_id, 'medium', false, array( 'class' => 'aitg-preview-img' ) ); ?>
                        <div class="aitg-thumbnail-actions">
                            <button type="button" class="button button-secondary aitg-edit-btn" id="aitg-edit-btn">
                                <span class="dashicons dashicons-edit"></span>
                                <?php esc_html_e( 'Regenerate', 'ai-thumbnail-generator' ); ?>
                            </button>
                            <button type="button" class="button aitg-remove-btn" id="aitg-remove-btn">
                                <span class="dashicons dashicons-no"></span>
                                <?php esc_html_e( 'Remove', 'ai-thumbnail-generator' ); ?>
                            </button>
                        </div>
                        <?php if ( $ai_thumbnail_prompt ) : ?>
                            <p class="aitg-prompt-info">
                                <small><strong><?php esc_html_e( 'Prompt:', 'ai-thumbnail-generator' ); ?></strong> <?php echo esc_html( $ai_thumbnail_prompt ); ?></small>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php else : ?>
                    <!-- Show generate button -->
                    <div class="aitg-no-thumbnail">
                        <button type="button" class="button button-secondary aitg-generate-btn" id="aitg-generate-btn">
                            <span class="dashicons dashicons-art"></span>
                            <?php esc_html_e( 'Generate AI Thumbnail', 'ai-thumbnail-generator' ); ?>
                        </button>
                    </div>
                <?php endif; ?>
            </div>
            
            <p class="description" style="margin-top: 10px;">
                <?php esc_html_e( 'This AI thumbnail will be displayed instead of the featured image on your site.', 'ai-thumbnail-generator' ); ?>
            </p>
            
            <?php if ( has_post_thumbnail( $post->ID ) ) : ?>
                <p class="description" style="margin-top: 5px; color: #666;">
                    <span class="dashicons dashicons-info" style="font-size: 16px; width: 16px; height: 16px;"></span>
                    <?php esc_html_e( 'Note: You have a featured image set. The AI thumbnail will override it on the frontend.', 'ai-thumbnail-generator' ); ?>
                </p>
            <?php endif; ?>
        </div>
        
        <!-- Modal -->
        <div id="aitg-modal" class="aitg-modal" style="display: none;">
            <div class="aitg-modal-content">
                <div class="aitg-modal-header">
                    <h2><?php esc_html_e( 'Generate AI Thumbnail', 'ai-thumbnail-generator' ); ?></h2>
                    <span class="aitg-close">&times;</span>
                </div>
                
                <div class="aitg-modal-body">
                    <!-- Prompt Input Section -->
                    <div class="aitg-prompt-section">
                        <label for="aitg-prompt">
                            <?php esc_html_e( 'Enter your image description:', 'ai-thumbnail-generator' ); ?>
                        </label>
                        <textarea 
                            id="aitg-prompt" 
                            class="aitg-prompt-input" 
                            rows="4" 
                            placeholder="<?php esc_attr_e( 'E.g., A beautiful sunset over mountains with vibrant colors...', 'ai-thumbnail-generator' ); ?>"
                        ><?php echo $has_pending ? esc_textarea( $pending_data['prompt'] ) : esc_textarea( $ai_thumbnail_prompt ); ?></textarea>
                        
                        <div class="aitg-actions">
                            <button type="button" class="button button-primary" id="aitg-generate-image-btn">
                                <?php esc_html_e( 'Generate Image', 'ai-thumbnail-generator' ); ?>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Loading Section -->
                    <div class="aitg-loading" style="display: none;">
                        <div class="aitg-spinner"></div>
                        <p><?php esc_html_e( 'Generating your image...', 'ai-thumbnail-generator' ); ?></p>
                    </div>
                    
                    <!-- Preview Section -->
                    <div class="aitg-preview-section" style="display: none;">
                        <div class="aitg-image-preview">
                            <img id="aitg-preview-image" src="" alt="<?php esc_attr_e( 'Generated preview', 'ai-thumbnail-generator' ); ?>">
                        </div>
                        
                        <!-- Prompt Editor in Preview -->
                        <div class="aitg-prompt-editor">
                            <label for="aitg-prompt-edit">
                                <?php esc_html_e( 'Edit prompt and regenerate:', 'ai-thumbnail-generator' ); ?>
                            </label>
                            <textarea 
                                id="aitg-prompt-edit" 
                                class="aitg-prompt-input" 
                                rows="3"
                            ></textarea>
                        </div>
                        
                        <div class="aitg-preview-actions">
                            <button type="button" class="button" id="aitg-regenerate-btn">
                                <span class="dashicons dashicons-update"></span>
                                <?php esc_html_e( 'Regenerate', 'ai-thumbnail-generator' ); ?>
                            </button>
                            <button type="button" class="button button-primary" id="aitg-set-thumbnail-btn">
                                <span class="dashicons dashicons-yes"></span>
                                <?php esc_html_e( 'Set as Thumbnail', 'ai-thumbnail-generator' ); ?>
                            </button>
                        </div>
                        
                        <p class="description" style="margin-top: 15px; text-align: center; color: #666;">
                            <?php esc_html_e( 'Remember to save your post to finalize the AI thumbnail.', 'ai-thumbnail-generator' ); ?>
                        </p>
                    </div>
                    
                    <!-- Error Section -->
                    <div class="aitg-error-section" style="display: none;">
                        <div class="notice notice-error">
                            <p id="aitg-error-message"></p>
                        </div>
                        <button type="button" class="button" id="aitg-retry-btn">
                            <?php esc_html_e( 'Try Again', 'ai-thumbnail-generator' ); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <script type="text/javascript">
            // Pre-populate hidden fields if there's pending data
            <?php if ( $has_pending ) : ?>
            jQuery(document).ready(function($) {
                $('#aitg-pending-image-data').val(<?php echo wp_json_encode( $pending_data['image_data'] ); ?>);
                $('#aitg-pending-prompt').val(<?php echo wp_json_encode( $pending_data['prompt'] ); ?>);
            });
            <?php endif; ?>
        </script>
        <?php
    }
}
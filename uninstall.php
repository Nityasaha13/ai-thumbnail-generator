<?php
/**
 * Uninstall script
 *
 * Runs when the plugin is uninstalled (deleted)
 *
 * @package AI_Thumbnail_Generator
 */

// Exit if uninstall not called from WordPress
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

/**
 * Delete plugin options
 */
function aitg_uninstall() {
    // Delete plugin options
    delete_option( 'aitg_enabled_post_types' );
    
    // For multisite
    if ( is_multisite() ) {
        global $wpdb;
        
        $blog_ids = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs}" );
        
        foreach ( $blog_ids as $blog_id ) {
            switch_to_blog( $blog_id );
            
            delete_option( 'aitg_enabled_post_types' );
            
            restore_current_blog();
        }
    }
}

// Run uninstall
aitg_uninstall();
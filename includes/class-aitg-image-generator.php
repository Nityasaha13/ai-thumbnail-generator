<?php
/**
 * Image Generator class
 *
 * @package AI_Thumbnail_Generator
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * AITG Image Generator class
 */
class AITG_Image_Generator {
    
    /**
     * Generate image from prompt using Pollinations API
     *
     * @param string $prompt Text prompt for image generation
     * @return array|WP_Error Array with image data on success, WP_Error on failure
     */
    public function generate( $prompt ) {
        // Clean and prepare the prompt
        $prompt = sanitize_text_field( $prompt );

        // URL encode prompt
        $encoded_prompt = urlencode( $prompt );

        // Base API URL
        $base_url = 'https://gen.pollinations.ai/image/' . $encoded_prompt;

        // Add query parameters
        $api_url = add_query_arg(
            array(
                'model'   => 'flux',   
                'quality' => 'high',  
                // 'enhance' => 'true',
                'safe'    => 'true',
                // 'aspectRatio' => '16:9',
                'width'   => '600',
                'height'  => '400',
            ),
            $base_url
        );

        $args = array(
            'timeout' => 60,
            'headers' => array(
                'Authorization' => 'Bearer sk_dOfvjITq4EKKz41f6frLCmmNcyOxS0pd',
            ),
        );

        $response = wp_remote_get( $api_url, $args );

        // print_r($response);
        // die;

        // Check for errors
        if ( is_wp_error( $response ) ) {
            return new WP_Error(
                'api_error',
                sprintf(
                    __( 'Failed to generate image: %s', 'ai-thumbnail-generator' ),
                    $response->get_error_message()
                )
            );
        }
        
        $response_code = wp_remote_retrieve_response_code( $response );
        
        if ( $response_code !== 200 ) {
            $error_body = wp_remote_retrieve_body( $response );
            return new WP_Error(
                'api_error',
                sprintf(
                    __( 'API returned error code %d: %s', 'ai-thumbnail-generator' ),
                    $response_code,
                    ! empty( $error_body ) ? substr( $error_body, 0, 200 ) : 'Unknown error'
                )
            );
        }
        
        // Get the image data
        $image_data = wp_remote_retrieve_body( $response );
        
        if ( empty( $image_data ) ) {
            return new WP_Error(
                'empty_response',
                __( 'Received empty image data from API.', 'ai-thumbnail-generator' )
            );
        }
        
        // Get content type
        $mime_type = wp_remote_retrieve_header( $response, 'content-type' );
        if ( empty( $mime_type ) || ! in_array( $mime_type, array( 'image/jpeg', 'image/png', 'image/webp' ) ) ) {
            $mime_type = 'image/png';
        }
        
        // Convert to base64 for frontend display
        $base64_image = base64_encode( $image_data );
        
        return array(
            'image_url' => $api_url,
            'image_data' => 'data:' . $mime_type . ';base64,' . $base64_image
        );
    }
}
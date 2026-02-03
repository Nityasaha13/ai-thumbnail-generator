/**
 * AI Thumbnail Generator - Admin Script
 *
 * @package AI_Thumbnail_Generator
 */

(function($) {
    'use strict';

    /**
     * AI Thumbnail Generator Admin JS
     */
    const AITGAdmin = {
        
        /**
         * Current prompt
         */
        currentPrompt: '',
        
        /**
         * Current image data
         */
        currentImageData: '',
        
        /**
         * Initialize
         */
        init: function() {
            this.bindEvents();
            this.checkPendingData();
        },
        
        /**
         * Check if there's pending data on page load
         */
        checkPendingData: function() {
            const pendingData = $('#aitg-pending-image-data').val();
            const pendingPrompt = $('#aitg-pending-prompt').val();
            
            if (pendingData && pendingPrompt) {
                this.currentImageData = pendingData;
                this.currentPrompt = pendingPrompt;
            }
        },
        
        /**
         * Bind event handlers
         */
        bindEvents: function() {
            const self = this;
            
            // Open modal for new generation
            $(document).on('click', '#aitg-generate-btn', function(e) {
                e.preventDefault();
                self.openModal();
            });
            
            // Open modal for editing/regenerating
            $(document).on('click', '#aitg-edit-btn', function(e) {
                e.preventDefault();
                self.openModal();
            });
            
            // Remove saved AI thumbnail
            $(document).on('click', '#aitg-remove-btn', function(e) {
                e.preventDefault();
                self.removeSavedThumbnail();
            });
            
            // Discard pending thumbnail
            $(document).on('click', '#aitg-remove-pending-btn', function(e) {
                e.preventDefault();
                self.discardPendingThumbnail();
            });
            
            // Close modal
            $(document).on('click', '.aitg-close', function() {
                self.closeModal();
            });
            
            // Close on outside click
            $(document).on('click', '#aitg-modal', function(e) {
                if (e.target.id === 'aitg-modal') {
                    self.closeModal();
                }
            });
            
            // Close on ESC key
            $(document).on('keydown', function(e) {
                if (e.key === 'Escape' && $('#aitg-modal').is(':visible')) {
                    self.closeModal();
                }
            });
            
            // Generate image
            $(document).on('click', '#aitg-generate-image-btn', function(e) {
                e.preventDefault();
                self.generateImage();
            });
            
            // Regenerate image
            $(document).on('click', '#aitg-regenerate-btn', function(e) {
                e.preventDefault();
                self.regenerateImage();
            });
            
            // Set as thumbnail (store temporarily)
            $(document).on('click', '#aitg-set-thumbnail-btn', function(e) {
                e.preventDefault();
                self.setThumbnailTemporarily();
            });
            
            // Retry after error
            $(document).on('click', '#aitg-retry-btn', function(e) {
                e.preventDefault();
                self.resetToPrompt();
            });
            
            // Enter key in initial prompt textarea
            $(document).on('keydown', '#aitg-prompt', function(e) {
                if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
                    e.preventDefault();
                    self.generateImage();
                }
            });
            
            // Enter key in edit prompt textarea
            $(document).on('keydown', '#aitg-prompt-edit', function(e) {
                if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
                    e.preventDefault();
                    self.regenerateImage();
                }
            });
            
            // Hook into post save to store pending data
            $(document).on('click', '#publish, #save-post', function(e) {
                self.storePendingDataForSave();
            });
            
            // For Gutenberg editor
            if (typeof wp !== 'undefined' && wp.data && wp.data.subscribe) {
                let wasSaving = false;
                wp.data.subscribe(function() {
                    const isSaving = wp.data.select('core/editor').isSavingPost();
                    if (isSaving && !wasSaving) {
                        self.storePendingDataForSave();
                    }
                    wasSaving = isSaving;
                });
            }
        },
        
        /**
         * Open modal
         */
        openModal: function() {
            $('#aitg-modal').fadeIn(200);
            $('#aitg-prompt').focus();
            this.resetToPrompt();
        },
        
        /**
         * Close modal
         */
        closeModal: function() {
            $('#aitg-modal').fadeOut(200);
            this.resetModal();
        },
        
        /**
         * Reset modal to initial state
         */
        resetModal: function() {
            this.hideAllSections();
            $('.aitg-prompt-section').show();
        },
        
        /**
         * Reset to prompt section
         */
        resetToPrompt: function() {
            this.hideAllSections();
            $('.aitg-prompt-section').show();
            $('#aitg-prompt').focus();
        },
        
        /**
         * Hide all sections
         */
        hideAllSections: function() {
            $('.aitg-prompt-section, .aitg-loading, .aitg-preview-section, .aitg-error-section').hide();
        },
        
        /**
         * Show loading state
         */
        showLoading: function() {
            this.hideAllSections();
            $('.aitg-loading').show();
        },
        
        /**
         * Show preview
         */
        showPreview: function(imageData) {
            this.hideAllSections();
            $('#aitg-preview-image').attr('src', imageData);
            $('#aitg-prompt-edit').val(this.currentPrompt);
            $('.aitg-preview-section').show();
            setTimeout(function() {
                $('#aitg-prompt-edit').focus();
            }, 100);
        },
        
        /**
         * Show error
         */
        showError: function(message) {
            this.hideAllSections();
            $('#aitg-error-message').text(message);
            $('.aitg-error-section').show();
        },
        
        /**
         * Generate image
         */
        generateImage: function() {
            const self = this;
            const prompt = $('#aitg-prompt').val().trim();
            
            if (!prompt) {
                alert(aitgData.strings.enterPrompt);
                $('#aitg-prompt').focus();
                return;
            }
            
            this.currentPrompt = prompt;
            this.showLoading();
            
            $.ajax({
                url: aitgData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'aitg_generate_image',
                    nonce: aitgData.nonce,
                    prompt: prompt
                },
                success: function(response) {
                    if (response.success) {
                        self.currentImageData = response.data.image_data;
                        self.showPreview(response.data.image_data);
                    } else {
                        self.showError(response.data.message || aitgData.strings.error);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    self.showError(aitgData.strings.error);
                }
            });
        },
        
        /**
         * Regenerate image with edited prompt
         */
        regenerateImage: function() {
            const self = this;
            const editedPrompt = $('#aitg-prompt-edit').val().trim();
            
            if (!editedPrompt) {
                alert(aitgData.strings.enterPrompt);
                $('#aitg-prompt-edit').focus();
                return;
            }
            
            this.currentPrompt = editedPrompt;
            this.showLoading();
            
            $.ajax({
                url: aitgData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'aitg_generate_image',
                    nonce: aitgData.nonce,
                    prompt: editedPrompt
                },
                success: function(response) {
                    if (response.success) {
                        self.currentImageData = response.data.image_data;
                        self.showPreview(response.data.image_data);
                    } else {
                        self.showError(response.data.message || aitgData.strings.error);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    self.showError(aitgData.strings.error);
                }
            });
        },
        
        /**
         * Set thumbnail temporarily (not saved until post save)
         */
        setThumbnailTemporarily: function() {
            const self = this;
            
            if (!this.currentImageData) {
                alert(aitgData.strings.error);
                return;
            }
            
            // Store in hidden fields
            $('#aitg-pending-image-data').val(this.currentImageData);
            $('#aitg-pending-prompt').val(this.currentPrompt);
            
            // Update the container to show pending state
            this.updateThumbnailContainerPending(this.currentImageData, this.currentPrompt);
            
            // Show success message
            this.showSuccessNotice(aitgData.strings.thumbnailSet);
            
            // Close modal after brief delay
            setTimeout(function() {
                self.closeModal();
            }, 1000);
        },
        
        /**
         * Store pending data when post is being saved
         */
        storePendingDataForSave: function() {
            const imageData = $('#aitg-pending-image-data').val();
            const prompt = $('#aitg-pending-prompt').val();
            
            if (imageData && prompt) {
                // Data will be handled by WordPress save_post hook
                // The hidden fields are already part of the form
                console.log('AITG: Pending thumbnail will be saved with post');
            }
        },
        
        /**
         * Remove saved AI thumbnail (from already saved post)
         */
        removeSavedThumbnail: function() {
            const self = this;
            
            if (!confirm(aitgData.strings.confirmRemove || 'Are you sure you want to remove the AI thumbnail?')) {
                return;
            }
            
            const $removeBtn = $('#aitg-remove-btn');
            $removeBtn.prop('disabled', true);
            
            $.ajax({
                url: aitgData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'aitg_remove_thumbnail',
                    nonce: aitgData.nonce,
                    post_id: aitgData.postId
                },
                success: function(response) {
                    if (response.success) {
                        self.resetThumbnailContainer();
                        self.currentImageData = '';
                        self.currentPrompt = '';
                        $('#aitg-pending-image-data').val('');
                        $('#aitg-pending-prompt').val('');
                    } else {
                        $removeBtn.prop('disabled', false);
                        alert(response.data.message || aitgData.strings.error);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    $removeBtn.prop('disabled', false);
                    alert(aitgData.strings.error);
                }
            });
        },
        
        /**
         * Discard pending thumbnail (before post save)
         */
        discardPendingThumbnail: function() {
            if (!confirm(aitgData.strings.confirmDiscard || 'Discard this pending thumbnail?')) {
                return;
            }
            
            // Clear hidden fields
            $('#aitg-pending-image-data').val('');
            $('#aitg-pending-prompt').val('');
            
            // Clear current data
            this.currentImageData = '';
            this.currentPrompt = '';
            
            // Reset container
            this.resetThumbnailContainer();
        },
        
        /**
         * Update thumbnail container with pending image
         */
        updateThumbnailContainerPending: function(imageData, prompt) {
            const containerHtml = `
                <div class="aitg-thumbnail-preview aitg-pending">
                    <img src="${this.escapeHtml(imageData)}" alt="${aitgData.strings.pendingAlt}" class="aitg-preview-img">
                    <div class="aitg-pending-badge">
                        <span class="dashicons dashicons-clock"></span>
                        ${aitgData.strings.pendingBadge}
                    </div>
                    <div class="aitg-thumbnail-actions">
                        <button type="button" class="button button-secondary aitg-edit-btn" id="aitg-edit-btn">
                            <span class="dashicons dashicons-edit"></span>
                            ${aitgData.strings.regenerate}
                        </button>
                        <button type="button" class="button aitg-remove-btn" id="aitg-remove-pending-btn">
                            <span class="dashicons dashicons-no"></span>
                            ${aitgData.strings.discard}
                        </button>
                    </div>
                    <p class="aitg-prompt-info">
                        <small><strong>${aitgData.strings.prompt}:</strong> ${this.escapeHtml(prompt)}</small>
                    </p>
                </div>
            `;
            
            $('#aitg-thumbnail-container').html(containerHtml);
        },
        
        /**
         * Reset thumbnail container to no thumbnail state
         */
        resetThumbnailContainer: function() {
            const containerHtml = `
                <div class="aitg-no-thumbnail">
                    <button type="button" class="button button-secondary aitg-generate-btn" id="aitg-generate-btn">
                        <span class="dashicons dashicons-art"></span>
                        ${aitgData.strings.generateBtn}
                    </button>
                </div>
            `;
            
            $('#aitg-thumbnail-container').html(containerHtml);
        },
        
        /**
         * Show success notice
         */
        showSuccessNotice: function(message) {
            const $notice = $('<div class="notice notice-success is-dismissible"><p>' + message + '</p></div>');
            $('.aitg-preview-section').prepend($notice);
            
            setTimeout(function() {
                $notice.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 3000);
        },
        
        /**
         * Escape HTML for safe display
         */
        escapeHtml: function(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
        }
    };
    
    /**
     * Initialize on document ready
     */
    $(document).ready(function() {
        AITGAdmin.init();
    });

})(jQuery);
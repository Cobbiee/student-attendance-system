/**
 * SAMS Modal Component
 * Accessible modal dialog with focus trapping, keyboard navigation, and animations
 * Version: 1.0.0
 */

class SAMSModal {
    constructor(options = {}) {
        this.options = {
            title: options.title || 'Modal',
            content: options.content || '',
            size: options.size || 'medium', // small, medium, large, fullscreen
            closeOnBackdrop: options.closeOnBackdrop !== false,
            closeOnEscape: options.closeOnEscape !== false,
            showCloseButton: options.showCloseButton !== false,
            buttons: options.buttons || [],
            onOpen: options.onOpen || null,
            onClose: options.onClose || null,
            className: options.className || ''
        };

        this.modal = null;
        this.backdrop = null;
        this.focusedElementBeforeModal = null;
        this.isOpen = false;
    }

    /**
     * Create modal HTML structure
     */
    createModal() {
        // Create backdrop
        this.backdrop = document.createElement('div');
        this.backdrop.className = 'modal-backdrop';
        this.backdrop.setAttribute('aria-hidden', 'true');

        // Create modal container
        this.modal = document.createElement('div');
        this.modal.className = `modal modal-${this.options.size}`;
        if (this.options.className) {
            this.modal.className += ` ${this.options.className}`;
        }
        this.modal.setAttribute('role', 'dialog');
        this.modal.setAttribute('aria-modal', 'true');
        this.modal.setAttribute('aria-labelledby', 'modal-title');
        this.modal.setAttribute('aria-describedby', 'modal-content');

        // Create modal dialog
        const modalDialog = document.createElement('div');
        modalDialog.className = 'modal-dialog';

        // Create modal content
        const modalContent = document.createElement('div');
        modalContent.className = 'modal-content';

        // Create modal header
        const modalHeader = document.createElement('div');
        modalHeader.className = 'modal-header';

        const modalTitle = document.createElement('h2');
        modalTitle.className = 'modal-title';
        modalTitle.id = 'modal-title';
        modalTitle.textContent = this.options.title;

        if (this.options.showCloseButton) {
            const closeButton = document.createElement('button');
            closeButton.className = 'modal-close';
            closeButton.setAttribute('type', 'button');
            closeButton.setAttribute('aria-label', 'Close modal');
            closeButton.innerHTML = '&times;';
            closeButton.addEventListener('click', () => this.close());
            modalHeader.appendChild(modalTitle);
            modalHeader.appendChild(closeButton);
        } else {
            modalHeader.appendChild(modalTitle);
        }

        // Create modal body
        const modalBody = document.createElement('div');
        modalBody.className = 'modal-body';
        modalBody.id = 'modal-content';

        if (typeof this.options.content === 'string') {
            modalBody.innerHTML = this.options.content;
        } else if (this.options.content instanceof HTMLElement) {
            modalBody.appendChild(this.options.content);
        }

        // Create modal footer (if buttons provided)
        let modalFooter = null;
        if (this.options.buttons.length > 0) {
            modalFooter = document.createElement('div');
            modalFooter.className = 'modal-footer';

            this.options.buttons.forEach((buttonConfig, index) => {
                const button = document.createElement('button');
                button.className = `btn ${buttonConfig.className || 'btn-secondary'}`;
                button.textContent = buttonConfig.text;
                button.setAttribute('type', 'button');

                if (buttonConfig.onClick) {
                    button.addEventListener('click', (e) => {
                        buttonConfig.onClick(e, this);
                    });
                }

                // Auto-focus first primary button
                if (index === 0 && buttonConfig.className && buttonConfig.className.includes('btn-primary')) {
                    button.setAttribute('data-autofocus', 'true');
                }

                modalFooter.appendChild(button);
            });
        }

        // Assemble modal structure
        modalContent.appendChild(modalHeader);
        modalContent.appendChild(modalBody);
        if (modalFooter) {
            modalContent.appendChild(modalFooter);
        }

        modalDialog.appendChild(modalContent);
        this.modal.appendChild(modalDialog);

        return { modal: this.modal, backdrop: this.backdrop };
    }

    /**
     * Open the modal
     */
    open() {
        if (this.isOpen) return;

        // Store the currently focused element
        this.focusedElementBeforeModal = document.activeElement;

        // Create modal if not exists
        if (!this.modal) {
            this.createModal();
        }

        // Add to DOM
        document.body.appendChild(this.backdrop);
        document.body.appendChild(this.modal);

        // Prevent body scroll
        document.body.style.overflow = 'hidden';

        // Trigger animations
        requestAnimationFrame(() => {
            this.backdrop.classList.add('modal-backdrop-show');
            this.modal.classList.add('modal-show');
        });

        // Set up event listeners
        this.setupEventListeners();

        // Focus management
        this.setupFocusTrap();

        // Focus the first focusable element or autofocus button
        setTimeout(() => {
            const autofocusElement = this.modal.querySelector('[data-autofocus]');
            if (autofocusElement) {
                autofocusElement.focus();
            } else {
                const firstFocusable = this.getFocusableElements()[0];
                if (firstFocusable) {
                    firstFocusable.focus();
                }
            }
        }, 50);

        this.isOpen = true;

        // Call onOpen callback
        if (this.options.onOpen) {
            this.options.onOpen(this);
        }
    }

    /**
     * Close the modal
     */
    close() {
        if (!this.isOpen) return;

        // Remove show classes for animation
        this.backdrop.classList.remove('modal-backdrop-show');
        this.modal.classList.remove('modal-show');

        // Wait for animation to complete
        setTimeout(() => {
            if (this.backdrop && this.backdrop.parentNode) {
                this.backdrop.parentNode.removeChild(this.backdrop);
            }
            if (this.modal && this.modal.parentNode) {
                this.modal.parentNode.removeChild(this.modal);
            }

            // Restore body scroll
            document.body.style.overflow = '';

            // Restore focus
            if (this.focusedElementBeforeModal) {
                this.focusedElementBeforeModal.focus();
            }

            this.isOpen = false;

            // Call onClose callback
            if (this.options.onClose) {
                this.options.onClose(this);
            }
        }, 300); // Match CSS transition duration
    }

    /**
     * Set up event listeners
     */
    setupEventListeners() {
        // Close on backdrop click
        if (this.options.closeOnBackdrop) {
            this.backdrop.addEventListener('click', () => this.close());
        }

        // Close on escape key
        if (this.options.closeOnEscape) {
            this.escapeHandler = (e) => {
                if (e.key === 'Escape') {
                    this.close();
                }
            };
            document.addEventListener('keydown', this.escapeHandler);
        }
    }

    /**
     * Set up focus trap
     */
    setupFocusTrap() {
        this.focusTrapHandler = (e) => {
            if (e.key !== 'Tab') return;

            const focusableElements = this.getFocusableElements();
            const firstFocusable = focusableElements[0];
            const lastFocusable = focusableElements[focusableElements.length - 1];

            // If shift+tab on first element, focus last
            if (e.shiftKey && document.activeElement === firstFocusable) {
                e.preventDefault();
                lastFocusable.focus();
            }
            // If tab on last element, focus first
            else if (!e.shiftKey && document.activeElement === lastFocusable) {
                e.preventDefault();
                firstFocusable.focus();
            }
        };

        document.addEventListener('keydown', this.focusTrapHandler);
    }

    /**
     * Get all focusable elements in modal
     */
    getFocusableElements() {
        const focusableSelectors = [
            'a[href]',
            'button:not([disabled])',
            'textarea:not([disabled])',
            'input:not([disabled])',
            'select:not([disabled])',
            '[tabindex]:not([tabindex="-1"])'
        ];

        return Array.from(
            this.modal.querySelectorAll(focusableSelectors.join(','))
        );
    }

    /**
     * Update modal content
     */
    updateContent(content) {
        const modalBody = this.modal.querySelector('.modal-body');
        if (modalBody) {
            if (typeof content === 'string') {
                modalBody.innerHTML = content;
            } else if (content instanceof HTMLElement) {
                modalBody.innerHTML = '';
                modalBody.appendChild(content);
            }
        }
    }

    /**
     * Update modal title
     */
    updateTitle(title) {
        const modalTitle = this.modal.querySelector('.modal-title');
        if (modalTitle) {
            modalTitle.textContent = title;
        }
    }

    /**
     * Destroy modal and clean up
     */
    destroy() {
        if (this.isOpen) {
            this.close();
        }

        // Remove event listeners
        if (this.escapeHandler) {
            document.removeEventListener('keydown', this.escapeHandler);
        }
        if (this.focusTrapHandler) {
            document.removeEventListener('keydown', this.focusTrapHandler);
        }

        this.modal = null;
        this.backdrop = null;
    }
}

/**
 * Helper function to create and show a modal quickly
 */
function showModal(options) {
    const modal = new SAMSModal(options);
    modal.open();
    return modal;
}

/**
 * Confirmation dialog helper
 */
function confirmModal(options = {}) {
    return new Promise((resolve) => {
        const modal = new SAMSModal({
            title: options.title || 'Confirm Action',
            content: options.message || 'Are you sure?',
            size: options.size || 'small',
            buttons: [
                {
                    text: options.cancelText || 'Cancel',
                    className: 'btn btn-secondary',
                    onClick: () => {
                        modal.close();
                        resolve(false);
                    }
                },
                {
                    text: options.confirmText || 'Confirm',
                    className: options.confirmClass || 'btn btn-primary',
                    onClick: () => {
                        modal.close();
                        resolve(true);
                    }
                }
            ],
            onClose: () => resolve(false)
        });
        modal.open();
    });
}

/**
 * Alert dialog helper
 */
function alertModal(options = {}) {
    return new Promise((resolve) => {
        const modal = new SAMSModal({
            title: options.title || 'Alert',
            content: options.message || '',
            size: options.size || 'small',
            buttons: [
                {
                    text: options.buttonText || 'OK',
                    className: 'btn btn-primary',
                    onClick: () => {
                        modal.close();
                        resolve(true);
                    }
                }
            ]
        });
        modal.open();
    });
}

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { SAMSModal, showModal, confirmModal, alertModal };
}

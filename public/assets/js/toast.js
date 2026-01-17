/**
 * SAMS Toast Notification System
 * Queue-based toast notifications with auto-dismiss and animations
 * Version: 1.0.0
 */

class SAMSToast {
    constructor() {
        this.container = null;
        this.toasts = [];
        this.maxToasts = 5;
        this.defaultDuration = 5000; // 5 seconds
        this.positions = {
            'top-right': 'toast-container-top-right',
            'top-left': 'toast-container-top-left',
            'bottom-right': 'toast-container-bottom-right',
            'bottom-left': 'toast-container-bottom-left',
            'top-center': 'toast-container-top-center',
            'bottom-center': 'toast-container-bottom-center'
        };
        this.currentPosition = 'top-right';
        
        this.init();
    }

    /**
     * Initialize toast container
     */
    init() {
        this.createContainer();
    }

    /**
     * Create toast container if it doesn't exist
     */
    createContainer() {
        const existingContainer = document.querySelector(`.${this.positions[this.currentPosition]}`);
        if (existingContainer) {
            this.container = existingContainer;
            return;
        }

        this.container = document.createElement('div');
        this.container.className = `toast-container ${this.positions[this.currentPosition]}`;
        this.container.setAttribute('aria-live', 'polite');
        this.container.setAttribute('aria-atomic', 'true');
        document.body.appendChild(this.container);
    }

    /**
     * Show a toast notification
     */
    show(options = {}) {
        const toast = {
            id: this.generateId(),
            type: options.type || 'info', // success, error, warning, info
            title: options.title || '',
            message: options.message || '',
            duration: options.duration !== undefined ? options.duration : this.defaultDuration,
            dismissible: options.dismissible !== false,
            icon: options.icon || this.getDefaultIcon(options.type),
            className: options.className || '',
            onClose: options.onClose || null,
            element: null
        };

        // Remove oldest toast if max reached
        if (this.toasts.length >= this.maxToasts) {
            this.remove(this.toasts[0].id);
        }

        // Create toast element
        toast.element = this.createToastElement(toast);
        
        // Add to container
        this.container.appendChild(toast.element);
        
        // Add to toasts array
        this.toasts.push(toast);

        // Trigger animation
        requestAnimationFrame(() => {
            toast.element.classList.add('toast-show');
        });

        // Auto-dismiss if duration is set
        if (toast.duration > 0) {
            toast.timeoutId = setTimeout(() => {
                this.remove(toast.id);
            }, toast.duration);
        }

        return toast.id;
    }

    /**
     * Create toast HTML element
     */
    createToastElement(toast) {
        const toastEl = document.createElement('div');
        toastEl.className = `toast toast-${toast.type}`;
        if (toast.className) {
            toastEl.className += ` ${toast.className}`;
        }
        toastEl.setAttribute('data-toast-id', toast.id);
        toastEl.setAttribute('role', 'alert');

        // Create toast content
        const toastContent = document.createElement('div');
        toastContent.className = 'toast-content';

        // Icon
        if (toast.icon) {
            const iconEl = document.createElement('div');
            iconEl.className = 'toast-icon';
            iconEl.innerHTML = toast.icon;
            toastContent.appendChild(iconEl);
        }

        // Text content
        const textContainer = document.createElement('div');
        textContainer.className = 'toast-text';

        if (toast.title) {
            const titleEl = document.createElement('div');
            titleEl.className = 'toast-title';
            titleEl.textContent = toast.title;
            textContainer.appendChild(titleEl);
        }

        if (toast.message) {
            const messageEl = document.createElement('div');
            messageEl.className = 'toast-message';
            messageEl.textContent = toast.message;
            textContainer.appendChild(messageEl);
        }

        toastContent.appendChild(textContainer);

        // Close button
        if (toast.dismissible) {
            const closeBtn = document.createElement('button');
            closeBtn.className = 'toast-close';
            closeBtn.setAttribute('type', 'button');
            closeBtn.setAttribute('aria-label', 'Close notification');
            closeBtn.innerHTML = '&times;';
            closeBtn.addEventListener('click', () => this.remove(toast.id));
            toastContent.appendChild(closeBtn);
        }

        toastEl.appendChild(toastContent);

        // Progress bar (if auto-dismiss)
        if (toast.duration > 0) {
            const progressBar = document.createElement('div');
            progressBar.className = 'toast-progress';
            const progressFill = document.createElement('div');
            progressFill.className = 'toast-progress-fill';
            progressFill.style.animationDuration = `${toast.duration}ms`;
            progressBar.appendChild(progressFill);
            toastEl.appendChild(progressBar);
        }

        return toastEl;
    }

    /**
     * Remove a toast by ID
     */
    remove(toastId) {
        const toastIndex = this.toasts.findIndex(t => t.id === toastId);
        if (toastIndex === -1) return;

        const toast = this.toasts[toastIndex];

        // Clear timeout if exists
        if (toast.timeoutId) {
            clearTimeout(toast.timeoutId);
        }

        // Trigger exit animation
        if (toast.element) {
            toast.element.classList.remove('toast-show');
            toast.element.classList.add('toast-hide');

            // Remove from DOM after animation
            setTimeout(() => {
                if (toast.element && toast.element.parentNode) {
                    toast.element.parentNode.removeChild(toast.element);
                }

                // Call onClose callback
                if (toast.onClose) {
                    toast.onClose();
                }
            }, 300); // Match CSS transition duration
        }

        // Remove from array
        this.toasts.splice(toastIndex, 1);
    }

    /**
     * Remove all toasts
     */
    clearAll() {
        // Create a copy to avoid mutation during iteration
        const toastIds = this.toasts.map(t => t.id);
        toastIds.forEach(id => this.remove(id));
    }

    /**
     * Get default icon for toast type
     */
    getDefaultIcon(type) {
        const icons = {
            success: `<svg width="20" height="20" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>`,
            error: `<svg width="20" height="20" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>`,
            warning: `<svg width="20" height="20" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>`,
            info: `<svg width="20" height="20" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>`
        };
        return icons[type] || icons.info;
    }

    /**
     * Generate unique ID
     */
    generateId() {
        return `toast-${Date.now()}-${Math.random().toString(36).substr(2, 9)}`;
    }

    /**
     * Set toast position
     */
    setPosition(position) {
        if (this.positions[position]) {
            this.currentPosition = position;
            
            // Update container class
            if (this.container) {
                Object.values(this.positions).forEach(pos => {
                    this.container.classList.remove(pos);
                });
                this.container.classList.add(this.positions[position]);
            }
        }
    }

    /**
     * Set maximum number of toasts
     */
    setMaxToasts(max) {
        this.maxToasts = max;
    }
}

// Create singleton instance
const toastManager = new SAMSToast();

/**
 * Helper functions for quick toast creation
 */
function showToast(message, options = {}) {
    return toastManager.show({
        message: message,
        ...options
    });
}

function successToast(message, title = 'Success') {
    return toastManager.show({
        type: 'success',
        title: title,
        message: message
    });
}

function errorToast(message, title = 'Error') {
    return toastManager.show({
        type: 'error',
        title: title,
        message: message,
        duration: 7000 // Longer for errors
    });
}

function warningToast(message, title = 'Warning') {
    return toastManager.show({
        type: 'warning',
        title: title,
        message: message,
        duration: 6000
    });
}

function infoToast(message, title = 'Info') {
    return toastManager.show({
        type: 'info',
        title: title,
        message: message
    });
}

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { 
        SAMSToast, 
        toastManager, 
        showToast, 
        successToast, 
        errorToast, 
        warningToast, 
        infoToast 
    };
}

/**
 * SAMS v2.0 - Dropdown Component
 * 
 * Accessible dropdown menus with keyboard navigation and automatic positioning.
 * Supports single and multi-level menus with full ARIA support.
 * 
 * @version 2.0.0
 * @author SAMS Development Team
 */

class SAMSDropdown {
    /**
     * Create a new dropdown
     * @param {string|HTMLElement} triggerSelector - Trigger element or selector
     * @param {Object} options - Configuration options
     */
    constructor(triggerSelector, options = {}) {
        // Get trigger element
        this.trigger = typeof triggerSelector === 'string' 
            ? document.querySelector(triggerSelector)
            : triggerSelector;
        
        if (!this.trigger) {
            throw new Error('Dropdown trigger element not found');
        }

        // Configuration
        this.options = {
            menu: null, // Menu element selector or element
            position: 'bottom-start', // Position relative to trigger
            closeOnClick: true, // Close when menu item is clicked
            closeOnOutside: true, // Close when clicking outside
            closeOnEscape: true, // Close on Escape key
            offset: 8, // Distance from trigger (px)
            onOpen: null,
            onClose: null,
            onSelect: null,
            ...options
        };

        // State
        this.isOpen = false;
        this.currentFocusIndex = -1;
        this.focusableItems = [];

        // Get or create menu
        this.menu = this.getMenu();
        if (!this.menu) {
            throw new Error('Dropdown menu not found');
        }

        this.init();
    }

    /**
     * Get dropdown menu element
     */
    getMenu() {
        if (this.options.menu) {
            return typeof this.options.menu === 'string' 
                ? document.querySelector(this.options.menu)
                : this.options.menu;
        }

        // Look for next sibling with .dropdown-menu class
        let next = this.trigger.nextElementSibling;
        while (next) {
            if (next.classList.contains('dropdown-menu')) {
                return next;
            }
            next = next.nextElementSibling;
        }

        // Look for menu inside trigger's parent
        const parent = this.trigger.parentElement;
        return parent ? parent.querySelector('.dropdown-menu') : null;
    }

    /**
     * Initialize dropdown
     */
    init() {
        // Setup ARIA attributes
        this.setupAria();

        // Setup event listeners
        this.setupEventListeners();

        // Initially hide menu
        this.menu.style.display = 'none';
        this.menu.classList.remove('show');
    }

    /**
     * Setup ARIA attributes
     */
    setupAria() {
        // Generate unique ID if needed
        if (!this.menu.id) {
            this.menu.id = `dropdown-menu-${Math.random().toString(36).substr(2, 9)}`;
        }

        // Set trigger attributes
        this.trigger.setAttribute('aria-haspopup', 'true');
        this.trigger.setAttribute('aria-expanded', 'false');
        this.trigger.setAttribute('aria-controls', this.menu.id);

        // Set menu attributes
        this.menu.setAttribute('role', 'menu');
        this.menu.setAttribute('aria-labelledby', this.trigger.id || '');

        // Set menu item attributes
        const items = this.menu.querySelectorAll('.dropdown-item');
        items.forEach(item => {
            if (!item.hasAttribute('role')) {
                item.setAttribute('role', 'menuitem');
            }
            if (!item.hasAttribute('tabindex')) {
                item.setAttribute('tabindex', '-1');
            }
        });
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        // Trigger click
        this.trigger.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            this.toggle();
        });

        // Trigger keyboard
        this.trigger.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ' || e.key === 'ArrowDown') {
                e.preventDefault();
                this.open();
                this.focusFirstItem();
            }
        });

        // Menu item clicks
        this.menu.addEventListener('click', (e) => {
            const item = e.target.closest('.dropdown-item');
            if (item && !item.classList.contains('disabled')) {
                this.handleItemClick(item, e);
            }
        });

        // Menu keyboard navigation
        this.menu.addEventListener('keydown', (e) => {
            this.handleKeyboardNavigation(e);
        });

        // Close on outside click
        if (this.options.closeOnOutside) {
            document.addEventListener('click', (e) => {
                if (this.isOpen && !this.trigger.contains(e.target) && !this.menu.contains(e.target)) {
                    this.close();
                }
            });
        }

        // Close on Escape
        if (this.options.closeOnEscape) {
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.isOpen) {
                    this.close();
                    this.trigger.focus();
                }
            });
        }

        // Close on scroll (optional)
        window.addEventListener('scroll', () => {
            if (this.isOpen) {
                this.updatePosition();
            }
        }, true);

        // Close on resize
        window.addEventListener('resize', () => {
            if (this.isOpen) {
                this.updatePosition();
            }
        });
    }

    /**
     * Handle keyboard navigation
     */
    handleKeyboardNavigation(e) {
        const items = this.getFocusableItems();
        
        switch (e.key) {
            case 'ArrowDown':
                e.preventDefault();
                this.focusNextItem();
                break;
            
            case 'ArrowUp':
                e.preventDefault();
                this.focusPreviousItem();
                break;
            
            case 'Home':
                e.preventDefault();
                this.focusFirstItem();
                break;
            
            case 'End':
                e.preventDefault();
                this.focusLastItem();
                break;
            
            case 'Enter':
            case ' ':
                e.preventDefault();
                const currentItem = items[this.currentFocusIndex];
                if (currentItem) {
                    this.handleItemClick(currentItem, e);
                }
                break;
            
            case 'Tab':
                // Allow tab to close dropdown
                this.close();
                break;
        }
    }

    /**
     * Get focusable menu items
     */
    getFocusableItems() {
        return Array.from(this.menu.querySelectorAll('.dropdown-item:not(.disabled):not([disabled])'));
    }

    /**
     * Focus first item
     */
    focusFirstItem() {
        const items = this.getFocusableItems();
        if (items.length > 0) {
            this.currentFocusIndex = 0;
            items[0].focus();
        }
    }

    /**
     * Focus last item
     */
    focusLastItem() {
        const items = this.getFocusableItems();
        if (items.length > 0) {
            this.currentFocusIndex = items.length - 1;
            items[this.currentFocusIndex].focus();
        }
    }

    /**
     * Focus next item
     */
    focusNextItem() {
        const items = this.getFocusableItems();
        if (items.length === 0) return;

        this.currentFocusIndex = (this.currentFocusIndex + 1) % items.length;
        items[this.currentFocusIndex].focus();
    }

    /**
     * Focus previous item
     */
    focusPreviousItem() {
        const items = this.getFocusableItems();
        if (items.length === 0) return;

        this.currentFocusIndex = this.currentFocusIndex <= 0 
            ? items.length - 1 
            : this.currentFocusIndex - 1;
        items[this.currentFocusIndex].focus();
    }

    /**
     * Handle menu item click
     */
    handleItemClick(item, event) {
        // Call select callback
        if (this.options.onSelect) {
            this.options.onSelect(item, event);
        }

        // Trigger custom event
        const selectEvent = new CustomEvent('dropdown-select', {
            detail: { item, dropdown: this }
        });
        this.trigger.dispatchEvent(selectEvent);

        // Close dropdown if configured
        if (this.options.closeOnClick) {
            this.close();
        }
    }

    /**
     * Open dropdown
     */
    open() {
        if (this.isOpen) return;

        this.isOpen = true;
        this.menu.style.display = 'block';
        
        // Force reflow for animation
        this.menu.offsetHeight;
        
        this.menu.classList.add('show');
        this.trigger.setAttribute('aria-expanded', 'true');
        this.trigger.classList.add('active');

        // Position menu
        this.updatePosition();

        // Callback
        if (this.options.onOpen) {
            this.options.onOpen(this);
        }

        // Trigger custom event
        const openEvent = new CustomEvent('dropdown-open', {
            detail: { dropdown: this }
        });
        this.trigger.dispatchEvent(openEvent);
    }

    /**
     * Close dropdown
     */
    close() {
        if (!this.isOpen) return;

        this.isOpen = false;
        this.menu.classList.remove('show');
        this.trigger.setAttribute('aria-expanded', 'false');
        this.trigger.classList.remove('active');

        // Hide after animation
        setTimeout(() => {
            if (!this.isOpen) {
                this.menu.style.display = 'none';
            }
        }, 200);

        // Reset focus index
        this.currentFocusIndex = -1;

        // Callback
        if (this.options.onClose) {
            this.options.onClose(this);
        }

        // Trigger custom event
        const closeEvent = new CustomEvent('dropdown-close', {
            detail: { dropdown: this }
        });
        this.trigger.dispatchEvent(closeEvent);
    }

    /**
     * Toggle dropdown
     */
    toggle() {
        if (this.isOpen) {
            this.close();
        } else {
            this.open();
        }
    }

    /**
     * Update menu position
     */
    updatePosition() {
        const triggerRect = this.trigger.getBoundingClientRect();
        const menuRect = this.menu.getBoundingClientRect();
        const viewport = {
            width: window.innerWidth,
            height: window.innerHeight
        };

        // Parse position
        const [vPos, hPos] = this.options.position.split('-');

        // Calculate vertical position
        let top = 0;
        if (vPos === 'bottom') {
            top = triggerRect.bottom + this.options.offset;
        } else if (vPos === 'top') {
            top = triggerRect.top - menuRect.height - this.options.offset;
        }

        // Calculate horizontal position
        let left = 0;
        if (hPos === 'start') {
            left = triggerRect.left;
        } else if (hPos === 'end') {
            left = triggerRect.right - menuRect.width;
        } else if (hPos === 'center') {
            left = triggerRect.left + (triggerRect.width / 2) - (menuRect.width / 2);
        }

        // Adjust if menu goes outside viewport
        if (left + menuRect.width > viewport.width) {
            left = viewport.width - menuRect.width - 16;
        }
        if (left < 16) {
            left = 16;
        }

        if (top + menuRect.height > viewport.height) {
            // Flip to top if bottom doesn't fit
            top = triggerRect.top - menuRect.height - this.options.offset;
        }
        if (top < 16) {
            top = 16;
        }

        // Apply position
        this.menu.style.position = 'fixed';
        this.menu.style.top = `${top}px`;
        this.menu.style.left = `${left}px`;
        this.menu.style.zIndex = '1000';
    }

    /**
     * Destroy dropdown
     */
    destroy() {
        // Close if open
        this.close();

        // Remove event listeners by cloning elements
        const newTrigger = this.trigger.cloneNode(true);
        this.trigger.parentNode.replaceChild(newTrigger, this.trigger);

        const newMenu = this.menu.cloneNode(true);
        this.menu.parentNode.replaceChild(newMenu, this.menu);

        // Clear references
        this.trigger = null;
        this.menu = null;
        this.focusableItems = [];
    }
}

/**
 * Initialize dropdown on element
 * @param {string|HTMLElement} triggerSelector - Trigger element or selector
 * @param {Object} options - Configuration options
 * @returns {SAMSDropdown} Dropdown instance
 */
function initDropdown(triggerSelector, options = {}) {
    return new SAMSDropdown(triggerSelector, options);
}

/**
 * Initialize all dropdowns with data-dropdown attribute
 */
function initAllDropdowns() {
    const dropdownTriggers = document.querySelectorAll('[data-dropdown]');
    const dropdowns = [];

    dropdownTriggers.forEach(trigger => {
        const menuSelector = trigger.dataset.dropdown;
        const position = trigger.dataset.position || 'bottom-start';
        const closeOnClick = trigger.dataset.closeOnClick !== 'false';

        const dropdown = new SAMSDropdown(trigger, {
            menu: menuSelector ? document.querySelector(menuSelector) : null,
            position: position,
            closeOnClick: closeOnClick
        });

        dropdowns.push(dropdown);
    });

    return dropdowns;
}

// Auto-initialize on DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAllDropdowns);
} else {
    initAllDropdowns();
}

// Export for use
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { SAMSDropdown, initDropdown, initAllDropdowns };
}

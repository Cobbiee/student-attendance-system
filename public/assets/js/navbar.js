/**
 * Top Navbar JavaScript
 * Handles user profile dropdown and mobile menu toggle
 */

(function() {
    'use strict';

    console.log('[NAVBAR] Script loaded');

    // Initialize top navbar
    function initTopNavbar() {
        console.log('[NAVBAR] Initializing...');
        
        const trigger = document.querySelector('.user-profile-trigger');
        const menu = document.querySelector('.user-dropdown-menu');

        console.log('[NAVBAR] Profile trigger found:', !!trigger);
        console.log('[NAVBAR] Profile menu found:', !!menu);

        if (!trigger || !menu) {
            console.error('[NAVBAR] Profile dropdown elements not found!');
            return false;
        }

        // Direct click handler - no cloning
        trigger.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const isActive = menu.classList.contains('active');
            
            if (isActive) {
                menu.classList.remove('active');
                trigger.classList.remove('active');
                trigger.setAttribute('aria-expanded', 'false');
                console.log('[NAVBAR] Dropdown closed');
            } else {
                menu.classList.add('active');
                trigger.classList.add('active');
                trigger.setAttribute('aria-expanded', 'true');
                console.log('[NAVBAR] Dropdown opened');
            }
        });

        console.log('[NAVBAR] Click handler attached successfully');
        
        // Initialize click outside handler
        initClickOutside();
        
        return true;
    }

    // Toggle dropdown (exposed globally for debugging)
    function toggleDropdown() {
        const trigger = document.querySelector('.user-profile-trigger');
        const menu = document.querySelector('.user-dropdown-menu');

        if (!trigger || !menu) {
            console.error('[NAVBAR] Cannot toggle - elements not found');
            return;
        }

        const isActive = menu.classList.contains('active');
        
        if (isActive) {
            menu.classList.remove('active');
            trigger.classList.remove('active');
            trigger.setAttribute('aria-expanded', 'false');
            console.log('[NAVBAR] Dropdown closed (manual)');
        } else {
            menu.classList.add('active');
            trigger.classList.add('active');
            trigger.setAttribute('aria-expanded', 'true');
            console.log('[NAVBAR] Dropdown opened (manual)');
        }
    }

    // Close dropdown when clicking outside
    function initClickOutside() {
        document.addEventListener('click', function(e) {
            const dropdown = document.querySelector('.user-profile-dropdown');
            const menu = document.querySelector('.user-dropdown-menu');
            const trigger = document.querySelector('.user-profile-trigger');

            if (!dropdown || !menu || !trigger) return;

            // Check if click is outside the dropdown
            if (!dropdown.contains(e.target)) {
                menu.classList.remove('active');
                trigger.classList.remove('active');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });

        // Close on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const menu = document.querySelector('.user-dropdown-menu');
                const trigger = document.querySelector('.user-profile-trigger');
                if (menu) {
                    menu.classList.remove('active');
                    trigger.setAttribute('aria-expanded', 'false');
                }
                if (trigger) trigger.classList.remove('active');
            }
        });

        console.log('Click outside handler initialized');
    }

    // Mobile menu toggle from top navbar
    window.toggleMobileMenuFromNav = function() {
        const sidebar = document.querySelector('.sidebar');
        const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
        const overlay = document.querySelector('.mobile-menu-overlay');
        const body = document.body;

        if (!sidebar) return;

        const isOpen = sidebar.classList.toggle('mobile-open');
        
        if (mobileMenuBtn) {
            mobileMenuBtn.classList.toggle('active', isOpen);
        }
        
        if (overlay) {
            overlay.classList.toggle('active', isOpen);
        }
        
        body.classList.toggle('mobile-menu-open', isOpen);
    };

    // Make toggle function globally accessible for debugging
    window.toggleProfileDropdown = toggleDropdown;

    // Initialize based on current document state
    console.log('[NAVBAR] Document readyState:', document.readyState);
    
    if (document.readyState === 'loading') {
        console.log('[NAVBAR] Waiting for DOMContentLoaded...');
        document.addEventListener('DOMContentLoaded', function() {
            console.log('[NAVBAR] DOMContentLoaded fired');
            initTopNavbar();
        });
    } else {
        console.log('[NAVBAR] Document already ready, initializing now');
        // Document already loaded, initialize immediately (no delay)
        initTopNavbar();
    }

})();

/**
 * Sidebar Navigation JavaScript
 * Handles sidebar collapse, mobile menu, and interactions
 */

(function() {
    'use strict';

    // Initialize sidebar
    function initSidebar() {
        const sidebar = document.querySelector('.sidebar');
        const mainContent = document.querySelector('.main-content');
        const toggleBtn = document.querySelector('.sidebar-toggle');
        const collapseBtn = document.getElementById('sidebarCollapseBtn');
        const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
        
        if (!sidebar) return;

        // Load saved sidebar state
        const sidebarState = localStorage.getItem('sidebarCollapsed');
        if (sidebarState === 'true') {
            sidebar.classList.add('collapsed');
            if (mainContent) {
                mainContent.classList.add('sidebar-collapsed');
            }
            // Update toggle button state
            if (collapseBtn) {
                const textSpan = collapseBtn.querySelector('.nav-text');
                const icon = collapseBtn.querySelector('i');
                if (textSpan) {
                    textSpan.textContent = 'Expand';
                }
                if (icon) {
                    icon.className = 'fas fa-chevron-right';
                }
                collapseBtn.setAttribute('aria-expanded', 'false');
            }
        }

        // Toggle sidebar on desktop - handle old toggle button if exists
        if (toggleBtn) {
            toggleBtn.addEventListener('click', function(e) {
                e.preventDefault();
                toggleSidebar();
            });
        }
        
        // Handle new collapse button with proper event listener
        if (collapseBtn) {
            // Remove any existing onclick attribute to prevent conflicts
            collapseBtn.removeAttribute('onclick');
            
            collapseBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                toggleSidebar();
            });
        }

        // Mobile menu toggle
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', function() {
                toggleMobileMenu();
            });
        }

        // Create and handle mobile overlay
        createMobileOverlay();

        // Handle window resize
        handleResize();
        window.addEventListener('resize', handleResize);
    }

    // Toggle sidebar collapsed state
    window.toggleSidebar = function() {
        const sidebar = document.querySelector('.sidebar');
        const mainContent = document.querySelector('.main-content');
        const collapseBtn = document.getElementById('sidebarCollapseBtn');
        
        if (!sidebar) return;

        const isCollapsed = sidebar.classList.toggle('collapsed');
        
        if (mainContent) {
            mainContent.classList.toggle('sidebar-collapsed', isCollapsed);
        }

        // Update button text and icon
        if (collapseBtn) {
            const textSpan = collapseBtn.querySelector('.nav-text');
            const icon = collapseBtn.querySelector('i');
            
            if (textSpan) {
                textSpan.textContent = isCollapsed ? 'Expand' : 'Collapse';
            }
            
            if (icon) {
                icon.className = isCollapsed ? 'fas fa-chevron-right' : 'fas fa-chevron-left';
            }
            
            // Update ARIA attribute
            collapseBtn.setAttribute('aria-expanded', !isCollapsed);
        }

        // Save state to localStorage
        localStorage.setItem('sidebarCollapsed', isCollapsed);
    };

    // Toggle mobile menu
    function toggleMobileMenu() {
        const sidebar = document.querySelector('.sidebar');
        const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
        const overlay = document.querySelector('.sidebar-overlay, .mobile-menu-overlay');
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
    }

    // Global function for toggling mobile sidebar
    window.toggleMobileSidebar = function() {
        toggleMobileMenu();
    };

    // Global function for closing mobile sidebar
    window.closeMobileSidebar = function() {
        const sidebar = document.querySelector('.sidebar');
        const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
        const overlay = document.querySelector('.sidebar-overlay, .mobile-menu-overlay');
        const body = document.body;

        if (sidebar) {
            sidebar.classList.remove('mobile-open');
        }
        if (mobileMenuBtn) {
            mobileMenuBtn.classList.remove('active');
        }
        if (overlay) {
            overlay.classList.remove('active');
        }
        body.classList.remove('mobile-menu-open');
    };

    // Create mobile overlay
    function createMobileOverlay() {
        if (document.querySelector('.mobile-menu-overlay')) return;

        const overlay = document.createElement('div');
        overlay.className = 'mobile-menu-overlay';
        overlay.addEventListener('click', toggleMobileMenu);
        document.body.appendChild(overlay);
    }

    // Handle window resize
    function handleResize() {
        const sidebar = document.querySelector('.sidebar');
        const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
        const overlay = document.querySelector('.mobile-menu-overlay');
        const body = document.body;

        if (window.innerWidth > 768) {
            // Desktop mode
            if (sidebar) {
                sidebar.classList.remove('mobile-open');
            }
            if (mobileMenuBtn) {
                mobileMenuBtn.classList.remove('active');
            }
            if (overlay) {
                overlay.classList.remove('active');
            }
            body.classList.remove('mobile-menu-open');
        }
    }

    // Close mobile menu on navigation
    function closeMobileMenuOnNav() {
        const navLinks = document.querySelectorAll('.sidebar .nav-link');
        
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 768) {
                    toggleMobileMenu();
                }
            });
        });
    }

    // Handle keyboard navigation
    function handleKeyboardNav() {
        document.addEventListener('keydown', function(e) {
            // Close mobile menu on Escape
            if (e.key === 'Escape') {
                const sidebar = document.querySelector('.sidebar');
                if (sidebar && sidebar.classList.contains('mobile-open')) {
                    toggleMobileMenu();
                }
            }
        });
    }

    // Initialize tooltips for collapsed sidebar
    function initTooltips() {
        const sidebar = document.querySelector('.sidebar');
        if (!sidebar) return;

        const navLinks = sidebar.querySelectorAll('.nav-link');

        navLinks.forEach(link => {
            const textSpan = link.querySelector('.nav-text');
            if (!textSpan) return;

            const tooltipText = textSpan.textContent.trim();

            // Add tooltip on hover when collapsed
            link.addEventListener('mouseenter', function() {
                if (sidebar.classList.contains('collapsed') && window.innerWidth > 768) {
                    showTooltip(link, tooltipText);
                }
            });

            link.addEventListener('mouseleave', function() {
                removeTooltip();
            });
        });
    }

    // Show tooltip
    function showTooltip(element, text) {
        removeTooltip(); // Remove any existing tooltip

        const tooltip = document.createElement('div');
        tooltip.className = 'sidebar-tooltip';
        tooltip.textContent = text;
        document.body.appendChild(tooltip);

        const rect = element.getBoundingClientRect();
        tooltip.style.position = 'fixed';
        tooltip.style.left = rect.right + 10 + 'px';
        tooltip.style.top = rect.top + (rect.height / 2) - (tooltip.offsetHeight / 2) + 'px';
        tooltip.style.backgroundColor = 'var(--color-gray-800)';
        tooltip.style.color = 'var(--color-white)';
        tooltip.style.padding = 'var(--space-8) var(--space-12)';
        tooltip.style.borderRadius = 'var(--radius-md)';
        tooltip.style.fontSize = 'var(--font-size-13)';
        tooltip.style.whiteSpace = 'nowrap';
        tooltip.style.zIndex = '2000';
        tooltip.style.boxShadow = 'var(--shadow-lg)';
        tooltip.style.pointerEvents = 'none';
        tooltip.style.animation = 'fadeIn 150ms ease-out';
    }

    // Remove tooltip
    function removeTooltip() {
        const tooltip = document.querySelector('.sidebar-tooltip');
        if (tooltip) {
            tooltip.remove();
        }
    }

    // Initialize dropdown menus (if any)
    function initDropdowns() {
        const dropdownToggles = document.querySelectorAll('.nav-dropdown-toggle');

        dropdownToggles.forEach(toggle => {
            toggle.addEventListener('click', function(e) {
                e.preventDefault();
                const parent = this.closest('.nav-dropdown');
                if (parent) {
                    parent.classList.toggle('open');
                }
            });
        });
    }

    // Initialize on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            initSidebar();
            closeMobileMenuOnNav();
            handleKeyboardNav();
            initTooltips();
            initDropdowns();
        });
    } else {
        initSidebar();
        closeMobileMenuOnNav();
        handleKeyboardNav();
        initTooltips();
        initDropdowns();
    }

})();

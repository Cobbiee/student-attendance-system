/**
 * SAMS Modern UI - JavaScript Utilities
 * Handles sidebar toggle, notifications, and interactive components
 */

(function() {
    'use strict';

    // ========================================
    // SIDEBAR TOGGLE FUNCTIONALITY
    // ========================================
    const initSidebar = () => {
        const sidebar = document.querySelector('.sidebar');
        const toggleBtn = document.querySelector('.sidebar-toggle');
        const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
        
        if (!sidebar) return;

        // Load saved sidebar state from localStorage
        const savedState = localStorage.getItem('sidebarCollapsed');
        if (savedState === 'true') {
            sidebar.classList.add('collapsed');
        }

        // Toggle sidebar on button click
        const toggleSidebar = () => {
            sidebar.classList.toggle('collapsed');
            const isCollapsed = sidebar.classList.contains('collapsed');
            localStorage.setItem('sidebarCollapsed', isCollapsed);
            
            // Update aria-expanded for accessibility
            if (toggleBtn) {
                toggleBtn.setAttribute('aria-expanded', !isCollapsed);
            }
        };

        if (toggleBtn) {
            toggleBtn.addEventListener('click', toggleSidebar);
        }

        // Mobile menu toggle
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', () => {
                sidebar.classList.toggle('active');
                document.body.classList.toggle('sidebar-open');
            });
        }

        // Keyboard shortcut: Ctrl+B or Cmd+B
        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key === 'b') {
                e.preventDefault();
                toggleSidebar();
            }
        });

        // Close mobile sidebar when clicking outside
        document.addEventListener('click', (e) => {
            if (window.innerWidth < 1024) {
                if (!sidebar.contains(e.target) && !mobileMenuBtn?.contains(e.target)) {
                    sidebar.classList.remove('active');
                    document.body.classList.remove('sidebar-open');
                }
            }
        });

        // Handle window resize
        let resizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                if (window.innerWidth >= 1024) {
                    sidebar.classList.remove('active');
                    document.body.classList.remove('sidebar-open');
                }
            }, 250);
        });
    };

    // ========================================
    // TOAST NOTIFICATIONS
    // ========================================
    const createToast = (message, type = 'info', duration = 5000) => {
        let container = document.querySelector('.toast-container');
        
        if (!container) {
            container = document.createElement('div');
            container.className = 'toast-container';
            document.body.appendChild(container);
        }

        const icons = {
            success: '✓',
            error: '✗',
            warning: '⚠',
            info: 'ℹ'
        };

        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <div class="alert-icon">${icons[type] || icons.info}</div>
            <div class="alert-content">
                <div class="alert-message">${message}</div>
            </div>
            <button class="btn-close" aria-label="Close">&times;</button>
        `;

        container.appendChild(toast);

        // Close button functionality
        const closeBtn = toast.querySelector('.btn-close');
        closeBtn.addEventListener('click', () => {
            removeToast(toast);
        });

        // Auto remove after duration
        if (duration > 0) {
            setTimeout(() => {
                removeToast(toast);
            }, duration);
        }

        return toast;
    };

    const removeToast = (toast) => {
        toast.style.animation = 'slideOut 300ms ease-in-out';
        setTimeout(() => {
            toast.remove();
        }, 300);
    };

    // ========================================
    // FORM VALIDATION HELPERS
    // ========================================
    const initFormValidation = () => {
        const forms = document.querySelectorAll('.needs-validation');
        
        forms.forEach(form => {
            form.addEventListener('submit', (e) => {
                if (!form.checkValidity()) {
                    e.preventDefault();
                    e.stopPropagation();
                }
                
                form.classList.add('was-validated');
                
                // Scroll to first invalid field
                const firstInvalid = form.querySelector('.form-control:invalid');
                if (firstInvalid) {
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstInvalid.focus();
                }
            });

            // Real-time validation on blur
            const inputs = form.querySelectorAll('.form-control');
            inputs.forEach(input => {
                input.addEventListener('blur', () => {
                    if (input.value) {
                        if (input.checkValidity()) {
                            input.classList.add('is-valid');
                            input.classList.remove('is-invalid');
                        } else {
                            input.classList.add('is-invalid');
                            input.classList.remove('is-valid');
                        }
                    }
                });
            });
        });
    };

    // ========================================
    // TABLE ENHANCEMENTS
    // ========================================
    const initTableFeatures = () => {
        // Sortable tables
        const sortableTables = document.querySelectorAll('.table-sortable');
        
        sortableTables.forEach(table => {
            const headers = table.querySelectorAll('th[data-sortable]');
            
            headers.forEach((header, index) => {
                header.style.cursor = 'pointer';
                header.innerHTML += ' <span class="sort-icon">⇅</span>';
                
                header.addEventListener('click', () => {
                    sortTable(table, index);
                });
            });
        });

        // Row selection
        const selectAllCheckbox = document.querySelector('#selectAll');
        const rowCheckboxes = document.querySelectorAll('.row-checkbox');
        
        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', (e) => {
                rowCheckboxes.forEach(cb => {
                    cb.checked = e.target.checked;
                });
                updateBulkActionsVisibility();
            });
        }

        rowCheckboxes.forEach(cb => {
            cb.addEventListener('change', () => {
                updateBulkActionsVisibility();
            });
        });
    };

    const sortTable = (table, columnIndex) => {
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));
        
        const isAscending = table.dataset.sortOrder !== 'asc';
        table.dataset.sortOrder = isAscending ? 'asc' : 'desc';
        
        rows.sort((a, b) => {
            const aValue = a.cells[columnIndex].textContent.trim();
            const bValue = b.cells[columnIndex].textContent.trim();
            
            const aNum = parseFloat(aValue);
            const bNum = parseFloat(bValue);
            
            if (!isNaN(aNum) && !isNaN(bNum)) {
                return isAscending ? aNum - bNum : bNum - aNum;
            }
            
            return isAscending ? 
                aValue.localeCompare(bValue) : 
                bValue.localeCompare(aValue);
        });
        
        rows.forEach(row => tbody.appendChild(row));
    };

    const updateBulkActionsVisibility = () => {
        const selected = document.querySelectorAll('.row-checkbox:checked').length;
        const bulkActions = document.querySelector('.bulk-actions');
        
        if (bulkActions) {
            bulkActions.style.display = selected > 0 ? 'flex' : 'none';
            
            const selectedCount = bulkActions.querySelector('.selected-count');
            if (selectedCount) {
                selectedCount.textContent = `${selected} selected`;
            }
        }
    };

    // ========================================
    // MARK ALL PRESENT (Attendance Marking)
    // ========================================
    window.markAllPresent = () => {
        const presentRadios = document.querySelectorAll('input[type="radio"][value="present"]');
        presentRadios.forEach(radio => {
            if (!radio.disabled) {
                radio.checked = true;
            }
        });
        showToast('All students marked as present', 'success');
    };

    window.markAllAbsent = () => {
        const absentRadios = document.querySelectorAll('input[type="radio"][value="absent"]');
        absentRadios.forEach(radio => {
            if (!radio.disabled) {
                radio.checked = true;
            }
        });
        showToast('All students marked as absent', 'warning');
    };

    // ========================================
    // CONFIRMATION DIALOGS
    // ========================================
    window.confirmAction = (message, callback) => {
        if (confirm(message)) {
            callback();
        }
    };

    window.confirmDelete = (itemName, callback) => {
        const message = `Are you sure you want to delete "${itemName}"? This action cannot be undone.`;
        confirmAction(message, callback);
    };

    // ========================================
    // LOADING STATES
    // ========================================
    const setButtonLoading = (button, isLoading) => {
        if (isLoading) {
            button.dataset.originalText = button.textContent;
            button.disabled = true;
            button.innerHTML = '<span class="spinner"></span> Loading...';
        } else {
            button.disabled = false;
            button.textContent = button.dataset.originalText || 'Submit';
        }
    };

    // ========================================
    // SEARCH FUNCTIONALITY
    // ========================================
    const initSearch = () => {
        const searchInputs = document.querySelectorAll('.table-search');
        
        searchInputs.forEach(input => {
            const tableId = input.dataset.table;
            const table = document.querySelector(`#${tableId}`);
            
            if (!table) return;
            
            input.addEventListener('input', debounce((e) => {
                const searchTerm = e.target.value.toLowerCase();
                const rows = table.querySelectorAll('tbody tr');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchTerm) ? '' : 'none';
                });
            }, 300));
        });
    };

    // ========================================
    // UTILITY FUNCTIONS
    // ========================================
    const debounce = (func, wait) => {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    };

    // Show toast notification (wrapper)
    window.showToast = (message, type = 'info', duration = 5000) => {
        createToast(message, type, duration);
    };

    // ========================================
    // TOOLTIPS
    // ========================================
    const initTooltips = () => {
        const tooltipTriggers = document.querySelectorAll('[data-tooltip]');
        
        tooltipTriggers.forEach(trigger => {
            trigger.addEventListener('mouseenter', (e) => {
                const tooltip = document.createElement('div');
                tooltip.className = 'tooltip';
                tooltip.textContent = trigger.dataset.tooltip;
                document.body.appendChild(tooltip);
                
                const rect = trigger.getBoundingClientRect();
                tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
                tooltip.style.top = rect.top - tooltip.offsetHeight - 8 + 'px';
                
                trigger.addEventListener('mouseleave', () => {
                    tooltip.remove();
                }, { once: true });
            });
        });
    };

    // ========================================
    // NOTIFICATION CENTER
    // ========================================
    const initNotifications = () => {
        const notificationBtn = document.querySelector('.notification-btn');
        const notificationDropdown = document.querySelector('.notification-dropdown');
        
        if (notificationBtn && notificationDropdown) {
            notificationBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                notificationDropdown.classList.toggle('active');
            });
            
            document.addEventListener('click', () => {
                notificationDropdown.classList.remove('active');
            });
        }
    };

    // ========================================
    // INITIALIZE ON DOM READY
    // ========================================
    const init = () => {
        initSidebar();
        initFormValidation();
        initTableFeatures();
        initSearch();
        initTooltips();
        initNotifications();
        
        console.log('SAMS Modern UI initialized successfully');
    };

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    // Export functions to global scope
    window.SAMSUtils = {
        showToast,
        confirmAction,
        confirmDelete,
        setButtonLoading,
        markAllPresent,
        markAllAbsent
    };
})();

// ========================================
// ANIMATION STYLES (injected if needed)
// ========================================
const injectAnimationStyles = () => {
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideDown {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .spinner {
            display: inline-block;
            width: 14px;
            height: 14px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.8s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .tooltip {
            position: absolute;
            background: rgba(0,0,0,0.9);
            color: white;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 13px;
            pointer-events: none;
            z-index: 10000;
            animation: fadeIn 200ms;
        }
        
        .notification-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            width: 360px;
            max-height: 480px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.15);
            margin-top: 8px;
            display: none;
            overflow: hidden;
            animation: slideDown 200ms;
        }
        
        .notification-dropdown.active {
            display: block;
        }
        
        .btn-close {
            background: transparent;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: inherit;
            padding: 0;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.6;
            transition: opacity 200ms;
        }
        
        .btn-close:hover {
            opacity: 1;
        }
    `;
    document.head.appendChild(style);
};

injectAnimationStyles();

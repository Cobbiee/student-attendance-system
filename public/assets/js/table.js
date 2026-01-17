/**
 * SAMS v2.0 - Table Component
 * 
 * Advanced table functionality with sorting, filtering, pagination, and row selection.
 * Provides a clean API for managing tabular data with built-in accessibility.
 * 
 * @version 2.0.0
 * @author SAMS Development Team
 */

class SAMSTable {
    /**
     * Create a new table manager
     * @param {string|HTMLElement} tableSelector - Table element or selector
     * @param {Object} options - Configuration options
     */
    constructor(tableSelector, options = {}) {
        // Get table element
        this.table = typeof tableSelector === 'string' 
            ? document.querySelector(tableSelector)
            : tableSelector;
        
        if (!this.table) {
            throw new Error('Table element not found');
        }

        // Configuration
        this.options = {
            sortable: true,
            filterable: true,
            pagination: false,
            rowsPerPage: 10,
            selectable: false,
            selectMultiple: true,
            searchPlaceholder: 'Search...',
            emptyMessage: 'No data available',
            loadingMessage: 'Loading...',
            onSort: null,
            onFilter: null,
            onSelect: null,
            onPageChange: null,
            preserveFiltersOnSort: true,
            ...options
        };

        // State
        this.data = [];
        this.filteredData = [];
        this.currentPage = 1;
        this.sortColumn = null;
        this.sortDirection = 'asc';
        this.filters = {};
        this.selectedRows = new Set();

        // DOM elements
        this.thead = this.table.querySelector('thead');
        this.tbody = this.table.querySelector('tbody');
        
        this.init();
    }

    /**
     * Initialize table functionality
     */
    init() {
        // Extract data from existing table rows
        this.extractData();

        // Setup sortable headers
        if (this.options.sortable) {
            this.setupSorting();
        }

        // Setup filtering
        if (this.options.filterable) {
            this.setupFiltering();
        }

        // Setup pagination
        if (this.options.pagination) {
            this.setupPagination();
        }

        // Setup row selection
        if (this.options.selectable) {
            this.setupSelection();
        }

        // Initial render
        this.render();
    }

    /**
     * Extract data from table rows
     */
    extractData() {
        const rows = Array.from(this.tbody.querySelectorAll('tr'));
        const headers = Array.from(this.thead.querySelectorAll('th')).map(th => ({
            key: th.dataset.key || th.textContent.trim().toLowerCase().replace(/\s+/g, '_'),
            label: th.textContent.trim(),
            sortable: th.classList.contains('sortable') || !th.classList.contains('no-sort')
        }));

        this.headers = headers;
        this.data = rows.map(row => {
            const cells = Array.from(row.querySelectorAll('td'));
            const rowData = {};
            
            headers.forEach((header, index) => {
                if (cells[index]) {
                    rowData[header.key] = {
                        value: cells[index].dataset.value || cells[index].textContent.trim(),
                        html: cells[index].innerHTML
                    };
                }
            });

            return rowData;
        });

        this.filteredData = [...this.data];
    }

    /**
     * Setup sortable column headers
     */
    setupSorting() {
        const headers = this.thead.querySelectorAll('th');
        
        headers.forEach((th, index) => {
            if (th.classList.contains('no-sort')) return;

            th.classList.add('sortable');
            th.setAttribute('role', 'button');
            th.setAttribute('tabindex', '0');
            th.style.cursor = 'pointer';

            // Add sort icon
            if (!th.querySelector('.sort-icon')) {
                const icon = document.createElement('span');
                icon.className = 'sort-icon';
                icon.innerHTML = '<i class="fas fa-sort"></i>';
                th.appendChild(icon);
            }

            // Click handler
            th.addEventListener('click', () => {
                const key = this.headers[index].key;
                this.sort(key);
            });

            // Keyboard handler
            th.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    const key = this.headers[index].key;
                    this.sort(key);
                }
            });
        });
    }

    /**
     * Setup filtering UI
     */
    setupFiltering() {
        // Create filter container if it doesn't exist
        let filterContainer = this.table.parentElement.querySelector('.table-filters');
        
        if (!filterContainer) {
            filterContainer = document.createElement('div');
            filterContainer.className = 'table-filters mb-4';
            this.table.parentElement.insertBefore(filterContainer, this.table);
        }

        // Create search input
        const searchWrapper = document.createElement('div');
        searchWrapper.className = 'search-wrapper';
        searchWrapper.innerHTML = `
            <div class="input-group">
                <span class="input-icon">
                    <i class="fas fa-search"></i>
                </span>
                <input 
                    type="text" 
                    class="form-input" 
                    placeholder="${this.options.searchPlaceholder}"
                    aria-label="Search table"
                >
            </div>
        `;

        filterContainer.appendChild(searchWrapper);

        const searchInput = searchWrapper.querySelector('input');
        let debounceTimer;

        searchInput.addEventListener('input', (e) => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                this.filter(e.target.value);
            }, 300);
        });
    }

    /**
     * Setup pagination UI
     */
    setupPagination() {
        // Create pagination container if it doesn't exist
        let paginationContainer = this.table.parentElement.querySelector('.table-pagination');
        
        if (!paginationContainer) {
            paginationContainer = document.createElement('div');
            paginationContainer.className = 'table-pagination mt-4';
            this.table.parentElement.appendChild(paginationContainer);
        }

        this.paginationContainer = paginationContainer;
        this.renderPagination();
    }

    /**
     * Render pagination controls
     */
    renderPagination() {
        if (!this.options.pagination || !this.paginationContainer) return;

        const totalPages = Math.ceil(this.filteredData.length / this.options.rowsPerPage);
        const startRow = (this.currentPage - 1) * this.options.rowsPerPage + 1;
        const endRow = Math.min(this.currentPage * this.options.rowsPerPage, this.filteredData.length);

        let html = `
            <div class="pagination-info">
                Showing ${startRow} to ${endRow} of ${this.filteredData.length} entries
            </div>
            <div class="pagination-controls">
        `;

        // Previous button
        html += `
            <button 
                class="btn btn-sm btn-secondary" 
                ${this.currentPage === 1 ? 'disabled' : ''}
                data-page="prev"
                aria-label="Previous page"
            >
                <i class="fas fa-chevron-left"></i>
            </button>
        `;

        // Page numbers
        const maxButtons = 5;
        let startPage = Math.max(1, this.currentPage - Math.floor(maxButtons / 2));
        let endPage = Math.min(totalPages, startPage + maxButtons - 1);

        if (endPage - startPage < maxButtons - 1) {
            startPage = Math.max(1, endPage - maxButtons + 1);
        }

        if (startPage > 1) {
            html += `<button class="btn btn-sm btn-secondary" data-page="1">1</button>`;
            if (startPage > 2) {
                html += `<span class="pagination-ellipsis">...</span>`;
            }
        }

        for (let i = startPage; i <= endPage; i++) {
            html += `
                <button 
                    class="btn btn-sm ${i === this.currentPage ? 'btn-primary' : 'btn-secondary'}" 
                    data-page="${i}"
                    ${i === this.currentPage ? 'aria-current="page"' : ''}
                >
                    ${i}
                </button>
            `;
        }

        if (endPage < totalPages) {
            if (endPage < totalPages - 1) {
                html += `<span class="pagination-ellipsis">...</span>`;
            }
            html += `<button class="btn btn-sm btn-secondary" data-page="${totalPages}">${totalPages}</button>`;
        }

        // Next button
        html += `
            <button 
                class="btn btn-sm btn-secondary" 
                ${this.currentPage === totalPages || totalPages === 0 ? 'disabled' : ''}
                data-page="next"
                aria-label="Next page"
            >
                <i class="fas fa-chevron-right"></i>
            </button>
        `;

        html += `</div>`;

        this.paginationContainer.innerHTML = html;

        // Add event listeners
        this.paginationContainer.querySelectorAll('[data-page]').forEach(btn => {
            btn.addEventListener('click', () => {
                const page = btn.dataset.page;
                if (page === 'prev') {
                    this.goToPage(this.currentPage - 1);
                } else if (page === 'next') {
                    this.goToPage(this.currentPage + 1);
                } else {
                    this.goToPage(parseInt(page));
                }
            });
        });
    }

    /**
     * Setup row selection
     */
    setupSelection() {
        // Add select all checkbox in header
        if (this.options.selectMultiple) {
            const firstTh = this.thead.querySelector('th');
            if (!firstTh.querySelector('.select-all-checkbox')) {
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.className = 'select-all-checkbox';
                checkbox.setAttribute('aria-label', 'Select all rows');
                
                checkbox.addEventListener('change', (e) => {
                    this.selectAll(e.target.checked);
                });

                firstTh.insertBefore(checkbox, firstTh.firstChild);
            }
        }
    }

    /**
     * Sort table by column
     * @param {string} column - Column key to sort by
     * @param {string} direction - 'asc' or 'desc'
     */
    sort(column, direction = null) {
        // Toggle direction if same column
        if (column === this.sortColumn && direction === null) {
            this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            this.sortDirection = direction || 'asc';
        }

        this.sortColumn = column;

        // Sort filtered data
        this.filteredData.sort((a, b) => {
            const aVal = a[column]?.value || '';
            const bVal = b[column]?.value || '';

            // Try numeric comparison first
            const aNum = parseFloat(aVal);
            const bNum = parseFloat(bVal);

            if (!isNaN(aNum) && !isNaN(bNum)) {
                return this.sortDirection === 'asc' ? aNum - bNum : bNum - aNum;
            }

            // String comparison
            return this.sortDirection === 'asc' 
                ? aVal.toString().localeCompare(bVal.toString())
                : bVal.toString().localeCompare(aVal.toString());
        });

        // Update sort icons
        this.thead.querySelectorAll('th').forEach((th, index) => {
            const icon = th.querySelector('.sort-icon i');
            if (icon && this.headers[index].key === column) {
                icon.className = this.sortDirection === 'asc' 
                    ? 'fas fa-sort-up' 
                    : 'fas fa-sort-down';
            } else if (icon) {
                icon.className = 'fas fa-sort';
            }
        });

        // Reset to first page
        this.currentPage = 1;

        // Callback
        if (this.options.onSort) {
            this.options.onSort(column, this.sortDirection);
        }

        this.render();
    }

    /**
     * Filter table data
     * @param {string} searchTerm - Search term
     */
    filter(searchTerm) {
        if (!searchTerm || searchTerm.trim() === '') {
            this.filteredData = [...this.data];
        } else {
            const term = searchTerm.toLowerCase().trim();
            
            this.filteredData = this.data.filter(row => {
                return Object.values(row).some(cell => {
                    return cell.value.toLowerCase().includes(term);
                });
            });
        }

        // Reset to first page
        this.currentPage = 1;

        // Callback
        if (this.options.onFilter) {
            this.options.onFilter(searchTerm, this.filteredData.length);
        }

        this.render();
    }

    /**
     * Go to specific page
     * @param {number} page - Page number
     */
    goToPage(page) {
        const totalPages = Math.ceil(this.filteredData.length / this.options.rowsPerPage);
        
        if (page < 1 || page > totalPages) return;

        this.currentPage = page;

        // Callback
        if (this.options.onPageChange) {
            this.options.onPageChange(page);
        }

        this.render();
        this.renderPagination();
    }

    /**
     * Select all rows
     * @param {boolean} selected - Whether to select or deselect
     */
    selectAll(selected) {
        if (selected) {
            this.filteredData.forEach((_, index) => {
                this.selectedRows.add(index);
            });
        } else {
            this.selectedRows.clear();
        }

        this.render();

        if (this.options.onSelect) {
            this.options.onSelect(Array.from(this.selectedRows));
        }
    }

    /**
     * Toggle row selection
     * @param {number} index - Row index
     */
    toggleRow(index) {
        if (this.selectedRows.has(index)) {
            this.selectedRows.delete(index);
        } else {
            if (!this.options.selectMultiple) {
                this.selectedRows.clear();
            }
            this.selectedRows.add(index);
        }

        this.render();

        if (this.options.onSelect) {
            this.options.onSelect(Array.from(this.selectedRows));
        }
    }

    /**
     * Get current page data
     */
    getPageData() {
        if (!this.options.pagination) {
            return this.filteredData;
        }

        const start = (this.currentPage - 1) * this.options.rowsPerPage;
        const end = start + this.options.rowsPerPage;
        return this.filteredData.slice(start, end);
    }

    /**
     * Render table body
     */
    render() {
        const pageData = this.getPageData();

        if (pageData.length === 0) {
            this.tbody.innerHTML = `
                <tr>
                    <td colspan="${this.headers.length}" class="text-center py-6 text-neutral-500">
                        ${this.options.emptyMessage}
                    </td>
                </tr>
            `;
            return;
        }

        this.tbody.innerHTML = pageData.map((row, index) => {
            const actualIndex = this.options.pagination 
                ? (this.currentPage - 1) * this.options.rowsPerPage + index
                : index;
            
            const isSelected = this.selectedRows.has(actualIndex);
            
            let html = `<tr class="${isSelected ? 'selected' : ''}" data-index="${actualIndex}">`;

            this.headers.forEach(header => {
                const cell = row[header.key] || { html: '' };
                html += `<td>${cell.html}</td>`;
            });

            html += `</tr>`;
            return html;
        }).join('');

        // Add click handlers for selectable rows
        if (this.options.selectable) {
            this.tbody.querySelectorAll('tr').forEach(tr => {
                tr.style.cursor = 'pointer';
                tr.addEventListener('click', (e) => {
                    // Don't toggle if clicking on a link or button
                    if (e.target.tagName === 'A' || e.target.tagName === 'BUTTON') {
                        return;
                    }
                    const index = parseInt(tr.dataset.index);
                    this.toggleRow(index);
                });
            });
        }
    }

    /**
     * Set new data
     * @param {Array} data - Array of row objects
     */
    setData(data) {
        this.data = data;
        this.filteredData = [...data];
        this.currentPage = 1;
        this.selectedRows.clear();
        this.render();
        
        if (this.options.pagination) {
            this.renderPagination();
        }
    }

    /**
     * Get selected row data
     * @returns {Array} Array of selected row data
     */
    getSelectedData() {
        return Array.from(this.selectedRows).map(index => this.data[index]);
    }

    /**
     * Clear all selections
     */
    clearSelection() {
        this.selectedRows.clear();
        this.render();

        const selectAllCheckbox = this.thead.querySelector('.select-all-checkbox');
        if (selectAllCheckbox) {
            selectAllCheckbox.checked = false;
        }
    }

    /**
     * Refresh table (re-extract and re-render)
     */
    refresh() {
        this.extractData();
        this.currentPage = 1;
        this.selectedRows.clear();
        this.render();
        
        if (this.options.pagination) {
            this.renderPagination();
        }
    }

    /**
     * Destroy table instance
     */
    destroy() {
        // Remove event listeners
        this.thead.querySelectorAll('th').forEach(th => {
            th.replaceWith(th.cloneNode(true));
        });

        // Remove filter UI
        const filterContainer = this.table.parentElement.querySelector('.table-filters');
        if (filterContainer) {
            filterContainer.remove();
        }

        // Remove pagination UI
        if (this.paginationContainer) {
            this.paginationContainer.remove();
        }

        // Clear references
        this.data = [];
        this.filteredData = [];
        this.selectedRows.clear();
    }
}

/**
 * Initialize table with options
 * @param {string|HTMLElement} tableSelector - Table selector or element
 * @param {Object} options - Configuration options
 * @returns {SAMSTable} Table instance
 */
function initTable(tableSelector, options = {}) {
    return new SAMSTable(tableSelector, options);
}

// Export for use
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { SAMSTable, initTable };
}

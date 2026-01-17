/**
 * SAMS v2.0 - Date Picker Component
 * 
 * Accessible date picker with calendar interface, keyboard navigation, and date range support.
 * Provides intuitive date selection with customizable constraints.
 * 
 * @version 2.0.0
 * @author SAMS Development Team
 */

class SAMSDatePicker {
    /**
     * Create a new date picker
     * @param {string|HTMLElement} inputSelector - Input element or selector
     * @param {Object} options - Configuration options
     */
    constructor(inputSelector, options = {}) {
        // Get input element
        this.input = typeof inputSelector === 'string' 
            ? document.querySelector(inputSelector)
            : inputSelector;
        
        if (!this.input) {
            throw new Error('Date picker input element not found');
        }

        // Configuration
        this.options = {
            format: 'YYYY-MM-DD', // Date format
            minDate: null, // Minimum selectable date
            maxDate: null, // Maximum selectable date
            disabledDates: [], // Array of disabled dates
            disabledDays: [], // Array of disabled day numbers (0=Sunday, 6=Saturday)
            startDay: 0, // Week start day (0=Sunday, 1=Monday)
            monthsShort: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            weekdaysShort: ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'],
            todayButton: true,
            clearButton: true,
            closeOnSelect: true,
            position: 'bottom-start',
            onSelect: null,
            onChange: null,
            onOpen: null,
            onClose: null,
            ...options
        };

        // Parse min/max dates
        if (this.options.minDate) {
            this.options.minDate = this.parseDate(this.options.minDate);
        }
        if (this.options.maxDate) {
            this.options.maxDate = this.parseDate(this.options.maxDate);
        }

        // State
        this.isOpen = false;
        this.selectedDate = null;
        this.viewDate = new Date();
        this.calendar = null;
        this.focusedDay = null;

        // Parse initial value
        if (this.input.value) {
            const parsed = this.parseDate(this.input.value);
            if (parsed) {
                this.selectedDate = parsed;
                this.viewDate = new Date(parsed);
            }
        }

        this.init();
    }

    /**
     * Initialize date picker
     */
    init() {
        // Setup input
        this.input.setAttribute('autocomplete', 'off');
        this.input.setAttribute('readonly', 'readonly');
        this.input.style.cursor = 'pointer';

        // Create calendar
        this.createCalendar();

        // Setup event listeners
        this.setupEventListeners();
    }

    /**
     * Create calendar element
     */
    createCalendar() {
        this.calendar = document.createElement('div');
        this.calendar.className = 'datepicker-calendar';
        this.calendar.style.display = 'none';
        this.calendar.setAttribute('role', 'dialog');
        this.calendar.setAttribute('aria-modal', 'true');
        this.calendar.setAttribute('aria-label', 'Choose date');

        document.body.appendChild(this.calendar);
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        // Input click
        this.input.addEventListener('click', () => {
            this.toggle();
        });

        // Input keyboard
        this.input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ' || e.key === 'ArrowDown') {
                e.preventDefault();
                this.open();
            }
        });

        // Close on outside click
        document.addEventListener('click', (e) => {
            if (this.isOpen && 
                !this.input.contains(e.target) && 
                !this.calendar.contains(e.target)) {
                this.close();
            }
        });

        // Close on Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isOpen) {
                this.close();
                this.input.focus();
            }
        });

        // Update position on scroll/resize
        window.addEventListener('scroll', () => {
            if (this.isOpen) {
                this.updatePosition();
            }
        }, true);

        window.addEventListener('resize', () => {
            if (this.isOpen) {
                this.updatePosition();
            }
        });
    }

    /**
     * Render calendar
     */
    render() {
        const year = this.viewDate.getFullYear();
        const month = this.viewDate.getMonth();

        let html = '<div class="datepicker-header">';
        
        // Previous month button
        html += `
            <button type="button" class="datepicker-nav-btn" data-action="prev-month" aria-label="Previous month">
                <i class="fas fa-chevron-left"></i>
            </button>
        `;

        // Month/Year display
        html += `
            <div class="datepicker-title">
                <button type="button" class="datepicker-month-btn" data-action="select-month">
                    ${this.options.monthsShort[month]}
                </button>
                <button type="button" class="datepicker-year-btn" data-action="select-year">
                    ${year}
                </button>
            </div>
        `;

        // Next month button
        html += `
            <button type="button" class="datepicker-nav-btn" data-action="next-month" aria-label="Next month">
                <i class="fas fa-chevron-right"></i>
            </button>
        `;

        html += '</div>';

        // Weekday headers
        html += '<div class="datepicker-weekdays">';
        const weekdays = this.getWeekdaysOrder();
        weekdays.forEach(day => {
            html += `<div class="datepicker-weekday">${this.options.weekdaysShort[day]}</div>`;
        });
        html += '</div>';

        // Days grid
        html += '<div class="datepicker-days" role="grid">';
        html += this.renderDays();
        html += '</div>';

        // Footer buttons
        if (this.options.todayButton || this.options.clearButton) {
            html += '<div class="datepicker-footer">';
            
            if (this.options.todayButton) {
                html += `
                    <button type="button" class="btn btn-sm btn-ghost" data-action="today">
                        Today
                    </button>
                `;
            }
            
            if (this.options.clearButton) {
                html += `
                    <button type="button" class="btn btn-sm btn-ghost" data-action="clear">
                        Clear
                    </button>
                `;
            }
            
            html += '</div>';
        }

        this.calendar.innerHTML = html;
        this.attachCalendarEvents();
    }

    /**
     * Render days grid
     */
    renderDays() {
        const year = this.viewDate.getFullYear();
        const month = this.viewDate.getMonth();
        const firstDay = new Date(year, month, 1);
        const lastDay = new Date(year, month + 1, 0);
        const daysInMonth = lastDay.getDate();
        const startingDayOfWeek = firstDay.getDay();

        // Adjust for start day option
        let startOffset = startingDayOfWeek - this.options.startDay;
        if (startOffset < 0) startOffset += 7;

        let html = '';
        let dayCount = 1;
        const totalCells = Math.ceil((daysInMonth + startOffset) / 7) * 7;

        for (let i = 0; i < totalCells; i++) {
            if (i < startOffset || dayCount > daysInMonth) {
                html += '<div class="datepicker-day datepicker-day-empty"></div>';
            } else {
                const date = new Date(year, month, dayCount);
                const classes = ['datepicker-day'];
                const isDisabled = this.isDateDisabled(date);
                const isSelected = this.selectedDate && this.isSameDay(date, this.selectedDate);
                const isToday = this.isSameDay(date, new Date());

                if (isDisabled) classes.push('datepicker-day-disabled');
                if (isSelected) classes.push('datepicker-day-selected');
                if (isToday) classes.push('datepicker-day-today');

                html += `
                    <button 
                        type="button" 
                        class="${classes.join(' ')}"
                        data-date="${this.formatDate(date, 'YYYY-MM-DD')}"
                        ${isDisabled ? 'disabled' : ''}
                        role="gridcell"
                        aria-label="${this.formatDate(date, 'MMMM DD, YYYY')}"
                        ${isSelected ? 'aria-selected="true"' : ''}
                    >
                        ${dayCount}
                    </button>
                `;

                dayCount++;
            }
        }

        return html;
    }

    /**
     * Attach calendar event listeners
     */
    attachCalendarEvents() {
        // Navigation buttons
        this.calendar.querySelectorAll('[data-action]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const action = btn.dataset.action;

                switch (action) {
                    case 'prev-month':
                        this.previousMonth();
                        break;
                    case 'next-month':
                        this.nextMonth();
                        break;
                    case 'today':
                        this.selectToday();
                        break;
                    case 'clear':
                        this.clear();
                        break;
                }
            });
        });

        // Day selection
        this.calendar.querySelectorAll('.datepicker-day:not(.datepicker-day-disabled):not(.datepicker-day-empty)').forEach(day => {
            day.addEventListener('click', (e) => {
                e.stopPropagation();
                const dateStr = day.dataset.date;
                if (dateStr) {
                    this.selectDate(this.parseDate(dateStr));
                }
            });

            // Keyboard navigation
            day.addEventListener('keydown', (e) => {
                this.handleDayKeyboard(e, day);
            });
        });
    }

    /**
     * Handle keyboard navigation on days
     */
    handleDayKeyboard(e, dayElement) {
        const days = Array.from(this.calendar.querySelectorAll('.datepicker-day:not(.datepicker-day-disabled):not(.datepicker-day-empty)'));
        const currentIndex = days.indexOf(dayElement);

        let nextIndex = -1;

        switch (e.key) {
            case 'ArrowLeft':
                e.preventDefault();
                nextIndex = currentIndex - 1;
                break;
            case 'ArrowRight':
                e.preventDefault();
                nextIndex = currentIndex + 1;
                break;
            case 'ArrowUp':
                e.preventDefault();
                nextIndex = currentIndex - 7;
                break;
            case 'ArrowDown':
                e.preventDefault();
                nextIndex = currentIndex + 7;
                break;
            case 'Home':
                e.preventDefault();
                nextIndex = 0;
                break;
            case 'End':
                e.preventDefault();
                nextIndex = days.length - 1;
                break;
            case 'Enter':
            case ' ':
                e.preventDefault();
                dayElement.click();
                return;
        }

        if (nextIndex >= 0 && nextIndex < days.length) {
            days[nextIndex].focus();
        }
    }

    /**
     * Get weekdays in correct order based on startDay
     */
    getWeekdaysOrder() {
        const days = [0, 1, 2, 3, 4, 5, 6];
        const start = this.options.startDay;
        return [...days.slice(start), ...days.slice(0, start)];
    }

    /**
     * Check if date is disabled
     */
    isDateDisabled(date) {
        // Check min date
        if (this.options.minDate && date < this.options.minDate) {
            return true;
        }

        // Check max date
        if (this.options.maxDate && date > this.options.maxDate) {
            return true;
        }

        // Check disabled days
        if (this.options.disabledDays.includes(date.getDay())) {
            return true;
        }

        // Check disabled dates
        const dateStr = this.formatDate(date, 'YYYY-MM-DD');
        if (this.options.disabledDates.includes(dateStr)) {
            return true;
        }

        return false;
    }

    /**
     * Check if two dates are the same day
     */
    isSameDay(date1, date2) {
        return date1.getFullYear() === date2.getFullYear() &&
               date1.getMonth() === date2.getMonth() &&
               date1.getDate() === date2.getDate();
    }

    /**
     * Navigate to previous month
     */
    previousMonth() {
        this.viewDate.setMonth(this.viewDate.getMonth() - 1);
        this.render();
    }

    /**
     * Navigate to next month
     */
    nextMonth() {
        this.viewDate.setMonth(this.viewDate.getMonth() + 1);
        this.render();
    }

    /**
     * Select today's date
     */
    selectToday() {
        this.selectDate(new Date());
    }

    /**
     * Select a date
     */
    selectDate(date) {
        if (this.isDateDisabled(date)) return;

        this.selectedDate = date;
        this.viewDate = new Date(date);
        
        // Update input
        this.input.value = this.formatDate(date, this.options.format);

        // Trigger change event
        const changeEvent = new Event('change', { bubbles: true });
        this.input.dispatchEvent(changeEvent);

        // Callback
        if (this.options.onSelect) {
            this.options.onSelect(date);
        }

        if (this.options.onChange) {
            this.options.onChange(date);
        }

        // Close if configured
        if (this.options.closeOnSelect) {
            this.close();
        } else {
            this.render();
        }
    }

    /**
     * Clear selection
     */
    clear() {
        this.selectedDate = null;
        this.input.value = '';

        // Trigger change event
        const changeEvent = new Event('change', { bubbles: true });
        this.input.dispatchEvent(changeEvent);

        // Callback
        if (this.options.onChange) {
            this.options.onChange(null);
        }

        this.render();
    }

    /**
     * Open calendar
     */
    open() {
        if (this.isOpen) return;

        this.isOpen = true;
        this.render();
        this.calendar.style.display = 'block';
        
        // Force reflow for animation
        this.calendar.offsetHeight;
        
        this.calendar.classList.add('show');
        this.updatePosition();

        // Focus first day
        setTimeout(() => {
            const firstDay = this.calendar.querySelector('.datepicker-day:not(.datepicker-day-disabled):not(.datepicker-day-empty)');
            if (firstDay) firstDay.focus();
        }, 50);

        // Callback
        if (this.options.onOpen) {
            this.options.onOpen(this);
        }
    }

    /**
     * Close calendar
     */
    close() {
        if (!this.isOpen) return;

        this.isOpen = false;
        this.calendar.classList.remove('show');

        // Hide after animation
        setTimeout(() => {
            if (!this.isOpen) {
                this.calendar.style.display = 'none';
            }
        }, 200);

        // Callback
        if (this.options.onClose) {
            this.options.onClose(this);
        }
    }

    /**
     * Toggle calendar
     */
    toggle() {
        if (this.isOpen) {
            this.close();
        } else {
            this.open();
        }
    }

    /**
     * Update calendar position
     */
    updatePosition() {
        const inputRect = this.input.getBoundingClientRect();
        const calendarRect = this.calendar.getBoundingClientRect();
        const viewport = {
            width: window.innerWidth,
            height: window.innerHeight
        };

        // Parse position
        const [vPos, hPos] = this.options.position.split('-');

        // Calculate vertical position
        let top = 0;
        if (vPos === 'bottom') {
            top = inputRect.bottom + 4;
        } else if (vPos === 'top') {
            top = inputRect.top - calendarRect.height - 4;
        }

        // Calculate horizontal position
        let left = 0;
        if (hPos === 'start') {
            left = inputRect.left;
        } else if (hPos === 'end') {
            left = inputRect.right - calendarRect.width;
        } else if (hPos === 'center') {
            left = inputRect.left + (inputRect.width / 2) - (calendarRect.width / 2);
        }

        // Adjust if calendar goes outside viewport
        if (left + calendarRect.width > viewport.width) {
            left = viewport.width - calendarRect.width - 16;
        }
        if (left < 16) {
            left = 16;
        }

        if (top + calendarRect.height > viewport.height) {
            // Flip to top if bottom doesn't fit
            top = inputRect.top - calendarRect.height - 4;
        }
        if (top < 16) {
            top = 16;
        }

        // Apply position
        this.calendar.style.position = 'fixed';
        this.calendar.style.top = `${top}px`;
        this.calendar.style.left = `${left}px`;
        this.calendar.style.zIndex = '1000';
    }

    /**
     * Parse date from string
     */
    parseDate(dateStr) {
        if (dateStr instanceof Date) {
            return dateStr;
        }

        if (typeof dateStr === 'string') {
            // Try parsing YYYY-MM-DD format
            const parts = dateStr.split('-');
            if (parts.length === 3) {
                const year = parseInt(parts[0]);
                const month = parseInt(parts[1]) - 1;
                const day = parseInt(parts[2]);
                return new Date(year, month, day);
            }

            // Try native Date parsing
            const date = new Date(dateStr);
            if (!isNaN(date.getTime())) {
                return date;
            }
        }

        return null;
    }

    /**
     * Format date to string
     */
    formatDate(date, format) {
        const year = date.getFullYear();
        const month = date.getMonth();
        const day = date.getDate();

        const map = {
            'YYYY': year,
            'MM': String(month + 1).padStart(2, '0'),
            'M': month + 1,
            'MMMM': ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'][month],
            'MMM': this.options.monthsShort[month],
            'DD': String(day).padStart(2, '0'),
            'D': day
        };

        let result = format;
        for (const [key, value] of Object.entries(map)) {
            result = result.replace(key, value);
        }

        return result;
    }

    /**
     * Get selected date
     */
    getDate() {
        return this.selectedDate;
    }

    /**
     * Set date
     */
    setDate(date) {
        const parsed = this.parseDate(date);
        if (parsed) {
            this.selectDate(parsed);
        }
    }

    /**
     * Destroy date picker
     */
    destroy() {
        this.close();
        
        if (this.calendar) {
            this.calendar.remove();
        }

        // Remove readonly attribute
        this.input.removeAttribute('readonly');
        this.input.style.cursor = '';

        // Clear references
        this.input = null;
        this.calendar = null;
    }
}

/**
 * Initialize date picker on input
 * @param {string|HTMLElement} inputSelector - Input selector or element
 * @param {Object} options - Configuration options
 * @returns {SAMSDatePicker} Date picker instance
 */
function initDatePicker(inputSelector, options = {}) {
    return new SAMSDatePicker(inputSelector, options);
}

/**
 * Initialize all date pickers with data-datepicker attribute
 */
function initAllDatePickers() {
    const inputs = document.querySelectorAll('[data-datepicker]');
    const datepickers = [];

    inputs.forEach(input => {
        const format = input.dataset.format || 'YYYY-MM-DD';
        const minDate = input.dataset.minDate || null;
        const maxDate = input.dataset.maxDate || null;

        const datepicker = new SAMSDatePicker(input, {
            format,
            minDate,
            maxDate
        });

        datepickers.push(datepicker);
    });

    return datepickers;
}

// Auto-initialize on DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAllDatePickers);
} else {
    initAllDatePickers();
}

// Export for use
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { SAMSDatePicker, initDatePicker, initAllDatePickers };
}
/**
 * SAMS v2.0 - Date Picker Component
 * 
 * Accessible date picker with calendar interface, keyboard navigation, and date range support.
 * Provides intuitive date selection with customizable constraints.
 * 
 * @version 2.0.0
 * @author SAMS Development Team
 */

class SAMSDatePicker {
    /**
     * Create a new date picker
     * @param {string|HTMLElement} inputSelector - Input element or selector
     * @param {Object} options - Configuration options
     */
    constructor(inputSelector, options = {}) {
        // Get input element
        this.input = typeof inputSelector === 'string' 
            ? document.querySelector(inputSelector)
            : inputSelector;
        
        if (!this.input) {
            throw new Error('Date picker input element not found');
        }

        // Configuration
        this.options = {
            format: 'YYYY-MM-DD', // Date format
            minDate: null, // Minimum selectable date
            maxDate: null, // Maximum selectable date
            disabledDates: [], // Array of disabled dates
            disabledDays: [], // Array of disabled day numbers (0=Sunday, 6=Saturday)
            startDay: 0, // Week start day (0=Sunday, 1=Monday)
            monthsShort: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            weekdaysShort: ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'],
            todayButton: true,
            clearButton: true,
            closeOnSelect: true,
            position: 'bottom-start',
            onSelect: null,
            onChange: null,
            onOpen: null,
            onClose: null,
            ...options
        };

        // Parse min/max dates
        if (this.options.minDate) {
            this.options.minDate = this.parseDate(this.options.minDate);
        }
        if (this.options.maxDate) {
            this.options.maxDate = this.parseDate(this.options.maxDate);
        }

        // State
        this.isOpen = false;
        this.selectedDate = null;
        this.viewDate = new Date();
        this.calendar = null;
        this.focusedDay = null;

        // Parse initial value
        if (this.input.value) {
            const parsed = this.parseDate(this.input.value);
            if (parsed) {
                this.selectedDate = parsed;
                this.viewDate = new Date(parsed);
            }
        }

        this.init();
    }

    /**
     * Initialize date picker
     */
    init() {
        // Setup input
        this.input.setAttribute('autocomplete', 'off');
        this.input.setAttribute('readonly', 'readonly');
        this.input.style.cursor = 'pointer';

        // Create calendar
        this.createCalendar();

        // Setup event listeners
        this.setupEventListeners();
    }

    /**
     * Create calendar element
     */
    createCalendar() {
        this.calendar = document.createElement('div');
        this.calendar.className = 'datepicker-calendar';
        this.calendar.style.display = 'none';
        this.calendar.setAttribute('role', 'dialog');
        this.calendar.setAttribute('aria-modal', 'true');
        this.calendar.setAttribute('aria-label', 'Choose date');

        document.body.appendChild(this.calendar);
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        // Input click
        this.input.addEventListener('click', () => {
            this.toggle();
        });

        // Input keyboard
        this.input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ' || e.key === 'ArrowDown') {
                e.preventDefault();
                this.open();
            }
        });

        // Close on outside click
        document.addEventListener('click', (e) => {
            if (this.isOpen && 
                !this.input.contains(e.target) && 
                !this.calendar.contains(e.target)) {
                this.close();
            }
        });

        // Close on Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isOpen) {
                this.close();
                this.input.focus();
            }
        });

        // Update position on scroll/resize
        window.addEventListener('scroll', () => {
            if (this.isOpen) {
                this.updatePosition();
            }
        }, true);

        window.addEventListener('resize', () => {
            if (this.isOpen) {
                this.updatePosition();
            }
        });
    }

    /**
     * Render calendar
     */
    render() {
        const year = this.viewDate.getFullYear();
        const month = this.viewDate.getMonth();

        let html = '<div class="datepicker-header">';
        
        // Previous month button
        html += `
            <button type="button" class="datepicker-nav-btn" data-action="prev-month" aria-label="Previous month">
                <i class="fas fa-chevron-left"></i>
            </button>
        `;

        // Month/Year display
        html += `
            <div class="datepicker-title">
                <button type="button" class="datepicker-month-btn" data-action="select-month">
                    ${this.options.monthsShort[month]}
                </button>
                <button type="button" class="datepicker-year-btn" data-action="select-year">
                    ${year}
                </button>
            </div>
        `;

        // Next month button
        html += `
            <button type="button" class="datepicker-nav-btn" data-action="next-month" aria-label="Next month">
                <i class="fas fa-chevron-right"></i>
            </button>
        `;

        html += '</div>';

        // Weekday headers
        html += '<div class="datepicker-weekdays">';
        const weekdays = this.getWeekdaysOrder();
        weekdays.forEach(day => {
            html += `<div class="datepicker-weekday">${this.options.weekdaysShort[day]}</div>`;
        });
        html += '</div>';

        // Days grid
        html += '<div class="datepicker-days" role="grid">';
        html += this.renderDays();
        html += '</div>';

        // Footer buttons
        if (this.options.todayButton || this.options.clearButton) {
            html += '<div class="datepicker-footer">';
            
            if (this.options.todayButton) {
                html += `
                    <button type="button" class="btn btn-sm btn-ghost" data-action="today">
                        Today
                    </button>
                `;
            }
            
            if (this.options.clearButton) {
                html += `
                    <button type="button" class="btn btn-sm btn-ghost" data-action="clear">
                        Clear
                    </button>
                `;
            }
            
            html += '</div>';
        }

        this.calendar.innerHTML = html;
        this.attachCalendarEvents();
    }

    /**
     * Render days grid
     */
    renderDays() {
        const year = this.viewDate.getFullYear();
        const month = this.viewDate.getMonth();
        const firstDay = new Date(year, month, 1);
        const lastDay = new Date(year, month + 1, 0);
        const daysInMonth = lastDay.getDate();
        const startingDayOfWeek = firstDay.getDay();

        // Adjust for start day option
        let startOffset = startingDayOfWeek - this.options.startDay;
        if (startOffset < 0) startOffset += 7;

        let html = '';
        let dayCount = 1;
        const totalCells = Math.ceil((daysInMonth + startOffset) / 7) * 7;

        for (let i = 0; i < totalCells; i++) {
            if (i < startOffset || dayCount > daysInMonth) {
                html += '<div class="datepicker-day datepicker-day-empty"></div>';
            } else {
                const date = new Date(year, month, dayCount);
                const classes = ['datepicker-day'];
                const isDisabled = this.isDateDisabled(date);
                const isSelected = this.selectedDate && this.isSameDay(date, this.selectedDate);
                const isToday = this.isSameDay(date, new Date());

                if (isDisabled) classes.push('datepicker-day-disabled');
                if (isSelected) classes.push('datepicker-day-selected');
                if (isToday) classes.push('datepicker-day-today');

                html += `
                    <button 
                        type="button" 
                        class="${classes.join(' ')}"
                        data-date="${this.formatDate(date, 'YYYY-MM-DD')}"
                        ${isDisabled ? 'disabled' : ''}
                        role="gridcell"
                        aria-label="${this.formatDate(date, 'MMMM DD, YYYY')}"
                        ${isSelected ? 'aria-selected="true"' : ''}
                    >
                        ${dayCount}
                    </button>
                `;

                dayCount++;
            }
        }

        return html;
    }

    /**
     * Attach calendar event listeners
     */
    attachCalendarEvents() {
        // Navigation buttons
        this.calendar.querySelectorAll('[data-action]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const action = btn.dataset.action;

                switch (action) {
                    case 'prev-month':
                        this.previousMonth();
                        break;
                    case 'next-month':
                        this.nextMonth();
                        break;
                    case 'today':
                        this.selectToday();
                        break;
                    case 'clear':
                        this.clear();
                        break;
                }
            });
        });

        // Day selection
        this.calendar.querySelectorAll('.datepicker-day:not(.datepicker-day-disabled):not(.datepicker-day-empty)').forEach(day => {
            day.addEventListener('click', (e) => {
                e.stopPropagation();
                const dateStr = day.dataset.date;
                if (dateStr) {
                    this.selectDate(this.parseDate(dateStr));
                }
            });

            // Keyboard navigation
            day.addEventListener('keydown', (e) => {
                this.handleDayKeyboard(e, day);
            });
        });
    }

    /**
     * Handle keyboard navigation on days
     */
    handleDayKeyboard(e, dayElement) {
        const days = Array.from(this.calendar.querySelectorAll('.datepicker-day:not(.datepicker-day-disabled):not(.datepicker-day-empty)'));
        const currentIndex = days.indexOf(dayElement);

        let nextIndex = -1;

        switch (e.key) {
            case 'ArrowLeft':
                e.preventDefault();
                nextIndex = currentIndex - 1;
                break;
            case 'ArrowRight':
                e.preventDefault();
                nextIndex = currentIndex + 1;
                break;
            case 'ArrowUp':
                e.preventDefault();
                nextIndex = currentIndex - 7;
                break;
            case 'ArrowDown':
                e.preventDefault();
                nextIndex = currentIndex + 7;
                break;
            case 'Home':
                e.preventDefault();
                nextIndex = 0;
                break;
            case 'End':
                e.preventDefault();
                nextIndex = days.length - 1;
                break;
            case 'Enter':
            case ' ':
                e.preventDefault();
                dayElement.click();
                return;
        }

        if (nextIndex >= 0 && nextIndex < days.length) {
            days[nextIndex].focus();
        }
    }

    /**
     * Get weekdays in correct order based on startDay
     */
    getWeekdaysOrder() {
        const days = [0, 1, 2, 3, 4, 5, 6];
        const start = this.options.startDay;
        return [...days.slice(start), ...days.slice(0, start)];
    }

    /**
     * Check if date is disabled
     */
    isDateDisabled(date) {
        // Check min date
        if (this.options.minDate && date < this.options.minDate) {
            return true;
        }

        // Check max date
        if (this.options.maxDate && date > this.options.maxDate) {
            return true;
        }

        // Check disabled days
        if (this.options.disabledDays.includes(date.getDay())) {
            return true;
        }

        // Check disabled dates
        const dateStr = this.formatDate(date, 'YYYY-MM-DD');
        if (this.options.disabledDates.includes(dateStr)) {
            return true;
        }

        return false;
    }

    /**
     * Check if two dates are the same day
     */
    isSameDay(date1, date2) {
        return date1.getFullYear() === date2.getFullYear() &&
               date1.getMonth() === date2.getMonth() &&
               date1.getDate() === date2.getDate();
    }

    /**
     * Navigate to previous month
     */
    previousMonth() {
        this.viewDate.setMonth(this.viewDate.getMonth() - 1);
        this.render();
    }

    /**
     * Navigate to next month
     */
    nextMonth() {
        this.viewDate.setMonth(this.viewDate.getMonth() + 1);
        this.render();
    }

    /**
     * Select today's date
     */
    selectToday() {
        this.selectDate(new Date());
    }

    /**
     * Select a date
     */
    selectDate(date) {
        if (this.isDateDisabled(date)) return;

        this.selectedDate = date;
        this.viewDate = new Date(date);
        
        // Update input
        this.input.value = this.formatDate(date, this.options.format);

        // Trigger change event
        const changeEvent = new Event('change', { bubbles: true });
        this.input.dispatchEvent(changeEvent);

        // Callback
        if (this.options.onSelect) {
            this.options.onSelect(date);
        }

        if (this.options.onChange) {
            this.options.onChange(date);
        }

        // Close if configured
        if (this.options.closeOnSelect) {
            this.close();
        } else {
            this.render();
        }
    }

    /**
     * Clear selection
     */
    clear() {
        this.selectedDate = null;
        this.input.value = '';

        // Trigger change event
        const changeEvent = new Event('change', { bubbles: true });
        this.input.dispatchEvent(changeEvent);

        // Callback
        if (this.options.onChange) {
            this.options.onChange(null);
        }

        this.render();
    }

    /**
     * Open calendar
     */
    open() {
        if (this.isOpen) return;

        this.isOpen = true;
        this.render();
        this.calendar.style.display = 'block';
        
        // Force reflow for animation
        this.calendar.offsetHeight;
        
        this.calendar.classList.add('show');
        this.updatePosition();

        // Focus first day
        setTimeout(() => {
            const firstDay = this.calendar.querySelector('.datepicker-day:not(.datepicker-day-disabled):not(.datepicker-day-empty)');
            if (firstDay) firstDay.focus();
        }, 50);

        // Callback
        if (this.options.onOpen) {
            this.options.onOpen(this);
        }
    }

    /**
     * Close calendar
     */
    close() {
        if (!this.isOpen) return;

        this.isOpen = false;
        this.calendar.classList.remove('show');

        // Hide after animation
        setTimeout(() => {
            if (!this.isOpen) {
                this.calendar.style.display = 'none';
            }
        }, 200);

        // Callback
        if (this.options.onClose) {
            this.options.onClose(this);
        }
    }

    /**
     * Toggle calendar
     */
    toggle() {
        if (this.isOpen) {
            this.close();
        } else {
            this.open();
        }
    }

    /**
     * Update calendar position
     */
    updatePosition() {
        const inputRect = this.input.getBoundingClientRect();
        const calendarRect = this.calendar.getBoundingClientRect();
        const viewport = {
            width: window.innerWidth,
            height: window.innerHeight
        };

        // Parse position
        const [vPos, hPos] = this.options.position.split('-');

        // Calculate vertical position
        let top = 0;
        if (vPos === 'bottom') {
            top = inputRect.bottom + 4;
        } else if (vPos === 'top') {
            top = inputRect.top - calendarRect.height - 4;
        }

        // Calculate horizontal position
        let left = 0;
        if (hPos === 'start') {
            left = inputRect.left;
        } else if (hPos === 'end') {
            left = inputRect.right - calendarRect.width;
        } else if (hPos === 'center') {
            left = inputRect.left + (inputRect.width / 2) - (calendarRect.width / 2);
        }

        // Adjust if calendar goes outside viewport
        if (left + calendarRect.width > viewport.width) {
            left = viewport.width - calendarRect.width - 16;
        }
        if (left < 16) {
            left = 16;
        }

        if (top + calendarRect.height > viewport.height) {
            // Flip to top if bottom doesn't fit
            top = inputRect.top - calendarRect.height - 4;
        }
        if (top < 16) {
            top = 16;
        }

        // Apply position
        this.calendar.style.position = 'fixed';
        this.calendar.style.top = `${top}px`;
        this.calendar.style.left = `${left}px`;
        this.calendar.style.zIndex = '1000';
    }

    /**
     * Parse date from string
     */
    parseDate(dateStr) {
        if (dateStr instanceof Date) {
            return dateStr;
        }

        if (typeof dateStr === 'string') {
            // Try parsing YYYY-MM-DD format
            const parts = dateStr.split('-');
            if (parts.length === 3) {
                const year = parseInt(parts[0]);
                const month = parseInt(parts[1]) - 1;
                const day = parseInt(parts[2]);
                return new Date(year, month, day);
            }

            // Try native Date parsing
            const date = new Date(dateStr);
            if (!isNaN(date.getTime())) {
                return date;
            }
        }

        return null;
    }

    /**
     * Format date to string
     */
    formatDate(date, format) {
        const year = date.getFullYear();
        const month = date.getMonth();
        const day = date.getDate();

        const map = {
            'YYYY': year,
            'MM': String(month + 1).padStart(2, '0'),
            'M': month + 1,
            'MMMM': ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'][month],
            'MMM': this.options.monthsShort[month],
            'DD': String(day).padStart(2, '0'),
            'D': day
        };

        let result = format;
        for (const [key, value] of Object.entries(map)) {
            result = result.replace(key, value);
        }

        return result;
    }

    /**
     * Get selected date
     */
    getDate() {
        return this.selectedDate;
    }

    /**
     * Set date
     */
    setDate(date) {
        const parsed = this.parseDate(date);
        if (parsed) {
            this.selectDate(parsed);
        }
    }

    /**
     * Destroy date picker
     */
    destroy() {
        this.close();
        
        if (this.calendar) {
            this.calendar.remove();
        }

        // Remove readonly attribute
        this.input.removeAttribute('readonly');
        this.input.style.cursor = '';

        // Clear references
        this.input = null;
        this.calendar = null;
    }
}

/**
 * Initialize date picker on input
 * @param {string|HTMLElement} inputSelector - Input selector or element
 * @param {Object} options - Configuration options
 * @returns {SAMSDatePicker} Date picker instance
 */
function initDatePicker(inputSelector, options = {}) {
    return new SAMSDatePicker(inputSelector, options);
}

/**
 * Initialize all date pickers with data-datepicker attribute
 */
function initAllDatePickers() {
    const inputs = document.querySelectorAll('[data-datepicker]');
    const datepickers = [];

    inputs.forEach(input => {
        const format = input.dataset.format || 'YYYY-MM-DD';
        const minDate = input.dataset.minDate || null;
        const maxDate = input.dataset.maxDate || null;

        const datepicker = new SAMSDatePicker(input, {
            format,
            minDate,
            maxDate
        });

        datepickers.push(datepicker);
    });

    return datepickers;
}

// Auto-initialize on DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAllDatePickers);
} else {
    initAllDatePickers();
}

// Export for use
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { SAMSDatePicker, initDatePicker, initAllDatePickers };
}

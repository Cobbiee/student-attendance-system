# UI Evaluation Checklist

**Device Support & Responsiveness**

### Mobile (375px - iPhone SE/Pixel)
- [ ] Navigation menu collapses into hamburger/drawer
- [ ] Tables scroll horizontally (no broken layout)
- [ ] Buttons are touch-friendly (min 44x44px target)
- [ ] Fonts are readable (min 16px for body text)
- [ ] Forms stack vertically

### Tablet (768px - iPad)
- [ ] Sidebar behavior (Visible or Collapsed?)
- [ ] Dashboard grid adjusts (2 columns instead of 4)
- [ ] Charts resize correctly
- [ ] Modals fit within screen boundaries

### Desktop (1280px+)
- [ ] Sidebar fully expanded
- [ ] Dashboard grid uses full width (4 columns)
- [ ] Whitespace is balanced (not too sparse)

---

**Interactive Elements**

- [ ] **Buttons:** Hover states are visible
- [ ] **Forms:** Validation errors appear near invalid fields
- [ ] **Dropdowns:** Open/close smoothly, don't clip off-screen
- [ ] **Modals:** Can be closed via 'X', clicking outside, or ESC key
- [ ] **Toasts:** Notifications appear and auto-dismiss

---

**Accessibility (WCAG 2.1 AA)**

- [ ] **Contrast:** Text has 4.5:1 contrast ratio against background
- [ ] **Keyboard Nav:** Can Tab through all form inputs and links
- [ ] **Focus Indicators:** Visible outline on focused elements
- [ ] **Alt Text:** All images have meaningful `alt` attributes
- [ ] **ARIA:** Screen readers announce dynamic content (e.g., "Attendance Saved")

---

**Cross-Browser Compatibility**

- [ ] **Chrome:** ✅ Verified
- [ ] **Firefox:**
- [ ] **Edge:**
- [ ] **Safari:**

---

**Issues Log**
| ID | Priority | Issue Description | Browser/Device |
|----|----------|-------------------|----------------|
| 1 | High | Example: Table headers misaligned on mobile | Mobile Safari |
| 2 | | | |
| 3 | | | |

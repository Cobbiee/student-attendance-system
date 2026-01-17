# System Redesign: DocBridge-Inspired Modern UI

## Overview

This design document outlines the comprehensive redesign of the Student Attendance Management System (SAMS) to align with the modern, clean aesthetic of the DocBridge application. The redesign maintains the institutional branding of the Nursing and Midwifery Training College while adopting a contemporary, professional interface that emphasizes usability, visual hierarchy, and clean design patterns.

## Design Goals

### Primary Objectives
- Transform the current green/brown institutional theme to a modern, light interface with blue accents
- Implement clean, minimalist sidebar navigation with improved visual hierarchy
- Redesign all UI components to match DocBridge's contemporary aesthetic
- Maintain institutional branding while modernizing the visual presentation
- Ensure responsive design across all device sizes
- Improve user experience through better spacing, typography, and visual feedback

### Design Principles
- **Clarity**: Clean layouts with ample white space and clear visual hierarchy
- **Consistency**: Unified design language across all components and pages
- **Efficiency**: Streamlined workflows with intuitive navigation patterns
- **Accessibility**: High contrast ratios and readable typography
- **Modernization**: Contemporary UI patterns aligned with current design standards

## Visual Design System

### Color Palette

The new color scheme shifts from the institutional green/brown palette to a modern, professional blue-based system while maintaining brand identity through strategic color usage.

#### Primary Colors

| Color Name | Hex Code | Usage |
|------------|----------|-------|
| Primary Blue | #0EA5E9 | Primary actions, active states, links, key UI elements |
| Primary Blue Dark | #0284C7 | Hover states, pressed buttons, emphasis |
| Primary Blue Light | #38BDF8 | Light backgrounds, subtle highlights |
| Primary Blue Pale | #E0F2FE | Very light backgrounds, selected states |

#### Neutral Colors

| Color Name | Hex Code | Usage |
|------------|----------|-------|
| White | #FFFFFF | Primary backgrounds, cards, content areas |
| Gray 50 | #F8FAFC | Page backgrounds, subtle sections |
| Gray 100 | #F1F5F9 | Sidebar background, hover states |
| Gray 200 | #E2E8F0 | Borders, dividers, disabled states |
| Gray 300 | #CBD5E1 | Secondary borders, inactive elements |
| Gray 400 | #94A3B8 | Placeholder text, subtle icons |
| Gray 500 | #64748B | Secondary text, icons |
| Gray 600 | #475569 | Body text, primary content |
| Gray 700 | #334155 | Headings, emphasis text |
| Gray 800 | #1E293B | Dark headings, primary text |
| Gray 900 | #0F172A | Darkest text, high emphasis |

#### Status Colors

| Color Name | Hex Code | Usage |
|------------|----------|-------|
| Success Green | #10B981 | Present status, success messages, positive indicators |
| Success Light | #D1FAE5 | Success backgrounds, light status badges |
| Warning Yellow | #F59E0B | Late status, warning messages, caution indicators |
| Warning Light | #FEF3C7 | Warning backgrounds, light warning badges |
| Error Red | #EF4444 | Absent status, error messages, critical indicators |
| Error Light | #FEE2E2 | Error backgrounds, light error badges |
| Info Blue | #3B82F6 | Informational messages, neutral indicators |
| Info Light | #DBEAFE | Info backgrounds, light info badges |
| Cancelled Gray | #6B7280 | Cancelled or closed status |
| Cancelled Light | #F3F4F6 | Cancelled backgrounds |

#### Institutional Accent Colors (Limited Use)

| Color Name | Hex Code | Usage |
|------------|----------|-------|
| Institutional Green | #2D5016 | Logo area, institutional badges, special occasions |
| Institutional Gold | #FFD700 | Accents, institutional motto, awards |

### Typography

#### Font Families

**Primary Font**: Inter (sans-serif)
- Usage: Body text, UI elements, forms, tables
- Weights: 400 (Regular), 500 (Medium), 600 (Semibold), 700 (Bold)
- Characteristics: Clean, highly readable, optimized for digital interfaces

**Secondary Font**: Poppins (sans-serif)
- Usage: Headings, titles, page headers, emphasis
- Weights: 500 (Medium), 600 (Semibold), 700 (Bold), 800 (Extra Bold)
- Characteristics: Modern, friendly, strong visual hierarchy

**Monospace Font**: 'SF Mono', 'Monaco', 'Courier New' (monospace)
- Usage: Student IDs, codes, technical data
- Weight: 400 (Regular)

#### Typography Scale

| Element | Font Family | Size | Weight | Line Height | Usage |
|---------|-------------|------|--------|-------------|-------|
| Display Large | Poppins | 36px | 700 | 1.2 | Hero sections, major page titles |
| Display Medium | Poppins | 30px | 700 | 1.3 | Section headers, dashboard titles |
| Heading 1 | Poppins | 24px | 600 | 1.3 | Page titles, main headings |
| Heading 2 | Poppins | 20px | 600 | 1.4 | Card headers, section titles |
| Heading 3 | Poppins | 18px | 600 | 1.4 | Subsection headers |
| Heading 4 | Inter | 16px | 600 | 1.5 | Small section headers |
| Body Large | Inter | 16px | 400 | 1.6 | Large body text, important content |
| Body Regular | Inter | 15px | 400 | 1.6 | Default body text, descriptions |
| Body Small | Inter | 14px | 400 | 1.5 | Secondary text, labels |
| Caption | Inter | 13px | 400 | 1.4 | Captions, helper text, meta information |
| Tiny | Inter | 12px | 400 | 1.4 | Very small text, timestamps, badges |

### Spacing System

Consistent spacing creates visual rhythm and improves scanability.

| Token | Value | Usage |
|-------|-------|-------|
| space-2 | 2px | Minimal gaps, tight spacing |
| space-4 | 4px | Very small spacing, badge padding |
| space-6 | 6px | Small spacing, icon gaps |
| space-8 | 8px | Base small spacing, button padding vertical |
| space-10 | 10px | Compact spacing |
| space-12 | 12px | Default spacing, form field gaps |
| space-16 | 16px | Medium spacing, card padding small |
| space-20 | 20px | Comfortable spacing |
| space-24 | 24px | Large spacing, section gaps |
| space-32 | 32px | Extra large spacing, card padding |
| space-40 | 40px | Major section spacing |
| space-48 | 48px | Large section padding |
| space-64 | 64px | Extra large section spacing |

### Border Radius

| Token | Value | Usage |
|-------|-------|-------|
| radius-sm | 4px | Small elements, badges |
| radius-md | 6px | Buttons, inputs, small cards |
| radius-lg | 8px | Cards, modals, larger components |
| radius-xl | 12px | Large cards, prominent containers |
| radius-2xl | 16px | Hero sections, feature cards |
| radius-full | 9999px | Circular elements, pills, status badges |

### Shadows

| Level | CSS Shadow | Usage |
|-------|------------|-------|
| Shadow XS | 0 1px 2px rgba(0,0,0,0.05) | Subtle elevation, inputs |
| Shadow SM | 0 1px 3px rgba(0,0,0,0.1), 0 1px 2px rgba(0,0,0,0.06) | Small cards, dropdowns |
| Shadow MD | 0 4px 6px rgba(0,0,0,0.07), 0 2px 4px rgba(0,0,0,0.05) | Cards, hover states |
| Shadow LG | 0 10px 15px rgba(0,0,0,0.1), 0 4px 6px rgba(0,0,0,0.05) | Modals, elevated cards |
| Shadow XL | 0 20px 25px rgba(0,0,0,0.1), 0 10px 10px rgba(0,0,0,0.04) | Large modals, major overlays |
| Shadow 2XL | 0 25px 50px rgba(0,0,0,0.15) | Maximum elevation, key dialogs |

## Layout Architecture

### Overall Application Structure

The application follows a standard dashboard layout with persistent sidebar navigation and a main content area.

#### Layout Grid

```
┌────────────────────────────────────────────────────────┐
│                    Top Bar (if needed)                  │
├──────────┬─────────────────────────────────────────────┤
│          │                                              │
│          │                                              │
│  Sidebar │          Main Content Area                  │
│          │                                              │
│          │                                              │
│          │                                              │
└──────────┴─────────────────────────────────────────────┘
```

#### Dimensions

| Element | Desktop | Tablet | Mobile |
|---------|---------|--------|--------|
| Sidebar Width | 280px | 80px (collapsed) | Full width (overlay) |
| Sidebar Collapsed | 80px | 80px | - |
| Content Max Width | Fluid (with padding) | Fluid | 100% |
| Content Padding | 32px | 24px | 16px |

### Sidebar Navigation

The sidebar is the primary navigation element, inspired by DocBridge's clean, minimalist approach.

#### Visual Structure

**Sidebar Background**: Gray 100 (#F1F5F9)
**Sidebar Width**: 280px (expanded), 80px (collapsed)
**Sidebar Padding**: 24px horizontal, 24px vertical

#### Sidebar Sections

The sidebar is divided into three main sections:

**1. Header Section**
- Logo and application branding
- Institutional logo (80px x 80px)
- Application name "SAMS"
- Tagline (optional, small text)
- Padding: 24px

**2. Navigation Menu Section**
- Scrollable list of navigation items
- Grouped by functional areas (optional)
- Flexible height
- Padding: 16px horizontal

**3. Footer Section**
- User profile information
- User avatar (circular, 40px diameter)
- User name and role
- Logout button
- Collapse/expand toggle
- Padding: 24px

#### Navigation Items

Each navigation item consists of an icon and text label.

**Item Structure**:
- Height: 44px
- Padding: 12px horizontal, 10px vertical
- Border radius: 8px
- Gap between icon and text: 12px
- Font: Inter, 15px, weight 500

**Icon**:
- Size: 20px x 20px
- Color (inactive): Gray 500 (#64748B)
- Color (active): Primary Blue (#0EA5E9)

**Text**:
- Color (inactive): Gray 700 (#334155)
- Color (active): Primary Blue (#0EA5E9)
- Font weight (inactive): 500
- Font weight (active): 600

**States**:

| State | Background | Text Color | Icon Color | Border |
|-------|------------|------------|------------|--------|
| Default | Transparent | Gray 700 | Gray 500 | None |
| Hover | Gray 200 (#E2E8F0) | Gray 800 | Gray 600 | None |
| Active | Primary Blue Pale (#E0F2FE) | Primary Blue | Primary Blue | 2px left border, Primary Blue |
| Focus | Gray 200 with outline | Gray 800 | Gray 600 | 2px outline |

**Collapsed State**:
- Show icon only (centered)
- Width: 80px
- Tooltip on hover showing full text
- Icon size: 22px

#### Navigation Menu Items (Admin)

1. Dashboard - Icon: Home/Dashboard
2. Users Management - Icon: Users/People
3. Students - Icon: Academic Cap/Student
4. Programmes & Classes - Icon: Library/Building
5. Courses - Icon: Book Open
6. Attendance Rules - Icon: Settings/Cog
7. Reports & Analytics - Icon: Chart Bar/Analytics
8. System Logs - Icon: Document Text/List

#### Navigation Menu Items (Tutor)

1. Dashboard - Icon: Home/Dashboard
2. Mark Attendance - Icon: Checkmark Circle
3. Attendance History - Icon: Clock/History
4. My Courses - Icon: Book Open
5. Reports - Icon: Chart Bar

#### User Profile Section

Located at the bottom of the sidebar.

**Visual Design**:
- Background: White with subtle shadow
- Border radius: 12px
- Padding: 16px
- Margin: 16px

**Avatar**:
- Size: 40px diameter
- Background: Primary Blue gradient
- Text: Initials in white, 16px, weight 600
- Border: 2px white

**User Info**:
- Name: Gray 800, 14px, weight 600
- Role: Gray 500, 13px, weight 400
- Line spacing: 4px between name and role

**Toggle Button**:
- Text: "Collapse" or "Expand"
- Icon: Chevron left/right
- Style: Ghost button
- Font size: 13px
- Color: Gray 600

**Logout Button**:
- Full width
- Height: 36px
- Background: Transparent
- Border: 1px solid Gray 300
- Color: Gray 700
- Hover: Background Gray 200
- Font size: 14px
- Icon: Logout/Sign Out

### Main Content Area

#### Content Container

**Background**: Gray 50 (#F8FAFC)
**Padding**: 32px (desktop), 24px (tablet), 16px (mobile)
**Max Width**: Fluid with responsive padding
**Min Height**: 100vh minus header

#### Page Header

Every page includes a consistent header structure.

**Structure**:
- Background: White
- Border radius: 12px
- Padding: 24px 32px
- Margin bottom: 24px
- Shadow: SM

**Components**:

**Page Title**:
- Font: Poppins, 24px, weight 600
- Color: Gray 800
- Margin bottom: 8px

**Title Badge** (optional, for counts):
- Display inline next to title
- Background: Primary Blue Pale
- Color: Primary Blue
- Padding: 4px 12px
- Border radius: Full
- Font: Inter, 14px, weight 600
- Margin left: 12px

**Subtitle/Breadcrumb**:
- Font: Inter, 14px, weight 400
- Color: Gray 500
- Margin bottom: 0

**Action Buttons** (if needed):
- Aligned to right
- Primary button style
- Height: 40px

#### Content Cards

Primary content container for sections within a page.

**Visual Design**:
- Background: White
- Border radius: 12px
- Padding: 24px (mobile: 16px)
- Shadow: SM
- Margin bottom: 24px

**Card Header**:
- Font: Poppins, 18px, weight 600
- Color: Gray 800
- Margin bottom: 20px
- Border bottom: 1px solid Gray 200
- Padding bottom: 16px

**Card Body**:
- Padding: 0 (use content spacing)
- Color: Gray 600

### Responsive Behavior

#### Breakpoints

| Breakpoint | Width | Layout Changes |
|------------|-------|----------------|
| Mobile | < 768px | Sidebar becomes overlay, single column content |
| Tablet | 768px - 1024px | Sidebar collapsed by default, adjusted spacing |
| Desktop | 1024px - 1440px | Full layout with expanded sidebar |
| Large Desktop | > 1440px | Maximum content width with centering |

#### Mobile Navigation

- Sidebar becomes full-screen overlay
- Hamburger menu button in top-left corner
- Overlay background: Semi-transparent black (rgba(0,0,0,0.5))
- Sidebar slides in from left
- Close button or swipe gesture to dismiss
- Menu items stack vertically with full width

## Component Design Specifications

### Buttons

Buttons are primary interaction elements with clear visual hierarchy.

#### Primary Button

**Visual Design**:
- Background: Primary Blue (#0EA5E9)
- Color: White
- Height: 44px (large), 40px (medium), 36px (small)
- Padding: 12px 24px (large), 10px 20px (medium), 8px 16px (small)
- Border radius: 8px
- Font: Inter, 15px (medium: 14px, small: 13px), weight 600
- Shadow: SM
- Transition: All 200ms ease

**States**:
- Hover: Background Primary Blue Dark (#0284C7), shadow MD, slight lift (translateY -1px)
- Active: Background Primary Blue Dark, shadow XS, no lift
- Disabled: Background Gray 300, Color Gray 500, no shadow, cursor not-allowed
- Focus: 2px outline, Primary Blue Light, offset 2px

**With Icon**:
- Icon size: 18px (medium), 16px (small)
- Gap between icon and text: 8px
- Icon color matches text color

#### Secondary Button

**Visual Design**:
- Background: White
- Color: Gray 700
- Border: 1px solid Gray 300
- Height: 44px (large), 40px (medium), 36px (small)
- Padding: 12px 24px (large), 10px 20px (medium), 8px 16px (small)
- Border radius: 8px
- Font: Inter, 15px (medium: 14px, small: 13px), weight 600
- Shadow: XS

**States**:
- Hover: Background Gray 100, border Gray 400
- Active: Background Gray 200, border Gray 400
- Disabled: Background Gray 100, Color Gray 400, border Gray 200, cursor not-allowed
- Focus: 2px outline, Gray 400, offset 2px

#### Ghost Button

**Visual Design**:
- Background: Transparent
- Color: Gray 600
- Border: None
- Height: 40px (medium), 36px (small)
- Padding: 10px 16px (medium), 8px 12px (small)
- Border radius: 6px
- Font: Inter, 14px (small: 13px), weight 500

**States**:
- Hover: Background Gray 100
- Active: Background Gray 200
- Disabled: Color Gray 400, cursor not-allowed
- Focus: Background Gray 100, 2px outline, Gray 300

#### Danger Button

**Visual Design**:
- Background: Error Red (#EF4444)
- Color: White
- Height: 40px
- Padding: 10px 20px
- Border radius: 8px
- Font: Inter, 14px, weight 600
- Shadow: SM

**States**:
- Hover: Background darker red (#DC2626), shadow MD
- Active: Background darker red, shadow XS
- Disabled: Background Gray 300, Color Gray 500, cursor not-allowed

#### Button Variations

**Full Width**:
- Width: 100%
- Used in forms, mobile layouts

**Icon Only**:
- Square aspect ratio (40px x 40px for medium)
- Padding: 10px
- Icon centered

**Button Group**:
- Multiple buttons side by side
- Gap: 12px between buttons
- Responsive: Stack on mobile

### Form Elements

Form elements maintain consistency and provide clear interaction feedback.

#### Text Input

**Visual Design**:
- Height: 44px
- Padding: 12px 16px
- Background: White
- Border: 1px solid Gray 300
- Border radius: 8px
- Font: Inter, 15px, weight 400
- Color: Gray 800
- Placeholder color: Gray 400
- Transition: Border 200ms ease

**States**:
- Focus: Border Primary Blue (2px), shadow outline Primary Blue Light
- Error: Border Error Red (2px), shadow outline Error Light
- Disabled: Background Gray 100, border Gray 200, color Gray 500, cursor not-allowed
- Read-only: Background Gray 50, border Gray 200

**With Icon**:
- Icon position: Left or right, 16px from edge
- Icon size: 20px
- Icon color: Gray 400
- Input padding adjusted: 12px 44px (side with icon)

#### Label

**Visual Design**:
- Font: Inter, 14px, weight 600
- Color: Gray 700
- Margin bottom: 8px
- Display: Block

**Required Indicator**:
- Red asterisk (*) after label text
- Color: Error Red
- Font weight: 600

#### Helper Text

**Visual Design**:
- Font: Inter, 13px, weight 400
- Color: Gray 500
- Margin top: 6px

#### Error Message

**Visual Design**:
- Font: Inter, 13px, weight 500
- Color: Error Red
- Margin top: 6px
- Display with error icon (optional)

#### Select Dropdown

**Visual Design**:
- Same as text input
- Chevron down icon on right (Gray 400)
- Icon size: 18px
- Icon position: 16px from right edge

**Dropdown Menu**:
- Background: White
- Border: 1px solid Gray 200
- Border radius: 8px
- Shadow: LG
- Max height: 320px with scroll
- Padding: 8px

**Dropdown Item**:
- Height: 40px
- Padding: 10px 16px
- Font: Inter, 14px, weight 400
- Color: Gray 700
- Border radius: 6px (within dropdown)

**Item States**:
- Hover: Background Gray 100
- Selected: Background Primary Blue Pale, color Primary Blue, weight 600
- Active (keyboard): Background Gray 100, outline 2px Primary Blue

#### Checkbox

**Visual Design**:
- Size: 20px x 20px
- Border: 2px solid Gray 300
- Border radius: 4px
- Background: White
- Cursor: Pointer

**Checked State**:
- Background: Primary Blue
- Border: Primary Blue
- Checkmark: White, centered, bold

**States**:
- Hover: Border Gray 400
- Focus: Outline 2px Primary Blue Light
- Disabled: Background Gray 100, border Gray 200, cursor not-allowed

**With Label**:
- Label font: Inter, 14px, weight 400
- Label color: Gray 700
- Gap: 10px
- Vertical alignment: Center

#### Radio Button

**Visual Design**:
- Size: 20px x 20px
- Border: 2px solid Gray 300
- Border radius: Full (circular)
- Background: White
- Cursor: Pointer

**Selected State**:
- Border: Primary Blue
- Inner dot: 10px diameter, Primary Blue, centered

**States**: Same as checkbox

#### Textarea

**Visual Design**:
- Same as text input
- Min height: 120px
- Resize: Vertical only
- Padding: 12px 16px
- Line height: 1.6

#### Form Layout

**Form Group**:
- Margin bottom: 24px
- Display: Block

**Form Row** (side by side inputs):
- Display: Grid or Flex
- Gap: 16px
- Responsive: Stack on mobile (< 768px)

**Form Actions**:
- Margin top: 32px
- Button alignment: Right (desktop), full width (mobile)
- Gap between buttons: 12px

### Tables

Tables display structured data with clear hierarchy and interactive elements.

#### Table Container

**Visual Design**:
- Background: White
- Border radius: 12px
- Shadow: SM
- Overflow: Auto (horizontal scroll on mobile)

#### Table Header

**Above Table** (search, filters):
- Padding: 20px 24px
- Border bottom: 1px solid Gray 200
- Display: Flex, space between
- Align items: Center

**Search Input**:
- Width: 320px (desktop), full (mobile)
- Height: 40px
- Placeholder: "Search..."
- Icon: Magnifying glass (left side)

**Filter Button**:
- Secondary button style
- Icon: Filter/Funnel
- Text: "Filters"
- Badge with count (if filters applied)

#### Table Structure

**Table Element**:
- Width: 100%
- Border collapse: Separate
- Border spacing: 0

**Table Head**:
- Background: Gray 50
- Border bottom: 1px solid Gray 200

**Table Head Cell (th)**:
- Padding: 16px 20px
- Font: Inter, 13px, weight 600
- Color: Gray 700
- Text align: Left
- Text transform: Uppercase
- Letter spacing: 0.5px

**Sortable Column**:
- Cursor: Pointer
- Display icon on hover/active
- Sort icon: Chevron up/down
- Icon size: 14px
- Icon color: Gray 400 (inactive), Primary Blue (active)
- Icon position: After text with 6px gap

**Table Body Row**:
- Border bottom: 1px solid Gray 200
- Transition: Background 150ms ease

**Row States**:
- Default: Background White
- Hover: Background Gray 50
- Selected: Background Primary Blue Pale

**Table Cell (td)**:
- Padding: 16px 20px
- Font: Inter, 14px, weight 400
- Color: Gray 600
- Vertical align: Middle

**Actions Column**:
- Text align: Right
- Button group with icon buttons
- Gap: 8px between buttons

#### Table Components

**Status Badge in Table**:
- Display: Inline-flex
- Padding: 4px 10px
- Border radius: Full
- Font: Inter, 12px, weight 600
- Text transform: Uppercase
- Letter spacing: 0.3px

**Status Colors**:
- Present/Open: Success Light background, Success Green text
- Absent/Cancelled: Error Light background, Error Red text
- Late/Warning: Warning Light background, Warning Yellow text
- Closed/Completed: Cancelled Light background, Cancelled Gray text

**Progress Bar in Table**:
- Width: 100px
- Height: 8px
- Background: Gray 200
- Border radius: Full
- Overflow: Hidden

**Progress Fill**:
- Height: 100%
- Background: Primary Blue
- Border radius: Full
- Transition: Width 300ms ease

**Progress with Label**:
- Display: Flex, align items center
- Gap: 8px
- Progress bar width: Flexible
- Label font: Inter, 12px, weight 600, color Gray 600

#### Empty State

**Visual Design**:
- Padding: 64px 24px
- Text align: Center
- Color: Gray 500

**Icon**:
- Size: 48px
- Color: Gray 300
- Margin bottom: 16px

**Text**:
- Font: Inter, 15px, weight 500
- Color: Gray 600
- Margin bottom: 8px

**Subtext**:
- Font: Inter, 14px, weight 400
- Color: Gray 500

#### Pagination

**Container**:
- Padding: 20px 24px
- Border top: 1px solid Gray 200
- Display: Flex
- Justify content: Space between
- Align items: Center

**Page Info**:
- Font: Inter, 14px, weight 400
- Color: Gray 600
- Text: "Showing X to Y of Z results"

**Page Controls**:
- Display: Flex
- Gap: 8px
- Align items: Center

**Page Button**:
- Width: 36px
- Height: 36px
- Border: 1px solid Gray 300
- Border radius: 6px
- Background: White
- Color: Gray 700
- Font: Inter, 14px, weight 500
- Cursor: Pointer

**Page Button States**:
- Hover: Background Gray 100
- Active (current page): Background Primary Blue, color White, border Primary Blue
- Disabled: Background Gray 100, color Gray 400, cursor not-allowed

**Previous/Next Buttons**:
- Width: Auto
- Padding: 8px 12px
- Display icon and text
- Icon: Chevron left/right
- Gap: 6px

### Filter Pills/Tabs

Horizontal filter tabs inspired by DocBridge's "All", "Open", "Cancelled", "Closed" design.

#### Container

**Visual Design**:
- Display: Flex
- Gap: 12px
- Align items: Center
- Padding: 20px 24px (within card or page header)
- Border bottom: 1px solid Gray 200 (optional)

#### Filter Pill

**Visual Design**:
- Height: 36px
- Padding: 8px 16px
- Border radius: Full
- Font: Inter, 14px, weight 600
- Cursor: Pointer
- Transition: All 200ms ease
- Display: Inline-flex
- Align items: Center
- Gap: 6px (between text and count)

**Default State**:
- Background: Gray 100
- Color: Gray 700
- Border: 1px solid transparent

**Active State**:
- Background: Primary Blue
- Color: White
- Border: 1px solid Primary Blue

**Hover State** (inactive pills):
- Background: Gray 200
- Color: Gray 800

**Count Badge**:
- Font: Inter, 13px, weight 700
- Padding: 2px 6px
- Border radius: Full
- Background: rgba(255,255,255,0.3) (on active)
- Background: Gray 300 (on inactive)
- Color: White (on active)
- Color: Gray 600 (on inactive)

#### Filter Variations

**All Filter**:
- Label: "All"
- Count: Total count
- Default active

**Status Filters** (Attendance):
- Present (Green theme)
- Absent (Red theme)
- Late (Yellow theme)

**Status Filters** (Orders/General):
- Open (Green theme)
- Closed (Blue theme)
- Cancelled (Gray theme)

### Status Badges

Small, pill-shaped indicators for status information.

#### Visual Design

**Size**: Small
- Height: 24px
- Padding: 4px 10px
- Font: Inter, 12px, weight 600
- Border radius: Full

**Size**: Medium
- Height: 28px
- Padding: 6px 12px
- Font: Inter, 13px, weight 600
- Border radius: Full

**Size**: Large
- Height: 32px
- Padding: 8px 14px
- Font: Inter, 14px, weight 600
- Border radius: Full

#### Status Variations

**Present / Open / Active**:
- Background: Success Light (#D1FAE5)
- Color: Success Green (#10B981)
- Text: "PRESENT" / "OPEN" / "ACTIVE"

**Absent / Closed**:
- Background: Error Light (#FEE2E2)
- Color: Error Red (#EF4444)
- Text: "ABSENT" / "CLOSED"

**Late / Warning**:
- Background: Warning Light (#FEF3C7)
- Color: Warning Yellow (#F59E0B)
- Text: "LATE" / "WARNING"

**Cancelled / Inactive**:
- Background: Cancelled Light (#F3F4F6)
- Color: Cancelled Gray (#6B7280)
- Text: "CANCELLED" / "INACTIVE"

**Pending / In Progress**:
- Background: Info Light (#DBEAFE)
- Color: Info Blue (#3B82F6)
- Text: "PENDING" / "IN PROGRESS"

**With Icon**:
- Icon size: 14px
- Position: Left of text
- Gap: 6px

### Alert Messages

Prominent feedback messages for user actions and system states.

#### Visual Design

**Container**:
- Width: Full width within parent
- Padding: 16px 20px
- Border radius: 8px
- Border: 1px solid (matches type)
- Display: Flex
- Align items: Start
- Gap: 12px
- Margin bottom: 20px

**Icon**:
- Size: 20px
- Position: Left
- Flex shrink: 0

**Content**:
- Flex: 1
- Font: Inter, 14px, weight 400
- Line height: 1.5

**Title** (optional):
- Font: Inter, 14px, weight 600
- Margin bottom: 4px

**Close Button** (optional):
- Position: Right
- Size: 24px
- Icon: X/Close
- Color: Inherit
- Cursor: Pointer
- Hover: Opacity 0.7

#### Alert Types

**Success**:
- Background: Success Light (#D1FAE5)
- Color: Success Green Dark (#059669)
- Border: Success Green (#10B981)
- Icon: Checkmark circle

**Error**:
- Background: Error Light (#FEE2E2)
- Color: Error Red Dark (#DC2626)
- Border: Error Red (#EF4444)
- Icon: Exclamation circle

**Warning**:
- Background: Warning Light (#FEF3C7)
- Color: Warning Yellow Dark (#D97706)
- Border: Warning Yellow (#F59E0B)
- Icon: Exclamation triangle

**Info**:
- Background: Info Light (#DBEAFE)
- Color: Info Blue Dark (#2563EB)
- Border: Info Blue (#3B82F6)
- Icon: Information circle

### Modals/Dialogs

Overlay dialogs for focused interactions and confirmations.

#### Overlay

**Visual Design**:
- Position: Fixed, full screen
- Background: rgba(0, 0, 0, 0.5)
- Z-index: 1000
- Display: Flex
- Align items: Center
- Justify content: Center
- Backdrop filter: Blur 4px (optional, for modern browsers)

#### Modal Container

**Visual Design**:
- Background: White
- Border radius: 12px
- Shadow: 2XL
- Max width: 600px (medium), 800px (large), 400px (small)
- Max height: 90vh
- Overflow: Auto
- Animation: Fade in and scale up (300ms ease-out)

#### Modal Header

**Visual Design**:
- Padding: 24px 24px 20px
- Border bottom: 1px solid Gray 200
- Display: Flex
- Justify content: Space between
- Align items: Center

**Title**:
- Font: Poppins, 20px, weight 600
- Color: Gray 800

**Close Button**:
- Size: 36px
- Icon: X/Close, 20px
- Color: Gray 500
- Background: Transparent
- Border radius: 6px
- Hover: Background Gray 100

#### Modal Body

**Visual Design**:
- Padding: 24px
- Color: Gray 600
- Font: Inter, 15px, weight 400
- Line height: 1.6
- Min height: 100px

#### Modal Footer

**Visual Design**:
- Padding: 20px 24px
- Border top: 1px solid Gray 200
- Display: Flex
- Justify content: Flex end
- Gap: 12px

**Buttons**:
- Use standard button styles
- Cancel button: Secondary style
- Confirm button: Primary or Danger style (based on action)

### Dropdown Menus

Contextual menus for actions and options.

#### Trigger Button

**Visual Design**:
- Icon only or with text
- Icon: Three dots (vertical or horizontal), chevron down
- Style: Ghost button or secondary button
- Size: 36px x 36px (icon only)

#### Dropdown Container

**Visual Design**:
- Background: White
- Border radius: 8px
- Shadow: LG
- Border: 1px solid Gray 200
- Min width: 200px
- Padding: 8px
- Z-index: 100
- Animation: Fade in and slide down (200ms ease-out)

#### Dropdown Item

**Visual Design**:
- Height: 40px
- Padding: 10px 12px
- Border radius: 6px
- Font: Inter, 14px, weight 400
- Color: Gray 700
- Cursor: Pointer
- Display: Flex
- Align items: Center
- Gap: 10px

**With Icon**:
- Icon size: 18px
- Icon color: Gray 500

**States**:
- Hover: Background Gray 100
- Active: Background Gray 200
- Disabled: Color Gray 400, cursor not-allowed

**Danger Item**:
- Color: Error Red
- Hover: Background Error Light

#### Dropdown Divider

**Visual Design**:
- Height: 1px
- Background: Gray 200
- Margin: 8px 0

### Tooltips

Small contextual hints that appear on hover.

#### Visual Design

**Container**:
- Background: Gray 800
- Color: White
- Padding: 8px 12px
- Border radius: 6px
- Font: Inter, 13px, weight 400
- Max width: 250px
- Shadow: LG
- Z-index: 2000
- Animation: Fade in (150ms ease-out)

**Arrow**:
- Size: 6px
- Color: Gray 800
- Position: Centered on relevant edge

**Position**: Top, bottom, left, or right (auto-adjust based on space)

### Loading States

Visual feedback during asynchronous operations.

#### Spinner

**Visual Design**:
- Size: 40px (large), 24px (medium), 16px (small)
- Border: 3px solid Gray 200
- Border top: 3px solid Primary Blue
- Border radius: Full
- Animation: Spin 600ms linear infinite

**Inline Spinner**:
- Display: Inline-block
- Vertical align: Middle
- Margin: 0 8px

#### Skeleton Loader

**Visual Design**:
- Background: Gray 200
- Border radius: 6px
- Animation: Pulse 1.5s ease-in-out infinite

**Skeleton Types**:
- Text line: Height 16px, width varies
- Heading: Height 24px, width 60%
- Avatar: Circle, 40px diameter
- Card: Height 120px, width 100%

**Skeleton Layout**:
- Maintain structure of final content
- Use multiple skeleton elements
- Gap: 12px between elements

#### Progress Bar

**Visual Design**:
- Height: 8px (thin), 12px (medium), 16px (thick)
- Background: Gray 200
- Border radius: Full
- Overflow: Hidden

**Progress Fill**:
- Background: Primary Blue
- Height: 100%
- Border radius: Full
- Transition: Width 300ms ease
- Animation: Shimmer (optional)

**With Label**:
- Position above or beside
- Font: Inter, 13px, weight 600
- Color: Gray 700
- Text: Percentage or descriptive text

### Cards (Content Containers)

Flexible content containers inspired by DocBridge's clean card design.

#### Basic Card

**Visual Design**:
- Background: White
- Border radius: 12px
- Padding: 24px
- Shadow: SM
- Border: 1px solid transparent
- Transition: Shadow 200ms ease

**Hover State** (if interactive):
- Shadow: MD
- Border: 1px solid Gray 200

#### Card with Header

**Header Section**:
- Border bottom: 1px solid Gray 200
- Padding bottom: 16px
- Margin bottom: 20px

**Header Title**:
- Font: Poppins, 18px, weight 600
- Color: Gray 800

**Header Actions** (optional):
- Position: Right side of header
- Button style: Ghost or secondary
- Size: Small

#### Stat Card

Dashboard cards displaying key metrics.

**Visual Design**:
- Background: White
- Border radius: 12px
- Padding: 24px
- Shadow: SM
- Min height: 140px
- Display: Flex, flex direction column

**Icon** (optional):
- Size: 48px
- Background: Primary Blue Pale
- Color: Primary Blue
- Border radius: 12px
- Padding: 12px
- Margin bottom: 16px

**Stat Value**:
- Font: Poppins, 36px, weight 700
- Color: Gray 800
- Line height: 1.2

**Stat Label**:
- Font: Inter, 14px, weight 500
- Color: Gray 600
- Margin top: 8px
- Text transform: Uppercase
- Letter spacing: 0.5px

**Trend Indicator** (optional):
- Display: Inline-flex
- Align items: Center
- Gap: 4px
- Font: Inter, 13px, weight 600
- Margin top: 12px

**Trend Up**:
- Color: Success Green
- Icon: Arrow up

**Trend Down**:
- Color: Error Red
- Icon: Arrow down

#### Grid Layout for Cards

**Desktop**:
- Display: Grid
- Grid columns: Repeat auto-fit, minmax(280px, 1fr)
- Gap: 24px

**Tablet**:
- Grid columns: Repeat 2, 1fr
- Gap: 20px

**Mobile**:
- Grid columns: 1fr
- Gap: 16px

## Page-Specific Designs

### Login Page

The login page sets the first impression with a clean, modern design.

#### Page Layout

**Background**: Primary Blue gradient or solid color (#0EA5E9 to #0284C7)
**Alignment**: Centered vertically and horizontally
**Padding**: 24px

#### Login Card

**Visual Design**:
- Background: White
- Border radius: 16px
- Shadow: 2XL
- Padding: 48px (desktop), 32px (mobile)
- Max width: 460px
- Width: 100%
- Animation: Fade in and slide up (400ms ease-out)

#### Logo Section

**Logo Display**:
- Centered
- Size: 100px x 100px (adjustable based on actual logo)
- Margin bottom: 24px
- Border radius: 12px (if needed for logo background)
- Shadow: MD (if logo needs elevation)

**Application Name**:
- Font: Poppins, 28px, weight 700
- Color: Gray 800
- Text align: Center
- Margin bottom: 8px

**Institution Name**:
- Font: Inter, 15px, weight 400
- Color: Gray 600
- Text align: Center
- Margin bottom: 6px

**Motto** (optional):
- Font: Inter, 14px, weight 500
- Font style: Italic
- Color: Primary Blue
- Text align: Center

#### Login Form

**Form Container**:
- Margin top: 32px
- Gap between fields: 20px

**Email Field**:
- Label: "Email Address"
- Required indicator
- Input type: Email
- Placeholder: "your.email@example.com"
- Icon: Envelope (left side)
- Autocomplete: email

**Password Field**:
- Label: "Password"
- Required indicator
- Input type: Password
- Placeholder: "Enter your password"
- Icon: Lock (left side)
- Toggle visibility icon (right side)
- Autocomplete: current-password

**Password Toggle**:
- Icon: Eye / Eye-slash
- Position: Absolute, right 16px
- Size: 20px
- Color: Gray 500
- Cursor: Pointer
- Hover: Color Gray 700

**Remember Me** (optional):
- Checkbox with label
- Margin top: 16px
- Font: Inter, 14px, weight 400
- Color: Gray 600

**Submit Button**:
- Text: "Sign In" or "Login"
- Full width
- Primary button style
- Height: 48px
- Icon: Sign in icon (optional)
- Margin top: 24px

#### Login Footer

**Divider**:
- Margin top: 32px
- Border top: 1px solid Gray 200
- Padding top: 24px

**Test Credentials Box** (for demo):
- Background: Gray 50
- Border: 1px solid Gray 200
- Border radius: 8px
- Padding: 16px
- Margin bottom: 16px
- Font: Inter, 13px, weight 400
- Color: Gray 600

**Credentials Text**:
- Bold labels: "Admin:" and "Tutor:"
- Credential format: email / password
- Line spacing: 8px

**Copyright Notice**:
- Text align: Center
- Font: Inter, 13px, weight 400
- Color: Gray 500
- Margin top: 16px

**Institution Info**:
- Text align: Center
- Font: Inter, 12px, weight 400
- Color: Gray 400
- Margin top: 8px
- Text: "Established [Year] | [Location]"

#### Error Handling

**Error Alert**:
- Display above form
- Alert error style
- Icon: Exclamation circle
- Auto-dismiss after 5 seconds (optional)
- Animation: Slide down

### Dashboard Pages

The dashboard is the primary landing page after login, displaying key metrics and quick actions.

#### Admin Dashboard

**Page Header**:
- Title: "Dashboard"
- Subtitle: "Welcome back, [User Name]" or current date
- No action buttons

**Quick Stats Section**:
- Grid layout: 4 columns (desktop), 2 columns (tablet), 1 column (mobile)
- Stat cards for:
  1. Total Students (with icon: Users)
  2. Total Courses (with icon: Book)
  3. Active Programmes (with icon: Library)
  4. Attendance Today (with icon: Calendar check)

**Stat Card Design**:
- Each card displays large number, label, and optional trend
- Color accent: Primary Blue for icons and backgrounds
- Hover effect: Subtle lift and shadow increase

**Recent Activity Section**:
- Card with header: "Recent Activity"
- Table or list displaying:
  - Recent attendance records
  - Recent student registrations
  - Recent user logins
- Each row: Icon, description, timestamp
- "View All" link in header

**Attendance Overview Section**:
- Card with header: "Today's Attendance Overview"
- Filter pills: All, Present, Absent, Late
- Data table displaying:
  - Course name
  - Time slot
  - Total students
  - Present count
  - Attendance percentage
  - Progress bar visualization
- Sortable columns
- Pagination if needed

**Quick Actions Section**:
- Grid of action cards or buttons:
  - Mark Attendance
  - Generate Report
  - Add Student
  - Manage Users
- Each action: Icon, label, brief description
- Card style or large button style
- Hover effect

#### Tutor Dashboard

**Page Header**:
- Title: "Dashboard"
- Subtitle: "Welcome back, [Tutor Name]"
- Quick action button: "Mark Attendance" (primary button)

**My Courses Section**:
- Card with header: "My Courses"
- Grid or list of assigned courses
- Each course card:
  - Course code and name
  - Programme
  - Total students enrolled
  - Today's schedule (if any)
  - Quick action button: "Mark Attendance"

**Today's Schedule Section**:
- Card with header: "Today's Schedule"
- Timeline or list view
- Each class session:
  - Time
  - Course name
  - Room/location
  - Student count
  - Attendance status (completed, pending)
  - Action button: "Mark" or "View"

**Recent Attendance Section**:
- Card with header: "Recent Attendance Records"
- Table displaying recent attendance sessions marked by tutor
- Columns: Date, Course, Session, Present, Absent, Late
- "View All History" link

**Attendance Trends Section** (optional):
- Card with header: "Attendance Trends"
- Simple chart or stats showing:
  - Average attendance rate for tutor's courses
  - Comparison with previous period
  - Best performing course
  - Course needing attention

### User Management Page (Admin)

List and manage system users (administrators and tutors).

#### Page Header

**Title**: "Users Management"
**Badge**: Count of total users
**Action Button**: "Add New User" (primary button, icon: Plus)

#### Filters and Search Section

**Search Bar**:
- Placeholder: "Search users by name, email, or role..."
- Width: 400px (desktop), full width (mobile)
- Icon: Magnifying glass (left)

**Filter Pills**:
- All (default active)
- Administrators
- Tutors
- Active
- Inactive

**Additional Filters Button**:
- Secondary button
- Icon: Filter
- Opens dropdown or modal with advanced filters

#### Users Table

**Columns**:
1. User ID (sortable, monospace font)
2. Full Name (sortable)
3. Email (sortable)
4. Role (badge: Admin or Tutor)
5. Status (badge: Active or Inactive)
6. Created Date (sortable)
7. Actions (dropdown menu)

**Actions Dropdown**:
- View Details
- Edit User
- Reset Password
- Deactivate / Activate
- Delete User (danger style, with confirmation)

**Row States**:
- Hover effect
- Selectable (checkbox in first column, optional)

**Empty State**:
- Icon: Users
- Message: "No users found"
- Subtext: "Try adjusting your search or filters"
- Action button: "Add First User" (if no users exist)

#### Pagination

**Footer**: Standard pagination component
**Options**: 10, 25, 50, 100 per page

### Add/Edit User Modal (Admin)

Modal dialog for creating or editing user accounts.

#### Modal Header

**Title**: "Add New User" or "Edit User"
**Close Button**: X icon

#### Modal Body (Form)

**Form Fields**:

1. **Full Name**
   - Label: "Full Name"
   - Required
   - Placeholder: "Enter full name"
   - Validation: Min 3 characters

2. **Email Address**
   - Label: "Email Address"
   - Required
   - Placeholder: "user@example.com"
   - Validation: Valid email format

3. **Role**
   - Label: "Role"
   - Required
   - Select dropdown
   - Options: Administrator, Tutor

4. **Password** (only for new user)
   - Label: "Password"
   - Required for new user
   - Placeholder: "Enter password"
   - Toggle visibility icon
   - Validation: Min 8 characters, must contain uppercase, lowercase, number

5. **Confirm Password** (only for new user)
   - Label: "Confirm Password"
   - Required
   - Placeholder: "Re-enter password"
   - Validation: Must match password

6. **Status**
   - Label: "Status"
   - Radio buttons: Active (default), Inactive
   - Display inline

**Validation**:
- Real-time validation on blur
- Display error messages below fields
- Disable submit button until form is valid

#### Modal Footer

**Buttons**:
- Cancel (secondary button, closes modal)
- Save User (primary button, submits form)

**Loading State**:
- Disable buttons and show spinner when submitting

**Success**:
- Close modal
- Show success toast notification
- Refresh users table

**Error**:
- Display error alert in modal
- Keep modal open for correction

### Students Management Page (Admin)

List and manage student records.

#### Page Header

**Title**: "Students"
**Badge**: Total count of students
**Action Button**: "Add New Student" (primary button, icon: Plus)

#### Filters and Search Section

**Search Bar**:
- Placeholder: "Search students by name, ID, or programme..."
- Width: 400px (desktop), full width (mobile)

**Filter Pills**:
- All
- By programme (dynamically generated from programmes)
- Active
- Graduated

**Sort Dropdown**:
- Label: "Sort by:"
- Options: Name (A-Z), Name (Z-A), Student ID, Registration Date

#### Students Table

**Columns**:
1. Student ID (sortable, monospace font)
2. Full Name (sortable, with avatar or initials)
3. Email
4. Programme (with badge showing programme code)
5. Registration Date (sortable)
6. Status (badge: Active, Inactive, Graduated)
7. Actions (dropdown menu)

**Actions Dropdown**:
- View Profile
- Edit Student
- View Attendance History
- Generate Report
- Deactivate / Activate
- Delete Student (danger, with confirmation)

**Empty State**: Similar to users page

**Pagination**: Standard pagination

### Add/Edit Student Modal (Admin)

Modal dialog for student registration or editing.

#### Modal Size

Large modal (800px width)

#### Modal Body (Form)

**Form Sections** (use accordion or tabs if too long):

**1. Personal Information**:
- Full Name (required)
- Date of Birth (date picker)
- Gender (select: Male, Female, Other)
- Phone Number
- Email Address (required, validated)

**2. Academic Information**:
- Student ID (auto-generated or manual, required, unique)
- Programme (select dropdown, required)
- Registration Date (date picker, required)
- Expected Graduation Date (date picker)
- Status (select: Active, Inactive, Graduated)

**3. Address Information** (optional, collapsible):
- Address Line 1
- Address Line 2
- City
- State/Region
- Postal Code
- Country (select dropdown)

**4. Emergency Contact** (optional, collapsible):
- Contact Name
- Relationship
- Phone Number
- Email

**Form Layout**:
- Two column layout where appropriate (desktop)
- Single column on mobile
- Logical grouping with section headers

#### Modal Footer

**Buttons**:
- Cancel (secondary)
- Save Student (primary)

**Validation and Submission**: Same patterns as user form

### Programmes & Classes Page (Admin)

Manage academic programmes and class groupings.

#### Page Header

**Title**: "Programmes & Classes"
**Badge**: Count of active programmes
**Action Button**: "Add New Programme" (primary button)

#### Page Tabs or Sections

Two main sections accessible via tabs or separate cards:
1. Programmes
2. Classes

#### Programmes Section

**Display**: Grid of programme cards

**Programme Card Design**:
- Background: White
- Border radius: 12px
- Padding: 24px
- Shadow: SM
- Hover: Shadow MD

**Card Content**:
- Programme name (heading)
- Programme code (badge)
- Duration (e.g., "3 years")
- Total students enrolled (stat)
- Active classes count
- Actions dropdown (top-right corner)

**Actions Dropdown**:
- Edit Programme
- View Classes
- View Students
- Archive Programme (if inactive)
- Delete Programme (danger, with confirmation)

**Empty State**: No programmes found

#### Classes Section

**Display**: Data table

**Columns**:
1. Class Name
2. Programme (with badge)
3. Academic Year
4. Total Students
5. Status (badge: Active, Completed, Archived)
6. Actions

**Actions**: View, Edit, Manage Students, Archive, Delete

### Courses Page (Admin)

Manage courses offered across programmes.

#### Page Header

**Title**: "Courses"
**Badge**: Total course count
**Actions**:
- "Add New Course" (primary button)
- "Assign Tutor" (secondary button)

#### Filters Section

**Search Bar**: Search by course name or code
**Filter Pills**:
- All
- Assigned (courses with tutors)
- Unassigned (courses without tutors)
- By programme

#### Courses Table

**Columns**:
1. Course Code (sortable)
2. Course Name (sortable)
3. Programme (badge)
4. Assigned Tutor (name or "Unassigned" in gray)
5. Credit Hours
6. Status (badge: Active, Inactive)
7. Actions

**Actions Dropdown**:
- View Details
- Edit Course
- Assign/Change Tutor
- View Attendance History
- Deactivate / Activate
- Delete Course (danger)

**Visual Indicators**:
- Unassigned courses: Subtle highlight or warning icon
- Active courses: Standard appearance
- Inactive courses: Gray text, reduced opacity

### Attendance Rules Page (Admin)

Configure system-wide attendance rules and thresholds.

#### Page Header

**Title**: "Attendance Rules"
**Subtitle**: "Configure attendance policies and thresholds"
**No action buttons** (inline editing)

#### Settings Sections

Display as cards with section headers and editable fields.

**1. Attendance Thresholds**:

Settings:
- Minimum Attendance Percentage (input: number, unit: %)
- Late Arrival Grace Period (input: number, unit: minutes)
- Warning Threshold (input: number, unit: %)

Each setting:
- Label and description
- Input field (inline or modal edit)
- Help text explaining the setting

**2. Attendance Statuses**:

Table of statuses with editable labels and colors:
- Present (default)
- Absent
- Late
- Excused

Each row:
- Status name (text input)
- Color indicator (color picker)
- Active toggle
- Reset to default button

**3. Compliance Rules**:

Settings:
- Enable Compliance Reporting (toggle)
- Minimum Required Sessions (input: number)
- Compliance Report Frequency (select: Daily, Weekly, Monthly)

**4. Notification Settings**:

Settings:
- Notify Students on Low Attendance (toggle)
- Notify Tutors on Low Class Attendance (toggle)
- Notification Email Template (textarea, expandable)

**Save Changes**:
- Sticky footer or floating action button
- Save All Changes (primary button)
- Cancel/Reset button

**Validation**:
- Real-time validation
- Show unsaved changes indicator

### Reports & Analytics Page (Admin)

Access and generate various attendance and performance reports.

#### Page Header

**Title**: "Reports & Analytics"
**Action Button**: "Generate Custom Report" (primary button)

#### Report Categories

Display as grid of report cards, each representing a report type.

**Report Card Design**:
- Icon at top
- Report title
- Brief description
- "Generate" or "View" button

**Report Types**:

1. **Daily Attendance Report**
   - Icon: Calendar
   - Description: "View attendance for a specific date"
   - Button: "Generate"

2. **Student Attendance Report**
   - Icon: User
   - Description: "Individual student attendance history"
   - Button: "Generate"

3. **Course Attendance Report**
   - Icon: Book
   - Description: "Attendance overview for a course"
   - Button: "Generate"

4. **Class Attendance Report**
   - Icon: Users
   - Description: "Class-level attendance analysis"
   - Button: "Generate"

5. **Tutor Performance Report**
   - Icon: Clipboard
   - Description: "Tutor attendance marking statistics"
   - Button: "Generate"

6. **Compliance Report**
   - Icon: Shield Check
   - Description: "Students below attendance threshold"
   - Button: "Generate"

#### Report Generation Modal

**Modal Header**: "Generate [Report Type]"

**Modal Body**:
- Report parameters (form fields based on report type)
  - Date range (date pickers)
  - Student selection (searchable dropdown)
  - Course selection (multi-select)
  - Programme filter
  - Class filter
  - Format selection (PDF, Excel, CSV)
  - Include charts (toggle)

**Preview Option** (optional):
- "Preview" button to show report in modal before download

**Modal Footer**:
- Cancel button
- Generate Report button (primary)

**Report Display**:
- Show report in new tab or modal
- Download button
- Print button
- Email button (optional)

### Mark Attendance Page (Tutor)

Primary interface for tutors to mark attendance for their courses.

#### Page Header

**Title**: "Mark Attendance"
**Breadcrumb**: Dashboard > Mark Attendance

#### Step 1: Select Course and Session

**Form Section**:

**Course Selection**:
- Label: "Select Course"
- Dropdown: List of assigned courses
- Display: Course code + Course name

**Date**:
- Label: "Date"
- Date picker
- Default: Today's date

**Session/Time**:
- Label: "Session"
- Dropdown or radio buttons: Morning, Afternoon, Evening (or custom time slots)

**Class/Group** (if applicable):
- Label: "Class"
- Dropdown: Filtered based on selected course

**Continue Button**:
- Primary button
- Text: "Load Students"
- Disabled until required fields are filled

#### Step 2: Mark Attendance

**Session Info Summary**:
- Display selected course, date, session in a compact info card at top
- Edit button to go back to step 1

**Students List**:

**Display Format**: Table or card grid

**Table Columns**:
1. Student ID
2. Student Name (with avatar/initials)
3. Programme (badge)
4. Attendance Status (radio buttons or select)
5. Notes (optional, expandable text input)

**Attendance Status Options**:
- Present (default, green)
- Absent (red)
- Late (yellow)
- Excused (blue)

**Status Selection Method**:
- Radio buttons (horizontal inline)
- Quick action buttons with icons
- Color-coded for easy identification

**Bulk Actions**:
- "Mark All Present" button (top of table)
- "Mark All Absent" button
- Select multiple students and apply status

**Search and Filter**:
- Search students by name or ID
- Filter by current status
- Sort by name or student ID

**Notes Field**:
- Expandable textarea for each student
- Placeholder: "Add notes (optional)"
- Character limit: 200

**Save Options**:
- "Save as Draft" button (secondary)
- "Submit Attendance" button (primary)
- Auto-save indicator (optional)

**Validation**:
- Ensure all students have status marked
- Confirm before submitting
- Show count: "X of Y students marked"

#### Confirmation Modal

**Title**: "Confirm Attendance Submission"
**Body**: Summary of marked attendance (Present: X, Absent: Y, Late: Z)
**Footer**:
- Cancel (secondary)
- Confirm Submission (primary)

**Success**:
- Show success toast
- Redirect to attendance history or dashboard
- Option to "Mark Another Session"

### Attendance History Page (Tutor)

View past attendance records marked by the tutor.

#### Page Header

**Title**: "Attendance History"
**Breadcrumb**: Dashboard > Attendance History

#### Filters Section

**Search Bar**: Search by course name
**Date Range Filter**: From date - To date (date pickers)
**Course Filter**: Dropdown of assigned courses
**Status Filter**: Pills for All, Completed, Draft
**Apply Filters Button**: Primary button

#### Attendance Sessions Table

**Columns**:
1. Date (sortable)
2. Course Name
3. Session/Time
4. Total Students
5. Present Count
6. Absent Count
7. Late Count
8. Attendance Rate (percentage with progress bar)
9. Status (badge: Completed, Draft)
10. Actions

**Actions Dropdown**:
- View Details
- Edit Attendance (if within allowed timeframe)
- Generate Report
- Print

**Row Click**: Opens attendance details

#### Attendance Details Modal/Page

**Header**: Course name, date, session

**Students Attendance List**:
- Table showing all students with their marked status
- Display notes if any
- Timestamp of submission
- Submitted by (tutor name)

**Export Options**:
- Export as PDF
- Export as Excel
- Print

## Interaction Patterns

### Loading and Feedback

**Page Load**:
- Show skeleton loaders for content areas
- Maintain layout structure during load
- Fade in content when ready

**Form Submission**:
- Disable submit button
- Show spinner in button
- Display loading overlay on modal if needed
- Prevent multiple submissions

**Data Fetch**:
- Show inline spinners for dynamic content
- Display "Loading..." text if appropriate
- Skeleton loaders for tables and lists

**Success Feedback**:
- Toast notification (top-right corner)
- Success message in modal (if modal based)
- Update UI immediately (optimistic update)
- Green checkmark icon

**Error Feedback**:
- Toast notification for global errors
- Inline error messages for form fields
- Error alert in modal if modal-based
- Red exclamation icon
- Clear, actionable error messages

### Confirmation Dialogs

**Destructive Actions** (delete, deactivate):
- Show modal confirmation
- Title: "Confirm Action"
- Body: Explain consequences
- Input confirmation text for critical actions (optional)
- Danger button for confirm
- Secondary button for cancel

**Non-Destructive Actions**:
- Lighter confirmation (toast with undo, or simple modal)

### Search and Filter

**Real-Time Search**:
- Debounce input (300ms)
- Show loading indicator in search field
- Update results dynamically
- Show "No results" message if empty

**Filters Application**:
- Apply filters on selection (real-time) or via "Apply" button
- Show active filter count
- Clear all filters option
- Visual indicator of active filters

**Advanced Filters**:
- Modal or expandable panel
- Multiple filter criteria
- Reset to defaults button
- Save filter presets (optional)

### Sorting

**Table Sorting**:
- Click column header to sort
- Show sort direction icon (up/down arrow)
- Default sort on initial load
- Maintain sort state on page refresh

### Pagination

**Navigation**:
- Previous/Next buttons
- Direct page number buttons (show 5-7 pages)
- First/Last page buttons
- Current page highlighted

**Items Per Page**:
- Dropdown selection (10, 25, 50, 100)
- Maintain selection across pages
- Update URL params (optional)

### Responsive Navigation

**Mobile Menu**:
- Hamburger icon in top-left corner
- Full-screen overlay sidebar
- Slide-in animation from left
- Close via X button, overlay click, or swipe
- Same menu items as desktop

**Desktop Sidebar**:
- Expandable/collapsible
- Remember state (localStorage)
- Smooth transition animation
- Icon-only mode for collapsed state

**Tablet**:
- Collapsed sidebar by default
- Expand on hover or click
- Overlay mode (optional)

## Accessibility Considerations

### Keyboard Navigation

**Tab Order**:
- Logical tab order through interactive elements
- Skip to main content link
- Focus visible indicator (outline)

**Keyboard Shortcuts**:
- Escape to close modals and dropdowns
- Enter to submit forms
- Arrow keys for dropdown navigation
- Space to toggle checkboxes/radios

### Screen Reader Support

**ARIA Labels**:
- Descriptive labels for icons and icon-only buttons
- ARIA labels for complex components
- ARIA live regions for dynamic content

**Semantic HTML**:
- Use proper heading hierarchy (h1, h2, h3)
- Use semantic elements (nav, main, aside, article)
- Associate labels with form inputs

### Color Contrast

**Text Contrast**:
- Minimum 4.5:1 for normal text
- Minimum 3:1 for large text
- Test all text/background combinations

**UI Contrast**:
- 3:1 for UI components and graphical objects
- Don't rely solely on color to convey information

### Focus Management

**Modal Focus**:
- Trap focus within modal when open
- Return focus to trigger element on close
- Focus on first interactive element on open

**Form Focus**:
- Focus on first field when form loads
- Show clear focus indicators
- Move focus to error field on validation failure

## Animation and Transitions

### Principles

**Timing**:
- Fast transitions: 150-200ms for small UI changes
- Medium transitions: 250-300ms for standard animations
- Slow transitions: 400-500ms for complex animations or page transitions

**Easing**:
- Ease-out: For elements entering viewport (default)
- Ease-in: For elements leaving viewport
- Ease-in-out: For elements moving within viewport

**Performance**:
- Use CSS transforms (translate, scale) over position changes
- Use opacity for fading
- Avoid animating width/height
- Use will-change for performance-critical animations

### Common Animations

**Fade In**:
- Opacity: 0 to 1
- Duration: 200ms
- Easing: ease-out

**Slide In**:
- Transform: translateY(20px) to translateY(0)
- Opacity: 0 to 1
- Duration: 300ms
- Easing: ease-out

**Scale Pop**:
- Transform: scale(0.95) to scale(1)
- Opacity: 0 to 1
- Duration: 200ms
- Easing: ease-out

**Hover Lift**:
- Transform: translateY(0) to translateY(-2px)
- Shadow: increase elevation
- Duration: 200ms
- Easing: ease-out

**Loading Spin**:
- Transform: rotate(0deg) to rotate(360deg)
- Duration: 600ms
- Easing: linear
- Iteration: infinite

**Skeleton Pulse**:
- Opacity: 0.5 to 1 to 0.5
- Duration: 1500ms
- Easing: ease-in-out
- Iteration: infinite

### Motion Preferences

**Respect User Preferences**:
- Detect prefers-reduced-motion media query
- Disable or reduce animations if user prefers
- Keep essential animations (loading indicators)

## Implementation Guidelines

### CSS Architecture

**Approach**: Utility-first with custom components

**CSS Variables**:
- Define all design tokens as CSS variables
- Scope variables to :root
- Allow theming via variable overrides

**Component Classes**:
- Use BEM naming convention (Block__Element--Modifier)
- Prefix custom classes with "sams-" to avoid conflicts
- Create reusable component classes

**Responsive Classes**:
- Mobile-first approach
- Use min-width media queries
- Breakpoint prefixes: sm:, md:, lg:, xl:

### Component Reusability

**Design System**:
- Create a component library document or style guide
- Document each component with usage examples
- Maintain consistency across all pages

**Shared Components**:
- Sidebar (admin vs tutor variants)
- Page header
- Data table
- Form fields
- Buttons
- Alerts
- Modals
- Cards

**Avoid Duplication**:
- Extract common patterns into reusable components
- Use consistent naming conventions
- Centralize style definitions

### Performance Optimization

**CSS Optimization**:
- Minimize CSS file size
- Remove unused styles
- Use CSS minification for production
- Consider critical CSS for above-the-fold content

**Font Loading**:
- Use font-display: swap for web fonts
- Preload critical fonts
- Subset fonts if possible

**Image Optimization**:
- Use appropriate image formats (WebP with fallbacks)
- Lazy load images below the fold
- Provide multiple image sizes for responsive images

**JavaScript Performance**:
- Minimize JavaScript payload
- Defer non-critical JavaScript
- Use event delegation for dynamic content

### Browser Compatibility

**Target Browsers**:
- Modern browsers: Chrome, Firefox, Safari, Edge (latest 2 versions)
- Graceful degradation for older browsers
- Polyfills for essential features if needed

**Testing**:
- Test on multiple browsers and devices
- Use browser developer tools for debugging
- Validate responsive behavior at various breakpoints

### Migration Strategy

**Phased Rollout**:
- Phase 1: Core visual updates (colors, typography, spacing)
- Phase 2: Layout restructuring (sidebar, page headers)
- Phase 3: Component redesigns (tables, forms, cards)
- Phase 4: Page-specific redesigns
- Phase 5: Polish and refinements

**Backwards Compatibility** (if needed):
- Option to toggle between old and new UI (temporary)
- Feature flags for gradual rollout
- User feedback collection

**Testing Plan**:
- Visual regression testing (compare screenshots)
- Functional testing (ensure all features work)
- User acceptance testing
- Performance testing

## Design Assets Needed

### Iconography

**Icon Set**: Use a modern, consistent icon library (e.g., Heroicons, Feather Icons, Material Icons)

**Icon Sizes**:
- 16px: Small icons (inline with text)
- 20px: Standard UI icons (buttons, navigation)
- 24px: Emphasized icons (headings, actions)
- 48px: Large icons (empty states, feature cards)

**Icon Usage**:
- Navigation: Home, Users, Student, Book, Settings, Chart, Document
- Actions: Plus, Edit, Delete, Download, Print, Filter, Search
- Status: Check, X, Exclamation, Info, Clock
- UI: Chevron (up, down, left, right), Menu, Close, Eye, Eye-slash

### Logo and Branding

**Institutional Logo**:
- Provide logo in multiple formats: SVG (preferred), PNG (high-res)
- Logo sizes: 80x80px, 120x120px, 200x200px
- Favicon: 32x32px, 16x16px

**Logo Usage**:
- Sidebar: 80x80px (small), 120x120px (large)
- Login page: 100x100px
- Favicon and browser tab icon

**Color Variants** (if needed):
- Full color (default)
- White/inverted (for dark backgrounds)
- Monochrome (for special contexts)

### Illustrations (Optional)

**Empty States**:
- No data illustration
- No results found illustration
- Error state illustration

**Hero/Banner**:
- Login page background pattern or illustration
- Dashboard welcome illustration

**Style**: Modern, flat, minimalist, consistent with overall design

## Documentation Deliverables

### Design System Documentation

**Overview**:
- Introduction to the redesign
- Design principles and goals
- How to use the design system

**Visual Design**:
- Color palette with hex codes and usage
- Typography scale with examples
- Spacing system reference
- Shadows and elevation guide
- Border radius reference

**Components**:
- Each component documented with:
  - Visual examples (screenshots or mockups)
  - Usage guidelines
  - States and variations
  - Code snippets (HTML structure, CSS classes)
  - Accessibility notes

**Layouts**:
- Page layout structures
- Responsive behavior
- Grid systems

**Patterns**:
- Common interaction patterns
- Navigation patterns
- Form patterns
- Data display patterns

### Implementation Guide

**Getting Started**:
- Setup instructions
- Dependencies (fonts, icon libraries)
- File structure

**CSS Architecture**:
- How styles are organized
- Naming conventions
- Custom properties (CSS variables)

**Component Usage**:
- How to use each component in application
- Markup examples
- Customization options

**Responsive Design**:
- Breakpoint usage
- Mobile-first approach
- Testing responsive layouts

**Accessibility**:
- Keyboard navigation implementation
- ARIA labels and roles
- Focus management

**Browser Support**:
- Supported browsers
- Known issues and workarounds
- Progressive enhancement strategies

### Handoff Notes

**Developer Handoff**:
- Priority of implementation (which parts first)
- Dependencies between components
- Third-party libraries needed

**Testing Checklist**:
- Visual testing (compare with designs)
- Functional testing (all interactions work)
- Responsive testing (all breakpoints)
- Accessibility testing (keyboard, screen reader)
- Browser compatibility testing

**Quality Assurance**:
- Acceptance criteria for each component
- Edge cases to test
- Performance benchmarks


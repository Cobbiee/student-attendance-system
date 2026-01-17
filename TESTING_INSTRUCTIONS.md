# Testing Instructions

## 1. Setup
The development server is running at:
**http://localhost:8000**

Login Credentials (Default Seeder):
*   **Admin:** `admin@sams.edu.gh` / `password`
*   **Tutor:** `tutor@sams.edu.gh` / `password`

## 2. Running Performance Tests
1.  Open Chrome DevTools (`F12`).
2.  Go to the **Lighthouse** tab.
3.  Select "Mobile" or "Desktop".
4.  Check "Performance" and "Accessibility".
5.  Click **"Analyze page load"**.
6.  Record the scores in `PERFORMANCE_BENCHMARK.md`.

## 3. Running UI Tests
1.  Open the site on your mobile phone (connected to same WiFi) or use Chrome's **Device Toolbar** (`Ctrl+Shift+M`).
2.  Test the layouts for:
    *   iPhone SE (375px)
    *   iPad Air (820px)
    *   Desktop (1920px)
3.  Mark your findings in `UI_EVALUATION_CHECKLIST.md`.

## 4. Backend Performance
Look for the **Floating Performance Badge** in the bottom-right corner of the screen (enabled in Debug mode).
It shows:
*   Page Load Time
*   Database Queries
*   Memory Usage

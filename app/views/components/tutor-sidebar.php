<?php
/**
 * Tutor Sidebar Navigation Component
 * SAKOLA-inspired dark sidebar with sectioned navigation
 * Modern design with yellow accent on active items
 */

$currentPage = basename($_SERVER['PHP_SELF']);
$currentDir = basename(dirname($_SERVER['PHP_SELF']));
$currentUser = Auth::user();
$userInitials = strtoupper(substr($currentUser['full_name'] ?? 'T', 0, 1) . substr(strrchr($currentUser['full_name'] ?? '', ' ') ?: '', 1, 1));
$userRole = ucfirst(Auth::role());

function isTutorActive($page, $dir = '') {
    global $currentPage, $currentDir;
    if ($dir && $currentDir === $dir) return true;
    return $currentPage === $page;
}
?>

<!-- Mobile Menu Overlay -->
<div class="sidebar-overlay" onclick="closeMobileSidebar()"></div>

<!-- Sidebar Navigation -->
<aside class="sidebar" role="navigation" aria-label="Main navigation" id="mainSidebar">
    <!-- Sidebar Header with Logo -->
    <div class="sidebar-header">
        <img src="/assets/images/logo.png" alt="<?= config('app.name') ?> Logo" class="sidebar-logo" 
             onerror="this.onerror=null; this.src='/assets/images/logo.svg'; this.onerror=function(){this.style.display='none'};">
        <span class="sidebar-title">SAMS</span>
    </div>

    <!-- Navigation Menu -->
    <nav class="sidebar-nav">
        <!-- MENU Section -->
        <div class="nav-group">
            <div class="nav-group-title">Menu</div>
            <ul style="list-style: none; padding: 0; margin: 0;">
                <li class="nav-item">
                    <a href="/tutor/dashboard.php" class="nav-link <?= isTutorActive('dashboard.php') ? 'active' : '' ?>" aria-label="Dashboard">
                        <span class="nav-icon"><i class="fas fa-th-large"></i></span>
                        <span class="nav-text">Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/tutor/attendance/mark.php" class="nav-link <?= isTutorActive('mark.php', 'attendance') ? 'active' : '' ?>" aria-label="Mark Attendance">
                        <span class="nav-icon"><i class="fas fa-check-circle"></i></span>
                        <span class="nav-text">Mark Attendance</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/tutor/attendance/history.php" class="nav-link <?= isTutorActive('history.php', 'attendance') || isTutorActive('edit-attendance.php', 'attendance') ? 'active' : '' ?>" aria-label="Attendance History">
                        <span class="nav-icon"><i class="fas fa-history"></i></span>
                        <span class="nav-text">Attendance History</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/tutor/attendance/drafts.php" class="nav-link <?= isTutorActive('drafts.php', 'attendance') ? 'active' : '' ?>" aria-label="Draft Attendance">
                        <span class="nav-icon"><i class="fas fa-file-alt"></i></span>
                        <span class="nav-text">Draft Attendance</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Divider -->
        <div class="sidebar-divider"></div>

        <!-- COURSES Section -->
        <div class="nav-group">
            <div class="nav-group-title">Courses</div>
            <ul style="list-style: none; padding: 0; margin: 0;">
                <li class="nav-item">
                    <a href="/tutor/courses.php" class="nav-link <?= isTutorActive('courses.php') ? 'active' : '' ?>" aria-label="My Courses">
                        <span class="nav-icon"><i class="fas fa-book"></i></span>
                        <span class="nav-text">My Courses</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/tutor/reports.php" class="nav-link <?= isTutorActive('reports.php') ? 'active' : '' ?>" aria-label="My Reports">
                        <span class="nav-icon"><i class="fas fa-chart-bar"></i></span>
                        <span class="nav-text">My Reports</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Divider -->
        <div class="sidebar-divider"></div>

        <!-- WORKFLOW Section -->
        <div class="nav-group">
            <div class="nav-group-title">Workflow</div>
            <ul style="list-style: none; padding: 0; margin: 0;">
                <li class="nav-item">
                    <a href="/tutor/tasks/index.php" class="nav-link <?= isTutorActive('', 'tasks') ? 'active' : '' ?>" aria-label="My Tasks">
                        <span class="nav-icon"><i class="fas fa-tasks"></i></span>
                        <span class="nav-text">My Tasks</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/tutor/messages/index.php" class="nav-link <?= isTutorActive('', 'messages') ? 'active' : '' ?>" aria-label="Messages">
                        <span class="nav-icon"><i class="fas fa-envelope-open-text"></i></span>
                        <span class="nav-text">Messages</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Divider -->
        <div class="sidebar-divider"></div>

        <!-- SETTINGS Section -->
        <div class="nav-group">
            <div class="nav-group-title">Settings</div>
            <ul style="list-style: none; padding: 0; margin: 0;">
                <li class="nav-item">
                    <a href="/tutor/settings.php" class="nav-link <?= isTutorActive('settings.php') ? 'active' : '' ?>" aria-label="Settings">
                        <span class="nav-icon"><i class="fas fa-cog"></i></span>
                        <span class="nav-text">Settings</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/logout.php" class="nav-link" aria-label="Logout">
                        <span class="nav-icon"><i class="fas fa-sign-out-alt"></i></span>
                        <span class="nav-text">Logout</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <!-- Collapse Toggle Button -->
        <button class="sidebar-collapse-btn" id="sidebarCollapseBtn" aria-expanded="true" aria-label="Toggle sidebar">
            <i class="fas fa-chevron-left"></i>
            <span class="nav-text">Collapse</span>
        </button>
    </div>
</aside>

<!-- Mobile Menu Button -->
<button class="mobile-menu-btn" aria-label="Open menu" onclick="toggleMobileSidebar()">
    <span></span>
    <span></span>
    <span></span>
</button>

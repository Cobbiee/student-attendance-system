<?php
/**
 * Admin Sidebar Navigation Component
 * SAKOLA-inspired dark sidebar with sectioned navigation
 * Modern design with yellow accent on active items
 */

$currentPage = basename($_SERVER['PHP_SELF']);
$currentDir = basename(dirname($_SERVER['PHP_SELF']));
$currentUser = Auth::user();
$userInitials = strtoupper(substr($currentUser['full_name'] ?? 'A', 0, 1) . substr(strrchr($currentUser['full_name'] ?? '', ' ') ?: '', 1, 1));
$userRole = ucfirst(Auth::role());

function isActive($page, $dir = '') {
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
                    <a href="/admin/dashboard.php" class="nav-link <?= isActive('dashboard.php') ? 'active' : '' ?>" aria-label="Dashboard">
                        <span class="nav-icon"><i class="fas fa-th-large"></i></span>
                        <span class="nav-text">Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/admin/users.php" class="nav-link <?= isActive('users.php') || isActive('', 'users') ? 'active' : '' ?>" aria-label="Users">
                        <span class="nav-icon"><i class="fas fa-users"></i></span>
                        <span class="nav-text">Users</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/admin/students.php" class="nav-link <?= isActive('students.php') || isActive('', 'students') ? 'active' : '' ?>" aria-label="Students">
                        <span class="nav-icon"><i class="fas fa-user-graduate"></i></span>
                        <span class="nav-text">Students</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/admin/programmes.php" class="nav-link <?= isActive('programmes.php') || isActive('', 'programmes') ? 'active' : '' ?>" aria-label="Programmes">
                        <span class="nav-icon"><i class="fas fa-building"></i></span>
                        <span class="nav-text">Programmes</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/admin/courses.php" class="nav-link <?= isActive('courses.php') || isActive('', 'courses') ? 'active' : '' ?>" aria-label="Courses">
                        <span class="nav-icon"><i class="fas fa-book"></i></span>
                        <span class="nav-text">Courses</span>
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
                    <a href="/admin/tasks/index.php" class="nav-link <?= isActive('', 'tasks') ? 'active' : '' ?>" aria-label="Tasks">
                        <span class="nav-icon"><i class="fas fa-tasks"></i></span>
                        <span class="nav-text">Tasks</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/admin/messages/index.php" class="nav-link <?= isActive('', 'messages') ? 'active' : '' ?>" aria-label="Messages">
                        <span class="nav-icon"><i class="fas fa-envelope-open-text"></i></span>
                        <span class="nav-text">Messages</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Divider -->
        <div class="sidebar-divider"></div>

        <!-- ACADEMIC STRUCTURE Section -->
        <div class="nav-group">
            <div class="nav-group-title">Academic Structure</div>
            <ul style="list-style: none; padding: 0; margin: 0;">
                <li class="nav-item">
                    <a href="/admin/academic-structure.php" class="nav-link <?= isActive('academic-structure.php') || isActive('academic-years.php') || isActive('semesters.php') || isActive('levels.php') || isActive('class-groups.php') || isActive('', 'academic-years') || isActive('', 'semesters') || isActive('', 'levels') || isActive('', 'class-groups') ? 'active' : '' ?>" aria-label="Academic Structure">
                        <span class="nav-icon"><i class="fas fa-sitemap"></i></span>
                        <span class="nav-text">Academic Structure</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Divider -->
        <div class="sidebar-divider"></div>

        <!-- ANALYTICS Section -->
        <div class="nav-group">
            <div class="nav-group-title">Analytics</div>
            <ul style="list-style: none; padding: 0; margin: 0;">
                <li class="nav-item">
                    <a href="/admin/reports.php" class="nav-link <?= isActive('reports.php') || isActive('', 'reports') ? 'active' : '' ?>" aria-label="Reports">
                        <span class="nav-icon"><i class="fas fa-chart-bar"></i></span>
                        <span class="nav-text">Reports</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/admin/attendance-rules.php" class="nav-link <?= isActive('attendance-rules.php') ? 'active' : '' ?>" aria-label="Attendance Rules">
                        <span class="nav-icon"><i class="fas fa-sliders-h"></i></span>
                        <span class="nav-text">Attendance Rules</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/admin/logs.php" class="nav-link <?= isActive('logs.php') ? 'active' : '' ?>" aria-label="System Logs">
                        <span class="nav-icon"><i class="fas fa-history"></i></span>
                        <span class="nav-text">System Logs</span>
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
                    <a href="/admin/backups.php" class="nav-link <?= isActive('backups.php') ? 'active' : '' ?>" aria-label="Backups">
                        <span class="nav-icon"><i class="fas fa-database"></i></span>
                        <span class="nav-text">Backups</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/admin/email-settings.php" class="nav-link <?= isActive('email-settings.php') ? 'active' : '' ?>" aria-label="Email Settings">
                        <span class="nav-icon"><i class="fas fa-envelope"></i></span>
                        <span class="nav-text">Email Settings</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/admin/settings.php" class="nav-link <?= isActive('settings.php') || isActive('two-factor-auth.php') ? 'active' : '' ?>" aria-label="Settings">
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

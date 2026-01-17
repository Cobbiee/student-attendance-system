<?php
/**
 * Top Navigation Area Component
 * SAKOLA-inspired inline search and profile area
 * Displays in main content area (not fixed)
 */

$currentUser = Auth::user();
$userInitials = strtoupper(substr($currentUser['full_name'] ?? 'U', 0, 1));
$userRole = ucfirst(Auth::role());
?>

<!-- Top Navigation Area (Inline with content) -->
<div class="top-nav-area">
    <!-- Search Container -->
    <div class="search-container">
        <i class="fas fa-search search-icon"></i>
        <input type="text" class="search-input" placeholder="Search..." aria-label="Search">
    </div>

    <!-- Right Actions -->
    <div class="top-nav-actions">
        <!-- Notifications -->
        <button class="notification-btn" aria-label="Notifications">
            <i class="fas fa-bell"></i>
            <span class="notification-badge"></span>
        </button>

        <!-- Messages -->
        <button class="notification-btn" aria-label="Messages">
            <i class="fas fa-envelope"></i>
        </button>

        <!-- User Profile Dropdown -->
        <div class="user-profile-dropdown">
            <button class="user-profile-trigger" aria-label="User menu" aria-haspopup="true" aria-expanded="false">
                <div class="user-profile-avatar">
                    <?= $userInitials ?>
                </div>
            </button>

            <!-- Dropdown Menu -->
            <div class="user-dropdown-menu" role="menu">
                <!-- User Info Header -->
                <div class="user-dropdown-header">
                    <div class="user-dropdown-avatar">
                        <?= $userInitials ?>
                    </div>
                    <div class="user-dropdown-info">
                        <div class="user-dropdown-name"><?= htmlspecialchars($currentUser['full_name'] ?? 'User') ?></div>
                        <div class="user-dropdown-email"><?= htmlspecialchars($currentUser['email'] ?? '') ?></div>
                    </div>
                </div>

                <div class="user-dropdown-divider"></div>

                <!-- Menu Items -->
                <a href="<?= Auth::role() === 'administrator' ? '/admin/profile.php' : '/tutor/profile.php' ?>" class="user-dropdown-item" role="menuitem">
                    <i class="fas fa-user"></i>
                    <span>My Profile</span>
                </a>

                <a href="<?= Auth::role() === 'administrator' ? '/admin/settings.php' : '/tutor/settings.php' ?>" class="user-dropdown-item" role="menuitem">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>

                <?php if (Auth::role() === 'administrator'): ?>
                <a href="/admin/logs.php" class="user-dropdown-item" role="menuitem">
                    <i class="fas fa-history"></i>
                    <span>Activity Log</span>
                </a>
                <?php endif; ?>

                <div class="user-dropdown-divider"></div>

                <a href="/logout.php" class="user-dropdown-item logout" role="menuitem">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </div>
</div>

<style>
/* Top Navigation Area Styles */
.top-nav-area {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: var(--space-24);
    gap: var(--space-20);
}

.search-container {
    position: relative;
    flex: 1;
    max-width: 400px;
}

.search-icon {
    position: absolute;
    left: var(--space-16);
    top: 50%;
    transform: translateY(-50%);
    color: var(--color-text-tertiary);
    font-size: var(--font-size-14);
    pointer-events: none;
}

.search-input {
    width: 100%;
    padding: var(--space-12) var(--space-16);
    padding-left: var(--space-48);
    font-family: var(--font-primary);
    font-size: var(--font-size-14);
    color: var(--color-text-primary);
    background: var(--color-white);
    border: 1px solid var(--color-border);
    border-radius: var(--radius-xl);
    transition: all var(--duration-normal) var(--ease-out);
}

.search-input:focus {
    outline: none;
    border-color: var(--color-primary);
    box-shadow: 0 0 0 3px var(--color-primary-pale);
}

.search-input::placeholder {
    color: var(--color-text-tertiary);
}

.top-nav-actions {
    display: flex;
    align-items: center;
    gap: var(--space-12);
}

.notification-btn {
    position: relative;
    width: 44px;
    height: 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--color-white);
    border: 1px solid var(--color-border);
    border-radius: var(--radius-lg);
    color: var(--color-text-secondary);
    cursor: pointer;
    transition: all var(--duration-normal) var(--ease-out);
    font-size: var(--font-size-16);
}

.notification-btn:hover {
    background: var(--color-gray-50);
    color: var(--color-text-primary);
    border-color: var(--color-gray-300);
}

.notification-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    width: 8px;
    height: 8px;
    background: var(--color-error);
    border-radius: var(--radius-full);
    border: 2px solid var(--color-white);
}

/* User Profile Dropdown */
.user-profile-dropdown {
    position: relative;
}

.user-profile-trigger {
    display: flex;
    align-items: center;
    gap: var(--space-8);
    padding: 0;
    background: transparent;
    border: none;
    cursor: pointer;
    border-radius: var(--radius-full);
}

.user-profile-avatar {
    width: 44px;
    height: 44px;
    border-radius: var(--radius-full);
    background: var(--gradient-hero);
    color: var(--color-white);
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: var(--font-secondary);
    font-size: var(--font-size-16);
    font-weight: var(--font-weight-semibold);
    transition: transform var(--duration-normal) var(--ease-out);
}

.user-profile-trigger:hover .user-profile-avatar {
    transform: scale(1.05);
}

/* Dropdown Menu */
.user-dropdown-menu {
    position: absolute;
    top: calc(100% + var(--space-8));
    right: 0;
    width: 280px;
    background: var(--color-white);
    border-radius: var(--radius-xl);
    box-shadow: var(--shadow-xl);
    border: 1px solid var(--color-border);
    opacity: 0;
    visibility: hidden;
    transform: translateY(-10px);
    transition: all var(--duration-normal) var(--ease-out);
    z-index: 1000;
    overflow: hidden;
}

.user-profile-dropdown:hover .user-dropdown-menu,
.user-dropdown-menu:hover {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.user-dropdown-header {
    display: flex;
    align-items: center;
    gap: var(--space-12);
    padding: var(--space-16);
    background: var(--color-gray-50);
}

.user-dropdown-avatar {
    width: 48px;
    height: 48px;
    border-radius: var(--radius-full);
    background: var(--gradient-hero);
    color: var(--color-white);
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: var(--font-secondary);
    font-size: var(--font-size-18);
    font-weight: var(--font-weight-semibold);
    flex-shrink: 0;
}

.user-dropdown-info {
    flex: 1;
    min-width: 0;
}

.user-dropdown-name {
    font-size: var(--font-size-15);
    font-weight: var(--font-weight-semibold);
    color: var(--color-text-primary);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.user-dropdown-email {
    font-size: var(--font-size-13);
    color: var(--color-text-tertiary);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.user-dropdown-divider {
    height: 1px;
    background: var(--color-border);
    margin: var(--space-8) 0;
}

.user-dropdown-item {
    display: flex;
    align-items: center;
    gap: var(--space-12);
    padding: var(--space-12) var(--space-16);
    font-size: var(--font-size-14);
    font-weight: var(--font-weight-medium);
    color: var(--color-text-secondary);
    text-decoration: none;
    transition: all var(--duration-fast) var(--ease-out);
}

.user-dropdown-item:hover {
    background: var(--color-gray-50);
    color: var(--color-text-primary);
}

.user-dropdown-item i {
    width: 18px;
    text-align: center;
    color: var(--color-text-tertiary);
}

.user-dropdown-item:hover i {
    color: var(--color-primary);
}

.user-dropdown-item.logout {
    color: var(--color-error);
}

.user-dropdown-item.logout:hover {
    background: var(--color-error-light);
    color: var(--color-error-dark);
}

.user-dropdown-item.logout i {
    color: var(--color-error);
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .top-nav-area {
        flex-direction: column;
        align-items: stretch;
        gap: var(--space-16);
    }

    .search-container {
        max-width: 100%;
    }

    .top-nav-actions {
        justify-content: flex-end;
    }
}
</style>

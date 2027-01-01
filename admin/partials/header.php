<?php
/**
 * Admin Header Partial
 * Includes HTML head, sidebar, top bar, and required JS.
 * Dashboard link is always visible.
 */
$pageTitle = $pageTitle ?? 'Admin';
$user = function_exists('currentUser') ? currentUser() : ($_SESSION['user'] ?? null);
$userName = $user['username'] ?? 'Staff';
$isAdmin = ($user && ($user['role_id'] ?? 0) == 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ($pageTitle ?? 'Admin') . ' - ' . setting('company_name', 'Car Rental'); ?></title>
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/admin.css">
    <script src="<?php echo APP_URL; ?>/assets/js/lucide.js" defer></script>
    <script src="<?php echo APP_URL; ?>/assets/js/theme-switcher.js" defer></script>
    <script src="<?php echo APP_URL; ?>/public/js/datepicker.js" defer></script>
    <style>
        /* Inline SVG icon sizing */
        .icon {
            width: 1.2rem;
            height: 1.2rem;
            vertical-align: middle;
            margin-right: 0.5rem;
            stroke: currentColor;
            fill: none;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        .btn .icon, .action-btn .icon { width: 1rem; height: 1rem; margin-right: 0.3rem; }
        .kpi-icon .icon { width: 1.8rem; height: 1.8rem; margin: 0; }
        .act-icon .icon { width: 1.2rem; height: 1.2rem; margin: 0; }

        /* Theme toggle button */
        .theme-toggle {
            background: var(--surface-hover);
            border: 1px solid var(--border);
            color: var(--text-secondary);
            border-radius: 24px;
            cursor: pointer;
            padding: 0;
            margin: 0.5rem 0 0 0.5rem;
            transition: background 180ms ease, border-color 180ms ease, color 180ms ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            position: relative;
        }
        .theme-toggle:hover {
            background: var(--surface-active);
            border-color: var(--text-muted);
            color: var(--text-primary);
        }
        .theme-toggle .icon-sun,
        .theme-toggle .icon-moon {
            transition: opacity 200ms ease, transform 200ms ease;
            position: absolute;
        }
        body:not(.dark-mode) .theme-toggle .icon-sun { opacity: 0; transform: scale(0.7); }
        body:not(.dark-mode) .theme-toggle .icon-moon { opacity: 1; transform: scale(1); }
        body.dark-mode .theme-toggle .icon-sun { opacity: 1; transform: scale(1); }
        body.dark-mode .theme-toggle .icon-moon { opacity: 0; transform: scale(0.7); }

        /* "Preview Customer Site" button styling */
        .preview-site-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
            font-weight: 500;
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            background: var(--bg-card);
            color: var(--text-secondary);
            text-decoration: none;
            transition: background 180ms ease, border-color 180ms ease, color 180ms ease;
            margin-right: 1rem;
        }
        .preview-site-btn:hover {
            background: var(--surface-hover);
            border-color: var(--text-muted);
            color: var(--text-primary);
        }
        .preview-site-btn .icon {
            width: 1rem;
            height: 1rem;
            margin: 0;
        }
        /* Hide text on very small screens, keep only icon */
        @media (max-width: 600px) {
            .preview-site-btn .btn-text {
                display: none;
            }
            .preview-site-btn {
                padding: 0.5rem;
            }
        }

        /* Danger Zone Reset Button */
        .danger-zone {
            margin-top: 1.5rem;
            padding: 0.75rem 1rem;
            border-top: 1px solid var(--border);
        }
        .danger-zone-label {
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--danger);
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        .btn-reset-all {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            width: 100%;
            padding: 0.5rem 0.75rem;
            background: transparent;
            border: 1px solid var(--danger);
            color: var(--danger);
            border-radius: var(--radius-md, 6px);
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s, color 0.15s;
            text-decoration: none;
        }
        .btn-reset-all:hover {
            background: var(--danger);
            color: #fff;
        }
    </style>
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/admin.css">
</head>
<body>
    <aside class="sidebar">
        <h2>Car Rental</h2>
        <nav>
            <!-- Dashboard always visible -->
            <a href="<?php echo APP_URL; ?>/admin/dashboard.php" class="<?php echo ($pageTitle ?? '') === 'Dashboard' ? 'active' : ''; ?>">
                <svg class="icon" viewBox="0 0 24 24"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                Dashboard
            </a>

            <?php if (userHasPermission('vehicles.view')): ?>
            <a href="<?php echo APP_URL; ?>/admin/vehicles/index.php" class="<?php echo ($pageTitle ?? '') === 'Vehicles' ? 'active' : ''; ?>">
                <svg class="icon" viewBox="0 0 24 24"><path d="M14 16H9m10 0h3v-3.15a1 1 0 0 0-.84-.99L16 11l-2.7-3.6a1 1 0 0 0-.8-.4H5.24a2 2 0 0 0-1.8 1.1l-.8 1.63A6 6 0 0 0 2 12.42V16h2"/><circle cx="6.5" cy="16.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/></svg>
                Vehicles
            </a>
            <?php endif; ?>

            <?php if (userHasPermission('bookings.view')): ?>
            <a href="<?php echo APP_URL; ?>/admin/bookings/index.php" class="<?php echo ($pageTitle ?? '') === 'Bookings' ? 'active' : ''; ?>">
                <svg class="icon" viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M9 3v18"/></svg>
                Bookings
            </a>
            <?php endif; ?>

            <?php if (userHasPermission('customers.view')): ?>
            <a href="<?php echo APP_URL; ?>/admin/customers/index.php" class="<?php echo ($pageTitle ?? '') === 'Customers' ? 'active' : ''; ?>">
                <svg class="icon" viewBox="0 0 24 24"><circle cx="9" cy="7" r="4"/><path d="M3 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2"/><path d="M16 11l2 2 4-4"/></svg>
                Customers
            </a>
            <?php endif; ?>

            <?php if (userHasPermission('calendar.view') || userHasPermission('bookings.view')): ?>
            <a href="<?php echo APP_URL; ?>/admin/calendar/index.php" class="<?php echo ($pageTitle ?? '') === 'Calendar' ? 'active' : ''; ?>">
                <svg class="icon" viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M9 3v18"/></svg>
                Calendar
            </a>
            <?php endif; ?>

            <?php if (userHasPermission('settings.manage') || userHasPermission('pricing.view')): ?>
            <a href="<?php echo APP_URL; ?>/admin/pricing/index.php" class="<?php echo ($pageTitle ?? '') === 'Pricing' ? 'active' : ''; ?>">
                <svg class="icon" viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                Pricing
            </a>
            <?php endif; ?>

            <?php if (userHasPermission('users.view')): ?>
            <a href="<?php echo APP_URL; ?>/admin/users/index.php" class="<?php echo ($pageTitle ?? '') === 'Users' ? 'active' : ''; ?>">
                <svg class="icon" viewBox="0 0 24 24"><circle cx="12" cy="10" r="3"/><path d="M12 13a8 8 0 0 0-8 8"/><path d="M18 8l2 2 4-4"/></svg>
                Users
            </a>
            <?php endif; ?>

            <?php if (userHasPermission('settings.manage')): ?>
            <a href="<?php echo APP_URL; ?>/admin/settings/index.php" class="<?php echo ($pageTitle ?? '') === 'Settings' ? 'active' : ''; ?>">
                <svg class="icon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                Settings
            </a>
            <?php endif; ?>

            <?php if (userHasPermission('reports.view')): ?>
            <a href="<?php echo APP_URL; ?>/admin/reports/index.php" class="<?php echo ($pageTitle ?? '') === 'Reports' ? 'active' : ''; ?>">
                <svg class="icon" viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                Reports
            </a>
            <?php endif; ?>

            <!-- Theme toggle button -->
            <button id="theme-toggle" class="theme-toggle" aria-label="Toggle theme">
                <svg class="icon-sun" viewBox="0 0 24 24" width="16" height="16"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                <svg class="icon-moon" viewBox="0 0 24 24" width="16" height="16"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
            </button>

            <a href="<?php echo APP_URL; ?>/admin/logout.php" class="logout-link">
                <svg class="icon" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Sign Out
            </a>

            <?php if ($isAdmin): ?>
            <div class="danger-zone">
                <p class="danger-zone-label">Danger Zone</p>
                <button id="resetAllDataBtn" class="btn-reset-all">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                    </svg>
                    Reset All Data
                </button>
            </div>
            <?php endif; ?>
        </nav>
    </aside>

    <div class="main-wrapper">
        <div class="top-bar">
            <h1><?php echo e($pageTitle); ?></h1>
            <div style="display: flex; align-items: center;">
                <!-- Preview Customer Site Button -->
                <a href="<?php echo APP_URL; ?>/public/" target="_blank" rel="noopener noreferrer" class="preview-site-btn" title="Preview Customer Site">
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                        <polyline points="15 3 21 3 21 9"/>
                        <line x1="10" y1="14" x2="21" y2="3"/>
                    </svg>
                    <span class="btn-text">Preview Customer Site</span>
                </a>

                <!-- User info -->
                <div class="user-info">
                    <svg class="icon" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M12 12a6 6 0 0 0-6 6"/></svg>
                    <?php echo e($userName); ?>
                    <a href="<?php echo APP_URL; ?>/admin/logout.php" title="Logout">
                        <svg class="icon" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    </a>
                </div>
            </div>
        </div>
        <div class="content-area">
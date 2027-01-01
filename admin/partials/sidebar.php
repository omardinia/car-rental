
<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

?>
<aside class="sidebar">
    <h2>Car Rental</h2>
    <nav>
        <a href="http://localhost/car-rental/admin/dashboard.php" class="<?php echo ($pageTitle ?? '') === 'Dashboard' ? 'active' : ''; ?>">Dashboard</a>
        <a href="http://localhost/car-rental/admin/vehicles/index.php" class="<?php echo ($pageTitle ?? '') === 'Vehicles' ? 'active' : ''; ?>">Vehicles</a>
        <a href="http://localhost/car-rental/admin/bookings/index.php" class="<?php echo ($pageTitle ?? '') === 'Bookings' ? 'active' : ''; ?>">Bookings</a>
        <a href="http://localhost/car-rental/admin/customers/index.php" class="<?php echo ($pageTitle ?? '') === 'Customers' ? 'active' : ''; ?>">Customers</a>
        <a href="http://localhost/car-rental/admin/calendar/index.php" class="<?php echo ($pageTitle ?? '') === 'Calendar' ? 'active' : ''; ?>">Calendar</a>
        <a href="http://localhost/car-rental/admin/pricing/index.php" class="<?php echo ($pageTitle ?? '') === 'Pricing' ? 'active' : ''; ?>">Pricing</a>
        <a href="http://localhost/car-rental/admin/users/index.php" class="<?php echo ($pageTitle ?? '') === 'Users' ? 'active' : ''; ?>">Users</a>
        <a href="http://localhost/car-rental/admin/settings/index.php" class="<?php echo ($pageTitle ?? '') === 'Settings' ? 'active' : ''; ?>">Settings</a>
        <a href="http://localhost/car-rental/admin/reports/index.php" class="<?php echo ($pageTitle ?? '') === 'Reports' ? 'active' : ''; ?>">Reports</a>
    </nav>
    <div class="logout-link">
        <a href="http://localhost/car-rental/admin/logout.php">Sign Out</a>
    </div>
    <?php if (true): // temporarily bypass admin check ?>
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
    <p style="color:red; background:white; padding:1rem; position:fixed; bottom:0; left:0; z-index:99999;">SIDEBAR LOADED</p>
</aside>
<?php
/**
 * Admin Settings – with logo upload and policy pages
 */

$pageTitle = 'Settings';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../app/Repositories/SettingsRepository.php';

use App\Repositories\SettingsRepository;

requireLogin();
requirePermission('settings.manage');

$settingsRepo = new SettingsRepository();

// Helper to upload logo file
function handleLogoUpload(array $file): ?string {
    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    $allowed = ['jpg','jpeg','png','gif','webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) return null;
    if ($file['size'] > 2 * 1024 * 1024) return null;

    $dir = ROOT_DIR . '/public/assets/images/site';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $safeName = 'logo.' . $ext;
    $dest = $dir . '/' . $safeName;
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return 'public/assets/images/site/' . $safeName;
    }
    return null;
}

$settingsGroups = [
    [
        'title'       => 'General Information',
        'icon'        => '<svg class="icon" viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/></svg>',
        'description'=> 'Basic company details used throughout the system.',
        'fields'      => [
            'company_name'  => ['label' => 'Company Name',        'type' => 'text',   'default' => ''],
            'company_email' => ['label' => 'Contact Email',       'type' => 'email',  'default' => ''],
            'company_phone' => ['label' => 'Phone Number',        'type' => 'text',   'default' => ''],
            'site_logo'     => ['label' => 'Logo',                'type' => 'file',   'default' => ''],
        ]
    ],
    [
        'title'       => 'Contact & Location',
        'icon'        => '<svg class="icon" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
        'description'=> 'Physical address, business hours, and map coordinates shown to customers.',
        'fields'      => [
            'company_address'   => ['label' => 'Address',            'type' => 'textarea', 'default' => '', 'helper' => 'Full street address, city, zip'],
            'opening_hours'     => ['label' => 'Opening Hours',      'type' => 'textarea', 'default' => '', 'helper' => 'e.g. Mon–Fri: 8:00 AM – 6:00 PM, Sat: 9:00 AM – 4:00 PM'],
            'map_latitude'      => ['label' => 'Map Latitude',       'type' => 'text',     'default' => '', 'helper' => 'e.g. 35.7595'],
            'map_longitude'     => ['label' => 'Map Longitude',      'type' => 'text',     'default' => '', 'helper' => 'e.g. -5.8340'],
        ]
    ],
    [
        'title'       => 'Rental Configuration',
        'icon'        => '<svg class="icon" viewBox="0 0 24 24"><path d="M14 16H9m10 0h3v-3.15a1 1 0 0 0-.84-.99L16 11l-2.7-3.6a1 1 0 0 0-.8-.4H5.24a2 2 0 0 0-1.8 1.1l-.8 1.63A6 6 0 0 0 2 12.42V16h2"/><circle cx="6.5" cy="16.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/></svg>',
        'description'=> 'Configure the rules used for vehicle rentals.',
        'fields'      => [
            'min_rental_days' => ['label' => 'Minimum Rental Days',     'type' => 'number', 'default' => '1'],
            'max_rental_days' => ['label' => 'Maximum Rental Days',     'type' => 'number', 'default' => '30'],
            'booking_prefix'  => ['label' => 'Booking Reference Prefix', 'type' => 'text',   'default' => 'CR-', 'helper' => 'Prefix for generated references'],
            'date_format'     => ['label' => 'Date Format',             'type' => 'text',   'default' => 'Y-m-d', 'helper' => 'PHP format, e.g. Y-m-d'],
            'timezone'        => ['label' => 'Timezone',                'type' => 'text',   'default' => 'America/New_York', 'helper' => 'e.g. America/New_York'],
        ]
    ],
    [
        'title'       => 'Policies',
        'icon'        => '<svg class="icon" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
        'description'=> 'Content for public policy pages.',
        'fields'      => [
            'cancellation_policy' => ['label' => 'Cancellation Policy', 'type' => 'textarea', 'default' => ''],
            'privacy_policy'      => ['label' => 'Privacy Policy',      'type' => 'textarea', 'default' => ''],
            'terms_conditions'    => ['label' => 'Terms & Conditions', 'type' => 'textarea', 'default' => ''],
            'rental_policy'       => ['label' => 'Rental Policy',       'type' => 'textarea', 'default' => ''],
        ]
    ]
];

$errors = [];
$currentSettings = $settingsRepo->all();

if (isPost()) {
    csrfCheck();

    // Handle logo upload
    if (!empty($_FILES['site_logo']['name'])) {
        $logoPath = handleLogoUpload($_FILES['site_logo']);
        if ($logoPath) {
            $settingsRepo->set('site_logo', $logoPath);
        }
    }

    foreach ($settingsGroups as $group) {
        foreach ($group['fields'] as $key => $meta) {
            if ($meta['type'] === 'file') continue; // skip file upload in normal loop
            $value = post($key, null);
            if ($value === null && array_key_exists('default', $meta)) {
                $value = $meta['default'];
            }
            $settingsRepo->set($key, $value !== null ? trim($value) : '');
        }
    }

    $currentSettings = $settingsRepo->all();
    setFlash('success', 'Settings saved successfully.');
    redirect('index.php');
}
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
    .settings-container { max-width: 860px; margin: 0 auto; }
    .settings-header { margin-bottom: 2.5rem; }
    .settings-header h2 { font-size: 1.8rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--text-primary); }
    .settings-subtitle { color: var(--text-secondary); font-size: 0.95rem; }
    .settings-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-lg, 12px); padding: 1.5rem 1.8rem; margin-bottom: 1.8rem; box-shadow: var(--shadow-sm); }
    .settings-card-header { display: flex; align-items: flex-start; gap: 0.8rem; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-light); }
    .settings-card-header .icon { width: 1.4rem; height: 1.4rem; stroke: var(--text-secondary); flex-shrink: 0; margin-top: 2px; }
    .settings-card-header h3 { font-size: 1.1rem; font-weight: 600; color: var(--text-primary); margin-bottom: 0.15rem; }
    .settings-card-header .section-desc { color: var(--text-muted); font-size: 0.85rem; }
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.2rem; }
    .form-group { display: flex; flex-direction: column; }
    .form-group.full-width { grid-column: span 2; }
    .form-group label { font-weight: 600; font-size: 0.9rem; margin-bottom: 0.3rem; color: var(--text-primary); }
    .form-group input[type=text], .form-group input[type=email], .form-group input[type=number], .form-group textarea { padding: 0.65rem 0.8rem; border: 1px solid var(--border); border-radius: var(--radius-md, 8px); font-size: 0.9rem; background: var(--bg-main); color: var(--text-primary); transition: border-color 0.15s, box-shadow 0.15s; }
    .form-group input:focus, .form-group textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(20, 184, 166, 0.15); outline: none; }
    .form-group textarea { resize: vertical; min-height: 100px; }
    .form-group input[type=file] { padding: 0.5rem 0; }
    .field-helper { font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem; }
    .error { color: var(--danger); font-size: 0.85rem; margin-top: 0.25rem; }
    .settings-actions { display: flex; justify-content: flex-end; margin-top: 0.5rem; gap: 1rem; align-items: center; }
    .btn-save { display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.6rem 1.5rem; font-weight: 600; font-size: 0.95rem; border-radius: var(--radius-md, 8px); background: var(--primary); color: #fff; border: 1px solid var(--primary); cursor: pointer; transition: background 0.15s, border-color 0.15s; }
    .btn-save:hover { background: var(--primary-hover); border-color: var(--primary-hover); }
    .btn-save svg { width: 1rem; height: 1rem; stroke: #fff; }
    @media (max-width: 700px) { .form-grid { grid-template-columns: 1fr; } .form-group.full-width { grid-column: span 1; } }
</style>

<div class="settings-container">
    <div class="settings-header">
        <h2>Settings</h2>
        <p class="settings-subtitle">Manage your company's system configuration and rental preferences.</p>
    </div>

    <form method="POST" action="" enctype="multipart/form-data">
        <?php echo csrfField(); ?>

        <?php foreach ($settingsGroups as $group): ?>
            <div class="settings-card">
                <div class="settings-card-header">
                    <span class="icon"><?php echo $group['icon']; ?></span>
                    <div>
                        <h3><?php echo e($group['title']); ?></h3>
                        <?php if (!empty($group['description'])): ?>
                            <p class="section-desc"><?php echo e($group['description']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="form-grid">
                    <?php foreach ($group['fields'] as $key => $meta): 
                        $currentValue = $currentSettings[$key] ?? ($meta['default'] ?? '');
                        $fullWidth = ($meta['type'] === 'textarea') ? ' full-width' : '';
                    ?>
                        <div class="form-group<?php echo $fullWidth; ?>">
                            <label for="<?php echo e($key); ?>"><?php echo e($meta['label']); ?></label>
                            <?php if ($meta['type'] === 'textarea'): ?>
                                <textarea id="<?php echo e($key); ?>" name="<?php echo e($key); ?>" rows="4"><?php echo e($currentValue); ?></textarea>
                            <?php elseif ($meta['type'] === 'file'): ?>
                                <input type="file" id="<?php echo e($key); ?>" name="<?php echo e($key); ?>" accept="image/*">
                                <?php if (!empty($currentValue)): ?>
                                    <img src="<?php echo APP_URL . '/' . ltrim($currentValue, '/'); ?>" style="max-width:120px; margin-top:0.5rem;">
                                <?php endif; ?>
                            <?php else: ?>
                                <input type="<?php echo $meta['type']; ?>" id="<?php echo e($key); ?>" name="<?php echo e($key); ?>" value="<?php echo e($currentValue); ?>">
                            <?php endif; ?>
                            <?php if (!empty($meta['helper'])): ?>
                                <span class="field-helper"><?php echo e($meta['helper']); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="settings-actions">
            <button type="submit" class="btn-save">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                    <polyline points="17 21 17 13 7 13 7 21"/>
                    <polyline points="7 3 7 8 15 8"/>
                </svg>
                Save Changes
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
<?php
/**
 * Alerts Partial
 *
 * Displays flash messages (from session) and optional inline errors.
 * Include this after the header on any admin page that needs message display.
 */
?>

<?php
// Display flash messages for common keys
$flashKeys = ['success', 'error', 'warning', 'info'];
foreach ($flashKeys as $key) {
    $flash = getFlash($key);
    if ($flash):
?>
    <div class="alert alert-<?php echo e($key); ?>">
        <?php echo e($flash); ?>
    </div>
<?php
    endif;
}

// Display inline validation errors if $errors array is set
if (!empty($errors) && is_array($errors)):
?>
    <div class="alert alert-error">
        <ul>
            <?php foreach ($errors as $field => $message): ?>
                <li><strong><?php echo e(ucfirst($field)); ?>:</strong> <?php echo e($message); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
<?php
$pageTitle = 'Contact Us';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';   // setting() helper
require_once __DIR__ . '/partials/header.php';

// Coordinates from settings, fallback to Tanger if empty
$mapLat  = setting('map_latitude',  '35.7595');
$mapLng  = setting('map_longitude', '-5.8340');
$address = setting('company_address', '');
?>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<style>
    /* Contact layout – two columns on desktop */
    .contact-map-layout {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
        align-items: start;
    }
    .contact-map-layout .contact-info-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-md, 10px);
        padding: 1.8rem;
        box-shadow: var(--shadow-sm);
    }
    .contact-map-layout .contact-info-card h3 {
        margin-bottom: 1.2rem;
    }
    .map-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-md, 10px);
        overflow: hidden;
        box-shadow: var(--shadow-sm);
    }
    #contact-map {
        width: 100%;
        height: 400px;
        min-height: 300px;
    }
    .map-error {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 400px;
        color: var(--text-secondary);
        font-size: 0.95rem;
        background: var(--bg-surface);
    }
    /* Responsive: stack vertically on small screens */
    @media (max-width: 750px) {
        .contact-map-layout {
            grid-template-columns: 1fr;
        }
    }
</style>

<section class="section">
    <div style="max-width:1100px; margin:0 auto;">
        <h2>Contact Us</h2>
        <p style="color: var(--text-secondary); margin-bottom:2rem;">Visit us or get in touch. We’d love to hear from you.</p>

        <div class="contact-map-layout">
            <!-- Contact Information (left side) -->
            <div class="contact-info-card">
                <h3>Our Location</h3>

                <div class="contact-item">
                    <div class="contact-icon-circle">
                        <svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    </div>
                    <div>
                        <strong>Address</strong>
                        <p><?php echo nl2br(e($address ?: 'Tanger, Morocco')); ?></p>
                    </div>
                </div>

                <div class="contact-item">
                    <div class="contact-icon-circle">
                        <svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                    </div>
                    <div>
                        <strong>Phone</strong>
                        <p><?php echo e(setting('company_phone', '+212 539 123 456')); ?></p>
                    </div>
                </div>

                <div class="contact-item">
                    <div class="contact-icon-circle">
                        <svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                    </div>
                    <div>
                        <strong>Email</strong>
                        <p><?php echo e(setting('company_email', 'contact@tangerauto.ma')); ?></p>
                    </div>
                </div>

                <div class="contact-item">
                    <div class="contact-icon-circle">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </div>
                    <div>
                        <strong>Opening Hours</strong>
                        <p><?php echo nl2br(e(setting('opening_hours', 'Mon–Fri: 8:00 AM – 6:00 PM'))); ?></p>
                    </div>
                </div>
            </div>

            <!-- Map (right side) -->
            <div class="map-card">
                <div id="contact-map">
                    <div class="map-error">Loading map…</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const mapContainer = document.getElementById('contact-map');
    if (!mapContainer) return;

    // Check if Leaflet loaded
    if (typeof L === 'undefined') {
        mapContainer.innerHTML = '<div class="map-error">Map could not be loaded. Please try again later.</div>';
        return;
    }

    const lat = <?php echo (float)$mapLat; ?>;
    const lng = <?php echo (float)$mapLng; ?>;
    const address = "<?php echo e(addslashes($address ?: 'Tanger, Morocco')); ?>";

    try {
        const map = L.map('contact-map', {
            center: [lat, lng],
            zoom: 15,
            scrollWheelZoom: false,
            dragging: true,
            zoomControl: true,
        });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            maxZoom: 19,
        }).addTo(map);

        L.marker([lat, lng]).addTo(map)
            .bindPopup(address)
            .openPopup();

        // Invalidate size after a slight delay to ensure container is visible
        setTimeout(function() { map.invalidateSize(); }, 200);
    } catch (e) {
        mapContainer.innerHTML = '<div class="map-error">Unable to display map. Please check your internet connection.</div>';
    }
});
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
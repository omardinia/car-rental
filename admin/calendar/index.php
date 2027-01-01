<?php
/**
 * Admin Fleet Calendar – with clickable bookings modal
 * Now includes overdue bookings and shows payment status.
 */

$pageTitle = 'Calendar';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();

$pdo = Database::getConnection();

// Month/year navigation (unchanged)
$year  = (int)get('year', date('Y'));
$month = (int)get('month', date('m'));
if ($month < 1) { $month = 12; $year--; }
if ($month > 12) { $month = 1; $year++; }

$firstDayOfMonth = new DateTime("{$year}-{$month}-01");
$lastDayOfMonth  = clone $firstDayOfMonth;
$lastDayOfMonth->modify('last day of this month');

$startDate = clone $firstDayOfMonth;
$startDate->modify('Monday this week');
$endDate   = clone $lastDayOfMonth;
$endDate->modify('Sunday this week');
$endDate->modify('+1 day');
$interval  = new DateInterval('P1D');
$period    = new DatePeriod($startDate, $interval, $endDate);

$dates = [];
foreach ($period as $date) {
    $dates[] = $date->format('Y-m-d');
}

// Vehicles
$vehiclesStmt = $pdo->query("SELECT id, brand, model, registration_number FROM vehicles WHERE status IN ('active','maintenance') ORDER BY brand, model");
$vehicles = $vehiclesStmt->fetchAll(PDO::FETCH_ASSOC);

$rangeStart = reset($dates);
$rangeEnd   = end($dates);
$rangeEnd   = date('Y-m-d', strtotime($rangeEnd . ' +1 day'));

// Fetch bookings (now includes overdue bookings and payment_status)
$bookStmt = $pdo->prepare(
    "SELECT b.id, b.booking_reference, b.vehicle_id, b.customer_id, b.pickup_date, b.return_date,
            CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
            CONCAT(v.brand, ' ', v.model) AS vehicle_name,
            bs.display_name AS status_name,
            b.total_price,
            b.payment_status
     FROM bookings b
     JOIN booking_statuses bs ON b.booking_status_id = bs.id
     JOIN customers c ON b.customer_id = c.id
     JOIN vehicles v ON b.vehicle_id = v.id
     WHERE b.vehicle_id IN (SELECT id FROM vehicles)
       AND b.booking_status_id IN (SELECT id FROM booking_statuses WHERE name IN ('pending','confirmed','active','overdue'))
       AND b.pickup_date < :range_end
       AND b.return_date > :range_start"
);
$bookStmt->execute(['range_start' => $rangeStart, 'range_end' => $rangeEnd]);
$bookings = $bookStmt->fetchAll(PDO::FETCH_ASSOC);

// Maintenance and blocked dates (unchanged)
$maintStmt = $pdo->prepare("SELECT id, vehicle_id, start_date, end_date, description FROM vehicle_maintenance WHERE vehicle_id IN (SELECT id FROM vehicles) AND start_date < :range_end AND end_date > :range_start");
$maintStmt->execute(['range_start' => $rangeStart, 'range_end' => $rangeEnd]);
$maintenances = $maintStmt->fetchAll(PDO::FETCH_ASSOC);

$blockStmt = $pdo->prepare("SELECT id, vehicle_id, start_date, end_date, reason FROM blocked_dates WHERE (vehicle_id IN (SELECT id FROM vehicles) OR vehicle_id IS NULL) AND start_date < :range_end AND end_date > :range_start");
$blockStmt->execute(['range_start' => $rangeStart, 'range_end' => $rangeEnd]);
$blockedDates = $blockStmt->fetchAll(PDO::FETCH_ASSOC);

// Build calendar grid (unchanged)
$calendar = [];
foreach ($vehicles as $v) {
    $vid = $v['id'];
    $calendar[$vid] = [];
    foreach ($dates as $d) {
        $calendar[$vid][$d] = ['status' => 'available', 'info' => '', 'booking_id' => null];
    }
}

// Map bookings onto grid
foreach ($bookings as $b) {
    $vid = $b['vehicle_id'];
    if (!isset($calendar[$vid])) continue;
    $pickup = new DateTime($b['pickup_date']);
    $return = new DateTime($b['return_date']);
    $period = new DatePeriod($pickup, new DateInterval('P1D'), $return);
    foreach ($period as $day) {
        $dayStr = $day->format('Y-m-d');
        if (isset($calendar[$vid][$dayStr])) {
            $calendar[$vid][$dayStr]['status'] = 'booked';
            $calendar[$vid][$dayStr]['info'] = $b['customer_name'] . ' / ' . $b['vehicle_name'];
            $calendar[$vid][$dayStr]['booking_id'] = $b['id'];
        }
    }
}

// Maintenance and blocked dates (unchanged)
foreach ($maintenances as $m) {
    $vid = $m['vehicle_id'];
    if (!isset($calendar[$vid])) continue;
    $start = new DateTime($m['start_date']);
    $end   = new DateTime($m['end_date']);
    $period = new DatePeriod($start, new DateInterval('P1D'), $end);
    foreach ($period as $day) {
        $dayStr = $day->format('Y-m-d');
        if (isset($calendar[$vid][$dayStr])) {
            $calendar[$vid][$dayStr]['status'] = 'maintenance';
            $calendar[$vid][$dayStr]['info'] = $m['description'];
        }
    }
}
foreach ($blockedDates as $bl) {
    $vid = $bl['vehicle_id'];
    $start = new DateTime($bl['start_date']);
    $end   = new DateTime($bl['end_date']);
    $period = new DatePeriod($start, new DateInterval('P1D'), $end);
    foreach ($period as $day) {
        $dayStr = $day->format('Y-m-d');
        if ($vid) {
            if (isset($calendar[$vid][$dayStr])) {
                $calendar[$vid][$dayStr]['status'] = 'blocked';
                $calendar[$vid][$dayStr]['info'] = $bl['reason'];
            }
        } else {
            foreach ($calendar as $vId => $days) {
                if (isset($calendar[$vId][$dayStr])) {
                    $calendar[$vId][$dayStr]['status'] = 'blocked';
                    $calendar[$vId][$dayStr]['info'] = $bl['reason'];
                }
            }
        }
    }
}

$today = date('Y-m-d');

// Prepare booking details for modal (includes payment status)
$bookingDetails = [];
foreach ($bookings as $b) {
    $bookingDetails[$b['id']] = [
        'reference'      => $b['booking_reference'],
        'customer_name'  => $b['customer_name'],
        'vehicle_name'   => $b['vehicle_name'],
        'pickup_date'    => $b['pickup_date'],
        'return_date'    => $b['return_date'],
        'status'         => $b['status_name'],
        'total_price'    => number_format($b['total_price'], 2),
        'id'             => $b['id'],
        'payment_status' => ucfirst(str_replace('_', ' ', $b['payment_status'])),
        'payment_class'  => $b['payment_status'],
    ];
}
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
/* Calendar styles (unchanged) */
.calendar-wrapper {
    width: 100%;
    max-width: 100%;
    min-width: 0;
    background: var(--bg-card);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--border);
    overflow: hidden;
}
.calendar-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem 1.5rem 0.5rem;
    flex-wrap: wrap;
    gap: 1rem;
}
.calendar-toolbar h2 { margin: 0; font-size: 1.5rem; color: var(--text-primary); font-weight: 700; }
.calendar-toolbar .subtitle { margin: 0.25rem 0 0; color: var(--text-muted); font-size: 0.9rem; }
.toolbar-controls { display: flex; align-items: center; gap: 0.5rem; }
.toolbar-controls .current-month { font-weight: 600; font-size: 1.1rem; color: var(--text-primary); margin: 0 0.5rem; }
.calendar-scroll-container { width: 100%; max-width: 100%; overflow-x: auto; }
.calendar-table { width: auto; min-width: 100%; border-collapse: separate; border-spacing: 0; font-size: 0.8rem; color: var(--text-primary); }
.calendar-table th, .calendar-table td { padding: 0.5rem 2px; text-align: center; border: 1px solid var(--border-light); }
.calendar-table th { background: var(--surface-hover); font-weight: 600; color: var(--text-secondary); border-bottom: 2px solid var(--border); position: sticky; top: 0; z-index: 2; }
.vehicle-col-header { min-width: 160px; width: 160px; position: sticky; left: 0; z-index: 3; background: var(--surface-hover); text-align: left; padding-left: 0.75rem; }
.date-col { min-width: 60px; width: 60px; }
.date-col .weekday { display: block; font-size: 0.65rem; text-transform: uppercase; color: var(--text-muted); margin-bottom: 2px; }
.date-col .day-num { display: block; font-size: 0.9rem; font-weight: 600; }
.date-col.today { background: var(--primary-bg); border-radius: 4px; }
.date-col.weekend .day-num { color: var(--danger); }
.date-col.other-month { opacity: 0.3; }
.vehicle-cell { min-width: 160px; width: 160px; padding: 0.6rem 0.75rem; background: var(--bg-card); position: sticky; left: 0; z-index: 1; border-right: 1px solid var(--border); vertical-align: middle; }
.vehicle-name { font-weight: 600; font-size: 0.85rem; color: var(--text-primary); margin-bottom: 0.15rem; }
.vehicle-reg { font-size: 0.75rem; color: var(--text-muted); }
.cell { width: 60px; min-width: 60px; height: 40px; padding: 2px; border: 1px solid var(--border-light); cursor: default; background: var(--bg-card); }
.cell-booked { background: var(--info-bg); border-color: var(--info); border-radius: 4px; cursor: pointer; }
.cell-booked:hover { background: rgba(37,99,235,0.2); }
.cell-maintenance { background: var(--warning-bg); border-color: var(--warning); border-radius: 4px; cursor: pointer; }
.cell-blocked { background: var(--danger-bg); border-color: var(--danger); border-radius: 4px; cursor: not-allowed; }
.status-block { display: block; width: 100%; height: 100%; padding: 2px; font-size: 0.65rem; font-weight: 600; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }

/* Modal (improved) */
.calendar-modal-overlay {
    display: none;
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0,0,0,0.5);
    z-index: 1000;
    align-items: center;
    justify-content: center;
}
.calendar-modal {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 0;
    max-width: 520px;
    width: 90%;
    box-shadow: var(--shadow-lg);
    animation: modalIn 0.2s ease;
}
@keyframes modalIn { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    padding: 1.5rem 1.5rem 1rem;
    border-bottom: 1px solid var(--border-light);
}
.modal-header h3 { margin: 0; font-size: 1.15rem; font-weight: 600; }
.modal-subtitle { margin: 0.25rem 0 0; font-size: 0.85rem; color: var(--text-muted); }
.modal-close-btn {
    background: none;
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 0.25rem;
    cursor: pointer;
    color: var(--text-secondary);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.15s, color 0.15s;
}
.modal-close-btn:hover { background: var(--surface-hover); color: var(--text-primary); }

/* Modal body – detail card style */
.modal-body-card {
    background: var(--surface-hover);
    border: 1px solid var(--border-light);
    border-radius: var(--radius-md);
    margin: 1rem 1.5rem;
    padding: 1rem 1.2rem;
}
.detail-row {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    padding: 0.6rem 0;
    border-bottom: 1px solid var(--border-light);
    font-size: 0.92rem;
}
.detail-row:last-child { border-bottom: none; }
.detail-row .label {
    color: var(--text-muted);
    font-weight: 600;
    font-size: 0.8rem;
    text-transform: uppercase;
    min-width: 120px;
}
.detail-row .value {
    color: var(--text-primary);
    font-weight: 500;
    text-align: right;
}
/* Badge styles for payment in modal */
.status-badge {
    display: inline-block;
    padding: 0.15rem 0.5rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    border: 1px solid;
}
.payment-paid { background: rgba(22,163,74,0.15); color: var(--success); border-color: var(--success); }
.payment-partially_paid { background: rgba(234,179,8,0.15); color: #b45309; border-color: #b45309; }
.payment-unpaid { background: rgba(239,68,68,0.15); color: var(--danger); border-color: var(--danger); }
.payment-refunded { background: rgba(100,116,139,0.15); color: var(--text-muted); border-color: var(--text-muted); }

.modal-actions {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
    padding: 1rem 1.5rem 1.5rem;
}
</style>

<div class="calendar-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2>Fleet Calendar</h2>
        <p class="subtitle">Click on a booking to see details</p>
    </div>
    <div class="toolbar-controls">
        <a href="?year=<?php echo $month == 1 ? $year-1 : $year; ?>&month=<?php echo $month == 1 ? 12 : $month-1; ?>" class="btn btn-sm">← Previous</a>
        <a href="?year=<?php echo date('Y'); ?>&month=<?php echo date('m'); ?>" class="btn btn-sm">Today</a>
        <span class="current-month"><?php echo date('F Y', strtotime("{$year}-{$month}-01")); ?></span>
        <a href="?year=<?php echo $month == 12 ? $year+1 : $year; ?>&month=<?php echo $month == 12 ? 1 : $month+1; ?>" class="btn btn-sm">Next →</a>
    </div>
</div>

<div class="calendar-wrapper">
    <div class="calendar-scroll-container">
        <table class="calendar-table">
            <thead>
                <tr>
                    <th class="vehicle-col-header">Vehicle</th>
                    <?php foreach ($dates as $date): 
                        $isToday = ($date === $today);
                        $isWeekend = (date('N', strtotime($date)) >= 6);
                        $isOtherMonth = (date('Y-m', strtotime($date)) !== "$year-" . sprintf('%02d', $month));
                    ?>
                        <th class="date-col <?php echo $isToday ? 'today' : ''; ?> <?php echo $isWeekend ? 'weekend' : ''; ?> <?php echo $isOtherMonth ? 'other-month' : ''; ?>">
                            <span class="weekday"><?php echo date('D', strtotime($date)); ?></span>
                            <span class="day-num"><?php echo date('d', strtotime($date)); ?></span>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($vehicles as $v): ?>
                    <tr>
                        <td class="vehicle-cell sticky-col">
                            <div class="vehicle-name"><?php echo e($v['brand'] . ' ' . $v['model']); ?></div>
                            <div class="vehicle-reg"><?php echo e($v['registration_number']); ?></div>
                        </td>
                        <?php foreach ($dates as $date): 
                            $cell = $calendar[$v['id']][$date] ?? ['status' => 'available', 'info' => '', 'booking_id' => null];
                            $status = $cell['status'];
                            $info   = $cell['info'];
                            $bid    = $cell['booking_id'];
                            $isOtherMonth = (date('Y-m', strtotime($date)) !== "$year-" . sprintf('%02d', $month));
                        ?>
                            <td class="cell cell-<?php echo $status; ?> <?php echo $isOtherMonth ? 'other-month' : ''; ?>"
                                <?php if ($status === 'booked' && $bid): ?>
                                    data-booking-id="<?php echo $bid; ?>"
                                    title="Click for details"
                                <?php endif; ?>>
                                <?php if ($status !== 'available'): ?>
                                    <span class="status-block" data-status="<?php echo $status; ?>"><?php echo e($info ?: ucfirst($status)); ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Improved Booking Details Modal -->
<div class="calendar-modal-overlay" id="bookingModal">
    <div class="calendar-modal">
        <div class="modal-header">
            <div>
                <h3>Booking Details</h3>
                <p class="modal-subtitle">Quick overview of the reservation</p>
            </div>
            <button type="button" class="modal-close-btn" onclick="closeModal()" aria-label="Close">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body-card" id="modalContent">
            <!-- Filled by JavaScript -->
        </div>
        <div class="modal-actions">
            <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal()">Close</button>
            <a href="#" id="viewFullBookingLink" class="btn btn-primary btn-sm">View Full Booking</a>
        </div>
    </div>
</div>

<script>
const bookingData = <?php echo json_encode($bookingDetails); ?>;

document.addEventListener('DOMContentLoaded', function() {
    const cells = document.querySelectorAll('.cell-booked[data-booking-id]');
    const modal = document.getElementById('bookingModal');
    const modalContent = document.getElementById('modalContent');
    const viewLink = document.getElementById('viewFullBookingLink');

    cells.forEach(cell => {
        cell.addEventListener('click', function() {
            const bid = this.dataset.bookingId;
            const details = bookingData[bid];
            if (details) {
                // Build a clean detail card layout
                modalContent.innerHTML = `
                    <div class="detail-row">
                        <span class="label">Reference</span>
                        <span class="value">${details.reference}</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Customer</span>
                        <span class="value">${details.customer_name}</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Vehicle</span>
                        <span class="value">${details.vehicle_name}</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Pickup</span>
                        <span class="value">${details.pickup_date}</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Return</span>
                        <span class="value">${details.return_date}</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Booking Status</span>
                        <span class="value">${details.status}</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Payment</span>
                        <span class="value"><span class="status-badge ${details.payment_class ? 'payment-'+details.payment_class : ''}">${details.payment_status}</span></span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Total</span>
                        <span class="value"><?php echo $currencySymbol ?? '$'; ?>${details.total_price}</span>
                    </div>
                `;
                viewLink.href = '../bookings/view.php?id=' + bid;
                modal.style.display = 'flex';
            }
        });
    });

    modal.addEventListener('click', function(e) {
        if (e.target === modal) closeModal();
    });
});

function closeModal() {
    document.getElementById('bookingModal').style.display = 'none';
}
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
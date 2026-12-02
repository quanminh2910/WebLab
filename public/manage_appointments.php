<?php
require_once __DIR__ . '/../includes/service-management.php';
require_once __DIR__ . '/../includes/appointments.php';
requireManagementAccess(); // Administrators only; customers receive 403.

$pageTitle = 'Manage Appointments';
$appointments = [];
$errorMessage = null;

// Filters arrive in the URL (GET), so a filtered list can be bookmarked or refreshed.
$statusFilter = $_GET['status'] ?? 'all';
if (!is_string($statusFilter) || !in_array($statusFilter, [...APPOINTMENT_STATUSES, 'all'], true)) {
    $statusFilter = 'all';
}
$dateFilter = $_GET['date'] ?? '';
if (!is_string($dateFilter) || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $dateFilter)) {
    $dateFilter = '';
}
$filterQuery = http_build_query(['status' => $statusFilter, 'date' => $dateFilter]);

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'POST') {
        $id = filter_var($_POST['appointment_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $newStatus = $_POST['status'] ?? '';
        if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            $errorMessage = 'Your form expired. Please try again.';
        } elseif (!$id || !is_string($newStatus) || !in_array($newStatus, ['completed', 'cancelled'], true)) {
            http_response_code(400);
            $errorMessage = 'Choose a valid appointment and status.';
        } elseif (!updateAppointmentStatus($id, $newStatus)) {
            http_response_code(409);
            $errorMessage = 'This appointment cannot be changed. Only booked appointments can be updated: '
                . 'mark a visit completed after it starts, or cancel it before it starts.';
        } else {
            setManagementFlash('Appointment #' . $id . ' marked as ' . $newStatus . '.');
            header('Location: manage_appointments.php?' . $filterQuery, true, 303);
            exit;
        }
    } elseif (!in_array($method, ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD, POST');
        http_response_code(405);
        $errorMessage = 'Use the appointment list to manage bookings.';
    }
    $now = spaLocalNow();
    $token = csrfToken();
    $appointments = allAppointments($statusFilter, $dateFilter);
} catch (RuntimeException $error) { // Includes PDOException
    error_log('Appointment management error: ' . $error->getMessage());
    http_response_code(503);
    $errorMessage = 'Appointments are temporarily unavailable. Please try again shortly.';
}
$flashMessage = pullManagementFlash();

$breadcrumbs = ['My Account' => '../public/dashboard.php', 'Manage Appointments' => null];
require __DIR__ . '/../components/management_header.php';
?>
<div class="management-heading">
    <div>
        <h1>Manage Appointments</h1>
        <p class="mb-0">View all bookings and update their status. Times are in Ho Chi Minh City time.</p>
    </div>
</div>

<?php if ($flashMessage !== null): ?>
    <div class="alert alert-success" role="status"><?= escapeHtml($flashMessage) ?></div>
<?php endif; ?>
<?php if ($errorMessage !== null): ?>
    <div class="alert alert-danger" role="alert"><?= escapeHtml($errorMessage) ?></div>
<?php endif; ?>

<form method="get" action="manage_appointments.php" class="management-panel row g-3 align-items-end mb-4">
    <div class="col-sm-4">
        <label for="status-filter" class="form-label">Status</label>
        <select id="status-filter" name="status" class="form-select">
            <?php foreach (['all' => 'All statuses', 'booked' => 'Booked', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $value => $label): ?>
                <option value="<?= $value ?>"<?= $statusFilter === $value ? ' selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-sm-4">
        <label for="date-filter" class="form-label">Date</label>
        <input id="date-filter" type="date" name="date" class="form-control" value="<?= escapeHtml($dateFilter) ?>">
    </div>
    <div class="col-sm-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="manage_appointments.php" class="btn btn-outline-secondary">Clear</a>
    </div>
</form>

<?php if ($appointments === [] && $errorMessage === null): ?>
    <p class="management-panel">No appointments match these filters.</p>
<?php elseif ($appointments !== []): ?>
    <section class="management-panel" aria-labelledby="appointment-list-heading">
        <h2 id="appointment-list-heading" class="h4 mb-3">
            Appointments <span class="text-muted fs-6">(<?= count($appointments) ?>)</span>
        </h2>
        <div class="table-responsive" tabindex="0" role="region" aria-label="Appointments table; scroll horizontally on smaller screens">
            <table class="table table-striped management-table">
                <caption class="visually-hidden">Appointments with customer, service, specialist, time, status, and actions.</caption>
                <thead>
                    <tr>
                        <th scope="col">Date and time</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Service</th>
                        <th scope="col">Specialist</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $appointment): ?>
                        <?php
                        $start = new DateTimeImmutable($appointment['starts_at'], $now->getTimezone());
                        $isBooked = $appointment['status'] === 'booked';
                        $hasStarted = $start <= $now;
                        ?>
                        <tr>
                            <th scope="row">
                                <?= $start->format('D, j M Y') ?><br>
                                <?= $start->format('H:i') ?>–<?= escapeHtml(substr($appointment['ends_at'], 11, 5)) ?>
                            </th>
                            <td>
                                <?= escapeHtml($appointment['customer_name']) ?><br>
                                <small class="text-muted"><?= escapeHtml($appointment['customer_email']) ?></small>
                            </td>
                            <td><?= escapeHtml($appointment['service_name']) ?></td>
                            <td><?= escapeHtml($appointment['staff_name']) ?></td>
                            <td><span class="status-badge status-<?= $appointment['status'] ?>"><?= ucfirst($appointment['status']) ?></span></td>
                            <td>
                                <?php if ($isBooked): ?>
                                    <form method="post" action="manage_appointments.php?<?= escapeHtml($filterQuery) ?>" class="m-0">
                                        <input type="hidden" name="csrf_token" value="<?= escapeHtml($token) ?>">
                                        <input type="hidden" name="appointment_id" value="<?= (int) $appointment['id'] ?>">
                                        <?php if ($hasStarted): ?>
                                            <button type="submit" name="status" value="completed" class="btn btn-sm btn-outline-success">Mark completed</button>
                                        <?php else: ?>
                                            <button type="submit" name="status" value="cancelled" class="btn btn-sm btn-outline-danger"
                                                    data-confirm="Cancel this appointment?">Cancel</button>
                                        <?php endif; ?>
                                    </form>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/../components/management_footer.php'; ?>

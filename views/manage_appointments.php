<?php require __DIR__ . '/partials/management_header.php'; ?>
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

<form method="get" action="index.php?page=manage_appointments" class="management-panel row g-3 align-items-end mb-4">
    <input type="hidden" name="page" value="manage_appointments">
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
        <a href="index.php?page=manage_appointments" class="btn btn-outline-secondary">Clear</a>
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
                                    <form method="post" action="index.php?page=manage_appointments&<?= escapeHtml($filterQuery) ?>" class="m-0">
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
<?php require __DIR__ . '/partials/management_footer.php'; ?>

<?php
$employees = getAllEmployees();
$total_employees = count($employees);
$attendance_today = getAttendanceByDate(date('Y-m-d'));
$total_present = count($attendance_today);

$total_payroll = 0;
foreach ($employees as $emp) {
    $payroll = calculatePayroll($emp['id'], date('Y-m-01'), date('Y-m-d'));
    if ($payroll) {
        $total_payroll += $payroll['gross_pay'];
    }
}
?>

<div class="page-header">
    <h1><i class="fas fa-chart-line"></i> Dashboard</h1>
    <p>Welcome to ScrubNWash Payroll System</p>
</div>

<div class="row">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon bg-primary">
                <i class="fas fa-users"></i>
            </div>
            <h6>Total Employees</h6>
            <h3><?php echo $total_employees; ?></h3>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon bg-success">
                <i class="fas fa-check-circle"></i>
            </div>
            <h6>Present Today</h6>
            <h3><?php echo $total_present; ?></h3>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon bg-warning">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <h6>Monthly Payroll</h6>
            <h3>$<?php echo number_format($total_payroll, 2); ?></h3>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon bg-success">
                <i class="fas fa-fingerprint"></i>
            </div>
            <h6>Biometric Status</h6>
            <h3>Active</h3>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5><i class="fas fa-calendar-check"></i> Today's Attendance</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attendance_today as $att): ?>
                        <tr>
                            <td><?php echo $att['employee_name']; ?></td>
                            <td><?php echo $att['check_in_time'] ?? '-'; ?></td>
                            <td><?php echo $att['check_out_time'] ?? '-'; ?></td>
                            <td>
                                <span class="badge" style="background: <?php echo $att['status'] == 'present' ? '#4facfe' : '#fa709a'; ?>">
                                    <?php echo ucfirst($att['status']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
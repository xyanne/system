<?php
$employees = getAllEmployees();
$from_date = isset($_POST['from_date']) ? $_POST['from_date'] : date('Y-m-01');
$to_date = isset($_POST['to_date']) ? $_POST['to_date'] : date('Y-m-d');
$payroll_data = [];

foreach ($employees as $emp) {
    $payroll = calculatePayroll($emp['id'], $from_date, $to_date);
    if ($payroll) {
        $payroll_data[] = $payroll;
    }
}

$total_gross = array_sum(array_column($payroll_data, 'gross_pay'));
$total_tax = array_sum(array_column($payroll_data, 'tax'));
$total_insurance = array_sum(array_column($payroll_data, 'insurance'));
$total_pension = array_sum(array_column($payroll_data, 'pension'));
$total_deductions = array_sum(array_column($payroll_data, 'total_deductions'));
$total_net = array_sum(array_column($payroll_data, 'net_pay'));
$total_hours = array_sum(array_column($payroll_data, 'hours_worked'));
$total_days = array_sum(array_column($payroll_data, 'present_days'));
?>

<div class="page-header">
    <h1><i class="fas fa-money-bill-wave"></i> Payroll Management</h1>
    <p>Calculate and manage employee payroll for the selected period</p>
</div>

<!-- Date Range Selection -->
<div class="card mb-4">
    <div class="card-header">
        <h5><i class="fas fa-calendar-alt"></i> Select Payroll Period</h5>
    </div>
    <div class="card-body">
        <form method="POST" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label"><i class="fas fa-calendar"></i> From Date</label>
                <input type="date" class="form-control" name="from_date" value="<?php echo $from_date; ?>" required>
            </div>
            <div class="col-md-5">
                <label class="form-label"><i class="fas fa-calendar"></i> To Date</label>
                <input type="date" class="form-control" name="to_date" value="<?php echo $to_date; ?>" required>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search"></i> Calculate
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Summary Statistics -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon bg-primary">
                <i class="fas fa-users"></i>
            </div>
            <h6>Employees</h6>
            <h3><?php echo count($payroll_data); ?></h3>
            <small class="text-muted">Total in payroll</small>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon bg-info">
                <i class="fas fa-hourglass-half"></i>
            </div>
            <h6>Total Hours</h6>
            <h3><?php echo number_format($total_hours, 0); ?></h3>
            <small class="text-muted">Hours worked</small>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon bg-success">
                <i class="fas fa-dollar-sign"></i>
            </div>
            <h6>Total Gross Pay</h6>
            <h3>$<?php echo number_format($total_gross, 2); ?></h3>
            <small class="text-muted">Before deductions</small>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon bg-warning">
                <i class="fas fa-hand-holding-usd"></i>
            </div>
            <h6>Total Net Pay</h6>
            <h3>$<?php echo number_format($total_net, 2); ?></h3>
            <small class="text-muted">After deductions</small>
        </div>
    </div>
</div>

<!-- Deductions Summary -->
<div class="card mb-4">
    <div class="card-header">
        <h5><i class="fas fa-chart-pie"></i> Deductions Summary</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3 text-center">
                <div style="background: rgba(102, 126, 234, 0.1); padding: 20px; border-radius: 10px; margin-bottom: 15px;">
                    <h6 style="color: #667eea; margin-bottom: 10px;">Income Tax (15%)</h6>
                    <h3 style="color: #667eea; margin: 0;">$<?php echo number_format($total_tax, 2); ?></h3>
                </div>
            </div>
            <div class="col-md-3 text-center">
                <div style="background: rgba(79, 172, 254, 0.1); padding: 20px; border-radius: 10px; margin-bottom: 15px;">
                    <h6 style="color: #4facfe; margin-bottom: 10px;">Health Insurance (5%)</h6>
                    <h3 style="color: #4facfe; margin: 0;">$<?php echo number_format($total_insurance, 2); ?></h3>
                </div>
            </div>
            <div class="col-md-3 text-center">
                <div style="background: rgba(250, 112, 154, 0.1); padding: 20px; border-radius: 10px; margin-bottom: 15px;">
                    <h6 style="color: #fa709a; margin-bottom: 10px;">Pension Fund (10%)</h6>
                    <h3 style="color: #fa709a; margin: 0;">$<?php echo number_format($total_pension, 2); ?></h3>
                </div>
            </div>
            <div class="col-md-3 text-center">
                <div style="background: rgba(255, 107, 107, 0.1); padding: 20px; border-radius: 10px; margin-bottom: 15px;">
                    <h6 style="color: #ff6b6b; margin-bottom: 10px;">Total Deductions</h6>
                    <h3 style="color: #ff6b6b; margin: 0;">$<?php echo number_format($total_deductions, 2); ?></h3>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payroll Table -->
<div class="card">
    <div class="card-header">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h5><i class="fas fa-table"></i> Payroll Details</h5>
            <button class="btn btn-sm btn-primary" onclick="printPayroll()">
                <i class="fas fa-print"></i> Print
            </button>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="payrollTable">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Position</th>
                        <th>Present Days</th>
                        <th>Hours</th>
                        <th>Rate/Hr</th>
                        <th>Gross Pay</th>
                        <th>Deductions</th>
                        <th>Net Pay</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($payroll_data) > 0): ?>
                        <?php foreach ($payroll_data as $idx => $payroll): ?>
                            <tr>
                                <td>
                                    <strong><?php echo $payroll['employee_name']; ?></strong>
                                    <br>
                                    <small class="text-muted">ID: <?php echo $payroll['employee_id']; ?></small>
                                </td>
                                <td><?php echo $payroll['position']; ?></td>
                                <td>
                                    <span class="badge bg-success" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%) !important;">
                                        <?php echo $payroll['present_days']; ?> days
                                    </span>
                                </td>
                                <td><?php echo number_format($payroll['hours_worked'], 1); ?> hrs</td>
                                <td>$<?php echo number_format($payroll['hourly_rate'], 2); ?></td>
                                <td>
                                    <strong style="color: #667eea;">
                                        $<?php echo number_format($payroll['gross_pay'], 2); ?>
                                    </strong>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#deductModal<?php echo $idx; ?>">
                                        <i class="fas fa-eye"></i> $<?php echo number_format($payroll['total_deductions'], 2); ?>
                                    </button>
                                </td>
                                <td>
                                    <strong style="color: #4facfe; font-size: 1.1em;">
                                        $<?php echo number_format($payroll['net_pay'], 2); ?>
                                    </strong>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#detailsModal<?php echo $idx; ?>">
                                            <i class="fas fa-file-pdf"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-success" onclick="approvePayroll(<?php echo $payroll['employee_id']; ?>)">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <!-- Deductions Detail Modal -->
                            <div class="modal fade" id="deductModal<?php echo $idx; ?>" tabindex="-1">
                                <div class="modal-dialog modal-sm">
                                    <div class="modal-content" style="background: var(--card-bg); border-color: var(--border-color);">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Deductions Breakdown</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="table-responsive">
                                                <table class="table table-sm">
                                                    <tr>
                                                        <td><strong>Gross Pay</strong></td>
                                                        <td class="text-end"><strong>$<?php echo number_format($payroll['gross_pay'], 2); ?></strong></td>
                                                    </tr>
                                                    <tr style="border-top: 1px solid var(--border-color); padding-top: 10px;">
                                                        <td>Income Tax (15%)</td>
                                                        <td class="text-end">-$<?php echo number_format($payroll['tax'], 2); ?></td>
                                                    </tr>
                                                    <tr>
                                                        <td>Health Insurance (5%)</td>
                                                        <td class="text-end">-$<?php echo number_format($payroll['insurance'], 2); ?></td>
                                                    </tr>
                                                    <tr>
                                                        <td>Pension Fund (10%)</td>
                                                        <td class="text-end">-$<?php echo number_format($payroll['pension'], 2); ?></td>
                                                    </tr>
                                                    <tr style="border-top: 2px solid var(--border-color); border-bottom: 2px solid var(--border-color); background: rgba(102, 126, 234, 0.1);">
                                                        <td><strong>Total Deductions</strong></td>
                                                        <td class="text-end"><strong>-$<?php echo number_format($payroll['total_deductions'], 2); ?></strong></td>
                                                    </tr>
                                                    <tr style="background: rgba(79, 172, 254, 0.1);">
                                                        <td><strong>NET PAY</strong></td>
                                                        <td class="text-end"><strong style="color: #4facfe;">$<?php echo number_format($payroll['net_pay'], 2); ?></strong></td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Payroll Details Modal -->
                            <div class="modal fade" id="detailsModal<?php echo $idx; ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content" style="background: var(--card-bg); border-color: var(--border-color);">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Payroll Slip - <?php echo $payroll['employee_name']; ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; border-radius: 10px; color: white; margin-bottom: 20px;">
                                                <h4 style="margin: 0 0 10px 0;">ScrubNWash Payroll Slip</h4>
                                                <p style="margin: 0;">Period: <?php echo date('M d, Y', strtotime($from_date)); ?> to <?php echo date('M d, Y', strtotime($to_date)); ?></p>
                                            </div>

                                            <div class="row mb-3">
                                                <div class="col-md-6">
                                                    <h6>Employee Information</h6>
                                                    <p style="margin: 5px 0;">
                                                        <strong>Name:</strong> <?php echo $payroll['employee_name']; ?>
                                                    </p>
                                                    <p style="margin: 5px 0;">
                                                        <strong>Position:</strong> <?php echo $payroll['position']; ?>
                                                    </p>
                                                    <p style="margin: 5px 0;">
                                                        <strong>Hourly Rate:</strong> $<?php echo number_format($payroll['hourly_rate'], 2); ?>/hr
                                                    </p>
                                                </div>
                                                <div class="col-md-6">
                                                    <h6>Working Period</h6>
                                                    <p style="margin: 5px 0;">
                                                        <strong>Present Days:</strong> <?php echo $payroll['present_days']; ?>
                                                    </p>
                                                    <p style="margin: 5px 0;">
                                                        <strong>Absent Days:</strong> <?php echo $payroll['absent_days']; ?>
                                                    </p>
                                                    <p style="margin: 5px 0;">
                                                        <strong>Leave Days:</strong> <?php echo $payroll['leave_days']; ?>
                                                    </p>
                                                </div>
                                            </div>

                                            <hr style="border-color: var(--border-color);">

                                            <div class="table-responsive">
                                                <table class="table table-sm">
                                                    <thead style="background: rgba(102, 126, 234, 0.1);">
                                                        <tr>
                                                            <th>Description</th>
                                                            <th class="text-end">Amount</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr style="background: rgba(102, 126, 234, 0.05);">
                                                            <td><strong>Hours Worked</strong></td>
                                                            <td class="text-end"><strong><?php echo number_format($payroll['hours_worked'], 1); ?> hrs</strong></td>
                                                        </tr>
                                                        <tr style="background: rgba(102, 126, 234, 0.05); border-bottom: 2px solid var(--border-color);">
                                                            <td><strong>GROSS PAY</strong></td>
                                                            <td class="text-end"><strong>$<?php echo number_format($payroll['gross_pay'], 2); ?></strong></td>
                                                        </tr>
                                                        <tr>
                                                            <td>Income Tax (15%)</td>
                                                            <td class="text-end">-$<?php echo number_format($payroll['tax'], 2); ?></td>
                                                        </tr>
                                                        <tr>
                                                            <td>Health Insurance (5%)</td>
                                                            <td class="text-end">-$<?php echo number_format($payroll['insurance'], 2); ?></td>
                                                        </tr>
                                                        <tr style="border-bottom: 2px solid var(--border-color);">
                                                            <td>Pension Fund (10%)</td>
                                                            <td class="text-end">-$<?php echo number_format($payroll['pension'], 2); ?></td>
                                                        </tr>
                                                        <tr style="background: rgba(79, 172, 254, 0.1);">
                                                            <td><strong>NET PAY</strong></td>
                                                            <td class="text-end"><strong style="color: #4facfe; font-size: 1.1em;">$<?php echo number_format($payroll['net_pay'], 2); ?></strong></td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>

                                            <div style="background: rgba(79, 172, 254, 0.05); padding: 15px; border-radius: 8px; margin-top: 20px; border-left: 4px solid #4facfe;">
                                                <p style="margin: 0; color: #4facfe;">
                                                    <i class="fas fa-info-circle"></i> 
                                                    This is an official payroll slip from ScrubNWash. Generated on <?php echo date('M d, Y H:i:s'); ?>
                                                </p>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-primary" onclick="window.print()">
                                                <i class="fas fa-print"></i> Print
                                            </button>
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="fas fa-inbox" style="font-size: 2rem; opacity: 0.5;"></i>
                                <p>No payroll data available for the selected period. Please add employees and record attendance.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Totals Row -->
        <?php if (count($payroll_data) > 0): ?>
            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; border-radius: 10px; margin-top: 20px; color: white;">
                <div class="row text-center">
                    <div class="col-md-3">
                        <h6>Total Employees</h6>
                        <h3><?php echo count($payroll_data); ?></h3>
                    </div>
                    <div class="col-md-3">
                        <h6>Total Gross Pay</h6>
                        <h3>$<?php echo number_format($total_gross, 2); ?></h3>
                    </div>
                    <div class="col-md-3">
                        <h6>Total Deductions</h6>
                        <h3>$<?php echo number_format($total_deductions, 2); ?></h3>
                    </div>
                    <div class="col-md-3">
                        <h6>Total Net Pay</h6>
                        <h3>$<?php echo number_format($total_net, 2); ?></h3>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function approvePayroll(employeeId) {
        alert('Payroll for employee #' + employeeId + ' has been approved!');
        // You can add actual approval logic here
    }

    function printPayroll() {
        const printContents = document.getElementById('payrollTable').outerHTML;
        const originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
    }
</script>
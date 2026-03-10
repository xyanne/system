<?php
$employees = getAllEmployees();
$date_filter = isset($_POST['date_filter']) ? $_POST['date_filter'] : date('Y-m-d');
$attendance_records = getAttendanceByDate($date_filter);
?>

<div class="page-header">
    <h1><i class="fas fa-calendar-check"></i> Attendance</h1>
    <p>Mark and manage employee attendance</p>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-plus-circle"></i> Record Attendance</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="record_attendance">
                    
                    <div class="mb-3">
                        <label class="form-label">Employee *</label>
                        <select class="form-select" name="employee_id" required>
                            <option value="">-- Select Employee --</option>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?php echo $emp['id']; ?>">
                                    <?php echo $emp['first_name'] . ' ' . $emp['last_name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Date *</label>
                        <input type="date" class="form-control" name="date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Status *</label>
                        <select class="form-select" name="status" required>
                            <option value="present">Present</option>
                            <option value="absent">Absent</option>
                            <option value="leave">Leave</option>
                            <option value="late">Late</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Check In Time</label>
                        <input type="time" class="form-control" name="check_in">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Check Out Time</label>
                        <input type="time" class="form-control" name="check_out">
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-save"></i> Record Attendance
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-filter"></i> Filter by Date</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Select Date</label>
                        <input type="date" class="form-control" name="date_filter" value="<?php echo $date_filter; ?>">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i> Filter
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5><i class="fas fa-list"></i> Attendance Records - <?php echo date('M d, Y', strtotime($date_filter)); ?></h5>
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
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($attendance_records) > 0): ?>
                        <?php foreach ($attendance_records as $record): ?>
                            <tr>
                                <td><strong><?php echo $record['employee_name']; ?></strong></td>
                                <td><?php echo $record['check_in_time'] ?? '-'; ?></td>
                                <td><?php echo $record['check_out_time'] ?? '-'; ?></td>
                                <td>
                                    <span class="badge" style="background: <?php 
                                        echo $record['status'] == 'present' ? '#4facfe' : 
                                             ($record['status'] == 'absent' ? '#f5576c' : '#fa709a'); 
                                    ?>">
                                        <?php echo ucfirst($record['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="delete_attendance">
                                        <input type="hidden" name="employee_id" value="<?php echo $record['employee_id']; ?>">
                                        <input type="hidden" name="date" value="<?php echo $record['date']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this record?');">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">No attendance records for this date</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
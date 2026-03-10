<div class="page-header">
    <h1><i class="fas fa-chart-bar"></i> Reports & Analytics</h1>
</div>

<!-- Report Filters -->
<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-filter"></i> Report Filters
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <label class="form-label">Report Type</label>
                <select class="form-select" id="reportType" onchange="changeReportType()">
                    <option value="attendance">Attendance Report</option>
                    <option value="payroll">Payroll Report</option>
                    <option value="employee">Employee Report</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">From Date</label>
                <input type="date" class="form-control" id="reportFromDate">
            </div>
            <div class="col-md-4">
                <label class="form-label">To Date</label>
                <input type="date" class="form-control" id="reportToDate">
            </div>
        </div>
        <button class="btn btn-primary mt-3" onclick="generateReport()">
            <i class="fas fa-cog"></i> Generate Report
        </button>
    </div>
</div>

<!-- Attendance Report -->
<div id="attendanceReportSection">
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="stat-card">
                <div class="stat-icon bg-success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h6>Total Present</h6>
                    <h3 id="reportPresent">0</h3>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="stat-card">
                <div class="stat-icon bg-danger">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-content">
                    <h6>Total Absent</h6>
                    <h3 id="reportAbsent">0</h3>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="stat-card">
                <div class="stat-icon bg-warning">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stat-content">
                    <h6>On Leave</h6>
                    <h3 id="reportLeave">0</h3>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="stat-card">
                <div class="stat-icon bg-info">
                    <i class="fas fa-percentage"></i>
                </div>
                <div class="stat-content">
                    <h6>Attendance Rate</h6>
                    <h3 id="reportRate">0%</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <i class="fas fa-list"></i> Attendance Details by Employee
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="reportTable">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Present</th>
                            <th>Absent</th>
                            <th>Leave</th>
                            <th>Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="5" class="text-center text-muted">Click "Generate Report" to view details.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Export Options -->
<div class="mt-4 d-flex gap-2">
    <button class="btn btn-success" onclick="exportReport()">
        <i class="fas fa-download"></i> Export to CSV
    </button>
    <button class="btn btn-primary" onclick="printReport()">
        <i class="fas fa-print"></i> Print Report
    </button>
</div>
// ===== PAYROLL APPLICATION =====
class PayrollApp {
    constructor() {
        this.employees = JSON.parse(localStorage.getItem('employees')) || [];
        this.attendance = JSON.parse(localStorage.getItem('attendance')) || [];
        this.payroll = JSON.parse(localStorage.getItem('payroll')) || [];
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.loadDashboard();
        this.updateUI();
    }

    // ===== EMPLOYEE MANAGEMENT =====
    addEmployee(employee) {
        employee.id = Date.now();
        employee.createdAt = new Date().toISOString();
        this.employees.push(employee);
        this.saveEmployees();
        return employee;
    }

    updateEmployee(id, updates) {
        const emp = this.employees.find(e => e.id === id);
        if (emp) {
            Object.assign(emp, updates);
            this.saveEmployees();
        }
    }

    deleteEmployee(id) {
        this.employees = this.employees.filter(e => e.id !== id);
        this.saveEmployees();
    }

    getEmployees() {
        return this.employees;
    }

    saveEmployees() {
        localStorage.setItem('employees', JSON.stringify(this.employees));
        this.updateUI();
    }

    // ===== ATTENDANCE MANAGEMENT =====
    recordAttendance(record) {
        const key = `${record.employeeId}_${record.date}`;
        const existingIndex = this.attendance.findIndex(a => {
            return a.employeeId === record.employeeId && a.date === record.date;
        });

        if (existingIndex >= 0) {
            this.attendance[existingIndex] = { ...this.attendance[existingIndex], ...record };
        } else {
            record.id = Date.now();
            record.timestamp = new Date().toISOString();
            this.attendance.push(record);
        }

        this.saveAttendance();
        return record;
    }

    getAttendance(filters = {}) {
        return this.attendance.filter(a => {
            if (filters.date && a.date !== filters.date) return false;
            if (filters.employee && a.employeeId !== filters.employee) return false;
            if (filters.status && a.status !== filters.status) return false;
            return true;
        });
    }

    getAttendanceByEmployeeAndDate(employeeId, fromDate, toDate) {
        return this.attendance.filter(a => {
            const aDate = new Date(a.date);
            const from = new Date(fromDate);
            const to = new Date(toDate);
            return a.employeeId === employeeId && aDate >= from && aDate <= to;
        });
    }

    saveAttendance() {
        localStorage.setItem('attendance', JSON.stringify(this.attendance));
        this.updateUI();
    }

    // ===== PAYROLL CALCULATIONS =====
    calculatePayroll(employeeId, fromDate, toDate) {
        const employee = this.employees.find(e => e.id === parseInt(employeeId));
        if (!employee) return null;

        const records = this.getAttendanceByEmployeeAndDate(parseInt(employeeId), fromDate, toDate);

        const presentDays = records.filter(r => r.status === 'present').length;
        const absentDays = records.filter(r => r.status === 'absent').length;
        const leaveDays = records.filter(r => r.status === 'leave').length;
        const lateDays = records.filter(r => r.status === 'late').length;

        const hoursWorked = presentDays * 8;
        const grossPay = hoursWorked * employee.hourlyRate;

        // Calculate deductions
        const tax = grossPay * 0.15; // 15% Income Tax
        const insurance = grossPay * 0.05; // 5% Health Insurance
        const pension = grossPay * 0.10; // 10% Pension
        const totalDeductions = tax + insurance + pension;
        const netPay = grossPay - totalDeductions;

        return {
            id: Date.now(),
            employeeId: employee.id,
            employeeName: employee.firstName + ' ' + employee.lastName,
            position: employee.position,
            email: employee.email,
            hourlyRate: employee.hourlyRate,
            hoursWorked,
            grossPay,
            tax,
            insurance,
            pension,
            totalDeductions,
            netPay,
            presentDays,
            absentDays,
            leaveDays,
            lateDays,
            fromDate,
            toDate,
            calculatedAt: new Date().toISOString()
        };
    }

    generatePayroll(fromDate, toDate) {
        return this.employees.map(emp => this.calculatePayroll(emp.id, fromDate, toDate)).filter(p => p !== null);
    }

    savePayroll(payrollData) {
        const existing = this.payroll.findIndex(p => p.employeeId === payrollData.employeeId && p.fromDate === payrollData.fromDate);
        if (existing >= 0) {
            this.payroll[existing] = payrollData;
        } else {
            this.payroll.push(payrollData);
        }
        localStorage.setItem('payroll', JSON.stringify(this.payroll));
    }

    // ===== DASHBOARD =====
    loadDashboard() {
        const today = new Date().toISOString().split('T')[0];
        const todayAttendance = this.getAttendance({ date: today });

        // Total Employees
        const totalEmps = this.employees.length;
        document.getElementById('totalEmployees').textContent = totalEmps;

        // Present Today
        const presentToday = todayAttendance.filter(a => a.status === 'present').length;
        document.getElementById('presentToday').textContent = presentToday;

        // Attendance Rate
        const attendanceRate = totalEmps > 0 ? Math.round((presentToday / totalEmps) * 100) : 0;
        document.getElementById('attendanceRate').textContent = attendanceRate + '%';

        // Monthly Payroll Estimate
        const monthlyPayroll = this.employees.reduce((sum, emp) => sum + (emp.hourlyRate * 160), 0);
        document.getElementById('monthlyPayroll').textContent = '$' + monthlyPayroll.toFixed(2);

        // Attendance Statistics
        const absent = todayAttendance.filter(a => a.status === 'absent').length;
        const leave = todayAttendance.filter(a => a.status === 'leave').length;

        document.getElementById('statPresent').textContent = presentToday;
        document.getElementById('statAbsent').textContent = absent;
        document.getElementById('statLeave').textContent = leave;

        // Progress Bars
        if (totalEmps > 0) {
            document.getElementById('presentBar').style.width = (presentToday / totalEmps * 100) + '%';
            document.getElementById('absentBar').style.width = (absent / totalEmps * 100) + '%';
            document.getElementById('leaveBar').style.width = (leave / totalEmps * 100) + '%';
        }

        // Recent Attendance
        this.updateRecentAttendanceTable(todayAttendance.slice(0, 10));
    }

    updateRecentAttendanceTable(records) {
        const tbody = document.querySelector('#recentAttendanceTable tbody');
        if (!tbody) return;

        if (records.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted"><i class="fas fa-inbox"></i> No records</td></tr>';
            return;
        }

        tbody.innerHTML = records.map(record => {
            const emp = this.employees.find(e => e.id === record.employeeId);
            const statusColor = record.status === 'present' ? '#4facfe' : 
                              record.status === 'absent' ? '#f5576c' : 
                              record.status === 'leave' ? '#fa709a' : '#fee140';
            
            return `
                <tr>
                    <td><strong>${emp ? emp.firstName + ' ' + emp.lastName : 'Unknown'}</strong></td>
                    <td>${new Date(record.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}</td>
                    <td>${record.checkInTime || '--:--'}</td>
                    <td><span class="badge" style="background: ${statusColor};">
                        ${record.status.charAt(0).toUpperCase() + record.status.slice(1)}
                    </span></td>
                </tr>
            `;
        }).join('');
    }

    // ===== UI UPDATES =====
    updateUI() {
        this.updateEmployeeTable();
        this.updateAttendanceTable();
        this.populateEmployeeSelects();
    }

    updateEmployeeTable() {
        const tbody = document.querySelector('#employeeTable tbody');
        if (!tbody) return;

        if (this.employees.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted"><i class="fas fa-inbox"></i> No employees</td></tr>';
            return;
        }

        tbody.innerHTML = this.employees.map(emp => {
            const hasBiometrics = emp.faceData && emp.fingerprintData ? 
                '<span class="badge bg-success"><i class="fas fa-check-circle"></i> Complete</span>' : 
                '<span class="badge bg-warning"><i class="fas fa-clock"></i> Pending</span>';

            return `
                <tr>
                    <td><strong>${emp.firstName} ${emp.lastName}</strong></td>
                    <td>${emp.position}</td>
                    <td>${emp.email}</td>
                    <td>${emp.phone}</td>
                    <td>$${parseFloat(emp.hourlyRate).toFixed(2)}/hr</td>
                    <td>${hasBiometrics}</td>
                    <td>
                        <button class="btn btn-sm btn-info" onclick="app.editEmployee(${emp.id})" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="app.deleteEmp(${emp.id})" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    updateAttendanceTable() {
        const tbody = document.querySelector('#attendanceTable tbody');
        if (!tbody) return;

        const records = this.attendance.slice().reverse();

        if (records.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted"><i class="fas fa-inbox"></i> No records</td></tr>';
            return;
        }

        tbody.innerHTML = records.slice(0, 50).map(record => {
            const emp = this.employees.find(e => e.id === record.employeeId);
            const statusColor = record.status === 'present' ? '#4facfe' : 
                              record.status === 'absent' ? '#f5576c' : 
                              record.status === 'leave' ? '#fa709a' : '#fee140';

            return `
                <tr>
                    <td>${emp ? emp.firstName + ' ' + emp.lastName : 'Unknown'}</td>
                    <td>${new Date(record.date).toLocaleDateString()}</td>
                    <td><span class="badge" style="background: ${statusColor};">${record.status}</span></td>
                    <td>${record.checkInTime || '--:--'}</td>
                    <td>${record.checkOutTime || '--:--'}</td>
                    <td>
                        <button class="btn btn-sm btn-danger" onclick="app.deleteAttendance(${record.id})" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    populateEmployeeSelects() {
        const selects = document.querySelectorAll('.employee-select');
        const options = '<option value="">-- Select Employee --</option>' + 
            this.employees.map(e => `<option value="${e.id}">${e.firstName} ${e.lastName}</option>`).join('');
        selects.forEach(select => {
            select.innerHTML = options;
        });
    }

    // ===== MODAL OPERATIONS =====
    editEmployee(id) {
        const emp = this.employees.find(e => e.id === id);
        if (emp) {
            document.getElementById('firstName').value = emp.firstName;
            document.getElementById('lastName').value = emp.lastName;
            document.getElementById('email').value = emp.email;
            document.getElementById('phone').value = emp.phone;
            document.getElementById('position').value = emp.position;
            document.getElementById('hourlyRate').value = emp.hourlyRate;
            document.getElementById('employeeId').value = emp.id;
            document.getElementById('modalTitle').textContent = 'Edit Employee';
            new bootstrap.Modal(document.getElementById('employeeModal')).show();
        }
    }

    resetEmployeeForm() {
        document.getElementById('employeeForm').reset();
        document.getElementById('employeeId').value = '';
        document.getElementById('modalTitle').textContent = 'Add Employee';
    }

    deleteEmp(id) {
        if (confirm('Delete this employee? This action cannot be undone.')) {
            this.deleteEmployee(id);
            showAlert('Employee deleted successfully!', 'success');
        }
    }

    deleteAttendance(id) {
        if (confirm('Delete this attendance record?')) {
            this.attendance = this.attendance.filter(a => a.id !== id);
            this.saveAttendance();
            showAlert('Attendance record deleted!', 'success');
        }
    }

    // ===== BIOMETRIC REGISTRATION =====
    saveBiometricData(employeeId, faceData, fingerprintData) {
        const emp = this.employees.find(e => e.id === parseInt(employeeId));
        if (emp) {
            emp.faceData = faceData;
            emp.fingerprintData = fingerprintData;
            this.saveEmployees();
            return true;
        }
        return false;
    }

    // ===== PAYROLL OPERATIONS =====
    loadPayrollTable(fromDate, toDate) {
        if (!fromDate || !toDate) {
            showAlert('Please select both dates', 'danger');
            return;
        }

        const payroll = this.generatePayroll(fromDate, toDate);
        const tbody = document.querySelector('#payrollTable tbody');
        if (!tbody) return;

        if (payroll.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted">No payroll data available</td></tr>';
            return;
        }

        let totalGross = 0, totalTax = 0, totalInsurance = 0, totalPension = 0, totalDeductions = 0, totalNet = 0;

        tbody.innerHTML = payroll.map((p, idx) => {
            totalGross += p.grossPay;
            totalTax += p.tax;
            totalInsurance += p.insurance;
            totalPension += p.pension;
            totalDeductions += p.totalDeductions;
            totalNet += p.netPay;

            return `
                <tr>
                    <td>
                        <strong>${p.employeeName}</strong>
                        <br><small class="text-muted">${p.email}</small>
                    </td>
                    <td>${p.position}</td>
                    <td><span class="badge bg-success" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%) !important;">${p.presentDays} days</span></td>
                    <td>${p.hoursWorked} hrs</td>
                    <td>$${p.hourlyRate.toFixed(2)}</td>
                    <td><strong style="color: #667eea;">$${p.grossPay.toFixed(2)}</strong></td>
                    <td>
                        <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#deductModal${idx}">
                            <i class="fas fa-eye"></i> $${p.totalDeductions.toFixed(2)}
                        </button>
                    </td>
                    <td><strong style="color: #4facfe;">$${p.netPay.toFixed(2)}</strong></td>
                    <td>
                        <button class="btn btn-sm btn-primary" onclick="app.showPayrollSlip(${p.employeeId}, '${fromDate}', '${toDate}')">
                            <i class="fas fa-file-pdf"></i>
                        </button>
                    </td>
                </tr>

                <!-- Deductions Modal -->
                <div class="modal fade" id="deductModal${idx}" tabindex="-1">
                    <div class="modal-dialog modal-sm">
                        <div class="modal-content" style="background: var(--card-bg); border-color: var(--border-color);">
                            <div class="modal-header">
                                <h5 class="modal-title">Deductions - ${p.employeeName}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <table class="table table-sm">
                                    <tr><td><strong>Gross Pay</strong></td><td class="text-end"><strong>$${p.grossPay.toFixed(2)}</strong></td></tr>
                                    <tr style="border-top: 1px solid var(--border-color); padding-top: 10px;">
                                        <td>Income Tax (15%)</td>
                                        <td class="text-end">-$${p.tax.toFixed(2)}</td>
                                    </tr>
                                    <tr>
                                        <td>Health Insurance (5%)</td>
                                        <td class="text-end">-$${p.insurance.toFixed(2)}</td>
                                    </tr>
                                    <tr style="border-bottom: 2px solid var(--border-color);">
                                        <td>Pension Fund (10%)</td>
                                        <td class="text-end">-$${p.pension.toFixed(2)}</td>
                                    </tr>
                                    <tr style="background: rgba(79, 172, 254, 0.1);">
                                        <td><strong>NET PAY</strong></td>
                                        <td class="text-end"><strong style="color: #4facfe;">$${p.netPay.toFixed(2)}</strong></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        // Update totals
        document.getElementById('payrollEmpCount').textContent = payroll.length;
        document.getElementById('payrollGrossTotal').textContent = '$' + totalGross.toFixed(2);
        document.getElementById('payrollTaxTotal').textContent = '$' + totalTax.toFixed(2);
        document.getElementById('payrollInsuranceTotal').textContent = '$' + totalInsurance.toFixed(2);
        document.getElementById('payrollPensionTotal').textContent = '$' + totalPension.toFixed(2);
        document.getElementById('payrollDeductionsTotal').textContent = '$' + totalDeductions.toFixed(2);
        document.getElementById('payrollNetTotal').textContent = '$' + totalNet.toFixed(2);
    }

    showPayrollSlip(employeeId, fromDate, toDate) {
        const payroll = this.calculatePayroll(employeeId, fromDate, toDate);
        if (!payroll) return;

        const content = `
            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; border-radius: 10px; color: white; margin-bottom: 20px;">
                <h4 style="margin: 0 0 10px 0;">ScrubNWash Payroll Slip</h4>
                <p style="margin: 0;">Period: ${new Date(fromDate).toLocaleDateString()} to ${new Date(toDate).toLocaleDateString()}</p>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <h6>Employee Information</h6>
                    <p style="margin: 5px 0;"><strong>Name:</strong> ${payroll.employeeName}</p>
                    <p style="margin: 5px 0;"><strong>Position:</strong> ${payroll.position}</p>
                    <p style="margin: 5px 0;"><strong>Email:</strong> ${payroll.email}</p>
                </div>
                <div class="col-md-6">
                    <h6>Working Period</h6>
                    <p style="margin: 5px 0;"><strong>Present Days:</strong> ${payroll.presentDays}</p>
                    <p style="margin: 5px 0;"><strong>Absent Days:</strong> ${payroll.absentDays}</p>
                    <p style="margin: 5px 0;"><strong>Leave Days:</strong> ${payroll.leaveDays}</p>
                </div>
            </div>

            <hr style="border-color: var(--border-color);">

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
                        <td class="text-end"><strong>${payroll.hoursWorked} hrs @ $${payroll.hourlyRate.toFixed(2)}/hr</strong></td>
                    </tr>
                    <tr style="background: rgba(102, 126, 234, 0.05); border-bottom: 2px solid var(--border-color);">
                        <td><strong>GROSS PAY</strong></td>
                        <td class="text-end"><strong>$${payroll.grossPay.toFixed(2)}</strong></td>
                    </tr>
                    <tr>
                        <td>Income Tax (15%)</td>
                        <td class="text-end">-$${payroll.tax.toFixed(2)}</td>
                    </tr>
                    <tr>
                        <td>Health Insurance (5%)</td>
                        <td class="text-end">-$${payroll.insurance.toFixed(2)}</td>
                    </tr>
                    <tr style="border-bottom: 2px solid var(--border-color);">
                        <td>Pension Fund (10%)</td>
                        <td class="text-end">-$${payroll.pension.toFixed(2)}</td>
                    </tr>
                    <tr style="background: rgba(79, 172, 254, 0.1);">
                        <td><strong>NET PAY</strong></td>
                        <td class="text-end"><strong style="color: #4facfe; font-size: 1.1em;">$${payroll.netPay.toFixed(2)}</strong></td>
                    </tr>
                </tbody>
            </table>

            <div style="background: rgba(79, 172, 254, 0.05); padding: 15px; border-radius: 8px; margin-top: 20px; border-left: 4px solid #4facfe;">
                <p style="margin: 0; color: #4facfe;">
                    <i class="fas fa-info-circle"></i> 
                    This is an official payroll slip from ScrubNWash. Generated on ${new Date().toLocaleDateString()} at ${new Date().toLocaleTimeString()}
                </p>
            </div>
        `;

        const modal = new bootstrap.Modal(document.getElementById('payrollSlipModal'));
        document.getElementById('payrollSlipContent').innerHTML = content;
        modal.show();
    }

    exportPayroll(fromDate, toDate) {
        const payroll = this.generatePayroll(fromDate, toDate);
        let csv = 'Employee,Position,Email,Present Days,Hours Worked,Hourly Rate,Gross Pay,Tax,Insurance,Pension,Total Deductions,Net Pay\n';

        payroll.forEach(p => {
            csv += `"${p.employeeName}","${p.position}","${p.email}",${p.presentDays},${p.hoursWorked},$${p.hourlyRate.toFixed(2)},$${p.grossPay.toFixed(2)},$${p.tax.toFixed(2)},$${p.insurance.toFixed(2)},$${p.pension.toFixed(2)},$${p.totalDeductions.toFixed(2)},$${p.netPay.toFixed(2)}\n`;
        });

        const blob = new Blob([csv], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `payroll_${new Date().toISOString().split('T')[0]}.csv`;
        link.click();
    }

    printPayroll(fromDate, toDate) {
        const payroll = this.generatePayroll(fromDate, toDate);
        const printWindow = window.open('', '_blank');
        
        let html = `
            <!DOCTYPE html>
            <html>
            <head>
                <title>Payroll Report</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 20px; background: white; }
                    h1 { text-align: center; color: #667eea; }
                    .header { text-align: center; margin-bottom: 30px; }
                    table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                    th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
                    th { background: #667eea; color: white; font-weight: bold; }
                    tr:hover { background: #f5f5f5; }
                    .total-row { background: #f0f0f0; font-weight: bold; }
                    .currency { text-align: right; }
                </style>
            </head>
            <body>
                <div class="header">
                    <h1>ScrubNWash Payroll Report</h1>
                    <p>Period: ${new Date(fromDate).toLocaleDateString()} to ${new Date(toDate).toLocaleDateString()}</p>
                    <p>Generated: ${new Date().toLocaleDateString()} at ${new Date().toLocaleTimeString()}</p>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Position</th>
                            <th class="currency">Present Days</th>
                            <th class="currency">Hours</th>
                            <th class="currency">Rate/Hr</th>
                            <th class="currency">Gross Pay</th>
                            <th class="currency">Deductions</th>
                            <th class="currency">Net Pay</th>
                        </tr>
                    </thead>
                    <tbody>
        `;

        let totalGross = 0, totalDeductions = 0, totalNet = 0;

        payroll.forEach(p => {
            totalGross += p.grossPay;
            totalDeductions += p.totalDeductions;
            totalNet += p.netPay;

            html += `
                <tr>
                    <td>${p.employeeName}</td>
                    <td>${p.position}</td>
                    <td class="currency">${p.presentDays}</td>
                    <td class="currency">${p.hoursWorked}</td>
                    <td class="currency">$${p.hourlyRate.toFixed(2)}</td>
                    <td class="currency">$${p.grossPay.toFixed(2)}</td>
                    <td class="currency">$${p.totalDeductions.toFixed(2)}</td>
                    <td class="currency">$${p.netPay.toFixed(2)}</td>
                </tr>
            `;
        });

        html += `
                    </tbody>
                </table>

                <table>
                    <tr class="total-row">
                        <td colspan="5">TOTAL</td>
                        <td class="currency">$${totalGross.toFixed(2)}</td>
                        <td class="currency">$${totalDeductions.toFixed(2)}</td>
                        <td class="currency">$${totalNet.toFixed(2)}</td>
                    </tr>
                </table>
            </body>
            </html>
        `;

        printWindow.document.write(html);
        printWindow.document.close();
        printWindow.print();
    }

    // ===== EVENT LISTENERS =====
    setupEventListeners() {
        // Employee Form
        const employeeForm = document.getElementById('employeeForm');
        if (employeeForm) {
            employeeForm.addEventListener('submit', (e) => {
                e.preventDefault();

                const empId = document.getElementById('employeeId').value;
                const data = {
                    firstName: document.getElementById('firstName').value.trim(),
                    lastName: document.getElementById('lastName').value.trim(),
                    email: document.getElementById('email').value.trim(),
                    phone: document.getElementById('phone').value.trim(),
                    position: document.getElementById('position').value.trim(),
                    hourlyRate: parseFloat(document.getElementById('hourlyRate').value)
                };

                if (!data.firstName || !data.lastName || !data.email || !data.hourlyRate) {
                    showAlert('Please fill all required fields', 'danger');
                    return;
                }

                if (empId) {
                    this.updateEmployee(parseInt(empId), data);
                    showAlert('Employee updated successfully!', 'success');
                } else {
                    this.addEmployee(data);
                    showAlert('Employee added successfully!', 'success');
                }

                this.resetEmployeeForm();
                bootstrap.Modal.getInstance(document.getElementById('employeeModal')).hide();
            });
        }

        // Attendance Form
        const attendanceForm = document.getElementById('attendanceForm');
        if (attendanceForm) {
            attendanceForm.addEventListener('submit', (e) => {
                e.preventDefault();

                const employeeId = parseInt(document.getElementById('attendanceEmployee').value);
                if (!employeeId) {
                    showAlert('Please select an employee', 'danger');
                    return;
                }

                const data = {
                    employeeId: employeeId,
                    date: document.getElementById('attendanceDate').value,
                    status: document.getElementById('attendanceStatus').value,
                    checkInTime: document.getElementById('checkInTime').value || new Date().toLocaleTimeString('en-US', { hour12: false, hour: '2-digit', minute: '2-digit' }),
                    checkOutTime: document.getElementById('checkOutTime').value || null,
                    faceImage: document.getElementById('faceImageInput').value || null,
                    fingerprintImage: document.getElementById('fingerprintImageInput').value || null
                };

                this.recordAttendance(data);
                showAlert('Attendance recorded successfully!', 'success');
                attendanceForm.reset();
                bootstrap.Modal.getInstance(document.getElementById('attendanceModal')).hide();
            });
        }

        // Payroll Form
        const payrollForm = document.getElementById('payrollForm');
        if (payrollForm) {
            payrollForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const fromDate = document.getElementById('payrollFromDate').value;
                const toDate = document.getElementById('payrollToDate').value;
                this.loadPayrollTable(fromDate, toDate);
            });
        }

        // Set today's date as default
        const dateInputs = document.querySelectorAll('input[type="date"]');
        const today = new Date().toISOString().split('T')[0];
        dateInputs.forEach(input => {
            if (!input.value && input.id !== 'payrollFromDate' && input.id !== 'payrollToDate') {
                input.value = today;
            }
        });

        // Set month start and end for payroll dates
        const firstDay = new Date();
        firstDay.setDate(1);
        const firstDayStr = firstDay.toISOString().split('T')[0];
        
        const fromDateInput = document.getElementById('payrollFromDate');
        if (fromDateInput && !fromDateInput.value) {
            fromDateInput.value = firstDayStr;
        }

        const toDateInput = document.getElementById('payrollToDate');
        if (toDateInput && !toDateInput.value) {
            toDateInput.value = today;
        }
    }
}

// ===== UTILITY FUNCTIONS =====
function showAlert(message, type = 'success') {
    const alertContainer = document.getElementById('alertContainer') || document.body;
    
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show`;
    alert.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 300px; animation: slideInRight 0.4s ease-out;';
    alert.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;

    document.body.appendChild(alert);
    setTimeout(() => alert.remove(), 3500);
}

// Initialize app when DOM is ready
let app;
document.addEventListener('DOMContentLoaded', () => {
    app = new PayrollApp();
});
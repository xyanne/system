<?php
session_start();

// Initialize data if not exists
if (!isset($_SESSION['employees'])) {
    $_SESSION['employees'] = [];
}
if (!isset($_SESSION['attendance'])) {
    $_SESSION['attendance'] = [];
}
if (!isset($_SESSION['payroll'])) {
    $_SESSION['payroll'] = [];
}

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$action = isset($_POST['action']) ? $_POST['action'] : '';

// ===== EMPLOYEE FUNCTIONS =====
function addEmployee($first_name, $last_name, $email, $phone, $position, $hourly_rate, $face_data = null, $fingerprint_data = null) {
    $employee = [
        'id' => time(),
        'first_name' => $first_name,
        'last_name' => $last_name,
        'email' => $email,
        'phone' => $phone,
        'position' => $position,
        'hourly_rate' => floatval($hourly_rate),
        'face_data' => $face_data,
        'fingerprint_data' => $fingerprint_data,
        'created_at' => date('Y-m-d H:i:s')
    ];
    $_SESSION['employees'][$employee['id']] = $employee;
    return true;
}

function getAllEmployees() {
    return $_SESSION['employees'] ?? [];
}

function getEmployeeById($id) {
    $employees = getAllEmployees();
    return $employees[$id] ?? null;
}

function updateEmployee($id, $first_name, $last_name, $email, $phone, $position, $hourly_rate) {
    if (isset($_SESSION['employees'][$id])) {
        $_SESSION['employees'][$id]['first_name'] = $first_name;
        $_SESSION['employees'][$id]['last_name'] = $last_name;
        $_SESSION['employees'][$id]['email'] = $email;
        $_SESSION['employees'][$id]['phone'] = $phone;
        $_SESSION['employees'][$id]['position'] = $position;
        $_SESSION['employees'][$id]['hourly_rate'] = floatval($hourly_rate);
        return true;
    }
    return false;
}

function deleteEmployee($id) {
    if (isset($_SESSION['employees'][$id])) {
        unset($_SESSION['employees'][$id]);
        return true;
    }
    return false;
}

// ===== ATTENDANCE FUNCTIONS =====
function recordAttendance($employee_id, $date, $status, $face_image = null, $fingerprint_image = null, $check_in = null, $check_out = null) {
    $key = $employee_id . '_' . $date;
    $_SESSION['attendance'][$key] = [
        'employee_id' => $employee_id,
        'date' => $date,
        'status' => $status,
        'check_in_time' => $check_in ?? date('H:i:s'),
        'check_out_time' => $check_out,
        'face_image' => $face_image,
        'fingerprint_image' => $fingerprint_image,
        'recorded_at' => date('Y-m-d H:i:s')
    ];
    return true;
}

function getAttendanceByDate($date) {
    $attendance = $_SESSION['attendance'] ?? [];
    $result = [];
    foreach ($attendance as $record) {
        if ($record['date'] == $date) {
            $employee = getEmployeeById($record['employee_id']);
            $record['employee_name'] = $employee ? $employee['first_name'] . ' ' . $employee['last_name'] : 'Unknown';
            $result[] = $record;
        }
    }
    return $result;
}

function getEmployeeAttendance($employee_id, $from_date, $to_date) {
    $attendance = $_SESSION['attendance'] ?? [];
    $result = [];
    foreach ($attendance as $record) {
        if ($record['employee_id'] == $employee_id && 
            $record['date'] >= $from_date && 
            $record['date'] <= $to_date) {
            $result[] = $record;
        }
    }
    return $result;
}

function getAttendanceStats($employee_id, $from_date, $to_date) {
    $records = getEmployeeAttendance($employee_id, $from_date, $to_date);
    $stats = [
        'present_days' => 0,
        'absent_days' => 0,
        'leave_days' => 0,
        'total_days' => count($records)
    ];
    
    foreach ($records as $record) {
        if ($record['status'] == 'present') $stats['present_days']++;
        elseif ($record['status'] == 'absent') $stats['absent_days']++;
        elseif ($record['status'] == 'leave') $stats['leave_days']++;
    }
    return $stats;
}

// ===== PAYROLL FUNCTIONS =====
function calculatePayroll($employee_id, $from_date, $to_date) {
    $employee = getEmployeeById($employee_id);
    if (!$employee) return null;
    
    $stats = getAttendanceStats($employee_id, $from_date, $to_date);
    $hours_worked = $stats['present_days'] * 8;
    $hourly_rate = $employee['hourly_rate'];
    $gross_pay = $hours_worked * $hourly_rate;
    
    // Calculate deductions
    $tax = $gross_pay * 0.15;
    $insurance = $gross_pay * 0.05;
    $pension = $gross_pay * 0.10;
    $total_deductions = $tax + $insurance + $pension;
    $net_pay = $gross_pay - $total_deductions;
    
    return [
        'employee_id' => $employee_id,
        'employee_name' => $employee['first_name'] . ' ' . $employee['last_name'],
        'position' => $employee['position'],
        'hourly_rate' => $hourly_rate,
        'hours_worked' => $hours_worked,
        'present_days' => $stats['present_days'],
        'absent_days' => $stats['absent_days'],
        'leave_days' => $stats['leave_days'],
        'gross_pay' => $gross_pay,
        'tax' => $tax,
        'insurance' => $insurance,
        'pension' => $pension,
        'total_deductions' => $total_deductions,
        'net_pay' => $net_pay,
        'from_date' => $from_date,
        'to_date' => $to_date,
        'calculated_at' => date('Y-m-d H:i:s')
    ];
}

// Process form actions
if ($action == 'add_employee') {
    addEmployee(
        $_POST['first_name'],
        $_POST['last_name'],
        $_POST['email'],
        $_POST['phone'],
        $_POST['position'],
        $_POST['hourly_rate'],
        $_POST['face_image'] ?? null,
        $_POST['fingerprint_image'] ?? null
    );
    $success = "Employee registered successfully with biometrics!";
}

if ($action == 'update_employee') {
    updateEmployee(
        $_POST['employee_id'],
        $_POST['first_name'],
        $_POST['last_name'],
        $_POST['email'],
        $_POST['phone'],
        $_POST['position'],
        $_POST['hourly_rate']
    );
    $success = "Employee updated successfully!";
}

if ($action == 'delete_employee') {
    deleteEmployee($_POST['employee_id']);
    $success = "Employee deleted successfully!";
}

if ($action == 'record_attendance') {
    recordAttendance(
        $_POST['employee_id'],
        $_POST['date'],
        $_POST['status'],
        $_POST['face_image'] ?? null,
        $_POST['fingerprint_image'] ?? null,
        $_POST['check_in'] ?? null,
        $_POST['check_out'] ?? null
    );
    $success = "Attendance recorded successfully!";
}

if ($action == 'delete_attendance') {
    $key = $_POST['employee_id'] . '_' . $_POST['date'];
    if (isset($_SESSION['attendance'][$key])) {
        unset($_SESSION['attendance'][$key]);
        $success = "Attendance record deleted!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ScrubNWash - Payroll System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --warning-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            --dark-bg: #0f1419;
            --card-bg: #1a1f2e;
            --border-color: #2a3142;
        }

        body {
            background: linear-gradient(135deg, #0f1419 0%, #1a1f2e 100%);
            color: #e0e0e0;
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .sidebar {
            background: var(--card-bg);
            border-right: 1px solid var(--border-color);
            padding: 20px;
            min-height: 100vh;
            position: sticky;
            top: 0;
        }

        .sidebar-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
        }

        .sidebar-header i {
            font-size: 2.5rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }

        .sidebar-header h5 {
            margin: 0;
            color: white;
        }

        .nav-menu {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .nav-item {
            padding: 12px 15px;
            border-radius: 10px;
            color: #b0b0b0;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }

        .nav-item:hover {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
            border-color: #667eea;
            transform: translateX(5px);
        }

        .nav-item.active {
            background: var(--primary-gradient);
            color: white;
            border-color: #667eea;
        }

        .main-content {
            padding: 30px;
        }

        .page-header {
            background: var(--primary-gradient);
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            color: white;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }

        .page-header h1 {
            margin: 0;
            font-size: 2rem;
        }

        .page-header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
        }

        .card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
            transition: all 0.4s ease;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 50px rgba(102, 126, 234, 0.2);
            border-color: #667eea;
        }

        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 20px;
            color: white;
            font-weight: 600;
            border-radius: 15px 15px 0 0;
        }

        .card-body {
            padding: 30px;
        }

        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            margin-bottom: 20px;
            transition: all 0.4s ease;
        }

        .stat-card:hover {
            transform: translateY(-8px);
            border-color: #667eea;
            box-shadow: 0 15px 40px rgba(102, 126, 234, 0.2);
        }

        .stat-icon {
            font-size: 2rem;
            margin-bottom: 15px;
            padding: 20px;
            border-radius: 10px;
            display: inline-block;
        }

        .stat-icon.bg-primary {
            background: rgba(102, 126, 234, 0.2);
            color: #667eea;
        }

        .stat-icon.bg-success {
            background: rgba(79, 172, 254, 0.2);
            color: #4facfe;
        }

        .stat-icon.bg-warning {
            background: rgba(250, 112, 154, 0.2);
            color: #fa709a;
        }

        .form-control, .form-select {
            background: #2a3142;
            border: 1px solid var(--border-color);
            color: #e0e0e0;
            border-radius: 10px;
            padding: 12px 15px;
        }

        .form-control:focus, .form-select:focus {
            background: #3a4152;
            border-color: #667eea;
            color: #ffffff;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .form-label {
            color: #b0b0b0;
            font-weight: 500;
            margin-bottom: 8px;
        }

        .btn-primary {
            background: var(--primary-gradient);
            border: none;
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-gradient);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
            color: white;
        }

        .btn-success {
            background: var(--success-gradient);
            border: none;
            color: white;
        }

        .btn-danger {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            border: none;
            color: white;
        }

        .alert {
            border: none;
            border-radius: 10px;
            border-left: 4px solid;
            animation: slideInRight 0.4s ease-out;
        }

        .alert-success {
            background: rgba(79, 172, 254, 0.1);
            color: #4facfe;
            border-left-color: #4facfe;
        }

        .alert-danger {
            background: rgba(245, 87, 108, 0.1);
            color: #f5576c;
            border-left-color: #f5576c;
        }

        .table {
            color: #e0e0e0;
        }

        .table thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .table th {
            border: none;
            font-weight: 600;
        }

        .table td {
            border-color: var(--border-color);
        }

        .table tbody tr:hover {
            background: rgba(102, 126, 234, 0.1);
        }

        #videoContainer {
            width: 100%;
            background: #2a3142;
            border-radius: 12px;
            overflow: hidden;
            border: 2px solid var(--border-color);
            aspect-ratio: 4 / 3;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
        }

        #video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            background: #000;
        }

        .biometric-status {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .biometric-status.completed {
            background: rgba(79, 172, 254, 0.1);
            border: 2px solid #4facfe;
            color: #4facfe;
        }

        .biometric-status.pending {
            background: rgba(250, 112, 154, 0.1);
            border: 2px solid #fa709a;
            color: #fa709a;
        }

        .progress-bar {
            background: var(--primary-gradient);
        }

        .file-input-label {
            display: inline-block;
            padding: 12px 28px;
            background: var(--warning-gradient);
            color: white;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .file-input-label:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(250, 112, 154, 0.3);
        }

        input[type="file"] {
            display: none;
        }

        #fingerprintPreview, #updateFingerprintPreview {
            border: 2px solid var(--border-color);
            border-radius: 10px;
            max-width: 200px;
        }

        .badge {
            padding: 8px 12px;
            border-radius: 6px;
            font-weight: 600;
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                position: relative;
            }
            .main-content {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row g-0">
        <!-- Sidebar -->
        <div class="col-md-2">
            <div class="sidebar">
                <div class="sidebar-header">
                    <i class="fas fa-fingerprint"></i>
                    <h5>ScrubNWash</h5>
                </div>
                
                <nav class="nav-menu">
                    <a href="?page=dashboard" class="nav-item <?php echo $page == 'dashboard' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-line"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="?page=employees" class="nav-item <?php echo $page == 'employees' ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i>
                        <span>Employees</span>
                    </a>
                    <a href="?page=biometric" class="nav-item <?php echo $page == 'biometric' ? 'active' : ''; ?>">
                        <i class="fas fa-fingerprint"></i>
                        <span>Biometric Reg</span>
                    </a>
                    <a href="?page=attendance" class="nav-item <?php echo $page == 'attendance' ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-check"></i>
                        <span>Attendance</span>
                    </a>
                    <a href="?page=payroll" class="nav-item <?php echo $page == 'payroll' ? 'active' : ''; ?>">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Payroll</span>
                    </a>
                </nav>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-md-10">
            <div class="main-content">
                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php
                switch ($page) {
                    case 'dashboard':
                        include 'pages/dashboard.php';
                        break;
                    case 'employees':
                        include 'pages/employees.php';
                        break;
                    case 'biometric':
                        include 'pages/biometric-registration.php';
                        break;
                    case 'attendance':
                        include 'pages/attendance.php';
                        break;
                    case 'payroll':
                        include 'pages/payroll.php';
                        break;
                    default:
                        include 'pages/dashboard.php';
                }
                ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
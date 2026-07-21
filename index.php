<?php
// Start session at the very beginning - NO OUTPUT BEFORE THIS
session_start();

// Database configuration - UPDATE THESE WITH YOUR CREDENTIALS
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'emergency_reporting');

// Helper functions
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}

function generateReportId() {
    return 'ER' . date('Y') . str_pad(mt_rand(1, 999), 3, '0', STR_PAD_LEFT);
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function getEmergencyTypeText($type) {
    $types = [
        'theft' => 'Theft/Burglary',
        'accident' => 'Traffic Accident',
        'fire' => 'Fire Outbreak',
        'medical' => 'Medical Emergency',
        'violence' => 'Public Violence',
        'other' => 'Other Emergency'
    ];
    return $types[$type] ?? 'Unknown';
}

// Simplified time ago function without the problematic code
function time_elapsed_string($datetime) {
    $now = time();
    $created = strtotime($datetime);
    $diff = $now - $created;
    
    if ($diff < 60) {
        return 'just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        $weeks = floor($diff / 604800);
        return $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' ago';
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'submit_emergency':
                handleEmergencySubmission();
                break;
            case 'admin_login':
                handleAdminLogin();
                break;
            case 'update_status':
                handleStatusUpdate();
                break;
            case 'delete_report':
                handleDeleteReport();
                break;
        }
    }
}

function handleEmergencySubmission() {
    $conn = getDBConnection();
    
    $type = $_POST['type'] ?? '';
    $description = $_POST['description'] ?? '';
    $street = $_POST['street'] ?? '';
    $landmark = $_POST['landmark'] ?? '';
    $latitude = $_POST['latitude'] ?? 0;
    $longitude = $_POST['longitude'] ?? 0;
    $reporter_name = $_POST['reporter_name'] ?? '';
    $contact_info = $_POST['contact_info'] ?? '';

    if (empty($type) || empty($description) || empty($street)) {
        $_SESSION['error'] = 'Please fill all required fields';
        header('Location: index.php?page=report');
        exit;
    }

    $report_id = generateReportId();
    $stmt = $conn->prepare("INSERT INTO emergencies (report_id, type, description, street, landmark, latitude, longitude, reporter_name, contact_info) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssddsss", $report_id, $type, $description, $street, $landmark, $latitude, $longitude, $reporter_name, $contact_info);

    if ($stmt->execute()) {
        $_SESSION['success'] = 'Emergency report submitted successfully! Report ID: ' . $report_id;
    } else {
        $_SESSION['error'] = 'Error submitting report. Please try again.';
    }

    $stmt->close();
    $conn->close();
    header('Location: index.php?page=home');
    exit;
}

function handleAdminLogin() {
    $conn = getDBConnection();
    
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT id, username, password_hash, full_name FROM admins WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $admin = $result->fetch_assoc();
        if (password_verify($password, $admin['password_hash'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['full_name'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['success'] = 'Login successful!';
            header('Location: index.php?page=admin');
        } else {
            $_SESSION['error'] = 'Invalid username or password';
            header('Location: index.php?page=login');
        }
    } else {
        $_SESSION['error'] = 'Invalid username or password';
        header('Location: index.php?page=login');
    }

    $stmt->close();
    $conn->close();
    exit;
}

function handleStatusUpdate() {
    if (!isAdminLoggedIn()) {
        $_SESSION['error'] = 'Please login as admin';
        header('Location: index.php?page=login');
        exit;
    }

    $conn = getDBConnection();
    $report_id = $_POST['report_id'] ?? '';
    $status = $_POST['status'] ?? '';

    $stmt = $conn->prepare("UPDATE emergencies SET status = ? WHERE report_id = ?");
    $stmt->bind_param("ss", $status, $report_id);

    if ($stmt->execute()) {
        $_SESSION['success'] = 'Report status updated successfully';
    } else {
        $_SESSION['error'] = 'Error updating report status';
    }

    $stmt->close();
    $conn->close();
    header('Location: index.php?page=admin');
    exit;
}

function handleDeleteReport() {
    if (!isAdminLoggedIn()) {
        $_SESSION['error'] = 'Please login as admin';
        header('Location: index.php?page=login');
        exit;
    }

    $conn = getDBConnection();
    $report_id = $_POST['report_id'] ?? '';

    $stmt = $conn->prepare("DELETE FROM emergencies WHERE report_id = ?");
    $stmt->bind_param("s", $report_id);

    if ($stmt->execute()) {
        $_SESSION['success'] = 'Report deleted successfully';
    } else {
        $_SESSION['error'] = 'Error deleting report';
    }

    $stmt->close();
    $conn->close();
    header('Location: index.php?page=admin');
    exit;
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

// Get current page
$current_page = $_GET['page'] ?? 'home';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iresa-Apa Emergency Reporting System</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        /* CSS Styles - Clean and Working */
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
        }
        
        :root { 
            --primary: #e74c3c; 
            --primary-dark: #c0392b; 
            --secondary: #3498db; 
            --dark: #2c3e50; 
            --light: #ecf0f1; 
            --success: #2ecc71; 
            --warning: #f39c12; 
            --danger: #e74c3c; 
            --info: #17a2b8; 
        }
        
        body { 
            background-color: #f5f7fa; 
            color: var(--dark); 
            line-height: 1.6; 
        }
        
        header { 
            background: linear-gradient(135deg, var(--primary), var(--primary-dark)); 
            color: white; 
            padding: 1rem 0; 
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); 
            position: sticky; 
            top: 0; 
            z-index: 100; 
        }
        
        .container { 
            width: 90%; 
            max-width: 1200px; 
            margin: 0 auto; 
        }
        
        .header-content { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
        }
        
        .logo { 
            display: flex; 
            align-items: center; 
        }
        
        .logo-icon { 
            font-size: 2rem; 
            margin-right: 10px; 
        }
        
        .logo h1 { 
            font-size: 1.5rem; 
        }
        
        .nav-links { 
            display: flex; 
            list-style: none; 
        }
        
        .nav-links li { 
            margin-left: 1.5rem; 
        }
        
        .nav-links a { 
            color: white; 
            text-decoration: none; 
            font-weight: 500; 
            transition: opacity 0.3s; 
            display: flex; 
            align-items: center; 
        }
        
        .nav-links a:hover { 
            opacity: 0.8; 
        }
        
        .nav-links i { 
            margin-right: 5px; 
        }
        
        .emergency-btn { 
            background-color: white; 
            color: var(--primary); 
            border: none; 
            padding: 10px 20px; 
            border-radius: 50px; 
            font-weight: bold; 
            cursor: pointer; 
            display: flex; 
            align-items: center; 
            transition: all 0.3s ease; 
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2); 
            text-decoration: none;
        }
        
        .emergency-btn:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2); 
        }
        
        .emergency-btn i { 
            margin-right: 8px; 
        }
        
        .mobile-menu-btn { 
            display: none; 
            background: none; 
            border: none; 
            color: white; 
            font-size: 1.5rem; 
            cursor: pointer; 
        }
        
        main { 
            padding: 2rem 0; 
            min-height: calc(100vh - 200px); 
        }
        
        .page { 
            display: none; 
        }
        
        .page.active { 
            display: block; 
        }
        
        .dashboard { 
            display: grid; 
            grid-template-columns: 1fr 2fr; 
            gap: 2rem; 
        }
        
        @media (max-width: 768px) { 
            .dashboard { 
                grid-template-columns: 1fr; 
            } 
        }
        
        .emergency-types { 
            background-color: white; 
            border-radius: 10px; 
            padding: 1.5rem; 
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); 
        }
        
        .emergency-types h2 { 
            margin-bottom: 1rem; 
            color: var(--dark); 
            border-bottom: 2px solid var(--light); 
            padding-bottom: 0.5rem; 
        }
        
        .type-list { 
            list-style: none; 
        }
        
        .type-item { 
            padding: 12px 15px; 
            margin-bottom: 10px; 
            border-radius: 8px; 
            cursor: pointer; 
            transition: all 0.2s ease; 
            display: flex; 
            align-items: center; 
        }
        
        .type-item:hover { 
            background-color: var(--light); 
        }
        
        .type-item.active { 
            background-color: var(--secondary); 
            color: white; 
        }
        
        .type-icon { 
            margin-right: 10px; 
            font-size: 1.2rem; 
        }
        
        .report-form-container { 
            background-color: white; 
            border-radius: 10px; 
            padding: 1.5rem; 
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); 
        }
        
        .form-header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 1.5rem; 
        }
        
        .form-header h2 { 
            color: var(--dark); 
        }
        
        .urgency-badge { 
            background-color: var(--warning); 
            color: white; 
            padding: 5px 10px; 
            border-radius: 20px; 
            font-size: 0.8rem; 
            font-weight: bold; 
        }
        
        .form-group { 
            margin-bottom: 1.5rem; 
        }
        
        .form-group label { 
            display: block; 
            margin-bottom: 0.5rem; 
            font-weight: 500; 
        }
        
        .form-control { 
            width: 100%; 
            padding: 12px 15px; 
            border: 1px solid #ddd; 
            border-radius: 8px; 
            font-size: 1rem; 
            transition: border 0.3s ease; 
        }
        
        .form-control:focus { 
            border-color: var(--secondary); 
            outline: none; 
        }
        
        textarea.form-control { 
            min-height: 120px; 
            resize: vertical; 
        }
        
        .location-group { 
            display: grid; 
            grid-template-columns: 1fr 1fr; 
            gap: 1rem; 
        }
        
        @media (max-width: 480px) { 
            .location-group { 
                grid-template-columns: 1fr; 
            } 
        }
        
        .btn { 
            padding: 12px 25px; 
            border: none; 
            border-radius: 8px; 
            font-size: 1rem; 
            font-weight: bold; 
            cursor: pointer; 
            transition: all 0.3s ease; 
        }
        
        .btn-primary { 
            background-color: var(--primary); 
            color: white; 
        }
        
        .btn-primary:hover { 
            background-color: var(--primary-dark); 
        }
        
        .btn-secondary { 
            background-color: var(--secondary); 
            color: white; 
        }
        
        .btn-secondary:hover { 
            background-color: #2980b9; 
        }
        
        .form-actions { 
            display: flex; 
            justify-content: space-between; 
        }
        
        .map-container { 
            height: 300px; 
            border-radius: 8px; 
            overflow: hidden; 
            margin-bottom: 1.5rem; 
            border: 1px solid #ddd; 
        }
        
        #locationMap, #locationMapReport { 
            height: 100%; 
            width: 100%; 
        }
        
        .recent-reports { 
            margin-top: 2rem; 
        }
        
        .recent-reports h2 { 
            margin-bottom: 1rem; 
            color: var(--dark); 
        }
        
        .report-list { 
            background-color: white; 
            border-radius: 10px; 
            overflow: hidden; 
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); 
        }
        
        .report-item { 
            padding: 1rem 1.5rem; 
            border-bottom: 1px solid var(--light); 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
        }
        
        .report-item:last-child { 
            border-bottom: none; 
        }
        
        .report-info h3 { 
            font-size: 1rem; 
            margin-bottom: 5px; 
        }
        
        .report-meta { 
            display: flex; 
            font-size: 0.85rem; 
            color: #7f8c8d; 
        }
        
        .report-meta span { 
            margin-right: 15px; 
        }
        
        .report-status { 
            padding: 5px 10px; 
            border-radius: 20px; 
            font-size: 0.8rem; 
            font-weight: bold; 
        }
        
        .status-pending { 
            background-color: #fff3cd; 
            color: #856404; 
        }
        
        .status-processing { 
            background-color: #d1ecf1; 
            color: #0c5460; 
        }
        
        .status-resolved { 
            background-color: #d4edda; 
            color: #155724; 
        }
        
        .admin-header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 2rem; 
        }
        
        .stats-cards { 
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); 
            gap: 1.5rem; 
            margin-bottom: 2rem; 
        }
        
        .stat-card { 
            background-color: white; 
            border-radius: 10px; 
            padding: 1.5rem; 
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); 
            display: flex; 
            flex-direction: column; 
            align-items: center; 
            text-align: center; 
        }
        
        .stat-icon { 
            font-size: 2.5rem; 
            margin-bottom: 1rem; 
        }
        
        .stat-value { 
            font-size: 2rem; 
            font-weight: bold; 
            margin-bottom: 0.5rem; 
        }
        
        .stat-label { 
            color: #7f8c8d; 
            font-size: 0.9rem; 
        }
        
        .card-primary { 
            border-top: 4px solid var(--primary); 
        }
        
        .card-warning { 
            border-top: 4px solid var(--warning); 
        }
        
        .card-success { 
            border-top: 4px solid var(--success); 
        }
        
        .card-info { 
            border-top: 4px solid var(--info); 
        }
        
        .admin-table-container { 
            background-color: white; 
            border-radius: 10px; 
            padding: 1.5rem; 
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); 
            overflow-x: auto; 
        }
        
        .admin-table { 
            width: 100%; 
            border-collapse: collapse; 
        }
        
        .admin-table th, .admin-table td { 
            padding: 12px 15px; 
            text-align: left; 
            border-bottom: 1px solid #eee; 
        }
        
        .admin-table th { 
            background-color: #f8f9fa; 
            font-weight: 600; 
        }
        
        .admin-table tr:hover { 
            background-color: #f8f9fa; 
        }
        
        .action-buttons { 
            display: flex; 
            gap: 0.5rem; 
        }
        
        .btn-sm { 
            padding: 6px 12px; 
            font-size: 0.85rem; 
        }
        
        .btn-success { 
            background-color: var(--success); 
            color: white; 
        }
        
        .btn-danger { 
            background-color: var(--danger); 
            color: white; 
        }
        
        footer { 
            background-color: var(--dark); 
            color: white; 
            padding: 2rem 0; 
            margin-top: 3rem; 
        }
        
        .footer-content { 
            display: grid; 
            grid-template-columns: repeat(3, 1fr); 
            gap: 2rem; 
        }
        
        @media (max-width: 768px) { 
            .footer-content { 
                grid-template-columns: 1fr; 
            } 
        }
        
        .footer-section h3 { 
            margin-bottom: 1rem; 
            font-size: 1.2rem; 
        }
        
        .footer-section ul { 
            list-style: none; 
        }
        
        .footer-section ul li { 
            margin-bottom: 8px; 
        }
        
        .footer-section a { 
            color: #bdc3c7; 
            text-decoration: none; 
            transition: color 0.3s ease; 
        }
        
        .footer-section a:hover { 
            color: white; 
        }
        
        .copyright { 
            text-align: center; 
            margin-top: 2rem; 
            padding-top: 1rem; 
            border-top: 1px solid #34495e; 
            color: #bdc3c7; 
            font-size: 0.9rem; 
        }
        
        .success-message { 
            background-color: var(--success); 
            color: white; 
            padding: 1rem; 
            border-radius: 8px; 
            margin-bottom: 1.5rem; 
            text-align: center; 
        }
        
        .error-message { 
            background-color: #f8d7da; 
            color: #721c24; 
            padding: 1rem; 
            border-radius: 8px; 
            margin-bottom: 1.5rem; 
            text-align: center; 
        }
        
        .login-container { 
            max-width: 400px; 
            margin: 0 auto; 
            background-color: white; 
            border-radius: 10px; 
            padding: 2rem; 
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); 
        }
        
        .login-header { 
            text-align: center; 
            margin-bottom: 2rem; 
        }
        
        .login-header h2 { 
            color: var(--dark); 
        }
        
        .admin-access-message { 
            background-color: #fff3cd; 
            color: #856404; 
            padding: 1rem; 
            border-radius: 8px; 
            margin-bottom: 1.5rem; 
            text-align: center; 
        }
        
        @media (max-width: 768px) { 
            .nav-links { 
                display: none; 
                position: absolute; 
                top: 100%; 
                left: 0; 
                width: 100%; 
                background-color: var(--primary-dark); 
                flex-direction: column; 
                padding: 1rem 0; 
                box-shadow: 0 5px 10px rgba(0, 0, 0, 0.1); 
            }
            
            .nav-links.active { 
                display: flex; 
            }
            
            .nav-links li { 
                margin: 0; 
            }
            
            .nav-links a { 
                padding: 0.75rem 1.5rem; 
                display: block; 
            }
            
            .mobile-menu-btn { 
                display: block; 
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <div class="logo-icon">🚨</div>
                    <h1>Iresa-Apa Emergency Reporting</h1>
                </div>
                
                <button class="mobile-menu-btn" id="mobileMenuBtn">☰</button>
                
                <ul class="nav-links" id="navLinks">
                    <li><a href="?page=home" class="nav-link <?php echo $current_page === 'home' ? 'active' : ''; ?>"><i>🏠</i> Home</a></li>
                    <li><a href="?page=report" class="nav-link <?php echo $current_page === 'report' ? 'active' : ''; ?>"><i>📝</i> Report Emergency</a></li>
                    <li><a href="?page=status" class="nav-link <?php echo $current_page === 'status' ? 'active' : ''; ?>"><i>📊</i> Check Status</a></li>
                    <li><a href="?page=resources" class="nav-link <?php echo $current_page === 'resources' ? 'active' : ''; ?>"><i>📚</i> Resources</a></li>
                    <?php if (isAdminLoggedIn()): ?>
                    <li><a href="?page=admin" class="nav-link <?php echo $current_page === 'admin' ? 'active' : ''; ?>"><i>⚙️</i> Admin</a></li>
                    <li><a href="?logout=1" class="nav-link"><i>🚪</i> Logout</a></li>
                    <?php else: ?>
                    <li><a href="?page=login" class="nav-link <?php echo $current_page === 'login' ? 'active' : ''; ?>"><i>🔐</i> Login</a></li>
                    <?php endif; ?>
                </ul>
                
                <a href="?page=report" class="emergency-btn">
                    <i>🚨</i> Report Emergency
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container">
        <!-- Display Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="success-message"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="error-message"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <!-- Home Page -->
        <section id="home" class="page <?php echo $current_page === 'home' ? 'active' : ''; ?>">
            <div class="dashboard">
                <section class="emergency-types">
                    <h2>Emergency Types</h2>
                    <ul class="type-list">
                        <li class="type-item active" data-type="theft">
                            <span class="type-icon">🔒</span>
                            Theft/Burglary
                        </li>
                        <li class="type-item" data-type="accident">
                            <span class="type-icon">🚗</span>
                            Traffic Accident
                        </li>
                        <li class="type-item" data-type="fire">
                            <span class="type-icon">🔥</span>
                            Fire Outbreak
                        </li>
                        <li class="type-item" data-type="medical">
                            <span class="type-icon">🏥</span>
                            Medical Emergency
                        </li>
                        <li class="type-item" data-type="violence">
                            <span class="type-icon">⚠️</span>
                            Public Violence
                        </li>
                        <li class="type-item" data-type="other">
                            <span class="type-icon">❓</span>
                            Other Emergency
                        </li>
                    </ul>
                </section>

                <section class="report-form-container">
                    <div class="form-header">
                        <h2>Report Emergency</h2>
                        <div class="urgency-badge">High Priority</div>
                    </div>

                    <form method="POST" onsubmit="return validateForm()">
                        <input type="hidden" name="action" value="submit_emergency">
                        <div class="form-group">
                            <label for="emergencyType">Emergency Type</label>
                            <select class="form-control" id="emergencyType" name="type" required>
                                <option value="">Select emergency type</option>
                                <option value="theft">Theft/Burglary</option>
                                <option value="accident">Traffic Accident</option>
                                <option value="fire">Fire Outbreak</option>
                                <option value="medical">Medical Emergency</option>
                                <option value="violence">Public Violence</option>
                                <option value="other">Other Emergency</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="description">Emergency Description</label>
                            <textarea class="form-control" id="description" name="description" placeholder="Please provide detailed information about the emergency..." required></textarea>
                        </div>

                        <div class="form-group">
                            <label for="location">Location</label>
                            <div class="map-container">
                                <div id="locationMap"></div>
                            </div>
                            <input type="text" class="form-control" id="location" name="location" placeholder="Selected location will appear here" readonly>
                            <input type="hidden" id="latitude" name="latitude">
                            <input type="hidden" id="longitude" name="longitude">
                        </div>

                        <div class="form-group location-group">
                            <div>
                                <label for="street">Street/Location</label>
                                <input type="text" class="form-control" id="street" name="street" placeholder="Enter street name" required>
                            </div>
                            <div>
                                <label for="landmark">Nearest Landmark</label>
                                <input type="text" class="form-control" id="landmark" name="landmark" placeholder="Enter nearby landmark">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="reporterName">Your Name (Optional)</label>
                            <input type="text" class="form-control" id="reporterName" name="reporter_name" placeholder="Enter your name">
                        </div>

                        <div class="form-group">
                            <label for="contact">Contact Information (Optional)</label>
                            <input type="text" class="form-control" id="contact" name="contact_info" placeholder="Phone number or email">
                        </div>

                        <div class="form-actions">
                            <button type="button" class="btn btn-secondary" id="getLocationBtn">Use My Location</button>
                            <button type="submit" class="btn btn-primary">Submit Report</button>
                        </div>
                    </form>
                </section>
            </div>

            <!-- Recent Reports -->
            <section class="recent-reports">
                <h2>Recent Emergency Reports</h2>
                <div class="report-list">
                    <?php
                    $conn = getDBConnection();
                    $sql = "SELECT report_id, type, description, street, landmark, status, created_at 
                            FROM emergencies 
                            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                            ORDER BY created_at DESC 
                            LIMIT 5";
                    $result = $conn->query($sql);

                    if ($result && $result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            $type_text = getEmergencyTypeText($row['type']);
                            $time_ago = time_elapsed_string($row['created_at']);
                            
                            echo '
                            <div class="report-item">
                                <div class="report-info">
                                    <h3>' . $type_text . ' at ' . htmlspecialchars($row['street']) . '</h3>
                                    <div class="report-meta">
                                        <span>📍 ' . htmlspecialchars($row['street']) . ($row['landmark'] ? ' (Near ' . htmlspecialchars($row['landmark']) . ')' : '') . '</span>
                                        <span>⏰ ' . $time_ago . '</span>
                                    </div>
                                </div>
                                <div class="report-status status-' . $row['status'] . '">' . ucfirst($row['status']) . '</div>
                            </div>';
                        }
                    } else {
                        echo '<div class="report-item"><div class="report-info"><h3>No recent reports</h3></div></div>';
                    }
                    if ($conn) $conn->close();
                    ?>
                </div>
            </section>
        </section>

        <!-- Report Emergency Page -->
        <section id="report" class="page <?php echo $current_page === 'report' ? 'active' : ''; ?>">
            <div class="report-form-container">
                <div class="form-header">
                    <h2>Report Emergency</h2>
                    <div class="urgency-badge">High Priority</div>
                </div>

                <form method="POST" onsubmit="return validateFormReport()">
                    <input type="hidden" name="action" value="submit_emergency">
                    <div class="form-group">
                        <label for="emergencyTypeReport">Emergency Type</label>
                        <select class="form-control" id="emergencyTypeReport" name="type" required>
                            <option value="">Select emergency type</option>
                            <option value="theft">Theft/Burglary</option>
                            <option value="accident">Traffic Accident</option>
                            <option value="fire">Fire Outbreak</option>
                            <option value="medical">Medical Emergency</option>
                            <option value="violence">Public Violence</option>
                            <option value="other">Other Emergency</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="descriptionReport">Emergency Description</label>
                        <textarea class="form-control" id="descriptionReport" name="description" placeholder="Please provide detailed information about the emergency..." required></textarea>
                    </div>

                    <div class="form-group">
                        <label for="locationReport">Location</label>
                        <div class="map-container">
                            <div id="locationMapReport"></div>
                        </div>
                        <input type="text" class="form-control" id="locationReport" name="location" placeholder="Selected location will appear here" readonly>
                        <input type="hidden" id="latitudeReport" name="latitude">
                        <input type="hidden" id="longitudeReport" name="longitude">
                    </div>

                    <div class="form-group location-group">
                        <div>
                            <label for="streetReport">Street/Location</label>
                            <input type="text" class="form-control" id="streetReport" name="street" placeholder="Enter street name" required>
                        </div>
                        <div>
                            <label for="landmarkReport">Nearest Landmark</label>
                            <input type="text" class="form-control" id="landmarkReport" name="landmark" placeholder="Enter nearby landmark">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="reporterNameReport">Your Name (Optional)</label>
                        <input type="text" class="form-control" id="reporterNameReport" name="reporter_name" placeholder="Enter your name">
                    </div>

                    <div class="form-group">
                        <label for="contactReport">Contact Information (Optional)</label>
                        <input type="text" class="form-control" id="contactReport" name="contact_info" placeholder="Phone number or email">
                    </div>

                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" id="getLocationBtnReport">Use My Location</button>
                        <button type="submit" class="btn btn-primary">Submit Report</button>
                    </div>
                </form>
            </div>
        </section>

        <!-- Check Status Page -->
        <section id="status" class="page <?php echo $current_page === 'status' ? 'active' : ''; ?>">
            <h2>Check Report Status</h2>
            <form method="GET">
                <input type="hidden" name="page" value="status">
                <div class="form-group">
                    <label for="reportId">Enter Report ID</label>
                    <input type="text" class="form-control" id="reportId" name="report_id" placeholder="Enter your report ID" value="<?php echo $_GET['report_id'] ?? ''; ?>">
                </div>
                <button type="submit" class="btn btn-primary">Check Status</button>
            </form>
            
            <?php if (isset($_GET['report_id']) && !empty($_GET['report_id'])): ?>
                <div class="report-list" style="margin-top: 2rem;">
                    <?php
                    $conn = getDBConnection();
                    $report_id = $_GET['report_id'];
                    $stmt = $conn->prepare("SELECT report_id, type, description, street, landmark, status, created_at FROM emergencies WHERE report_id = ?");
                    $stmt->bind_param("s", $report_id);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result->num_rows > 0) {
                        $report = $result->fetch_assoc();
                        $type_text = getEmergencyTypeText($report['type']);
                        $date = date('M j, Y g:i A', strtotime($report['created_at']));
                        
                        echo '
                        <div class="report-item">
                            <div class="report-info">
                                <h3>' . $type_text . ' at ' . htmlspecialchars($report['street']) . '</h3>
                                <div class="report-meta">
                                    <span>Report ID: ' . $report['report_id'] . '</span>
                                    <span>Date: ' . $date . '</span>
                                </div>
                                <div class="report-meta">
                                    <span>📍 ' . htmlspecialchars($report['street']) . ($report['landmark'] ? ' (Near ' . htmlspecialchars($report['landmark']) . ')' : '') . '</span>
                                </div>
                                <p>' . htmlspecialchars($report['description']) . '</p>
                            </div>
                            <div class="report-status status-' . $report['status'] . '">' . ucfirst($report['status']) . '</div>
                        </div>';
                    } else {
                        echo '
                        <div class="report-item">
                            <div class="report-info">
                                <h3>Report not found</h3>
                                <div class="report-meta">
                                    <span>No report found with ID: ' . htmlspecialchars($report_id) . '</span>
                                </div>
                            </div>
                        </div>';
                    }
                    $stmt->close();
                    $conn->close();
                    ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Resources Page -->
        <section id="resources" class="page <?php echo $current_page === 'resources' ? 'active' : ''; ?>">
            <h2>Emergency Resources</h2>
            
            <div class="stats-cards">
                <div class="stat-card card-primary">
                    <div class="stat-icon">🚓</div>
                    <div class="stat-value">112</div>
                    <div class="stat-label">Police Emergency</div>
                </div>
                
                <div class="stat-card card-danger">
                    <div class="stat-icon">🚒</div>
                    <div class="stat-value">113</div>
                    <div class="stat-label">Fire Service</div>
                </div>
                
                <div class="stat-card card-success">
                    <div class="stat-icon">🚑</div>
                    <div class="stat-value">114</div>
                    <div class="stat-label">Ambulance</div>
                </div>
                
                <div class="stat-card card-info">
                    <div class="stat-icon">📞</div>
                    <div class="stat-value">080-1234-5678</div>
                    <div class="stat-label">Local Security</div>
                </div>
            </div>
            
            <div class="admin-table-container">
                <h3>Safety Tips</h3>
                <ul>
                    <li>Always be aware of your surroundings</li>
                    <li>Keep emergency numbers saved in your phone</li>
                    <li>Report suspicious activities immediately</li>
                    <li>Have an emergency plan for your household</li>
                    <li>Know the nearest emergency exits in buildings you frequent</li>
                </ul>
            </div>
        </section>

        <!-- Admin Dashboard -->
        <section id="admin" class="page <?php echo $current_page === 'admin' ? 'active' : ''; ?>">
            <?php if (!isAdminLoggedIn()): ?>
                <div class="admin-access-message">
                    You need to be logged in as an administrator to access this page.
                </div>
            <?php else: ?>
                <?php
                $conn = getDBConnection();
                $total_reports = $conn->query("SELECT COUNT(*) as count FROM emergencies")->fetch_assoc()['count'];
                $pending_reports = $conn->query("SELECT COUNT(*) as count FROM emergencies WHERE status = 'pending'")->fetch_assoc()['count'];
                $processing_reports = $conn->query("SELECT COUNT(*) as count FROM emergencies WHERE status = 'processing'")->fetch_assoc()['count'];
                $resolved_reports = $conn->query("SELECT COUNT(*) as count FROM emergencies WHERE status = 'resolved'")->fetch_assoc()['count'];
                $reports_result = $conn->query("SELECT * FROM emergencies ORDER BY created_at DESC LIMIT 50");
                ?>
                
                <div class="admin-header">
                    <h2>Admin Dashboard <span style="font-size: 1rem; color: #7f8c8d;">Welcome, <?php echo $_SESSION['admin_name']; ?></span></h2>
                    <div>
                        <button class="btn btn-secondary" onclick="window.location.reload()">Refresh Data</button>
                        <a href="?logout=1" class="btn btn-danger">Logout</a>
                    </div>
                </div>
                
                <div class="stats-cards">
                    <div class="stat-card card-primary">
                        <div class="stat-icon">📋</div>
                        <div class="stat-value"><?php echo $total_reports; ?></div>
                        <div class="stat-label">Total Reports</div>
                    </div>
                    
                    <div class="stat-card card-warning">
                        <div class="stat-icon">⏳</div>
                        <div class="stat-value"><?php echo $pending_reports; ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                    
                    <div class="stat-card card-info">
                        <div class="stat-icon">🔄</div>
                        <div class="stat-value"><?php echo $processing_reports; ?></div>
                        <div class="stat-label">Processing</div>
                    </div>
                    
                    <div class="stat-card card-success">
                        <div class="stat-icon">✅</div>
                        <div class="stat-value"><?php echo $resolved_reports; ?></div>
                        <div class="stat-label">Resolved</div>
                    </div>
                </div>
                
                <div class="admin-table-container">
                    <h3>Emergency Reports</h3>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Type</th>
                                <th>Location</th>
                                <th>Reporter</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($reports_result && $reports_result->num_rows > 0) {
                                while($report = $reports_result->fetch_assoc()) {
                                    $type_text = getEmergencyTypeText($report['type']);
                                    $date = date('M j, Y g:i A', strtotime($report['created_at']));
                                    
                                    echo '
                                    <tr>
                                        <td>' . $report['report_id'] . '</td>
                                        <td>' . $type_text . '</td>
                                        <td>' . htmlspecialchars($report['street']) . ($report['landmark'] ? ' (Near ' . htmlspecialchars($report['landmark']) . ')' : '') . '</td>
                                        <td>' . ($report['reporter_name'] ? htmlspecialchars($report['reporter_name']) : 'Anonymous') . '</td>
                                        <td>' . $date . '</td>
                                        <td><span class="report-status status-' . $report['status'] . '">' . ucfirst($report['status']) . '</span></td>
                                        <td class="action-buttons">
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="report_id" value="' . $report['report_id'] . '">
                                                <input type="hidden" name="status" value="processing">
                                                <button type="submit" class="btn btn-sm btn-success">Process</button>
                                            </form>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="report_id" value="' . $report['report_id'] . '">
                                                <input type="hidden" name="status" value="resolved">
                                                <button type="submit" class="btn btn-sm btn-primary">Resolve</button>
                                            </form>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm(\'Are you sure you want to delete this report?\')">
                                                <input type="hidden" name="action" value="delete_report">
                                                <input type="hidden" name="report_id" value="' . $report['report_id'] . '">
                                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                            </form>
                                        </td>
                                    </tr>';
                                }
                            } else {
                                echo '<tr><td colspan="7" style="text-align: center;">No reports found</td></tr>';
                            }
                            if ($conn) $conn->close();
                            ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- Login Page -->
        <section id="login" class="page <?php echo $current_page === 'login' ? 'active' : ''; ?>">
            <div class="login-container">
                <div class="login-header">
                    <h2>Admin Login</h2>
                    <p>Access the admin dashboard</p>
                </div>
                
                <form method="POST">
                    <input type="hidden" name="action" value="admin_login">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" class="form-control" id="username" name="username" placeholder="Enter username" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Enter password" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Login</button>
                </form>
                
                <div style="margin-top: 1rem; text-align: center; font-size: 0.9rem; color: #7f8c8d;">
                    <p>Default credentials:</p>
                    <p>Username: <strong>admin</strong></p>
                    <p>Password: <strong>admin123</strong></p>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Emergency Contacts</h3>
                    <ul>
                        <li>Police: <strong>112</strong></li>
                        <li>Fire Service: <strong>113</strong></li>
                        <li>Ambulance: <strong>114</strong></li>
                        <li>Local Security: <strong>080-1234-5678</strong></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul>
                        <li><a href="?page=home">Home</a></li>
                        <li><a href="?page=report">Report Emergency</a></li>
                        <li><a href="?page=status">Check Status</a></li>
                        <li><a href="?page=resources">Resources</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>About This System</h3>
                    <p>This emergency reporting system allows Iresa-Apa residents to report emergencies in real-time, helping authorities respond faster to incidents.</p>
                </div>
            </div>
            <div class="copyright">
                &copy; 2025 Iresa-Apa Emergency Response System. All rights reserved.
            </div>
        </div>
    </footer>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // Initialize maps and JavaScript functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Map initialization
            const defaultLat = 7.7969;
            const defaultLng = 6.7402;
            
            // Initialize main map
            if (document.getElementById('locationMap')) {
                const map = L.map('locationMap').setView([defaultLat, defaultLng], 13);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors'
                }).addTo(map);
                
                let marker;
                
                map.on('click', function(e) {
                    if (marker) {
                        map.removeLayer(marker);
                    }
                    marker = L.marker(e.latlng).addTo(map)
                        .bindPopup('Emergency location')
                        .openPopup();
                    
                    document.getElementById('location').value = `${e.latlng.lat.toFixed(6)}, ${e.latlng.lng.toFixed(6)}`;
                    document.getElementById('latitude').value = e.latlng.lat;
                    document.getElementById('longitude').value = e.latlng.lng;
                });

                // Get location button
                document.getElementById('getLocationBtn').addEventListener('click', function() {
                    if (navigator.geolocation) {
                        navigator.geolocation.getCurrentPosition(
                            (position) => {
                                const lat = position.coords.latitude;
                                const lng = position.coords.longitude;
                                map.setView([lat, lng], 15);
                                if (marker) {
                                    map.removeLayer(marker);
                                }
                                marker = L.marker([lat, lng]).addTo(map).bindPopup('Your current location').openPopup();
                                document.getElementById('location').value = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
                                document.getElementById('latitude').value = lat;
                                document.getElementById('longitude').value = lng;
                            },
                            (error) => {
                                alert('Unable to retrieve your location. Please select a location on the map.');
                            }
                        );
                    } else {
                        alert('Geolocation is not supported by this browser.');
                    }
                });
            }

            // Initialize report page map
            if (document.getElementById('locationMapReport')) {
                const mapReport = L.map('locationMapReport').setView([defaultLat, defaultLng], 13);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors'
                }).addTo(mapReport);
                
                let markerReport;
                
                mapReport.on('click', function(e) {
                    if (markerReport) {
                        mapReport.removeLayer(markerReport);
                    }
                    markerReport = L.marker(e.latlng).addTo(mapReport)
                        .bindPopup('Emergency location')
                        .openPopup();
                    
                    document.getElementById('locationReport').value = `${e.latlng.lat.toFixed(6)}, ${e.latlng.lng.toFixed(6)}`;
                    document.getElementById('latitudeReport').value = e.latlng.lat;
                    document.getElementById('longitudeReport').value = e.latlng.lng;
                });

                // Get location button for report page
                document.getElementById('getLocationBtnReport').addEventListener('click', function() {
                    if (navigator.geolocation) {
                        navigator.geolocation.getCurrentPosition(
                            (position) => {
                                const lat = position.coords.latitude;
                                const lng = position.coords.longitude;
                                mapReport.setView([lat, lng], 15);
                                if (markerReport) {
                                    mapReport.removeLayer(markerReport);
                                }
                                markerReport = L.marker([lat, lng]).addTo(mapReport).bindPopup('Your current location').openPopup();
                                document.getElementById('locationReport').value = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
                                document.getElementById('latitudeReport').value = lat;
                                document.getElementById('longitudeReport').value = lng;
                            },
                            (error) => {
                                alert('Unable to retrieve your location. Please select a location on the map.');
                            }
                        );
                    } else {
                        alert('Geolocation is not supported by this browser.');
                    }
                });
            }

            // Mobile menu functionality
            document.getElementById('mobileMenuBtn').addEventListener('click', function() {
                document.getElementById('navLinks').classList.toggle('active');
            });

            // Emergency type selection
            document.querySelectorAll('.type-item').forEach(item => {
                item.addEventListener('click', function() {
                    document.querySelectorAll('.type-item').forEach(i => i.classList.remove('active'));
                    this.classList.add('active');
                    document.getElementById('emergencyType').value = this.dataset.type;
                });
            });
        });

        function validateForm() {
            const street = document.getElementById('street').value;
            const description = document.getElementById('description').value;
            const type = document.getElementById('emergencyType').value;
            
            if (!street || !description || !type) {
                alert('Please fill all required fields');
                return false;
            }
            return true;
        }

        function validateFormReport() {
            const street = document.getElementById('streetReport').value;
            const description = document.getElementById('descriptionReport').value;
            const type = document.getElementById('emergencyTypeReport').value;
            
            if (!street || !description || !type) {
                alert('Please fill all required fields');
                return false;
            }
            return true;
        }
    </script>
</body>
</html>
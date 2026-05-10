<?php
require_once 'includes/auth.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$user_name = $_SESSION['user_name'];

// Fetch data based on user role
$recent_records = [];
$upcoming_appointments = [];

try {
    if ($user_role === 'patient') {
        // Fetch patient's recent medical records
        $stmt = $conn->prepare("
            SELECT mr.*, u.name as doctor_name 
            FROM medical_records mr 
            JOIN users u ON mr.doctor_id = u.id 
            WHERE mr.patient_id = ? 
            ORDER BY mr.visit_date DESC 
            LIMIT 5
        ");
        $stmt->execute([$user_id]);
        $recent_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Fetch upcoming appointments
        $stmt = $conn->prepare("
            SELECT a.*, u.name as doctor_name 
            FROM appointments a 
            JOIN users u ON a.doctor_id = u.id 
            WHERE a.patient_id = ? 
            AND a.appointment_date >= CURDATE() 
            AND a.status = 'scheduled' 
            ORDER BY a.appointment_date ASC 
            LIMIT 5
        ");
        $stmt->execute([$user_id]);
        $upcoming_appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } elseif ($user_role === 'doctor') {
        // Fetch doctor's recent patients
        $stmt = $conn->prepare("
            SELECT DISTINCT u.id, u.name, u.email 
            FROM users u 
            JOIN medical_records mr ON u.id = mr.patient_id 
            WHERE mr.doctor_id = ? 
            ORDER BY mr.visit_date DESC 
            LIMIT 5
        ");
        $stmt->execute([$user_id]);
        $recent_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Fetch upcoming appointments
        $stmt = $conn->prepare("
            SELECT a.*, u.name as patient_name 
            FROM appointments a 
            JOIN users u ON a.patient_id = u.id 
            WHERE a.doctor_id = ? 
            AND a.appointment_date >= CURDATE() 
            AND a.status = 'scheduled' 
            ORDER BY a.appointment_date ASC 
            LIMIT 5
        ");
        $stmt->execute([$user_id]);
        $upcoming_appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } elseif ($user_role === 'well_wisher') {
        // Fetch well-wisher's related patients
        $stmt = $conn->prepare("
            SELECT u.id, u.name, u.email 
            FROM users u 
            JOIN well_wisher_relations wr ON u.id = wr.patient_id 
            WHERE wr.well_wisher_id = ?
        ");
        $stmt->execute([$user_id]);
        $related_patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Fetch recent medical records for related patients
        if (!empty($related_patients)) {
            $patient_ids = array_column($related_patients, 'id');
            $placeholders = str_repeat('?,', count($patient_ids) - 1) . '?';
            
            $stmt = $conn->prepare("
                SELECT mr.*, u.name as patient_name, d.name as doctor_name 
                FROM medical_records mr 
                JOIN users u ON mr.patient_id = u.id 
                JOIN users d ON mr.doctor_id = d.id 
                WHERE mr.patient_id IN ($placeholders) 
                ORDER BY mr.visit_date DESC 
                LIMIT 5
            ");
            $stmt->execute($patient_ids);
            $recent_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch(PDOException $e) {
    error_log("Dashboard error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Healthcare App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background-color: #343a40;
            color: white;
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,.75);
        }
        .sidebar .nav-link:hover {
            color: rgba(255,255,255,1);
        }
        .sidebar .nav-link.active {
            color: white;
        }
        .main-content {
            padding: 20px;
        }
        .card {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0 sidebar">
                <div class="p-3">
                    <h4>Healthcare App</h4>
                </div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    <?php if ($user_role === 'doctor'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="add_record.php">
                                <i class="bi bi-plus-circle"></i> Add Medical Record
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="appointments.php">
                                <i class="bi bi-calendar"></i> Appointments
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if ($user_role === 'patient'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="medical_records.php">
                                <i class="bi bi-file-medical"></i> Medical Records
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="appointments.php">
                                <i class="bi bi-calendar"></i> Appointments
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if ($user_role === 'well_wisher'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="patient_records.php">
                                <i class="bi bi-file-medical"></i> Patient Records
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">
                            <i class="bi bi-person"></i> Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Welcome, <?php echo htmlspecialchars($user_name); ?></h2>
                    <span class="badge bg-primary"><?php echo ucfirst($user_role); ?></span>
                </div>
                
                <?php if ($user_role === 'patient'): ?>
                    <!-- Patient Dashboard -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Recent Medical Records</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recent_records)): ?>
                                        <p>No recent medical records found.</p>
                                    <?php else: ?>
                                        <div class="list-group">
                                            <?php foreach ($recent_records as $record): ?>
                                                <div class="list-group-item">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($record['diagnosis']); ?></h6>
                                                    <p class="mb-1">Doctor: <?php echo htmlspecialchars($record['doctor_name']); ?></p>
                                                    <small>Date: <?php echo date('M d, Y', strtotime($record['visit_date'])); ?></small>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Upcoming Appointments</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($upcoming_appointments)): ?>
                                        <p>No upcoming appointments.</p>
                                    <?php else: ?>
                                        <div class="list-group">
                                            <?php foreach ($upcoming_appointments as $appointment): ?>
                                                <div class="list-group-item">
                                                    <h6 class="mb-1">Dr. <?php echo htmlspecialchars($appointment['doctor_name']); ?></h6>
                                                    <p class="mb-1">Date: <?php echo date('M d, Y H:i', strtotime($appointment['appointment_date'])); ?></p>
                                                    <?php if ($appointment['notes']): ?>
                                                        <small>Notes: <?php echo htmlspecialchars($appointment['notes']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                <?php elseif ($user_role === 'doctor'): ?>
                    <!-- Doctor Dashboard -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Recent Patients</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recent_records)): ?>
                                        <p>No recent patients found.</p>
                                    <?php else: ?>
                                        <div class="list-group">
                                            <?php foreach ($recent_records as $patient): ?>
                                                <div class="list-group-item">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($patient['name']); ?></h6>
                                                    <p class="mb-1">Email: <?php echo htmlspecialchars($patient['email']); ?></p>
                                                    <a href="patient_records.php?id=<?php echo $patient['id']; ?>" class="btn btn-sm btn-primary">View Records</a>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Upcoming Appointments</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($upcoming_appointments)): ?>
                                        <p>No upcoming appointments.</p>
                                    <?php else: ?>
                                        <div class="list-group">
                                            <?php foreach ($upcoming_appointments as $appointment): ?>
                                                <div class="list-group-item">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($appointment['patient_name']); ?></h6>
                                                    <p class="mb-1">Date: <?php echo date('M d, Y H:i', strtotime($appointment['appointment_date'])); ?></p>
                                                    <?php if ($appointment['notes']): ?>
                                                        <small>Notes: <?php echo htmlspecialchars($appointment['notes']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                <?php elseif ($user_role === 'well_wisher'): ?>
                    <!-- Well-wisher Dashboard -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Recent Patient Records</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recent_records)): ?>
                                        <p>No recent patient records found.</p>
                                    <?php else: ?>
                                        <div class="list-group">
                                            <?php foreach ($recent_records as $record): ?>
                                                <div class="list-group-item">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($record['patient_name']); ?></h6>
                                                    <p class="mb-1">Diagnosis: <?php echo htmlspecialchars($record['diagnosis']); ?></p>
                                                    <p class="mb-1">Doctor: <?php echo htmlspecialchars($record['doctor_name']); ?></p>
                                                    <small>Date: <?php echo date('M d, Y', strtotime($record['visit_date'])); ?></small>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
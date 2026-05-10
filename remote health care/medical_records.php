<?php
require_once 'includes/auth.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$error = '';
$records = [];

try {
    if ($user_role === 'patient') {
        // Fetch patient's own records
        $stmt = $conn->prepare("
            SELECT mr.*, u.name as doctor_name 
            FROM medical_records mr 
            JOIN users u ON mr.doctor_id = u.id 
            WHERE mr.patient_id = ? 
            ORDER BY mr.visit_date DESC
        ");
        $stmt->execute([$user_id]);
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } elseif ($user_role === 'doctor') {
        // Fetch records for doctor's patients
        $stmt = $conn->prepare("
            SELECT mr.*, u.name as patient_name 
            FROM medical_records mr 
            JOIN users u ON mr.patient_id = u.id 
            WHERE mr.doctor_id = ? 
            ORDER BY mr.visit_date DESC
        ");
        $stmt->execute([$user_id]);
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } elseif ($user_role === 'well_wisher') {
        // Fetch records for well-wisher's related patients
        $stmt = $conn->prepare("
            SELECT mr.*, u.name as patient_name, d.name as doctor_name 
            FROM medical_records mr 
            JOIN users u ON mr.patient_id = u.id 
            JOIN users d ON mr.doctor_id = d.id 
            JOIN well_wisher_relations wr ON u.id = wr.patient_id 
            WHERE wr.well_wisher_id = ? 
            ORDER BY mr.visit_date DESC
        ");
        $stmt->execute([$user_id]);
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch(PDOException $e) {
    error_log("Error fetching medical records: " . $e->getMessage());
    $error = "Failed to fetch medical records";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Records - Healthcare App</title>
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
        .record-card {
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
                        <a class="nav-link" href="dashboard.php">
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
                            <a class="nav-link active" href="medical_records.php">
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
                            <a class="nav-link active" href="patient_records.php">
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
                <h2 class="mb-4">Medical Records</h2>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if (empty($records)): ?>
                    <div class="alert alert-info">No medical records found.</div>
                <?php else: ?>
                    <?php foreach ($records as $record): ?>
                        <div class="card record-card">
                            <div class="card-header">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="card-title mb-0">
                                        <?php if ($user_role === 'doctor'): ?>
                                            Patient: <?php echo htmlspecialchars($record['patient_name']); ?>
                                        <?php elseif ($user_role === 'well_wisher'): ?>
                                            Patient: <?php echo htmlspecialchars($record['patient_name']); ?>
                                        <?php endif; ?>
                                    </h5>
                                    <span class="badge bg-primary">
                                        <?php echo date('M d, Y', strtotime($record['visit_date'])); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Diagnosis</h6>
                                        <p><?php echo htmlspecialchars($record['diagnosis']); ?></p>
                                        
                                        <?php if ($record['symptoms']): ?>
                                            <h6>Symptoms</h6>
                                            <p><?php echo nl2br(htmlspecialchars($record['symptoms'])); ?></p>
                                        <?php endif; ?>
                                        
                                        <?php if ($record['medications']): ?>
                                            <h6>Medications</h6>
                                            <p><?php echo nl2br(htmlspecialchars($record['medications'])); ?></p>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <?php if ($record['lab_results']): ?>
                                            <h6>Lab Results</h6>
                                            <p><?php echo nl2br(htmlspecialchars($record['lab_results'])); ?></p>
                                        <?php endif; ?>
                                        
                                        <?php if ($record['vitals']): ?>
                                            <h6>Vitals</h6>
                                            <p><?php echo nl2br(htmlspecialchars($record['vitals'])); ?></p>
                                        <?php endif; ?>
                                        
                                        <?php if ($record['notes']): ?>
                                            <h6>Additional Notes</h6>
                                            <p><?php echo nl2br(htmlspecialchars($record['notes'])); ?></p>
                                        <?php endif; ?>
                                        
                                        <?php if ($user_role === 'patient'): ?>
                                            <h6>Doctor</h6>
                                            <p><?php echo htmlspecialchars($record['doctor_name']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
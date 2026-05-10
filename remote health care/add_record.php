<?php
require_once 'includes/auth.php';
requireLogin();
requireRole('doctor');

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Fetch list of patients
try {
    $stmt = $conn->prepare("
        SELECT DISTINCT u.id, u.name, u.email 
        FROM users u 
        JOIN medical_records mr ON u.id = mr.patient_id 
        WHERE mr.doctor_id = ?
        ORDER BY u.name
    ");
    $stmt->execute([$user_id]);
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    error_log("Error fetching patients: " . $e->getMessage());
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_id = $_POST['patient_id'] ?? '';
    $diagnosis = $_POST['diagnosis'] ?? '';
    $symptoms = $_POST['symptoms'] ?? '';
    $medications = $_POST['medications'] ?? '';
    $lab_results = $_POST['lab_results'] ?? '';
    $vitals = $_POST['vitals'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    if (empty($patient_id) || empty($diagnosis)) {
        $error = "Patient and diagnosis are required fields";
    } else {
        try {
            $stmt = $conn->prepare("
                INSERT INTO medical_records 
                (patient_id, doctor_id, visit_date, diagnosis, symptoms, medications, lab_results, vitals, notes) 
                VALUES (?, ?, CURDATE(), ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $patient_id,
                $user_id,
                $diagnosis,
                $symptoms,
                $medications,
                $lab_results,
                $vitals,
                $notes
            ]);
            
            $success = "Medical record added successfully";
            
            // Clear form
            $_POST = array();
        } catch(PDOException $e) {
            error_log("Error adding medical record: " . $e->getMessage());
            $error = "Failed to add medical record";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Medical Record - Healthcare App</title>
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
                    <li class="nav-item">
                        <a class="nav-link active" href="add_record.php">
                            <i class="bi bi-plus-circle"></i> Add Medical Record
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="appointments.php">
                            <i class="bi bi-calendar"></i> Appointments
                        </a>
                    </li>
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
                <h2 class="mb-4">Add Medical Record</h2>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="patient_id" class="form-label">Select Patient *</label>
                                <select class="form-select" id="patient_id" name="patient_id" required>
                                    <option value="">Choose a patient</option>
                                    <?php foreach ($patients as $patient): ?>
                                        <option value="<?php echo $patient['id']; ?>" <?php echo isset($_POST['patient_id']) && $_POST['patient_id'] == $patient['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($patient['name']); ?> (<?php echo htmlspecialchars($patient['email']); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="diagnosis" class="form-label">Diagnosis *</label>
                                <input type="text" class="form-control" id="diagnosis" name="diagnosis" value="<?php echo isset($_POST['diagnosis']) ? htmlspecialchars($_POST['diagnosis']) : ''; ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="symptoms" class="form-label">Symptoms</label>
                                <textarea class="form-control" id="symptoms" name="symptoms" rows="3"><?php echo isset($_POST['symptoms']) ? htmlspecialchars($_POST['symptoms']) : ''; ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="medications" class="form-label">Medications</label>
                                <textarea class="form-control" id="medications" name="medications" rows="3"><?php echo isset($_POST['medications']) ? htmlspecialchars($_POST['medications']) : ''; ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="lab_results" class="form-label">Lab Results</label>
                                <textarea class="form-control" id="lab_results" name="lab_results" rows="3"><?php echo isset($_POST['lab_results']) ? htmlspecialchars($_POST['lab_results']) : ''; ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="vitals" class="form-label">Vitals</label>
                                <textarea class="form-control" id="vitals" name="vitals" rows="3"><?php echo isset($_POST['vitals']) ? htmlspecialchars($_POST['vitals']) : ''; ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="notes" class="form-label">Additional Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3"><?php echo isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : ''; ?></textarea>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Add Medical Record</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
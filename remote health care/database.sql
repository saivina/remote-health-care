-- Create database
CREATE DATABASE IF NOT EXISTS healthcare_app;
USE healthcare_app;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('patient', 'doctor', 'well_wisher') NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    profile_image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Doctor profiles table
CREATE TABLE IF NOT EXISTS doctor_profiles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    specialization VARCHAR(100),
    license_number VARCHAR(50),
    experience_years INT,
    education TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Patient profiles table
CREATE TABLE IF NOT EXISTS patient_profiles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    date_of_birth DATE,
    gender ENUM('male', 'female', 'other'),
    blood_group VARCHAR(5),
    height DECIMAL(5,2),
    weight DECIMAL(5,2),
    emergency_contact VARCHAR(100),
    medical_history TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Well-wisher relations table
CREATE TABLE IF NOT EXISTS well_wisher_relations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    well_wisher_id INT NOT NULL,
    patient_id INT NOT NULL,
    relationship VARCHAR(50) NOT NULL,
    access_level ENUM('basic', 'full') DEFAULT 'basic',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (well_wisher_id) REFERENCES users(id),
    FOREIGN KEY (patient_id) REFERENCES users(id),
    UNIQUE KEY unique_relation (well_wisher_id, patient_id)
);

-- Medical records table
CREATE TABLE IF NOT EXISTS medical_records (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    visit_date DATE NOT NULL,
    diagnosis TEXT NOT NULL,
    symptoms TEXT,
    medications TEXT,
    lab_results TEXT,
    vitals TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(id),
    FOREIGN KEY (doctor_id) REFERENCES users(id)
);

-- Appointments table
CREATE TABLE IF NOT EXISTS appointments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_date DATETIME NOT NULL,
    status ENUM('scheduled', 'completed', 'cancelled') DEFAULT 'scheduled',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(id),
    FOREIGN KEY (doctor_id) REFERENCES users(id)
);

-- Prescriptions table
CREATE TABLE IF NOT EXISTS prescriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    medical_record_id INT NOT NULL,
    medicine_name VARCHAR(100) NOT NULL,
    dosage VARCHAR(50),
    frequency VARCHAR(50),
    duration VARCHAR(50),
    instructions TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (medical_record_id) REFERENCES medical_records(id)
);

-- Insert sample doctor
INSERT INTO users (name, email, password, role, phone, address) VALUES
('Dr. John Smith', 'doctor@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', '1234567890', '123 Medical Center, City');

INSERT INTO doctor_profiles (user_id, specialization, license_number, experience_years, education) VALUES
(1, 'Cardiologist', 'MD123456', 10, 'MBBS, MD in Cardiology');

-- Insert sample patient
INSERT INTO users (name, email, password, role, phone, address) VALUES
('Patient Jane Doe', 'patient@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient', '0987654321', '456 Health Street, Town');

INSERT INTO patient_profiles (user_id, date_of_birth, gender, blood_group, height, weight, emergency_contact) VALUES
(2, '1990-01-01', 'female', 'O+', 165.00, 65.00, 'Emergency Contact: 9876543210');

-- Insert sample well-wisher
INSERT INTO users (name, email, password, role, phone, address) VALUES
('Well-wisher John Doe', 'wellwisher@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'well_wisher', '1122334455', '789 Care Avenue, Village');

-- Create well-wisher-patient relation
INSERT INTO well_wisher_relations (well_wisher_id, patient_id, relationship, access_level) VALUES
(3, 2, 'Father', 'full');

-- Insert sample medical record
INSERT INTO medical_records (patient_id, doctor_id, visit_date, diagnosis, symptoms, medications, notes) VALUES
(2, 1, '2024-03-15', 'Common Cold', 'Fever, Cough, Sore Throat', 'Paracetamol, Cough Syrup', 'Rest and hydration recommended');

-- Insert sample prescription
INSERT INTO prescriptions (medical_record_id, medicine_name, dosage, frequency, duration, instructions) VALUES
(1, 'Paracetamol', '500mg', 'Twice daily', '5 days', 'Take after meals'); 
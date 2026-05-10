<?php
session_start();
require_once 'config/database.php';

function login($email, $password) {
    global $conn;
    
    try {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            return true;
        }
        return false;
    } catch(PDOException $e) {
        error_log("Login error: " . $e->getMessage());
        return false;
    }
}

function register($name, $email, $password, $role, $phone, $address) {
    global $conn;
    
    try {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            return false;
        }
        
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert user
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, phone, address) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $hashed_password, $role, $phone, $address]);
        
        $user_id = $conn->lastInsertId();
        
        // Create profile based on role
        if ($role === 'doctor') {
            $stmt = $conn->prepare("INSERT INTO doctor_profiles (user_id) VALUES (?)");
            $stmt->execute([$user_id]);
        } elseif ($role === 'patient') {
            $stmt = $conn->prepare("INSERT INTO patient_profiles (user_id) VALUES (?)");
            $stmt->execute([$user_id]);
        }
        
        return true;
    } catch(PDOException $e) {
        error_log("Registration error: " . $e->getMessage());
        return false;
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

function requireRole($roles) {
    if (!isLoggedIn() || !in_array($_SESSION['user_role'], (array)$roles)) {
        header("Location: unauthorized.php");
        exit();
    }
}

function logout() {
    session_destroy();
    header("Location: login.php");
    exit();
}
?> 
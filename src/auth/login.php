<?php
// src/auth/login.php

// Start the session
session_start();

// Include the database configuration
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../utils/helpers.php';

// Check if the form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $country_code = $_POST['country_code'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];

    // Basic Validation
    if (empty($country_code) || empty($phone) || empty($password)) {
        redirect('/templates/login.html?error=missing_fields');
    }

    // Combine country code and phone number
    $full_phone_number = $country_code . $phone;

    // Create a new database connection
    $database = new Database();
    $db = $database->connect();

    if ($db) {
        try {
            // Prepare a statement to find the user by phone number
            $stmt = $db->prepare("SELECT id, password, status FROM users WHERE phone_number = :phone_number");
            $stmt->bindParam(':phone_number', $full_phone_number);

            // Execute the statement
            $stmt->execute();

            // Fetch the user
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Verify if the user exists and the password is correct
            if ($user && password_verify($password, $user['password'])) {
                // Login successful, set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_status'] = $user['status'];

                // Redirect based on user status
                switch ($user['status']) {
                    case 'unverified':
                        redirect('/templates/complete_profile.html');
                        break;
                    case 'pending_verification':
                        // Redirect to a page that says "verification pending"
                        redirect('/templates/verification_pending.html');
                        break;
                    case 'pending_payment':
                        redirect('/templates/payment.html');
                        break;
                    case 'active':
                        redirect('/templates/dashboard.html');
                        break;
                    default:
                        // For any other status, redirect to login
                        redirect('/templates/login.html?error=account_issue');
                }
            } else {
                // Invalid credentials
                redirect('/templates/login.html?error=invalid_credentials');
            }
        } catch (PDOException $e) {
            // Handle database errors
            error_log('Login Error: ' . $e->getMessage());
            redirect('/templates/login.html?error=db_error');
        }
    } else {
        // Handle database connection error
        redirect('/templates/login.html?error=db_conn_error');
    }
} else {
    // If not a POST request, redirect to the login page
    redirect('/templates/login.html');
}

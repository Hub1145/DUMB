<?php
// src/auth/register.php

// Include the database configuration
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../utils/helpers.php';

// Check if the form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $country_code = $_POST['country_code'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];
    $terms = isset($_POST['terms']);

    // Basic Validation
    if (empty($country_code) || empty($phone) || empty($password) || !$terms) {
        // Handle error - for now, redirect back to signup with an error message
        redirect('/templates/signup.html?error=missing_fields');
    }

    // Combine country code and phone number
    $full_phone_number = $country_code . $phone;

    // Hash the password for security
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Create a new database connection
    $database = new Database();
    $db = $database->connect();

    if ($db) {
        try {
            // Prepare an SQL statement to prevent SQL injection
            $stmt = $db->prepare("INSERT INTO users (phone_number, password) VALUES (:phone_number, :password)");

            // Bind the parameters
            $stmt->bindParam(':phone_number', $full_phone_number);
            $stmt->bindParam(':password', $hashed_password);

            // Execute the statement
            if ($stmt->execute()) {
                // Registration successful, redirect to the login page
                redirect('/templates/login.html?signup=success');
            } else {
                // Handle database insertion error
                redirect('/templates/signup.html?error=db_error');
            }
        } catch (PDOException $e) {
            // Check if it's a duplicate entry error
            if ($e->getCode() == 23000) { // SQLSTATE 23000 is for integrity constraint violation
                redirect('/templates/signup.html?error=user_exists');
            } else {
                // Handle other database errors
                error_log('Registration Error: ' . $e->getMessage());
                redirect('/templates/signup.html?error=db_error');
            }
        }
    } else {
        // Handle database connection error
        redirect('/templates/signup.html?error=db_conn_error');
    }

} else {
    // If not a POST request, redirect to the signup page
    redirect('/templates/signup.html');
}

<?php
// src/user/submit_verification.php

// Start the session to get the logged-in user's ID
session_start();

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../utils/helpers.php';

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    redirect('/templates/login.html?error=not_logged_in');
}

// Check if the form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- Get all form data ---
    $user_id = $_SESSION['user_id'];
    $full_name = $_POST['full_name'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $dob = $_POST['dob'];
    $country = $_POST['country'];
    $ssn = $_POST['ssn'];

    // --- Basic Validation ---
    if (empty($full_name) || empty($username) || empty($email) || empty($dob) || empty($country) || empty($ssn) || empty($_FILES['photo']['name']) || empty($_FILES['id_card']['name'])) {
        redirect('/templates/complete_profile.html?error=missing_fields');
    }

    // --- File Upload Handling ---
    // Validate MIME types to ensure they are images
    $allowed_mime_types = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($_FILES['photo']['type'], $allowed_mime_types) || !in_array($_FILES['id_card']['type'], $allowed_mime_types)) {
        redirect('/templates/complete_profile.html?error=invalid_file_type');
    }

    $upload_dir = __DIR__ . '/../../public/uploads/verifications/';

    // Create unique filenames to avoid overwriting
    $photo_ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
    $photo_filename = 'user_' . $user_id . '_photo_' . time() . '.' . $photo_ext;
    $photo_path = $upload_dir . $photo_filename;

    $id_card_ext = pathinfo($_FILES['id_card']['name'], PATHINFO_EXTENSION);
    $id_card_filename = 'user_' . $user_id . '_id_' . time() . '.' . $id_card_ext;
    $id_card_path = $upload_dir . $id_card_filename;

    // Move uploaded files
    if (!move_uploaded_file($_FILES['photo']['tmp_name'], $photo_path) || !move_uploaded_file($_FILES['id_card']['tmp_name'], $id_card_path)) {
        redirect('/templates/complete_profile.html?error=file_upload_failed');
    }

    // Store relative paths for database
    $db_photo_path = 'verifications/' . $photo_filename;
    $db_id_card_path = 'verifications/' . $id_card_filename;

    // --- Secure SSN Encryption ---
    $encryption_key = getenv('ENCRYPTION_KEY');
    if (!$encryption_key) {
        die('Error: Encryption key is not configured. Please set the ENCRYPTION_KEY environment variable.');
    }
    $cipher = 'aes-256-cbc';
    $iv_length = openssl_cipher_iv_length($cipher);
    $iv = openssl_random_pseudo_bytes($iv_length);
    $encrypted_ssn = openssl_encrypt($ssn, $cipher, $encryption_key, 0, $iv);


    // --- Database Insertion ---
    $database = new Database();
    $db = $database->connect();

    if ($db) {
        $db->beginTransaction();
        try {
            // Insert into the verifications table
            $stmt = $db->prepare(
                "INSERT INTO verifications (user_id, full_name, dob, country, photo_path, id_card_path, ssn, encryption_iv, status)
                 VALUES (:user_id, :full_name, :dob, :country, :photo_path, :id_card_path, :ssn, :iv, 'pending')"
            );
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':full_name', $full_name);
            $stmt->bindParam(':dob', $dob);
            $stmt->bindParam(':country', $country);
            $stmt->bindParam(':photo_path', $db_photo_path);
            $stmt->bindParam(':id_card_path', $db_id_card_path);
            $stmt->bindParam(':ssn', $encrypted_ssn);
            $stmt->bindParam(':iv', $iv);
            $stmt->execute();

            // Update the users table with username, email, and status
            $stmt = $db->prepare(
                "UPDATE users SET username = :username, email = :email, status = 'pending_verification' WHERE id = :user_id"
            );
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();

            $db->commit();

            // Redirect to a page indicating verification is pending
            redirect('/templates/verification_pending.html');

        } catch (PDOException $e) {
            $db->rollBack();
            error_log('Verification Submission Error: ' . $e->getMessage());
            // Redirect with a generic error
            redirect('/templates/complete_profile.html?error=db_error');
        }
    } else {
        redirect('/templates/complete_profile.html?error=db_conn_error');
    }
} else {
    redirect('/templates/complete_profile.html');
}

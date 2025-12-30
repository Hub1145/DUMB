<?php
// src/admin/decrypt_ssn.php

session_start();

if (!isset($_SESSION['admin_id'])) {
    die('Access denied.');
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../utils/security.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        die('Invalid CSRF token.');
    }

    $verification_id = $_POST['verification_id'];

    if (empty($verification_id)) {
        die('Invalid request.');
    }

    $database = new Database();
    $db = $database->connect();

    if ($db) {
        try {
            $stmt = $db->prepare("SELECT ssn, encryption_iv FROM verifications WHERE id = :verification_id");
            $stmt->bindParam(':verification_id', $verification_id);
            $stmt->execute();
            $data = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($data) {
                $encryption_key = getenv('ENCRYPTION_KEY');
                if (!$encryption_key) {
                    die('Error: Encryption key is not configured. Please set the ENCRYPTION_KEY environment variable.');
                }
                $cipher = 'aes-256-cbc';

                $decrypted_ssn = openssl_decrypt($data['ssn'], $cipher, $encryption_key, 0, $data['encryption_iv']);

                // Display the decrypted SSN
                echo "<h1>Decrypted SSN</h1>";
                echo "<p>For verification ID: " . htmlspecialchars($verification_id) . "</p>";
                echo "<p><strong>SSN:</strong> " . htmlspecialchars($decrypted_ssn) . "</p>";
            } else {
                echo "Verification record not found.";
            }
        } catch (PDOException $e) {
            error_log('SSN Decryption Error: ' . $e->getMessage());
            die('Database error during decryption.');
        }
    } else {
        die('Database connection error.');
    }
} else {
    die('Invalid request method.');
}

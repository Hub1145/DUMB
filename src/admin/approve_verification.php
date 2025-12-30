<?php
// src/admin/approve_verification.php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: /admin/index.php?error=not_logged_in');
    exit();
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../utils/security.php';

// Validate CSRF token
if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
    die('Invalid CSRF token.');
}

require_once __DIR__ . '/../utils/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $verification_id = $_POST['verification_id'];
    $action = $_POST['action']; // 'approve' or 'reject'

    if (empty($verification_id) || empty($action)) {
        redirect('/admin/dashboard.php?error=missing_data');
    }

    $new_status = ($action === 'approve') ? 'approved' : 'rejected';

    $database = new Database();
    $db = $database->connect();

    if ($db) {
        $db->beginTransaction();
        try {
            // Get user_id from verification record
            $stmt = $db->prepare("SELECT user_id FROM verifications WHERE id = :verification_id");
            $stmt->bindParam(':verification_id', $verification_id);
            $stmt->execute();
            $verification = $stmt->fetch(PDO::FETCH_ASSOC);
            $user_id = $verification['user_id'];

            if ($user_id) {
                // Update verifications table
                $stmt = $db->prepare("UPDATE verifications SET status = :status, reviewed_by = :admin_id, reviewed_at = NOW() WHERE id = :verification_id");
                $stmt->bindParam(':status', $new_status);
                $stmt->bindParam(':admin_id', $_SESSION['admin_id']);
                $stmt->bindParam(':verification_id', $verification_id);
                $stmt->execute();

                // Update users table
                if ($new_status === 'approved') {
                    $newUserStatus = 'pending_payment';
                } else {
                    $newUserStatus = 'unverified'; // Or 'verification_rejected' if you add that status
                }
                $stmt = $db->prepare("UPDATE users SET status = :status WHERE id = :user_id");
                $stmt->bindParam(':status', $newUserStatus);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
            }

            $db->commit();
            redirect('/admin/dashboard.php?success=verification_updated');

        } catch (PDOException $e) {
            $db->rollBack();
            error_log('Verification Approval Error: ' . $e->getMessage());
            redirect('/admin/dashboard.php?error=db_error');
        }
    } else {
        redirect('/admin/dashboard.php?error=db_conn_error');
    }
} else {
    redirect('/admin/dashboard.php');
}

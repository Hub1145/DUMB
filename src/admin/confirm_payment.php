<?php
// src/admin/confirm_payment.php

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
    $payment_id = $_POST['payment_id'];
    $action = $_POST['action']; // 'confirm' or 'fail'

    if (empty($payment_id) || empty($action)) {
        redirect('/admin/dashboard.php?error=missing_data');
    }

    $new_status = ($action === 'confirm') ? 'confirmed' : 'failed';

    $database = new Database();
    $db = $database->connect();

    if ($db) {
        $db->beginTransaction();
        try {
            // Get user_id from payment record
            $stmt = $db->prepare("SELECT user_id FROM payments WHERE id = :payment_id");
            $stmt->bindParam(':payment_id', $payment_id);
            $stmt->execute();
            $payment = $stmt->fetch(PDO::FETCH_ASSOC);
            $user_id = $payment['user_id'];

            if ($user_id) {
                // Update payments table
                $stmt = $db->prepare("UPDATE payments SET status = :status, confirmed_by = :admin_id, confirmed_at = NOW() WHERE id = :payment_id");
                $stmt->bindParam(':status', $new_status);
                $stmt->bindParam(':admin_id', $_SESSION['admin_id']);
                $stmt->bindParam(':payment_id', $payment_id);
                $stmt->execute();

                // Update users table
                if ($new_status === 'confirmed') {
                    $newUserStatus = 'active';
                } else {
                    $newUserStatus = 'pending_payment'; // Or 'payment_failed' if you add that status
                }
                $stmt = $db->prepare("UPDATE users SET status = :status WHERE id = :user_id");
                $stmt->bindParam(':status', $newUserStatus);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->execute();
            }

            $db->commit();
            redirect('/admin/dashboard.php?success=payment_updated');

        } catch (PDOException $e) {
            $db->rollBack();
            error_log('Payment Confirmation Error: ' . $e->getMessage());
            redirect('/admin/dashboard.php?error=db_error');
        }
    } else {
        redirect('/admin/dashboard.php?error=db_conn_error');
    }
} else {
    redirect('/admin/dashboard.php');
}

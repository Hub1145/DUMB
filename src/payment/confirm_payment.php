<?php
// src/payment/confirm_payment.php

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
    // Get form data
    $user_id = $_SESSION['user_id'];
    $transaction_id = $_POST['transaction_id'];
    $amount = $_POST['amount'];

    // Basic Validation
    if (empty($transaction_id) || empty($amount) || !is_numeric($amount) || $amount <= 0) {
        redirect('/templates/payment.html?error=invalid_input');
    }

    // --- Database Insertion ---
    $database = new Database();
    $db = $database->connect();

    if ($db) {
        $db->beginTransaction();
        try {
            // Insert the payment record
            $stmt = $db->prepare(
                "INSERT INTO payments (user_id, amount, currency, transaction_id, status)
                 VALUES (:user_id, :amount, 'USDT', :transaction_id, 'pending')"
            );
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':transaction_id', $transaction_id);
            $stmt->execute();

            // Update the user's status to 'pending_payment'
            $stmt = $db->prepare("UPDATE users SET status = 'pending_payment' WHERE id = :user_id");
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();

            $db->commit();

            // Redirect to a page indicating payment is pending confirmation
            redirect('/templates/payment_pending.html');

        } catch (PDOException $e) {
            $db->rollBack();
            error_log('Payment Submission Error: ' . $e->getMessage());
            redirect('/templates/payment.html?error=db_error');
        }
    } else {
        redirect('/templates/payment.html?error=db_conn_error');
    }
} else {
    redirect('/templates/payment.html');
}

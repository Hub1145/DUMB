<?php
session_start();

// Protect the page: check if an admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: /admin/index.php?error=not_logged_in');
    exit();
}

require_once __DIR__ . '/../src/config/Database.php';
require_once __DIR__ . '/../src/utils/security.php';

// Generate a CSRF token for the forms
$csrf_token = generate_csrf_token();

// Fetch all data for the dashboard
$database = new Database();
$db = $database->connect();

// Fetch users and their verification status
$users_stmt = $db->query("
    SELECT u.id, u.phone_number, u.username, u.email, u.status AS user_status, v.full_name, v.status AS verification_status
    FROM users u
    LEFT JOIN verifications v ON u.id = v.user_id
    ORDER BY u.created_at DESC
");
$users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch pending verifications
$verifications_stmt = $db->query("
    SELECT v.id, v.user_id, v.full_name, v.dob, v.country, v.photo_path, v.id_card_path, v.ssn, v.encryption_iv, u.email
    FROM verifications v
    JOIN users u ON v.user_id = u.id
    WHERE v.status = 'pending'
    ORDER BY v.submitted_at ASC
");
$pending_verifications = $verifications_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch pending payments
$payments_stmt = $db->query("
    SELECT p.id, p.user_id, p.transaction_id, p.amount, u.email
    FROM payments p
    JOIN users u ON p.user_id = u.id
    WHERE p.status = 'pending'
    ORDER BY p.submitted_at ASC
");
$pending_payments = $payments_stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../public/css/admin_style.css">
</head>
<body>
    <div class="admin-container">
        <div id="error-container" class="message error" style="display:none;"></div>
        <div id="success-container" class="message success" style="display:none;"></div>
        <header class="admin-header">
            <h1>Admin Dashboard</h1>
            <a href="/admin/logout.php" class="logout-btn">Logout</a>
        </header>
        <main class="admin-main">
            <section class="admin-section">
                <h2>User Management</h2>
                <table>
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Phone</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>User Status</th>
                            <th>Verification Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= htmlspecialchars($user['id']) ?></td>
                                <td><?= htmlspecialchars($user['phone_number']) ?></td>
                                <td><?= htmlspecialchars($user['username']) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td><?= htmlspecialchars($user['user_status']) ?></td>
                                <td><?= htmlspecialchars($user['verification_status'] ?: 'N/A') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>

            <section class="admin-section">
                <h2>Pending Verification Requests</h2>
                <table>
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>DOB</th>
                            <th>Country</th>
                            <th>Photo</th>
                            <th>ID Card</th>
                            <th>SSN (Encrypted)</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_verifications as $verification): ?>
                            <tr>
                                <td><?= htmlspecialchars($verification['user_id']) ?></td>
                                <td><?= htmlspecialchars($verification['full_name']) ?></td>
                                <td><?= htmlspecialchars($verification['email']) ?></td>
                                <td><?= htmlspecialchars($verification['dob']) ?></td>
                                <td><?= htmlspecialchars($verification['country']) ?></td>
                                <td><a href="/public/uploads/<?= htmlspecialchars($verification['photo_path']) ?>" target="_blank">View Photo</a></td>
                                <td><a href="/public/uploads/<?= htmlspecialchars($verification['id_card_path']) ?>" target="_blank">View ID</a></td>
                                <td>
                                    <form action="../src/admin/decrypt_ssn.php" method="POST" target="_blank">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                        <input type="hidden" name="verification_id" value="<?= $verification['id'] ?>">
                                        <button type="submit">Decrypt SSN</button>
                                    </form>
                                </td>
                                <td>
                                    <form action="../src/admin/approve_verification.php" method="POST" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                        <input type="hidden" name="verification_id" value="<?= $verification['id'] ?>">
                                        <button type="submit" name="action" value="approve">Approve</button>
                                        <button type="submit" name="action" value="reject">Reject</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>

            <section class="admin-section">
                <h2>Pending Payment Confirmations</h2>
                 <table>
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Email</th>
                            <th>Transaction ID</th>
                            <th>Amount</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_payments as $payment): ?>
                            <tr>
                                <td><?= htmlspecialchars($payment['user_id']) ?></td>
                                <td><?= htmlspecialchars($payment['email']) ?></td>
                                <td><?= htmlspecialchars($payment['transaction_id']) ?></td>
                                <td><?= htmlspecialchars($payment['amount']) ?></td>
                                <td>
                                    <form action="../src/admin/confirm_payment.php" method="POST" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                        <input type="hidden" name="payment_id" value="<?= $payment['id'] ?>">
                                        <button type="submit" name="action" value="confirm">Confirm</button>
                                        <button type="submit" name="action" value="fail">Fail</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        </main>
    </div>
    <script src="../public/js/handle_errors.js"></script>
</body>
</html>

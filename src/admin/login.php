<?php
// src/admin/login.php

session_start();

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../utils/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        redirect('/admin/index.php?error=missing_fields');
    }

    $database = new Database();
    $db = $database->connect();

    if ($db) {
        try {
            $stmt = $db->prepare("SELECT id, password FROM admins WHERE username = :username");
            $stmt->bindParam(':username', $username);
            $stmt->execute();

            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                redirect('/admin/dashboard.php');
            } else {
                redirect('/admin/index.php?error=invalid_credentials');
            }
        } catch (PDOException $e) {
            error_log('Admin Login Error: ' . $e->getMessage());
            redirect('/admin/index.php?error=db_error');
        }
    } else {
        redirect('/admin/index.php?error=db_conn_error');
    }
} else {
    redirect('/admin/index.php');
}

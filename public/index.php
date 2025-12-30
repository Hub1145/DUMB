<?php
// public/index.php

session_start();

// A very simple router
$request_uri = $_SERVER['REQUEST_URI'];
$base_path = '/'; // Change if your project is in a subdirectory

// Function to redirect
function redirect_to($path) {
    header("Location: $path");
    exit();
}

// Routes accessible only to logged-out users
$guest_routes = [
    '/login' => '/templates/login.html',
    '/signup' => '/templates/signup.html'
];

// Routes accessible only to logged-in users
$auth_routes = [
    '/dashboard' => '/templates/dashboard.html',
    '/complete-profile' => '/templates/complete_profile.html',
    '/payment' => '/templates/payment.html'
    // Add other protected routes here
];

// Check for guest routes
if (isset($guest_routes[$request_uri])) {
    if (isset($_SESSION['user_id'])) {
        redirect_to('/dashboard'); // If logged in, go to dashboard
    }
    include __DIR__ . $guest_routes[$request_uri];
    exit();
}

// Check for authenticated routes
if (isset($auth_routes[$request_uri])) {
    if (!isset($_SESSION['user_id'])) {
        redirect_to('/login'); // If not logged in, go to login
    }

    // Additional checks based on user status could go here
    // For example, only allow access to '/payment' if status is 'pending_payment'

    include __DIR__ . $auth_routes[$request_uri];
    exit();
}

// Default route (if logged in, dashboard, otherwise login)
if (isset($_SESSION['user_id'])) {
    redirect_to('/dashboard');
} else {
    redirect_to('/login');
}

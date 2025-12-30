<?php
// src/utils/security.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Generates a CSRF token and stores it in the session.
 * If a token already exists, it returns the existing one.
 *
 * @return string The CSRF token.
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validates the submitted CSRF token against the one in the session.
 *
 * @param string $token The token submitted with the form.
 * @return bool True if the token is valid, false otherwise.
 */
function validate_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        return false;
    }
    // Token is valid, clear it to prevent reuse
    unset($_SESSION['csrf_token']);
    return true;
}

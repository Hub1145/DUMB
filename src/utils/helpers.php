<?php
// src/utils/helpers.php

/**
 * Redirects the user to the given URL and exits the script.
 *
 * @param string $url The URL to redirect to.
 */
function redirect($url) {
    header('Location: ' . $url);
    exit();
}

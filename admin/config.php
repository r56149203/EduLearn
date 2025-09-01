<?php
// admin/config.php

// Prevent direct access
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    die('Access denied');
}

// Include the main config file
include '../config/config.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();
?>
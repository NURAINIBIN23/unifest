<?php
require_once __DIR__ . '/includes/init.php';

// Admins go back to the Admin Portal, everyone else to the user login
$was_admin = has_role('admin');

logout_user();   // clears session data AND the session cookie

// Start a fresh, empty session just to carry the confirmation message
session_start();
flash('success', 'You have been logged out.');
redirect($was_admin ? 'admin_login.php' : 'login.php');

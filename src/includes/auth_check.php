<?php
// Include this after session_start() on every page that requires a logged in user.
// Redirects to login if no authenticated session exists.

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
